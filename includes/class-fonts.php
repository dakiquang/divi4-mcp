<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Adds a font to the ones Divi offers, the way its own upload does. */
final class Fonts {

	const OPTION = 'et_uploaded_fonts';

	const BYTES = 3145728;

	const WEIGHTS = array( '100', '200', '300', '400', '500', '600', '700', '800', '900' );

	/** First bytes of a file of each format. */
	const SIGNATURES = array(
		'ttf' => array( "\x00\x01\x00\x00", 'true' ),
		'otf' => array( 'OTTO' ),
	);

	public static function register(): void {
		Ability::register(
			'add-font',
			array(
				'label'       => 'Add a font to Divi',
				'description' => 'Adds a TTF or OTF font that Divi does not have, so it can be used in update-site-design, in presets and in the Divi Builder. Check the name with get-site-design or update-site-design first: Divi has the Google fonts already. The site needs a license to use the font on the web; ask the person. Divi serves the file publicly. A font is removed in the font list of the Divi Builder.',
				'destructive' => true,
				'properties'  => array(
					'name'    => array(
						'type'        => 'string',
						'pattern'     => '^[A-Za-z0-9][A-Za-z0-9 _-]{0,59}$',
						'description' => 'Name for the font in Divi: letters without accents, digits, spaces, _ and -.',
					),
					'url'     => array(
						'type'        => 'string',
						'description' => 'https address of the font file. WordPress downloads it once.',
					),
					'content' => array(
						'type'        => 'string',
						'maxLength'   => 4 * (int) ceil( self::BYTES / 3 ),
						'description' => 'The font file in Base64, instead of url.',
					),
					'weights' => array(
						'type'        => 'array',
						'minItems'    => 1,
						'uniqueItems' => true,
						'items'       => array(
							'type' => 'string',
							'enum' => self::WEIGHTS,
						),
						'description' => 'Weights in the file, such as 400. All nine for a variable font. Without it 400.',
					),
					'type'    => array(
						'type'        => 'string',
						'enum'        => array( 'serif', 'sans-serif', 'cursive' ),
						'default'     => 'sans-serif',
						'description' => 'What browsers show until the font is loaded.',
					),
					'dry_run' => Ability::dry_run_property(),
				),
				'required'    => array( 'name' ),
				'can'         => static function (): bool {
					return current_user_can( 'upload_files' );
				},
				'run'         => array( self::class, 'add' ),
				'output'      => array(
					'saved'  => array( 'type' => 'boolean' ),
					'name'   => array( 'type' => 'string' ),
					'format' => array( 'type' => 'string' ),
					'bytes'  => array( 'type' => 'integer' ),
				),
			)
		);
	}

	public static function add( array $input ): array {
		Bridge::require_tested_divi();
		if ( ! et_pb_is_allowed( 'custom_fonts_management' ) ) {
			throw new Refusal( 'Divi\'s Role Editor does not give this account "Upload/Remove Fonts" (Divi › Role Editor).' );
		}
		$name = trim( (string) $input['name'] );
		self::require_new( $name );
		if ( isset( $input['url'] ) === isset( $input['content'] ) ) {
			throw new Refusal( 'Send either url or content.' );
		}
		if ( function_exists( 'is_upload_space_available' ) && is_multisite() && ! is_upload_space_available() ) {
			throw new Refusal( 'This site has no space left for uploads.' );
		}
		$file    = isset( $input['url'] ) ? self::downloaded( trim( (string) $input['url'] ) ) : self::decoded( (string) $input['content'] );
		$format  = self::format( $file );
		$weights = $input['weights'] ?? array( '400' );
		$dry_run = ! empty( $input['dry_run'] );
		sort( $weights );
		if ( ! $dry_run ) {
			self::store( $name, $format, $file, implode( ',', $weights ), (string) ( $input['type'] ?? 'sans-serif' ) );
		}
		return array(
			'dry_run' => $dry_run,
			'saved'   => ! $dry_run,
			'name'    => $name,
			'format'  => $format,
			'bytes'   => strlen( $file ),
			'next'    => 'Use it as heading_font or body_font in update-site-design, or in a preset, such as header_font "' . $name . '|' . $weights[0] . '|||||||".',
		);
	}

