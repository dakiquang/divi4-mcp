<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Finds what elements of the same kind have in common in their Design tab, and moves it into a preset.
 *
 * Divi lays the settings of an element over those of its preset. An element looks the same after the move
 * when both together give the same settings as before, and that is checked for each one.
 */
final class Shared_Styles {

	/** Attributes that are not part of how an element looks. */
	const NOT_STYLE = array( '_module_preset', 'global_colors_info' );

	/**
	 * Settings from the Design tab that an element has itself and that a preset can hold, as name => value.
	 *
	 * @param array $path The element, with its ancestors first.
	 */
	public static function own( array $path ): array {
		$element = $path[ count( $path ) - 1 ];
		$module  = Site_Styles::preset_module( $path );
		$fields  = Site_Styles::fields( $element['tag'] ) ?? array();
		$bound   = Dynamic_Content::bound( $element );
		$own     = array();
		foreach ( Attributes::of( $element ) as $name => list( , $value, $readable ) ) {
			$name = (string) $name;
			$base = (string) preg_replace( Site_Styles::STATES, '', $name );
			if ( $readable && 'advanced' === ( $fields[ $base ]['tab_slug'] ?? '' ) && ! in_array( $base, $bound, true ) && null === Site_Styles::setting_refusal( $module, $name, $value ) ) {
				$own[ $name ] = $value;
			}
		}
		ksort( $own );
		return $own;
	}

	/** The preset an element follows: the one it names, or the default of its module. */
	public static function preset_of( object $presets, array $path ): string {
		$module = Site_Styles::preset_module( $path );
		$id     = (string) ( $path[ count( $path ) - 1 ]['atts']['_module_preset'] ?? '' );
		return isset( $presets->$module->presets->$id ) ? $id : (string) ( $presets->$module->default ?? \ET_Builder_Global_Presets_Settings::MODULE_INITIAL_PRESET_ID );
	}

	public static function settings_of( object $presets, string $module, string $id ): array {
		return array_diff_key( (array) ( $presets->$module->presets->$id->settings ?? array() ), array_flip( self::NOT_STYLE ) );
	}

	/** A new preset with the look of an element: its present preset with the element's own Design settings over it. */
	public static function preset_from( object $presets, array $path, string $address, string $name ): object {
		$module = Site_Styles::preset_module( $path );
		$own    = self::own( $path );
		if ( array() === $own ) {
			throw new Refusal( sprintf( 'Element %s has no Design settings of its own that a preset can hold.', $address ) );
		}
		foreach ( array_keys( $own ) as $setting ) {
			$refusal = Bridge::style_refusal( $path[ count( $path ) - 1 ]['tag'], (string) preg_replace( Site_Styles::STATES, '', (string) $setting ) );
			if ( null !== $refusal ) {
				throw new Refusal( sprintf( 'Element %1$s, "%2$s": %3$s', $address, $setting, $refusal ) );
			}
		}
		$now      = (int) round( microtime( true ) * 1000 );
		$settings = array_merge( self::settings_of( $presets, $module, self::preset_of( $presets, $path ) ), $own );
		$preset   = (object) array(
			'name'     => $name,
			'created'  => $now,
			'updated'  => $now,
			'version'  => (string) ( $path[ count( $path ) - 1 ]['atts']['_builder_version'] ?? '' ),
			'settings' => (object) $settings,
		);
		// An element saved by an old version of Divi may hold values that Divi rewrites as it shows them.
		\ET_Builder_Global_Presets_Settings::migrate_settings_as_module_attributes( $preset, $module );
		if ( array_intersect_key( (array) $preset->settings, $settings ) != $settings ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- the order says nothing.
			throw new Refusal( sprintf( 'Element %s holds settings of an old version of Divi. Open and save the page in the Visual Builder first.', $address ) );
		}
		$preset->version                      = Bridge::divi_version();
		$preset->settings                     = (object) $settings;
		$preset->settings->global_colors_info = Site_Styles::colors_info( $settings );
		return $preset;
	}

	/**
	 * What an element stores to follow a preset, as attribute => value or null, or why its look would change.
	 *
	 * @param array $settings Settings of the preset.
	 * @return array|string
	 */
	public static function moved( object $presets, array $path, string $preset_id, array $settings ) {
		$element  = $path[ count( $path ) - 1 ];
		$module   = Site_Styles::preset_module( $path );
		$settings = array_diff_key( $settings, array_flip( self::NOT_STYLE ) );
		$atts     = array_diff_key( array_filter( (array) $element['atts'], 'is_string' ), array_flip( self::NOT_STYLE ) );
		$before   = array_merge( self::settings_of( $presets, $module, self::preset_of( $presets, $path ) ), $atts );
		$drop     = array();
		foreach ( array_keys( self::own( $path ) ) as $name ) {
			if ( isset( $settings[ $name ] ) && $settings[ $name ] === $atts[ $name ] ) {
				$drop[ $name ] = null;
			}
		}
		$after = array_merge( $settings, array_diff_key( $atts, $drop ) );
		$other = array();
		foreach ( array_keys( $before + $after ) as $name ) {
			if ( ( $before[ $name ] ?? null ) !== ( $after[ $name ] ?? null ) ) {
				$other[] = (string) $name;
			}
		}
		if ( array() !== $other ) {
			return sprintf( 'it would look different: %1$s%2$s.', implode( ', ', array_slice( $other, 0, 8 ) ), count( $other ) > 8 ? ' and more' : '' );
		}
		return array( '_module_preset' => $preset_id ) + $drop;
	}
}
