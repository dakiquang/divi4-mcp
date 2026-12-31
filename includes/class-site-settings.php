<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Reads and changes the design settings of the whole site: fonts, logo, navigation, social links and the default palette. */
final class Site_Settings {

	const SOCIAL = array(
		'facebook'  => 'facebook',
		'x'         => 'twitter',
		'instagram' => 'instagram',
		'rss'       => 'rss',
	);

	const INTEGRATION = array(
		'head'          => array( 'divi_integrate_header_enable', 'divi_integration_head' ),
		'body'          => array( 'divi_integrate_body_enable', 'divi_integration_body' ),
		'single_top'    => array( 'divi_integrate_singletop_enable', 'divi_integration_single_top' ),
		'single_bottom' => array( 'divi_integrate_singlebottom_enable', 'divi_integration_single_bottom' ),
	);

	/** Customizer settings that are only read, with Divi's defaults. */
	const TYPOGRAPHY = array(
		'body_font_size'      => 14,
		'body_font_height'    => 1.7,
		'body_font_weight'    => '500',
		'body_header_size'    => 30,
		'body_header_height'  => 1,
		'body_header_spacing' => 0,
		'heading_font_weight' => '500',
	);

	const LAYOUT = array(
		'content_width' => 1080,
		'gutter_width'  => 3,
		'boxed_layout'  => false,
	);

	/** Every font Divi can use on this site, the uploaded ones included. */
	public static function fonts(): array {
		return array_map( 'strval', array_keys( et_builder_get_custom_fonts() + et_builder_get_fonts() ) );
	}

	/** @param array $planned Option => value that is not stored yet. */
	private static function values( array $planned ): array {
		$values = array();
		foreach ( Setting_Items::read( array_keys( Setting_Items::OPTIONS ) ) as $option => $value ) {
			$values[ $option ] = $planned[ $option ] ?? $value ?? Setting_Items::fallback( $option );
		}
		return $values;
	}

	/**
	 * The settings that can be changed, with their version.
	 *
	 * @param array $planned Option => value that is not stored yet.
	 */
	public static function describe( array $planned = array() ): array {
		$values = self::values( $planned );
		$social = array();
		foreach ( self::SOCIAL as $name => $option ) {
			$social[ $name ] = array(
				'show' => 'on' === $values[ "divi_show_{$option}_icon" ],
				'url'  => $values[ "divi_{$option}_url" ],
			);
		}
		return array(
			'settings' => array(
				'heading_font'  => $values['heading_font'],
				'body_font'     => $values['body_font'],
				'logo'          => $values['divi_logo'],
				'fixed_nav'     => 'on' === $values['divi_fixed_nav'],
				'back_to_top'   => 'on' === $values['divi_back_to_top'],
				'social'        => $social,
				'color_palette' => explode( '|', $values['divi_color_palette'] ),
			),
			'version'  => Site_Styles::version( $values ),
		);
	}

	/** What only this class reads: it cannot be changed here. */
	public static function context( bool $with_code ): array {
		$read = static function ( array $options ): array {
			foreach ( $options as $option => $default ) {
				$options[ $option ] = et_get_option( $option, $default );
			}
			return $options;
		};
		$css  = (string) wp_get_custom_css();
		$may  = current_user_can( 'manage_options' ) && current_user_can( 'unfiltered_html' );
		$code = array();
		foreach ( self::INTEGRATION as $place => $options ) {
			$stored         = (string) et_get_option( $options[1], '' );
			$code[ $place ] = array(
				'on'       => 'on' === et_get_option( $options[0], 'on' ),
				'has_code' => '' !== trim( $stored ),
			);
			if ( $with_code && $may ) {
				$code[ $place ]['code'] = $stored;
			}
		}
		$accent = (string) et_get_option( 'accent_color', '#2ea3f2' );
		return array(
			'typography'       => $read( self::TYPOGRAPHY ),
			'layout'           => $read( self::LAYOUT ),
			'colors'           => array(
				'accent'           => $accent,
				'secondary_accent' => (string) et_get_option( 'secondary_accent_color', '#2ea3f2' ),
				'heading'          => (string) et_get_option( 'header_color', '#666666' ),
				'body'             => (string) et_get_option( 'font_color', '#666666' ),
				'link'             => (string) et_get_option( 'link_color', $accent ),
			),
			'custom_css_bytes' => strlen( $css ),
			'integration'      => $code,
		) + ( $with_code ? array( 'custom_css' => $css ) : array() );
	}

