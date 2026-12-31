<?php

namespace Divi4_MCP;

use Easy_MCP_AI\Builders\Builder_Registry;
use Easy_MCP_AI\Builders\Divi4_Adapter;
use Easy_MCP_AI\Builders\Divi_Access;
use Easy_MCP_AI\Builders\Layout_Adapter;
use Easy_MCP_AI\Builders\Layout_Lock;
use Easy_MCP_AI\Builders\Shortcode_Tree;

defined( 'ABSPATH' ) || exit;

/**
 * The only class that calls Easy MCP AI. Those classes are internal to that plugin and may change
 * without notice, so every write checks missing() first and is refused when something is gone.
 */
final class Bridge {

	const TESTED_EASY_MCP_AI = '2.9.1';

	const NEEDED = array(
		Builder_Registry::class => array( 'get', 'start_version' ),
		Divi4_Adapter::class    => array( 'owns', 'version_token', 'edit_refusal', 'save_problems', 'layout_items', 'masked', 'element_refusal', 'layout_refusal', 'field_refusal', 'value_refusal', 'module_reader', 'writes_here' ),
		Divi_Access::class      => array( 'refusal', 'start_refusal', 'op_refusal', 'module_refusal', 'tab_refusal', 'field_refusal', 'is_divi_type', 'after_save' ),
		Layout_Adapter::class   => array( 'editing_user' ),
		Layout_Lock::class      => array( 'acquire', 'holds', 'release' ),
	);

	public static function divi4_active(): bool {
		return defined( 'ET_BUILDER_PRODUCT_VERSION' ) && 0 === strpos( (string) ET_BUILDER_PRODUCT_VERSION, '4.' ) && function_exists( 'et_pb_is_allowed' );
	}

	public static function divi_version(): string {
		return defined( 'ET_BUILDER_PRODUCT_VERSION' ) ? (string) ET_BUILDER_PRODUCT_VERSION : '';
	}

	/** What is missing from Easy MCP AI, as "Class::method", or an empty list. */
	public static function missing(): array {
		$missing = array();
		foreach ( self::NEEDED as $class => $methods ) {
			foreach ( $methods as $method ) {
				if ( ! is_callable( array( $class, $method ) ) && ! ( class_exists( $class ) && method_exists( $class, $method ) ) ) {
					$missing[] = substr( $class, strrpos( $class, '\\' ) + 1 ) . '::' . $method;
				}
			}
		}
		if ( ! class_exists( Shortcode_Tree::class ) || ! defined( Shortcode_Tree::class . '::TEXT' ) ) {
			$missing[] = 'Shortcode_Tree::TEXT';
		}
		return $missing;
	}

