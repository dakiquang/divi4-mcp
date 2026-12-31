<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** The few settings of the whole site that can be changed here, as items of a remembered change, by Divi's option name. */
final class Setting_Items {

	/** Option => what Divi uses when it is not stored, see fallback() for one that depends. Anything else, such as API keys, is never read or kept. */
	const OPTIONS = array(
		'heading_font'             => 'none',
		'body_font'                => 'none',
		'divi_logo'                => '',
		'divi_fixed_nav'           => 'on',
		'divi_back_to_top'         => 'false',
		'divi_show_facebook_icon'  => 'on',
		'divi_facebook_url'        => '#',
		'divi_show_twitter_icon'   => 'on',
		'divi_twitter_url'         => '#',
		'divi_show_instagram_icon' => 'false',
		'divi_instagram_url'       => '#',
		'divi_show_rss_icon'       => 'on',
		'divi_rss_url'             => '',
		'divi_color_palette'       => '#000000|#FFFFFF|#E02B20|#E09900|#EDF000|#7CDA24|#0C71C3|#8300E9',
	);

	const FONTS = array( 'heading_font', 'body_font' );

	/** Whether this account may change such items. Fonts are set in the Customizer, the rest in the Theme Options. */
	public static function can( array $items = array() ): bool {
		if ( ! Bridge::divi4_active() || ! current_user_can( 'edit_theme_options' ) ) {
			return false;
		}
		$fonts = array_intersect( $items, self::FONTS );
		return ( array() === $fonts || et_pb_is_allowed( 'theme_customizer' ) ) && ( count( $fonts ) === count( $items ) || et_pb_is_allowed( 'theme_options' ) );
	}

	/** Runs a change of these items alone. */
	public static function change( bool $dry_run, callable $change ): array {
		Bridge::require_tested_divi();
		$lock = $dry_run ? '' : Bridge::lock( 0 );
		if ( ! $dry_run && '' === $lock ) {
			throw new Refusal( 'Another change of the site is being saved. Read the settings again and redo the change.' );
		}
		try {
			Site_Styles::forget_loaded();
			return $change();
		} finally {
			if ( '' !== $lock ) {
				Bridge::unlock( 0, $lock );
			}
		}
	}

	/** Stored values, null for those Divi has a default for. */
	public static function read( array $options ): array {
		Site_Styles::forget_loaded();
		$found = array();
		foreach ( array_intersect( $options, array_keys( self::OPTIONS ) ) as $option ) {
			$value            = et_get_option( $option, null );
			$found[ $option ] = is_scalar( $value ) && false !== $value ? (string) $value : null;
		}
		return $found;
	}

	/** What Divi uses for a setting that is not stored. New sites show the Instagram icon, older ones do not. */
	public static function fallback( string $option ): string {
		return 'divi_show_instagram_icon' === $option && et_divi_is_fresh_install() ? 'on' : self::OPTIONS[ $option ];
	}

	/** A setting never counts as gone: it has a default. */
	public static function is_gone( $value ): bool {
		return false;
	}

	public static function same( $one, $two ): bool {
		return $one === $two;
	}

	public static function flat( $value ): array {
		return array( 'value' => $value );
	}

	public static function name( string $option, $value ): string {
		return $option;
	}

	/** Refuses when these values cannot be put back. */
	public static function check( array $change ): void {
		foreach ( array_intersect_key( $change['before'], array_flip( self::FONTS ) ) as $font ) {
			if ( null !== $font && 'none' !== $font && ! in_array( $font, Site_Settings::fonts(), true ) ) {
				throw new Refusal( sprintf( 'The font "%s" is no longer in Divi.', $font ) );
			}
		}
	}

	public static function put( array $values ): void {
		foreach ( $values as $option => $value ) {
			if ( null === $value ) {
				et_delete_option( $option );
			} else {
				et_update_option( $option, $value );
			}
		}
		\ET_Core_PageResource::remove_static_resources( 'all', 'all' );
		Site_Styles::forget_loaded();
	}

	/** What a reply says about the state after a change. */
	public static function state( array $options ): array {
		return Site_Settings::describe();
	}
}
