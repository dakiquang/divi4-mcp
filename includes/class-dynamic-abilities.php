<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Dynamic content, display conditions and icons. */
final class Dynamic_Abilities {

	const ADDRESS = '^[0-9]+(\.[0-9]+)*$';

	const MAX_CONDITIONS = 20;

	public static function register(): void {
		$post_id = array(
			'type'    => 'integer',
			'minimum' => 1,
		);
		$address = array(
			'type'    => 'string',
			'pattern' => self::ADDRESS,
		);
		$list    = array(
			'type'  => 'array',
			'items' => array( 'type' => 'object' ),
		);
		$saved   = array(
			'saved'               => array( 'type' => 'boolean' ),
			'version'             => array( 'type' => 'string' ),
			'restore_revision_id' => array( 'type' => 'integer' ),
		);
		$can     = array( Page_Abilities::class, 'can_edit' );

		Ability::register(
			'list-dynamic-content',
			array(
				'label'       => 'List Divi dynamic content',
				'description' => 'Lists where a field of this post can take its value from (title, featured image, date, custom fields and more) and which fields of the page do so now. With an address it also lists the fields of that element that can be bound.',
				'readonly'    => true,
				'properties'  => array(
					'post_id' => $post_id,
					'address' => $address,
				),
				'required'    => array( 'post_id' ),
				'can'         => $can,
				'run'         => array( self::class, 'list_dynamic' ),
				'output'      => array(
					'version' => array( 'type' => 'string' ),
					'sources' => $list,
					'bound'   => $list,
				),
			)
		);
		Ability::register(
			'set-dynamic-content',
			array(
				'label'       => 'Bind Divi fields to dynamic content',
				'description' => 'Fills fields of a page from the post itself, such as its title, featured image or a custom field, or takes such a binding away. The present value of the field is replaced and returned as `previous`. A bound custom field shows its value to every visitor.',
				'properties'  => array(
					'post_id' => $post_id,
					'version' => Ability::version_property( 'list-dynamic-content, wp_get_page_layout or the previous edit' ),
					'fields'  => array(
						'type'     => 'array',
						'minItems' => 1,
						'maxItems' => 50,
						'items'    => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'required'             => array( 'address', 'field', 'source' ),
							'properties'           => array(
								'address'  => $address,
								'field'    => array(
									'type'        => 'string',
									'pattern'     => '^[a-z0-9_]+$',
									'description' => 'Such as title, src or background_image. The text of a module is content.',
								),
								'source'   => array(
									'type'        => 'string',
									'description' => 'ID from list-dynamic-content. "" removes the binding and leaves the field empty.',
								),
								'settings' => array(
									'type'                 => 'object',
									'description'          => 'Settings of the source, such as {"before": "By ", "date_format": "F d, Y"}. Those left out keep Divi\'s default.',
									'additionalProperties' => array( 'type' => 'string' ),
								),
							),
						),
					),
					'dry_run' => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'fields' ),
				'can'         => $can,
				'run'         => array( self::class, 'set_dynamic' ),
				'output'      => $saved + array( 'changes' => $list ),
			)
		);
		Ability::register(
			'set-display-conditions',
			array(
				'label'       => 'Set Divi display conditions',
				'description' => 'Shows or hides a section, row or module by condition: only to logged-in users or a user role, until or after a date, after a visit to a page and so on. Send the whole list; a condition sent with only its `id` stays exactly as it is. [] removes all. A dry run without `conditions` returns the present ones. This is not a way to protect private content.',
				'properties'  => array(
					'post_id'    => $post_id,
					'version'    => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'address'    => $address,
					'match'      => array(
						'type'        => 'string',
						'enum'        => array( 'any', 'all' ),
						'description' => 'Show the element when any or when all of the conditions are true. Left out, it stays as it is, and is any for a new list.',
					),
					'conditions' => array(
						'type'     => 'array',
						'maxItems' => self::MAX_CONDITIONS,
						'items'    => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'properties'           => Display_Conditions::properties(),
						),
					),
					'dry_run'    => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'address' ),
				'can'         => $can,
				'run'         => array( self::class, 'set_conditions' ),
				'output'      => $saved + array(
					'match'      => array( 'type' => 'string' ),
					'conditions' => $list,
					'previous'   => $list,
				),
			)
		);
		Ability::register(
			'find-icons',
			array(
				'label'       => 'Find Divi icons',
				'description' => 'Finds icons of Divi and Font Awesome by name or keyword and returns the value to put into an icon field such as font_icon or button_icon with style-elements.',
				'readonly'    => true,
				'properties'  => array(
					'search' => array(
						'type'        => 'string',
						'minLength'   => 1,
						'maxLength'   => 80,
						'description' => 'English words, such as "phone" or "arrow right". Every word must match.',
					),
					'style'  => array(
						'type'        => 'string',
						'enum'        => array( 'divi', 'fa', 'line', 'solid' ),
						'description' => 'Only Divi\'s own icons, only Font Awesome, or only line or solid ones.',
					),
					'limit'  => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
						'default' => 20,
					),
				),
				'required'    => array( 'search' ),
				'can'         => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
				'run'         => array( Icons::class, 'find' ),
				'output'      => array(
					'found' => array( 'type' => 'integer' ),
					'icons' => $list,
				),
			)
		);
	}

	private static function layout( int $post_id ): array {
		Bridge::require_ready();
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post || 'trash' === $post->post_status || ! Bridge::owns( $post ) ) {
			throw new Refusal( sprintf( 'Post %d is not a Divi 4 layout.', $post_id ) );
		}
		$refusal = Bridge::edit_refusal( $post );
		if ( null !== $refusal ) {
			throw new Refusal( $refusal );
		}
		return array( Bridge::version( $post ), Bridge::items( (string) $post->post_content ) );
	}

	public static function list_dynamic( array $input ): array {
		$post_id                 = (int) $input['post_id'];
		list( $version, $items ) = self::layout( $post_id );
		$reply                   = array(
			'post_id' => $post_id,
			'version' => $version,
			'sources' => array(),
			'bound'   => self::bindings( $items ),
		);
		foreach ( Dynamic_Content::sources( $post_id ) as $id => $source ) {
			$settings = array();
			foreach ( (array) ( $source['fields'] ?? array() ) as $name => $field ) {
				$settings[ $name ] = array_filter(
					array(
						'label'   => wp_strip_all_tags( (string) ( $field['label'] ?? '' ) ),
						'options' => isset( $field['options'] ) ? array_map( 'strval', array_keys( (array) $field['options'] ) ) : null,
						'default' => isset( $field['default'] ) && is_scalar( $field['default'] ) ? (string) $field['default'] : null,
					),
					static function ( $part ): bool {
						return null !== $part;
					}
				);
			}
			$reply['sources'][] = array(
				'source'   => (string) $id,
				'label'    => wp_strip_all_tags( (string) $source['label'] ),
				'type'     => (string) $source['type'],
				'settings' => (object) $settings,
			);
		}
		if ( isset( $input['address'] ) ) {
			$path            = Structure::path( $items, (string) $input['address'] );
			$element         = $path[ count( $path ) - 1 ];
			$reply['fields'] = array();
			foreach ( Dynamic_Content::fields( $element['tag'] ) as $field => $type ) {
				$reply['fields'][] = array(
					'field' => $field,
					'type'  => $type,
				);
			}
		}
		return $reply;
	}

	/** Every bound field of a layout. */
	private static function bindings( array $items, string $prefix = '' ): array {
		$found = array();
		foreach ( array_values( $items ) as $index => $item ) {
			if ( Bridge::is_text( $item ) ) {
				continue;
			}
			$address = $prefix . $index;
			foreach ( Dynamic_Content::bound( $item ) as $field ) {
				$stored  = Dynamic_Content::BODY === $field && ! isset( $item['atts'][ $field ] ) ? $item['content'] : ( $item['atts'][ $field ] ?? '' );
				$binding = Dynamic_Content::read( (string) $stored );
				if ( null !== $binding ) {
					$found[] = array(
						'address' => $address,
						'module'  => $item['tag'],
						'field'   => $field,
					) + $binding;
				}
			}
			$found = array_merge( $found, self::bindings( $item['children'], $address . '.' ) );
		}
		return $found;
	}

	public static function set_dynamic( array $input ): array {
		$post_id  = (int) $input['post_id'];
		$changes  = array();
		$warnings = array();
		$reply    = Layout_Writer::edit(
			$post_id,
			(string) $input['version'],
			! empty( $input['dry_run'] ),
			static function ( string $content, array $items ) use ( $input, $post_id, &$changes, &$warnings ): array {
				$sources  = Dynamic_Content::sources( $post_id );
				$elements = array();
				foreach ( $input['fields'] as $wanted ) {
					$elements[ (string) $wanted['address'] ][] = $wanted;
				}
				$edits = array();
				foreach ( $elements as $address => $fields ) {
					$address = (string) $address;
					$path    = Structure::path( $items, $address );
					$element = $path[ count( $path ) - 1 ];
					$bound   = Dynamic_Content::bound( $element );
					$set     = array();
					$done    = array();
					foreach ( $fields as $wanted ) {
						$field = (string) $wanted['field'];
						if ( isset( $done[ $field ] ) ) {
							throw new Refusal( sprintf( 'Element %1$s: field "%2$s" is listed twice.', $address, $field ) );
						}
						$done[ $field ] = true;
						try {
							$change = self::bind( $element, $path, $field, $wanted, $sources, $post_id );
						} catch ( Refusal $e ) {
							throw new Refusal( sprintf( 'Element %1$s, field "%2$s": %3$s', $address, $field, $e->getMessage() ) );
						}
						if ( $change['in_body'] ) {
							$edits[ $element['content_at'] ] = array( $element['content_at'], strlen( (string) $element['content'] ), (string) $change['stored'] );
						} else {
							$set[ $field ] = $change['stored'];
						}
						$bound = array_values( array_diff( $bound, array( $field ) ) );
						if ( null !== $change['stored'] ) {
							$bound[] = $field;
							if ( Dynamic_Content::loses_html( $post_id, (array) ( $wanted['settings'] ?? array() ) ) ) {
								$warnings[] = sprintf( 'Element %1$s, field "%2$s": the author of this post may not post any HTML, so Divi drops most tags of these settings when it shows the page.', $address, $field );
							}
						}
						$changes[] = array(
							'address'  => $address,
							'module'   => $element['tag'],
							'field'    => $field,
							'source'   => (string) $wanted['source'],
							'previous' => $change['previous'],
						);
					}
					$set[ Dynamic_Content::LIST_ATTRIBUTE ] = array() === $bound ? null : implode( ',', $bound );
					$edits[ $element['start'] ]             = Opening_Tag::edit( $content, $element, $address, $set );
				}
				return $edits;
			}
		);
		$reply['changes'] = $changes;
		return Layout_Writer::with_warnings( array_diff_key( $reply, array( 'warnings' => 1 ) ), array_merge( $reply['warnings'] ?? array(), $warnings ) );
	}

	/** What a field of an element will store, and what it stores now. */
	private static function bind( array $element, array $path, string $field, array $wanted, array $sources, int $post_id ): array {
		$type = Dynamic_Content::accepts( $element['tag'], $field );
		if ( null === $type ) {
			throw new Refusal( sprintf( '%1$s takes no dynamic content there. Its fields that do: %2$s.', $element['tag'], implode( ', ', array_keys( Dynamic_Content::fields( $element['tag'] ) ) ) ) );
		}
		$refusal = Bridge::bind_refusal( $path, $field );
		if ( null !== $refusal ) {
			throw new Refusal( $refusal );
		}
		// Some modules have an attribute called content. For the others it is the text between their tags.
		$in_body = Dynamic_Content::BODY === $field && ! isset( $element['atts'][ $field ] ) && 'tiny_mce' === ( Site_Styles::fields( $element['tag'] )[ $field ]['type'] ?? '' );
		if ( $in_body ) {
			if ( $element['content_at'] < 0 ) {
				throw new Refusal( 'the element has no closing tag, so it has no text. Open and save the page in the Visual Builder first.' );
			}
			foreach ( $element['children'] as $child ) {
				if ( ! Bridge::is_text( $child ) ) {
					throw new Refusal( 'the element holds other elements instead of text.' );
				}
			}
		}
		$present = $in_body ? (string) $element['content'] : ( $element['atts'][ $field ] ?? null );
		$binding = null === $present || ! in_array( $field, Dynamic_Content::bound( $element ), true ) ? null : Dynamic_Content::read( (string) $present );
		$source  = (string) $wanted['source'];
		if ( '' === $source && null === $binding ) {
			throw new Refusal( 'it has no dynamic content to remove.' );
		}
		if ( '' === $source && ! empty( (array) ( $wanted['settings'] ?? array() ) ) ) {
			throw new Refusal( 'settings go with a source.' );
		}
		return array(
			'in_body'  => $in_body,
			'stored'   => '' === $source ? null : Dynamic_Content::value( $sources, $type, $source, (array) ( $wanted['settings'] ?? array() ), $post_id ),
			'previous' => $binding ?? $present,
		);
	}

	public static function set_conditions( array $input ): array {
		$post_id = (int) $input['post_id'];
		$address = (string) $input['address'];
		$dry_run = ! empty( $input['dry_run'] );
		$told    = array();
		if ( ! isset( $input['conditions'] ) && ! $dry_run ) {
			throw new Refusal( 'Send conditions, or dry_run to read the present ones.' );
		}
		$reply = Layout_Writer::edit(
			$post_id,
			(string) $input['version'],
			$dry_run,
			static function ( string $content, array $items ) use ( $input, $address, &$told ): array {
				$path    = Structure::path( $items, $address );
				$element = $path[ count( $path ) - 1 ];
				if ( ! isset( Site_Styles::fields( $element['tag'] )[ Display_Conditions::ATTRIBUTE ] ) ) {
					throw new Refusal( sprintf( 'Element %1$s: %2$s has no display conditions.', $address, $element['tag'] ) );
				}
				$refusal = Bridge::restyle_refusal( $path, array( Display_Conditions::ATTRIBUTE ), false );
				if ( null !== $refusal ) {
					throw new Refusal( sprintf( 'Element %1$s cannot be changed: %2$s', $address, $refusal ) );
				}
				$stored = (string) ( $element['atts'][ Display_Conditions::ATTRIBUTE ] ?? '' );
				$before = Display_Conditions::decode( $stored );
				if ( null === $before ) {
					throw new Refusal( sprintf( 'Element %s holds display conditions in a form that cannot be read here. Change them in the Visual Builder.', $address ) );
				}
				$after = isset( $input['conditions'] ) ? Display_Conditions::planned( $before, $input['conditions'], $input['match'] ?? null ) : $before;
				$told  = array(
					'match'      => Display_Conditions::match( $after ),
					'conditions' => array_map( array( Display_Conditions::class, 'describe' ), $after ),
					'previous'   => array_map( array( Display_Conditions::class, 'describe' ), $before ),
				);
				if ( $after === $before ) {
					return array();
				}
				return array( $element['start'] => Opening_Tag::edit( $content, $element, $address, array( Display_Conditions::ATTRIBUTE => array() === $after ? null : Display_Conditions::encode( $after ) ) ) );
			}
		);
		if ( ! $dry_run ) {
			Display_Conditions::track_visits( $post_id );
		}
		$notes    = Display_Conditions::warnings( $told['conditions'] );
		$warnings = array_merge( $reply['warnings'] ?? array(), $notes );
		return Layout_Writer::with_warnings( array_diff_key( $reply, array( 'warnings' => 1 ) ) + $told, $warnings );
	}
}
