<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	T::keep_options();
	$window = static function (): int {
		return -1000;
	};
	add_filter( 'wp_check_post_lock_window', $window );
	$colors = static function (): array {
		Divi4_MCP\Site_Styles::forget_loaded();
		return Divi4_MCP\Site_Styles::colors();
	};
	$fresh = static function (): void {
		// Divi reads all presets once in a request.
		$manager  = ET_Builder_Global_Presets_Settings::instance();
		$property = new ReflectionProperty( $manager, '_settings' );
		$property->setAccessible( true );
		Divi4_MCP\Site_Styles::forget_loaded();
		$property->setValue( $manager, Divi4_MCP\Site_Styles::presets() );
	};
	$b    = '_builder_version="4.27.9"';
	$gcid = 'gcid-' . wp_generate_uuid4();
	$pid  = wp_generate_uuid4();
	$now  = Divi4_MCP\Site_Styles::colors();

	$now[ $gcid ] = array( 'color' => '#a1b2c3', 'active' => 'yes' );
	Divi4_MCP\Site_Styles::save_colors( $now );
	$presets = Divi4_MCP\Preset_Items::copy( Divi4_MCP\Site_Styles::presets() );
	foreach ( array( 'et_pb_text', 'et_pb_button', 'et_pb_section' ) as $module ) {
		$presets->$module = $presets->$module ?? ET_Builder_Global_Presets_Settings::generate_module_initial_presets_structure( $module, ET_Builder_Element::get_modules() );
	}
	$look = (object) array( 'name' => 'Lead ' . $pid, 'created' => 1, 'updated' => 1, 'version' => '4.27.9', 'settings' => (object) array( 'text_font_size' => '21px', 'text_text_color' => $gcid, 'global_colors_info' => wp_json_encode( array( $gcid => array( 'text_text_color' ) ) ) ) );

	$presets->et_pb_text->presets->$pid = $look;
	Divi4_MCP\Site_Styles::save_presets( $presets );
	$fresh();

	$info = str_replace( array( '"', '[', ']' ), array( '%22', '%91', '%93' ), wp_json_encode( array( $gcid => array( 'background_color' ) ) ) );
	$page = "[et_pb_section fb_built=\"1\" background_color=\"$gcid\" $b _module_preset=\"default\" global_colors_info=\"$info\"][et_pb_row $b _module_preset=\"default\"][et_pb_column type=\"4_4\" $b _module_preset=\"default\"]"
		. "[et_pb_text $b _module_preset=\"$pid\"]<p>\"nháy\" \\ 🐎 <img src=\"https://images.example.com/a/b.jpg\" /></p>[/et_pb_text][et_pb_image src=\"" . home_url( '/wp-content/own.png' ) . "\" $b _module_preset=\"default\"][/et_pb_image][/et_pb_column][/et_pb_row][/et_pb_section]";
	$id   = T::post( $page );

	// The export is what Divi's own Export button gives.
	$reply  = T::run( 'export-layout', array( 'post_id' => $id ) );
	$layout = is_array( $reply ) ? json_decode( wp_json_encode( $reply['layout'] ), true ) : array();
	T::same( $page, $layout['data'][ $id ] ?? $reply, 'the export has the bytes of the page' );
	T::same( array( 'https://images.example.com/a/b.jpg', home_url( '/wp-content/own.png' ) ), $reply['images'] ?? null, 'and names its images' );
	T::same( array( 'context', 'data', 'presets', 'global_colors', 'images', 'thumbnails' ), array_keys( $layout ), 'it has the parts of an export by Divi, in the same order' );
	T::same( 'et_builder', $layout['context'] ?? null, 'the context of the Visual Builder' );
	T::same( array( 'et_pb_text' => array( 'presets' => array( $pid => array( 'name' => $look->name, 'version' => '4.27.9', 'settings' => (array) $look->settings ) ), 'default' => '_initial' ) ), $layout['presets'] ?? null, 'the preset in use, as Divi writes it' );
	T::same( array( array( $gcid, array( 'color' => '#a1b2c3', 'active' => 'yes' ) ) ), $layout['global_colors'] ?? null, 'the color in use, as Divi writes it' );
	$plain = T::run( 'export-layout', array( 'post_id' => T::post( "[et_pb_section fb_built=\"1\" $b][/et_pb_section]" ) ) );
	T::same( array( '', '' ), array( $plain['layout']['presets'] ?? null, $plain['layout']['global_colors'] ?? null ), 'an empty text stands for none, as Divi writes it' );

	$import = static function ( array $layout, array $more = array() ) {
		$reply = T::run( 'import-layout', $more + array( 'layout' => $layout, 'name' => 'Imported \\ "test"' ) );
		if ( is_array( $reply ) && $reply['item_id'] ) {
			T::$posts[] = $reply['item_id'];
		}
		return $reply;
	};

	// Back on the same site nothing new is needed.
	$before = array( Divi4_MCP\Site_Styles::version( $colors() ), Divi4_MCP\Site_Styles::version( Divi4_MCP\Site_Styles::presets() ) );
	$dry    = $import( $layout, array( 'dry_run' => true ) );
	T::same( array( false, null, 'layout' ), array( $dry['saved'] ?? $dry, $dry['item_id'] ?? null, $dry['type'] ?? null ), 'a dry run creates no item' );
	$reply = $import( $layout );
	T::same( array( array(), array(), array() ), array( $reply['presets'] ?? $reply, $reply['colors'] ?? null, $reply['change_ids'] ?? null ), 'presets and colors that are here already are used' );
	T::same( $page, T::content( $reply['item_id'] ), 'the item has the bytes of the page' );
	T::same( array( 'https://images.example.com/a/b.jpg' ), $reply['images'], 'images of other sites are listed' );
	T::same( $before, array( Divi4_MCP\Site_Styles::version( $colors() ), Divi4_MCP\Site_Styles::version( Divi4_MCP\Site_Styles::presets() ) ), 'colors and presets of the site are the same' );
	T::same( 'Imported \\ "test"', get_post( $reply['item_id'] )->post_title, 'the name is kept' );

	// A site that uses the same IDs for something else.
	$now[ $gcid ]['color'] = '#ff0000';
	Divi4_MCP\Site_Styles::save_colors( $now );
	$presets = Divi4_MCP\Preset_Items::copy( Divi4_MCP\Site_Styles::presets() );

	$presets->et_pb_text->presets->$pid->settings->text_font_size = '99px';
	Divi4_MCP\Site_Styles::save_presets( $presets );
	$fresh();
	$dry = $import( $layout, array( 'dry_run' => true ) );
	T::same( array( 1, 1 ), array( count( $dry['presets'] ?? array() ), count( $dry['colors'] ?? array() ) ), 'a dry run names the new ones', $dry );
	$reply = $import( $layout );
	T::ok( ! is_wp_error( $reply ), 'imported next to them', $reply );
	$new_color  = $reply['colors'][0]['id'] ?? '';
	$new_preset = $reply['presets'][0]['preset_id'] ?? '';
	$stored     = Divi4_MCP\Site_Styles::presets()->et_pb_text->presets;
	T::same( array( '#ff0000', '#a1b2c3' ), array( $colors()[ $gcid ]['color'], $colors()[ $new_color ]['color'] ?? null ), 'the color of the site stays, the other one is new' );
	T::same( array( '99px', '21px', $new_color ), array( $stored->$pid->settings->text_font_size, $stored->$new_preset->settings->text_font_size ?? null, $stored->$new_preset->settings->text_text_color ?? null ), 'so do the presets' );
	T::same( str_replace( array( $gcid, $pid ), array( $new_color, $new_preset ), $page ), T::content( $reply['item_id'] ), 'the item uses the new IDs' );
	T::same( array( array(), array() ), array( Divi4_MCP\Site_Styles::setting_refusal( 'et_pb_text', 'text_text_color', $new_color ) ? array( 'x' ) : array(), array_diff( array( 'name', 'created', 'updated', 'version', 'settings' ), array_keys( (array) ( $stored->$new_preset ?? array() ) ) ) ), 'the new preset is complete' );

	// Undone in the order of the reply's advice.
	$item = $reply['item_id'];
	T::refused( T::run( 'undo-site-change', array( 'change_id' => $reply['change_ids'][1] ) ), 'still named', 'a preset in use stays' );
	wp_delete_post( $item, true );
	foreach ( array_reverse( $reply['change_ids'] ) as $change_id ) {
		$undone = T::run( 'undo-site-change', array( 'change_id' => $change_id ) );
		T::ok( ! is_wp_error( $undone ), 'undone', $undone );
	}
	T::same( array( 'no', false ), array( $colors()[ $new_color ]['active'] ?? null, isset( Divi4_MCP\Site_Styles::presets()->et_pb_text->presets->$new_preset ) ), 'nothing of the import is left in use' );

	// A default preset of the other site travels with the elements that follow it.
	$with                                            = $layout;
	$with['presets']['et_pb_button']                 = array( 'default' => 'abc', 'presets' => array( 'abc' => array( 'name' => 'Site default', 'version' => '4.27.9', 'settings' => array( 'button_text_size' => '33px', 'custom_css_main_element' => 'color:red;</style><script>x</script>' ) ), 'unused' => array( 'name' => 'No', 'version' => '4.27.9', 'settings' => array( 'button_text_size' => '1px' ) ) ) );
	$with['data'][ $id ]                             = "[et_pb_button button_text=\"x\" $b global_module=\"77\" saved_tabs=\"all\"][/et_pb_button]";
	$reply                                           = $import( $with );
	$button                                          = $reply['presets'][0]['preset_id'] ?? '';
	T::same( array( 'module', 1, "[et_pb_button button_text=\"x\" $b _module_preset=\"$button\"][/et_pb_button]" ), array( $reply['type'] ?? $reply, count( $reply['presets'] ?? array() ), T::content( (int) ( $reply['item_id'] ?? 0 ) ) ), 'an element with the default preset names it here, and has no link to an item of the other site' );
	T::ok( false === strpos( wp_json_encode( Divi4_MCP\Site_Styles::presets()->et_pb_button->presets->$button ), '<' ), 'code in a preset is taken out as Divi does' );
	T::ok( $button !== (string) ( Divi4_MCP\Site_Styles::presets()->et_pb_button->default ?? '' ), 'the default of this site stays' );
	$again = $import( $with );
	T::same( array(), $again['presets'] ?? $again, 'a second import uses the presets of the first' );

	$library            = $layout;
	$library['context'] = 'et_builder_layouts';
	$library['data']    = array( 5 => array( 'ID' => 5, 'post_title' => 'x', 'post_content' => $page ) );
	T::ok( ! is_wp_error( $import( $library, array( 'dry_run' => true ) ) ), 'an export of the Divi Library screen' );

	// Files that are refused.
	$file = static function ( $content ) use ( $layout ): array {
		return array( 'data' => array( 1 => $content ), 'presets' => '', 'global_colors' => '' ) + $layout;
	};
	T::refused( $import( array( 'context' => 'epanel' ) + $layout ), 'not a layout', 'theme options' );
	T::refused( $import( array( 'data' => array( 1 => 'a', 2 => 'b' ) ) + $layout ), '2 layouts', 'several layouts' );
	T::refused( $import( $file( '' ) ), 'empty', 'an empty layout' );
	T::refused( $import( $file( '<p>x</p>' ) ), 'Divi', 'no Divi layout' );
	T::refused( $import( $file( "[et_pb_column type=\"4_4\" $b][/et_pb_column]" ) ), 'sections, one row', 'a column' );
	T::refused( $import( $file( str_repeat( 'x', 2097152 ) ) ), 'larger', 'a file that is too large' );
	$bad                          = $layout;
	$bad['global_colors'][0][0]   = 'gcid-new-one';
	$bad['global_colors'][0][1]   = array( 'color' => 'red;}body{display:none', 'active' => 'yes' );
	$bad['data'][ $id ]           = str_replace( $gcid, 'gcid-new-one', $page );
	T::refused( $import( $bad ), 'is not a color', 'a color that is none' );
	$code = $import( $file( "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b][et_pb_code $b]<b>x</b>[/et_pb_code][acme_box $b][/acme_box][/et_pb_column][/et_pb_row][/et_pb_section]" ), array( 'dry_run' => true ) );
	T::ok( false !== strpos( implode( ' ', $code['warnings'] ?? array() ), 'holds code' ) && false !== strpos( implode( ' ', $code['warnings'] ?? array() ), 'acme_box' ), 'code and unknown modules are named', $code );

	$risky                                         = $file( "[et_pb_button button_text=\"x\" $b][/et_pb_button]" );
	$risky['presets']                              = array( 'et_pb_button' => array( 'default' => 'abc', 'presets' => array( 'abc' => array( 'name' => 'Risky', 'version' => '4.27.9', 'settings' => array( 'button_url' => 'javascript:x()' ) ) ) ) );
	T::ok( false !== strpos( implode( ' ', $import( $risky, array( 'dry_run' => true ) )['warnings'] ?? array() ), 'holds code' ), 'code in a preset is named, too' );
	$import( $risky );
	$again = $import( $risky, array( 'dry_run' => true ) );
	T::same( array( array(), true ), array( $again['presets'] ?? $again, false !== strpos( implode( ' ', $again['warnings'] ?? array() ), 'holds code' ) ), 'also when the site has the preset already' );

	// Dynamic content and conditions follow the rules of their own tools.
	$bound = static function ( string $source, array $settings ) use ( $b, $file ): array {
		$value = et_builder_serialize_dynamic_content( true, $source, $settings );
		return $file( "[et_pb_text _dynamic_attributes=\"content\" $b]{$value}[/et_pb_text]" );
	};
	$legacy = $file( '[et_pb_heading title="{%22dynamic%22:true,%22content%22:%22post_meta_key%22,%22settings%22:{%22meta_key%22:%22_secret%22}}" _dynamic_attributes="title" ' . $b . '][/et_pb_heading]' );
	$dry    = array( 'dry_run' => true );
	T::refused( $import( $bound( 'post_meta_key', array( 'meta_key' => '_secret' ) ), $dry ), 'keeps hidden', 'a hidden custom field' );
	T::refused( $import( $bound( 'post_meta_key', array( 'meta_key' => '<x>_secret' ) ), $dry ), 'keeps hidden', 'also behind a tag' );
	T::refused( $import( $bound( 'custom_meta__secret', array() ), $dry ), 'keeps hidden', 'also as a source of its own' );
	T::refused( $import( $legacy, $dry ), 'cannot be checked', 'also in the form of old Divi versions' );
	T::ok( ! is_wp_error( $import( $bound( 'post_meta_key', array( 'meta_key' => 'price' ) ), $dry ) ), 'another custom field' );
	T::ok( ! is_wp_error( $import( $bound( 'post_title', array() ), $dry ) ), 'the title' );
	$titled = static function ( string $title, string $more = '' ) use ( $b, $file ): array {
		return $file( "[et_pb_heading title=\"$title\" _dynamic_attributes=\"title\" $more $b][/et_pb_heading]" );
	};
	$old   = '{"dynamic":true,"content":"post_meta_key","settings":{"meta_key":"_secret"}}';
	$coded = et_builder_serialize_dynamic_content( true, 'post_meta_key', array( 'before' => 'xx', 'meta_key' => '_secret' ) );
	foreach ( array(
		'curly quotes'      => str_replace( '"', '&#8220;', $old ),
		'a line break'      => str_replace( array( '"', '_secret' ), array( '%22', "_sec\nret" ), $old ),
		'without the marks' => trim( str_replace( '@ET-DC@', '', $coded ), '@' ),
	) as $form => $title ) {
		T::refused( $import( $titled( $title ), $dry ), 'cannot be checked', "written with $form" );
	}
	T::refused( $import( $titled( substr_replace( et_builder_serialize_dynamic_content( true, 'post_title', array() ), '%', 20, 0 ) ), $dry ), 'cannot be checked', 'a damaged binding' );
	T::refused( $import( $file( "[et_pb_text $b]<p>x {$coded} y</p>[/et_pb_text]" ), $dry ), 'keeps hidden', 'a binding between other text, which Divi fills in excerpts' );
	T::refused( $import( $file( "[et_pb_text $b]<p>x " . substr_replace( $coded, '%', 20, 0 ) . ' y</p>[/et_pb_text]' ), $dry ), 'cannot be checked', 'also a damaged one' );
	T::refused( $import( $titled( 'Plain title' ), $dry ), 'cannot be checked', 'a plain text that is listed as a binding' );
	$bare = base64_encode( '{"dynamic":true,"content":"post_meta_key","settings":{"before":"xxxx","meta_key":"_secret"}}' );
	T::refused( $import( $file( "[et_pb_text _dynamic_attributes=\"content\" $b]" . substr( $bare, 0, 30 ) . "\n" . substr( $bare, 33 ) . '[/et_pb_text]' ), $dry ), 'cannot be checked', 'a binding that a tag of WordPress would complete' );
	$text            = $file( "[et_pb_text content=\"\" _dynamic_attributes=\"content\" _module_preset=\"abc\" $b]Plain title[/et_pb_text]" );
	$text['presets'] = array( 'et_pb_text' => array( 'default' => 'abc', 'presets' => array( 'abc' => array( 'name' => 'Empty', 'version' => '4.27.9' ) ) ) );
	T::refused( $import( $text, $dry ), 'cannot be checked', 'also with a preset that has no settings' );
	$inner = static function ( string $content, array $settings ) use ( $b, $file ): array {
		return $file( "[et_pb_text $b]<p>x " . et_builder_serialize_dynamic_content( true, $content, $settings ) . ' y</p>[/et_pb_text]' );
	};
	foreach ( array(
		'a code that WordPress changes'  => $file( "[et_pb_text $b]<p>@ET-DC@eyJk/150x0/abcd@</p>[/et_pb_text]" ),
		'a code that holds nothing'      => $file( "[et_pb_text $b]<p>@ET-DC@abcd@</p>[/et_pb_text]" ),
		'the old form in a longer text'  => $file( "[et_pb_text $b]<p>x " . str_replace( '"', '&#8220;', $old ) . ' y</p>[/et_pb_text]' ),
		'the old form with escapes'      => $file( "[et_pb_text $b]<p>x " . str_replace( 'dynamic', '\\\\u0064ynamic', $old ) . ' y</p>[/et_pb_text]' ),
		'a tag inside the code'          => $file( "[et_pb_text $b]<p>x " . str_replace( '@ET-DC@', '@ET-<b></b>DC@', $coded ) . ' y</p>[/et_pb_text]' ),
		'a code inside another'          => $inner( 'post_title', array( 'before' => $coded ) ),
		'a name that Divi cleans'        => $inner( 'custom_meta_%41_secret', array() ),
	) as $form => $crafted ) {
		$reply = $import( $crafted, $dry );
		T::ok( is_wp_error( $reply ) && preg_match( '/cannot be checked|keeps hidden/', $reply->get_error_message() ), "refused: $form", $reply );
	}
	T::ok( ! is_wp_error( $reply = $import( $inner( 'post_title', array( 'before' => 'By "me" <b>', 'after' => '' ) ), $dry ) ), 'an open binding between other text', $reply );
	T::ok( ! is_wp_error( $reply = $import( $file( "[et_pb_code $b]<script>x({\"dynamicBullets\":true})</script>[/et_pb_code]" ), $dry ) ), 'a script with JSON', $reply );
	$behind            = $file( "[et_pb_heading title=\"" . et_builder_serialize_dynamic_content( true, 'post_title', array() ) . "\" _dynamic_attributes=\"title\" _module_preset=\"abc\" $b][/et_pb_heading]" );
	$behind['presets'] = array( 'et_pb_heading' => array( 'default' => 'abc', 'presets' => array( 'abc' => array( 'name' => 'Behind', 'version' => '4.27.9', 'settings' => array( 'title' => 'Plain title' ) ) ) ) );
	T::ok( ! is_wp_error( $reply = $import( $behind, $dry ) ), 'a plain text of a preset behind a binding of the element', $reply );
	$through            = $file( "[et_pb_heading _module_preset=\"abc\" $b][/et_pb_heading]" );
	$through['presets'] = array( 'et_pb_heading' => array( 'default' => 'abc', 'presets' => array( 'abc' => array( 'name' => 'Bound', 'version' => '4.27.9', 'settings' => array( '_dynamic_attributes' => 'title', 'title' => $coded ) ) ) ) );
	T::refused( $import( $through, $dry ), 'keeps hidden', 'also in a preset' );
	$shown = $file( "[et_pb_text display_conditions=\"W10=\" $b]<p>x</p>[/et_pb_text]" );
	T::ok( false !== strpos( implode( ' ', $import( $shown, $dry )['warnings'] ?? array() ), 'display conditions' ), 'conditions are named, because they may hold IDs' );
	$when = static function ( array $field ) use ( $b, $file ): array {
		$list = array( array( 'id' => 'x', 'condition' => 'customField', 'conditionSettings' => array( 'selectConditionalMetaField' => base64_encode( wp_json_encode( $field ) ) ), 'operator' => 'OR' ) );
		return $file( '[et_pb_text display_conditions="' . base64_encode( wp_json_encode( $list ) ) . "\" $b]<p>x</p>[/et_pb_text]" );
	};
	$by = array( 'displayRule' => 'isAnyValue', 'selectedFieldName' => 'manualCustomFieldName', 'customFieldName' => 'price', 'selectedFieldValue' => 'manualCustomFieldValue', 'customFieldValue' => '' );
	T::ok( ! is_wp_error( $import( $when( $by ), $dry ) ), 'a condition on a custom field' );
	foreach ( array( 'customFieldName', 'selectedFieldName', 'selectedFieldValue' ) as $place ) {
		T::refused( $import( $when( array( $place => '_secret' ) + $by ), $dry ), 'keeps hidden', "a condition on a hidden custom field: $place" );
	}
	$hidden = $when( array( 'customFieldName' => '_secret' ) + $by );
	$hidden = json_decode( preg_replace( '/(display_conditions=\\\\"[^\\\\]{40})/', '$1%22', wp_json_encode( $hidden ), 1, $changed ), true );
	T::same( 1, $changed, 'a damaged form of it' );
	T::refused( $import( $hidden, $dry ), 'cannot be checked', 'refused: conditions in a damaged form, which Divi reads' );
	wp_set_current_user( T::user( 'editor' ) );
	T::role_off( 'editor', 'read_dynamic_content_custom_fields' );
	T::refused( $import( $when( $by ), $dry ), 'Custom Fields', 'Role Editor: a condition on a custom field' );
	T::refused( $import( $bound( 'post_meta_key', array( 'meta_key' => 'price' ) ), $dry ), 'Custom Fields', 'Role Editor: custom fields' );
	T::roles_back();
	wp_set_current_user( $admin );
	T::role_off( 'administrator', 'custom_css_settings' );
	T::refused( $import( $shown, $dry ), 'Advanced Settings', 'Role Editor: conditions' );
	T::roles_back();

	update_post_meta( $id, '_et_pb_custom_css', 'a{color:red}' );
	T::ok( false !== strpos( implode( ' ', T::run( 'export-layout', array( 'post_id' => $id ) )['warnings'] ?? array() ), 'custom CSS' ), 'the export says that the CSS of the page is not in it' );

	// Permissions.
	T::role_off( 'administrator', 'portability' );
	T::refused( T::run( 'export-layout', array( 'post_id' => $id ) ), 'Portability', 'Role Editor: export' );
	T::refused( $import( $layout ), 'Portability', 'Role Editor: import' );
	T::roles_back();
	wp_set_current_user( T::user( 'editor' ) );
	T::refused( $import( array( 'presets' => array( 'et_pb_text' => array( 'default' => 'q', 'presets' => array( $pid => array( 'name' => 'Q', 'version' => '4.27.9', 'settings' => array( 'text_font_size' => '3px' ) ) ) ) ) ) + $file( "[et_pb_text $b _module_preset=\"$pid\"]<p>x</p>[/et_pb_text]" ) ), 'Administrator', 'an Editor cannot bring new presets' );
	T::ok( ! is_wp_error( $import( $file( "[et_pb_text $b]<p>x</p>[/et_pb_text]" ) ) ), 'but a layout that needs none' );
	wp_set_current_user( T::user( 'author' ) );
	T::ok( is_wp_error( $import( $file( "[et_pb_text $b]<script>x</script>[/et_pb_text]" ) ) ), 'an account that may not post scripts cannot import them' );
	wp_set_current_user( T::user( 'subscriber' ) );
	T::ok( is_wp_error( $import( $layout ) ) && is_wp_error( T::run( 'export-layout', array( 'post_id' => $id ) ) ), 'a Subscriber may do neither' );
	wp_set_current_user( $admin );
	remove_filter( 'wp_check_post_lock_window', $window );
};
