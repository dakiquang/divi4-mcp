<?php

use Divi4_MCP_Tests as T;

/** The skills name modules and show requests. Both must be right for the Divi version that is installed. */
return static function (): void {
	$window = static function (): int {
		return -1000;
	};
	add_filter( 'wp_check_post_lock_window', $window );
	$modules = Divi4_MCP\Bridge::modules();
	$presets = 0;
	$ids     = 0;
	foreach ( glob( dirname( __DIR__ ) . '/skills/*/SKILL.md' ) as $file ) {
		$skill = basename( dirname( $file ) );
		$text  = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
		T::ok( 1 === preg_match( '/\A---\nname: ' . preg_quote( $skill, '/' ) . '\ndescription: .{40,1000}\n---\n/', $text ), "$skill has the name of its folder and a description" );
		preg_match_all( '/\bet_pb_[a-z_]+\b/', $text, $named );
		foreach ( array_unique( $named[0] ) as $module ) {
			T::ok( isset( $modules[ $module ] ) || 'et_pb_section_fullwidth' === $module, "$skill: $module exists" );
		}
		// The table of parts: a part "body" means that the module has "body_font", "body_font_size" and so on.
		preg_match_all( '/^\| (`et_pb_[^|]+) \| (`[^|]+) \|$/m', (string) strstr( (string) strstr( $text, '| Module | Parts |' ), "\n\n", true ), $rows, PREG_SET_ORDER );
		foreach ( $rows as $row ) {
			preg_match_all( '/`([a-z0-9_]+)`/', $row[2], $parts );
			foreach ( explode( ', ', str_replace( '`', '', $row[1] ) ) as $module ) {
				foreach ( $parts[1] as $part ) {
					$names = array( $part . '_font', $part . '_font_size', $part . '_text_color', $part . '_line_height', $part . '_letter_spacing' );
					T::same( array(), array_diff( $names, array_keys( Divi4_MCP\Site_Styles::fields( $module ) ) ), "$skill: $module has the settings of $part" );
				}
			}
		}
		preg_match_all( '/```json\n(.*?)```/s', $text, $blocks );
		foreach ( $blocks[1] as $block ) {
			$request = json_decode( $block, true );
			T::ok( is_array( $request ), "$skill: an example is valid JSON", $block );
			if ( isset( $request['changes'] ) ) {
				$request['version'] = T::run( 'list-presets', array() )['version'];
				$reply              = T::run( 'update-presets', $request + array( 'dry_run' => true ) );
				T::same( count( $request['changes'] ), is_array( $reply ) ? count( $reply['changes'] ) : null, "$skill: the presets are accepted", $reply );
				++$presets;
			} elseif ( isset( $request['elements'] ) ) {
				$post               = T::post( str_repeat( '[et_pb_section fb_built="1" _builder_version="4.27.9"][/et_pb_section]', 5 ) );
				$request['post_id'] = $post;
				$request['version'] = T::version( $post );
				T::same( true, T::run( 'style-elements', $request )['saved'] ?? null, "$skill: the elements are changed" );
				++$ids;
			}
		}
	}
	T::same( array( 1, 1 ), array( $presets, $ids ), 'the examples were found' );
	remove_filter( 'wp_check_post_lock_window', $window );
};
