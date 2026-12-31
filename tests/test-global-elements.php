<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	$window = static function (): int {
		return -1000;
	};
	add_filter( 'wp_check_post_lock_window', $window );
	$b      = '_builder_version="4.27.9" _module_preset="default"';
	$tricky = '<p>"nháy" \\ \\n %22 &#91;x&#93; 🐎</p>';
	$text   = "[et_pb_text text_font_size=\"20px\" $b]{$tricky}[/et_pb_text]";
	$row    = "[et_pb_row $b][et_pb_column type=\"4_4\" $b]{$text}[et_pb_button button_text=\"Go\" $b][/et_pb_button][/et_pb_column][/et_pb_row]";
	$page   = "[et_pb_section fb_built=\"1\" $b]{$row}[/et_pb_section]\n[et_pb_section fb_built=\"1\" $b]{$row}[/et_pb_section]";
	$change = static function ( int $id, string $address, string $action, array $more = array() ) {
		$reply = T::run( 'change-global-element', $more + array( 'post_id' => $id, 'version' => T::version( $id ), 'address' => $address, 'action' => $action ) + ( 'detach' === $action ? array() : array( 'name' => 'Global test' ) ) );
		if ( is_array( $reply ) && ! empty( $reply['item_id'] ) ) {
			T::$posts[] = $reply['item_id'];
		}
		return $reply;
	};
	$html = static function ( string $content ): string {
		// The numbers in class names do not count, and neither does how Divi writes brackets and line breaks in the content of an item.
		return (string) preg_replace( array( '/_\d+(?![\da-z])/', '/\s+</' ), array( '_N', '<' ), html_entity_decode( do_shortcode( $content ) ) );
	};
	$links = ' global_module="%d" saved_tabs="all"';

	// A module.
	$id    = T::post( $page );
	$count = (int) wp_count_posts( 'et_pb_layout' )->publish;
	$dry   = $change( $id, '0.0.0.0', 'make_global', array( 'dry_run' => true ) );
	wp_cache_flush();
	T::same( array( false, null, $count, $page ), array( $dry['saved'] ?? $dry, $dry['item_id'] ?? null, (int) wp_count_posts( 'et_pb_layout' )->publish, T::content( $id ) ), 'a dry run stores nothing' );
	$made = $change( $id, '0.0.0.0', 'make_global' );
	$item = $made['item_id'] ?? 0;
	T::ok( $item > 0, 'a module becomes global', $made );
	T::same( $text, T::content( $item ), 'the item has the bytes of the element' );
	T::same( array( array( 'global' ), array( 'module' ), '[]', 'et_pb_text' ), array( wp_get_object_terms( $item, 'scope', array( 'fields' => 'slugs' ) ), wp_get_object_terms( $item, 'layout_type', array( 'fields' => 'slugs' ) ), get_post_meta( $item, '_et_pb_excluded_global_options', true ), get_post_meta( $item, '_et_pb_module_type', true ) ), 'and what Divi stores with it' );
	$linked = str_replace( "$b]{$tricky}", $b . sprintf( $links, $item ) . "]{$tricky}", $text );
	T::same( substr_replace( $page, $linked, strpos( $page, $text ), strlen( $text ) ), T::content( $id ), 'only the element gets the link the builder writes' );

	// The page follows the item.
	$new = str_replace( array( '20px', '🐎' ), array( '44px', 'CHANGED' ), $text );
	wp_update_post( wp_slash( array( 'ID' => $item, 'post_content' => $new ) ) );
	T::ok( false !== strpos( do_shortcode( T::content( $id ) ), 'CHANGED' ), 'a change of the item shows on the page' );
	T::refused( T::run( 'update-library-item', array( 'item_id' => $item, 'version' => Divi4_MCP\Library::describe( get_post( $item ) )['version'], 'global' => false ) ), 'global Library item', 'an item in use stays global' );
	T::refused( $change( $id, '0.0.0.0', 'make_global' ), 'global Library item', 'a global element again' );
	T::refused( $change( $id, '0', 'make_global' ), 'holds a global element', 'a section around it' );

	// Detaching.
	$before = $html( T::content( $id ) );
	$reply  = $change( $id, '0.0.0.0', 'detach' );
	T::same( array( true, $item ), array( $reply['saved'] ?? $reply, $reply['item_id'] ?? null ), 'detached' );
	T::same( substr_replace( $page, $new, strpos( $page, $text ), strlen( $text ) ), T::content( $id ), 'the page gets a copy of the item as it is now' );
	T::same( $before, $html( T::content( $id ) ), 'and looks the same' );
	wp_update_post( wp_slash( array( 'ID' => $item, 'post_content' => str_replace( 'CHANGED', 'LATER', $new ) ) ) );
	T::ok( false === strpos( do_shortcode( T::content( $id ) ), 'LATER' ), 'later changes of the item do not reach it' );
	T::refused( $change( $id, '0.0.0.0', 'detach' ), 'not a global element', 'an element that is not global' );
	T::refused( $change( $id, '0.0.0.0', 'detach', array( 'name' => 'x' ) ), 'Leave out name', 'a name without use' );

	// What the item leaves to each page stays.
	$made = $change( $id, '0.0.0.0', 'make_global' );
	$item = $made['item_id'];
	update_post_meta( $item, '_et_pb_excluded_global_options', '["text_font_size","et_pb_content_field"]' );
	wp_update_post( wp_slash( array( 'ID' => $item, 'post_content' => str_replace( array( '44px', 'CHANGED', $b ), array( '9px', 'ITEM', 'text_line_height="3em" ' . $b ), $new ) ) ) );
	$change( $id, '0.0.0.0', 'detach' );
	$got = T::content( $id );
	T::ok( false !== strpos( $got, '44px' ) && false !== strpos( $got, 'CHANGED' ) && false === strpos( $got, '9px' ) && false !== strpos( $got, '3em' ), 'settings that each page keeps are the ones of the page', $got );

	// A section whose item got other rows since.
	$id   = T::post( $page );
	$made = $change( $id, '1', 'make_global' );
	$item = $made['item_id'];
	T::same( array( 'section', array( 'global' ), '' ), array( Divi4_MCP\Library::type( get_post( $item ) ), wp_get_object_terms( $item, 'scope', array( 'fields' => 'slugs' ) ), get_post_meta( $item, '_et_pb_excluded_global_options', true ) ), 'a section becomes global' );
	T::same( "[et_pb_section fb_built=\"1\" $b]{$row}[/et_pb_section]\n[et_pb_section fb_built=\"1\" $b" . sprintf( $links, $item ) . "]{$row}[/et_pb_section]", T::content( $id ), 'and its link is on the section alone' );
	$more = "[et_pb_section fb_built=\"1\" background_color=\"#eee\" $b]{$row}{$row}[/et_pb_section]";
	wp_update_post( wp_slash( array( 'ID' => $item, 'post_content' => $more ) ) );
	$exported = T::run( 'export-layout', array( 'post_id' => $id ) );
	$change( $id, '1', 'detach' );
	$local = "[et_pb_section fb_built=\"1\" $b background_color=\"#eee\"]{$row}{$row}[/et_pb_section]";
	T::same( "[et_pb_section fb_built=\"1\" $b]{$row}[/et_pb_section]\n" . $local, T::content( $id ), 'the copy has the new rows' );
	T::same( T::content( $id ), is_array( $exported ) ? $exported['layout']['data']->{$id} : $exported, 'an export has the same copy' );

	// Divi shows nothing of what only the page has set on a section.
	$only = T::post( "[et_pb_section fb_built=\"1\" module_class=\"only-here\" $b]{$row}[/et_pb_section]" );
	$made = $change( $only, '0', 'make_global' );
	wp_update_post( wp_slash( array( 'ID' => $made['item_id'], 'post_content' => str_replace( ' module_class="only-here"', '', T::content( $made['item_id'] ) ) ) ) );
	$before = $html( T::content( $only ) );
	$change( $only, '0', 'detach' );
	T::same( array( false, $before ), array( strpos( $before . T::content( $only ), 'only-here' ), $html( T::content( $only ) ) ), 'a setting taken out of the item is not in the copy' );

	// Both the page and the item can hide an element, and the copy is hidden from the same people.
	$rule = static function ( string $who ): string {
		return ' display_conditions="' . base64_encode( wp_json_encode( array( array( 'id' => 'c1', 'condition' => 'loggedInStatus', 'conditionSettings' => array( 'loggedInStatus' => $who, 'enableCondition' => 'on' ), 'operator' => 'OR' ) ) ) ) . '"';
	};
	$hides = array( 'nothing' => '', 'off' => ' disabled="on"', 'on' => ' disabled="off"', 'for me' => $rule( 'loggedIn' ), 'not for me' => $rule( 'loggedOut' ) );
	$shown = array( 0, 0 );
	foreach ( array( 'module', 'section' ) as $kind ) {
		foreach ( $hides as $here => $page_has ) {
			foreach ( $hides as $there => $item_has ) {
				$put  = static function ( string $has ) use ( $kind, $b ): string {
					$has = array( $kind => $has ) + array( 'module' => '', 'section' => '' );
					return "[et_pb_section fb_built=\"1\"{$has['section']} $b][et_pb_row $b][et_pb_column type=\"4_4\" $b][et_pb_text{$has['module']} $b]MARKER[/et_pb_text][/et_pb_column][/et_pb_row][/et_pb_section]";
				};
				$at   = 'module' === $kind ? '0.0.0.0' : '0';
				$post = T::post( $put( $item_has ) );
				$made = $change( $post, $at, 'make_global' );
				$text = T::content( $post );
				wp_update_post( array( 'ID' => $post, 'post_content' => wp_slash( $put( $page_has . sprintf( $links, $made['item_id'] ?? 0 ) ) ) ) );
				$seen  = false !== strpos( do_shortcode( T::content( $post ) ), 'MARKER' );
				$reply = $change( $post, $at, 'detach' );
				if ( 'section' === $kind && strpos( $page_has, 'conditions' ) && strpos( $item_has, 'conditions' ) && $page_has !== $item_has ) {
					T::refused( $reply, 'both have display conditions', "page $here, item $there" );
					continue;
				}
				++$shown[ (int) $seen ];
				T::same( array( true, $seen ), array( $reply['saved'] ?? $reply, false !== strpos( do_shortcode( T::content( $post ) ), 'MARKER' ) ), "a $kind, shown as before: page $here, item $there" );
			}
		}
	}
	T::ok( min( $shown ) > 5, 'some were shown and some hidden', $shown );

	// An item that is gone.
	$made = $change( $id, '1', 'make_global' );
	wp_delete_post( $made['item_id'], true );
	$change( $id, '1', 'detach' );
	T::ok( false !== strpos( T::content( $id ), $local ), 'without the item the page keeps what it has stored' );

	// Turning items global and local.
	$item   = T::run( 'create-library-item', array( 'post_id' => $id, 'version' => T::version( $id ), 'address' => '0.0.0.0', 'name' => 'Global test' ) )['item_id'];
	$layout = T::run( 'create-library-item', array( 'post_id' => $id, 'version' => T::version( $id ), 'name' => 'Global test' ) )['item_id'];
	array_push( T::$posts, $item, $layout );
	$set = static function ( int $item, bool $global, array $more = array() ) {
		clean_post_cache( $item );
		return T::run( 'update-library-item', $more + array( 'item_id' => $item, 'version' => Divi4_MCP\Library::describe( get_post( $item ) )['version'], 'global' => $global ) );
	};
	$scope = static function ( int $item ): array {
		clean_object_term_cache( $item, 'et_pb_layout' );
		return wp_get_object_terms( $item, 'scope', array( 'fields' => 'slugs' ) );
	};
	$set( $item, true, array( 'dry_run' => true ) );
	T::same( array( 'not_global' ), $scope( $item ), 'a dry run leaves the item local' );
	$on = $set( $item, true );
	T::same( array( true, array( 'global' ), '[]' ), array( $on['item']['global'] ?? $on, $scope( $item ), get_post_meta( $item, '_et_pb_excluded_global_options', true ) ), 'an item becomes global' );
	$other = T::post( $page );
	T::run( 'apply-library-item', array( 'item_id' => $item, 'post_id' => $other, 'version' => T::version( $other ), 'parent' => '0.0.0' ) );
	T::ok( false !== strpos( T::content( $other ), "global_module=\"$item\"" ), 'a page it is added to follows it' );
	T::refused( $set( $item, false ), 'global Library item', 'it cannot become local while in use' );
	T::refused( T::run( 'undo-site-change', array( 'change_id' => $on['change_id'] ) ), 'global Library item', 'nor by undoing' );
	$change( $other, '0.0.0.2', 'detach' );
	$undone = T::run( 'undo-site-change', array( 'change_id' => $on['change_id'] ) );
	T::same( array( 'not_global' ), $scope( $item ), 'undone once no page uses it', $undone );
	T::refused( $set( $layout, true ), 'whole layout', 'a whole layout cannot be global' );
	T::same( true, Divi4_MCP\Library_Items::same( array( 'name' => 'a', 'categories' => array(), 'tags' => array(), 'trashed' => false ), array( 'name' => 'a', 'categories' => array(), 'tags' => array(), 'trashed' => false, 'global' => true ) ), 'a change remembered by an older version can still be undone' );

	// Refusals.
	T::refused( $change( $layout, '0', 'make_global' ), 'Library item cannot hold', 'inside a Library item' );
	T::refused( $change( $other, '0.0.0', 'make_global' ), 'The Library stores', 'a column' );
	T::refused( T::run( 'change-global-element', array( 'post_id' => $other, 'version' => T::version( $other ), 'address' => '0', 'action' => 'make_global' ) ), 'Send a name', 'no name' );
	T::refused( $change( $other, '0', 'make_global', array( 'version' => 'old' ) ), 'changed since', 'an old version' );
	$locked = T::post( str_replace( 'fb_built="1"', 'fb_built="1" locked="on"', $page ) );
	T::role_off( 'administrator', 'lock_module' );
	T::refused( $change( $locked, '0', 'make_global' ), 'locked', 'Role Editor: a locked section' );
	T::roles_back();
	$count = (int) wp_count_posts( 'et_pb_layout' )->publish;
	$fail  = static function ( array $data, array $post ) use ( $other ): array {
		return (int) ( $post['ID'] ?? 0 ) === $other ? array( 'post_content' => wp_slash( get_post( $other )->post_content ) ) + $data : $data;
	};
	add_filter( 'wp_insert_post_data', $fail, 99, 2 );
	T::refused( $change( $other, '0', 'make_global' ), 'Nothing was changed', 'the page cannot be saved' );
	remove_filter( 'wp_insert_post_data', $fail, 99 );
	wp_cache_flush();
	T::same( $count, (int) wp_count_posts( 'et_pb_layout' )->publish, 'then no item is left in the Library' );
	foreach ( array( 'edit_global_library', 'divi_library' ) as $permission ) {
		T::role_off( 'administrator', $permission );
		T::refused( $change( $other, '0', 'make_global' ), 'Role Editor', "Role Editor: $permission" );
		T::roles_back();
	}
	wp_set_current_user( T::user( 'contributor' ) );
	T::ok( is_wp_error( T::run( 'change-global-element', array( 'post_id' => $other, 'version' => 'x', 'address' => '0', 'action' => 'detach' ) ) ), 'a Contributor may not change the page of somebody else' );
	wp_set_current_user( $admin );
	// What a module keeps from the page: its preset, and what Divi does not read from the item.
	T::keep_options();
	$presets = Divi4_MCP\Preset_Items::copy( Divi4_MCP\Site_Styles::presets() );
	$presets->et_pb_text = $presets->et_pb_text ?? ET_Builder_Global_Presets_Settings::generate_module_initial_presets_structure( 'et_pb_text', ET_Builder_Element::get_modules() );
	foreach ( array( 'of-page' => '31px', 'of-item' => '67px' ) as $name => $size ) {
		$presets->et_pb_text->presets->$name = (object) array( 'name' => $name, 'created' => 1, 'updated' => 1, 'version' => '4.27.9', 'settings' => (object) array( 'text_font_size' => $size ) );
	}
	Divi4_MCP\Site_Styles::save_presets( $presets );
	$manager  = ET_Builder_Global_Presets_Settings::instance();
	$property = new ReflectionProperty( $manager, '_settings' );
	$property->setAccessible( true );
	Divi4_MCP\Site_Styles::forget_loaded();
	$property->setValue( $manager, Divi4_MCP\Site_Styles::presets() );
	$shown = static function ( string $content ): array {
		$seen = array();
		$look = static function ( $output, $slug, $module ) use ( &$seen ) {
			if ( 'et_pb_text' === $slug && is_object( $module ) ) {
				$seen = array_intersect_key( $module->props, array_flip( array( 'text_font_size', 'text_line_height', 'custom_margin' ) ) );
			}
			return $output;
		};
		add_filter( 'et_module_shortcode_output', $look, 10, 3 );
		do_shortcode( $content );
		remove_filter( 'et_module_shortcode_output', $look, 10 );
		ksort( $seen );
		return $seen;
	};
	$one  = static function ( string $atts ) use ( $b ): string {
		return "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b][et_pb_text _builder_version=\"4.27.9\" $atts]<p>x</p>[/et_pb_text][/et_pb_column][/et_pb_row][/et_pb_section]";
	};
	$id   = T::post( $one( '_module_preset="of-page" text_line_height="1em" custom_margin="1px||||false|false"' ) );
	$item = $change( $id, '0.0.0.0', 'make_global' )['item_id'] ?? 0;
	wp_update_post( wp_slash( array( 'ID' => $item, 'post_content' => '[et_pb_text _builder_version="4.27.9" _module_preset="of-item" text_line_height="2em" custom_margin="2px||||false|false"]<p>x</p>[/et_pb_text]' ) ) );
	$before = $shown( T::content( $id ) );
	T::same( array( 'custom_margin' => '1px||||false|false', 'text_font_size' => '31px', 'text_line_height' => '2em' ), $before, 'Divi shows the preset of the page, and does not read the last setting of the item' );
	$usage = ( new Divi4_MCP\Style_Usage() )->of_preset( 'et_pb_text', 'of-page', '' );
	T::ok( false !== strpos( (string) wp_json_encode( $usage ), '"post_id":' . $id ), 'the preset of the page counts as used there', $usage );
	T::refused( T::run( 'promote-styles', array( 'post_id' => $item, 'version' => T::version( $item ), 'from' => '0', 'name' => 'Promoted', 'elements' => array( '0' ) ) ), 'global module', 'a preset for the item would not reach the pages' );
	$reply = $change( $id, '0.0.0.0', 'detach' );
	T::same( $before, $shown( T::content( $id ) ), 'the detached copy looks the same', $reply );

	// A plugin that changes the item, or stops after the page is stored.
	$id    = T::post( $page );
	$other = static function ( array $data ): array {
		$data['post_content'] = 'et_pb_layout' === $data['post_type'] ? str_replace( '20px', '21px', $data['post_content'] ) : $data['post_content'];
		return $data;
	};
	add_filter( 'wp_insert_post_data', $other );
	T::refused( $change( $id, '0.0.0.0', 'make_global' ), 'changes the Library item', 'an item that is not the element' );
	remove_filter( 'wp_insert_post_data', $other );
	T::same( $page, T::content( $id ), 'the page stays as it is' );
	$stop = static function ( int $saved ) use ( $id ): void {
		if ( $saved === $id ) {
			// Divi reads the link in single quotes, too.
			$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_content' => preg_replace( '/global_module="(\d+)"/', "global_module='$1'", get_post( $id )->post_content ) ), array( 'ID' => $id ) );
			throw new RuntimeException( 'stop' );
		}
	};
	add_action( 'save_post', $stop );
	$reply = $change( $id, '0.0.0.0', 'make_global' );
	remove_action( 'save_post', $stop );
	clean_post_cache( $id );
	preg_match( "/global_module='(\d+)'/", T::content( $id ), $link );
	T::$posts[] = (int) ( $link[1] ?? 0 );
	T::refused( $reply, 'is global now', 'a save that was cut short after the page was stored' );
	T::ok( get_post( (int) ( $link[1] ?? 0 ) ) instanceof WP_Post && ! empty( $link ), 'the item the page follows is kept' );

	remove_filter( 'wp_check_post_lock_window', $window );
};