	/** Why the plugin cannot work on this site, or null. */
	public static function site_problem(): ?string {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return 'WordPress 6.9 or later is required (Abilities API).';
		}
		if ( ! self::divi4_active() ) {
			return 'Divi 4 is not active on this site, so no abilities are registered.';
		}
		if ( ! class_exists( Builder_Registry::class ) ) {
			return 'Easy MCP AI is not active on this site. It connects AI clients and provides the checks every write relies on.';
		}
		$missing = self::missing();
		return array() === $missing ? null : sprintf( 'This version of Easy MCP AI no longer has %1$s, so every write is refused. Tested with Easy MCP AI %2$s.', implode( ', ', $missing ), self::TESTED_EASY_MCP_AI );
	}

	public static function require_ready(): void {
		$problem = self::site_problem();
		if ( null !== $problem ) {
			throw new Refusal( $problem );
		}
	}

	/** Refuses when Easy MCP AI does not write layouts of this Divi version. */
	public static function require_tested_divi(): void {
		self::require_ready();
		if ( ! self::adapter()->writes_here() ) {
			throw new Refusal( sprintf( 'Easy MCP AI does not write layouts of Divi %s yet, so nothing was saved.', self::divi_version() ) );
		}
	}

	public static function adapter(): Divi4_Adapter {
		$adapter = Builder_Registry::get( 'divi4' );
		if ( ! $adapter instanceof Divi4_Adapter ) {
			throw new Refusal( 'Easy MCP AI does not offer its Divi 4 support on this site.' );
		}
		return $adapter;
	}

	public static function owns( \WP_Post $post ): bool {
		return self::adapter()->owns( $post );
	}

	/** The same version wp_get_page_layout returns for the post. */
	public static function version( \WP_Post $post ): string {
		return self::owns( $post ) ? self::adapter()->version_token( $post ) : Builder_Registry::start_version( $post );
	}

	public static function edit_refusal( \WP_Post $post ): ?string {
		return self::adapter()->edit_refusal( $post );
	}

	/** Library items and Theme Builder layouts, which Divi manages itself. */
	public static function is_divi_type( string $post_type ): bool {
		return Divi_Access::is_divi_type( (object) array( 'post_type' => $post_type ) );
	}

	/** Divi's Role Editor for a post type, before a post exists. */
	public static function type_refusal( string $post_type ): ?string {
		return Divi_Access::refusal( (object) array( 'post_type' => $post_type ) );
	}

	public static function start_refusal(): ?string {
		return Divi_Access::start_refusal();
	}

	public static function insert_refusal(): ?string {
		return Divi_Access::op_refusal( 'insert' );
	}

	/** Why nothing may be added inside this element (locked, or part of a global element), or null. */
	public static function inside_refusal( array $item ): ?string {
		return self::adapter()->layout_refusal( $item, 'inside' );
	}

	/** Why this account may not add the element or something inside it (Role Editor, Module Use), or null. */
	public static function module_refusals( array $item ): ?string {
		if ( self::is_text( $item ) ) {
			return null;
		}
		$refusal = Divi_Access::module_refusal( $item['tag'] );
		foreach ( $item['children'] as $child ) {
			$refusal = $refusal ?? self::module_refusals( $child );
		}
		return $refusal;
	}

	/** Why the element, or something inside it, may not be removed by this account, or null. */
	public static function remove_refusal( array $item ): ?string {
		if ( self::is_text( $item ) ) {
			return null;
		}
		$refusal = self::adapter()->layout_refusal( $item, 'own' );
		foreach ( $item['children'] as $child ) {
			$refusal = $refusal ?? self::remove_refusal( $child );
		}
		return $refusal;
	}

	/** Why these attributes of the last element of a path may not be changed by this account, or null. */
	public static function restyle_refusal( array $path, array $fields, bool $colors ): ?string {
		$element = array_pop( $path );
		$refusal = Divi_Access::op_refusal( 'set_fields', '', true ) ?? self::adapter()->layout_refusal( $element, 'edit' );
		foreach ( $path as $parent ) {
			$refusal = $refusal ?? self::inside_refusal( $parent );
		}
		foreach ( $fields as $field ) {
			// Easy MCP AI leaves the Advanced tab alone, where Divi keeps the ID and the display conditions.
			$refusal = $refusal ?? ( in_array( $field, array( 'module_id', 'display_conditions' ), true ) ? self::style_refusal( $element['tag'], $field ) : self::adapter()->field_refusal( $element, $field ) );
		}
		if ( $colors ) {
			$refusal = $refusal ?? self::color_refusal();
		}
		return $refusal;
	}

	/** Why this field of the last element of a path may not get, change or lose dynamic content by this account, or null. */
	public static function bind_refusal( array $path, string $field ): ?string {
		// Easy MCP AI protects a field that has a binding, which is what is changed here.
		$last = count( $path ) - 1;
		unset( $path[ $last ]['atts']['_dynamic_attributes'] );
		return self::restyle_refusal( $path, array(), false ) ?? Divi_Access::module_refusal( $path[ $last ]['tag'] ) ?? self::style_refusal( $path[ $last ]['tag'], $field );
	}

	/** Why nothing in the last element of a path may be replaced by this account, or null. */
	public static function replace_refusal( array $path ): ?string {
		return self::adapter()->element_refusal( $path[ count( $path ) - 1 ]['tag'] ) ?? self::restyle_refusal( $path, array(), false );
	}

	/** Why this field of an element, whose definition is that of $base, may not be changed by this account, or null. */
	public static function replace_field_refusal( array $item, string $field, string $base ): ?string {
		$dynamic = explode( ',', (string) ( $item['atts']['_dynamic_attributes'] ?? '' ) );
		if ( in_array( $field, $dynamic, true ) || in_array( $base, $dynamic, true ) ) {
			return 'it is filled by Divi dynamic content; change that in the Divi Builder.';
		}
		return self::style_refusal( $item['tag'], $base );
	}

	/** Why this account may not change global colors, or null. */
	public static function color_refusal(): ?string {
		return self::site_problem() ?? Divi_Access::field_refusal( 'color', 'color_option' );
	}

	/** Why this account may not set this field of a module in a preset, or null. */
	public static function style_refusal( string $tag, string $field ): ?string {
		$definition = Site_Styles::fields( $tag )[ $field ] ?? array();
		$tab        = (string) ( $definition['tab_slug'] ?? '' );
		// Easy MCP AI leaves Divi's Advanced tab alone on pages, but a preset may hold these fields.
		if ( 'custom_css' === $tab ) {
			return et_pb_is_allowed( 'custom_css_settings' ) ? null : sprintf( 'Divi\'s Role Editor does not give this account "Advanced Settings" (Divi › Role Editor), which field "%s" needs.', $field );
		}
		return Divi_Access::module_refusal( $tag ) ?? Divi_Access::tab_refusal( $field, $tab ) ?? Divi_Access::field_refusal( $field, (string) ( $definition['option_category'] ?? '' ) );
	}

	/** Every module Divi and its add-ons register, with their raw field definitions. */
	public static function modules(): array {
		return Divi4_Adapter::module_reader();
	}

	public static function value_refusal( string $tag, string $field, string $value ): ?string {
		return self::adapter()->value_refusal( $tag, $field, $value );
	}

	public static function save_problems( string $content ): array {
		return self::adapter()->save_problems( $content );
	}

	/** Parsed layout with byte offsets, addressed the way wp_get_page_layout addresses it. */
	public static function items( string $content ): array {
		if ( strlen( self::adapter()->masked( $content ) ) !== strlen( $content ) ) {
			throw new Refusal( 'This layout cannot be edited by position: Easy MCP AI reads it in a changed form.' );
		}
		return self::adapter()->layout_items( $content );
	}

	public static function is_text( array $item ): bool {
		return Shortcode_Tree::TEXT === $item['tag'];
	}

	/** Who has the post open in an editor, the calling account included, or null. */
	public static function editing_user( int $post_id ): ?string {
		$other = Layout_Adapter::editing_user( $post_id );
		if ( null !== $other ) {
			return $other;
		}
		$lock   = explode( ':', (string) get_post_meta( $post_id, '_edit_lock', true ) );
		$window = (int) apply_filters( 'wp_check_post_lock_window', 150 );
		if ( (int) $lock[0] <= time() - $window || (int) ( $lock[1] ?? 0 ) !== get_current_user_id() ) {
			return null;
		}
		return 'This same account';
	}

	public static function lock( int $post_id ): string {
		return Layout_Lock::acquire( $post_id );
	}

	public static function holds( int $post_id, string $token ): bool {
		return Layout_Lock::holds( $post_id, $token );
	}

	public static function unlock( int $post_id, string $token ): void {
		Layout_Lock::release( $post_id, $token );
	}

	public static function after_save( int $post_id ): void {
		Divi_Access::after_save( $post_id );
	}
}