	/** The design settings of one page. */
	public static function page( int $post_id ): array {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post || ! current_user_can( 'edit_post', $post_id ) ) {
			throw new Refusal( sprintf( 'This account cannot edit post %d.', $post_id ) );
		}
		$found = array(
			'post_id'     => $post_id,
			'custom_css'  => Page_Css::read( $post_id ),
			'css_version' => Page_Css::version( $post_id ),
		);
		foreach ( array(
			'page_layout'             => '_et_pb_page_layout',
			'side_nav'                => '_et_pb_side_nav',
			'gutter_width'            => '_et_pb_gutter_width',
			'content_area_background' => '_et_pb_content_area_background_color',
			'section_background'      => '_et_pb_section_background_color',
		) as $name => $key ) {
			$found[ $name ] = (string) get_post_meta( $post_id, $key, true );
		}
		return $found;
	}

	/** Option => value for what a call asks to change. */
	public static function planned( array $input ): array {
		$planned = array();
		foreach ( Setting_Items::FONTS as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$planned[ $field ] = self::font( trim( $input[ $field ] ) );
			}
		}
		if ( isset( $input['logo_id'] ) ) {
			$planned['divi_logo'] = self::logo( (int) $input['logo_id'] );
		}
		foreach ( array( 'fixed_nav', 'back_to_top' ) as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$planned[ 'divi_' . $field ] = $input[ $field ] ? 'on' : 'false';
			}
		}
		foreach ( self::SOCIAL as $name => $option ) {
			$wanted = $input['social'][ $name ] ?? array();
			if ( isset( $wanted['show'] ) ) {
				$planned[ "divi_show_{$option}_icon" ] = $wanted['show'] ? 'on' : 'false';
			}
			if ( isset( $wanted['url'] ) ) {
				$planned[ "divi_{$option}_url" ] = self::url( trim( $wanted['url'] ), $name );
			}
		}
		if ( isset( $input['color_palette'] ) ) {
			foreach ( $input['color_palette'] as $color ) {
				if ( $color !== et_sanitize_alpha_color( $color ) ) {
					throw new Refusal( sprintf( '"%s" is not a color. Use #1a2b3c or rgba(26,43,60,0.5).', $color ) );
				}
			}
			$planned['divi_color_palette'] = implode( '|', $input['color_palette'] );
		}
		return $planned;
	}

	private static function font( string $name ): string {
		if ( 'none' === strtolower( $name ) ) {
			return 'none';
		}
		$near = array();
		foreach ( self::fonts() as $font ) {
			if ( 0 === strcasecmp( $font, $name ) ) {
				return $font;
			}
			$at = '' === $name ? false : stripos( $font, strtok( $name, ' ' ) );
			if ( false !== $at ) {
				$near[ $font ] = $at;
			}
		}
		asort( $near );
		$near = array_keys( $near );
		throw new Refusal( sprintf( 'Divi has no font "%1$s" on this site.%2$s Use "none" for Divi\'s own default. Add one that Divi does not have with add-font.', $name, array() === $near ? '' : ' Similar: ' . implode( ', ', array_slice( $near, 0, 8 ) ) . '.' ) );
	}

	private static function logo( int $id ): string {
		if ( 0 === $id ) {
			return '';
		}
		$url = wp_attachment_is_image( $id ) || 'image/svg+xml' === get_post_mime_type( $id ) ? wp_get_attachment_url( $id ) : false;
		if ( ! $url || ! current_user_can( 'read_post', $id ) ) {
			throw new Refusal( sprintf( 'Media Library item %d is not an image.', $id ) );
		}
		return esc_url_raw( $url );
	}

	private static function url( string $url, string $name ): string {
		if ( '' === $url || '#' === $url ) {
			return $url;
		}
		if ( ! wp_http_validate_url( $url ) || esc_url_raw( $url, array( 'http', 'https' ) ) !== $url ) {
			throw new Refusal( sprintf( 'The address for %s has to be a full web address, such as https://example.com/page.', $name ) );
		}
		return $url;
	}
}
