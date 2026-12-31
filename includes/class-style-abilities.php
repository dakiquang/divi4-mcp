<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Global colors and presets of the site, and their use on a page. */
final class Style_Abilities {

	public static function register(): void {
		$read = static function (): bool {
			return current_user_can( 'edit_posts' );
		};
		Ability::register(
			'list-global-colors',
			array(
				'label'       => 'List Divi global colors',
				'description' => 'Lists the global colors of the site. The four from the Customizer are read-only here. Use an ID with style-elements or in a preset.',
				'readonly'    => true,
				'properties'  => array(),
				'can'         => $read,
				'run'         => array( self::class, 'list_colors' ),
				'output'      => array(
					'version' => array( 'type' => 'string' ),
					'colors'  => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
			)
		);
		Ability::register(
			'update-global-colors',
			array(
				'label'       => 'Change Divi global colors',
				'description' => 'Adds global colors or changes existing ones, on every page that uses them. Send all changes in one call. Undo with undo-site-change and the `change_id` of the reply.',
				'destructive' => true,
				'properties'  => array(
					'version' => Ability::version_property( 'list-global-colors' ),
					'colors'  => array(
						'type'     => 'array',
						'minItems' => 1,
						'maxItems' => 50,
						'items'    => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'required'             => array( 'color' ),
							'properties'           => array(
								'id'    => array(
									'type'        => 'string',
									'description' => 'ID of the color to change. Leave out to add a new color.',
								),
								'color' => array(
									'type'        => 'string',
									'description' => 'Such as #1a2b3c or rgba(26,43,60,0.5).',
								),
							),
						),
					),
					'dry_run' => Ability::dry_run_property(),
				),
				'required'    => array( 'version', 'colors' ),
				'can'         => static function (): bool {
					return current_user_can( 'edit_theme_options' );
				},
				'run'         => array( self::class, 'update_colors' ),
				'output'      => self::change_output(),
			)
		);
		Ability::register(
			'list-presets',
			array(
				'label'       => 'List Divi presets',
				'description' => 'Lists the presets of every module, or of one module with all their settings.',
				'readonly'    => true,
				'properties'  => array(
					'module' => self::module_property( 'Leave out for a list without settings.' ),
				),
				'can'         => $read,
				'run'         => array( self::class, 'list_presets' ),
				'output'      => array(
					'version' => array( 'type' => 'string' ),
					'modules' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
			)
		);
		Ability::register(
			'update-presets',
			array(
				'label'       => 'Change Divi presets',
				'description' => 'Adds presets, changes their settings or makes one the default of its module. This changes every page that uses the preset; a default applies to all elements of that module without a preset. Send all changes in one call. Undo with undo-site-change and the `change_id` of the reply.',
				'destructive' => true,
				'properties'  => array(
					'version' => Ability::version_property( 'list-presets' ),
					'changes' => array(
						'type'     => 'array',
						'minItems' => 1,
						'maxItems' => 50,
						'items'    => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'required'             => array( 'module' ),
							'properties'           => array(
								'module'       => self::module_property( 'Variants have their own presets: et_pb_section_fullwidth, et_pb_section_specialty, et_pb_slide_fullwidth, et_pb_column_specialty.' ),
								'preset_id'    => array(
									'type'        => 'string',
									'description' => 'ID from list-presets. Leave out to add a preset.',
								),
								'name'         => array(
									'type'        => 'string',
									'description' => 'Required for a new preset.',
								),
								'settings'     => array(
									'type'                 => 'object',
									'description'          => 'Style settings to set, such as {"header_font_size": "32px", "background_color": "gcid-..."}. null removes one. Others stay as they are.',
									'additionalProperties' => array( 'type' => array( 'string', 'null' ) ),
								),
								'make_default' => array( 'type' => 'boolean' ),
							),
						),
					),
					'dry_run' => Ability::dry_run_property(),
				),
				'required'    => array( 'version', 'changes' ),
				'can'         => static function (): bool {
					return current_user_can( 'switch_themes' );
				},
				'run'         => array( self::class, 'update_presets' ),
				'output'      => self::change_output(),
			)
		);
		Ability::register(
			'inspect-styles',
			array(
				'label'       => 'Find where Divi colors and presets are used',
				'description' => 'Shows what a change of a global color or preset reaches: the pages, Library items and Theme Builder layouts that use it and how many elements in each. Send color_id, or module with preset_id. Without them it counts the uses of every color and preset. With repeated it lists elements that have the same Design settings instead, which promote-styles can turn into a preset. When `done` is false, call again with `next_cursor` and add the parts up. A color or preset is unused only when `done` is true, `layouts_unread` is 0 in every part, neither `places` nor `hidden` has a use, and for a color `presets` is empty.',
				'readonly'    => true,
				'properties'  => array(
					'color_id'  => array(
						'type'        => 'string',
						'pattern'     => '^gcid-[0-9a-zA-Z-]+$',
						'description' => 'ID from list-global-colors.',
					),
					'module'    => self::module_property( 'Goes with preset_id.' ),
					'preset_id' => array(
						'type'        => 'string',
						'minLength'   => 1,
						'description' => 'ID from list-presets.',
					),
					'repeated'  => array(
						'type'        => 'boolean',
						'default'     => false,
						'description' => 'List Design settings that more than one element of the same type has. Send it without a color or preset.',
					),
					'post_id'   => array(
						'type'        => 'integer',
						'minimum'     => 1,
						'description' => 'With repeated: look at this page only.',
					),
					'cursor'    => array(
						'type'        => 'string',
						'pattern'     => '^[0-9]+-[0-9a-f]{16}$',
						'description' => 'The next_cursor of the previous part.',
					),
				),
				'can'         => $read,
				'run'         => array( self::class, 'inspect_styles' ),
				'output'      => array(
					'done'            => array( 'type' => 'boolean' ),
					'next_cursor'     => array( 'type' => array( 'string', 'null' ) ),
					'layouts_checked' => array( 'type' => 'integer' ),
					'layouts_unread'  => array( 'type' => 'integer' ),
				),
			)
		);
		Ability::register(
			'style-elements',
			array(
				'label'       => 'Use presets and global colors on a Divi 4 page',
				'description' => 'Gives elements of a page a preset, or sets color fields to a global color, so they follow later changes of it. Also sets icons, and the ID that a link such as #contact leads to.',
				'properties'  => array(
					'post_id'  => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version'  => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'elements' => array(
						'type'     => 'array',
						'minItems' => 1,
						'maxItems' => 100,
						'items'    => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'required'             => array( 'address' ),
							'properties'           => array(
								'address'       => array(
									'type'    => 'string',
									'pattern' => '^[0-9]+(\.[0-9]+)*$',
								),
								'preset_id'     => array(
									'type'        => 'string',
									'description' => 'ID from list-presets, or "default".',
								),
								'global_colors' => array(
									'type'                 => 'object',
									'description'          => 'Color field to global color ID, such as {"background_color": "gcid-primary-color"}.',
									'additionalProperties' => array( 'type' => 'string' ),
								),
								'icons'         => array(
									'type'                 => 'object',
									'description'          => 'Icon field to a value from find-icons, such as {"font_icon": "&#x24;||divi||400"}. "" removes the icon. A blurb shows its icon only with use_icon on, a button with custom_button on.',
									'additionalProperties' => array( 'type' => 'string' ),
								),
								'css_id'        => array(
									'type'        => 'string',
									'pattern'     => '^([A-Za-z][A-Za-z0-9_-]{0,63})?$',
									'description' => 'ID for links, without "#", such as contact. Used once on a page. "" removes it.',
								),
							),
						),
					),
					'dry_run'  => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'elements' ),
				'can'         => array( Page_Abilities::class, 'can_edit' ),
				'run'         => array( self::class, 'style_elements' ),
				'output'      => array(
					'saved'               => array( 'type' => 'boolean' ),
					'version'             => array( 'type' => 'string' ),
					'restore_revision_id' => array( 'type' => 'integer' ),
				),
			)
		);
	}

	private static function module_property( string $more ): array {
		return array(
			'type'        => 'string',
			'pattern'     => '^[a-z0-9_]+$',
			'description' => 'Module such as et_pb_button. ' . $more,
		);
	}

	private static function change_output(): array {
		return array(
			'saved'     => array( 'type' => 'boolean' ),
			'version'   => array( 'type' => 'string' ),
			'changes'   => array(
				'type'  => 'array',
				'items' => array( 'type' => 'object' ),
			),
			'change_id' => array( 'type' => array( 'string', 'null' ) ),
		);
	}

	public static function list_colors(): array {
		Site_Styles::require_support();
		Site_Styles::forget_loaded();
		$colors = array();
		foreach ( Site_Styles::active_colors() as $id => $color ) {
			$customizer = in_array( $id, Site_Styles::CUSTOMIZER_COLORS, true );
			$colors[]   = array(
				'id'       => $id,
				'color'    => $color,
				'editable' => ! $customizer,
			);
		}
		return array(
			'version' => Site_Styles::version( Site_Styles::colors() ),
			'colors'  => $colors,
		);
	}

	public static function update_colors( array $input ): array {
		$dry_run = ! empty( $input['dry_run'] );
		return Site_Styles::change(
			$dry_run,
			static function () use ( $input, $dry_run ): array {
				$refusal = Bridge::color_refusal();
				if ( null !== $refusal ) {
					throw new Refusal( $refusal );
				}
				$colors = Site_Styles::colors();
				self::same_version( $colors, (string) $input['version'], 'global colors', 'list-global-colors' );
				$changes = array();
				foreach ( $input['colors'] as $change ) {
					$color = trim( (string) $change['color'] );
					$id    = (string) ( $change['id'] ?? '' );
					if ( ! Site_Styles::is_color( $color ) ) {
						throw new Refusal( sprintf( '"%s" is not a color such as #1a2b3c or rgba(26,43,60,0.5).', $color ) );
					}
					if ( in_array( $id, Site_Styles::CUSTOMIZER_COLORS, true ) ) {
						throw new Refusal( sprintf( '%s is set in the Customizer, so change it there.', $id ) );
					}
					if ( '' === $id ) {
						$id            = 'gcid-' . wp_generate_uuid4();
						$colors[ $id ] = array( 'active' => 'yes' );
					} elseif ( ! isset( $colors[ $id ] ) || 'no' === ( $colors[ $id ]['active'] ?? 'yes' ) ) {
						throw new Refusal( sprintf( 'There is no active global color %s. Use list-global-colors.', $id ) );
					}
					$changes[]              = array(
						'id'       => $dry_run && ! isset( $colors[ $id ]['color'] ) ? null : $id,
						'color'    => $color,
						'previous' => $colors[ $id ]['color'] ?? null,
					);
					$colors[ $id ]['color'] = $color;
				}
				$change_id = $dry_run ? null : Site_Changes::record(
					'update-global-colors',
					'colors',
					array_intersect_key( $colors, array_flip( array_column( $changes, 'id' ) ) ),
					static function () use ( $colors ): void {
						Site_Styles::save_colors( $colors );
					}
				);
				return array(
					'dry_run'   => $dry_run,
					'saved'     => ! $dry_run,
					'version'   => Site_Styles::version( Site_Styles::colors() ),
					'changes'   => $changes,
					'change_id' => $change_id,
				) + self::next_step( $dry_run );
			}
		);
	}

	public static function list_presets( array $input ): array {
		Site_Styles::require_support();
		Site_Styles::forget_loaded();
		$presets = Site_Styles::presets();
		$only    = $input['module'] ?? null;
		$modules = array();
		foreach ( (array) $presets as $module => $data ) {
			if ( null !== $only && $only !== $module ) {
				continue;
			}
			$list = array();
			foreach ( (array) ( $data->presets ?? array() ) as $id => $preset ) {
				$preset = (object) $preset;
				$list[] = array(
					'preset_id' => (string) $id,
					'name'      => (string) ( $preset->name ?? '' ),
					'default'   => (string) $id === (string) ( $data->default ?? '_initial' ),
				) + ( null === $only ? array( 'settings_count' => count( (array) ( $preset->settings ?? array() ) ) ) : array( 'settings' => (object) ( $preset->settings ?? array() ) ) );
			}
			$modules[] = array(
				'module'  => (string) $module,
				'presets' => $list,
			);
		}
		return array(
			'version' => Site_Styles::version( $presets ),
			'modules' => $modules,
		);
	}

	public static function inspect_styles( array $input ): array {
		$cursor = (string) ( $input['cursor'] ?? '' );
		$color  = $input['color_id'] ?? null;
		$module = $input['module'] ?? null;
		$preset = $input['preset_id'] ?? null;
		if ( ( null === $module ) !== ( null === $preset ) || ( null !== $color && null !== $preset ) ) {
			throw new Refusal( 'Send color_id alone, or module and preset_id together, or none of them.' );
		}
		$repeated = ! empty( $input['repeated'] );
		if ( ( $repeated && ( null !== $color || null !== $preset ) ) || ( isset( $input['post_id'] ) && ( ! $repeated || '' !== $cursor ) ) ) {
			throw new Refusal( 'Send repeated without a color or preset, and post_id only with repeated and without cursor.' );
		}
		$usage = new Style_Usage();
		if ( $repeated ) {
			return $usage->repeated( (int) ( $input['post_id'] ?? 0 ), $cursor );
		}
		if ( null !== $color ) {
			return $usage->of_color( (string) $color, $cursor );
		}
		return null === $preset ? $usage->overview( $cursor ) : $usage->of_preset( (string) $module, (string) $preset, $cursor );
	}

	/** Points a dry run at the tool that shows what the change reaches. */
	private static function next_step( bool $dry_run ): array {
		return $dry_run ? array( 'next' => 'inspect-styles shows which pages, Library items and layouts this change reaches.' ) : array();
	}

	public static function update_presets( array $input ): array {
		$dry_run = ! empty( $input['dry_run'] );
		return Site_Styles::change(
			$dry_run,
			static function () use ( $input, $dry_run ): array {
				$stored = Site_Styles::presets();
				self::same_version( $stored, (string) $input['version'], 'presets', 'list-presets' );
				$presets = Preset_Items::copy( $stored );
				$changes = array();
				$after   = array();
				foreach ( $input['changes'] as $change ) {
					$done      = self::change_preset( $presets, $change );
					$changes[] = $done;
					$module    = $done['module'];
					$id        = $done['preset_id'];

					$after[ $module . '/' . $id ] = $presets->$module->presets->$id;
					if ( ! empty( $change['make_default'] ) ) {
						$after[ $module . '/' . Preset_Items::DEFAULT_ITEM ] = $id;
					}
				}
				$change_id = $dry_run ? null : Site_Changes::record(
					'update-presets',
					'presets',
					$after,
					static function () use ( $presets ): void {
						Site_Styles::save_presets( $presets );
					}
				);
				return array(
					'dry_run'   => $dry_run,
					'saved'     => ! $dry_run,
					'version'   => Site_Styles::version( Site_Styles::presets() ),
					'changes'   => $changes,
					'change_id' => $change_id,
				) + self::next_step( $dry_run );
			}
		);
	}

	private static function change_preset( object $presets, array $change ): array {
		$module = (string) $change['module'];
		$id     = (string) ( $change['preset_id'] ?? '' );
		$name   = trim( wp_strip_all_tags( (string) ( $change['name'] ?? '' ) ) );
		if ( null === Site_Styles::fields( $module ) ) {
			throw new Refusal( sprintf( 'There is no Divi module "%s" on this site.', $module ) );
		}
		if ( ! isset( $presets->$module->presets ) ) {
			$presets->$module = \ET_Builder_Global_Presets_Settings::generate_module_initial_presets_structure( $module, \ET_Builder_Element::get_modules() );
		}
		$all = $presets->$module->presets;
		$now = (int) round( microtime( true ) * 1000 );
		if ( '' === $id ) {
			if ( '' === $name ) {
				throw new Refusal( sprintf( 'A new preset of %s needs a name.', $module ) );
			}
			$id       = wp_generate_uuid4();
			$all->$id = (object) array(
				'name'     => $name,
				'created'  => $now,
				'updated'  => $now,
				'version'  => Bridge::divi_version(),
				'settings' => (object) array(),
			);
		} elseif ( ! isset( $all->$id ) ) {
			throw new Refusal( sprintf( '%1$s has no preset "%2$s". Use list-presets.', $module, $id ) );
		}
		$preset           = $all->$id;
		$preset->settings = (object) ( $preset->settings ?? array() );
		$previous         = array();
		if ( ! empty( $change['settings'] ) ) {
			// Brings an old preset to the present format first, as Divi does when it loads one.
			\ET_Builder_Global_Presets_Settings::migrate_settings_as_module_attributes( $preset, $module );
			foreach ( (array) $change['settings'] as $field => $value ) {
				$field   = (string) $field;
				$refusal = Bridge::style_refusal( Site_Styles::base_module( $module ), (string) preg_replace( Site_Styles::STATES, '', $field ) ) ?? ( null === $value ? null : Site_Styles::setting_refusal( $module, $field, (string) $value ) );
				if ( null !== $refusal ) {
					throw new Refusal( sprintf( 'Preset "%1$s" of %2$s: %3$s', $preset->name, $module, $refusal ) );
				}
				if ( null === $value && ! isset( $preset->settings->$field ) ) {
					continue;
				}
				$previous[ $field ] = $preset->settings->$field ?? null;
				if ( null !== $value && Site_Styles::is_css_declarations( $module, $field ) ) {
					$value = self::closed_css( (string) $value );
				}
				if ( null === $value ) {
					unset( $preset->settings->$field );
				} else {
					$preset->settings->$field = $value;
				}
			}
			$preset->settings->global_colors_info = Site_Styles::colors_info( (array) $preset->settings );
		}
		$before = array(
			'name'    => $preset->name,
			'default' => $presets->$module->default ?? null,
		);
		if ( '' !== $name ) {
			$preset->name = $name;
		}
		$preset->updated = $now;
		if ( ! empty( $change['make_default'] ) ) {
			$presets->$module->default = $id;
		}
		return array(
			'module'           => $module,
			'preset_id'        => $id,
			'name'             => $preset->name,
			'default'          => $id === $presets->$module->default,
			'previous'         => (object) $previous,
			'previous_name'    => $before['name'],
			'previous_default' => $before['default'],
		);
	}

	/** Divi puts its own declarations right after these, so a missing last semicolon breaks both. */
	private static function closed_css( string $css ): string {
		$css = rtrim( $css );
		return '' === $css || ';' === substr( $css, -1 ) ? $css : $css . ';';
	}

	public static function same_version( $stored, string $version, string $what, string $source ): void {
		$current = Site_Styles::version( $stored );
		if ( $current !== $version ) {
			throw new Refusal( sprintf( 'The %1$s changed since they were read (version "%2$s", now "%3$s"). Read them again with %4$s.', $what, $version, $current, $source ) );
		}
	}

	public static function style_elements( array $input ): array {
		return Layout_Writer::edit(
			(int) $input['post_id'],
			(string) $input['version'],
			! empty( $input['dry_run'] ),
			static function ( string $content, array $items ) use ( $input ): array {
				$presets = Site_Styles::presets();
				$colors  = Site_Styles::active_colors();
				$edits   = array();
				$ids     = self::css_ids( $items );
				$new_ids = array();
				foreach ( $input['elements'] as $wanted ) {
					$address = (string) $wanted['address'];
					$path    = Structure::path( $items, $address );
					$element = $path[ count( $path ) - 1 ];
					$set     = array();
					$icons   = array();
					if ( isset( $edits[ $element['start'] ] ) ) {
						throw new Refusal( sprintf( 'Element %s is listed twice.', $address ) );
					}
					if ( isset( $wanted['preset_id'] ) ) {
						$id     = (string) $wanted['preset_id'];
						$module = Site_Styles::preset_module( $path );
						if ( 'default' !== $id && ! isset( $presets->$module->presets->$id ) ) {
							throw new Refusal( sprintf( 'Element %1$s: %2$s has no preset "%3$s". Use list-presets.', $address, $module, $id ) );
						}
						$set['_module_preset'] = $id;
					}
					foreach ( (array) ( $wanted['global_colors'] ?? array() ) as $field => $color ) {
						$type = (string) ( Site_Styles::fields( $element['tag'] )[ $field ]['type'] ?? '' );
						if ( ! in_array( $type, Site_Styles::COLOR_TYPES, true ) ) {
							throw new Refusal( sprintf( 'Element %1$s: "%2$s" is not a color field of %3$s. Its color fields: %4$s.', $address, $field, $element['tag'], implode( ', ', Site_Styles::color_fields( $element['tag'] ) ) ) );
						}
						if ( ! isset( $colors[ $color ] ) ) {
							throw new Refusal( sprintf( 'There is no active global color "%s". Use list-global-colors.', $color ) );
						}
						$set[ (string) $field ] = (string) $color;
					}
					foreach ( (array) ( $wanted['icons'] ?? array() ) as $field => $icon ) {
						if ( ! in_array( (string) $field, Icons::fields( $element['tag'] ), true ) ) {
							throw new Refusal( sprintf( 'Element %1$s: "%2$s" is not an icon field of %3$s. Its icon fields: %4$s.', $address, $field, $element['tag'], implode( ', ', Icons::fields( $element['tag'] ) ) ) );
						}
						if ( '' !== $icon && ! Icons::is_value( (string) $icon ) ) {
							throw new Refusal( sprintf( 'Element %1$s: "%2$s" is not an icon. Take a value from find-icons.', $address, $icon ) );
						}
						$set[ (string) $field ] = '' === $icon ? null : (string) $icon;
						$icons[]                = (string) $field;
					}
					if ( isset( $wanted['css_id'] ) ) {
						if ( ! isset( Site_Styles::fields( $element['tag'] )['module_id'] ) ) {
							throw new Refusal( sprintf( 'Element %1$s: a %2$s cannot have an ID. Give it to the module, column, row or section around it.', $address, $element['tag'] ) );
						}
						$set['module_id']    = trim( (string) $wanted['css_id'] );
						$new_ids[ $address ] = $set['module_id'];
					}
					if ( array() === $set ) {
						throw new Refusal( sprintf( 'Element %s: send preset_id, global_colors, icons or css_id.', $address ) );
					}
					$refusal = Bridge::restyle_refusal( $path, array_diff( array_keys( $set ), $icons ), isset( $wanted['global_colors'] ) );
					foreach ( $icons as $field ) {
						$refusal = $refusal ?? Bridge::replace_field_refusal( $element, $field, $field );
					}
					if ( null !== $refusal ) {
						throw new Refusal( sprintf( 'Element %1$s cannot be changed: %2$s', $address, $refusal ) );
					}
					if ( isset( $wanted['global_colors'] ) ) {
						$set['global_colors_info'] = str_replace( array( '"', '[', ']' ), array( '%22', '%91', '%93' ), Site_Styles::colors_info( $set + $element['atts'] ) );
					}
					$edits[ $element['start'] ] = Opening_Tag::edit( $content, $element, $address, $set );
				}
				$ids = $new_ids + $ids;
				foreach ( $new_ids as $address => $id ) {
					$other = '' === $id ? array() : array_diff( array_keys( $ids, $id, true ), array( $address ) );
					if ( array() !== $other ) {
						throw new Refusal( sprintf( 'Element %1$s: element %2$s has the ID "%3$s" already, and an ID is used once on a page.', $address, reset( $other ), $id ) );
					}
				}
				return $edits;
			}
		);
	}

	/** IDs of the elements of a layout, as address => ID. */
	private static function css_ids( array $items, string $prefix = '' ): array {
		$ids = array();
		foreach ( array_values( $items ) as $index => $item ) {
			if ( Bridge::is_text( $item ) ) {
				continue;
			}
			$address = $prefix . $index;
			if ( '' !== (string) ( $item['atts']['module_id'] ?? '' ) ) {
				$ids[ $address ] = (string) $item['atts']['module_id'];
			}
			$ids += self::css_ids( $item['children'], $address . '.' );
		}
		return $ids;
	}
}
