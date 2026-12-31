<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Reads and stores Theme Builder templates the way Divi's own Theme Builder does. */
final class Theme_Builder {

	const AREAS = array(
		'header' => 'et_header_layout',
		'body'   => 'et_body_layout',
		'footer' => 'et_footer_layout',
	);

	const TEMPLATE_TYPE = 'et_template';

	/**
	 * Divi stops the whole request with wp_die() when a right is missing, so every call checks first.
	 * The same three rights open the Theme Builder screen.
	 */
	public static function can(): bool {
		return current_user_can( 'edit_others_posts' ) && current_user_can( 'edit_theme_options' );
	}

	public static function require_access(): void {
		if ( ! function_exists( 'et_theme_builder_store_template' ) || ! function_exists( 'et_theme_builder_insert_layout' ) ) {
			throw new Refusal( 'Divi\'s Theme Builder is not available on this site.' );
		}
		if ( ! self::can() || ! et_pb_is_allowed( 'theme_builder' ) ) {
			throw new Refusal( 'This account cannot use Divi\'s Theme Builder (Divi > Role Editor > Theme Builder).' );
		}
	}

	/** Every template of the live Theme Builder, by ID. */
	public static function templates(): array {
		$templates = array();
		$id        = Open_Builders::theme_builder_id();
		if ( $id > 0 ) {
			wp_cache_delete( $id, 'post_meta' );
			foreach ( et_theme_builder_get_theme_builder_template_ids( true, $id ) as $template_id ) {
				$template = self::template( (int) $template_id );
				if ( null !== $template ) {
					$templates[ $template['template_id'] ] = $template;
				}
			}
		}
		return $templates;
	}

