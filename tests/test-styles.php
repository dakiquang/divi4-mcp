<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	T::keep_options();
	// Pages open in a browser on the test site must not stop the tests; the lock check itself is tested below.
	$window = static function (): int {
		return -1000;
	};
	add_filter( 'wp_check_post_lock_window', $window );

	// Colors.
	$colors = static function (): array {
		return T::run( 'list-global-colors', array() );
	};
	$start  = $colors();
	T::same( array( 'gcid-primary-color', false ), array( $start['colors'][0]['id'], $start['colors'][0]['editable'] ), 'Customizer colors are listed as read-only' );
	$add = array( 'version' => $start['version'], 'colors' => array( array( 'color' => '#112233' ), array( 'color' => 'rgba(1, 2,3,0.5)' ), array( 'color' => 'hsl(10,20%,30%)' ) ) );
	$dry = T::run( 'update-global-colors', $add + array( 'dry_run' => true ) );
	T::same( array( false, $start['version'] ), array( $dry['saved'] ?? $dry, $colors()['version'] ), 'a dry run stores no color' );
	$reply = T::run( 'update-global-colors', $add );
	$id    = $reply['changes'][0]['id'] ?? '';
	T::ok( (bool) preg_match( '/^gcid-[0-9a-f]{8}-[0-9a-f-]{27}$/', $id ), 'a new color gets an ID like the ones the builder makes', $reply );
	T::same( array( 'active' => 'yes', 'color' => '#112233' ), et_get_option( 'et_global_colors' )[ $id ], 'a color is stored the way the builder stores it' );
	T::same( $reply['version'], $colors()['version'], 'the returned version is current' );
	$others = array_diff_key( et_get_option( 'et_global_colors' ), array( $id => 1 ) );
	$change = T::run( 'update-global-colors', array( 'version' => $reply['version'], 'colors' => array( array( 'id' => $id, 'color' => '#ABCDEF' ) ) ) );
	T::same( '#112233', $change['changes'][0]['previous'], 'the previous color is returned' );
	T::same( $others, array_diff_key( et_get_option( 'et_global_colors' ), array( $id => 1 ) ), 'the other colors are unchanged' );
	$back = T::run( 'update-global-colors', array( 'version' => $change['version'], 'colors' => array( array( 'id' => $id, 'color' => $change['changes'][0]['previous'] ) ) ) );
	T::same( $reply['version'], $back['version'], 'sending the previous color back restores the stored value exactly' );
	$try = static function ( array $color, ?string $version = null ) use ( $colors ) {
		return T::run( 'update-global-colors', array( 'version' => $version ?? $colors()['version'], 'colors' => array( $color ) ) );
	};
	T::refused( $try( array( 'color' => '#112233' ), $start['version'] ), 'changed since', 'a stale version is refused' );
	foreach ( array( 'red', '#12', 'rgb(1,2)', 'url(x)', '#fff;}body{', '<b>' ) as $bad ) {
		T::refused( $try( array( 'color' => $bad ) ), 'not a color', "\"$bad\" is not a color" );
	}
	T::refused( $try( array( 'id' => 'gcid-primary-color', 'color' => '#fff' ) ), 'Customizer', 'Customizer colors are not changed' );
	T::refused( $try( array( 'id' => 'gcid-none', 'color' => '#fff' ) ), 'no active', 'an unknown color is refused' );

	$stored_colors = et_get_option( 'et_global_colors' );
	$accent        = et_get_option( 'accent_color' );
	et_update_option( 'et_global_colors', $stored_colors + array( 'gcid-primary-color' => array( 'color' => '#010203', 'active' => 'yes' ) ) );
	T::same( true, $try( array( 'id' => $id, 'color' => '#112233' ) )['saved'] ?? null, 'a color is saved next to an old copy of a Customizer color' );
	T::same( $accent, et_get_option( 'accent_color' ), 'which does not reach the Customizer' );

	$keep = static function ( $new, $old ) {
		return $old;
	};
	add_filter( 'pre_update_option_et_divi', $keep, 10, 2 );
	T::refused( $try( array( 'id' => $id, 'color' => '#445566' ) ), 'did not store', 'a color that was not stored is not reported as saved' );
	remove_filter( 'pre_update_option_et_divi', $keep );
	$card = static function ( array $settings ) {
		return T::run( 'update-presets', array( 'version' => T::run( 'list-presets', array() )['version'], 'dry_run' => true, 'changes' => array( array( 'module' => 'et_pb_blurb', 'name' => 'Card', 'settings' => $settings ) ) ) );
	};
	$reply = $card( array( 'border_radii' => 'on|8px|8px|8px|8px', 'border_width_all' => '1px', 'border_color_all__hover' => '#112233', 'box_shadow_style' => 'preset1' ) );
	T::ok( ! is_wp_error( $reply ), 'a preset takes corners, borders and shadows', $reply );
	T::refused( $card( array( 'box_shadow_style' => 'huge' ) ), 'preset1', 'a shadow that Divi does not have' );
	T::refused( $card( array( 'border_color_all' => 'blueish' ) ), 'takes a color', 'the color of a border' );
	T::refused( $card( array( 'border_styles' => 'x' ) ), 'has no setting', 'the group itself is no setting' );
	T::role_off( 'administrator', 'edit_borders' );
	T::refused( $card( array( 'border_radii' => 'on|8px|8px|8px|8px' ) ), 'Edit Borders', 'Role Editor: borders' );
	T::roles_back();

	T::role_off( 'administrator', 'edit_colors' );
	T::refused( $try( array( 'id' => $id, 'color' => '#445566' ) ), 'Edit Colors', 'Role Editor: global colors' );
	T::roles_back();

	// Presets.
	$presets = static function ( array $input = array() ): array {
		return T::run( 'list-presets', $input );
	};
	$change  = static function ( array $change, array $more = array() ) use ( $presets ) {
		return T::run( 'update-presets', $more + array( 'version' => $presets()['version'], 'changes' => array( $change ) ) );
	};
	$stored  = static function (): object {
		return Divi4_MCP\Site_Styles::presets();
	};
	$first   = $presets()['version'];
	$new     = array( 'module' => 'et_pb_blurb', 'name' => 'Card <b>x</b> "đẹp"', 'settings' => array( 'header_font_size' => '32px', 'header_font_size_tablet' => '24px', 'header_font_size_last_edited' => 'on|desktop', 'header_font' => 'Open Sans|700|||||||', 'background_color' => $id, 'custom_padding' => '10px|20px|10px|20px|true|true' ) );
	T::same( false, $change( $new, array( 'dry_run' => true ) )['saved'] ?? null, 'presets can be tried first' );
	T::same( $first, $presets()['version'], 'a dry run stores no preset' );
	$reply  = $change( $new );
	$preset = $reply['changes'][0]['preset_id'] ?? '';
	$data   = $stored()->et_pb_blurb->presets->$preset ?? null;
	T::same( array( 'name', 'created', 'updated', 'version', 'settings' ), array_keys( (array) $data ), 'a preset has the parts the builder gives it' );
	T::same( array( 'Card x "đẹp"', '32px', wp_json_encode( array( $id => array( 'background_color' ) ) ) ), array( $data->name, $data->settings->header_font_size, $data->settings->global_colors_info ), 'settings and the index of global colors are stored' );
	T::same( array( '_initial', true ), array( $stored()->et_pb_blurb->default, isset( $stored()->et_pb_blurb->presets->_initial ) ), 'Divi\'s first preset stays the default' );
	T::role_off( 'administrator', 'advanced_settings' );
	T::refused( $change( array( 'module' => 'et_pb_blurb', 'preset_id' => $preset, 'settings' => array( 'header_font_size_tablet' => '20px' ) ) ), 'Role Editor', 'Role Editor: presets' );
	T::roles_back();
	$history = ET_Builder_Global_Presets_History::instance();
	$item    = et_get_option( 'builder_presets_history_item_' . $history->get_global_history_index(), false, '', false, false, '', '', true );
	T::same( array( Divi4_MCP\Site_Styles::version( $stored() ), 'Divi 4 MCP' ), array( Divi4_MCP\Site_Styles::version( $item->settings ), $item->label ), 'the builder\'s history holds the new state' );
	$before = $stored();
	$second = $change( array( 'module' => 'et_pb_blurb', 'preset_id' => $preset, 'make_default' => true, 'settings' => array( 'header_font_size' => '40px', 'background_color' => null, 'body_font_size' => null ) ) );
	$data   = $stored()->et_pb_blurb->presets->$preset;
	T::same( array( '40px', '24px', false, '{}', $preset ), array( $data->settings->header_font_size, $data->settings->header_font_size_tablet, isset( $data->settings->background_color ), $data->settings->global_colors_info, $stored()->et_pb_blurb->default ), 'only what was sent changes' );
	T::same( array( 'header_font_size' => '32px', 'background_color' => $id ), (array) $second['changes'][0]['previous'], 'previous settings are returned' );
	T::same( array( 'Card x "đẹp"', '_initial' ), array( $second['changes'][0]['previous_name'], $second['changes'][0]['previous_default'] ), 'and the previous name and default' );
	$undo = et_get_option( 'builder_presets_history_item_' . ( $history->get_global_history_index() - 1 ), false, '', false, false, '', '', true );
	T::same( Divi4_MCP\Site_Styles::version( $before ), Divi4_MCP\Site_Styles::version( $undo->settings ), 'one step back in the builder\'s history is the state before' );
	T::ok( null !== ( $change( array( 'module' => 'et_pb_section_fullwidth', 'name' => 'Wide', 'settings' => array( 'background_color' => '#fff' ) ) )['changes'][0]['preset_id'] ?? null ), 'variants have presets of their own' );
	$list = $presets( array( 'module' => 'et_pb_blurb' ) );
	T::same( array( 1, '40px' ), array( count( $list['modules'] ), end( $list['modules'][0]['presets'] )['settings']->header_font_size ), 'one module is listed with settings' );
	T::ok( isset( $presets()['modules'][0]['presets'][0]['settings_count'] ), 'all modules are listed without settings' );
	$refuse = static function ( array $settings, string $why, string $what ) use ( $change, $preset ): void {
		T::refused( $change( array( 'module' => 'et_pb_blurb', 'preset_id' => $preset, 'settings' => $settings ) ), $why, $what );
	};
	$css = $change( array( 'module' => 'et_pb_image', 'name' => 'Rounded', 'settings' => array( 'custom_css_main_element' => "border-radius:20px;overflow:hidden \n", 'custom_css_main_element__hover' => 'opacity:0.9;', 'custom_css_main_element_tablet' => 'opacity:1', 'custom_css_main_element_last_edited' => 'on|desktop', 'custom_css_after' => '', 'custom_css_free_form' => 'selector img{opacity:1}' ) ) );
	$img = $css['changes'][0]['preset_id'] ?? '';
	$got = array_diff_key( (array) ( $stored()->et_pb_image->presets->$img->settings ?? array() ), array( 'global_colors_info' => 1 ) );
	T::same( array( 'custom_css_main_element' => 'border-radius:20px;overflow:hidden;', 'custom_css_main_element__hover' => 'opacity:0.9;', 'custom_css_main_element_tablet' => 'opacity:1;', 'custom_css_main_element_last_edited' => 'on|desktop', 'custom_css_after' => '', 'custom_css_free_form' => 'selector img{opacity:1}' ), $got, 'CSS declarations end with a semicolon, and only those', $css );
	$was = $presets()['version'];
	$refuse( array( 'nope' => '1' ), 'no setting', 'an unknown setting is refused' );
	$refuse( array( 'nope_tablet' => '1' ), 'no setting', 'an unknown responsive setting is refused' );
	$refuse( array( 'global_colors_info' => '{}' ), 'no setting', 'Divi\'s own index cannot be set' );
	$refuse( array( '_builder_version' => '1' ), 'no setting', 'internal settings cannot be set' );
	$refuse( array( 'title' => 'x' ), 'content', 'content stays out of presets' );
	$refuse( array( 'custom_css_main_element' => 'x:1</style><script>' ), 'character', 'markup is refused' );
	T::role_off( 'administrator', 'custom_css_settings' );
	$refuse( array( 'custom_css_main_element' => 'color:red' ), 'Advanced Settings', 'Role Editor: custom CSS' );
	T::roles_back();
	$refuse( array( 'background_color' => 'red' ), 'takes a color', 'a bad color is refused' );
	$refuse( array( 'background_color' => 'gcid-none' ), 'no active global color', 'an unknown global color is refused' );
	$refuse( array( 'header_font_size' => 'big' ), 'number', 'a bad size is refused' );
	$refuse( array( 'use_icon' => 'yes' ), 'on or off', 'a bad switch is refused' );
	T::refused( $change( array( 'module' => 'et_pb_nope', 'name' => 'x' ) ), 'no Divi module', 'an unknown module is refused' );
	T::refused( $change( array( 'module' => 'et_pb_blurb' ) ), 'needs a name', 'a new preset needs a name' );
	T::refused( $change( array( 'module' => 'et_pb_blurb', 'preset_id' => 'nope' ) ), 'no preset', 'an unknown preset is refused' );
	T::refused( T::run( 'update-presets', array( 'version' => $first, 'changes' => array( $new ) ) ), 'changed since', 'a stale version is refused for presets' );
	T::refused( T::run( 'update-presets', array( 'version' => $was, 'changes' => array( $new, array( 'module' => 'et_pb_nope', 'name' => 'x' ) ) ) ), 'no Divi module', 'one bad change refuses all' );
	T::same( $was, $presets()['version'], 'and nothing is stored' );

	// Using them on a page.
	$b    = '_builder_version="4.27.9"';
	$text = '[et_pb_text ' . $b . ' _module_preset="default" global_colors_info="{}" background_color="#000000"]"x" \\ %22 _module_preset="default"[/et_pb_text]';
	$page = "[et_pb_section fb_built=\"1\" fullwidth=\"off\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b]{$text}[et_pb_blurb title=\"a > b\" $b][/et_pb_blurb][/et_pb_column][/et_pb_row][/et_pb_section]";
	$post = T::post( $page );
	$use  = static function ( array ...$elements ) use ( $post ) {
		return T::run( 'style-elements', array( 'post_id' => $post, 'version' => T::version( $post ), 'elements' => $elements ) );
	};
	$reply = $use( array( 'address' => '0.0.0.0', 'global_colors' => array( 'background_color' => $id ) ), array( 'address' => '0.0.0.1', 'preset_id' => $preset ) );
	$json  = '{%22' . $id . '%22:%91%22background_color%22%93}';
	T::same( strtr( $page, array( 'preset="default" global_colors_info="{}" background_color="#000000"]' => "preset=\"default\" global_colors_info=\"$json\" background_color=\"$id\"]", 'title="a > b" ' . $b . ']' => 'title="a > b" ' . $b . ' _module_preset="' . $preset . '"]' ) ), T::content( $post ), 'only the attributes asked for change', $reply );
	T::same( $page, get_post( $reply['restore_revision_id'] ?? 0 )->post_content ?? null, 'the page can be restored' );
	T::refused( $use( array( 'address' => '0.0.0.0', 'preset_id' => $preset ) ), 'has no preset', 'a preset of another module is refused' );
	T::refused( $use( array( 'address' => '0.0.0.0', 'global_colors' => array( 'text_font_size' => $id ) ) ), 'not a color field', 'only color fields take a global color' );
	T::refused( $use( array( 'address' => '0.0.0.0', 'global_colors' => array( 'background_color' => '#fff' ) ) ), 'no active global color', 'only global colors are taken' );
	T::refused( $use( array( 'address' => '0.0.0.0' ) ), 'send preset_id', 'an empty change is refused' );
	T::refused( $use( array( 'address' => '0.0.0.1', 'preset_id' => 'default' ), array( 'address' => '0.0.0.1', 'preset_id' => 'default' ) ), 'twice', 'an element is listed once' );

	// IDs that links such as #contact lead to.
	$was   = T::content( $post );
	$reply = $use( array( 'address' => '0', 'css_id' => 'contact' ), array( 'address' => '0.0.0.1', 'css_id' => 'card_1' ) );
	T::same( strtr( $was, array( "fullwidth=\"off\" $b]" => "fullwidth=\"off\" $b module_id=\"contact\"]", ' _module_preset="' . $preset . '"]' => ' _module_preset="' . $preset . '" module_id="card_1"]' ) ), T::content( $post ), 'sections and modules get an ID', $reply );
	T::ok( false !== strpos( do_shortcode( T::content( $post ) ), 'id="contact"' ), 'which Divi puts on the page' );
	T::refused( $use( array( 'address' => '0.0', 'css_id' => 'contact' ) ), 'element 0 has', 'an ID is used once on a page' );
	T::refused( $use( array( 'address' => '0.0', 'css_id' => 'new' ), array( 'address' => '0.0.0', 'css_id' => 'new' ) ), 'element 0.0.0 has', 'also within one call' );
	T::same( true, $use( array( 'address' => '0', 'css_id' => "contact\n" ) )['saved'] ?? null, 'an element keeps its own ID' );
	T::ok( false !== strpos( T::content( $post ), 'module_id="contact"]' ), 'which is stored without a line break' );
	T::same( true, $use( array( 'address' => '0', 'css_id' => 'card_1' ), array( 'address' => '0.0.0.1', 'css_id' => 'contact' ) )['saved'] ?? null, 'two elements can swap IDs' );
	T::same( true, $use( array( 'address' => '0', 'css_id' => '' ), array( 'address' => '0.0', 'css_id' => 'card_1' ) )['saved'] ?? null, 'an ID can be removed and used elsewhere' );
	foreach ( array( '#contact', 'a b', '1st', 'x"]' ) as $bad ) {
		T::ok( is_wp_error( $use( array( 'address' => '0', 'css_id' => $bad ) ) ), "\"$bad\" is not an ID" );
	}
	$tabs = T::post( "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b][et_pb_tabs $b][et_pb_tab title=\"x\" $b]x[/et_pb_tab][/et_pb_tabs][/et_pb_column][/et_pb_row][/et_pb_section]" );
	T::refused( T::run( 'style-elements', array( 'post_id' => $tabs, 'version' => T::version( $tabs ), 'elements' => array( array( 'address' => '0.0.0.0.0', 'css_id' => 'tab' ) ) ) ), 'cannot have an ID', 'items without an ID field are refused' );
	T::role_off( 'administrator', 'custom_css_settings' );
	T::refused( $use( array( 'address' => '0', 'css_id' => 'other' ) ), 'Advanced Settings', 'Role Editor: IDs' );
	T::roles_back();

	// Someone has a page open in the builder: it would save its own copy of all styles.
	$editor = T::user( 'editor' );
	update_post_meta( $post, '_edit_lock', ( time() + 5000 ) . ':' . $editor );
	T::refused( $change( $new ), 'divi4-mcp test', 'presets wait until the open page is closed, and it is named' );
	T::refused( $try( array( 'color' => '#123456' ) ), 'open in an editor', 'colors wait too' );
	T::ok( ! empty( $change( $new, array( 'dry_run' => true ) )['warnings'] ), 'a dry run warns instead' );
	delete_post_meta( $post, '_edit_lock' );
	update_post_meta( T::post( 'plain', array( 'post_status' => 'publish' ) ), '_edit_lock', ( time() + 5000 ) . ':' . $editor );
	delete_post_meta( end( T::$posts ), '_et_pb_use_builder' );
	T::same( true, $try( array( 'color' => '#123456' ) )['saved'] ?? null, 'pages without Divi do not matter' );

	// Divi's builders mark what they have open, which WordPress only does for its own editor.
	remove_filter( 'wp_check_post_lock_window', $window );
	$lock = static function ( int $id ): int {
		return (int) ( explode( ':', (string) get_post_meta( $id, '_edit_lock', true ) )[1] ?? 0 );
	};
	apply_filters( 'heartbeat_received', array(), array( 'et' => array( 'post_id' => (string) $post ) ), 'front' );
	T::same( $admin, $lock( $post ), 'a heartbeat of the Visual Builder marks its page as open' );
	T::refused( T::run( 'add-section', array( 'post_id' => $post, 'version' => T::version( $post ), 'sections' => array( array() ) ) ), 'open in the editor', 'so a layout edit waits' );
	wp_set_current_user( $editor );
	apply_filters( 'heartbeat_received', array(), array( 'et' => array( 'post_id' => (string) $post ) ), 'front' );
	T::same( $admin, $lock( $post ), 'the mark of someone else is not taken over' );
	delete_post_meta( $post, '_edit_lock' );
	wp_set_current_user( T::user( 'subscriber' ) );
	apply_filters( 'heartbeat_received', array(), array( 'et' => array( 'post_id' => (string) $post ) ), 'front' );
	T::same( 0, $lock( $post ), 'an account that cannot edit the page leaves no mark' );
	wp_set_current_user( $admin );
	add_filter( 'wp_check_post_lock_window', $window );

	// Two changes at once.
	$lock = Divi4_MCP\Bridge::lock( 0 );
	T::refused( $try( array( 'color' => '#123456' ) ), 'being saved', 'two changes do not overlap' );
	Divi4_MCP\Bridge::unlock( 0, $lock );

	// Accounts.
	wp_set_current_user( $editor );
	T::ok( isset( $colors()['colors'] ) && isset( $presets()['modules'] ), 'an editor can read styles' );
	T::ok( is_wp_error( $try( array( 'color' => '#123456' ) ) ), 'an editor cannot change colors' );
	T::ok( is_wp_error( $change( $new ) ), 'an editor cannot change presets' );
	T::same( true, $use( array( 'address' => '0.0.0.1', 'preset_id' => 'default' ) )['saved'] ?? null, 'an editor can use them on a page' );
	T::role_off( 'editor', 'add_module' );
	T::same( true, $use( array( 'address' => '0.0.0.1', 'preset_id' => 'default' ) )['saved'] ?? null, 'which needs no right to add elements' );
	T::role_off( 'editor', 'edit_colors' );
	T::refused( $use( array( 'address' => '0.0.0.0', 'global_colors' => array( 'background_color' => $id ) ) ), 'Edit Colors', 'Role Editor: colors' );
	T::roles_back();
	wp_set_current_user( $admin );
	remove_filter( 'wp_check_post_lock_window', $window );
};
