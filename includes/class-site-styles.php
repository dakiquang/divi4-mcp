<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Divi 4 global colors and module presets, stored the way the Visual Builder stores them. */
final class Site_Styles {

	/** Set in the Customizer. Divi drops them when it saves global colors. */
	const CUSTOMIZER_COLORS = array( 'gcid-primary-color', 'gcid-secondary-color', 'gcid-heading-color', 'gcid-body-color' );

	const COLOR_TYPES = array( 'color', 'color-alpha', 'background-field' );

	/** Field types that hold content or conditions, not style. */
	const CONTENT_TYPES = array( 'text', 'textarea', 'tiny_mce', 'codemirror', 'computed', 'display_conditions', 'hidden', 'warning' );

	const STATES = '/(?:_tablet|_phone|_last_edited|__hover|__hover_enabled|__sticky|__sticky_enabled)$/';

	private static $registry;

	/** Modules whose grouped fields are in the registry already. */
	private static $expanded = array();

	public static function colors(): array {
		$stored = et_get_option( 'et_global_colors' );
		return is_array( $stored ) ? $stored : array();
	}

	public static function presets(): object {
		$stored = et_get_option( \ET_Builder_Global_Presets_Settings::GLOBAL_PRESETS_OPTION, (object) array(), '', true, false, '', '', true );
		return (object) ( is_object( $stored ) || is_array( $stored ) ? $stored : array() );
	}

	public static function version( $value ): string {
		return substr( md5( (string) maybe_serialize( $value ) ), 0, 16 );
	}

	/** Every active global color, the Customizer ones included, as ID => color. */
	public static function active_colors(): array {
		$colors = array();
		foreach ( (array) et_builder_get_all_global_colors( true ) as $id => $data ) {
			if ( 'no' !== ( $data['active'] ?? 'yes' ) ) {
				$colors[ (string) $id ] = (string) ( $data['color'] ?? '' );
			}
		}
		return $colors;
	}

