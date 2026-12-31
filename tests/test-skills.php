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
	$others  = 0;
	$files   = array_merge( glob( dirname( __DIR__ ) . '/skills/*/SKILL.md' ), glob( dirname( __DIR__ ) . '/skills/*/references/*.md' ) );
	foreach ( $files as $file ) {
		$text = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
		if ( 'SKILL.md' === basename( $file ) ) {
			$skill = basename( dirname( $file ) );
			T::ok( 1 === preg_match( '/\A---\nname: ' . preg_quote( $skill, '/' ) . '\ndescription: .{40,1000}\n---\n/', $text ), "$skill has the name of its folder and a description" );
		} else {
			$skill = basename( dirname( $file, 2 ) ) . '/' . basename( $file, '.md' );
		}
		preg_match_all( '/\]\(([a-z\/-]+\.md)\)/', $text, $links );
		foreach ( array_unique( $links[1] ) as $link ) {
			T::ok( is_file( dirname( $file ) . '/' . $link ), "$skill: the file $link exists" );
		}
		// Tools are written with three dots for the prefix of this plugin.
		preg_match_all( '/`…([a-z_]+)`/', $text, $tools );
		foreach ( array_unique( $tools[1] ) as $tool ) {
			T::ok( null !== wp_get_ability( 'divi4-mcp/' . str_replace( '_', '-', $tool ) ), "$skill: the tool $tool exists" );
		}
		preg_match_all( '/\bet_pb_[a-z_]*[a-z]\b/', $text, $named );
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
			} elseif ( isset( $request['from'], $request['name'] ) ) {
				$card               = '[et_pb_column type="1_3" _builder_version="4.27.9"][et_pb_text _builder_version="4.27.9"]x[/et_pb_text][et_pb_button button_text="x" custom_button="on" button_text_size="17px" _builder_version="4.27.9"][/et_pb_button][/et_pb_column]';
				$request['post_id'] = T::post( '[et_pb_section fb_built="1" _builder_version="4.27.9"][/et_pb_section][et_pb_section fb_built="1" _builder_version="4.27.9"][et_pb_row column_structure="1_3,1_3,1_3" _builder_version="4.27.9"]' . str_repeat( $card, 3 ) . '[/et_pb_row][/et_pb_section]' );
				$request['version'] = T::version( $request['post_id'] );
				$reply              = T::run( 'promote-styles', $request );
				T::same( 3, is_array( $reply ) ? count( $reply['changes'] ) : null, "$skill: the styles become a preset" );
				++$others;
			} elseif ( isset( $request['elements'] ) ) {
				$post               = T::post( str_repeat( '[et_pb_section fb_built="1" _builder_version="4.27.9"][/et_pb_section]', 5 ) );
				$request['post_id'] = $post;
				$request['version'] = T::version( $post );
				T::same( true, T::run( 'style-elements', $request )['saved'] ?? null, "$skill: the elements are changed" );
				++$ids;
			} elseif ( isset( $request['conditions'] ) ) {
				$request['post_id'] = T::post( str_repeat( '[et_pb_section fb_built="1" _builder_version="4.27.9"][/et_pb_section]', 2 ) );
				$request['version'] = T::version( $request['post_id'] );
				T::same( true, T::run( 'set-display-conditions', $request )['saved'] ?? null, "$skill: the conditions are accepted" );
				++$others;
			} elseif ( isset( $request['use_on'] ) ) {
				$post              = T::post( 'x', array( 'post_type' => 'post', 'post_status' => 'publish' ) );
				$request['use_on'] = preg_replace( '/:id:\d+$/', ":id:$post", $request['use_on'] );
				$reply = T::run( 'create-template', $request + array( 'dry_run' => true ) );
				T::ok( is_array( $reply ) && $request['use_on'] === $reply['template']['use_on'], "$skill: the template is accepted", $reply );
				++$others;
			} elseif ( isset( $request['fields'] ) ) {
				$request['post_id'] = T::post( str_replace( ' v', ' _builder_version="4.27.9"', '[et_pb_section fb_built="1" v][et_pb_row v][et_pb_column type="4_4" v][et_pb_heading v][/et_pb_heading][et_pb_text v][/et_pb_text][et_pb_image v][/et_pb_image][/et_pb_column][/et_pb_row][/et_pb_section]' ) );
				$request['version'] = T::version( $request['post_id'] );
				$reply              = T::run( 'set-dynamic-content', $request );
				T::ok( is_array( $reply ) && count( $request['fields'] ) === count( $reply['changes'] ), "$skill: the fields are bound", $reply );
				++$others;
			}
		}
	}
	T::same( array( 1, 1, 4 ), array( $presets, $ids, $others ), 'the examples were found' );
	remove_filter( 'wp_check_post_lock_window', $window );
};
