<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	T::keep_options();
	$kept  = get_option( 'et_uploaded_fonts', null );
	$files = array();
	$name  = 'Test Font ' . wp_rand();
	$font  = (string) file_get_contents( get_template_directory() . '/core/admin/fonts/fontawesome/fa-regular-400.ttf' );
	$add   = static function ( array $input ) use ( &$files ) {
		$reply = T::run( 'add-font', $input );
		$files = array_merge( $files, array_merge( ...array_map( static function ( array $font ): array {
			return array_values( (array) $font['font_file'] );
		}, array_values( (array) get_option( 'et_uploaded_fonts', array() ) ) ) ?: array( array() ) ) );
		return $reply;
	};
	$input = array( 'name' => $name, 'content' => base64_encode( $font ), 'weights' => array( '700', '400' ) );

	$reply = $add( $input + array( 'dry_run' => true ) );
	T::same( array( false, 'ttf', strlen( $font ), $kept ), array( $reply['saved'] ?? $reply, $reply['format'] ?? null, $reply['bytes'] ?? null, get_option( 'et_uploaded_fonts', null ) ), 'dry run stores nothing' );
	$reply  = $add( $input );
	$stored = get_option( 'et_uploaded_fonts', array() )[ $name ] ?? null;
	T::ok( ! is_wp_error( $reply ) && $reply['saved'], 'a TTF font is added', $reply );
	T::same( array( 'font_file', 'font_url', 'styles', 'type' ), array_keys( (array) $stored ), 'the record has the parts Divi writes' );
	T::same( array( '400,700', 'sans-serif' ), array( $stored['styles'] ?? null, $stored['type'] ?? null ), 'weights in order, and the type' );
	$path = $stored['font_file']['ttf'] ?? '';
	T::same( array( true, true, $font ), array( false !== strpos( $path, '/et-fonts/' ), '.ttf' === substr( $path, -4 ), (string) @file_get_contents( $path ) ), 'the file is in the font folder of Divi, unchanged' );
	T::ok( false === strpos( (string) wp_upload_dir()['path'], 'et-fonts' ), 'other uploads go where they went before' );
	T::ok( false !== strpos( et_builder_enqueue_user_fonts( et_builder_get_custom_fonts() ), sprintf( 'font-family: "%s"', $name ) ), 'Divi prints it for the page' );
	T::refused( $add( $input ), 'already', 'the same name again' );
	T::refused( $add( array( 'name' => 'open sans' ) + $input ), 'already', 'the name of a Google font' );

	$design = T::run( 'get-site-design', array() );
	$reply  = T::run( 'update-site-design', array( 'version' => $design['version'], 'heading_font' => $name ) );
	T::same( $name, $reply['settings']['heading_font'] ?? $reply, 'update-site-design takes it' );

	// From an address.
	$asked = array();
	$serve = static function ( $body, int $status = 200 ) use ( &$asked ): callable {
		return static function ( $reply, array $args, string $url ) use ( $body, $status, &$asked ) {
			$asked[] = array( $url, $args['reject_unsafe_urls'] ?? null, $args['limit_response_size'] ?? null );
			return array( 'headers' => array(), 'body' => $body, 'response' => array( 'code' => $status, 'message' => '' ), 'cookies' => array(), 'filename' => null );
		};
	};
	$url  = str_replace( 'http://', 'https://', preg_replace( '/:\d+/', '', get_home_url( null, '/font.ttf', 'http' ) ) );
	$from = static function ( callable $server, array $input ) use ( $add ) {
		add_filter( 'pre_http_request', $server, 10, 3 );
		$reply = $add( $input );
		remove_filter( 'pre_http_request', $server, 10 );
		return $reply;
	};
	$reply = $from( $serve( $font ), array( 'name' => $name . ' url', 'url' => $url ) );
	T::ok( ! is_wp_error( $reply ), 'a font from an address', $reply );
	T::same( array( $url, true, 3145729 ), $asked[0] ?? null, 'internal addresses are refused and the size is limited' );
	T::refused( $from( $serve( 'no', 404 ), array( 'name' => 'Lost font', 'url' => $url ) ), '404', 'an address without a file' );
	T::refused( $from( $serve( '<html>' ), array( 'name' => 'Lost font', 'url' => $url ) ), 'not a complete', 'a web page instead of a font' );
	T::refused( $add( array( 'name' => 'Lost font', 'url' => 'http://example.com/x.ttf' ) ), 'https', 'an address without https' );
	foreach ( array( '127.0.0.1', '10.1.2.3', '169.254.169.254', '[::1]', '100.100.100.200', '198.18.0.1', '224.0.0.1' ) as $inside ) {
		T::refused( $add( array( 'name' => 'Lost font', 'url' => "https://$inside/x.ttf" ) ), 'public https', "an address inside the network: $inside" );
	}
	$public = array( 'https://1.1.1.1/x.ttf' => true, 'https://ü.example.com/x.ttf' => false, 'https://1.1.1.1./x.ttf' => false );
	foreach ( $public as $address => $taken ) {
		$reply = $from( $serve( 'no', 404 ), array( 'name' => 'Lost font', 'url' => $address ) );
		T::refused( $reply, $taken ? '404' : 'public https', "whether the server is asked: $address" );
	}
	$moved = static function ( string $to ) use ( $serve, $font, &$asked ): callable {
		return static function ( $reply, array $args, string $url ) use ( $to, $serve, $font ) {
			$found = $serve( $font )( $reply, $args, $url );
			return $to === $url ? $found : array( 'headers' => array( 'location' => $to ), 'body' => '', 'response' => array( 'code' => 302, 'message' => '' ) ) + $found;
		};
	};
	$asked = array();
	T::refused( $from( $moved( 'https://127.0.0.1/x.ttf' ), array( 'name' => 'Lost font', 'url' => $url ) ), 'public https', 'an address that leads inside the network' );
	T::same( 1, count( $asked ), 'which is not asked' );
	T::refused( $from( $moved( str_replace( 'https:', 'http:', $url ) ), array( 'name' => 'Lost font', 'url' => $url ) ), 'public https', 'an address that leads away from https' );
	$reply = $from( $moved( $url . '?v=2' ), array( 'name' => $name . ' moved', 'url' => $url ) );
	T::ok( ! is_wp_error( $reply ), 'a font that has moved', $reply );
	$public = new ReflectionMethod( Divi4_MCP\Fonts::class, 'is_public' );
	$public->setAccessible( true );
	$asked = array_map( static function ( string $ip ) use ( $public ): bool {
		return $public->invoke( null, $ip );
	}, array( '1.1.1.1', '100.63.0.1', '100.128.0.1', '198.20.0.1', '100.64.0.1', '100.127.255.255', '192.0.0.8', '198.19.0.1', '239.1.1.1' ) );
	T::same( array( true, true, true, true, false, false, false, false, false ), $asked, 'which addresses are public, whatever WordPress refuses' );
	$pinned = new ReflectionMethod( Divi4_MCP\Fonts::class, 'pinned' );
	$pinned->setAccessible( true );
	$pin  = ( new ReflectionFunction( $pinned->invoke( null, $url ) ) )->getStaticVariables();
	$host = wp_parse_url( $url, PHP_URL_HOST );
	T::same( array( $host, 443, gethostbyname( $host ) ), array( $pin['host'], $pin['port'], $pin['ip'] ), 'the connection uses the server that was checked' );

	// Files that are no fonts.
	foreach ( array(
		'only the first bytes'  => "\x00\x01\x00\x00" . str_repeat( 'x', 500 ),
		'PHP behind the start'  => "\x00\x01\x00\x00\x00\x01<?php echo 1; ?>" . str_repeat( ' ', 100 ),
		'the half of a font'    => substr( $font, 0, (int) ( strlen( $font ) / 2 ) ),
		'text'                  => 'hello',
		'a list of empty tables' => "\x00\x01\x00\x00\x00\x06" . str_repeat( "\0", 6 ) . implode( '', array_map( static function ( string $tag ): string {
			return $tag . str_repeat( "\0", 12 );
		}, array( 'cmap', 'head', 'hhea', 'hmtx', 'maxp', 'name' ) ) ) . str_repeat( 'x', 100 ),
	) as $what => $bad ) {
		T::refused( $add( array( 'name' => 'Bad font', 'content' => base64_encode( $bad ) ) ), 'not a complete', $what );
	}
	T::refused( $add( array( 'name' => 'Bad font', 'content' => base64_encode( 'wOF2' . $font ) ) ), 'WOFF2', 'another format of fonts' );
	T::refused( $add( array( 'name' => 'Bad font', 'content' => '***' ) ), 'not Base64', 'something else than Base64' );
	T::refused( $add( array( 'name' => 'Bad font', 'content' => base64_encode( str_repeat( 'x', 3145729 ) ) ) ), 'at most', 'a file that is too large' );
	T::refused( $from( $serve( str_repeat( 'x', 3145729 ) ), array( 'name' => 'Bad font', 'url' => $url ) ), 'larger', 'also from an address' );
	T::refused( $add( array( 'name' => 'Bad font' ) ), 'either url or content', 'no file' );
	T::ok( is_wp_error( $add( array( 'name' => '../x', 'content' => base64_encode( $font ) ) ) ), 'a name that is a path' );
	T::ok( ! isset( get_option( 'et_uploaded_fonts', array() )['Bad font'] ), 'none of them is in the list' );

	T::role_off( 'administrator', 'custom_fonts_management' );
	T::refused( $add( array( 'name' => 'Other font', 'content' => base64_encode( $font ) ) ), 'Upload/Remove Fonts', 'Role Editor: fonts' );
	T::roles_back();
	wp_set_current_user( T::user( 'contributor' ) );
	T::ok( is_wp_error( $add( array( 'name' => 'Other font', 'content' => base64_encode( $font ) ) ) ), 'an account without uploads' );
	wp_set_current_user( $admin );

	foreach ( array_unique( $files ) as $file ) {
		if ( false !== strpos( $file, '/et-fonts/test-font-' ) ) {
			wp_delete_file( $file );
		}
	}
	null === $kept ? delete_option( 'et_uploaded_fonts' ) : update_option( 'et_uploaded_fonts', $kept );
};
