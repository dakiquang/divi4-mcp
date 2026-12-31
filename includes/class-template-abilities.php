<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Theme Builder templates: where they can be used, new ones and changes. */
final class Template_Abilities {

	public static function register(): void {
		$can = array( Theme_Builder::class, 'can' );
		Ability::register(
			'list-template-conditions',
			array(
				'label'       => 'List Theme Builder conditions and templates',
				'description' => 'Lists the places a Theme Builder template can be used on, and every template with its conditions, layouts and version. Conditions with children, such as single pages, are listed by calling again with parent.',
				'readonly'    => true,
				'properties'  => array(
					'parent' => array(
						'type'        => 'string',
						'description' => 'A condition with children, such as "singular:post_type:page:id:". Returns those, 30 per page.',
					),
					'search' => array(
						'type'        => 'string',
						'description' => 'Only children whose name contains this.',
					),
					'page'   => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
				),
				'can'         => $can,
				'run'         => array( self::class, 'list_conditions' ),
				'output'      => array(
					'conditions' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
					'templates'  => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
			)
		);
		$name = array(
			'type'      => 'string',
			'minLength' => 1,
			'maxLength' => 200,
		);
		Ability::register(
			'create-template',
			array(
				'label'       => 'Create a Theme Builder template',
				'description' => 'Creates a template that is turned off, so no page changes. An area left out uses the layout of the default template, as in the Theme Builder. Edit the layouts with wp_update_page_layout or add-section, passing layout_id as post_id, then turn the template on with update-template.',
				'properties'  => array(
					'name'         => $name,
					'use_on'       => self::conditions_property( 'Places the template is for.' ),
					'exclude_from' => self::conditions_property( 'Places it is not for, although use_on covers them.' ),
					'header'       => self::area_property(),
					'body'         => self::area_property(),
					'footer'       => self::area_property(),
					'dry_run'      => Ability::dry_run_property(),
				),
				'required'    => array( 'name' ),
				'can'         => $can,
				'run'         => array( self::class, 'create' ),
				'output'      => self::output(),
			)
		);
		Ability::register(
			'update-template',
			array(
				'label'       => 'Change a Theme Builder template',
				'description' => 'Changes the name, conditions or areas of a template, or turns it on or off. This changes every page the template is used on. What is left out stays as it is. Undo with undo-site-change and the `change_id` of the reply. The default template of the site cannot be changed here.',
				'destructive' => true,
				'properties'  => array(
					'template_id'  => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version'      => Ability::version_property( 'list-template-conditions' ),
					'name'         => $name,
					'enabled'      => array( 'type' => 'boolean' ),
					'use_on'       => self::conditions_property( 'Replaces the whole list.' ),
					'exclude_from' => self::conditions_property( 'Replaces the whole list.' ),
					'header'       => self::area_property(),
					'body'         => self::area_property(),
					'footer'       => self::area_property(),
					'dry_run'      => Ability::dry_run_property(),
				),
				'required'    => array( 'template_id', 'version' ),
				'can'         => $can,
				'run'         => array( self::class, 'update' ),
				'output'      => self::output(),
			)
		);
	}

	private static function conditions_property( string $description ): array {
		return array(
			'type'        => 'array',
			'maxItems'    => 100,
			'items'       => array( 'type' => 'string' ),
			'description' => $description . ' From list-template-conditions.',
		);
	}

	private static function area_property(): array {
		return array(
			'type'                 => 'object',
			'description'          => 'Send at most one of library_item_id, layout_id, empty and theme.',
			'additionalProperties' => false,
			'properties'           => array(
				'library_item_id' => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'description' => 'Starts a new layout as a copy of this Library layout or section.',
				),
				'layout_id'       => array(
					'type'        => 'integer',
					'minimum'     => 1,
					'description' => 'Uses an existing Theme Builder layout of the same area. Templates that share a layout change together.',
				),
				'empty'           => array(
					'type'        => 'boolean',
					'description' => 'true starts a new empty layout.',
				),
				'theme'           => array(
					'type'        => 'boolean',
					'description' => 'true uses the theme\'s own header or footer, or the page itself for body.',
				),
				'visible'         => array(
					'type'        => 'boolean',
					'description' => 'false hides this area. Default when the area is sent: true.',
				),
			),
		);
	}

	private static function output(): array {
		return array(
			'saved'     => array( 'type' => 'boolean' ),
			'template'  => array( 'type' => 'object' ),
			'change_id' => array( 'type' => array( 'string', 'null' ) ),
		);
	}

	public static function list_conditions( array $input ): array {
		Theme_Builder::require_access();
		if ( isset( $input['parent'] ) ) {
			return array( 'conditions' => Theme_Builder::children( (string) $input['parent'], trim( (string) ( $input['search'] ?? '' ) ), (int) ( $input['page'] ?? 1 ) ) );
		}
		return array(
			'conditions' => Theme_Builder::conditions(),
			'templates'  => array_values( Theme_Builder::templates() ),
		);
	}

	public static function create( array $input ): array {
		$dry_run = ! empty( $input['dry_run'] );
		return Theme_Builder::change(
			$dry_run,
			static function ( array $warnings ) use ( $input, $dry_run ): array {
				$templates = Theme_Builder::templates();
				$template  = array(
					'template_id'  => 0,
					'name'         => '',
					'default'      => false,
					'enabled'      => false,
					'use_on'       => array(),
					'exclude_from' => array(),
					'layouts'      => array_fill_keys(
						array_keys( Theme_Builder::AREAS ),
						array(
							'layout_id' => 0,
							'visible'   => true,
						)
					),
				);
				foreach ( $templates as $other ) {
					if ( $other['default'] ) {
						$template['layouts'] = $other['layouts'];
					}
				}
				return self::apply( $template, $input, $templates, $dry_run, $warnings );
			}
		);
	}

