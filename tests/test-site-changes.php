<?php

use Divi4_MCP\Site_Changes;
use Divi4_MCP\Site_Styles;
use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	T::keep_options();
	delete_option( Site_Changes::OPTION );
	$window = static function (): int {
		return -1000;
	};
	add_filter( 'wp_check_post_lock_window', $window );

	$color  = static function ( array $change ) {
		return T::run( 'update-global-colors', array( 'version' => T::run( 'list-global-colors', array() )['version'], 'colors' => array( $change ) ) );
	};
	$preset = static function ( array ...$changes ) {
		return T::run( 'update-presets', array( 'version' => T::run( 'list-presets', array() )['version'], 'changes' => $changes ) );
	};
	$undo   = static function ( ?string $id, bool $dry_run = false ) {
		return T::run( 'undo-site-change', array( 'change_id' => (string) $id, 'dry_run' => $dry_run ) );
	};
	$remove = static function ( array $input ) {
		$list = isset( $input['color_id'] ) ? 'list-global-colors' : 'list-presets';
		return T::run( 'remove-unused-styles', $input + array( 'version' => T::run( $list, array() )['version'] ) );
	};
	$list   = static function (): array {
		return array_column( T::run( 'list-site-changes', array() )['changes'], null, 'change_id' );
	};
	$now    = static function ( string $id ): ?string {
		return array_column( T::run( 'list-global-colors', array() )['colors'], 'color', 'id' )[ $id ] ?? null;
	};
	$get    = static function ( string $module, string $id ) {
		Site_Styles::forget_loaded();
		return Site_Styles::presets()->$module->presets->$id ?? null;
	};
	$b      = '_builder_version="4.27.9"';
	$page   = static function ( string $modules ) use ( $b ): string {
		return "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b]{$modules}[/et_pb_column][/et_pb_row][/et_pb_section]";
	};

	// Colors.
	$one   = $color( array( 'color' => '#111111' ) );
	$first = $one['changes'][0]['id'];
	$two   = $color( array( 'color' => '#222222' ) );
	$other = $two['changes'][0]['id'];
	$blue  = $color( array( 'id' => $first, 'color' => '#0000ff' ) );
	$red   = $color( array( 'id' => $other, 'color' => '#ff0000' ) );
	$all   = $list();
	T::same( array( $red['change_id'], $blue['change_id'], $two['change_id'], $one['change_id'] ), array_keys( $all ), 'changes are listed, the newest first' );
	T::same( array( 'update-global-colors', true, false, 'added', 'changed' ), array( $all[ $blue['change_id'] ]['tool'], $all[ $blue['change_id'] ]['in_place'], $all[ $one['change_id'] ]['in_place'], $all[ $one['change_id'] ]['items'][0]['action'], $all[ $blue['change_id'] ]['items'][0]['action'] ), 'with what they did and whether that is in place' );
	T::ok( ! isset( $color( array( 'id' => $first, 'color' => '#0000ff' ) )['change_id'] ) && 4 === count( $list() ), 'a change that changes nothing is not kept' );
	$dry = $undo( $blue['change_id'], true );
	T::same( array( false, '#0000ff', '#111111' ), array( $dry['saved'] ?? $dry, $now( $first ), $dry['items'][0]['after']->color ?? null ), 'a dry run shows the value and saves nothing' );
	$back = $undo( $blue['change_id'] );
	T::same( array( true, '#111111', '#ff0000' ), array( $back['saved'] ?? $back, $now( $first ), $now( $other ) ), 'undoing an older change keeps the newer one' );
	T::same( T::run( 'list-global-colors', array() )['version'], $back['version'] ?? null, 'the reply has the version for the next change' );
	T::refused( $undo( $blue['change_id'] ), 'no longer in place', 'a change is undone once' );
	$undo( $back['change_id'] );
	T::same( '#0000ff', $now( $first ), 'the undo can be undone' );
	$stored                    = Site_Styles::colors();
	$stored[ $first ]['color'] = '#00ff00';
	Site_Styles::save_colors( $stored );
	T::refused( $undo( $blue['change_id'] ), $first, 'a color someone changed since is left alone, and named' );
	T::same( '#00ff00', $now( $first ), 'and keeps its value' );
	$both = T::run( 'update-global-colors', array( 'version' => T::run( 'list-global-colors', array() )['version'], 'colors' => array( array( 'id' => $first, 'color' => '#010101' ), array( 'id' => $other, 'color' => '#020202' ) ) ) );
	$color( array( 'id' => $other, 'color' => '#030303' ) );
	T::refused( $undo( $both['change_id'] ), $other, 'a change of two colors is undone as a whole or not at all' );
	T::same( '#010101', $now( $first ), 'so the first one stays too' );

	// A color that is in use.
	$new  = $color( array( 'color' => '#445566' ) );
	$id   = $new['changes'][0]['id'];
	$used = T::post( $page( "[et_pb_text background_color=\"$id\" global_colors_info=\"{%22$id%22:%91%22background_color%22%93}\" $b]x[/et_pb_text]" ), array( 'post_title' => 'Uses the color' ) );
	T::refused( $undo( $new['change_id'] ), 'Uses the color', 'a new color that a page uses cannot be undone' );
	T::refused( $remove( array( 'color_id' => $id ) ), 'Uses the color', 'or removed' );
	wp_trash_post( $used );
	T::refused( $remove( array( 'color_id' => $id ) ), 'trash', 'a page in the Trash counts' );
	wp_delete_post( $used, true );
	$index = T::post( $page( "[et_pb_text global_colors_info=\"{%22$id%22:%91%22old%22%93}\" $b]x[/et_pb_text]" ) );
	T::same( false, $remove( array( 'color_id' => $id, 'dry_run' => true ) )['saved'] ?? null, 'Divi\'s index of colors alone does not count' );
	update_post_meta( $index, '_et_pb_section_background_color', $id );
	T::refused( $remove( array( 'color_id' => $id ) ), 'still named', 'the page settings do' );
	delete_post_meta( $index, '_et_pb_section_background_color' );
	update_post_meta( $index, '_et_pb_old_content', "Before the builder: $id" );
	T::refused( $remove( array( 'color_id' => $id ) ), 'still named', 'and so does what Divi puts back when its builder is turned off' );
	wp_delete_post( $index, true );
	$holder = $preset( array( 'module' => 'et_pb_blurb', 'name' => 'Holds the color', 'settings' => array( 'background_color' => $id ) ) );
	T::refused( $remove( array( 'color_id' => $id ) ), 'Holds the color', 'a preset does' );
	T::same( true, $undo( $holder['change_id'] )['saved'] ?? null, 'a new preset can be undone' );
	T::same( null, $get( 'et_pb_blurb', $holder['changes'][0]['preset_id'] ), 'which removes it' );
	T::refused( $remove( array( 'color_id' => $id, 'version' => 'old' ) ), 'changed since', 'a stale version is refused' );
	$gone = $remove( array( 'color_id' => $id ) );
	T::same( array( true, null, 'no' ), array( $gone['saved'] ?? $gone, $now( $id ), Site_Styles::colors()[ $id ]['active'] ?? null ), 'an unused color is removed the way Divi does it' );
	$undo( $gone['change_id'] );
	T::same( '#445566', $now( $id ), 'and comes back' );
	T::same( true, $undo( $new['change_id'] )['saved'] ?? null, 'a new color that is not used can be undone' );
	T::same( null, $now( $id ), 'and is gone' );
	T::refused( $remove( array( 'color_id' => 'gcid-primary-color' ) ), 'Customizer', 'a Customizer color stays' );
	T::refused( $remove( array( 'color_id' => 'gcid-nope' ) ), 'no active', 'an unknown color is refused' );
	T::refused( $remove( array( 'color_id' => $first, 'module' => 'et_pb_blurb', 'preset_id' => 'x' ) ), 'alone', 'one thing at a time' );

	// Presets.
	$made = $preset( array( 'module' => 'et_pb_blurb', 'name' => 'Card', 'settings' => array( 'header_font_size' => '20px', 'background_color' => $first ) ) );
	$card = $made['changes'][0]['preset_id'];
	$old  = wp_json_encode( $get( 'et_pb_blurb', $card )->settings );
	$edit = $preset( array( 'module' => 'et_pb_blurb', 'preset_id' => $card, 'name' => 'Big card', 'settings' => array( 'header_font_size' => '30px', 'background_color' => null, 'header_text_color' => '#ffffff' ), 'make_default' => true ) );
	$shown = T::run( 'list-site-changes', array( 'change_id' => $edit['change_id'] ) )['changes'][0]['items'];
	T::same( array( array( 'preset_name' => 'Card', 'header_font_size' => '20px', 'background_color' => $first, 'header_text_color' => null ), array( 'default_preset_id' => '_initial' ) ), array( (array) $shown[0]['before'], (array) $shown[1]['before'] ), 'the values before are shown' );
	$divi = Divi4_MCP\Preset_Items::copy( Site_Styles::presets() );
	$divi->et_pb_blurb->presets->$card->updated                      = 5;
	$divi->et_pb_blurb->presets->$card->settings->global_colors_info = '[]';
	Site_Styles::save_presets( $divi );
	T::same( true, $undo( $edit['change_id'] )['saved'] ?? null, 'what Divi writes again on its own is no change' );
	T::same( array( 'Card', $old, '_initial' ), array( $get( 'et_pb_blurb', $card )->name, wp_json_encode( $get( 'et_pb_blurb', $card )->settings ), Site_Styles::presets()->et_pb_blurb->default ), 'name, settings and default are back' );
	$user = T::post( $page( "[et_pb_blurb _module_preset=\"$card\" $b][/et_pb_blurb]" ), array( 'post_title' => 'Uses the preset' ) );
	T::refused( $undo( $made['change_id'] ), 'Uses the preset', 'a new preset that a page uses cannot be undone' );
	T::refused( $remove( array( 'module' => 'et_pb_blurb', 'preset_id' => $card ) ), 'Uses the preset', 'or removed' );
	wp_delete_post( $user, true );
	$default = $preset( array( 'module' => 'et_pb_blurb', 'preset_id' => $card, 'make_default' => true ) );
	T::refused( $remove( array( 'module' => 'et_pb_blurb', 'preset_id' => $card ) ), 'default', 'a default preset stays' );
	T::refused( $undo( $made['change_id'] ), 'default', 'also when its creation is undone' );
	$undo( $default['change_id'] );
	T::refused( $remove( array( 'module' => 'et_pb_blurb', 'preset_id' => '_initial' ) ), 'starts with', 'so does the preset Divi starts with' );
	T::refused( $remove( array( 'module' => 'et_pb_blurb', 'preset_id' => 'nope' ) ), 'no preset', 'an unknown preset is refused' );
	$gone = $remove( array( 'module' => 'et_pb_blurb', 'preset_id' => $card ) );
	T::same( array( true, null ), array( $gone['saved'] ?? $gone, $get( 'et_pb_blurb', $card ) ), 'an unused preset is removed' );
	$undo( $gone['change_id'] );
	T::same( $old, wp_json_encode( $get( 'et_pb_blurb', $card )->settings ?? null ), 'and comes back with its settings' );
	$own = $preset( array( 'module' => 'et_pb_blurb', 'name' => 'New default', 'settings' => array( 'header_font_size' => '11px' ), 'make_default' => true ) );
	T::same( array( true, '_initial' ), array( $undo( $own['change_id'] )['saved'] ?? null, Site_Styles::presets()->et_pb_blurb->default ), 'a new preset that was made the default at once goes with it' );

	// The preset Divi starts with is there before anything is stored for the module.
	$stored = Divi4_MCP\Preset_Items::copy( Site_Styles::presets() );
	unset( $stored->et_pb_divider );
	Site_Styles::save_presets( $stored );
	$user  = T::post( $page( "[et_pb_blurb _module_preset=\"_initial\" $b][/et_pb_blurb]" ) );
	$start = $preset( array( 'module' => 'et_pb_divider', 'preset_id' => '_initial', 'settings' => array( 'color' => '#123456' ) ) );
	T::same( array( true, '{}' ), array( $undo( $start['change_id'] ?? null )['saved'] ?? $start, wp_json_encode( $get( 'et_pb_divider', '_initial' )->settings ?? null ) ), 'a first change of it can be undone' );
	T::same( true, $preset( array( 'module' => 'et_pb_divider', 'preset_id' => '_initial', 'settings' => array( 'color' => '#654321' ) ) )['saved'] ?? null, 'and made again' );
	wp_delete_post( $user, true );

	// Nothing is changed that cannot be remembered, and what is remembered is what was stored.
	$count = count( $list() );
	$full  = static function ( $value, $before ) {
		return $before;
	};
	add_filter( 'pre_update_option_' . Site_Changes::OPTION, $full, 10, 2 );
	T::refused( $color( array( 'id' => $first, 'color' => '#777777' ) ), 'Nothing was changed', 'without a record there is no change' );
	remove_filter( 'pre_update_option_' . Site_Changes::OPTION, $full );
	T::same( '#010101', $now( $first ), 'the color is as before' );
	$option = 'et_' . $GLOBALS['shortname'];
	$twist  = static function ( $value ) use ( $first ) {
		if ( isset( $value['et_global_colors'][ $first ] ) ) {
			$value['et_global_colors'][ $first ]['color'] = '#888888';
		}
		return $value;
	};
	add_filter( "pre_update_option_$option", $twist );
	T::ok( is_wp_error( $color( array( 'id' => $first, 'color' => '#777777' ) ) ), 'a plugin that stores something else is noticed' );
	remove_filter( "pre_update_option_$option", $twist );
	$last = T::run( 'list-site-changes', array( 'change_id' => array_key_first( $list() ) ) )['changes'][0];
	T::same( array( $count + 1, '#010101', '#888888', true ), array( count( $list() ), $last['items'][0]['before']->color, $last['items'][0]['after']->color, $last['in_place'] ), 'and the record holds what was really stored' );
	$undo( $last['change_id'] );
	T::same( '#010101', $now( $first ), 'so that can be undone as well' );
	add_filter( "pre_update_option_$option", $full, 10, 2 );
	$count = count( $list() );
	T::ok( is_wp_error( $color( array( 'id' => $first, 'color' => '#777777' ) ) ), 'a change WordPress does not store is noticed' );
	remove_filter( "pre_update_option_$option", $full );
	T::same( $count, count( $list() ), 'and leaves no record' );

	// Limits.
	$stored            = get_option( Site_Changes::OPTION );
	$stored[0]['time'] = time() - 31 * DAY_IN_SECONDS;
	update_option( Site_Changes::OPTION, $stored, false );
	T::ok( ! isset( $list()[ $stored[0]['id'] ] ), 'a change is kept for 30 days' );
	$copies = static function ( array $change, int $count ): array {
		return array_map(
			static function ( int $index ) use ( $change ): array {
				return array( 'id' => sprintf( '%012x', $index ) ) + $change;
			},
			range( 1, $count )
		);
	};
	update_option( Site_Changes::OPTION, $copies( $stored[1], 60 ), false );
	$color( array( 'id' => $first, 'color' => '#121212' ) );
	T::same( Site_Changes::LIMIT, count( Site_Changes::all() ), 'no more than the limit is kept' );
	$oldest = Site_Changes::all()[0]['id'];
	$color( array( 'id' => $first, 'color' => '#121212' ) );
	T::same( array( Site_Changes::LIMIT, $oldest ), array( count( Site_Changes::all() ), Site_Changes::all()[0]['id'] ), 'a call that changes nothing costs no older change' );
	$heavy                              = $stored[1];
	$heavy['before'][ $first ]['color'] = str_repeat( 'x', 400000 );
	update_option( Site_Changes::OPTION, $copies( $heavy, 3 ), false );
	$color( array( 'id' => $first, 'color' => '#131313' ) );
	T::same( 3, count( Site_Changes::all() ), 'old changes go when all together are too large' );
	T::same( 0, (int) $GLOBALS['wpdb']->get_var( $GLOBALS['wpdb']->prepare( "SELECT COUNT(*) FROM {$GLOBALS['wpdb']->options} WHERE option_name = %s AND autoload IN ( 'yes', 'on', 'auto', 'auto-on' )", Site_Changes::OPTION ) ), 'they are not loaded on every page' );
	delete_option( Site_Changes::OPTION );

	// Accounts.
	$tint = $color( array( 'id' => $first, 'color' => '#141414' ) );
	$look = $preset( array( 'module' => 'et_pb_blurb', 'preset_id' => $card, 'settings' => array( 'header_font_size' => '44px' ) ) );
	$caps = static function ( array $caps ): array {
		$caps['switch_themes'] = false;
		return $caps;
	};
	wp_set_current_user( T::user( 'administrator' ) );
	add_filter( 'user_has_cap', $caps );
	T::same( array( $tint['change_id'] ), array_keys( $list() ), 'an account sees only what it could have changed' );
	T::refused( $undo( $look['change_id'] ), 'no change', 'and undoes only that' );
	T::refused( $remove( array( 'module' => 'et_pb_blurb', 'preset_id' => $card ) ), 'cannot change presets', 'the same goes for removing' );
	remove_filter( 'user_has_cap', $caps );
	$less = static function ( array $caps ): array {
		$caps['edit_theme_options'] = false;
		return $caps;
	};
	add_filter( 'user_has_cap', $less );
	T::same( array( $look['change_id'] ), array_keys( $list() ), 'an account that may change only presets sees their changes' );
	remove_filter( 'user_has_cap', $less );
	T::role_off( 'administrator', 'edit_fonts' );
	T::refused( $undo( $look['change_id'] ), 'Role Editor', 'Role Editor: a setting this account may not change' );
	T::roles_back();
	wp_set_current_user( T::user( 'editor' ) );
	T::same( array(), $list(), 'an editor sees no change of styles' );
	T::ok( is_wp_error( $undo( $tint['change_id'] ) ) && is_wp_error( T::run( 'remove-unused-styles', array( 'version' => 'x', 'color_id' => $first ) ) ), 'and is refused' );
	wp_set_current_user( T::user( 'subscriber' ) );
	T::ok( is_wp_error( T::run( 'list-site-changes', array() ) ), 'a subscriber sees nothing at all' );
	wp_set_current_user( $admin );

	// While a builder is open.
	remove_filter( 'wp_check_post_lock_window', $window );
	$open = T::post( $page( '' ) );
	update_post_meta( $open, '_edit_lock', time() . ':' . $admin );
	T::refused( $undo( $tint['change_id'] ), 'open in an editor', 'an undo waits while a builder is open' );
	wp_delete_post( $open, true );
	add_filter( 'wp_check_post_lock_window', $window );
	T::same( true, $undo( $tint['change_id'] )['saved'] ?? null, 'and works afterwards' );
	remove_filter( 'wp_check_post_lock_window', $window );
};
