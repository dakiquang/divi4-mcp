<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Links between an element of a page and the global Library item it renders from. */
final class Global_Elements {

	/** What the Visual Builder adds to an element that follows a Library item, and to the item itself. */
	const LINK = array( 'global_module', 'global_parent', 'saved_tabs', 'template_type' );

	public static function register(): void {
		Ability::register(
			'change-global-element',
			array(
				'label'       => 'Make an element global, or a global element local',
				'description' => 'Makes a section, row or module global, or gives a page its own copy of a global element. Action "make_global" saves it as a global Divi Library item and links the element to it: a later change of the item shows on every page that uses it. Action "detach" gives the page its own copy, as it looks now; later changes of the item no longer reach it. Other pages stay linked.',
				'destructive' => true,
				'properties'  => array(
					'post_id' => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version' => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'address' => array(
						'type'        => 'string',
						'pattern'     => '^[0-9]+(\.[0-9]+)*$',
						'description' => 'Address of the element.',
					),
					'action'  => array(
						'type' => 'string',
						'enum' => array( 'make_global', 'detach' ),
					),
					'name'    => array(
						'type'        => 'string',
						'minLength'   => 1,
						'maxLength'   => 200,
						'description' => 'Name of the new Library item. Needed for make_global.',
					),
					'dry_run' => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'address', 'action' ),
				'can'         => array( Page_Abilities::class, 'can_edit' ),
				'run'         => array( self::class, 'change' ),
				'output'      => array(
					'saved'   => array( 'type' => 'boolean' ),
					'version' => array( 'type' => 'string' ),
					'item_id' => array( 'type' => array( 'integer', 'null' ) ),
				),
			)
		);
	}

	public static function change( array $input ): array {
		Bridge::require_tested_divi();
		Library::require_role( 'divi_library', 'edit_global_library' );
		if ( 'detach' === $input['action'] ) {
			if ( isset( $input['name'] ) ) {
				throw new Refusal( 'Leave out name to detach an element.' );
			}
			return self::detach( $input );
		}
		return self::make( $input );
	}

	private static function make( array $input ): array {
		Library::require_role( 'save_library' );
		if ( ! current_user_can( get_post_type_object( Library::POST_TYPE )->cap->create_posts ) ) {
			throw new Refusal( 'This account cannot create Library items.' );
		}
		$name = trim( sanitize_text_field( (string) ( $input['name'] ?? '' ) ) );
		if ( '' === $name ) {
			throw new Refusal( 'Send a name for the new Library item.' );
		}
		$post = Layout_Writer::editable_post( (int) $input['post_id'] );
		if ( Library::POST_TYPE === $post->post_type ) {
			throw new Refusal( 'A Library item cannot hold a global item here. To make the item itself global, use update-library-item.' );
		}

		// Everything is checked on the page before the Library gets an item.
		$planned = self::link( $input, true, 0 );
		if ( ! empty( $input['dry_run'] ) ) {
			return array( 'item_id' => null ) + $planned;
		}
		$content = self::element_text( (string) $post->post_content, (string) $input['address'], $kind );
		$item_id = Library::store( $name, $content, $kind, $post->post_type, array(), true );
		try {
			if ( (string) get_post( $item_id )->post_content !== $content ) {
				throw new Refusal( current_user_can( 'unfiltered_html' ) ? 'a plugin or filter changes the Library item while saving, so the page would look different.' : 'WordPress changes the Library item while saving, because this account may not post any HTML (unfiltered_html). An account with that right can make this element global.' );
			}
			$reply = self::link( $input, false, $item_id );
		} catch ( \Throwable $e ) {
			wp_cache_delete( $post->ID, 'posts' );
			if ( preg_match( sprintf( '/global_module\s*=\s*["\']?%d\b/', $item_id ), (string) get_post( $post->ID )->post_content ) ) {
				throw new Refusal( sprintf( 'The element is global now and follows Library item %d, but another plugin stopped the save before it was complete. Read the page again.', $item_id ) );
			}
			// The item is seconds old and nothing links to it.
			wp_delete_post( $item_id, true );
			throw new Refusal( sprintf( 'Nothing was changed: %s', $e instanceof Refusal ? $e->getMessage() : 'the page could not be saved.' ) );
		}
		return array( 'item_id' => $item_id ) + $reply;
	}

	/** Links an element to an item, as the Visual Builder does after saving it as global. */
	private static function link( array $input, bool $dry_run, int $item_id ): array {
		return Layout_Writer::edit(
			(int) $input['post_id'],
			(string) $input['version'],
			$dry_run,
			static function ( string $content, array $items ) use ( $input, $item_id ): array {
				$address = (string) $input['address'];
				$path    = Structure::path( $items, $address );
				$element = $path[ count( $path ) - 1 ];
				Library::element_kind( $path, $address );
				if ( self::holds_link( $element['children'] ) ) {
					throw new Refusal( sprintf( 'Element %s holds a global element, and Divi keeps no global element inside another. Detach that one first.', $address ) );
				}
				$refusal = Bridge::restyle_refusal( $path, array(), false ) ?? Bridge::module_refusals( $element );
				if ( null !== $refusal ) {
					throw new Refusal( sprintf( 'Element %1$s cannot be made global: %2$s', $address, $refusal ) );
				}
				return array(
					Opening_Tag::edit(
						$content,
						$element,
						$address,
						array(
							'template_type' => null,
							'global_module' => (string) $item_id,
							'saved_tabs'    => 'all',
						)
					),
				);
			}
		);
	}

	private static function detach( array $input ): array {
		$from  = 0;
		$reply = Layout_Writer::swap(
			(int) $input['post_id'],
			(string) $input['version'],
			! empty( $input['dry_run'] ),
			static function ( string $content, array $items ) use ( $input, &$from ): array {
				$address = (string) $input['address'];
				$path    = Structure::path( $items, $address );
				$last    = count( $path ) - 1;
				$element = $path[ $last ];
				$from    = self::item_id( $element );
				if ( $from < 1 ) {
					throw new Refusal( sprintf( 'Element %s is not a global element itself.', $address ) );
				}
				$path[ $last ]['atts'] = array_diff_key( (array) $element['atts'], array_flip( self::LINK ) );
				$refusal               = Bridge::restyle_refusal( $path, array(), false );
				if ( null !== $refusal ) {
					throw new Refusal( sprintf( 'Element %1$s cannot be detached: %2$s', $address, $refusal ) );
				}
				return array( $element['start'], $element['end'] - $element['start'], self::local( $content, $element, $address ) );
			}
		);
		return array( 'item_id' => $from ) + $reply;
	}

	/** A layout with every global element replaced by a copy of what it shows. */
	public static function without_links( string $content ): string {
		$edits = array();
		self::collect( $content, Bridge::items( $content ), '', $edits );
		return Layout_Writer::spliced( $content, $edits );
	}

	private static function collect( string $content, array $items, string $prefix, array &$edits ): void {
		foreach ( $items as $index => $item ) {
			if ( Bridge::is_text( $item ) ) {
				continue;
			}
			$address = $prefix . $index;
			if ( self::item_id( $item ) > 0 ) {
				$edits[ $item['start'] ] = array( $item['start'], $item['end'] - $item['start'], self::local( $content, $item, $address ) );
				continue;
			}
			self::collect( $content, $item['children'], $address . '.', $edits );
		}
	}

	/**
	 * What a global element shows, without its link. Divi lays the settings of the item over those of the
	 * page, except the ones the item leaves to each page, and takes the content of the item. A module
	 * keeps the preset the page names. Sections and rows are rendered from the item alone.
	 */
	private static function local( string $content, array $element, string $address ): string {
		$own  = substr( $content, $element['start'], $element['end'] - $element['start'] );
		$set  = array_fill_keys( self::LINK, null );
		$item = get_post( self::item_id( $element ) );
		if ( ! $item instanceof \WP_Post || 'publish' !== $item->post_status || Library::POST_TYPE !== $item->post_type ) {
			// Divi shows what the page has stored when the item is gone.
			return self::retagged( $own, $set, $address );
		}
		$text = (string) $item->post_content;
		if ( 'et_pb_row_inner' === $element['tag'] ) {
			$text = (string) preg_replace( '~(\[/?et_pb_(?:row|column))(?=[\s\]])~', '$1_inner', $text );
		}
		$roots = array_values(
			array_filter(
				Bridge::items( $text ),
				static function ( array $root ): bool {
					return ! Bridge::is_text( $root );
				}
			)
		);
		if ( 1 !== count( $roots ) || $roots[0]['tag'] !== $element['tag'] || self::holds_link( $roots[0]['children'] ) || ( $roots[0]['content_at'] < 0 ) !== ( $element['content_at'] < 0 ) ) {
			throw new Refusal( sprintf( 'Element %1$s cannot be copied from Library item %2$d: the item holds something else than one %3$s.', $address, $item->ID, $element['tag'] ) );
		}
		$own_keys = array();
		$on_page  = Attributes::of( $element );
		$on_item  = Attributes::of( $roots[0] );
		if ( ! in_array( $element['tag'], Library::STRUCTURE, true ) ) {
			if ( ! metadata_exists( 'post', $item->ID, Library::LEFT_TO_PAGES ) ) {
				throw new Refusal( sprintf( 'Library item %d was saved by an old version of Divi. Open and save it in the Divi Library first.', $item->ID ) );
			}
			$own_keys   = (array) json_decode( (string) get_post_meta( $item->ID, Library::LEFT_TO_PAGES, true ), true );
			$own_keys = array_merge( $own_keys, self::kept_by_page( $text, $roots[0] ), array( 'disabled' ) );
		} else {
			// Of the page nothing is shown but the colors a section takes from its neighbors. It can hide the element, though, and so can the item.
			$own_keys = Structure::SECTION === $element['tag'] ? array( 'next_background_color', 'prev_background_color' ) : array();
			$rules    = array();
			foreach ( array( $on_page, $on_item ) as $side ) {
				$rule    = $side[ Display_Conditions::ATTRIBUTE ][1] ?? '';
				$rules[] = array() === Display_Conditions::decode( $rule ) ? '' : $rule;
			}
			if ( '' !== $rules[0] && '' !== $rules[1] && $rules[0] !== $rules[1] ) {
				throw new Refusal( sprintf( 'Element %1$s cannot be copied from Library item %2$d: both have display conditions, and Divi asks for both. Remove one of them with set-display-conditions first.', $address, $item->ID ) );
			}
			if ( '' !== $rules[0] ) {
				$own_keys[] = Display_Conditions::ATTRIBUTE;
			}
			if ( 'on' === ( $on_page['disabled'][1] ?? '' ) ) {
				$own_keys[] = 'disabled';
			}
			$set += array_fill_keys( array_diff( array_keys( $on_page ), $own_keys, array( 'fb_built', '_builder_version' ) ), null );
		}
		foreach ( $on_item as $name => list( , $value ) ) {
			if ( ! in_array( $name, $own_keys, true ) && ! in_array( $name, self::LINK, true ) ) {
				$set[ $name ] = $value;
			}
		}
		$copy = self::retagged( $own, $set, $address );
		if ( $element['content_at'] < 0 || in_array( 'et_pb_content_field', $own_keys, true ) ) {
			return $copy;
		}
		$root  = Bridge::items( $copy )[0];
		$close = '[/' . $element['tag'] . ']';
		$inner = substr( $text, $roots[0]['content_at'], $roots[0]['end'] - strlen( $close ) - $roots[0]['content_at'] );
		return substr( $copy, 0, $root['content_at'] ) . $inner . $close;
	}

	/** Settings a global module always takes from the page: its preset, and what Divi does not read from the Library item. */
	public static function kept_by_page( string $text, array $root ): array {
		// Divi does not read the last setting of the item when "]" follows it at once.
		$tag = $root['content_at'] < 0 ? '' : substr( $text, $root['start'], $root['content_at'] - 1 - $root['start'] );
		return array_merge( array( '_module_preset' ), preg_match( '/\s([\w-]+)="[^"]*"$/', $tag, $last ) ? array( $last[1] ) : array() );
	}

	private static function retagged( string $markup, array $set, string $address ): string {
		list( $at, $length, $tag ) = Opening_Tag::edit( $markup, Bridge::items( $markup )[0], $address, $set );
		return substr_replace( $markup, $tag, $at, $length );
	}

	private static function item_id( array $element ): int {
		return (int) ( $element['atts']['global_module'] ?? 0 );
	}

	public static function holds_link( array $items ): bool {
		foreach ( $items as $item ) {
			if ( ! Bridge::is_text( $item ) && ( self::item_id( $item ) > 0 || self::holds_link( $item['children'] ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** The markup of one element, and what it is in the Library. */
	private static function element_text( string $content, string $address, ?array &$kind ): string {
		$path    = Structure::path( Bridge::items( $content ), $address );
		$kind    = Library::element_kind( $path, $address );
		$element = $path[ count( $path ) - 1 ];
		return substr( $content, $element['start'], $element['end'] - $element['start'] );
	}
}
