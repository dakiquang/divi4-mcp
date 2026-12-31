<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Presets as items of a remembered change: "module/preset ID", and "module/default" for the ID of its default. */
final class Preset_Items {

	const DEFAULT_ITEM = 'default';

	/** Whether this account may change such items. */
	public static function can( array $items = array() ): bool {
		return Bridge::divi4_active() && current_user_can( 'edit_theme_options' ) && current_user_can( 'switch_themes' );
	}

	/** Runs a change of these items alone, with the checks every change of them goes through. */
	public static function change( bool $dry_run, callable $change ): array {
		return Site_Styles::change( $dry_run, $change );
	}

	public static function read( array $items ): array {
		Site_Styles::forget_loaded();
		$presets = self::copy( Site_Styles::presets() );
		$found   = array();
		foreach ( $items as $item ) {
			list( $module, $id ) = explode( '/', $item, 2 );
			$found[ $item ]      = self::DEFAULT_ITEM === $id ? self::default_id( $presets, $module ) : ( $presets->$module->presets->$id ?? null );
			if ( null === $found[ $item ] && \ET_Builder_Global_Presets_Settings::MODULE_INITIAL_PRESET_ID === $id ) {
				// Divi stores its first preset only once something changes. Until then it is there, without settings.
				$found[ $item ] = \ET_Builder_Global_Presets_Settings::generate_module_initial_presets_structure( $module, \ET_Builder_Element::get_modules() )->presets->$id;
			}
		}
		return $found;
	}

	/** Presets of the site as a value of its own, so a change of one does not reach the other. */
	public static function copy( object $presets ): object {
		return unserialize( serialize( $presets ), array( 'allowed_classes' => array( 'stdClass' ) ) ); // phpcs:ignore -- a deep copy.
	}

	private static function default_id( object $presets, string $module ): string {
		return (string) ( $presets->$module->default ?? \ET_Builder_Global_Presets_Settings::MODULE_INITIAL_PRESET_ID );
	}

	public static function is_gone( $preset ): bool {
		return null === $preset;
	}

	public static function same( $one, $two ): bool {
		$one = self::flat( $one );
		$two = self::flat( $two );
		ksort( $one );
		ksort( $two );
		return $one === $two;
	}

	/** Name and settings. Divi writes the times and its index of colors again on its own. */
	public static function flat( $preset ): array {
		if ( null === $preset || is_string( $preset ) ) {
			return null === $preset ? array() : array( 'default_preset_id' => $preset );
		}
		$settings = array_map(
			static function ( $value ) {
				return is_scalar( $value ) ? (string) $value : wp_json_encode( $value );
			},
			(array) ( $preset->settings ?? array() )
		);
		unset( $settings['global_colors_info'] );
		return array( 'preset_name' => (string) ( $preset->name ?? '' ) ) + $settings;
	}

	public static function name( string $item, $preset ): string {
		$module = explode( '/', $item, 2 )[0];
		return is_object( $preset ) ? sprintf( '%1$s: %2$s', $module, $preset->name ?? '' ) : 'default preset of ' . $module;
	}

	/** Refuses when these values cannot be put back. */
	public static function check( array $change ): void {
		$presets = self::copy( Site_Styles::presets() );
		self::apply( $presets, $change['before'] );
		foreach ( $change['before'] as $item => $preset ) {
			list( $module, $id ) = explode( '/', $item, 2 );
			foreach ( array_keys( Site_Changes::differences( $change, $item ) ) as $setting ) {
				$field = (string) preg_replace( Site_Styles::STATES, '', (string) $setting );
				if ( isset( Site_Styles::fields( $module )[ $field ] ) ) {
					$refusal = Bridge::style_refusal( Site_Styles::base_module( $module ), $field );
					if ( null !== $refusal ) {
						throw new Refusal( sprintf( 'This account cannot put back "%1$s" of %2$s: %3$s', $setting, $module, $refusal ) );
					}
				}
			}
			$default = self::default_id( $presets, $module );
			if ( \ET_Builder_Global_Presets_Settings::MODULE_INITIAL_PRESET_ID !== $default && ! isset( $presets->$module->presets->$default ) ) {
				throw new Refusal( sprintf( '%1$s would be left without its default preset (%2$s). Make another preset the default first.', $module, $default ) );
			}
			if ( self::is_gone( $preset ) ) {
				self::require_unused( $module, $id );
			}
		}
	}

	public static function require_unused( string $module, string $id ): void {
		Style_Usage::require_unnamed( $id, sprintf( 'Preset %1$s of %2$s', $id, $module ), array() );
	}

	private static function apply( object $presets, array $values ): void {
		$now = (int) round( microtime( true ) * 1000 );
		foreach ( $values as $item => $value ) {
			list( $module, $id ) = explode( '/', $item, 2 );
			if ( ! isset( $presets->$module->presets ) ) {
				$presets->$module = \ET_Builder_Global_Presets_Settings::generate_module_initial_presets_structure( $module, \ET_Builder_Element::get_modules() );
			}
			if ( self::DEFAULT_ITEM === $id ) {
				$presets->$module->default = $value;
			} elseif ( null === $value ) {
				unset( $presets->$module->presets->$id );
			} else {
				$value->updated                 = $now;
				$presets->$module->presets->$id = $value;
			}
		}
	}

	public static function put( array $values ): void {
		$presets = self::copy( Site_Styles::presets() );
		self::apply( $presets, $values );
		Site_Styles::save_presets( $presets );
	}

	/** What a reply says about the state after a change. */
	public static function state( array $items ): array {
		return array( 'version' => Site_Styles::version( Site_Styles::presets() ) );
	}
}
