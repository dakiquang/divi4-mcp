<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Moves a layout to another site, in the format of Divi's own Import & Export. */
final class Layout_Transfer {

	/** Name of the format: one layout, as the Visual Builder exports it. */
	const CONTEXT = 'et_builder';

	/** The format of the Divi Library screen, where each layout is a whole post. */
	const LIBRARY_CONTEXT = 'et_builder_layouts';

	const BYTES = 2097152;

	const TOOL = 'import-layout';

	public static function register(): void {
		Ability::register(
			'export-layout',
			array(
				'label'       => 'Export a Divi layout',
				'description' => 'Exports a page or another layout as the JSON of Divi\'s Import & Export (portability), to copy it to another site, with the presets and global colors it uses. Take it to another site with import-layout there, or save it as a .json file and import it in the Visual Builder. Global elements come along as copies of what they show. Images stay on this site, at the addresses in `images`.',
				'readonly'    => true,
				'properties'  => array(
					'post_id' => array(
						'type'        => 'integer',
						'minimum'     => 1,
						'description' => 'A page, Library item or Theme Builder layout.',
					),
				),
				'required'    => array( 'post_id' ),
				'can'         => array( Page_Abilities::class, 'can_edit' ),
				'run'         => array( self::class, 'export' ),
				'output'      => array(
					'layout' => array( 'type' => 'object' ),
					'images' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
			)
		);
		Ability::register(
			self::TOOL,
			array(
				'label'       => 'Import a Divi layout into the Library',
				'description' => 'Imports a layout that export-layout or Divi exported, such as a page of another site, as a new Library item. It never changes a page: put the item on one with apply-library-item. Presets and global colors of this site keep their values; the ones in the file that differ are added under new IDs. Images are not copied: `images` lists those on other sites. Import only files the person trusts, and start with dry_run.',
				'destructive' => true,
				'properties'  => array(
					'layout'  => array(
						'type'        => 'object',
						'description' => 'The whole JSON: `context`, `data`, `presets` and `global_colors`.',
					),
					'name'    => array(
						'type'        => 'string',
						'minLength'   => 1,
						'maxLength'   => 200,
						'description' => 'Name of the new Library item.',
					),
					'dry_run' => Ability::dry_run_property(),
				),
				'required'    => array( 'layout', 'name' ),
				'can'         => static function (): bool {
					return current_user_can( 'edit_posts' ) && current_user_can( get_post_type_object( Library::POST_TYPE )->cap->create_posts );
				},
				'run'         => array( self::class, 'import' ),
				'output'      => array(
					'saved'      => array( 'type' => 'boolean' ),
					'item_id'    => array( 'type' => array( 'integer', 'null' ) ),
					'type'       => array( 'type' => 'string' ),
					'presets'    => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
					'colors'     => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
					'images'     => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'change_ids' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
				),
			)
		);
	}

	private static function require_portability(): void {
		foreach ( array( 'portability', self::CONTEXT . '_portability' ) as $permission ) {
			if ( ! et_pb_is_allowed( $permission ) ) {
				throw new Refusal( 'Divi\'s Role Editor does not give this account "Portability" for the Divi Builder (Divi › Role Editor).' );
			}
		}
	}

	public static function export( array $input ): array {
		Bridge::require_ready();
		self::require_portability();
		$post = Layout_Writer::editable_post( (int) $input['post_id'] );
		if ( ! Bridge::owns( $post ) ) {
			throw new Refusal( sprintf( 'Post %d holds no Divi 4 layout.', $post->ID ) );
		}
		$refusal = Bridge::edit_refusal( $post );
		if ( null !== $refusal ) {
			throw new Refusal( $refusal );
		}
		$content = Global_Elements::without_links( (string) $post->post_content );
		$stored  = Site_Styles::presets();
		$presets = array();
		self::each(
			Bridge::items( $content ),
			static function ( array $path ) use ( $stored, &$presets ): void {
				$module   = Site_Styles::preset_module( $path );
				$id       = Shared_Styles::preset_of( $stored, $path );
				$preset   = $stored->$module->presets->$id ?? null;
				$settings = (array) ( $preset->settings ?? array() );
				if ( array() === $settings ) {
					return;
				}
				$presets[ $module ]['presets'][ $id ] = array(
					'name'     => (string) ( $preset->name ?? '' ),
					'version'  => (string) ( $preset->version ?? '' ),
					'settings' => $settings,
				);
				$presets[ $module ]['default']        = (string) ( $stored->$module->default ?? \ET_Builder_Global_Presets_Settings::MODULE_INITIAL_PRESET_ID );
			}
		);
		$known  = (array) et_builder_get_all_global_colors();
		$colors = array();
		foreach ( Site_Styles::color_ids( $content . wp_json_encode( $presets ) ) as $id ) {
			if ( isset( $known[ $id ] ) ) {
				$colors[] = array( $id, $known[ $id ] );
			}
		}
		// Divi writes an empty text where there is nothing.
		$reply = array(
			'post_id' => $post->ID,
			'name'    => $post->post_title,
			'layout'  => array(
				'context'       => self::CONTEXT,
				'data'          => (object) array( $post->ID => $content ),
				'presets'       => array() === $presets ? '' : $presets,
				'global_colors' => array() === $colors ? '' : $colors,
				'images'        => array(),
				'thumbnails'    => array(),
			),
			'images'  => self::images( $content, $presets ),
		);
		return Layout_Writer::with_warnings( $reply, '' === Page_Css::read( $post->ID ) ? array() : array( 'This page has custom CSS of its own, which is not part of a layout. Read it with get-site-design and store it on the other site with update-page-css.' ) );
	}

	/** Calls a function with the path of every element. */
	private static function each( array $items, callable $visit, array $parents = array() ): void {
		foreach ( $items as $item ) {
			if ( ! Bridge::is_text( $item ) ) {
				$path = array_merge( $parents, array( $item ) );
				$visit( $path );
				self::each( $item['children'], $visit, $path );
			}
		}
	}

	private static function images( string $content, array $presets ): array {
		$text = $content . ' ' . wp_json_encode( $presets, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		preg_match_all( '~https?://[^\s"\'<>()|\[\]\\\\]+?\.(?:jpe?g|jpe|png|gif|svg|webp|avif)(?![a-z0-9])~i', $text, $found );
		return array_values( array_unique( $found[0] ) );
	}

	public static function import( array $input ): array {
		Bridge::require_tested_divi();
		self::require_portability();
		Library::require_role( 'divi_library', 'save_library' );
		$name = trim( sanitize_text_field( (string) $input['name'] ) );
		if ( '' === $name ) {
			throw new Refusal( 'The name is empty.' );
		}
		// Clients send objects as arrays or as objects.
		$json = (string) wp_json_encode( $input['layout'] );
		if ( strlen( $json ) > self::BYTES ) {
			throw new Refusal( sprintf( 'The layout is larger than %d MB. Import it in the Visual Builder.', self::BYTES / 1048576 ) );
		}
		$file     = (array) json_decode( $json, true );
		$content  = self::content_of( $file );
		self::require_open_bindings( $content, is_array( $file['presets'] ?? null ) ? $file['presets'] : array() );
		$dry_run  = ! empty( $input['dry_run'] );
		$styles   = array();
		$warnings = array();
		$plan     = static function () use ( $file, $content, $dry_run, &$styles, &$warnings ): array {
			$styles = self::planned( $file, $content, $warnings );
			if ( ! $dry_run ) {
				self::save_styles( $styles );
			}
			return array();
		};

		// The styles are planned once to learn whether the site needs any, and again alone when it does.
		$styles = self::planned( $file, $content, $warnings );
		$kind   = self::checked( $styles['content'], $styles['all_presets'], $warnings );
		if ( array() !== $styles['new_colors'] || array() !== $styles['new_presets'] ) {
			if ( ! current_user_can( 'switch_themes' ) ) {
				throw new Refusal( 'This layout brings presets or global colors that this site does not have, and this account may not add them. An Administrator has to import it.' );
			}
			$refusal = array() === $styles['new_colors'] ? null : Bridge::color_refusal();
			if ( null !== $refusal ) {
				throw new Refusal( $refusal );
			}
			$warnings = array();
			$open     = Site_Styles::change( $dry_run, $plan );
			$kind     = self::checked( $styles['content'], $styles['all_presets'], $warnings );
			$warnings = array_merge( $warnings, $open['warnings'] ?? array() );
		}
		$item_id = null;
		if ( ! $dry_run ) {
			try {
				$item_id = Library::store( $name, $styles['content'], $kind, 'page', array(), false );
			} catch ( \Throwable $e ) {
				throw new Refusal( sprintf( 'The Library item was not created: %1$s%2$s', $e instanceof Refusal ? $e->getMessage() : 'WordPress did not store it.', array() === $styles['change_ids'] ? '' : sprintf( ' The new presets and colors are stored. Remove them with undo-site-change: %s.', implode( ', ', array_reverse( $styles['change_ids'] ) ) ) ) );
			}
			if ( (string) get_post( $item_id )->post_content !== $styles['content'] ) {
				$warnings[] = 'The stored item differs from the file: a plugin or filter changed it while saving.';
			}
		}
		$own    = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$images = array_filter(
			self::images( $styles['content'], $styles['new_presets'] ),
			static function ( string $url ) use ( $own ): bool {
				return strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) !== $own;
			}
		);
		return Layout_Writer::with_warnings(
			array(
				'dry_run'    => $dry_run,
				'saved'      => ! $dry_run,
				'item_id'    => $item_id,
				'type'       => $kind[0],
				'presets'    => $styles['presets'],
				'colors'     => $styles['colors'],
				'images'     => array_values( $images ),
				'change_ids' => $styles['change_ids'],
			),
			array_values( array_unique( $warnings ) )
		);
	}

	private static function content_of( array $file ): string {
		$context = $file['context'] ?? '';
		$data    = $file['data'] ?? null;
		if ( ! in_array( $context, array( self::CONTEXT, self::LIBRARY_CONTEXT ), true ) || ! is_array( $data ) || array() === $data ) {
			throw new Refusal( 'This is not a layout exported from Divi. The JSON has "context": "et_builder" and the layout in "data".' );
		}
		if ( count( $data ) > 1 ) {
			throw new Refusal( sprintf( 'This file holds %d layouts. Send one of them in "data" at a time.', count( $data ) ) );
		}
		$content = reset( $data );
		$content = is_array( $content ) ? ( $content['post_content'] ?? '' ) : $content;
		if ( ! is_string( $content ) || '' === trim( $content ) ) {
			throw new Refusal( 'The layout in this file is empty.' );
		}
		return trim( $content );
	}

	/** Refuses dynamic content and display conditions that this account could not set on a page. */
	private static function require_open_bindings( string $content, array $presets ): void {
		self::each(
			Bridge::items( $content ),
			static function ( array $path ) use ( $presets ): void {
				$element = $path[ count( $path ) - 1 ];
				$own     = array_filter( (array) $element['atts'], 'is_string' );
				$module  = Site_Styles::preset_module( $path );
				$preset  = $presets[ $module ]['presets'][ self::named_in( $presets, $module, $path ) ] ?? null;
				// Divi adds the settings of the preset to the element before it looks for bindings.
				$added = is_array( $preset ) && is_array( $preset['settings'] ?? null ) ? (array) self::preset( $preset, array() )->settings : array();
				$bound = explode( ',', ( $own['_dynamic_attributes'] ?? '' ) . ',' . ( $added['_dynamic_attributes'] ?? '' ) );
				self::require_open_values( $element['tag'], $own, $bound );
				// A setting of the element replaces the one of its preset.
				self::require_open_values( $element['tag'], $added, array_diff( $bound, array_keys( $own ) ) );
				foreach ( $element['children'] as $child ) {
					if ( Bridge::is_text( $child ) ) {
						self::require_open_values( $element['tag'], array( 'content' => (string) $child['content'] ), $bound );
					}
				}
			}
		);
		$refusal = Dynamic_Content::field_refusal( $content, false, true );
		if ( null !== $refusal ) {
			throw new Refusal( 'A text in this file ' . $refusal );
		}
	}

	private static function require_open_values( string $tag, array $values, array $bound ): void {
		foreach ( $values as $name => $value ) {
			if ( Display_Conditions::ATTRIBUTE === $name && '' !== $value ) {
				$refusal = Bridge::style_refusal( $tag, $name );
				if ( null !== $refusal ) {
					throw new Refusal( $refusal );
				}
				$refusal = Display_Conditions::field_refusal( $value );
				if ( null !== $refusal ) {
					throw new Refusal( sprintf( 'A display condition of a %1$s in this file %2$s', $tag, $refusal ) );
				}
			}
			$refusal = Dynamic_Content::field_refusal( $value, in_array( (string) $name, $bound, true ), 'content' === $name );
			if ( null !== $refusal ) {
				throw new Refusal( sprintf( 'A %1$s in this file, or its preset, %2$s', $tag, $refusal ) );
			}
		}
	}

	/** What the layout becomes on this site, and the colors and presets it needs. */
	private static function planned( array $file, string $content, array &$warnings ): array {
		Site_Styles::forget_loaded();
		$plan = array(
			'content'     => $content,
			'colors'      => array(),
			'presets'     => array(),
			'new_colors'  => array(),
			'new_presets' => array(),
			'all_presets' => array(),
			'change_ids'  => array(),
		);
		$from = is_array( $file['presets'] ?? null ) ? $file['presets'] : array();
		$used = self::used_presets( Bridge::items( $content ), $from, $warnings );

		$ids             = self::planned_colors( $file, $content . wp_json_encode( $used ), $plan, $warnings );
		$plan['content'] = self::with_ids( $content, $ids );

		$new_ids         = self::planned_presets( $used, $ids, $plan );
		$plan['content'] = self::with_presets( $plan['content'], $from, $new_ids );
		return $plan;
	}

	/** The presets in the file that elements follow, by their own name or as the default, as module => ID => preset. */
	private static function used_presets( array $items, array $from, array &$warnings ): array {
		$used = array();
		self::each(
			$items,
			static function ( array $path ) use ( $from, &$used, &$warnings ): void {
				$module = Site_Styles::preset_module( $path );
				$id     = self::named_in( $from, $module, $path );
				$preset = $from[ $module ]['presets'][ $id ] ?? null;
				if ( is_array( $preset ) && is_array( $preset['settings'] ?? null ) ) {
					$used[ $module ][ $id ] = $preset;
				} elseif ( ! in_array( (string) ( $path[ count( $path ) - 1 ]['atts']['_module_preset'] ?? '' ), array( '', 'default', \ET_Builder_Global_Presets_Settings::MODULE_INITIAL_PRESET_ID ), true ) ) {
					$warnings[] = sprintf( 'Preset %1$s of %2$s is not in the file. Those elements get the default preset of this site.', $id, $module );
				}
			}
		);
		return $used;
	}

	/** The ID under which the file has the preset of an element. */
	private static function named_in( array $from, string $module, array $path ): string {
		$id = (string) ( $path[ count( $path ) - 1 ]['atts']['_module_preset'] ?? '' );
		return in_array( $id, array( '', 'default' ), true ) ? (string) ( $from[ $module ]['default'] ?? 'default' ) : $id;
	}

	/** Plans the colors a text names. Returns ID in the file => ID on this site. */
	private static function planned_colors( array $file, string $text, array &$plan, array &$warnings ): array {
		$values = array();
		foreach ( is_array( $file['global_colors'] ?? null ) ? $file['global_colors'] : array() as $color ) {
			if ( is_array( $color ) && is_string( $color[0] ?? null ) && is_string( $color[1]['color'] ?? null ) ) {
				$values[ $color[0] ] = trim( $color[1]['color'] );
			}
		}
		$here = Site_Styles::active_colors();
		$all  = (array) et_builder_get_all_global_colors( true );
		$ids  = array();
		foreach ( Site_Styles::color_ids( $text ) as $id ) {
			$value = $values[ $id ] ?? null;
			if ( null === $value || ( isset( $here[ $id ] ) && 0 === strcasecmp( $here[ $id ], $value ) ) ) {
				$ids[ $id ] = $id;
				if ( ! isset( $here[ $id ] ) ) {
					$warnings[] = sprintf( 'Global color %s is neither in the file nor on this site, so what uses it has no color.', $id );
				}
				continue;
			}
			if ( ! Site_Styles::is_color( $value ) ) {
				throw new Refusal( sprintf( 'Global color %s in this file is not a color.', $id ) );
			}
			$ids[ $id ]                        = isset( $all[ $id ] ) || in_array( $id, Site_Styles::CUSTOMIZER_COLORS, true ) ? 'gcid-' . wp_generate_uuid4() : $id;
			$plan['new_colors'][ $ids[ $id ] ] = array(
				'color'  => $value,
				'active' => 'yes',
			);
			$plan['colors'][]                  = array(
				'id'    => $ids[ $id ],
				'color' => $value,
				'was'   => $id,
			);
		}
		return $ids;
	}

	/** Plans the presets of a layout. Returns module => ID in the file => ID on this site. */
	private static function planned_presets( array $used, array $colors, array &$plan ): array {
		$here = Site_Styles::presets();
		$ids  = array();
		foreach ( $used as $module => $presets ) {
			if ( ! isset( Bridge::modules()[ Site_Styles::base_module( $module ) ] ) ) {
				continue;
			}
			$stored = (array) ( $here->$module->presets ?? array() );
			foreach ( $presets as $id => $preset ) {
				$new                   = self::preset( $preset, $colors );
				$plan['all_presets'][] = $new;
				foreach ( $stored as $stored_id => $other ) {
					if ( Preset_Items::same( $other, $new ) ) {
						$ids[ $module ][ $id ] = (string) $stored_id;
						continue 2;
					}
				}
				foreach ( array_keys( (array) $new->settings ) as $setting ) {
					$refusal = Bridge::style_refusal( Site_Styles::base_module( $module ), (string) preg_replace( Site_Styles::STATES, '', (string) $setting ) );
					if ( null !== $refusal ) {
						throw new Refusal( sprintf( 'Preset "%1$s" of %2$s: %3$s', $new->name, $module, $refusal ) );
					}
				}
				$new_id                                      = wp_generate_uuid4();
				$ids[ $module ][ $id ]                       = $new_id;
				$plan['new_presets'][ "$module/$new_id" ] = $new;
				$plan['presets'][]                           = array(
					'module'    => $module,
					'preset_id' => $new_id,
					'name'      => $new->name,
				);
			}
		}
		return $ids;
	}

	/** A preset of the file as Divi stores it, cleaned the way Divi's own import cleans it. */
	private static function preset( array $preset, array $colors ): object {
		$settings = array();
		foreach ( $preset['settings'] as $name => $value ) {
			$name = sanitize_text_field( (string) $name );
			if ( '' !== $name && 'global_colors_info' !== $name && is_scalar( $value ) ) {
				$settings[ $name ] = self::with_ids( sanitize_text_field( (string) $value ), $colors );
			}
		}
		$now    = (int) round( microtime( true ) * 1000 );
		$name   = sanitize_text_field( (string) ( $preset['name'] ?? '' ) );
		$result = (object) array(
			'name'     => '' === $name ? 'Imported' : $name,
			'created'  => $now,
			'updated'  => $now,
			'version'  => sanitize_text_field( (string) ( $preset['version'] ?? '' ) ),
			'settings' => (object) $settings,
		);

		$result->settings->global_colors_info = Site_Styles::colors_info( $settings );
		return $result;
	}

	private static function with_ids( string $text, array $ids ): string {
		return (string) preg_replace_callback(
			'/gcid-[0-9a-z-]+/i',
			static function ( array $found ) use ( $ids ): string {
				return $ids[ $found[0] ] ?? $found[0];
			},
			$text
		);
	}

	/** The layout with the preset IDs of this site, and without links to global items of the other one. */
	private static function with_presets( string $content, array $from, array $ids ): string {
		$edits = array();
		self::each(
			Bridge::items( $content ),
			static function ( array $path ) use ( $content, $from, $ids, &$edits ): void {
				$element = $path[ count( $path ) - 1 ];
				$module  = Site_Styles::preset_module( $path );
				$had     = (string) ( $element['atts']['_module_preset'] ?? '' );
				$id      = $ids[ $module ][ self::named_in( $from, $module, $path ) ] ?? 'default';
				$set     = $id === $had || ( '' === $had && 'default' === $id ) ? array() : array( '_module_preset' => $id );
				foreach ( Global_Elements::LINK as $link ) {
					if ( isset( $element['atts'][ $link ] ) ) {
						$set[ $link ] = null;
					}
				}
				if ( array() !== $set ) {
					$edits[ $element['start'] ] = Opening_Tag::edit( $content, $element, 'in the file', $set );
				}
			}
		);
		return Layout_Writer::spliced( $content, $edits );
	}

	/** What the Library stores the layout as. Refuses what this site or this account cannot store. */
	private static function checked( string $content, array $presets, array &$warnings ): array {
		$presets = (string) wp_json_encode( $presets, JSON_UNESCAPED_SLASHES );
		$roots = array();
		$items = Bridge::items( $content );
		foreach ( $items as $item ) {
			if ( ! Bridge::is_text( $item ) ) {
				$roots[] = $item;
				$refusal = Bridge::module_refusals( $item );
				if ( null !== $refusal ) {
					throw new Refusal( $refusal );
				}
			} elseif ( '' !== trim( substr( $content, $item['start'], $item['end'] - $item['start'] ) ) ) {
				throw new Refusal( 'This file holds text outside of Divi elements, so it is not a Divi 4 layout.' );
			}
		}
		$tags = array_unique( array_column( $roots, 'tag' ) );
		if ( array( Structure::SECTION ) === $tags ) {
			$kind = array( 'layout', array(), 'regular' );
		} elseif ( 1 === count( $roots ) && Structure::ROW === $roots[0]['tag'] ) {
			$kind = Library::element_kind( $roots, 'in the file' );
		} elseif ( 1 === count( $roots ) && ! in_array( $roots[0]['tag'], Library::STRUCTURE, true ) ) {
			$kind = array( 'module', array( '_et_pb_module_type' => $roots[0]['tag'] ), 0 === strpos( $roots[0]['tag'], 'et_pb_fullwidth_' ) ? 'fullwidth' : 'regular' );
		} else {
			throw new Refusal( 'This file holds no Divi 4 layout: it has to be sections, one row or one module.' );
		}
		$problems = Bridge::save_problems( $content );
		if ( array() !== $problems ) {
			throw new Refusal( implode( ' ', $problems ) );
		}
		preg_match_all( '/\[([a-z][a-z0-9_-]*_[a-z0-9_-]+)[\s\]]/i', $content, $names );
		$missing = array_filter(
			array_unique( $names[1] ),
			static function ( string $tag ): bool {
				return ! shortcode_exists( $tag ) && ! isset( Bridge::modules()[ $tag ] );
			}
		);
		if ( array() !== $missing ) {
			$warnings[] = sprintf( 'This site does not have: %s. They show as text until the plugin that has them is active.', implode( ', ', array_slice( $missing, 0, 20 ) ) );
		}
		if ( preg_match( '/<script|<iframe|<style|\son[a-z]+\s*=|javascript:|\[et_pb_(?:fullwidth_)?code[\s\]]/i', $content . ' ' . $presets ) ) {
			$warnings[] = 'The layout or a preset in it holds code (a Code module, a script, an iframe or styles). Read it before the item goes on a page.';
		}
		if ( preg_match( '/\s(?:gallery_ids|menu_id|include_categories|form_field_id_format|_dynamic_attributes|display_conditions|product|product_id)="[^"]+"/', $content ) ) {
			$warnings[] = 'The layout names things by the IDs or fields of the other site, such as gallery images, menus, categories, products, display conditions or dynamic content. Choose them again on this site.';
		}
		return $kind;
	}

	private static function save_styles( array &$styles ): void {
		if ( array() !== $styles['new_colors'] ) {
			$styles['change_ids'][] = Site_Changes::write( self::TOOL, 'colors', $styles['new_colors'] );
		}
		if ( array() !== $styles['new_presets'] ) {
			try {
				$styles['change_ids'][] = Site_Changes::write( self::TOOL, 'presets', $styles['new_presets'] );
			} catch ( \Throwable $e ) {
				if ( array() !== $styles['new_colors'] ) {
					throw new Refusal( sprintf( 'The presets were not stored, so the layout was not imported: %1$s The new colors are stored. Remove them with undo-site-change (%2$s).', $e->getMessage(), $styles['change_ids'][0] ) );
				}
				throw $e;
			}
		}
		$styles['change_ids'] = array_values( array_filter( $styles['change_ids'] ) );
	}
}