	/** Reads stored values again instead of what this request loaded at its start. */
	public static function forget_loaded(): void {
		unset( $GLOBALS['et_theme_options'] );
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'et_' . $GLOBALS['shortname'], 'options' );
		wp_cache_delete( 'et_' . $GLOBALS['shortname'] . '_' . \ET_Builder_Global_Presets_Settings::GLOBAL_PRESETS_OPTION, 'options' );
	}

	/**
	 * Runs one change of site-wide styles alone, and never while a builder is open: the builder saves
	 * its own copy of all colors and presets, which would silently undo the change.
	 */
	public static function change( bool $dry_run, callable $change ): array {
		Bridge::require_tested_divi();
		self::require_support();
		$lock = $dry_run ? '' : Bridge::lock( 0 );
		if ( ! $dry_run && '' === $lock ) {
			throw new Refusal( 'Another change of the site styles is being saved. Read them again and redo the change.' );
		}
		try {
			self::forget_loaded();
			$open     = Open_Builders::all();
			$warnings = array();
			if ( array() !== $open ) {
				$text = sprintf( 'These pages are open in an editor: %s. Divi saves all global colors and presets from there, which would undo this change.', implode( '; ', $open ) );
				if ( ! $dry_run ) {
					throw new Refusal( $text . ' Nothing was saved. Try again a few minutes after they are closed.' );
				}
				$warnings[] = $text;
			}
			return Layout_Writer::with_warnings( $change(), $warnings );
		} finally {
			if ( '' !== $lock ) {
				Bridge::unlock( 0, $lock );
			}
		}
	}

	public static function save_colors( array $colors ): void {
		// Divi's listener would write these into the Customizer, also when they are old leftovers.
		$colors = array_diff_key( $colors, array_flip( self::CUSTOMIZER_COLORS ) );
		do_action( 'et_global_colors_saved', $colors ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Divi's own hook, fired as its builder fires it.
		et_update_option( 'et_global_colors', $colors );
		\ET_Core_PageResource::remove_static_resources( 'all', 'all' );
		self::forget_loaded();
		self::require_stored( $colors, self::colors() );
	}

	/** Stores all presets and records them in Divi's preset history, so the builder can undo the change. */
	public static function save_presets( object $presets ): void {
		$history = \ET_Builder_Global_Presets_History::instance();
		$before  = self::presets();
		$latest  = self::history_item( (int) $history->get_global_history_index() );
		if ( array() !== (array) $before && ( null === $latest || self::version( $latest->settings ) !== self::version( $before ) ) ) {
			$history->add_global_history_record( $before );
		}
		et_update_option( \ET_Builder_Global_Presets_Settings::GLOBAL_PRESETS_OPTION, $presets, false, '', '', true );
		$history->add_global_history_record( $presets ); // Also clears the generated CSS.

		$index = (int) $history->get_global_history_index();
		$added = self::history_item( $index );
		if ( null !== $added ) {
			$added->label = 'Divi 4 MCP';
			et_update_option( \ET_Builder_Global_Presets_History::GLOBAL_PRESETS_HISTORY_ITEM . '_' . $index, $added, false, '', '', true );
		}
		\ET_Builder_Ajax_Cache::instance()->unset_( 'ET_Builder_Global_Presets_History' );
		self::forget_loaded();
		self::require_stored( $presets, self::presets() );
	}

	/** Divi keeps what it was told to save in memory, also when the database did not take it. */
	private static function require_stored( $wanted, $stored ): void {
		if ( wp_json_encode( $wanted ) !== wp_json_encode( $stored ) ) {
			throw new Refusal( 'WordPress did not store the change as sent: the database or another plugin changed it. Read the present values again.' );
		}
	}

	/** Old versions of Divi 4 have no global colors or presets. */
	public static function require_support(): void {
		if ( ! class_exists( '\ET_Builder_Global_Presets_Settings' ) || ! function_exists( 'et_builder_get_all_global_colors' ) ) {
			throw new Refusal( sprintf( 'Divi %s has no global colors and presets in the form used here. Update Divi.', Bridge::divi_version() ) );
		}
	}

	private static function history_item( int $index ): ?object {
		$item = $index < 0 ? null : et_get_option( \ET_Builder_Global_Presets_History::GLOBAL_PRESETS_HISTORY_ITEM . '_' . $index, false, '', false, false, '', '', true );
		return is_object( $item ) && isset( $item->settings ) ? $item : null;
	}

	/** Definitions of the fields of a module, as Divi registers them, or null for an unknown module. */
	public static function fields( string $module ): ?array {
		if ( null === self::$registry ) {
			self::$registry = Bridge::modules();
		}
		$module = self::base_module( $module );
		if ( isset( self::$registry[ $module ]['fields'] ) && ! isset( self::$expanded[ $module ] ) ) {
			self::$expanded[ $module ]             = true;
			self::$registry[ $module ]['fields'] += self::grouped_fields( $module );
		}
		return self::$registry[ $module ]['fields'] ?? null;
	}

	/**
	 * Fields that Divi registers in groups: borders, shadows and transforms. A group stands in the list of a
	 * module as the ID of a template, or as one field with the real ones in it.
	 */
	private static function grouped_fields( string $module ): array {
		$listed = array();
		foreach ( (array) ( \ET_Builder_Element::get_modules()[ $module ]->fields_unprocessed ?? array() ) as $name => $field ) {
			if ( is_array( $field ) ) {
				$listed[ $name ] = $field;
			} elseif ( et_pb_option_template()->is_option_template_field( (string) $name ) ) {
				$listed += (array) et_pb_option_template()->rebuild_field_template( (string) $name );
			}
		}
		$fields = array();
		foreach ( $listed as $name => $field ) {
			foreach ( (array) ( $field['composite_structure'] ?? array() ) as $part ) {
				foreach ( (array) ( $part['controls'] ?? array() ) as $control => $definition ) {
					$fields[ $control ] = (array) $definition + array_intersect_key( $field, array_flip( array( 'tab_slug', 'option_category' ) ) );
				}
			}
			if ( ! isset( $field['composite_structure'] ) ) {
				$fields[ $name ] = $field;
			}
		}
		return $fields;
	}

	/** Names of the color fields of a module, without their variants for hover, tablet and so on. */
	public static function color_fields( string $module ): array {
		$names = array();
		foreach ( (array) self::fields( $module ) as $name => $field ) {
			if ( in_array( $field['type'] ?? '', self::COLOR_TYPES, true ) && ! preg_match( self::STATES, (string) $name ) ) {
				$names[] = (string) $name;
			}
		}
		return $names;
	}

	/** Divi keeps separate presets for some variants, such as fullwidth sections. */
	public static function base_module( string $module ): string {
		foreach ( array( 'et_pb_section', 'et_pb_slide', 'et_pb_column' ) as $base ) {
			if ( in_array( $module, \ET_Builder_Global_Presets_Settings::instance()->get_module_additional_slugs( $base ), true ) ) {
				return $base;
			}
		}
		return $module;
	}

	/** The name under which Divi looks for presets of an element. */
	public static function preset_module( array $path ): string {
		$element = $path[ count( $path ) - 1 ];
		$parent  = $path[ count( $path ) - 2 ] ?? array( 'tag' => '' );
		switch ( $element['tag'] ) {
			case 'et_pb_section':
				return 'on' === ( $element['atts']['fullwidth'] ?? '' ) ? 'et_pb_section_fullwidth' : ( 'on' === ( $element['atts']['specialty'] ?? '' ) ? 'et_pb_section_specialty' : 'et_pb_section' );
			case 'et_pb_slide':
				return 'et_pb_fullwidth_slider' === $parent['tag'] ? 'et_pb_slide_fullwidth' : 'et_pb_slide';
			case 'et_pb_column':
				return 'on' === ( $path[0]['atts']['specialty'] ?? '' ) ? 'et_pb_column_specialty' : 'et_pb_column';
			case 'et_pb_column_inner':
				return 'et_pb_column';
		}
		return $element['tag'];
	}

	/** Why a preset may not hold this value, or null. */
	public static function setting_refusal( string $module, string $name, string $value ): ?string {
		$fields = (array) self::fields( $module );
		$base   = (string) preg_replace( self::STATES, '', $name );
		$field  = $fields[ $base ] ?? null;
		if ( null === $field || '' === $name || '_' === $name[0] || in_array( $base, array( 'global_colors_info', 'admin_label' ), true ) || ! ( isset( $fields[ $name ] ) || $base !== $name ) ) {
			return sprintf( '%1$s has no setting "%2$s".', $module, $name );
		}
		$type = (string) ( $field['type'] ?? '' );
		if ( in_array( $type, self::CONTENT_TYPES, true ) ) {
			return sprintf( 'setting "%s" holds content, not style, so it stays out of presets.', $name );
		}
		if ( preg_match( '/[<"\[\]\\\\]|%22|%5[bcd]|%9[123]/i', $value ) ) {
			return sprintf( 'setting "%s" holds a character that cannot be stored safely in a preset (< " [ ] \\).', $name );
		}
		$colors = self::active_colors();
		foreach ( self::color_ids( $value ) as $id ) {
			if ( ! isset( $colors[ $id ] ) ) {
				return sprintf( 'setting "%1$s": there is no active global color %2$s.', $name, $id );
			}
		}
		if ( preg_match( '/(?:_last_edited|_enabled)$/', $name ) ) {
			return preg_match( '/^(?:on|off)?(?:\|[a-z]*)*$/', $value ) ? null : sprintf( 'setting "%s" takes on or off, such as "on|desktop".', $name );
		}
		if ( in_array( $type, self::COLOR_TYPES, true ) && ! isset( $colors[ $value ] ) && ! self::is_color( $value ) ) {
			return sprintf( 'setting "%s" takes a color such as #1a2b3c or rgba(0,0,0,0.5), or the ID of a global color.', $name );
		}
		if ( 'yes_no_button' === $type && ! in_array( $value, array( 'on', 'off' ), true ) ) {
			return sprintf( 'setting "%s" takes on or off.', $name );
		}
		if ( 'select' === $type && isset( $field['options'] ) && is_array( $field['options'] ) && ! self::has_option( $field['options'], $value ) ) {
			return sprintf( 'setting "%1$s" takes one of: %2$s.', $name, implode( ', ', array_slice( array_keys( $field['options'] ), 0, 40 ) ) );
		}
		if ( 'select_box_shadow' === $type && ! in_array( $value, array_column( (array) ( $field['presets'] ?? array() ), 'value' ), true ) ) {
			return sprintf( 'setting "%1$s" takes one of: %2$s.', $name, implode( ', ', array_column( (array) ( $field['presets'] ?? array() ), 'value' ) ) );
		}
		$refusal = Bridge::value_refusal( self::base_module( $module ), $base, $value );
		return null === $refusal ? null : sprintf( 'setting "%1$s" %2$s', $name, $refusal );
	}

	/** Whether a setting holds CSS declarations. The free-form field holds whole rules instead. */
	public static function is_css_declarations( string $module, string $name ): bool {
		$base = (string) preg_replace( self::STATES, '', $name );
		return 'custom_css' === ( self::fields( $module )[ $base ]['type'] ?? '' ) && 'custom_css_free_form' !== $base && ! preg_match( '/(?:_last_edited|_enabled)$/', $name );
	}

	/** Divi puts its own declarations right after these, so a missing last semicolon breaks both. */
	public static function closed_css( string $css ): string {
		$css = rtrim( $css );
		return '' === $css || ';' === substr( $css, -1 ) ? $css : $css . ';';
	}

	/** Some lists are grouped, with the real options one level down. */
	private static function has_option( array $options, string $value ): bool {
		foreach ( $options as $key => $option ) {
			if ( (string) $key === $value || ( is_array( $option ) && self::has_option( $option, $value ) ) ) {
				return true;
			}
		}
		return false;
	}

	public static function is_color( string $value ): bool {
		if ( preg_match( '/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value ) ) {
			return true;
		}
		$part = '\s*-?(?:\d+(?:\.\d+)?|\.\d+)(?:%|deg)?\s*';
		return (bool) preg_match( "/^(?:rgb|hsl)a?\\({$part},{$part},{$part}(?:,{$part})?\\)$/i", $value );
	}

	/** IDs of the global colors a value uses. */
	public static function color_ids( string $value ): array {
		preg_match_all( '/gcid-[0-9a-z-]+/i', $value, $found );
		return array_values( array_unique( $found[0] ) );
	}

	/** Divi's index of the settings that use a global color, as JSON. */
	public static function colors_info( array $settings ): string {
		$info = array();
		foreach ( $settings as $name => $value ) {
			if ( 'global_colors_info' !== $name && is_string( $value ) ) {
				foreach ( self::color_ids( $value ) as $id ) {
					$info[ $id ][] = (string) $name;
				}
			}
		}
		return (string) wp_json_encode( (object) $info );
	}
}
