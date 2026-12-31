<?php
/**
 * Runs every test file on a disposable WordPress site with Divi 4 and Easy MCP AI active:
 *
 *     wp eval-file wp-content/plugins/divi4-mcp/tests/run.php --url=<site> [test-name ...]
 *
 * Posts created here are deleted at the end. Never run it on a live site.
 */

defined( 'ABSPATH' ) || exit;

if ( 'production' === wp_get_environment_type() ) {
	WP_CLI::error( 'Refusing to run: WP_ENVIRONMENT_TYPE is "production". Set it to "local" on a disposable site.' );
}

final class Divi4_MCP_Tests {

	public static $failed = 0;
	public static $passed = 0;
	public static $posts  = array();
	public static $users  = array();
	public static $terms  = array();
	private static $kept  = null;

	public static function ok( bool $condition, string $what, $got = null ): void {
		if ( $condition ) {
			++self::$passed;
			return;
		}
		++self::$failed;
		WP_CLI::log( 'FAIL  ' . $what . ( null === $got ? '' : "\n      got: " . substr( is_string( $got ) ? $got : wp_json_encode( $got ), 0, 600 ) ) );
	}

	public static function same( $expected, $got, string $what ): void {
		self::ok( $expected === $got, $what, $got );
	}

	/** Runs an ability the way an AI client reaches it: schema, permission, callback. */
	public static function run( string $ability, array $input ) {
		$reply = wp_get_ability( 'divi4-mcp/' . $ability )->execute( $input );
		if ( is_array( $reply ) && ! empty( $reply['post_id'] ) ) {
			self::$posts[] = (int) $reply['post_id'];
		}
		return $reply;
	}

	public static function refused( $reply, string $contains, string $what ): void {
		self::ok( is_wp_error( $reply ) && false !== stripos( $reply->get_error_message(), $contains ), $what, is_wp_error( $reply ) ? $reply->get_error_message() : $reply );
	}

	public static function post( string $content, array $args = array() ): int {
		$id = wp_insert_post(
			wp_slash(
				$args + array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => 'divi4-mcp test',
					'post_content' => $content,
				)
			)
		);
		if ( '' !== $content ) {
			update_post_meta( $id, '_et_pb_use_builder', 'on' );
		}
		self::$posts[] = $id;
		return $id;
	}

	public static function content( int $post_id ): string {
		wp_cache_delete( $post_id, 'posts' );
		return (string) get_post( $post_id )->post_content;
	}

	public static function version( int $post_id ): string {
		wp_cache_delete( $post_id, 'posts' );
		return Divi4_MCP\Bridge::version( get_post( $post_id ) );
	}

	public static function user( string $role ): int {
		$id            = wp_insert_user(
			array(
				'user_login' => 'divi4mcp_' . $role . '_' . wp_rand(),
				'user_pass'  => wp_generate_password( 24 ),
				'role'       => $role,
			)
		);
		self::$users[] = $id;
		return $id;
	}

	/** Divi keeps role settings in a global for the whole request, so tests set that and never the database. */
	public static function role_off( string $role, string $permission ): void {
		$GLOBALS['et_pb_role_settings'] = array( $role => array( $permission => 'off' ) );
	}

	public static function roles_back(): void {
		unset( $GLOBALS['et_pb_role_settings'] );
	}

	/** Remembers Divi's options, so a test may change site-wide styles. */
	public static function keep_options(): void {
		self::$kept = self::$kept ?? self::divi_options();
	}

	private static function divi_options(): array {
		global $wpdb;
		return array_column( $wpdb->get_results( "SELECT option_name, option_value, autoload FROM {$wpdb->options} WHERE option_name LIKE 'et\\_divi%'", ARRAY_A ), null, 'option_name' );
	}

	private static function restore_options(): void {
		global $wpdb;
		foreach ( array_keys( self::divi_options() ) as $name ) {
			$wpdb->delete( $wpdb->options, array( 'option_name' => $name ) );
		}
		foreach ( self::$kept as $row ) {
			$wpdb->insert( $wpdb->options, $row );
		}
		wp_cache_flush();
	}

	public static function clean_up(): void {
		foreach ( array_unique( self::$posts ) as $id ) {
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		if ( is_multisite() ) {
			require_once ABSPATH . 'wp-admin/includes/ms.php';
		}
		foreach ( self::$terms as $taxonomy => $name ) {
			$term = get_term_by( 'name', $name, $taxonomy );
			if ( $term ) {
				wp_delete_term( $term->term_id, $taxonomy );
			}
		}
		foreach ( self::$users as $id ) {
			is_multisite() ? wpmu_delete_user( $id ) : wp_delete_user( $id );
		}
		// Last, and without what this request loaded: Divi writes its options back from a global.
		if ( null !== self::$kept ) {
			unset( $GLOBALS['et_theme_options'] );
			self::restore_options();
		}
	}
}

$divi4_mcp_admin = get_users(
	array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	)
);
$divi4_mcp_admin = is_multisite() ? (int) get_user_by( 'login', get_super_admins()[0] )->ID : (int) $divi4_mcp_admin[0];
$divi4_mcp_only  = $args ?? array();
$divi4_mcp_kept  = get_option( Divi4_MCP\Site_Changes::OPTION );
// Divi marks templates it does not find in the newest Theme Builder, and tests make newer ones.
$divi4_mcp_marked = static function (): array {
	global $wpdb;
	return $wpdb->get_col( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_et_theme_builder_marked_as_unused'" );
};
$divi4_mcp_marks  = $divi4_mcp_marked();

try {
	foreach ( glob( __DIR__ . '/test-*.php' ) as $divi4_mcp_file ) {
		$divi4_mcp_name = substr( basename( $divi4_mcp_file, '.php' ), 5 );
		if ( $divi4_mcp_only && ! in_array( $divi4_mcp_name, $divi4_mcp_only, true ) ) {
			continue;
		}
		wp_set_current_user( $divi4_mcp_admin );
		$divi4_mcp_before = Divi4_MCP_Tests::$passed;
		try {
			( require $divi4_mcp_file )( $divi4_mcp_admin );
		} catch ( Throwable $divi4_mcp_error ) {
			Divi4_MCP_Tests::ok( false, sprintf( '%s stopped at line %d: %s', $divi4_mcp_name, $divi4_mcp_error->getLine(), $divi4_mcp_error->getMessage() ) );
		}
		WP_CLI::log( sprintf( '%-14s %d passed', $divi4_mcp_name, Divi4_MCP_Tests::$passed - $divi4_mcp_before ) );
	}
} finally {
	wp_set_current_user( $divi4_mcp_admin );
	Divi4_MCP_Tests::clean_up();
	foreach ( array_diff( $divi4_mcp_marked(), $divi4_mcp_marks ) as $divi4_mcp_id ) {
		delete_post_meta( (int) $divi4_mcp_id, '_et_theme_builder_marked_as_unused' );
	}
	false === $divi4_mcp_kept ? delete_option( Divi4_MCP\Site_Changes::OPTION ) : update_option( Divi4_MCP\Site_Changes::OPTION, $divi4_mcp_kept, false );
}

WP_CLI::log( sprintf( '%d passed, %d failed', Divi4_MCP_Tests::$passed, Divi4_MCP_Tests::$failed ) );
if ( Divi4_MCP_Tests::$failed ) {
	WP_CLI::halt( 1 );
}
