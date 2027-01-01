<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Lists, uses and stores Divi Library items. */
final class Library_Abilities {

	public static function register(): void {
		Ability::register(
			'list-library-items',
			array(
				'label'       => 'List Divi Library items',
				'description' => 'Lists the saved layouts, sections, rows and modules of the Divi Library. Read the content of one with wp_get_page_layout.',
				'readonly'    => true,
				'properties'  => array(
					'type'     => array(
						'type' => 'string',
						'enum' => Library::TYPES,
					),
					'global'   => array(
						'type'        => 'boolean',
						'description' => 'true for global items only, false for the others only.',
					),
					'category' => array(
						'type'        => 'string',
						'description' => 'Name or slug of a Library category.',
					),
					'search'   => array( 'type' => 'string' ),
					'trashed'  => array(
						'type'        => 'boolean',
						'default'     => false,
						'description' => 'true lists the items in the Trash instead.',
					),
					'page'     => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
					'per_page' => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
						'default' => 50,
					),
				),
				'can'         => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
				'run'         => array( self::class, 'list_items' ),
				'output'      => array(
					'total' => array( 'type' => 'integer' ),
					'items' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
			)
		);
		Ability::register(
			'apply-library-item',
			array(
				'label'       => 'Insert a Divi Library item into a page',
				'description' => 'Inserts a saved Library item into a Divi 4 layout or an empty page: layouts and sections between the sections, a row into a section, a module into a column. A global item stays linked to the Library. With mode "replace" a layout or section takes the place of everything on the page.',
				'destructive' => true,
				'properties'  => array(
					'item_id'  => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'post_id'  => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version'  => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'mode'     => array(
						'type'    => 'string',
						'enum'    => array( 'add', 'replace' ),
						'default' => 'add',
					),
					'parent'   => array(
						'type'        => 'string',
						'pattern'     => '^[0-9]+(\.[0-9]+)*$',
						'description' => 'Address of the section for a row, or of the column (or fullwidth section) for a module.',
					),
					'position' => array(
						'type'        => 'integer',
						'minimum'     => 0,
						'description' => 'Position among the elements of the parent, from 0. Default: the end.',
					),
					'dry_run'  => Ability::dry_run_property(),
				),
				'required'    => array( 'item_id', 'post_id', 'version' ),
				'can'         => array( Page_Abilities::class, 'can_edit' ),
				'run'         => array( self::class, 'apply_item' ),
				'output'      => Page_Abilities::edit_output(),
			)
		);
		Ability::register(
			'create-library-item',
			array(
				'label'       => 'Save to the Divi Library',
				'description' => 'Saves a whole layout, or one section, row or module of it, as a new Library item, to use it again on other pages. The item is a copy: the page is not changed and not linked to it.',
				'properties'  => array(
					'post_id'    => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version'    => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'address'    => array(
						'type'        => 'string',
						'pattern'     => '^[0-9]+(\.[0-9]+)*$',
						'description' => 'Address of the element to save. Leave out to save the whole layout.',
					),
					'name'       => array(
						'type'      => 'string',
						'minLength' => 1,
					),
					'categories' => self::names_property( 'Library category names. Missing ones are created.' ),
					'tags'       => self::names_property( 'Library tag names. Missing ones are created.' ),
					'dry_run'    => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'name' ),
				'can'         => static function ( array $input ): bool {
					return Page_Abilities::can_edit( $input ) && current_user_can( get_post_type_object( Library::POST_TYPE )->cap->create_posts );
				},
				'run'         => array( self::class, 'create_item' ),
				'output'      => array(
					'saved'   => array( 'type' => 'boolean' ),
					'item_id' => array( 'type' => 'integer' ),
					'type'    => array( 'type' => 'string' ),
				),
			)
		);
		Ability::register(
			'update-library-item',
			array(
				'label'       => 'Rename, sort or delete a Divi Library item',
				'description' => 'Renames a Library item, changes its categories or tags, makes it global or local, or deletes it by moving it to the Trash, and back. What is left out stays as it is. A global item that is in use cannot be made local or go to the Trash; detach the elements with change-global-element first. Undo with undo-site-change and the `change_id` of the reply. Change the content of an item with wp_update_page_layout or replace-in-layout, passing its ID as post_id.',
				'destructive' => true,
				'properties'  => array(
					'item_id'    => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version'    => Ability::version_property( 'list-library-items' ),
					'name'       => array(
						'type'      => 'string',
						'minLength' => 1,
						'maxLength' => 200,
					),
					'categories' => self::names_property( 'Replaces all categories. Missing ones are created.' ),
					'tags'       => self::names_property( 'Replaces all tags. Missing ones are created.' ),
					'global'     => array(
						'type'        => 'boolean',
						'description' => 'true makes a section, row or module global: pages it is added to from then on follow it. false makes it local again.',
					),
					'trashed'    => array(
						'type'        => 'boolean',
						'description' => 'true moves the item to the Trash, false restores it.',
					),
					'dry_run'    => Ability::dry_run_property(),
				),
				'required'    => array( 'item_id', 'version' ),
				'can'         => static function ( array $input ): bool {
					return current_user_can( 'edit_post', (int) ( $input['item_id'] ?? 0 ) );
				},
				'run'         => array( self::class, 'update_item' ),
				'output'      => array(
					'saved'     => array( 'type' => 'boolean' ),
					'item'      => array( 'type' => 'object' ),
					'change_id' => array( 'type' => array( 'string', 'null' ) ),
				),
			)
		);
	}

	private static function names_property( string $description ): array {
		return array(
			'type'        => 'array',
			'maxItems'    => 20,
			'description' => $description,
			'items'       => array( 'type' => 'string' ),
		);
	}

	public static function list_items( array $input ): array {
		Library::require_role( 'divi_library' );
		$tax_query = array( 'relation' => 'AND' );
		if ( isset( $input['type'] ) ) {
			$slugs       = array( $input['type'], 'fullwidth_' . $input['type'], 'specialty_' . $input['type'] );
			$tax_query[] = array(
				'taxonomy' => 'layout_type',
				'field'    => 'slug',
				'terms'    => $slugs,
			);
		}
		if ( isset( $input['global'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'scope',
				'field'    => 'slug',
				'terms'    => array( 'global' ),
				'operator' => $input['global'] ? 'IN' : 'NOT IN',
			);
		}
		if ( '' !== trim( (string) ( $input['category'] ?? '' ) ) ) {
			$term        = get_term_by( 'name', $input['category'], 'layout_category' );
			$term        = $term instanceof \WP_Term ? $term : get_term_by( 'slug', $input['category'], 'layout_category' );
			$tax_query[] = array(
				'taxonomy' => 'layout_category',
				'terms'    => array( $term instanceof \WP_Term ? $term->term_id : 0 ),
			);
		}
		$query = new \WP_Query(
			array(
				'post_type'      => Library::POST_TYPE,
				'post_status'    => empty( $input['trashed'] ) ? 'publish' : 'trash',
				'author'         => empty( $input['trashed'] ) || current_user_can( 'edit_others_posts' ) ? 0 : get_current_user_id(),
				'posts_per_page' => (int) ( $input['per_page'] ?? 50 ),
				'paged'          => (int) ( $input['page'] ?? 1 ),
				'orderby'        => array(
					'title' => 'ASC',
					'ID'    => 'ASC',
				),
				's'              => (string) ( $input['search'] ?? '' ),
				'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Divi stores the type and scope of an item as terms.
			)
		);
		return array(
			'total' => (int) $query->found_posts,
			'items' => array_map( array( Library::class, 'describe' ), $query->posts ),
		);
	}

	public static function apply_item( array $input ): array {
		Bridge::require_tested_divi();
		Library::require_role( 'divi_library', 'add_library' );
		$post_id = (int) $input['post_id'];
		$item    = Library::item( (int) $input['item_id'] );
		$type    = Library::type( $item );
		$markup  = Library::markup( $item );
		$parent  = isset( $input['parent'] ) ? (string) $input['parent'] : null;
		$whole   = in_array( $type, array( 'layout', 'section' ), true );
		if ( 'layout' === $type ) {
			Library::require_role( 'load_layout' );
		}
		if ( Library::POST_TYPE === get_post_type( $post_id ) && false !== strpos( $markup, ' global_module="' ) ) {
			throw new Refusal( 'A Library item cannot hold a global item here: two items that hold each other would never finish rendering.' );
		}
		if ( $whole && null !== $parent ) {
			throw new Refusal( sprintf( 'A %s goes between the sections of the page, so leave out "parent".', $type ) );
		}
		if ( ! $whole && null === $parent ) {
			throw new Refusal( sprintf( 'Set "parent" to the address of the %s this item goes into.', 'row' === $type ? 'section' : 'column' ) );
		}
		$dry_run = ! empty( $input['dry_run'] );
		$version = (string) $input['version'];
		if ( 'replace' === ( $input['mode'] ?? 'add' ) ) {
			if ( ! $whole || isset( $input['position'] ) ) {
				throw new Refusal( 'Mode "replace" takes a layout or a section, and no position.' );
			}
			return Layout_Writer::replace( $post_id, $version, $dry_run, $markup );
		}
		return Layout_Writer::insert(
			$post_id,
			$version,
			$dry_run,
			static function ( string $content, array $items ) use ( $input, $markup, $type, $parent, $whole ): array {
				$position = $input['position'] ?? null;
				if ( $whole ) {
					return array( Structure::offset( $items, Structure::SECTION, $position, strlen( $content ), 'the page' ), $markup );
				}
				$path = Structure::path( $items, $parent );
				if ( 'row' === $type ) {
					return array( Page_Abilities::row_offset( $path[ count( $path ) - 1 ], $parent, $position ), $markup );
				}
				return array( Library::module_offset( $path, $parent, Bridge::items( $markup )[0]['tag'], $position ), $markup );
			}
		);
	}

	public static function create_item( array $input ): array {
		Bridge::require_tested_divi();
		Library::require_role( 'divi_library', 'save_library' );
		$post = get_post( (int) $input['post_id'] );
		if ( ! $post instanceof \WP_Post || 'trash' === $post->post_status || ! Bridge::owns( $post ) ) {
			throw new Refusal( sprintf( 'Post %d holds no Divi 4 layout.', $input['post_id'] ) );
		}
		$refusal = Bridge::edit_refusal( $post );
		if ( null !== $refusal ) {
			throw new Refusal( $refusal );
		}
		if ( Bridge::version( $post ) !== (string) $input['version'] ) {
			throw new Refusal( sprintf( 'Post %d changed since it was read. Read it again with wp_get_page_layout.', $post->ID ) );
		}
		$name = trim( sanitize_text_field( (string) $input['name'] ) );
		if ( '' === $name ) {
			throw new Refusal( 'The name is empty.' );
		}

		$content = (string) $post->post_content;
		$kind    = array( 'layout', array(), 'regular' );
		if ( isset( $input['address'] ) ) {
			$path    = Structure::path( Bridge::items( $content ), (string) $input['address'] );
			$kind    = Library::element_kind( $path, (string) $input['address'] );
			$element = $path[ count( $path ) - 1 ];
			$content = substr( $content, $element['start'], $element['end'] - $element['start'] );
		}
		list( $type, $meta ) = $kind;

		$problems = Bridge::save_problems( $content );
		if ( array() !== $problems ) {
			throw new Refusal( implode( ' ', $problems ) );
		}

		$dry_run = ! empty( $input['dry_run'] );
		$terms   = array(
			'layout_category' => Library::term_ids( $input['categories'] ?? array(), 'layout_category', $dry_run ),
			'layout_tag'      => Library::term_ids( $input['tags'] ?? array(), 'layout_tag', $dry_run ),
		);
		$reply   = array(
			'dry_run' => $dry_run,
			'saved'   => false,
			'type'    => $type,
			'name'    => $name,
		) + ( 'module' === $type ? array( 'module' => $meta['_et_pb_module_type'] ) : array() );
		if ( $dry_run ) {
			return $reply;
		}

		$item_id  = Library::store( $name, $content, $kind, $post->post_type, $terms, false );
		$warnings = array();
		if ( (string) get_post( $item_id )->post_content !== $content ) {
			$warnings[] = 'The stored item differs from the element on the page: a plugin or filter changed it while saving.';
		}
		return Layout_Writer::with_warnings(
			array(
				'saved'   => true,
				'item_id' => $item_id,
			) + $reply,
			$warnings
		);
	}

	public static function update_item( array $input ): array {
		Library::require_role( 'divi_library' );
		$dry_run = ! empty( $input['dry_run'] );
		$id      = (int) $input['item_id'];
		return Library_Items::change(
			$dry_run,
			static function () use ( $input, $dry_run, $id ): array {
				$now = Library_Items::read( array( $id ) )[ $id ];
				if ( null === $now || ! in_array( get_post_status( $id ), array( 'publish', 'trash' ), true ) ) {
					throw new Refusal( sprintf( 'There is no Divi Library item %d. Use list-library-items to find one.', $id ) );
				}
				$previous = Library::describe( get_post( $id ) );
				if ( $previous['version'] !== $input['version'] ) {
					throw new Refusal( sprintf( 'Library item %d changed since it was read. Read it again with list-library-items.', $id ) );
				}
				$fields = array_intersect_key( $input, array_flip( array( 'name', 'categories', 'tags', 'global' ) ) );
				$trash  = $input['trashed'] ?? $now['trashed'];
				if ( array() === $fields && $trash === $now['trashed'] ) {
					throw new Refusal( 'This changes nothing. Send name, categories, tags, global or trashed.' );
				}
				if ( $trash && array() !== $fields ) {
					throw new Refusal( $now['trashed'] ? 'The item is in the Trash. Send trashed: false to restore it with these changes.' : 'Send trashed: true alone.' );
				}
				$planned = array_intersect_key( $fields, array( 'global' => true ) ) + array( 'trashed' => $trash ) + $now;
				if ( isset( $fields['name'] ) ) {
					$planned['name'] = trim( sanitize_text_field( $fields['name'] ) );
					if ( '' === $planned['name'] ) {
						throw new Refusal( 'The name is empty.' );
					}
				}
				foreach ( array(
					'categories' => 'layout_category',
					'tags'       => 'layout_tag',
				) as $field => $taxonomy ) {
					if ( isset( $fields[ $field ] ) ) {
						$planned[ $field ] = Library::clean_names( $fields[ $field ], $taxonomy );
					}
				}
				Library_Items::check_one( $id, $planned );
				$change_id = $dry_run ? null : Site_Changes::write( 'update-library-item', 'library', array( $id => $planned ) );
				$item      = $dry_run ? $planned + $previous : Library::describe( get_post( $id ) );
				return array(
					'dry_run'   => $dry_run,
					'saved'     => ! $dry_run,
					'item'      => $item,
					'previous'  => $previous,
					'change_id' => $change_id,
				);
			}
		);
	}
}
