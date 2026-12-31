<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	$v      = '_builder_version="' . ET_BUILDER_PRODUCT_VERSION . '" _module_preset="default"';
	$page   = static function ( string $modules, string $column = '', string $section = '', string $row = '' ) use ( $v ): string {
		return "[et_pb_section fb_built=\"1\" $v$section][et_pb_row $v$row][et_pb_column type=\"4_4\" $v$column]{$modules}[/et_pb_column][/et_pb_row][/et_pb_section]";
	};
	$text   = static function ( string $atts = '', string $html = 'x' ) use ( $v ): string {
		return "[et_pb_text $v$atts]{$html}[/et_pb_text]";
	};
	$change = static function ( int $id, array $settings, array $more = array() ) {
		return T::run( 'change-attributes', $more + array( 'post_id' => $id, 'version' => T::version( $id ), 'settings' => $settings ) );
	};
	/** Changes settings on a new page and gives the stored content. */
	$try = static function ( string $before, array $settings, array $more = array() ) use ( $change ): string {
		$id    = T::post( $before );
		$reply = $change( $id, $settings, $more );
		return is_wp_error( $reply ) ? 'REFUSED ' . $reply->get_error_message() : T::content( $id );
	};

	// Removing.
	$image = ' background_image="https://example.com/a.png"';
	T::same( $page( $text() ), $try( $page( $text(), $image ), array( array( 'name' => 'background_image' ) ) ), 'the background image of a column is removed' );
	T::same( $page( $text( ' background_color_gradient_stops="#fff 0%|#000 100%"' ) ), $try( $page( $text( ' background_color="#ffffff" background_color_gradient_stops="#fff 0%|#000 100%"' ) ), array( array( 'name' => 'background_color' ) ) ), 'a setting whose name starts the same stays' );
	$odd = ' title_text="a %22b%22 %91c%93" module_class="x  y"';
	T::same( $page( $text( "\n$odd", "a ] \"b\"\n<p>[x]</p>" ) ), $try( $page( $text( "\n text_font_size=\"14px\"$odd", "a ] \"b\"\n<p>[x]</p>" ) ), array( array( 'name' => 'text_font_size' ) ) ), 'escapes, brackets and line breaks around it stay' );
	$states = ' text_font_size="14px" text_font_size_tablet="13px" text_font_size_phone="12px" text_font_size_last_edited="on|phone" text_font_size__hover_enabled="on|hover" text_font_size__hover="15px"';
	T::same( $page( $text( substr( $states, strlen( ' text_font_size="14px"' ) ) ) ), $try( $page( $text( $states ) ), array( array( 'name' => 'text_font_size' ) ) ), 'values for devices stay unless asked for' );
	T::same( $page( $text() ), $try( $page( $text( $states ) ), array( array( 'name' => 'text_font_size', 'all_states' => true ) ) ), 'and go with all_states' );
	T::same( $page( $text( str_replace( ' text_font_size_phone="12px"', '', $states ) ) ), $try( $page( $text( $states ) ), array( array( 'name' => 'text_font_size_phone' ) ) ), 'the switch for devices stays while one of them has a value' );
	T::same( $page( $text( str_replace( ' text_font_size__hover_enabled="on|hover" text_font_size__hover="15px"', '', $states ) ) ), $try( $page( $text( $states ) ), array( array( 'name' => 'text_font_size__hover' ) ) ), 'and goes with its last value' );

	// Replacing.
	$three = $page( $text( ' text_text_color="#111111"' ) . $text( ' text_text_color="#111111ff"' ) . $text( ' text_text_color__hover="#111111" text_text_color__hover_enabled="on|hover"' ) );
	T::same( str_replace( ' text_text_color="#111111"', ' text_text_color="#222222"', $three ), $try( $three, array( array( 'name' => 'text_text_color', 'from' => '#111111', 'to' => '#222222' ) ) ), 'only a whole value is replaced' );
	T::same( str_replace( '="#111111"', '="#222222"', $three ), $try( $three, array( array( 'name' => 'text_text_color', 'from' => '#111111', 'to' => '#222222', 'all_states' => true, 'expected_count' => 2 ) ) ), 'also its hover value with all_states' );
	$id    = T::post( $three );
	$reply = $change( $id, array( array( 'name' => 'text_text_color', 'from' => '#111111', 'to' => '#222222' ) ), array( 'dry_run' => true ) );
	T::same( array( false, array( array( 'address' => '0.0.0.0', 'module' => 'et_pb_text', 'name' => 'text_text_color', 'before' => '#111111', 'after' => '#222222' ) ), $three ), array( $reply['saved'] ?? $reply, $reply['changes'] ?? null, T::content( $id ) ), 'a dry run lists the changes and stores nothing' );
	T::same( array( '', 'global_colors_info="{%22gcid-primary-color%22:%91%22text_text_color%22%93}"' ), array_map( static function ( string $layout ): string {
		return preg_match( '/global_colors_info="[^"]*gcid[^"]*"/', $layout, $found ) ? $found[0] : '';
	}, array( $try( $page( $text( ' text_text_color="gcid-primary-color" global_colors_info="{%22gcid-primary-color%22:%91%22text_text_color%22%93}"' ) ), array( array( 'name' => 'text_text_color' ) ) ), $try( $three, array( array( 'name' => 'text_text_color', 'from' => '#111111', 'to' => 'gcid-primary-color' ) ) ) ) ), 'the index of global colors follows' );

	// Limits.
	$two = $page( $text( ' background_color="#111111"' ) . "[et_pb_blurb $v background_color=\"#111111\"]x[/et_pb_blurb]", '', ' background_color="#111111"' );
	T::same( 2, substr_count( $try( $two, array( array( 'name' => 'background_color' ) ), array( 'modules' => array( 'et_pb_blurb' ) ) ), '#111111' ), 'one type of module' );
	T::same( $page( substr( $two, strpos( $two, '[et_pb_text' ), strpos( $two, '[/et_pb_column' ) - strpos( $two, '[et_pb_text' ) ) ), $try( $two, array( array( 'name' => 'background_color' ) ), array( 'elements' => array( '0' ) ) ), 'one element, without what it holds' );

	// What is left alone.
	$mixed = $page( $text( ' background_color="#111111"' ) . $text( ' background_color="#111111" global_module="99999"' ) . $text( ' background_color="#111111" locked="on"' ) );
	$id    = T::post( $mixed );
	wp_set_current_user( T::user( 'editor' ) );
	T::role_off( 'editor', 'lock_module' );
	$reply = $change( $id, array( array( 'name' => 'background_color' ) ) );
	T::same( array( array( '0.0.0.0' ), array( '0.0.0.1', '0.0.0.2' ) ), array( array_column( $reply['changes'] ?? array(), 'address' ), array_column( $reply['skipped'] ?? array(), 'address' ) ), 'global and locked elements are listed and left alone' );
	T::ok( false !== strpos( $reply['skipped'][0]['reason'], 'global' ) && false !== strpos( $reply['skipped'][1]['reason'], 'locked' ), 'with the reason' );
	T::refused( T::run( 'lock-elements', array( 'post_id' => $id, 'version' => T::version( $id ), 'elements' => array( '0' ), 'locked' => true ) ), 'Lock Item', 'Role Editor: locking' );
	T::roles_back();
	T::role_off( 'editor', 'edit_fonts' );
	T::refused( $change( T::post( $three ), array( array( 'name' => 'text_text_color' ) ) ), 'Edit Fonts', 'Role Editor: fonts' );
	T::roles_back();
	wp_set_current_user( $admin );
	$bound = T::post( $page( "[et_pb_blurb $v background_image=\"@ET-DC@eyJkeW5hbWljIjp0cnVlLCJjb250ZW50IjoicG9zdF9mZWF0dXJlZF9pbWFnZSIsInNldHRpbmdzIjp7fX0=@\" _dynamic_attributes=\"background_image\" leftover=\"1\"]x[/et_pb_blurb]" ) );
	T::refused( $change( $bound, array( array( 'name' => 'background_image' ) ) ), 'set-dynamic-content', 'refused: dynamic content' );
	T::refused( $change( $bound, array( array( 'name' => 'leftover' ) ) ), 'has no such setting', 'refused: an attribute Divi does not know' );
	$id = T::post( $three );
	foreach ( array( '_builder_version', '_dynamic_attributes', '_module_preset', 'global_module', 'global_parent', 'global_colors_info', 'locked', 'type', 'admin_label', 'fb_built', 'column_structure', 'display_conditions', 'fullwidth' ) as $name ) {
		T::ok( is_wp_error( $change( $id, array( array( 'name' => $name ) ) ) ), "refused: $name" );
	}
	$bad = array(
		array( array( 'to' => '#222222' ), 'present value in from', 'a new value without the old one' ),
		array( array( 'from' => '#111111', 'to' => 'red"' ), 'cannot be stored', 'a quote' ),
		array( array( 'from' => '#111111', 'to' => 'blueish' ), 'takes a color', 'no color' ),
		array( array( 'from' => '#111111', 'to' => 'gcid-none' ), 'no active global color', 'a global color that does not exist' ),
		array( array( 'from' => '#999999' ), 'Nothing was changed', 'a value nothing has' ),
		array( array( 'expected_count' => 5 ), 'not 5', 'another number than expected' ),
	);
	foreach ( $bad as list( $setting, $message, $what ) ) {
		T::refused( $change( $id, array( $setting + array( 'name' => 'text_text_color' ) ) ), $message, "refused: $what" );
	}
	T::same( $three, T::content( $id ), 'refusals leave the page alone' );
	T::refused( $change( T::post( $page( "[et_pb_blurb $v title=\"A\"]x[/et_pb_blurb]" ) ), array( array( 'name' => 'title', 'from' => 'A', 'to' => 'B' ) ) ), 'replace-in-layout', 'refused: texts' );
	T::refused( T::run( 'change-attributes', array( 'post_id' => $id, 'version' => 'old', 'settings' => array( array( 'name' => 'text_text_color' ) ) ) ), 'changed since', 'refused: a stale version' );

	$css = T::post( $page( "[et_pb_text $v custom_css_main_element=\"color:red;\"]x[/et_pb_text]" ) );
	T::ok( ! is_wp_error( $change( $css, array( array( 'name' => 'custom_css_main_element', 'from' => 'color:red;', 'to' => 'color:blue' ) ) ) ) && false !== strpos( T::content( $css ), 'custom_css_main_element="color:blue;"' ), 'CSS declarations end with a semicolon', T::content( $css ) );

	// Long pages: every other byte stays.
	foreach ( array( 7, 11 ) as $seed ) {
		$modules = '';
		$want    = '';
		for ( $i = 0; $i < 70; $i++ ) {
			$size     = 10 + ( $i * $seed ) % 9;
			$html     = '<p>Đoạn ' . $i . ' “a” &amp; [b] ' . str_repeat( 'x', $i % 5 ) . '</p>';
			$own      = " text_font_size=\"{$size}px\" title_text=\"%22$i%22\"";
			$modules .= $text( $own, $html ) . ( $i % 2 ? '' : "[et_pb_divider $v$own /]" );
			$want    .= $text( 14 === $size ? str_replace( ' text_font_size="14px"', '', $own ) : $own, $html ) . ( $i % 2 ? '' : "[et_pb_divider $v$own /]" );
		}
		T::ok( substr_count( $want, 'px' ) < substr_count( $modules, 'px' ) && $page( $want ) === $try( $page( $modules ), array( array( 'name' => 'text_font_size', 'from' => '14px' ) ), array( 'modules' => array( 'et_pb_text' ) ) ), 'every other byte of a page with 105 modules stays' );
	}

	// Locks.
	$plain = $page( $text() );
	$id    = T::post( $plain );
	$lock  = static function ( array $elements, bool $locked, array $more = array() ) use ( $id ) {
		return T::run( 'lock-elements', $more + array( 'post_id' => $id, 'version' => T::version( $id ), 'elements' => $elements, 'locked' => $locked ) );
	};
	$reply = $lock( array( '0', '0.0', '0.0.0.0' ), true );
	T::same( array( 3, $page( $text( ' locked="on"' ), '', ' locked="on"', ' locked="on"' ) ), array( count( $reply['changes'] ?? array() ), T::content( $id ) ), 'a section, row and module are locked the way the builder does it' );
	T::refused( $lock( array( '0' ), true ), 'locked already', 'refused: nothing to lock' );
	wp_set_current_user( T::user( 'editor' ) );
	T::role_off( 'editor', 'lock_module' );
	T::refused( $change( $id, array( array( 'name' => 'admin_label_x' ) ), array( 'elements' => array( '0' ) ) ), 'Nothing was changed', 'a locked page is still read' );
	T::refused( T::run( 'style-elements', array( 'post_id' => $id, 'version' => T::version( $id ), 'elements' => array( array( 'address' => '0.0.0.0', 'css_id' => 'a' ) ) ) ), 'locked', 'an account without Lock Item cannot change what is locked' );
	T::roles_back();
	wp_set_current_user( $admin );
	$reply = $lock( array( '0', '0.0', '0.0.0.0' ), false );
	T::same( array( true, $plain ), array( $reply['saved'] ?? $reply, T::content( $id ) ), 'and unlocked without a trace' );
	T::refused( $lock( array( '0.0.0' ), true ), 'not a et_pb_column', 'refused: a column' );
};