	public static function update( array $input ): array {
		$dry_run = ! empty( $input['dry_run'] );
		return Theme_Builder::change(
			$dry_run,
			static function ( array $warnings ) use ( $input, $dry_run ): array {
				$templates = Theme_Builder::templates();
				$template  = $templates[ (int) $input['template_id'] ] ?? null;
				if ( null === $template ) {
					throw new Refusal( sprintf( 'The Theme Builder has no template %d. Use list-template-conditions.', $input['template_id'] ) );
				}
				if ( $template['default'] ) {
					throw new Refusal( 'This is the default template of the whole site. Change it in the Theme Builder.' );
				}
				if ( $template['version'] !== $input['version'] ) {
					throw new Refusal( sprintf( 'Template %1$d changed since it was read (version "%2$s", now "%3$s"). Read it again with list-template-conditions.', $template['template_id'], $input['version'], $template['version'] ) );
				}
				return self::apply( $template, $input, $templates, $dry_run, $warnings ) + array( 'previous' => $template );
			}
		);
	}

	private static function apply( array $template, array $input, array $templates, bool $dry_run, array $warnings ): array {
		$id   = $template['template_id'];
		$name = $template['name'];
		unset( $template['version'] );
		foreach ( array( 'name', 'enabled', 'use_on', 'exclude_from' ) as $field ) {
			if ( isset( $input[ $field ] ) && ( $id > 0 || 'enabled' !== $field ) ) {
				$template[ $field ] = is_array( $input[ $field ] ) ? array_values( array_unique( array_map( 'strval', $input[ $field ] ) ) ) : $input[ $field ];
			}
		}
		if ( '' === sanitize_text_field( $template['name'] ) && isset( $input['name'] ) ) {
			throw new Refusal( 'The template needs a name.' );
		}
		if ( isset( $input['use_on'] ) || isset( $input['exclude_from'] ) ) {
			Theme_Builder::check_conditions( $template['use_on'], $template['exclude_from'], $templates, $id );
		}

		$new = array();
		foreach ( array_keys( Theme_Builder::AREAS ) as $area ) {
			$wanted = $input[ $area ] ?? array();
			if ( count( array_filter( array_diff_key( $wanted, array( 'visible' => 1 ) ) ) ) > 1 ) {
				throw new Refusal( sprintf( 'For %s send only one of library_item_id, layout_id, empty and theme.', $area ) );
			}
			$markup = Theme_Builder::new_markup( $wanted );
			if ( null !== $markup ) {
				$new[ $area ]                               = $markup;
				$template['layouts'][ $area ]['layout_id'] = 0;
			} elseif ( isset( $wanted['layout_id'] ) ) {
				Theme_Builder::check_layout( (int) $wanted['layout_id'], $area );
				$template['layouts'][ $area ]['layout_id'] = (int) $wanted['layout_id'];
			} elseif ( ! empty( $wanted['theme'] ) ) {
				$template['layouts'][ $area ]['layout_id'] = 0;
			}
			if ( array() !== $wanted ) {
				$template['layouts'][ $area ]['visible'] = $wanted['visible'] ?? true;
			}
		}
		if ( Theme_Builder::hides_content( $template, $new['body'] ?? null ) ) {
			$warnings[] = ( $template['enabled'] ? 'Pages this template is used on do' : 'Once the template is on, pages it is used on will' ) . ' not show their own content: the body layout has no Post Content module (et_pb_post_content), or the body is hidden.';
		}
		if ( $template['enabled'] && array() === $template['use_on'] ) {
			$warnings[] = 'The template is on but has no use_on condition, so no page uses it.';
		}

		if ( ! in_array( true, array_column( $templates, 'default' ), true ) ) {
			$warnings[] = 'This Theme Builder has no default template, so Divi\'s "Default Website Template" is added too. It is on and empty, and changes no page.';
		}

		if ( $dry_run ) {
			foreach ( array_keys( $new ) as $area ) {
				$template['layouts'][ $area ]['new_layout'] = true;
			}
		} else {
			$change_id = Site_Changes::record(
				$id > 0 ? 'update-template' : 'create-template',
				'templates',
				$id > 0 ? array( $id => $template ) : array(),
				static function () use ( $new, $name, &$template, &$warnings, &$id ): array {
					foreach ( $new as $area => $markup ) {
						$template['layouts'][ $area ]['layout_id'] = Theme_Builder::insert_layout( $area, $template['name'], $markup );
						if ( (string) get_post_field( 'post_content', $template['layouts'][ $area ]['layout_id'], 'raw' ) !== $markup ) {
							$warnings[] = sprintf( 'The stored %s layout differs from the Library item: a plugin or filter changed it while saving.', $area );
						}
					}
					$generated = $id > 0 && $template['name'] === $name && '1' === get_post_meta( $id, '_et_autogenerated_title', true );
					$id        = Theme_Builder::store( $template, $generated );
					return array( $id );
				}
			);
			$template  = Theme_Builder::templates()[ $id ] ?? null;
			if ( null === $template ) {
				throw new Refusal( sprintf( 'Divi stored template %d, but its Theme Builder does not list it. Check it there.', $id ) );
			}
		}
		return Layout_Writer::with_warnings(
			array(
				'dry_run'   => $dry_run,
				'saved'     => ! $dry_run,
				'template'  => $template,
				'change_id' => $change_id ?? null,
			),
			$warnings
		);
	}
}
