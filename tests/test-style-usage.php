<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	T::keep_options();
	$window = static function (): int {
		return -1000;
	};
	add_filter( 'wp_check_post_lock_window', $window );

	$add_color = static function ( string $color ): string {
		$reply = T::run( 'update-global-colors', array( 'version' => T::run( 'list-global-colors', array() )['version'], 'colors' => array( array( 'color' => $color ) ) ) );
		return (string) $reply['changes'][0]['id'];
	};
	$add_preset = static function ( string $module, array $settings, bool $default = false ): string {
		$reply = T::run( 'update-presets', array( 'version' => T::run( 'list-presets', array() )['version'], 'changes' => array( array( 'module' => $module, 'name' => 'Usage test', 'settings' => $settings, 'make_default' => $default ) ) ) );
		return (string) $reply['changes'][0]['preset_id'];
	};
	// Reads every part and returns the places made by this test, as post ID => counts.
	$inspect = static function ( array $input ): array {
		$found = array( 'places' => array(), 'hidden' => array( 'places' => 0, 'elements' => 0 ), 'parts' => 0 );
		$next  = null;
		do {
			$reply = T::run( 'inspect-styles', $input + ( null === $next ? array() : array( 'cursor' => $next ) ) );
			if ( is_wp_error( $reply ) ) {
				throw new Exception( $reply->get_error_message() );
			}
			++$found['parts'];
			foreach ( $reply['places'] ?? array() as $place ) {
				if ( in_array( $place['post_id'], T::$posts, true ) ) {
					$found['places'][ $place['post_id'] ] = $place;
				}
			}
			$found['hidden']['places']   += $reply['hidden']['places'] ?? 0;
			$found['hidden']['elements'] += $reply['hidden']['elements'] ?? 0;
			$found['last']                = $reply;
			$next                         = $reply['next_cursor'];
		} while ( ! $reply['done'] );
		return $found;
	};
	$count = static function ( array $found, string $indirect ): array {
		$list = array();
		foreach ( $found['places'] as $id => $place ) {
			$list[ $id ] = array( $place['elements'], $place[ $indirect ], $place['through_global_items'] );
		}
		return $list;
	};

	$color    = $add_color( '#112233' );
	$other    = $add_color( '#445566' );
	$chosen   = $add_preset( 'et_pb_blurb', array( 'background_color' => $color ) );
	$standard = $add_preset( 'et_pb_blurb', array( 'header_text_color' => $other ), true );
	$wide     = $add_preset( 'et_pb_section_fullwidth', array( 'background_color' => $other ) );

	$b     = '_builder_version="4.27.9"';
	$blurb = static function ( string $atts ) use ( $b ): string {
		return "[et_pb_blurb title=\"x\" $atts $b][/et_pb_blurb]";
	};
	$page  = static function ( string $modules ) use ( $b ): string {
		return "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b]{$modules}[/et_pb_column][/et_pb_row][/et_pb_section]";
	};

	// Six blurbs: two choose the preset, four follow the default, one of them because its preset is gone.
	$first = T::post(
		$page(
			$blurb( "_module_preset=\"$chosen\"" )
			. $blurb( "_module_preset=\"$chosen\" background_color=\"#ffffff\"" )
			. $blurb( '' )
			. $blurb( '_module_preset="default"' )
			. $blurb( '_module_preset="11111111-2222-4333-8444-555555555555"' )
			. $blurb( "header_text_color=\"$color\" global_colors_info=\"{%22$other%22:%91%22old%22%93}\"" )
			. "[et_pb_text $b background_color_gradient_stops=\"$color 0%|#ffffff 100%\"]<p>$other</p>[/et_pb_text]"
		),
		array( 'post_status' => 'publish' )
	);
	$second = T::post( $page( "[et_pb_text $b]plain[/et_pb_text]" ) . "[et_pb_section fb_built=\"1\" fullwidth=\"on\" _module_preset=\"$wide\" $b][/et_pb_section]" );
	$binned = T::post( $page( $blurb( "_module_preset=\"$chosen\"" ) ), array( 'post_status' => 'trash' ) );

	$found = $inspect( array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen ) );
	T::same( array( $first => array( 2, 0, 0 ) ), $count( $found, 'by_default' ), 'elements that choose a preset are counted, and not those in the trash' );
	T::same( array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen, 'name' => 'Usage test', 'default' => false ), $found['last']['preset'], 'the preset is named' );
	$found = $inspect( array( 'module' => 'et_pb_blurb', 'preset_id' => $standard ) );
	T::same( array( 4, 4, 0 ), $count( $found, 'by_default' )[ $first ] ?? null, 'elements without a preset, or with one that is gone, follow the default' );
	T::same( array( 'divi4-mcp test', 'page', 'publish' ), array( $found['places'][ $first ]['title'], $found['places'][ $first ]['type'], $found['places'][ $first ]['status'] ), 'a place is named' );
	T::same( array( $second => array( 1, 0, 0 ) ), $count( $inspect( array( 'module' => 'et_pb_section_fullwidth', 'preset_id' => $wide ) ), 'by_default' ), 'variants of a module are told apart' );
	T::ok( ! isset( $inspect( array( 'module' => 'et_pb_section', 'preset_id' => '_initial' ) )['places'][0] ), 'the first preset can be asked for before Divi stores it' );

	$found = $inspect( array( 'color_id' => $color ) );
	T::same( array( 3, 1, 0 ), $count( $found, 'through_presets' )[ $first ] ?? null, 'a color counts in settings, gradients and presets, unless the element sets its own', $found );
	T::same( array( $chosen ), array_column( $found['last']['presets'], 'preset_id' ), 'presets that hold the color are listed' );
	$found = $inspect( array( 'color_id' => $other ) );
	T::same( array( 3, 3, 0 ), $count( $found, 'through_presets' )[ $first ] ?? null, 'text and Divi\'s index of colors do not count' );
	T::same( array( 1, 1, 0 ), $count( $found, 'through_presets' )[ $second ] ?? null, 'nor does a page without them' );

	// A page shows a global item as the Library holds it, not its own old copy.
	$global = T::post( $blurb( "_module_preset=\"$chosen\"" ), array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish' ) );
	wp_set_object_terms( $global, 'global', 'scope' );
	wp_set_object_terms( $global, 'module', 'layout_type' );
	update_post_meta( $global, '_et_pb_excluded_global_options', '[]' );
	$linked = T::post( $page( $blurb( "global_module=\"$global\" background_color=\"$other\" _module_preset=\"$chosen\"" ) . $blurb( "global_module=\"$global\"" ) ) );
	$counts = $count( $inspect( array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen ) ), 'by_default' );
	T::same( array( array( 1, 0, 0 ), array( 1, 0, 1 ) ), array( $counts[ $global ] ?? null, $counts[ $linked ] ?? null ), 'a global item is listed, and a page where the module names the preset itself, which is what Divi shows' );
	update_post_meta( $global, '_et_pb_excluded_global_options', '["_module_preset"]' );
	$counts = $count( $inspect( array( 'module' => 'et_pb_blurb', 'preset_id' => $standard ) ), 'by_default' );
	T::same( array( 1, 1, 1 ), $counts[ $linked ] ?? null, 'settings kept separate on each page count as the page holds them' );
	wp_update_post( array( 'ID' => $global, 'post_status' => 'draft' ) );
	$counts = $count( $inspect( array( 'color_id' => $other ) ), 'through_presets' );
	T::same( array( 2, 1, 0 ), $counts[ $linked ] ?? null, 'without the item, Divi shows the copy on the page' );
	wp_update_post( array( 'ID' => $global, 'post_status' => 'publish', 'post_content' => wp_slash( "[et_pb_blurb $b background_color=\"#123456\"][/et_pb_blurb]" ) ) );
	update_post_meta( $global, '_et_pb_excluded_global_options', '[]' );
	T::same( array( 2, 1 ), array_slice( $count( $inspect( array( 'color_id' => $other ) ), 'through_presets' )[ $linked ] ?? array(), 0, 2 ), 'a last setting of the item that Divi does not read leaves the color of the page' );
	$self = T::post( '', array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish' ) );
	wp_update_post( wp_slash( array( 'ID' => $self, 'post_content' => $page( $blurb( "global_module=\"$self\" _module_preset=\"$chosen\"" ) ) ) ) );
	T::ok( isset( $inspect( array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen ) )['last']['done'] ), 'an item that links to itself ends' );

	// Divi takes separate settings of a global row from the page as well, but never its columns.
	$row = static function ( string $atts, string $module ) use ( $b ): string {
		return "[et_pb_row $atts $b][et_pb_column type=\"4_4\" $b]{$module}[/et_pb_column][/et_pb_row]";
	};
	$held = T::post( $row( 'background_color="#111111"', $blurb( '' ) ), array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish' ) );
	wp_set_object_terms( $held, 'global', 'scope' );
	wp_set_object_terms( $held, 'row', 'layout_type' );
	$shown = T::post( "[et_pb_section fb_built=\"1\" $b]" . $row( "global_module=\"$held\" background_color=\"$color\"", $blurb( "background_color=\"$color\"" ) ) . '[/et_pb_section]' );
	T::ok( ! isset( $inspect( array( 'color_id' => $color ) )['places'][ $shown ] ), 'a page shows a global row as the Library holds it' );
	update_post_meta( $held, '_et_pb_excluded_global_options', '["background_color","et_pb_content_field"]' );
	T::same( array( 1, 0, 1 ), $count( $inspect( array( 'color_id' => $color ) ), 'through_presets' )[ $shown ] ?? null, 'except the settings kept separate' );

	// Divi replaces the ID of a color only in settings with "color" in their name.
	$named = T::post( $page( "[et_pb_text $b admin_label=\"$color\"]x[/et_pb_text]" ) );
	T::ok( ! isset( $inspect( array( 'color_id' => $color ) )['places'][ $named ] ), 'an ID in another setting is no use of the color' );

	// Totals.
	$all  = T::run( 'inspect-styles', array() );
	$rows = array_column( $all['presets'], null, 'preset_id' );
	$tint = array_column( $all['colors'], null, 'id' );
	$sum  = $inspect( array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen ) )['last'];
	T::same( array( true, count( $sum['places'] ), array_sum( array_column( $sum['places'], 'elements' ) ) ), array( $all['done'], $rows[ $chosen ]['places'], $rows[ $chosen ]['elements'] ), 'the overview agrees with the list of a preset' );
	$sum = $inspect( array( 'color_id' => $color ) )['last'];
	T::same( array( 1, count( $sum['places'] ), array_sum( array_column( $sum['places'], 'elements' ) ), array_sum( array_column( $sum['places'], 'through_presets' ) ) ), array( $tint[ $color ]['presets'], $tint[ $color ]['places'], $tint[ $color ]['elements'], $tint[ $color ]['through_presets'] ), 'and with the list of a color' );
	$gone = 'gcid-00000000-0000-4000-8000-000000000000';
	T::post( $page( "[et_pb_text $b background_color=\"$gone\"]x[/et_pb_text]" ) );
	$row = array_column( T::run( 'inspect-styles', array() )['colors'], null, 'id' )[ $gone ] ?? array( 'color' => 'missing' );
	T::same( array( null, 1 ), array( $row['color'], count( $inspect( array( 'color_id' => $gone ) )['places'] ) ), 'colors that are gone but still named are found' );

	// Theme Builder layouts, with a Theme Builder of this test's own.
	$builder    = wp_insert_post( array( 'post_type' => 'et_theme_builder', 'post_status' => 'publish', 'post_title' => 'divi4-mcp test', 'post_date' => gmdate( 'Y-m-d H:i:s', time() + 60 ) ) );
	T::$posts[] = $builder;
	wp_publish_post( $builder );
	$layouts = array();
	foreach ( array( 'et_header_layout', 'et_footer_layout' ) as $type ) {
		$layouts[]  = et_theme_builder_insert_layout( array( 'post_type' => $type, 'post_title' => 'divi4-mcp test', 'post_content' => wp_slash( $page( $blurb( "_module_preset=\"$chosen\"" ) ) ) ) );
		T::$posts[] = end( $layouts );
	}
	$template   = et_theme_builder_store_template( $builder, array( 'title' => 'Default', 'default' => '1', 'enabled' => '1', 'layouts' => array( 'header' => array( 'id' => $layouts[0], 'enabled' => true ) ) ), true );
	T::$posts[] = $template;
	add_post_meta( $builder, '_et_template', $template );
	$places = $inspect( array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen ) )['places'];
	T::same( array( array( $template ), array() ), array( array_column( $places[ $layouts[0] ]['templates'] ?? array(), 'template_id' ), $places[ $layouts[1] ]['templates'] ?? null ), 'a layout names the templates that show it' );

	// Parts.
	for ( $i = 0; $i < Divi4_MCP\Style_Usage::PLACES; $i++ ) {
		T::post( $page( $blurb( "_module_preset=\"$chosen\"" ) ) );
	}
	$start = T::run( 'inspect-styles', array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen ) );
	T::same( array( false, Divi4_MCP\Style_Usage::PLACES ), array( $start['done'], count( $start['places'] ) ), 'a long list comes in parts' );
	T::refused( T::run( 'inspect-styles', array( 'color_id' => $color, 'cursor' => $start['next_cursor'] ) ), 'another color or preset', 'a cursor of another question is refused' );
	$found = $inspect( array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen ) );
	T::same( array( 2, true ), array( $found['parts'], count( $found['places'] ) > Divi4_MCP\Style_Usage::PLACES ), 'which together hold every place once' );
	$add_color( '#010203' );
	T::refused( T::run( 'inspect-styles', array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen, 'cursor' => $start['next_cursor'] ) ), 'Start again', 'parts read before and after a change of styles are not mixed' );

	// What could not be read is never taken for "not used".
	$broken = static function ( string $query ): string {
		return false !== strpos( $query, "post_type <> 'revision'" ) ? 'SELECT missing_column FROM missing_table' : $query;
	};
	$GLOBALS['wpdb']->suppress_errors( true );
	add_filter( 'query', $broken );
	$reply = T::run( 'inspect-styles', array() );
	remove_filter( 'query', $broken );
	$GLOBALS['wpdb']->suppress_errors( false );
	T::refused( $reply, 'database', 'a failed query is not the end of the list' );

	// Divi has two color settings for a whole page, outside its content.
	$tint     = $add_color( '#667788' );
	$settings = T::post( $page( $blurb( '' ) ), array( 'post_status' => 'publish' ) );
	update_post_meta( $settings, '_et_pb_section_background_color', $tint );
	$found = $inspect( array( 'color_id' => $tint ) );
	T::same( array( 0, 1 ), array( $found['places'][ $settings ]['elements'] ?? null, $found['places'][ $settings ]['page_settings'] ?? null ), 'a color in the page settings is a use', $found );
	update_post_meta( $settings, '_et_pb_content_area_background_color', $tint );
	T::same( 2, $inspect( array( 'color_id' => $tint ) )['places'][ $settings ]['page_settings'] ?? null, 'both settings count' );
	$totals = array( 0, 0 );
	$next   = null;
	do {
		$part = T::run( 'inspect-styles', null === $next ? array() : array( 'cursor' => $next ) );
		$row  = array_column( $part['colors'], null, 'id' )[ $tint ];
		$totals[0] += $row['places'];
		$totals[1] += $row['page_settings'] ?? 0;
		$next       = $part['next_cursor'];
	} while ( ! $part['done'] );
	T::same( array( 1, 2 ), $totals, 'the overview counts them too' );
	$plain = T::post( 'Text without a layout', array( 'post_status' => 'publish' ) );
	update_post_meta( $plain, '_et_pb_section_background_color', $tint );
	T::same( 1, $inspect( array( 'color_id' => $tint ) )['places'][ $plain ]['page_settings'] ?? null, 'also on a page without a layout' );

	// PHP gives up on a section beyond this limit, and the parser then returns it as text.
	$large = T::post( $page( str_repeat( $blurb( '' ), 600 ) ), array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish' ) );
	$users = array( T::post( $page( $blurb( "global_module=\"$large\"" ) ) ), T::post( $page( $blurb( "global_module=\"$large\"" ) ) ) );
	$limit = ini_set( 'pcre.backtrack_limit', '1000' );
	$reply = array();
	$next  = null;
	do {
		$part  = T::run( 'inspect-styles', array( 'color_id' => $gone ) + ( null === $next ? array() : array( 'cursor' => $next ) ) );
		$next  = $part['next_cursor'] ?? null;
		$reply = array_merge( $reply, $part['unread_ids'] ?? array() );
	} while ( null !== $next );
	ini_set( 'pcre.backtrack_limit', $limit );
	T::same( $users, array_values( array_intersect( $users, $reply ) ), 'every page with a global item that cannot be read is reported', $part );
	T::same( 0, T::run( 'inspect-styles', array( 'color_id' => $gone ) )['layouts_unread'], 'and none once it can be read' );
	$escaped = T::post( $page( "[et_pb_text $b background_color=\"$gone\"]Write [[et_pb_text]] in a post.[/et_pb_text]" ) );
	T::same( array( 1, 0 ), array( $inspect( array( 'color_id' => $gone ) )['places'][ $escaped ]['elements'] ?? null, T::run( 'inspect-styles', array( 'color_id' => $gone ) )['layouts_unread'] ), 'a shortcode shown as text is only text' );
	wp_delete_post( $escaped, true );

	// Who sees what.
	wp_set_current_user( T::user( 'author' ) );
	$own    = T::post( $page( $blurb( "_module_preset=\"$wide\"" ) . "[et_pb_text $b background_color=\"$gone\"]x[/et_pb_text]" ), array( 'post_type' => 'post' ) );
	$reply  = $inspect( array( 'color_id' => $gone ) );
	T::same( array( array( $own ), array( 'places' => 1, 'elements' => 1 ) ), array( array_keys( $reply['places'] ), $reply['hidden'] ), 'posts of others are counted, not named' );
	T::ok( false === strpos( (string) wp_json_encode( $reply['last']['places'] ), '"type":"page"' ), 'and nothing else of them is told' );
	wp_set_current_user( T::user( 'editor' ) );
	$reply = $inspect( array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen ) );
	T::same( array( true, false, false, 2 ), array( isset( $reply['places'][ $first ] ), isset( $reply['places'][ $layouts[0] ] ), isset( $reply['places'][ $layouts[1] ] ), $reply['hidden']['places'] ), 'an editor sees pages, and Theme Builder layouts only as a number', $reply['hidden'] );
	T::ok( false === strpos( (string) wp_json_encode( $reply['last'] ), '"templates"' ), 'and no template' );
	wp_set_current_user( T::user( 'subscriber' ) );
	T::ok( is_wp_error( T::run( 'inspect-styles', array() ) ), 'a subscriber is refused' );
	wp_set_current_user( $admin );
	T::role_off( 'administrator', 'divi_library' );
	$reply = $inspect( array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen ) );
	T::ok( ! isset( $reply['places'][ $self ] ) && $reply['hidden']['places'] >= 1, 'Role Editor: Library items', $reply['hidden'] );
	T::roles_back();

	T::refused( T::run( 'inspect-styles', array( 'module' => 'et_pb_blurb' ) ), 'together', 'a module needs a preset' );
	T::refused( T::run( 'inspect-styles', array( 'module' => 'et_pb_blurb', 'preset_id' => $chosen, 'color_id' => $color ) ), 'together', 'one question at a time' );
	T::refused( T::run( 'inspect-styles', array( 'module' => 'et_pb_blurb', 'preset_id' => 'nope' ) ), 'no preset', 'an unknown preset is refused' );
	$dry = T::run( 'update-global-colors', array( 'version' => T::run( 'list-global-colors', array() )['version'], 'dry_run' => true, 'colors' => array( array( 'id' => $color, 'color' => '#ffffff' ) ) ) );
	T::ok( false !== strpos( $dry['next'] ?? '', 'inspect-styles' ), 'a dry run points here' );

	// Later tests start from Divi's own default.
	T::run( 'update-presets', array( 'version' => T::run( 'list-presets', array() )['version'], 'changes' => array( array( 'module' => 'et_pb_blurb', 'preset_id' => '_initial', 'make_default' => true ) ) ) );
	T::same( '_initial', Divi4_MCP\Site_Styles::presets()->et_pb_blurb->default, 'the default is back' );
	remove_filter( 'wp_check_post_lock_window', $window );
};