	private static function require_new( string $name ): void {
		foreach ( Site_Settings::fonts() as $font ) {
			if ( 0 === strcasecmp( $font, $name ) ) {
				throw new Refusal( sprintf( 'Divi has a font "%s" on this site already. Use that one, or another name.', $font ) );
			}
		}
	}

	private static function decoded( string $content ): string {
		$file = base64_decode( (string) preg_replace( '/\s+/', '', $content ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions -- the content of a file.
		if ( false === $file || '' === $file ) {
			throw new Refusal( 'content is not Base64.' );
		}
		return self::limited( $file );
	}

	private static function downloaded( string $url ): string {
		// Every step is checked here, so WordPress follows no redirect by itself.
		for ( $steps = 0; $steps < 4; $steps++ ) {
			$pin = self::pinned( $url );
			add_action( 'http_api_curl', $pin );
			try {
				$reply = wp_safe_remote_get(
					$url,
					array(
						'timeout'             => 20,
						'redirection'         => 0,
						'limit_response_size' => self::BYTES + 1,
					)
				);
			} finally {
				remove_action( 'http_api_curl', $pin );
			}
			$next = is_wp_error( $reply ) ? '' : wp_remote_retrieve_header( $reply, 'location' );
			if ( ! is_string( $next ) || '' === $next || 3 !== intdiv( (int) wp_remote_retrieve_response_code( $reply ), 100 ) ) {
				break;
			}
			$url = \WP_Http::make_absolute_url( $next, $url );
		}
		if ( is_wp_error( $reply ) || 200 !== (int) wp_remote_retrieve_response_code( $reply ) ) {
			throw new Refusal( sprintf( 'The font could not be downloaded: %s', is_wp_error( $reply ) ? $reply->get_error_message() : 'HTTP status ' . (int) wp_remote_retrieve_response_code( $reply ) . '.' ) );
		}
		return self::limited( (string) wp_remote_retrieve_body( $reply ) );
	}

	/** Whether an IPv4 address belongs to the internet. The filter of PHP leaves out shared, test and group addresses. */
	private static function is_public( string $ip ): bool {
		return filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE )
			&& ! preg_match( '/^(?:100\.(?:6[4-9]|[7-9]\d|1[01]\d|12[0-7])|192\.0\.[02]|192\.88\.99|198\.1[89]|198\.51\.100|203\.0\.113|2(?:2[4-9]|3\d))\./', $ip );
	}

	/**
	 * Refuses an address that is not public. Returns what makes the connection use the server that was checked:
	 * WordPress looks at the IPv4 address only, and the name is resolved once more for the connection.
	 */
	private static function pinned( string $url ): callable {
		$host   = (string) wp_parse_url( $url, PHP_URL_HOST );
		$own    = 0 === strcasecmp( $host, (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$ip     = gethostbyname( $host );
		$public = $own || ( preg_match( '/^[a-z0-9.-]*[a-z0-9]$/i', $host ) && wp_http_validate_url( 'https://' . $ip . '/' ) && self::is_public( $ip ) );
		if ( 'https' !== strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) || ! wp_http_validate_url( $url ) || ! $public ) {
			throw new Refusal( 'url has to be a public https address of a font file.' );
		}
		$proxy = new \WP_HTTP_Proxy();
		if ( ! $own && ( ! \WpOrg\Requests\Transport\Curl::test( array( 'ssl' => true ) ) || ( $proxy->is_enabled() && $proxy->send_through_proxy( $url ) ) ) ) {
			throw new Refusal( 'This server downloads through a proxy or without cURL, so the address cannot be checked safely. Send the font as content.' );
		}
		$port = (int) ( wp_parse_url( $url, PHP_URL_PORT ) ?? 443 );
		return static function ( $handle ) use ( $host, $port, $ip, $own ): void {
			if ( ! $own ) {
				// Not through a proxy that the server sets for every program either, as that one looks up the name again.
				curl_setopt( $handle, CURLOPT_PROXY, '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- the request is made by WordPress.
			}
			if ( $ip !== $host ) {
				curl_setopt( $handle, CURLOPT_RESOLVE, array( "$host:$port:$ip" ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- the request is made by WordPress.
			}
		};
	}

	private static function limited( string $file ): string {
		$most = min( self::BYTES, (int) wp_max_upload_size() );
		if ( strlen( $file ) > $most ) {
			throw new Refusal( sprintf( 'The file is larger than %d KB.', $most / 1024 ) );
		}
		return $file;
	}

	/** The format, read from the file itself: its first bytes and its list of tables. */
	private static function format( string $file ): string {
		$start = substr( $file, 0, 4 );
		foreach ( self::SIGNATURES as $format => $signatures ) {
			if ( in_array( $start, $signatures, true ) && self::has_tables( $file ) ) {
				return $format;
			}
		}
		$known = array(
			'wOFF' => 'WOFF',
			'wOF2' => 'WOFF2',
			'ttcf' => 'a collection of fonts (TTC)',
		);
		throw new Refusal( isset( $known[ $start ] ) ? sprintf( 'This file is %s. Divi takes TTF and OTF.', $known[ $start ] ) : 'This is not a complete TTF or OTF file.' );
	}

	private static function has_tables( string $file ): bool {
		$size  = strlen( $file );
		$count = $size > 12 ? unpack( 'n', $file, 4 )[1] : 0;
		if ( $count < 1 || $size < 12 + 16 * $count ) {
			return false;
		}
		$found = array();
		for ( $index = 0; $index < $count; $index++ ) {
			$table = unpack( 'a4tag/Nsum/Noffset/Nlength', $file, 12 + 16 * $index );
			if ( $table['offset'] + $table['length'] > $size || ( 'head' === $table['tag'] && "\x5F\x0F\x3C\xF5" !== substr( $file, $table['offset'] + 12, 4 ) ) ) {
				return false;
			}
			if ( 0 === $table['length'] ) {
				continue;
			}
			$found[] = $table['tag'];
		}
		return array() === array_diff( array( 'cmap', 'head', 'hhea', 'hmtx', 'maxp', 'name' ), $found );
	}

	private static function store( string $name, string $format, string $file, string $weights, string $type ): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$lock = Bridge::lock( 0 );
		if ( '' === $lock ) {
			throw new Refusal( 'Another change of the site is being saved. Try again in a moment.' );
		}
		add_filter( 'upload_dir', 'et_pb_set_fonts_upload_dir' );
		try {
			wp_cache_delete( self::OPTION, 'options' );
			self::require_new( $name );
			$temporary = wp_tempnam( $name );
			if ( ! $temporary || strlen( $file ) !== file_put_contents( $temporary, $file ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- a file of WordPress's own temporary folder.
				throw new Refusal( 'WordPress cannot write a temporary file on this server.' );
			}
			$upload = array(
				'name'     => sanitize_file_name( strtolower( str_replace( ' ', '-', $name ) ) . '.' . $format ),
				'tmp_name' => $temporary,
				'size'     => strlen( $file ),
				'error'    => 0,
			);
			// The content was checked above. Servers name the type of a font in different ways, so WordPress would refuse good ones.
			$stored = wp_handle_sideload(
				$upload,
				array(
					'test_form' => false,
					'test_type' => false,
				)
			);
			if ( file_exists( $temporary ) ) {
				wp_delete_file( $temporary );
			}
			if ( ! empty( $stored['error'] ) || empty( $stored['file'] ) ) {
				throw new Refusal( sprintf( 'WordPress did not store the font: %s', $stored['error'] ?? 'no file.' ) );
			}
			$fonts = get_option( self::OPTION, array() );
			$fonts = is_array( $fonts ) ? $fonts : array();

			$fonts[ $name ] = array(
				'font_file' => array( $format => esc_url( $stored['file'] ) ),
				'font_url'  => array( $format => esc_url( $stored['url'] ) ),
				'styles'    => $weights,
				'type'      => $type,
			);
			update_option( self::OPTION, $fonts );
			wp_cache_delete( self::OPTION, 'options' );
			if ( ! isset( get_option( self::OPTION, array() )[ $name ] ) ) {
				wp_delete_file( $stored['file'] );
				throw new Refusal( 'WordPress did not store the list of fonts, so the font was not added.' );
			}
			et_fb_delete_builder_assets();
		} finally {
			remove_filter( 'upload_dir', 'et_pb_set_fonts_upload_dir' );
			Bridge::unlock( 0, $lock );
		}
	}
}
