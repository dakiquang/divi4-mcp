<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Global colors as items of a remembered change, by their ID. */
final class Color_Items {

	/** Whether this account may change such items. */
	public static function can( array $items = array() ): bool {
		return Bridge::divi4_active() && current_user_can( 'edit_theme_options' ) && array() === Bridge::missing() && null === Bridge::color_refusal();
	}

	/** Runs a change of these items alone, with the checks every change of them goes through. */
	public static function change( bool $dry_run, callable $change ): array {
		return Site_Styles::change( $dry_run, $change );
	}

	public static function read( array $ids ): array {
		Site_Styles::forget_loaded();
		$colors = Site_Styles::colors();
		$found  = array();
		foreach ( $ids as $id ) {
			$found[ $id ] = $colors[ $id ] ?? null;
		}
		return $found;
	}

	/** Divi removes a color by marking it as not active. */
	public static function is_gone( $color ): bool {
		return null === $color || 'no' === ( $color['active'] ?? 'yes' );
	}

	public static function same( $one, $two ): bool {
		return self::flat( $one ) === self::flat( $two );
	}

	public static function flat( $color ): array {
		return self::is_gone( $color ) ? array() : array( 'color' => (string) ( $color['color'] ?? '' ) );
	}

	public static function name( string $id, $color ): string {
		return $id;
	}

	/** Refuses when these values cannot be put back. */
	public static function check( array $change ): void {
		$refusal = Bridge::color_refusal();
		if ( null !== $refusal ) {
			throw new Refusal( $refusal );
		}
		foreach ( $change['before'] as $id => $color ) {
			if ( self::is_gone( $color ) ) {
				self::require_unused( (string) $id );
			}
		}
	}

	public static function require_unused( string $id ): void {
		$holders = array();
		foreach ( (array) Site_Styles::presets() as $module => $data ) {
			foreach ( (array) ( $data->presets ?? array() ) as $preset ) {
				$settings = (array) ( ( (object) $preset )->settings ?? array() );
				unset( $settings['global_colors_info'] );
				foreach ( $settings as $value ) {
					if ( is_string( $value ) && in_array( $id, Site_Styles::color_ids( $value ), true ) ) {
						$holders[] = sprintf( 'preset "%1$s" of %2$s', $preset->name ?? '', $module );
						break;
					}
				}
			}
		}
		Style_Usage::require_unnamed( $id, 'Global color ' . $id, $holders );
	}

	public static function put( array $values ): void {
		$colors = Site_Styles::colors();
		foreach ( $values as $id => $color ) {
			if ( ! self::is_gone( $color ) ) {
				$colors[ $id ] = array(
					'color'  => $color['color'],
					'active' => 'yes',
				) + ( $colors[ $id ] ?? $color );
				unset( $colors[ $id ]['replaced_with'] );
			} elseif ( isset( $colors[ $id ] ) ) {
				// Old revisions that still name the color keep showing it.
				$colors[ $id ]['active'] = 'no';
			}
		}
		Site_Styles::save_colors( $colors );
	}

	/** What a reply says about the state after a change. */
	public static function state( array $ids ): array {
		return array( 'version' => Site_Styles::version( Site_Styles::colors() ) );
	}
}
