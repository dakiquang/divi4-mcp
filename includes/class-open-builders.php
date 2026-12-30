<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Marks a post as being edited while Divi's Visual Builder or Theme Builder has it open.
 *
 * WordPress does this for its own editor, but Divi 4 does not, so nothing could tell that a builder
 * is open and about to save its own copy over a change made here.
 */
final class Open_Builders {

	const THEME_BUILDER_TYPE = 'et_theme_builder';

	public static function watch(): void {
		add_action( 'wp', array( self::class, 'visual_builder_opened' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'theme_builder_opened' ) );
		add_filter( 'heartbeat_received', array( self::class, 'heartbeat' ), 10, 3 );
	}

	public static function visual_builder_opened(): void {
		if ( function_exists( 'et_core_is_fb_enabled' ) && is_singular() && et_core_is_fb_enabled() ) {
			self::mark( (int) get_queried_object_id() );
		}
	}

	public static function theme_builder_opened(): void {
		if ( function_exists( 'et_builder_is_tb_admin_screen' ) && et_builder_is_tb_admin_screen() ) {
			self::mark( self::theme_builder_id() );
			// WordPress stops the heartbeat after 10 idle minutes. Divi turns that off for its Visual Builder only.
			wp_add_inline_script( 'heartbeat', 'wp.heartbeat.disableSuspend();' );
		}
	}

	/** Both builders send a heartbeat about once a minute while they are open. */
	public static function heartbeat( $response, $data, $screen_id = '' ) {
		if ( ! empty( $data['et']['post_id'] ) ) {
			self::mark( (int) $data['et']['post_id'] );
		} elseif ( preg_match( '/_page_et_theme_builder$/', (string) $screen_id ) ) {
			self::mark( self::theme_builder_id() );
		}
		return $response;
	}

	/** The Theme Builder of the site as it runs now, or 0. */
	public static function theme_builder_id(): int {
		return function_exists( 'et_theme_builder_get_theme_builder_post_id' ) ? (int) et_theme_builder_get_theme_builder_post_id( true, false ) : 0;
	}

	private static function mark( int $post_id ): void {
		if ( $post_id < 1 || ! current_user_can( self::THEME_BUILDER_TYPE === get_post_type( $post_id ) ? 'edit_others_posts' : 'edit_post', $post_id ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/post.php';
		if ( ! wp_check_post_lock( $post_id ) ) {
			wp_set_post_lock( $post_id );
		}
	}

	/** Divi posts someone has open now, as text for messages. */
	public static function all(): array {
		global $wpdb;
		$since = time() - (int) apply_filters( 'wp_check_post_lock_window', 150 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- locks are only useful as stored now.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_edit_lock' AND meta_value > %s ORDER BY meta_value DESC LIMIT 200", (string) $since ) );
		$open = array();
		foreach ( $rows as $row ) {
			$post = get_post( (int) $row->post_id );
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$theme_builder = self::THEME_BUILDER_TYPE === $post->post_type;
			if ( ! $theme_builder && ! Bridge::is_divi_type( $post->post_type ) && 'on' !== get_post_meta( $post->ID, '_et_pb_use_builder', true ) ) {
				continue;
			}
			$user  = get_userdata( (int) ( explode( ':', $row->meta_value )[1] ?? 0 ) );
			$title = current_user_can( 'edit_post', $post->ID ) ? sprintf( '"%1$s" (%2$d)', $post->post_title, $post->ID ) : 'a page this account cannot edit';
			$open[] = ( $theme_builder ? 'the Theme Builder' : $title ) . ( $user ? ' by ' . $user->display_name : '' );
		}
		return $open;
	}
}
