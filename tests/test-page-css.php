<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	$window = static function (): int {
		return -1000;
	};
	add_filter( 'wp_check_post_lock_window', $window );

	$b    = '_builder_version="4.27.9" _module_preset="default"';
	$page = "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b][et_pb_text $b]<p>x</p>[/et_pb_text][/et_pb_column][/et_pb_row][/et_pb_section]";
	$id   = T::post( $page );
	$read = static function ( int $id ) {
		return T::run( 'get-site-design', array( 'post_id' => $id ) )['page'] ?? null;
	};
	$save = static function ( int $id, string $css, array $more = array() ) use ( $read ) {
		return T::run( 'update-page-css', $more + array( 'post_id' => $id, 'version' => $read( $id )['css_version'], 'css' => $css ) );
	};
	$css  = "#hero a > b, .et_pb_text::before {\n\tcontent: \"\\201C\";\n\twidth: calc(100% - 20px);\n}\n/* { it's fine */\n@media (min-width: 981px) { #hero { color: #123456; } }";

	$reply = $save( $id, $css, array( 'dry_run' => true ) );
	T::same( array( false, '', '' ), array( $reply['saved'] ?? $reply, $reply['previous_css'] ?? null, get_post_meta( $id, '_et_pb_custom_css', true ) ), 'dry run stores nothing' );
	$reply = $save( $id, "\n$css\r\n" );
	T::same( array( true, $css, $css ), array( $reply['saved'] ?? $reply, $reply['css'] ?? null, get_post_meta( $id, '_et_pb_custom_css', true ) ), 'the CSS is stored byte for byte, backslashes too' );
	T::same( array( $css, $reply['version'] ?? null ), array( $read( $id )['custom_css'], $read( $id )['css_version'] ), 'get-site-design reads it with the same version' );
	T::same( $page, T::content( $id ), 'the layout is the same as before' );
	T::refused( T::run( 'update-page-css', array( 'post_id' => $id, 'version' => 'old', 'css' => '' ) ), 'changed since', 'an old version' );
	$other = T::post( $page );
	T::ok( $read( $id )['css_version'] !== $read( $other )['css_version'] && '' === $read( $other )['custom_css'], 'another page keeps its own CSS' );
	$reply = $save( $id, 'a{color:red}' );
	T::same( $css, $reply['previous_css'] ?? $reply, 'the reply has the previous CSS' );
	$save( $id, $reply['previous_css'] );
	T::same( $css, get_post_meta( $id, '_et_pb_custom_css', true ), 'sending it back restores it' );
	$save( $id, '' );
	T::same( false, metadata_exists( 'post', $id, '_et_pb_custom_css' ), 'an empty text removes it' );

	foreach ( array(
		'a{} </style><script>x</script>'                     => '"<"',
		'a{background:url("data:image/svg+xml,%3Csvg%3E")}'  => 'codes such as %20',
		'a{color:red'                                        => 'braces',
		'a}b{color:red}{'                                    => 'braces',
		'a{color:red} /* open'                               => 'not closed',
		'a::before{content:"open}'                           => 'not closed',
		'@import url(https://fonts.example.com/css?x=1);'    => '@import',
		'@import "//fonts.example.com/x.css";'               => '@import',
		'@import "' . preg_replace( '/:\d+$/', '', home_url() ) . ':8443/x.css";' => '@import',
		'@\\69mport url("https://example.com/x.css");'       => '@import',
		'@im/**/port url(https://example.com/x.css);'        => '@import',
		'@IMPORT \'data:text/css,a{}\';'                     => '@import',
		"@import \"/\t/example.com/x.css\";"                => '@import',
		'@import "/a.css?/*"; @import url(https://example.com/x.css); @import "/b.css?*/";' => '@import',
		'@import url(/x/*);@import url(https://example.com/x.css);/**/' => '@import',
		'@import "/a.css" @import "//example.com/x.css";'    => '@import',
		'@import "/\\/example.com/x.css";'                   => '@import',
		'@import url(/a?/*);@import /*;*/url(//example.com/x.css);' => '@import',
		"@import \"\x01//example.com/x.css\";"                => '@import',
		'/* a comment */ @import "/own.css";'                => '@import',
		'@import "http://' . wp_parse_url( home_url(), PHP_URL_HOST ) . ':8099/x.css";' => '@import',
	) as $bad => $why ) {
		T::refused( $save( $id, $bad ), $why, "refused: $bad" );
	}
	T::ok( ! is_wp_error( $save( $id, '@import url("/wp-content/own.css"); a{color:red}', array( 'dry_run' => true ) ) ), 'an import from this site is fine' );
	T::ok( ! is_wp_error( $save( $id, '@import "' . home_url( '/own.css' ) . '" screen;', array( 'dry_run' => true ) ) ), 'also with its full address' );

	$change = static function ( $check, int $post, string $key, $value ) use ( &$change ) {
		if ( '_et_pb_custom_css' !== $key ) {
			return $check;
		}
		remove_filter( 'update_post_metadata', $change, 10 );
		update_post_meta( $post, $key, wp_slash( $value . '/* other */' ) );
		add_filter( 'update_post_metadata', $change, 10, 4 );
		return true;
	};
	$save( $id, 'a{color:red}' );
	add_filter( 'update_post_metadata', $change, 10, 4 );
	$reply = $save( $id, 'a{color:green}' );
	remove_filter( 'update_post_metadata', $change, 10 );
	T::same( array( 'a{color:green}/* other */', 'a{color:red}', 1 ), array( $reply['css'] ?? $reply, $reply['previous_css'] ?? null, count( $reply['warnings'] ?? array() ) ), 'when a plugin changes the CSS, the reply says so and has both texts' );

	$plain = T::post( '<p>No builder</p>' );
	delete_post_meta( $plain, '_et_pb_use_builder' );
	T::refused( T::run( 'update-page-css', array( 'post_id' => $plain, 'version' => 'x', 'css' => 'a{}' ) ), 'does not use the Divi Builder', 'a page without the builder' );

	update_post_meta( $id, '_edit_lock', ( time() + 5000 ) . ':' . $admin );
	remove_filter( 'wp_check_post_lock_window', $window );
	wp_set_current_user( T::user( 'administrator' ) );
	T::refused( $save( $id, 'a{}' ), 'open in the editor', 'somebody has the page open' );
	delete_post_meta( $id, '_edit_lock' );
	add_filter( 'wp_check_post_lock_window', $window );

	$editor = T::user( 'editor' );
	wp_set_current_user( $editor );
	T::role_off( 'editor', 'page_options' );
	T::refused( $save( $id, 'a{}' ), 'Page Options', 'Role Editor: page options' );
	T::roles_back();
	T::ok( ! is_wp_error( $save( $id, 'a{color:blue}' ) ), 'an Editor with page options may' );
	wp_set_current_user( T::user( 'contributor' ) );
	T::ok( is_wp_error( T::run( 'update-page-css', array( 'post_id' => $id, 'version' => 'x', 'css' => 'a{}' ) ) ), 'a Contributor may not change the page of somebody else' );
	wp_set_current_user( $admin );
	remove_filter( 'wp_check_post_lock_window', $window );
};
