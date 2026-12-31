<?php

use Divi4_MCP\Site_Changes;
use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	T::keep_options();
	delete_option( Site_Changes::OPTION );
	delete_transient( Divi4_MCP\Setting_Abilities::CLEARED );
	$get    = static function ( array $input = array() ) {
		return T::run( 'get-site-design', $input );
	};
	$change = static function ( array $input ) use ( $get ) {
		return T::run( 'update-site-design', $input + array( 'version' => $get()['version'] ) );
	};
	$undo   = static function ( $reply ) {
		return T::run( 'undo-site-change', array( 'change_id' => (string) ( $reply['change_id'] ?? '' ) ) );
	};
	$raw    = static function ( string $option ) {
		wp_cache_delete( 'et_divi', 'options' );
		wp_cache_delete( 'alloptions', 'options' );
		return get_option( 'et_divi' )[ $option ] ?? null;
	};

	// Things that must never leave the site.
	$secrets = array( 'secret-maps-key', 'secret-updates-key', 'secret-mail-token', 'secret-unknown' );
	$code    = '<script>/* secret-in-code */</script>';
	foreach ( array_keys( Divi4_MCP\Setting_Items::OPTIONS ) as $option ) {
		et_delete_option( $option );
	}
	et_update_option( 'google_api_key', $secrets[0] );
	et_update_option( 'divi_some_api_key', $secrets[3] );
	et_update_option( 'divi_integration_head', $code );
	et_update_option( 'divi_integrate_header_enable', 'on' );
	$others = array();
	foreach ( array( 'et_google_api_settings' => array( 'api_key' => $secrets[0] ), 'et_automatic_updates_options' => array( 'username' => 'x', 'api_key' => $secrets[1] ), 'et_bloom_options' => array( 'accounts' => $secrets[2] ) ) as $name => $value ) {
		$others[ $name ] = get_option( $name );
		update_option( $name, $value );
	}
	$leaks = static function ( $reply ) use ( $secrets ): array {
		return array_values( array_filter( $secrets, static function ( string $secret ) use ( $reply ): bool { return false !== strpos( (string) wp_json_encode( $reply ), $secret ); } ) );
	};

	// Reading.
	$first = $get();
	T::same( array( 'none', 'none', '', true, false, array( 'show' => true, 'url' => '#' ), 8 ), array( $first['settings']['heading_font'], $first['settings']['body_font'], $first['settings']['logo'], $first['settings']['fixed_nav'], $first['settings']['back_to_top'], $first['settings']['social']['x'], count( $first['settings']['color_palette'] ) ), 'what is not stored reads as Divi uses it' );
	T::same( array( array( 'on' => true, 'has_code' => true ), false, false ), array( $first['integration']['head'], $first['integration']['body']['has_code'], isset( $first['custom_css'] ) ), 'code is only announced' );
	$full = $get( array( 'with_code' => true ) );
	T::same( is_super_admin( $admin ) || ! is_multisite() ? $code : null, $full['integration']['head']['code'] ?? null, 'an account that may post any code reads it when it asks' );
	T::ok( isset( $full['custom_css'] ), 'with the custom CSS' );
	T::same( array(), $leaks( $full ), 'no key is in the reply' );
	$page = T::post( '[et_pb_section][/et_pb_section]' );
	update_post_meta( $page, '_et_pb_custom_css', '.a{color:red}' );
	T::same( '.a{color:red}', $get( array( 'post_id' => $page ) )['page']['custom_css'] ?? null, 'a page adds its own CSS' );

	// Changing.
	$dry = $change( array( 'heading_font' => 'lora', 'dry_run' => true ) );
	T::same( array( false, 'Lora', null, $first['version'] ), array( $dry['saved'] ?? $dry, $dry['settings']['heading_font'] ?? null, $raw( 'heading_font' ), $dry['version'] ?? null ), 'a dry run finds the font and saves nothing' );
	$fonts = $change( array( 'heading_font' => 'lora', 'body_font' => 'Open Sans' ) );
	T::same( array( 'Lora', 'Open Sans', 'Lora', $get()['version'] ), array( $raw( 'heading_font' ), $raw( 'body_font' ), $fonts['settings']['heading_font'] ?? $fonts, $fonts['version'] ?? null ), 'fonts are stored by their own name' );
	T::same( array( $secrets[3], $code ), array( $raw( 'divi_some_api_key' ), $raw( 'divi_integration_head' ) ), 'nothing else of the Theme Options changed' );
	T::refused( $change( array( 'body_font' => 'Lora Nope' ) ), 'Similar: Lora', 'an unknown font is refused with similar names' );
	T::refused( T::run( 'update-site-design', array( 'version' => $first['version'], 'back_to_top' => true ) ), 'changed since', 'a stale version is refused' );
	T::refused( $change( array() ), 'at least one', 'an empty change is refused' );
	$image = wp_insert_attachment( array( 'post_mime_type' => 'image/svg+xml', 'post_title' => 'Logo' ), '2026/12/logo.svg' );
	$file  = wp_insert_attachment( array( 'post_mime_type' => 'application/pdf', 'post_title' => 'File' ), '2026/12/file.pdf' );
	array_push( T::$posts, $image, $file );
	T::refused( $change( array( 'logo_id' => $file ) ), 'not an image', 'a logo has to be an image' );
	$many = $change( array( 'logo_id' => $image, 'fixed_nav' => false, 'back_to_top' => true, 'social' => array( 'x' => array( 'url' => 'https://example.com/a?b=1&c=2' ), 'rss' => array( 'show' => false ) ), 'color_palette' => array( '#111111', '#222222', '#333333', '#444444', '#555555', '#666666', '#777777', 'rgba(1,2,3,0.5)' ) ) );
	T::same( array( wp_get_attachment_url( $image ), 'false', 'on', 'https://example.com/a?b=1&c=2', null, 'false', '#111111|#222222|#333333|#444444|#555555|#666666|#777777|rgba(1,2,3,0.5)' ), array( $raw( 'divi_logo' ), $raw( 'divi_fixed_nav' ), $raw( 'divi_back_to_top' ), $raw( 'divi_twitter_url' ), $raw( 'divi_show_twitter_icon' ), $raw( 'divi_show_rss_icon' ), $raw( 'divi_color_palette' ) ), 'the other settings are stored as the Theme Options store them', $many );
	foreach ( array( 'javascript:alert(1)', 'example.com', 'https://a b' ) as $bad ) {
		T::refused( $change( array( 'social' => array( 'facebook' => array( 'url' => $bad ) ) ) ), 'full web address', "the address $bad is refused" );
	}
	T::refused( $change( array( 'color_palette' => array_fill( 0, 8, 'red;}' ) ) ), 'not a color', 'a palette holds colors only' );
	T::ok( is_wp_error( $change( array( 'google_api_key' => 'x' ) ) ), 'a setting outside the list is refused' );

	// Undo.
	T::same( true, $undo( $fonts )['saved'] ?? null, 'fonts can be undone after other settings changed' );
	T::same( array( null, null, 'on' ), array( $raw( 'heading_font' ), $raw( 'body_font' ), $raw( 'divi_back_to_top' ) ), 'back to not stored, and the others stay' );
	$undo( $many );
	T::same( $first['settings'], $get()['settings'], 'all is as at the start' );
	$list = T::run( 'list-site-changes', array( 'change_id' => $many['change_id'] ) );
	T::same( array( array(), array() ), array( $leaks( $list ), $leaks( get_option( Site_Changes::OPTION ) ) ), 'no key is in the list of changes or in what is stored for it' );

	// Accounts.
	wp_set_current_user( T::user( 'administrator' ) );
	T::role_off( 'administrator', 'theme_customizer' );
	T::refused( $change( array( 'body_font' => 'Lora' ) ), 'Role Editor', 'Role Editor: fonts need the Theme Customizer' );
	T::ok( ! in_array( $fonts['change_id'], array_column( T::run( 'list-site-changes', array() )['changes'], 'change_id' ), true ), 'and changes of them are not shown' );
	T::same( true, $change( array( 'back_to_top' => true ) )['saved'] ?? null, 'the rest does not' );
	T::role_off( 'administrator', 'theme_options' );
	T::refused( $change( array( 'back_to_top' => false ) ), 'Role Editor', 'Role Editor: Theme Options' );
	T::roles_back();
	wp_set_current_user( T::user( 'editor' ) );
	$seen = $get( array( 'with_code' => true ) );
	T::ok( isset( $seen['settings'] ) && ! isset( $seen['integration']['head']['code'] ) && false === strpos( (string) wp_json_encode( $seen ), 'secret-in-code' ), 'an editor reads the design but no integration code' );
	T::ok( is_wp_error( $change( array( 'back_to_top' => false ) ) ) && is_wp_error( T::run( 'clear-css-cache', array() ) ), 'and changes nothing' );
	wp_set_current_user( T::user( 'author' ) );
	T::ok( is_wp_error( $get( array( 'post_id' => $page ) ) ) && is_wp_error( T::run( 'clear-css-cache', array( 'post_id' => $page ) ) ), 'an author reaches no page of others' );
	wp_set_current_user( $admin );

	// Generated CSS.
	$folder = ET_Core_PageResource::get_cache_directory();
	$other  = T::post( '[et_pb_section][/et_pb_section]' );
	$files  = array();
	$made   = static function () use ( &$files, $folder, $page, $other ): void {
		foreach ( array( $page, $other ) as $id ) {
			wp_mkdir_p( "$folder/$id" );
			$files[ $id ] = "$folder/$id/et-core-unified-$id.min.css";
			file_put_contents( $files[ $id ], 'a{}' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- a test file.
		}
	};
	$left   = static function () use ( &$files ): array {
		clearstatcache();
		return array_keys( array_filter( $files, 'file_exists' ) );
	};
	$made();
	T::run( 'clear-css-cache', array( 'dry_run' => true ) );
	T::same( array( $page, $other ), $left(), 'a dry run clears nothing' );
	T::same( array( 'page', array( $other ) ), array( T::run( 'clear-css-cache', array( 'post_id' => $page ) )['cleared'] ?? null, $left() ), 'one page is cleared and the other keeps its CSS' );
	$made();
	T::same( array( 'site', array() ), array( T::run( 'clear-css-cache', array() )['cleared'] ?? null, $left() ), 'the whole site is cleared' );
	T::refused( T::run( 'clear-css-cache', array() ), 'Try again in', 'but not twice in a row' );
	T::same( true, T::run( 'clear-css-cache', array( 'post_id' => $page ) )['saved'] ?? null, 'one page still can be' );

	delete_transient( Divi4_MCP\Setting_Abilities::CLEARED );
	foreach ( $others as $name => $value ) {
		false === $value ? delete_option( $name ) : update_option( $name, $value );
	}
};
