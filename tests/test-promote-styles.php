<?php

use Divi4_MCP\Attributes;
use Divi4_MCP\Site_Styles;
use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	T::keep_options();
	$window = static function (): int {
		return -1000;
	};
	add_filter( 'wp_check_post_lock_window', $window );

	$b     = '_builder_version="4.27.9" _module_preset="default"';
	$style = 'button_bg_color="#112233" custom_button="on" button_text_size="18px" button_text_size_tablet="16px" button_text_size_last_edited="on|desktop"';
	$cta   = static function ( string $text, string $atts ) use ( $b ): string {
		return "[et_pb_button button_text=\"$text\" $atts $b][/et_pb_button]";
	};
	$page  = static function ( string $modules, string $section = '' ) use ( $b ): string {
		return "[et_pb_section fb_built=\"1\" $section $b][et_pb_row $b][et_pb_column type=\"4_4\" $b]{$modules}[/et_pb_column][/et_pb_row][/et_pb_section]";
	};
	$text  = "[et_pb_text $b]<p>x</p>[/et_pb_text]";
	$run   = static function ( int $id, array $input ) {
		return T::run( 'promote-styles', array( 'post_id' => $id, 'version' => T::version( $id ) ) + $input );
	};
	$find  = static function ( array $reply, string $module ): array {
		return array_values(
			array_filter(
				$reply['groups'],
				static function ( array $group ) use ( $module ): bool {
					return $module === $group['module'];
				}
			)
		);
	};
	$presets = static function (): object {
		Site_Styles::forget_loaded();
		return Site_Styles::presets();
	};
	// What Divi renders from: settings of the preset with those of the element over them.
	$merged = static function ( int $id ) use ( $presets ): array {
		// Divi reads the presets once per request.
		$loaded = new ReflectionProperty( ET_Builder_Global_Presets_Settings::class, '_settings' );
		$loaded->setAccessible( true );
		$loaded->setValue( ET_Builder_Global_Presets_Settings::instance(), $presets() );
		$rows = array();
		$walk = static function ( array $items, array $path ) use ( &$walk, &$rows ): void {
			foreach ( $items as $item ) {
				if ( Divi4_MCP\Bridge::is_text( $item ) ) {
					continue;
				}
				$steps  = array_merge( $path, array( $item ) );
				$module = Site_Styles::preset_module( $steps );
				$preset = ET_Builder_Global_Presets_Settings::instance()->get_module_presets_settings( $module, $item['atts'] );
				$all    = array_merge( $preset, $item['atts'] );
				unset( $all['_module_preset'], $all['global_colors_info'] );
				ksort( $all );
				$rows[] = $all;
				$walk( $item['children'], $steps );
			}
		};
		$walk( Divi4_MCP\Bridge::items( T::content( $id ) ), array() );
		return $rows;
	};

	$content = $page( $cta( 'One', $style ) . $text . $cta( 'Two', $style ) . $cta( 'Three', $style . ' button_text_color="#ffffff"' ) . $cta( 'Four', str_replace( '18px', '20px', $style ) ) . $cta( 'Five', 'custom_button="on" button_bg_color="#112233"' ) . $cta( 'Six', '' ) );
	$id      = T::post( $content );

	// Finding them.
	$reply  = T::run( 'inspect-styles', array( 'repeated' => true, 'post_id' => $id ) );
	$groups = $find( $reply, 'et_pb_button' );
	T::same( array( true, 1, 2, array( '0.0.0.0', '0.0.0.2' ) ), array( $reply['done'], count( $groups ), $groups[0]['elements'], $groups[0]['places'][0]['addresses'] ), 'only the elements with exactly the same Design settings are grouped' );
	T::same( array( 'button_bg_color', 'button_text_size', 'button_text_size_last_edited', 'button_text_size_tablet', 'custom_button' ), array_keys( $groups[0]['settings'] ), 'Design settings with their states, no content' );
	$other = T::post( $page( $cta( 'Else', $style ) ) );
	$next  = null;
	$sites = 0;
	do {
		$reply = T::run( 'inspect-styles', array( 'repeated' => true ) + ( null === $next ? array() : array( 'cursor' => $next ) ) );
		foreach ( $reply['groups'] as $group ) {
			if ( $group['style_id'] === $groups[0]['style_id'] && array( $id, $other ) === array_values( array_intersect( array_column( $group['places'], 'post_id' ), array( $id, $other ) ) ) ) {
				$sites += 1;
			}
		}
		$next = $reply['next_cursor'];
	} while ( ! $reply['done'] );
	T::same( 1, $sites, 'the same style on two pages is one group' );
	T::refused( T::run( 'inspect-styles', array( 'repeated' => true, 'color_id' => 'gcid-x' ) ), 'without a color or preset', 'repeated goes without a color' );
	T::refused( T::run( 'inspect-styles', array( 'post_id' => $id ) ), 'only with repeated', 'post_id goes with repeated' );
	T::refused( T::run( 'inspect-styles', array( 'repeated' => true, 'post_id' => 999999999 ) ), 'no layout', 'a post that does not exist' );

	// Trying it out.
	$ask    = array( 'from' => '0.0.0.0', 'name' => 'Main button', 'elements' => array( '0.0.0.1', '0.0.0.2', '0.0.0.3', '0.0.0.4', '0.0.0.5', '0.0.0.6' ) );
	$before = T::run( 'list-presets', array() )['version'];
	$reply  = $run( $id, $ask + array( 'dry_run' => true ) );
	T::same( array( false, null, null ), array( $reply['saved'], $reply['preset']['preset_id'], $reply['change_id'] ), 'dry run: no preset ID yet' );
	T::same( array( $content, $before ), array( T::content( $id ), T::run( 'list-presets', array() )['version'] ), 'dry run: nothing is stored' );

	// Doing it.
	$looks = $merged( $id );
	$reply = $run( $id, $ask );
	T::ok( ! is_wp_error( $reply ) && $reply['saved'], 'styles become a preset', $reply );
	$preset = $reply['preset']['preset_id'];
	T::same( $looks, $merged( $id ), 'every element renders from the same settings as before' );
	T::same( array( '0.0.0.0', '0.0.0.2', '0.0.0.3', '0.0.0.4' ), array_column( $reply['changes'], 'address' ), 'elements with that style get it, also with a setting more or another value' );
	T::same( array( '0.0.0.1', '0.0.0.5', '0.0.0.6' ), array_column( $reply['skipped'], 'address' ), 'another module, and elements that would look different, do not' );
	T::ok( false !== strpos( $reply['skipped'][1]['reason'], 'button_text_size' ), 'the reason names what would differ', $reply['skipped'] );
	$new = '_builder_version="4.27.9" _module_preset="' . $preset . '"';
	T::same( "[et_pb_button button_text=\"One\" $new][/et_pb_button]", substr( T::content( $id ), strpos( T::content( $id ), '[et_pb_button' ), strlen( "[et_pb_button button_text=\"One\" $new][/et_pb_button]" ) ), 'what the preset has is gone from the element' );
	T::ok( false !== strpos( T::content( $id ), "button_text=\"Three\" button_text_color=\"#ffffff\" $new" ), 'its own setting stays', T::content( $id ) );
	T::ok( false !== strpos( T::content( $id ), "button_text=\"Four\" button_text_size=\"20px\" $new" ), 'so does another value', T::content( $id ) );
	T::same( 'Main button', $presets()->et_pb_button->presets->$preset->name, 'the preset has the name' );
	T::refused( T::run( 'undo-site-change', array( 'change_id' => $reply['change_id'] ) ), 'still named in', 'a preset in use cannot be undone' );

	// The same preset on another page.
	$looks = $merged( $other );
	$reply = $run( $other, array( 'preset_id' => $preset, 'elements' => array( '0.0.0.0' ) ) );
	T::same( array( true, null, $looks ), array( $reply['saved'], $reply['change_id'], $merged( $other ) ), 'a present preset is used on another page' );
	T::refused( $run( $other, array( 'preset_id' => $preset, 'elements' => array( '0.0.0.0' ) ) ), 'has this preset already', 'a second time there is nothing to do' );
	T::refused( $run( $other, array( 'preset_id' => 'nope', 'elements' => array( '0.0.0.0' ) ) ), 'has no preset', 'a preset that does not exist' );
	T::refused( $run( $other, array( 'elements' => array( '0.0.0.0' ) ) ), 'Send from and name', 'neither a new nor a present preset' );
	T::refused( $run( $other, array( 'from' => '0.0.0.0', 'name' => 'x', 'preset_id' => $preset, 'elements' => array( '0.0.0.0' ) ) ), 'Send from and name', 'both' );

	// An element whose present preset says something the new one does not.
	$half = T::run( 'update-presets', array( 'version' => T::run( 'list-presets', array() )['version'], 'changes' => array( array( 'module' => 'et_pb_button', 'name' => 'Half', 'settings' => array( 'button_letter_spacing' => '2px', 'button_text_size' => '30px' ) ) ) ) )['changes'][0]['preset_id'];
	$with = str_replace( '_module_preset="default"', "_module_preset=\"$half\"", $cta( 'A', $style ) );
	$id   = T::post( $page( $with . $with . $cta( 'B', $style ) ) );
	$looks = $merged( $id );
	$reply = $run( $id, array( 'from' => '0.0.0.0', 'name' => 'From half', 'elements' => array( '0.0.0.1', '0.0.0.2' ) ) );
	T::same( array( array( '0.0.0.0', '0.0.0.1' ), $looks ), array( array_column( $reply['changes'], 'address' ), $merged( $id ) ), 'the present preset of an element counts for its look' );
	T::same( '2px', $reply['preset']['settings']->button_letter_spacing ?? null, 'the new preset takes over the settings of the present one' );

	// Global colors.
	$color = T::run( 'update-global-colors', array( 'version' => T::run( 'list-global-colors', array() )['version'], 'colors' => array( array( 'color' => '#abcdef' ) ) ) )['changes'][0]['id'];
	$with  = $cta( 'A', "custom_button=\"on\" button_bg_color=\"$color\" global_colors_info=\"{%22$color%22:%91%22button_bg_color%22%93}\"" );
	$id    = T::post( $page( $with . $with ) );
	$looks = $merged( $id );
	$reply = $run( $id, array( 'from' => '0.0.0.0', 'name' => 'Global', 'elements' => array( '0.0.0.1' ) ) );
	$new   = $reply['preset']['preset_id'];
	T::same( "{\"$color\":[\"button_bg_color\"]}", $presets()->et_pb_button->presets->$new->settings->global_colors_info, 'the preset knows its global colors, so Divi puts the color in' );
	T::same( 2, substr_count( T::content( $id ), 'global_colors_info="{}"' ), 'the elements no longer name it' );
	T::same( '#abcdef', $merged( $id )[3]['button_bg_color'], 'Divi reads the color of the preset' );

	// Borders and shadows, which Divi registers in groups.
	$card = 'border_radii="on|9px|9px|9px|9px" border_width_all="3px" border_color_all="#00aa33" box_shadow_style="preset2" transform_scale="110%|110%"';
	$id   = T::post( $page( str_repeat( "[et_pb_text $card $b]<p>x</p>[/et_pb_text]", 2 ) ) );
	$look = $merged( $id );
	T::same( array( 'border_color_all', 'border_radii', 'border_width_all', 'box_shadow_style', 'transform_scale' ), array_keys( $find( T::run( 'inspect-styles', array( 'repeated' => true, 'post_id' => $id ) ), 'et_pb_text' )[0]['settings'] ?? array() ), 'borders, shadows and transforms are Design settings' );
	$run( $id, array( 'from' => '0.0.0.0', 'name' => 'Card', 'elements' => array( '0.0.0.1' ) ) );
	T::same( array( false, $look ), array( strpos( T::content( $id ), 'border_' ), $merged( $id ) ), 'they go into the preset too' );

	// Section types have presets of their own.
	$wide  = "[et_pb_section fb_built=\"1\" fullwidth=\"on\" custom_padding=\"10px||10px\" $b][/et_pb_section]";
	$id    = T::post( $wide . $page( $text, 'custom_padding="10px||10px"' ) . $wide );
	$reply = $run( $id, array( 'from' => '0', 'name' => 'Wide', 'elements' => array( '1', '2' ) ) );
	T::same( array( 'et_pb_section_fullwidth', array( '0', '2' ), array( '1' ) ), array( $reply['preset']['module'] ?? $reply, array_column( $reply['changes'] ?? array(), 'address' ), array_column( $reply['skipped'] ?? array(), 'address' ) ), 'a fullwidth section shares no presets with a regular one' );

	// Nothing to share, locks, dynamic content.
	$id = T::post( $page( $cta( 'A', '' ) . $cta( 'B', "$style locked=\"on\"" ) . $cta( 'C', $style ) ) );
	T::refused( $run( $id, array( 'from' => '0.0.0.0', 'name' => 'x', 'elements' => array( '0.0.0.1' ) ) ), 'no Design settings of its own', 'an element without own style' );
	T::refused( $run( $id, array( 'from' => '0.0.0.9', 'name' => 'x', 'elements' => array( '0.0.0.1' ) ) ), '0.0.0.9', 'an address that does not exist' );
	T::refused( $run( $id, array( 'from' => '0.0.0.2', 'name' => ' <b></b>', 'elements' => array( '0.0.0.1' ) ) ), 'needs a name', 'a name without text' );
	T::refused( T::run( 'promote-styles', array( 'post_id' => $id, 'version' => 'old', 'from' => '0.0.0.2', 'name' => 'x', 'elements' => array( '0.0.0.1' ) ) ), 'changed', 'an old version' );

	// The page cannot be saved after the preset is stored.
	$known = array_keys( (array) $presets()->et_pb_button->presets );
	$kept  = T::content( $id );
	$stop  = static function ( $empty ) {
		return true;
	};
	add_filter( 'wp_insert_post_empty_content', $stop );
	$reply = $run( $id, array( 'from' => '0.0.0.2', 'name' => 'Lost', 'elements' => array( '0.0.0.2' ) ) );
	remove_filter( 'wp_insert_post_empty_content', $stop );
	T::refused( $reply, 'removed again', 'the new preset goes when the page cannot be saved' );
	T::same( array( $known, $kept ), array( array_keys( (array) $presets()->et_pb_button->presets ), T::content( $id ) ), 'neither preset nor page changed' );

	// Permissions.
	$editor = T::user( 'editor' );
	$mine   = T::post( $page( $cta( 'C', $style ) . $cta( 'D', $style ) ), array( 'post_author' => $editor ) );
	wp_set_current_user( $editor );
	T::ok( is_wp_error( $run( $mine, array( 'from' => '0.0.0.0', 'name' => 'x', 'elements' => array( '0.0.0.1' ) ) ) ), 'an Editor may not add a preset to the site' );
	T::role_off( 'editor', 'edit_buttons' );
	T::refused( $run( $mine, array( 'preset_id' => $preset, 'elements' => array( '0.0.0.0' ) ) ), 'Edit Buttons', 'Role Editor: the settings that would go' );
	T::roles_back();
	$reply = $run( $mine, array( 'preset_id' => $preset, 'elements' => array( '0.0.0.0', '0.0.0.1' ) ) );
	T::same( 2, count( $reply['changes'] ?? array() ), 'an Editor may use a present preset' );
	wp_set_current_user( T::user( 'contributor' ) );
	T::refused( T::run( 'inspect-styles', array( 'repeated' => true, 'post_id' => $mine ) ), 'no layout', 'a Contributor learns nothing about the page of somebody else' );
	wp_set_current_user( $admin );
	remove_filter( 'wp_check_post_lock_window', $window );
};