	/** The latest templates in the Trash, by ID. They are turned off here, whatever they were before. */
	public static function trashed(): array {
		$templates = array();
		$ids       = get_posts(
			array(
				'post_type'      => self::TEMPLATE_TYPE,
				'post_status'    => 'trash',
				'posts_per_page' => 50,
				'orderby'        => array(
					'modified' => 'DESC',
					'ID'       => 'DESC',
				),
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$template = self::template( (int) $id, 'trash' );
			if ( null !== $template ) {
				$templates[ $template['template_id'] ] = $template;
			}
		}
		return $templates;
	}

	/** One template in the Trash, or null. */
	public static function in_trash( int $id ): ?array {
		return self::TEMPLATE_TYPE === get_post_type( $id ) ? self::template( $id, 'trash' ) : null;
	}

	private static function template( int $id, string $status = 'publish' ): ?array {
		wp_cache_delete( $id, 'posts' );
		wp_cache_delete( $id, 'post_meta' );
		$post   = get_post( $id );
		$stored = $post instanceof \WP_Post && $status === $post->post_status ? et_theme_builder_get_template( $id ) : array();
		if ( array() === $stored ) {
			return null;
		}
		$layouts = array();
		foreach ( array_keys( self::AREAS ) as $area ) {
			$layouts[ $area ] = array(
				'layout_id' => (int) $stored['layouts'][ $area ]['id'],
				'visible'   => (bool) $stored['layouts'][ $area ]['enabled'],
			);
		}
		$template            = array(
			'template_id'  => $id,
			'name'         => $post->post_title,
			'default'      => 'trash' !== $status && $stored['default'],
			'enabled'      => 'trash' !== $status && $stored['enabled'],
			'use_on'       => array_values( array_map( 'strval', $stored['use_on'] ) ),
			'exclude_from' => array_values( array_map( 'strval', $stored['exclude_from'] ) ),
			'layouts'      => $layouts,
		);
		$template['version'] = Site_Styles::version( $template );
		return $template;
	}

	/** Places a template can be used on. Entries that only group others, such as single pages, have "children". */
	public static function conditions(): array {
		$list = array();
		foreach ( et_theme_builder_get_template_settings_options() as $group ) {
			foreach ( $group['settings'] ?? array() as $setting ) {
				$list[] = array(
					'condition' => (string) $setting['id'],
					'label'     => (string) $setting['label'],
					'group'     => (string) $group['label'],
					'children'  => ! empty( $setting['options'] ),
				);
			}
		}
		return $list;
	}

	/** The single pages, terms, users or roles of a group condition. */
	public static function children( string $parent, string $search, int $page ): array {
		$settings = et_theme_builder_get_flat_template_settings_options();
		if ( empty( $settings[ $parent ]['options'] ) ) {
			throw new Refusal( sprintf( '"%s" is not a condition with children. Call list-template-conditions without parent to see them.', $parent ) );
		}
		$list = array();
		$kind = $settings[ $parent ]['options']['type'] ?? '';
		// Divi finds users only by their exact name, and lists all roles whatever is asked.
		$text  = 'user' === $kind && '' !== $search ? '*' . $search . '*' : $search;
		$found = 'user_role' === $kind && $page > 1 ? array() : et_theme_builder_get_template_setting_child_options( $settings[ $parent ], array(), $text, $page, 30 );
		foreach ( $found as $child ) {
			if ( 'user_role' === $kind && '' !== $search && false === stripos( (string) $child['label'], $search ) ) {
				continue;
			}
			$list[] = array(
				'condition' => (string) $child['id'],
				'label'     => (string) $child['label'],
				'group'     => (string) $settings[ $parent ]['label'],
				'children'  => false,
			);
		}
		return $list;
	}

	/**
	 * Refuses conditions Divi does not know, and conditions another template already has.
	 *
	 * @param array $present Conditions the template has now. They stay even when Divi no longer knows them, such as a page in the Trash.
	 */
	public static function check_conditions( array $use_on, array $exclude_from, array $templates, int $template_id, array $present = array() ): void {
		$settings = et_theme_builder_get_flat_template_settings_options();
		foreach ( array_diff( array_merge( $use_on, $exclude_from ), $present ) as $condition ) {
			if ( isset( $settings[ $condition ] ) ? ! empty( $settings[ $condition ]['options'] ) : ! self::is_child( $condition, $settings ) ) {
				throw new Refusal( sprintf( '"%s" is not a place a template can be used on. Use list-template-conditions.', $condition ) );
			}
		}
		foreach ( $templates as $other ) {
			$taken = $other['template_id'] === $template_id ? array() : array_intersect( $use_on, $other['use_on'] );
			if ( array() !== $taken ) {
				throw new Refusal( sprintf( 'Template "%1$s" (%2$d) is already used on %3$s, and Divi allows one template for each. Change that template first.', $other['name'], $other['template_id'], implode( ', ', $taken ) ) );
			}
		}
	}

	private static function is_child( string $condition, array $settings ): bool {
		$at     = (int) strrpos( $condition, ET_THEME_BUILDER_SETTING_SEPARATOR );
		$parent = substr( $condition, 0, $at + strlen( ET_THEME_BUILDER_SETTING_SEPARATOR ) );
		$child  = substr( $condition, strlen( $parent ) );
		return $at > 0 && '' !== $child && ! empty( $settings[ $parent ]['options'] ) && isset( et_theme_builder_get_template_setting_child_options( $settings[ $parent ], array( $child ) )[ $condition ] );
	}

	/** Whether visitors would no longer see the text of pages this template is used on. */
	public static function hides_content( array $template, ?string $new_body ): bool {
		if ( array() === preg_grep( '/^(?:singular|homepage)/', $template['use_on'] ) ) {
			return false;
		}
		$body = $template['layouts']['body'];
		if ( ! $body['visible'] ) {
			return true;
		}
		if ( null === $new_body && 0 === $body['layout_id'] ) {
			return false;
		}
		// Not has_shortcode(): Divi registers its modules only on pages it renders.
		$modules = implode( '|', array_map( 'preg_quote', et_theme_builder_get_post_content_modules() ) );
		return ! preg_match( '/\[(?:' . $modules . ')[\s\]\/]/', $new_body ?? (string) get_post_field( 'post_content', $body['layout_id'], 'raw' ) );
	}

	/** The markup a new layout starts with, or null when the area does not ask for a new layout. */
	public static function new_markup( array $area ): ?string {
		if ( ! empty( $area['empty'] ) ) {
			return '';
		}
		if ( ! isset( $area['library_item_id'] ) ) {
			return null;
		}
		Library::require_role( 'divi_library', 'load_layout' );
		$item = Library::item( (int) $area['library_item_id'] );
		if ( ! in_array( Library::type( $item ), array( 'layout', 'section' ), true ) ) {
			throw new Refusal( sprintf( 'Library item %d is not a layout or section, so a template cannot start from it.', $item->ID ) );
		}
		$markup   = Library::markup( $item );
		$problems = Bridge::save_problems( $markup );
		if ( array() !== $problems ) {
			throw new Refusal( implode( ' ', $problems ) );
		}
		return $markup;
	}

	public static function check_layout( int $layout_id, string $area ): void {
		if ( self::AREAS[ $area ] !== get_post_type( $layout_id ) || 'publish' !== get_post_status( $layout_id ) ) {
			throw new Refusal( sprintf( 'Post %1$d is not a published Theme Builder %2$s layout.', $layout_id, $area ) );
		}
	}

	/** Stores a layout with exactly this markup, which another post holds already, also when this account may not post code. */
	public static function insert_layout( string $area, string $name, string $markup ): int {
		$type = self::AREAS[ $area ];
		$keep = static function ( array $data ) use ( $type, $markup ): array {
			return in_array( $data['post_type'], array( $type, 'revision' ), true ) ? array( 'post_content' => wp_slash( $markup ) ) + $data : $data;
		};
		add_filter( 'wp_insert_post_data', $keep, PHP_INT_MAX );
		try {
			$id = et_theme_builder_insert_layout(
				wp_slash(
					array(
						'post_type'    => $type,
						'post_title'   => $name,
						'post_content' => $markup,
					)
				)
			);
		} finally {
			remove_filter( 'wp_insert_post_data', $keep, PHP_INT_MAX );
		}
		if ( is_wp_error( $id ) || ! $id ) {
			throw new Refusal( sprintf( 'WordPress did not create the %1$s layout%2$s.', $area, is_wp_error( $id ) ? ': ' . $id->get_error_message() : '' ) );
		}
		return (int) $id;
	}

	/** Gives a layout the page settings of the layout it is a copy of. */
	public static function copy_settings( int $from, int $to ): void {
		foreach ( et_core_get_post_builder_meta( $from ) as $entry ) {
			update_post_meta( $to, $entry['key'], wp_slash( maybe_unserialize( $entry['value'] ) ) );
		}
	}

	/** Stores a template and keeps it in the live Theme Builder. Returns its ID. */
	public static function store( array $template, bool $generated_name ): int {
		$theme_builder = (int) et_theme_builder_get_theme_builder_post_id( true, true );
		if ( $theme_builder < 1 ) {
			throw new Refusal( 'Divi did not open the Theme Builder of this site, so nothing was saved.' );
		}
		self::ensure_default( $theme_builder );
		$layouts = array();
		foreach ( $template['layouts'] as $area => $layout ) {
			$layouts[ $area ] = array(
				'id'      => $layout['layout_id'],
				'enabled' => $layout['visible'],
			);
		}
		$id   = $template['template_id'];
		$name = sanitize_text_field( $template['name'] );
		if ( $id > 0 && get_post_field( 'post_title', $id, 'raw' ) !== $name ) {
			// Done here, because Divi would also save every layout of the template again to rename it,
			// and WordPress filters code out of a layout when this account may not post it.
			wp_update_post(
				wp_slash(
					array(
						'ID'         => $id,
						'post_title' => $name,
					)
				)
			);
		}
		// Divi takes a missing field as its default, so all of them are sent.
		$stored = et_theme_builder_store_template(
			$theme_builder,
			array(
				'id'                  => $id,
				'title'               => $id > 0 ? get_post_field( 'post_title', $id, 'raw' ) : wp_slash( $name ),
				'autogenerated_title' => $generated_name ? '1' : '0',
				'default'             => '0',
				'enabled'             => $template['enabled'] ? '1' : '0',
				'use_on'              => $template['use_on'],
				'exclude_from'        => $template['exclude_from'],
				'layouts'             => $layouts,
			),
			false
		);
		self::list_in( $theme_builder, $stored );
		self::clear_caches();
		return (int) $stored;
	}

	/**
	 * Adds the default template Divi starts every Theme Builder with. Without one, its screen shows
	 * the first template as the default, and saving there would use that template on the whole site.
	 */
	private static function ensure_default( int $theme_builder ): void {
		foreach ( self::templates() as $template ) {
			if ( $template['default'] ) {
				return;
			}
		}
		$area = array(
			'id'      => 0,
			'enabled' => true,
		);
		self::list_in(
			$theme_builder,
			et_theme_builder_store_template(
				$theme_builder,
				array(
					'id'                  => 0,
					'title'               => 'Default Website Template',
					'autogenerated_title' => '0',
					'default'             => '1',
					'enabled'             => '1',
					'use_on'              => array(),
					'exclude_from'        => array(),
					'layouts'             => array_fill_keys( array_keys( self::AREAS ), $area ),
				),
				true
			)
		);
	}

	/** Divi throws away templates its Theme Builder does not list. */
	private static function list_in( int $theme_builder, $template_id ): void {
		if ( ! $template_id ) {
			throw new Refusal( 'Divi did not store the template.' );
		}
		if ( ! in_array( (string) $template_id, get_post_meta( $theme_builder, '_et_template', false ), true ) ) {
			add_post_meta( $theme_builder, '_et_template', $template_id );
		}
	}

	/** Refuses when a template cannot go to the Trash. */
	public static function check_trash( int $id ): void {
		if ( ! EMPTY_TRASH_DAYS ) {
			throw new Refusal( 'The Trash is turned off on this site (EMPTY_TRASH_DAYS), so WordPress would delete the template for good. Remove it in the Theme Builder.' );
		}
		if ( ! current_user_can( 'delete_post', $id ) ) {
			throw new Refusal( sprintf( 'This account cannot delete template %d.', $id ) );
		}
	}

	/** Takes a template out of the live Theme Builder and puts it in the Trash. Its layouts stay: Divi trashes them when nothing uses them for a week. */
	public static function trash( int $id ): void {
		if ( ! Layout_Writer::keep_text( $id, 'wp_trash_post' ) ) {
			throw new Refusal( sprintf( 'WordPress did not put template %d in the Trash.', $id ) );
		}
		delete_post_meta( Open_Builders::theme_builder_id(), '_et_template', $id );
		self::clear_caches();
	}

	/** Refuses when a template or layout is no longer there, not even in the Trash. */
	public static function check_restore( int $id, string $type ): void {
		if ( $type !== get_post_type( $id ) || ! in_array( get_post_status( $id ), array( 'publish', 'trash' ), true ) ) {
			throw new Refusal( sprintf( 'Post %1$d (%2$s) was deleted, so this state cannot be put back.', $id, $type ) );
		}
		if ( 'trash' === get_post_status( $id ) && ! current_user_can( 'delete_post', $id ) ) {
			throw new Refusal( sprintf( 'This account cannot restore post %d from the Trash.', $id ) );
		}
	}

	/** Takes a template or layout out of the Trash, published as before. WordPress alone would make it a draft. */
	public static function restore( int $id ): void {
		if ( $id < 1 ) {
			return;
		}
		if ( 'trash' === get_post_status( $id ) ) {
			$publish = static function (): string {
				return 'publish';
			};
			add_filter( 'wp_untrash_post_status', $publish, PHP_INT_MAX );
			try {
				Layout_Writer::keep_text( $id, 'wp_untrash_post' );
			} finally {
				remove_filter( 'wp_untrash_post_status', $publish, PHP_INT_MAX );
			}
		}
		delete_post_meta( $id, '_et_theme_builder_marked_as_unused' );
	}

	private static function clear_caches(): void {
		et_theme_builder_clear_wp_cache( 'all' );
		\ET_Core_PageResource::remove_static_resources( 'all', 'all', false, 'dynamic' );
	}

	/** Runs one change alone, and never while someone has the Theme Builder open: saving there replaces all templates. */
	public static function change( bool $dry_run, callable $change ): array {
		self::require_access();
		Bridge::require_tested_divi();
		$lock = $dry_run ? '' : Bridge::lock( 0 );
		if ( ! $dry_run && '' === $lock ) {
			throw new Refusal( 'Another change of the site is being saved. Read the templates again and redo the change.' );
		}
		try {
			$warnings = array();
			$id       = Open_Builders::theme_builder_id();
			$editing  = $id > 0 ? Bridge::editing_user( $id ) : null;
			if ( null !== $editing ) {
				$text = $editing . ' has the Theme Builder open, and saving there would undo this change.';
				if ( ! $dry_run ) {
					throw new Refusal( $text . ' Nothing was saved. Try again a few minutes after it is closed.' );
				}
				$warnings[] = $text;
			}
			if ( et_theme_builder_get_theme_builder_post_id( false, false ) > 0 ) {
				$warnings[] = 'The Theme Builder holds an unsaved draft. If someone restores and saves it, this change is undone. Discard the draft in the Theme Builder.';
			}
			return $change( $warnings );
		} finally {
			if ( '' !== $lock ) {
				Bridge::unlock( 0, $lock );
			}
		}
	}
}
