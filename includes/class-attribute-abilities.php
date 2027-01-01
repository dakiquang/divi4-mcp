<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Removes or replaces settings of many elements at once, and locks elements. */
final class Attribute_Abilities {

	/** Attributes that say what an element is or are kept in step with others. Names that start with "_" too. */
	const INTERNAL = array( 'type', 'fb_built', 'column_structure', 'specialty', 'specialty_columns', 'saved_specialty_column_type', 'fullwidth', 'global_module', 'global_parent', 'global_colors_info', 'locked', 'admin_label', 'template_type', 'theme_builder_area', 'ab_goal', 'ab_subject', 'ab_subject_id', 'nonconvertible', 'saved_tabs' );

	/** What Divi stores beside a setting to say that its values for devices, hover or sticky are on. */
	const SWITCHES = array(
		'_last_edited'     => array( '_tablet', '_phone' ),
		'__hover_enabled'  => array( '__hover' ),
		'__sticky_enabled' => array( '__sticky' ),
	);

	public static function register(): void {
		$post_id   = array(
			'type'    => 'integer',
			'minimum' => 1,
		);
		$addresses = array(
			'type'        => 'array',
			'minItems'    => 1,
			'maxItems'    => 200,
			'uniqueItems' => true,
			'items'       => array(
				'type'    => 'string',
				'pattern' => Dynamic_Abilities::ADDRESS,
			),
		);
		$list      = array(
			'type'  => 'array',
			'items' => array( 'type' => 'object' ),
		);
		$saved     = array(
			'saved'               => array( 'type' => 'boolean' ),
			'version'             => array( 'type' => 'string' ),
			'restore_revision_id' => array( 'type' => 'integer' ),
			'changes'             => $list,
			'skipped'             => $list,
		);
		$can       = array( Page_Abilities::class, 'can_edit' );

		Ability::register(
			'change-attributes',
			array(
				'label'       => 'Remove or replace settings on a Divi 4 page',
				'description' => 'Removes style settings, such as colors, fonts, spacing or backgrounds, from the sections, rows or modules of a page, so they follow their preset or Divi\'s default again, or replaces one value of a setting with another everywhere on the page. Limit it with modules or elements. Lists each change, and each place it left alone with the reason. For texts and images use replace-in-layout.',
				'properties'  => array(
					'post_id'  => $post_id,
					'version'  => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'settings' => array(
						'type'     => 'array',
						'minItems' => 1,
						'maxItems' => 50,
						'items'    => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'required'             => array( 'name' ),
							'properties'           => array(
								'name'           => array(
									'type'        => 'string',
									'pattern'     => '^[a-zA-Z0-9_-]+$',
									'description' => 'Such as background_image or header_font_size_phone.',
								),
								'from'           => array(
									'type'        => 'string',
									'description' => 'Only where the setting has exactly this value. Required with `to`.',
								),
								'to'             => array(
									'type'        => 'string',
									'minLength'   => 1,
									'description' => 'The new value. Left out, the setting is removed.',
								),
								'all_states'     => array(
									'type'        => 'boolean',
									'default'     => false,
									'description' => 'Also its values for tablet, phone, hover and sticky.',
								),
								'expected_count' => array(
									'type'        => 'integer',
									'minimum'     => 0,
									'description' => 'Refuse when another number of values would change.',
								),
							),
						),
					),
					'modules'  => array(
						'type'        => 'array',
						'minItems'    => 1,
						'maxItems'    => 50,
						'items'       => array(
							'type'    => 'string',
							'pattern' => '^[a-z0-9_]+$',
						),
						'description' => 'Only elements of these types, such as et_pb_button.',
					),
					'elements' => array( 'description' => 'Only these elements, by address. What they hold is left alone.' ) + $addresses,
					'dry_run'  => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'settings' ),
				'can'         => $can,
				'run'         => array( self::class, 'change' ),
				'output'      => $saved,
			)
		);
		Ability::register(
			'lock-elements',
			array(
				'label'       => 'Lock or unlock Divi elements',
				'description' => 'Locks sections, rows or modules, so nobody, such as a client, edits them or what they hold in the Divi Builder before unlocking them, or unlocks them.',
				'properties'  => array(
					'post_id'  => $post_id,
					'version'  => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'elements' => $addresses,
					'locked'   => array(
						'type'        => 'boolean',
						'description' => 'true locks, false unlocks.',
					),
					'dry_run'  => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'elements', 'locked' ),
				'can'         => $can,
				'run'         => array( self::class, 'lock' ),
				'output'      => $saved,
			)
		);
	}

	public static function change( array $input ): array {
		$settings = array();
		foreach ( $input['settings'] as $setting ) {
			$name = strtolower( (string) $setting['name'] );
			if ( isset( $settings[ $name ] ) ) {
				throw new Refusal( sprintf( 'Setting "%s" is listed twice.', $name ) );
			}
			if ( isset( $setting['to'] ) && ( ! isset( $setting['from'] ) || $setting['to'] === $setting['from'] ) ) {
				throw new Refusal( sprintf( 'Setting "%s": send the present value in from, and another one in to.', $name ) );
			}
			self::require_changeable( $name );
			$settings[ $name ] = $setting;
		}
		$done  = array();
		$reply = Layout_Writer::edit(
			(int) $input['post_id'],
			(string) $input['version'],
			! empty( $input['dry_run'] ),
			static function ( string $content, array $items ) use ( $input, $settings, &$done ): array {
				$paths = self::elements( $items );
				if ( isset( $input['elements'] ) ) {
					$wanted = array();
					foreach ( $input['elements'] as $address ) {
						$wanted[ (string) $address ] = Structure::path( $items, (string) $address );
					}
					$paths = $wanted;
				}
				$edits   = array();
				$changes = array();
				$skipped = array();
				$counts  = array_fill_keys( array_keys( $settings ), 0 );
				foreach ( $paths as $address => $path ) {
					$address = (string) $address;
					$element = $path[ count( $path ) - 1 ];
					if ( isset( $input['modules'] ) && ! in_array( $element['tag'], $input['modules'], true ) ) {
						continue;
					}
					$set    = array();
					$stored = Attributes::of( $element );
					foreach ( $settings as $name => $setting ) {
						$name = (string) $name;
						foreach ( self::planned( $stored, $name, $setting ) as $attribute => $value ) {
							$attribute = (string) $attribute;
							if ( null !== $value && Site_Styles::is_css_declarations( $element['tag'], $attribute ) ) {
								$value = Site_Styles::closed_css( $value );
							}
							$reason    = self::refusal( $path, $attribute, $value, $stored[ $attribute ][2] );
							$place     = array(
								'address' => $address,
								'module'  => $element['tag'],
								'name'    => $attribute,
							);
							if ( null !== $reason ) {
								$skipped[] = $place + array( 'reason' => $reason );
								continue;
							}
							if ( array_key_exists( $attribute, $set ) ) {
								throw new Refusal( sprintf( 'Setting "%s" is listed twice, once by its own name and once with all_states.', $attribute ) );
							}
							$set[ $attribute ] = $value;
							$changes[]         = $place + array(
								'before' => ( new Stored_Text( $stored[ $attribute ][1], true ) )->html(),
								'after'  => $value,
							);
							$counts[ $name ] += preg_match( self::switch_names(), $attribute ) && $attribute !== $name ? 0 : 1;
						}
					}
					if ( array() !== $set ) {
						$edits[ $element['start'] ] = Opening_Tag::edit( $content, $element, $address, $set + self::colors_index( $element, $set ) );
					}
				}
				foreach ( $settings as $name => $setting ) {
					if ( isset( $setting['expected_count'] ) && $counts[ $name ] !== $setting['expected_count'] ) {
						throw new Refusal( sprintf( 'Setting "%1$s" would change %2$d values, not %3$d, so nothing was changed.', $name, $counts[ $name ], $setting['expected_count'] ) . self::left_alone( $skipped ) );
					}
				}
				if ( array() === $edits ) {
					throw new Refusal( 'Nothing was changed: no element has these settings with these values. wp_get_page_layout shows what an element has.' . self::left_alone( $skipped ) );
				}
				$done = array(
					'changes' => $changes,
					'skipped' => $skipped,
				);
				return $edits;
			}
		);
		return $reply + $done;
	}

	public static function lock( array $input ): array {
		$locked = (bool) $input['locked'];
		if ( ! et_pb_is_allowed( 'lock_module' ) ) {
			throw new Refusal( 'Divi\'s Role Editor does not give this account "Lock Item" (Divi › Role Editor).' );
		}
		$done  = array();
		$reply = Layout_Writer::edit(
			(int) $input['post_id'],
			(string) $input['version'],
			! empty( $input['dry_run'] ),
			static function ( string $content, array $items ) use ( $input, $locked, &$done ): array {
				$edits = array();
				$done  = array(
					'changes' => array(),
					'skipped' => array(),
				);
				foreach ( $input['elements'] as $address ) {
					$address = (string) $address;
					$path    = Structure::path( $items, $address );
					$element = $path[ count( $path ) - 1 ];
					$parent  = $path[ count( $path ) - 2 ]['tag'] ?? '';
					$place   = array(
						'address' => $address,
						'module'  => $element['tag'],
					);
					if ( in_array( $element['tag'], array( 'et_pb_column', 'et_pb_column_inner' ), true ) || ( '' !== $parent && ! in_array( $parent, Library::STRUCTURE, true ) ) ) {
						throw new Refusal( sprintf( 'Element %1$s: Divi locks sections, rows and modules, not a %2$s on its own.', $address, $element['tag'] ) );
					}
					$refusal = Bridge::restyle_refusal( $path, array(), false );
					if ( null !== $refusal ) {
						throw new Refusal( sprintf( 'Element %1$s cannot be changed: %2$s', $address, $refusal ) );
					}
					$now = 'on' === ( $element['atts']['locked'] ?? '' );
					if ( $now === $locked ) {
						$done['skipped'][] = $place + array( 'reason' => $locked ? 'it is locked already.' : 'it is not locked itself; an element around it may be.' );
						continue;
					}
					$edits[ $element['start'] ] = Opening_Tag::edit( $content, $element, $address, array( 'locked' => $locked ? 'on' : null ) );
					$done['changes'][]          = $place + array( 'locked' => $locked );
				}
				if ( array() === $edits ) {
					throw new Refusal( sprintf( 'Nothing was changed: these elements are %s already.', $locked ? 'locked' : 'unlocked' ) );
				}
				return $edits;
			}
		);
		return $reply + $done;
	}

	/** Every element of a layout, as address => its path. */
	private static function elements( array $items, array $path = array(), string $prefix = '' ): array {
		$found = array();
		foreach ( array_values( $items ) as $index => $item ) {
			if ( ! Bridge::is_text( $item ) ) {
				$own                       = array_merge( $path, array( $item ) );
				$found[ $prefix . $index ] = $own;
				$found                    += self::elements( $item['children'], $own, $prefix . $index . '.' );
			}
		}
		return $found;
	}

	private static function require_changeable( string $name ): void {
		$base = (string) preg_replace( Site_Styles::STATES, '', $name );
		if ( Dynamic_Content::LIST_ATTRIBUTE === $name ) {
			throw new Refusal( 'Dynamic content is changed with set-dynamic-content.' );
		}
		if ( Display_Conditions::ATTRIBUTE === $name ) {
			throw new Refusal( 'Display conditions are changed with set-display-conditions.' );
		}
		if ( '_module_preset' === $name ) {
			throw new Refusal( 'A preset is changed with style-elements.' );
		}
		if ( 'locked' === $name ) {
			throw new Refusal( 'A lock is changed with lock-elements.' );
		}
		if ( '_' === $base[0] || in_array( $base, self::INTERNAL, true ) || in_array( $name, self::INTERNAL, true ) ) {
			throw new Refusal( sprintf( '"%s" belongs to Divi\'s own bookkeeping, not to the settings of an element.', $name ) );
		}
	}

	/** Attributes of an element that one setting changes, as name => new value or null. */
	private static function planned( array $stored, string $name, array $setting ): array {
		$names = empty( $setting['all_states'] ) ? array( $name ) : array( $name, $name . '_tablet', $name . '_phone', $name . '__hover', $name . '__sticky' );
		$plan  = array();
		foreach ( $names as $one ) {
			if ( isset( $stored[ $one ] ) && ( ! isset( $setting['from'] ) || in_array( $stored[ $one ][1], array( $setting['from'], self::encoded( $setting['from'] ) ), true ) ) ) {
				$plan[ $one ] = $setting['to'] ?? null;
			}
		}
		if ( array() === $plan || isset( $setting['to'] ) ) {
			return $plan;
		}
		// A switch without the values it switches on says nothing.
		$base = (string) preg_replace( Site_Styles::STATES, '', $name );
		foreach ( self::SWITCHES as $switch => $states ) {
			$gone = false;
			$left = false;
			foreach ( $states as $state ) {
				$gone = $gone || array_key_exists( $base . $state, $plan );
				$left = $left || ( isset( $stored[ $base . $state ] ) && ! array_key_exists( $base . $state, $plan ) );
			}
			if ( $gone && ! $left && isset( $stored[ $base . $switch ] ) && ! array_key_exists( $base . $switch, $plan ) ) {
				$plan[ $base . $switch ] = null;
			}
		}
		return $plan;
	}

	private static function switch_names(): string {
		return '/(?:' . implode( '|', array_keys( self::SWITCHES ) ) . ')$/';
	}

	/** The way Divi writes characters that a shortcode cannot hold. */
	private static function encoded( string $value ): string {
		return str_replace( array( '\\', '"', '[', ']' ), array( '%92', '%22', '%91', '%93' ), $value );
	}

	/** Why this attribute of the last element of a path stays as it is, or null. */
	private static function refusal( array $path, string $attribute, ?string $value, bool $readable ): ?string {
		$element = $path[ count( $path ) - 1 ];
		$fields  = Site_Styles::fields( $element['tag'] ) ?? array();
		$base    = (string) preg_replace( Site_Styles::STATES, '', $attribute );
		$base    = isset( $fields[ $base ] ) ? $base : $attribute;
		$refusal = Bridge::restyle_refusal( $path, array(), false );
		if ( null !== $refusal ) {
			return $refusal;
		}
		if ( ! isset( $fields[ $base ] ) ) {
			return sprintf( '%s has no such setting; it may be left from an add-on or an old version of Divi.', $element['tag'] );
		}
		if ( in_array( $base, Dynamic_Content::bound( $element ), true ) ) {
			return 'it is filled by dynamic content; change that with set-dynamic-content.';
		}
		$refusal = Bridge::replace_field_refusal( $element, $attribute, $base );
		if ( null !== $refusal || null === $value ) {
			return $refusal;
		}
		if ( ! $readable ) {
			return 'WordPress does not read this value the way it is stored; correct it in the Divi Builder.';
		}
		$type = (string) ( $fields[ $base ]['type'] ?? '' );
		if ( in_array( $type, Site_Styles::CONTENT_TYPES, true ) ) {
			throw new Refusal( sprintf( 'Setting "%s" holds content, not style. Replace it with replace-in-layout or wp_update_page_layout.', $attribute ) );
		}
		$problem = 'select_icon' === $type ? ( Icons::is_value( $value ) ? null : sprintf( 'setting "%s" takes an icon from find-icons.', $attribute ) ) : Site_Styles::setting_refusal( $element['tag'], $attribute, $value );
		$problem = $problem ?? ( array() === Site_Styles::color_ids( $value ) ? null : Bridge::color_refusal() );
		if ( null !== $problem ) {
			throw new Refusal( sprintf( 'The new value cannot be used: %s', $problem ) );
		}
		return null;
	}

	/** Divi's index of global colors, when the change adds or removes the use of one. */
	public static function colors_index( array $element, array $set ): array {
		$ids = array();
		foreach ( $set as $name => $value ) {
			$ids = array_merge( $ids, Site_Styles::color_ids( (string) $value ), Site_Styles::color_ids( (string) ( $element['atts'][ $name ] ?? '' ) ) );
		}
		if ( array() === $ids ) {
			return array();
		}
		$info = Site_Styles::colors_info( array_filter( array_merge( $element['atts'], $set ), 'is_string' ) );
		return array( 'global_colors_info' => self::encoded( $info ) );
	}

	private static function left_alone( array $skipped ): string {
		$places = array();
		foreach ( array_slice( $skipped, 0, 5 ) as $place ) {
			$places[] = sprintf( 'element %1$s, %2$s: %3$s', $place['address'], $place['name'], $place['reason'] );
		}
		return array() === $places ? '' : sprintf( ' Found but left alone (%1$d): %2$s', count( $skipped ), implode( ' ', $places ) );
	}
}
