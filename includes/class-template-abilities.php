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
				'description' => 'Lists every Theme Builder template with its conditions, version and the layouts of its header, body and footer, and the places a template can be used on. Start here to change a text or image in the header or footer of the site: take the `layout_id` of that area and pass it as post_id to replace-in-layout or wp_update_page_layout. Conditions with children, such as single pages, are listed by calling again with parent.',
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
					'trashed' => array(
						'type'        => 'boolean',
						'default'     => false,
						'description' => 'true lists the last 50 templates in the Trash instead of the live ones.',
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
				'description' => 'Creates a Theme Builder template with its own header, body or footer, for one page, all blog posts, products, the search or 404 page and so on. It is turned off, so no page changes. An area left out uses the layout of the default template, as in the Theme Builder. Edit the layouts with wp_update_page_layout or add-section, passing layout_id as post_id, then turn the template on with update-template. With copy_of it starts as a copy of another template, to try a change without touching the pages that one is used on.',
				'properties'  => array(
					'name'         => $name,
					'copy_of'      => array(
						'type'        => 'integer',
						'minimum'     => 1,
						'description' => 'template_id to copy, with copies of its own layouts. The conditions are not copied, because Divi allows one template for each place.',
					),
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
				'description' => 'Assigns a Theme Builder template to other pages, gives it another header, body or footer, renames it, turns it on or off, or moves it to the Trash and back. It does not change the texts, images or modules in a header or footer: edit those in the layout, with replace-in-layout or wp_update_page_layout and its layout_id from list-template-conditions. This changes every page the template is used on. What is left out stays as it is. Undo with undo-site-change and the `change_id` of the reply. The default template of the site cannot be changed here.',
				'destructive' => true,
				'properties'  => array(
					'template_id'  => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version'      => Ability::version_property( 'list-template-conditions' ),
					'name'         => $name,
					'enabled'      => array( 'type' => 'boolean' ),
					'trashed'      => array(
						'type'        => 'boolean',
						'description' => 'true moves a template that is turned off to the Trash. false restores one, turned off.',
					),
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
			'templates'  => array_values( empty( $input['trashed'] ) ? Theme_Builder::templates() : Theme_Builder::trashed() ),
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
				$copies = array();
				if ( isset( $input['copy_of'] ) ) {
					$source = $templates[ (int) $input['copy_of'] ] ?? null;
					if ( null === $source ) {
						throw new Refusal( sprintf( 'The Theme Builder has no template %d. Use list-template-conditions.', $input['copy_of'] ) );
					}
					foreach ( $source['layouts'] as $area => $layout ) {
						$shared = ! $source['default'] && $layout['layout_id'] === $template['layouts'][ $area ]['layout_id'];
						if ( $layout['layout_id'] > 0 && ! self::picks_layout( $input[ $area ] ?? array() ) ) {
							if ( $shared ) {
								$warnings[] = sprintf( 'The %1$s is the layout of the default template (%2$d), in the copy too. Editing it changes the whole site.', $area, $layout['layout_id'] );
							} else {
								$copies[ $area ] = $layout['layout_id'];
							}
						}
					}
					$template['layouts'] = $source['layouts'];
				}
				return self::apply( $template, $input, $templates, $dry_run, $warnings, $copies );
			}
		);
	}

	public static function update( array $input ): array {
		$dry_run = ! empty( $input['dry_run'] );
		return Theme_Builder::change(
			$dry_run,
			static function ( array $warnings ) use ( $input, $dry_run ): array {
				$templates = Theme_Builder::templates();
				$id        = (int) $input['template_id'];
				$template  = $templates[ $id ] ?? null;
				if ( null === $template && false === ( $input['trashed'] ?? null ) ) {
					$template = Theme_Builder::trashed()[ $id ] ?? null;
				}
				if ( null === $template ) {
					throw new Refusal( sprintf( 'The Theme Builder has no template %d. Use list-template-conditions.', $input['template_id'] ) );
				}
				if ( $template['default'] ) {
					throw new Refusal( 'This is the default template of the whole site. Change it in the Theme Builder.' );
				}
				if ( $template['version'] !== $input['version'] ) {
					throw new Refusal( sprintf( 'Template %1$d changed since it was read (version "%2$s", now "%3$s"). Read it again with list-template-conditions.', $template['template_id'], $input['version'], $template['version'] ) );
				}
				if ( ! empty( $input['trashed'] ) ) {
					return self::trash( $template, $input, $dry_run, $warnings );
				}
				if ( ! isset( $templates[ $id ] ) ) {
					foreach ( $template['layouts'] as $area => $layout ) {
						if ( $layout['layout_id'] > 0 && ! self::picks_layout( $input[ $area ] ?? array() ) ) {
							Theme_Builder::check_restore( $layout['layout_id'], Theme_Builder::AREAS[ $area ] );
						}
					}
					Theme_Builder::check_restore( $id, Theme_Builder::TEMPLATE_TYPE );
					$input += array( 'use_on' => $template['use_on'] );
				}
				return self::apply( $template, $input, $templates, $dry_run, $warnings ) + array( 'previous' => $template );
			}
		);
	}

	/** Whether what was sent for an area says which layout it gets. If not, it keeps the one it has. */
	private static function picks_layout( array $wanted ): bool {
		return array() !== array_filter( array_diff_key( $wanted, array( 'visible' => 1 ) ) );
	}

	private static function trash( array $template, array $input, bool $dry_run, array $warnings ): array {
		$id = $template['template_id'];
		if ( array() !== array_diff_key( $input, array_flip( array( 'template_id', 'version', 'trashed', 'dry_run' ) ) ) ) {
			throw new Refusal( 'Send trashed: true alone.' );
		}
		if ( $template['enabled'] ) {
			throw new Refusal( sprintf( 'Template %d is turned on. Turn it off first and check the pages it is used on.', $id ) );
		}
		Theme_Builder::check_trash( $id );
		return Layout_Writer::with_warnings(
			array(
				'dry_run'   => $dry_run,
				'saved'     => ! $dry_run,
				'template'  => $template,
				'trashed'   => true,
				'change_id' => $dry_run ? null : Site_Changes::write( 'update-template', 'templates', array( $id => null ) ),
			),
			$warnings
		);
	}

	/**
	 * @param array $copies Area => ID of the layout its new layout is a copy of.
	 */
	private static function apply( array $template, array $input, array $templates, bool $dry_run, array $warnings, array $copies = array() ): array {
		$id   = $template['template_id'];
		$name = $template['name'];
		$at   = $id > 0 ? array_merge( $template['use_on'], $template['exclude_from'] ) : array();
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
			Theme_Builder::check_conditions( $template['use_on'], $template['exclude_from'], $templates, $id, $at );
		}

		$new = array();
		foreach ( array_keys( Theme_Builder::AREAS ) as $area ) {
			$wanted = $input[ $area ] ?? array();
			if ( count( array_filter( array_diff_key( $wanted, array( 'visible' => 1 ) ) ) ) > 1 ) {
				throw new Refusal( sprintf( 'For %s send only one of library_item_id, layout_id, empty and theme.', $area ) );
			}
			$markup = isset( $copies[ $area ] ) ? (string) get_post_field( 'post_content', $copies[ $area ], 'raw' ) : Theme_Builder::new_markup( $wanted );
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
				static function () use ( $new, $copies, $name, &$template, &$warnings, &$id ): array {
					foreach ( $new as $area => $markup ) {
						$template['layouts'][ $area ]['layout_id'] = Theme_Builder::insert_layout( $area, $template['name'], $markup );
						if ( (string) get_post_field( 'post_content', $template['layouts'][ $area ]['layout_id'], 'raw' ) !== $markup ) {
							$warnings[] = sprintf( 'The stored %1$s layout differs from the %2$s: a plugin or filter changed it while saving.', $area, isset( $copies[ $area ] ) ? 'layout it is a copy of' : 'Library item' );
						}
						if ( isset( $copies[ $area ] ) ) {
							Theme_Builder::copy_settings( $copies[ $area ], $template['layouts'][ $area ]['layout_id'] );
						}
					}
					if ( $id > 0 && 'trash' === get_post_status( $id ) ) {
						// The template comes last: when a layout cannot be restored, it is still in the Trash and the call can be repeated.
						foreach ( array_merge( array_column( $template['layouts'], 'layout_id' ), array( $id ) ) as $post_id ) {
							Theme_Builder::restore( $post_id );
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
