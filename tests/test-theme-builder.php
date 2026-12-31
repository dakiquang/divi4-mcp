<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	delete_option( Divi4_MCP\Site_Changes::OPTION );
	// A Theme Builder of its own, newer than any other, so templates on the test site stay as they are.
	$builder    = wp_insert_post(
		array(
			'post_type'   => 'et_theme_builder',
			'post_status' => 'publish',
			'post_title'  => 'divi4-mcp test',
			'post_date'   => gmdate( 'Y-m-d H:i:s', time() + 60 ),
			'post_status' => 'publish',
		)
	);
	T::$posts[] = $builder;
	wp_publish_post( $builder );
	T::same( $builder, Divi4_MCP\Open_Builders::theme_builder_id(), 'the test has its own Theme Builder' );
	$layout  = static function ( string $type, string $text ): int {
		$b          = '_builder_version="4.27.9" global_colors_info="{}"';
		$id         = et_theme_builder_insert_layout( array( 'post_type' => $type, 'post_title' => 'divi4-mcp test', 'post_content' => wp_slash( "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b]{$text}[/et_pb_column][/et_pb_row][/et_pb_section]" ) ) );
		T::$posts[] = $id;
		return $id;
	};
	$header  = $layout( 'et_header_layout', '[et_pb_text]default[/et_pb_text]' );
	$default = et_theme_builder_store_template( $builder, array( 'title' => 'Default', 'default' => '1', 'enabled' => '1', 'layouts' => array( 'header' => array( 'id' => $header, 'enabled' => true ) ) ), true );
	add_post_meta( $builder, '_et_template', $default );
	T::$posts[] = $default;

	$run  = static function ( string $ability, array $input ) {
		$reply = T::run( $ability, $input );
		if ( is_array( $reply ) && ! empty( $reply['saved'] ) ) {
			T::$posts[] = $reply['template']['template_id'];
			foreach ( $reply['template']['layouts'] as $area ) {
				T::$posts[] = $area['layout_id'];
			}
		}
		return $reply;
	};
	$list = static function (): array {
		return array_column( T::run( 'list-template-conditions', array() )['templates'], null, 'template_id' );
	};
	$used = static function ( int $page ): array {
		$found = et_theme_builder_get_template_layouts( new ET_Theme_Builder_Request( ET_Theme_Builder_Request::TYPE_SINGULAR, 'page', $page ), false, false );
		return array( $found['et_header_layout']['id'] ?? 0, $found['et_body_layout']['id'] ?? 0 );
	};

	// Conditions.
	$conditions = array_column( T::run( 'list-template-conditions', array() )['conditions'], null, 'condition' );
	T::same( array( false, true ), array( $conditions['singular:post_type:page:all']['children'], $conditions['singular:post_type:page:id:']['children'] ), 'conditions say whether they have children' );
	$one   = T::post( 'one', array( 'post_status' => 'publish', 'post_title' => 'divi4mcp needle' ) );
	$two   = T::post( 'two', array( 'post_status' => 'publish' ) );
	$place = 'singular:post_type:page:id:' . $one;
	$found = T::run( 'list-template-conditions', array( 'parent' => 'singular:post_type:page:id:', 'search' => 'divi4mcp needle' ) );
	T::same( array( $place ), array_column( $found['conditions'], 'condition' ), 'single pages can be searched' );
	T::refused( T::run( 'list-template-conditions', array( 'parent' => '404' ) ), 'children', 'a condition without children is refused as parent' );

	// Create.
	$item = T::post( '[et_pb_section fb_built="1"][et_pb_row][et_pb_column type="4_4"][et_pb_text]"a" \\ <b>x</b>[/et_pb_text][/et_pb_column][/et_pb_row][/et_pb_section]', array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish' ) );
	wp_set_object_terms( $item, 'layout', 'layout_type' );
	$new = array( 'name' => 'One & "page"', 'use_on' => array( $place ), 'body' => array( 'library_item_id' => $item ), 'footer' => array( 'empty' => true ) );
	$dry = $run( 'create-template', $new + array( 'dry_run' => true ) );
	T::same( array( false, 1 ), array( $dry['saved'] ?? $dry, count( $list() ) ), 'a dry run creates nothing' );
	T::ok( false !== strpos( implode( ' ', $dry['warnings'] ?? array() ), 'et_pb_post_content' ), 'a body without the page content is pointed out', $dry );
	$reply    = $run( 'create-template', $new );
	$template = $reply['template'] ?? array();
	$id       = $template['template_id'] ?? 0;
	T::same( array( false, false, $header ), array( $template['enabled'] ?? null, $template['default'] ?? null, $template['layouts']['header']['layout_id'] ?? null ), 'a new template is off and shares the header of the default template', $reply );
	T::same( T::content( $item ), T::content( $template['layouts']['body']['layout_id'] ), 'the body is a copy of the Library item' );
	T::same( array( '', 'et_footer_layout', 'on' ), array( T::content( $template['layouts']['footer']['layout_id'] ), get_post_type( $template['layouts']['footer']['layout_id'] ), get_post_meta( $template['layouts']['footer']['layout_id'], '_et_pb_use_builder', true ) ), 'an empty footer is ready for the builder' );
	T::same( array( (string) $default, (string) $id ), get_post_meta( $builder, '_et_template' ), 'the Theme Builder lists the template' );
	T::same( array( $header, 0 ), $used( $one ), 'no page changes yet' );
	T::same( array( '_et_autogenerated_title', '_et_body_layout_enabled', '_et_body_layout_id', '_et_default', '_et_enabled', '_et_footer_layout_enabled', '_et_footer_layout_id', '_et_header_layout_enabled', '_et_header_layout_id', '_et_use_on' ), (static function () use ( $id ) { $keys = array_keys( get_post_meta( $id ) ); sort( $keys ); return $keys; })(), 'it has the meta Divi gives a template' );
	$footer = $template['layouts']['footer']['layout_id'];
	$added  = T::run( 'add-section', array( 'post_id' => $footer, 'version' => T::version( $footer ), 'sections' => array( array() ) ) );
	T::same( true, $added['saved'] ?? null, 'the empty layout can be filled', $added );

	// Turn on and off.
	$change = static function ( array $input ) use ( $run, $list, $id ) {
		return $run( 'update-template', $input + array( 'template_id' => $id, 'version' => $list()[ $id ]['version'] ) );
	};
	// WordPress before 7.2 passes "false" on as text, so the callback itself has to read it.
	$callback = new ReflectionProperty( 'WP_Ability', 'execute_callback' );
	if ( PHP_VERSION_ID < 80100 ) {
		$callback->setAccessible( true );
	}
	$text = $callback->getValue( wp_get_ability( 'divi4-mcp/update-template' ) )( array( 'template_id' => $id, 'version' => $list()[ $id ]['version'], 'enabled' => 'false', 'dry_run' => 'true' ) );
	T::same( array( false, false ), array( $text['saved'] ?? $text, $text['template']['enabled'] ?? null ), 'the text "false" does not turn a template on' );
	$on     = $change( array( 'enabled' => true ) );
	T::same( array( array( $header, $template['layouts']['body']['layout_id'] ), array( $header, 0 ) ), array( $used( $one ), $used( $two ) ), 'turned on, only its page changes' );
	T::ok( false !== strpos( implode( ' ', $on['warnings'] ?? array() ), 'do not show their own content' ), 'and the hidden page content is pointed out again' );
	T::same( $template, array_diff_key( $on['previous'], array() ), 'the previous state is returned' );
	$off = $change( array( 'enabled' => false ) );
	T::same( array( $header, 0 ), $used( $one ), 'turned off, the page is as before' );
	T::same( $template['version'], $off['template']['version'], 'and the template too' );
	$named = $change( array( 'name' => 'Other name' ) );
	T::same( array_diff_key( $template, array( 'name' => 1, 'version' => 1 ) ), array_diff_key( $named['template'], array( 'name' => 1, 'version' => 1 ) ), 'a new name changes nothing else' );
	T::same( 'Other name', $named['template']['name'], 'the name is stored' );
	$body   = $layout( 'et_body_layout', '[et_pb_post_content][/et_pb_post_content]' );
	remove_shortcode( 'et_pb_post_content' ); // As in a request from an AI client.
	$moved  = $change( array( 'body' => array( 'layout_id' => $body ), 'header' => array( 'visible' => false ), 'footer' => array( 'theme' => true ) ) );
	T::same( array( 'header' => array( 'layout_id' => $header, 'visible' => false ), 'body' => array( 'layout_id' => $body, 'visible' => true ), 'footer' => array( 'layout_id' => 0, 'visible' => true ) ), $moved['template']['layouts'], 'areas change on their own' );
	T::ok( ! isset( $moved['warnings'] ), 'a body with the page content needs no warning', $moved );
	T::same( 1, count( $change( array( 'enabled' => true, 'use_on' => array() ) )['warnings'] ?? array() ), 'a template that is on but used nowhere is pointed out' );
	$change( array( 'enabled' => false, 'use_on' => array( $place ) ) );

	// Divi's cleanup.
	et_theme_builder_trash_draft_and_unused_posts();
	T::same( array( false, false ), array( metadata_exists( 'post', $id, '_et_theme_builder_marked_as_unused' ), metadata_exists( 'post', $body, '_et_theme_builder_marked_as_unused' ) ), 'Divi\'s cleanup keeps the template and its layouts' );

	// Refusals.
	T::refused( $change( array( 'version' => 'old' ) ), 'changed since', 'a stale version is refused' );
	T::refused( $change( array( 'use_on' => array( 'nope' ) ) ), 'not a place', 'an unknown condition is refused' );
	T::refused( $change( array( 'use_on' => array( 'singular:post_type:page:id:' ) ) ), 'not a place', 'a condition that only groups others is refused' );
	T::refused( $change( array( 'exclude_from' => array( 'singular:post_type:page:id:99999999' ) ) ), 'not a place', 'a page that does not exist is refused' );
	T::refused( $run( 'create-template', array( 'name' => 'x', 'use_on' => array( $place ) ) ), 'Other name', 'a condition of another template is refused, and that template is named' );
	T::refused( $run( 'update-template', array( 'template_id' => $default, 'version' => $list()[ $default ]['version'], 'enabled' => false ) ), 'default template', 'the default template is left alone' );
	T::refused( $run( 'update-template', array( 'template_id' => $one, 'version' => 'x' ) ), 'no template', 'only templates are changed' );
	T::refused( $change( array( 'body' => array( 'layout_id' => $header ) ) ), 'body layout', 'a header is not a body' );
	T::refused( $change( array( 'body' => array( 'empty' => true, 'theme' => true ) ) ), 'only one', 'one source for each area' );
	$row = T::post( '[et_pb_row][et_pb_column type="4_4"][/et_pb_column][/et_pb_row]', array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish' ) );
	wp_set_object_terms( $row, 'row', 'layout_type' );
	T::refused( $change( array( 'body' => array( 'library_item_id' => $row ) ) ), 'not a layout or section', 'a row cannot be a template' );

	// Undo.
	$undo   = static function ( $reply, bool $dry_run = false ) {
		return T::run( 'undo-site-change', array( 'change_id' => (string) ( $reply['change_id'] ?? '' ), 'dry_run' => $dry_run ) );
	};
	$before = $list()[ $id ];
	$moved  = $change( array( 'name' => 'Moved', 'enabled' => true, 'use_on' => array( 'search' ), 'header' => array( 'empty' => true ), 'body' => array( 'visible' => false ) ) );
	T::same( array( 'changed', array( 'name', 'enabled', 'use_on', 'header', 'body' ) ), (static function () use ( $moved ) { $item = T::run( 'list-site-changes', array() )['changes'][0]['items'][0]; return array( $item['action'], $item['settings'] ); })(), 'a change of a template is remembered' );
	T::same( $list()[ $id ]['version'], $undo( $moved, true )['templates'][0]['version'] ?? null, 'a dry run leaves the template alone' );
	T::same( $before, $undo( $moved )['templates'][0] ?? null, 'the whole state comes back' );
	$own    = $run( 'create-template', array( 'name' => 'Undo me', 'use_on' => array( '404' ), 'body' => array( 'empty' => true ) ) );
	$own_id = $own['template']['template_id'];
	$own_at = $own['template']['layouts']['body']['layout_id'];
	$on     = $run( 'update-template', array( 'template_id' => $own_id, 'version' => $own['template']['version'], 'enabled' => true ) );
	T::refused( $undo( $own ), 'no longer in place', 'a new template that was turned on is not thrown away' );
	$undo( $on );
	$thrown = $undo( $own );
	T::same( array( true, 'trash', false, false ), array( $thrown['saved'] ?? $thrown, get_post_status( $own_id ), isset( $list()[ $own_id ] ), in_array( (string) $own_id, get_post_meta( $builder, '_et_template' ), true ) ), 'undoing a new template puts it in the Trash' );
	wp_trash_post( $own_at ); // Divi does this a week later.
	update_post_meta( $own_id, '_et_theme_builder_marked_as_unused', '2000-01-01 00:00:00' );
	$again = $undo( $thrown );
	T::same( array( $own['template'], 'publish' ), array( $list()[ $own_id ] ?? $again, get_post_status( $own_at ) ), 'and undoing that brings it back with its layout' );
	et_theme_builder_trash_draft_and_unused_posts();
	T::same( 'publish', get_post_status( $own_id ), 'where Divi\'s cleanup leaves it' );
	T::same( true, $undo( $again )['saved'] ?? null, 'out again' );
	$taker = $run( 'create-template', array( 'name' => 'Taker', 'use_on' => array( '404' ) ) );
	$third = T::run( 'list-site-changes', array() )['changes'][1];
	T::refused( $undo( $third ), 'Taker', 'a place another template took meanwhile is not taken back' );
	T::same( 'trash', get_post_status( $own_id ), 'and the template stays in the Trash' );
	$undo( $taker );
	wp_delete_post( $own_at, true );
	T::refused( $undo( $third ), 'was deleted', 'a layout that is gone for good is noticed' );
	T::role_off( 'administrator', 'theme_builder' );
	wp_set_current_user( T::user( 'administrator' ) );
	T::same( array(), T::run( 'list-site-changes', array() )['changes'], 'Role Editor: without the Theme Builder no template change is shown' );
	T::refused( $undo( $third ), 'no change', 'or undone' );
	T::roles_back();
	wp_set_current_user( $admin );

	// A copy to try a change on.
	$section = '[et_pb_section fb_built="1" _builder_version="4.27.9"][et_pb_row _builder_version="4.27.9"][et_pb_column type="4_4" _builder_version="4.27.9"][/et_pb_column][/et_pb_row][/et_pb_section]';
	$first = $list();
	$main  = current( array_filter( $first, static function ( array $template ): bool { return $template['default']; } ) );
	$head  = T::post( $section, array( 'post_type' => 'et_header_layout', 'post_status' => 'publish', 'post_title' => 'Head' ) );
	update_post_meta( $head, '_et_pb_custom_css', 'a::before{content:"\\\\201C"}' );
	update_post_meta( $head, '_et_pb_ab_subjects', '1' );
	$orig  = $run( 'create-template', array( 'name' => 'Original', 'use_on' => array( '404' ), 'header' => array( 'layout_id' => $head ), 'footer' => array( 'visible' => false ) ) )['template'];
	$copy  = $run( 'create-template', array( 'name' => 'Trial', 'copy_of' => $orig['template_id'] ) );
	$made  = $copy['template'];
	T::same( array( false, array(), $orig['layouts']['footer'], $orig['layouts']['body'] ), array( $made['enabled'], $made['use_on'], $made['layouts']['footer'], $made['layouts']['body'] ), 'a copy is off and used nowhere', $copy );
	$new_head = $made['layouts']['header']['layout_id'];
	T::ok( $new_head > 0 && $new_head !== $head, 'its own layout is a new one' );
	T::same( array( $section, get_post_meta( $head, '_et_pb_custom_css', true ), '' ), array( T::content( $new_head ), get_post_meta( $new_head, '_et_pb_custom_css', true ), get_post_meta( $new_head, '_et_pb_ab_subjects', true ) ), 'with the same content and page settings' );
	T::same( $orig, $list()[ $orig['template_id'] ], 'the original is as before' );
	foreach ( array( array( 'visible' => false ), array( 'empty' => false ) ) as $area ) {
		$part = $run( 'create-template', array( 'name' => 'Part', 'copy_of' => $orig['template_id'], 'header' => $area ) )['template']['layouts']['header'];
		T::same( array( true, $area['visible'] ?? true ), array( ! in_array( $part['layout_id'], array( 0, $head ), true ), $part['visible'] ), 'a copy has its own layout, also when only ' . key( $area ) . ' is sent' );
	}
	$swap = $run( 'update-template', array( 'template_id' => $orig['template_id'], 'version' => $orig['version'], 'header' => array( 'layout_id' => $new_head ) ) );
	T::same( $new_head, $swap['template']['layouts']['header']['layout_id'] ?? null, 'the original can take over the layout of the copy in one call' );
	$undo( $swap );
	T::same( $head, $list()[ $orig['template_id'] ]['layouts']['header']['layout_id'], 'and give it back' );
	T::refused( $run( 'create-template', array( 'name' => 'x', 'copy_of' => 999999 ) ), 'no template', 'an unknown template cannot be copied' );
	$shared = T::post( $section, array( 'post_type' => 'et_footer_layout', 'post_status' => 'publish' ) );
	update_post_meta( $main['template_id'], '_et_footer_layout_id', $shared );
	$follows = $run( 'create-template', array( 'name' => 'Follows' ) )['template'];
	$dry     = $run( 'create-template', array( 'name' => 'Copy', 'copy_of' => $follows['template_id'], 'dry_run' => true ) );
	T::same( $shared, $dry['template']['layouts']['footer']['layout_id'] ?? null, 'a layout of the default template stays shared' );
	T::ok( false !== strpos( implode( ' ', $dry['warnings'] ?? array() ), 'changes the whole site' ), 'and the reply says so', $dry );
	$whole = $run( 'create-template', array( 'name' => 'Copy of the default', 'copy_of' => $main['template_id'] ) )['template'];
	T::ok( ! in_array( $whole['layouts']['footer']['layout_id'], array( 0, $shared ), true ) && ! $whole['default'], 'a copy of the default template has its own' );

	// The Trash.
	$bin    = static function ( int $template, array $input ) use ( $list ) {
		$all = $list() + array_column( T::run( 'list-template-conditions', array( 'trashed' => true ) )['templates'], null, 'template_id' );
		return T::run( 'update-template', array( 'template_id' => $template, 'version' => $all[ $template ]['version'] ?? 'none' ) + $input );
	};
	$tid    = $orig['template_id'];
	T::refused( $bin( $main['template_id'], array( 'trashed' => true ) ), 'default template', 'the default template is not thrown away' );
	$bin( $tid, array( 'enabled' => true ) );
	T::refused( $bin( $tid, array( 'trashed' => true ) ), 'turned on', 'nor one that is on' );
	$bin( $tid, array( 'enabled' => false ) );
	T::refused( $bin( $tid, array( 'trashed' => true, 'name' => 'x' ) ), 'alone', 'the Trash goes alone' );
	T::same( array( false, true ), array( $bin( $tid, array( 'trashed' => true, 'dry_run' => true ) )['saved'] ?? null, isset( $list()[ $tid ] ) ), 'a dry run leaves it' );
	$before = $list()[ $tid ];
	T::same( array( true, false, 'trash' ), array( $bin( $tid, array( 'trashed' => true ) )['trashed'] ?? null, isset( $list()[ $tid ] ), get_post_status( $tid ) ), 'a template goes to the Trash' );
	T::refused( $bin( $tid, array( 'name' => 'x' ) ), 'no template', 'where it is not changed' );
	wp_trash_post( $head );
	$back = $bin( $tid, array( 'trashed' => false ) );
	T::same( array( $before, 'publish' ), array( $list()[ $tid ] ?? $back, get_post_status( $head ) ), 'and comes back with name, conditions and layouts' );
	$bin( $tid, array( 'trashed' => true ) );
	update_post_meta( $tid, '_et_enabled', '1' );
	$taker = $run( 'create-template', array( 'name' => 'Took it', 'use_on' => array( '404' ) ) );
	T::refused( $bin( $tid, array( 'trashed' => false ) ), 'Took it', 'a taken place is noticed' );
	T::same( array( 'trash', array(), false ), array( get_post_status( $tid ), $bin( $tid, array( 'trashed' => false, 'use_on' => array() ) )['template']['use_on'] ?? null, $list()[ $tid ]['enabled'] ?? null ), 'it can come back without its conditions, and always turned off' );
	et_theme_builder_trash_draft_and_unused_posts();
	T::same( array( 'publish', 'publish' ), array( get_post_status( $tid ), get_post_status( $head ) ), 'Divi\'s cleanup leaves it' );

	// Places that are gone since, and an account that may not post any HTML.
	$left  = T::post( '', array( 'post_status' => 'publish' ) );
	$stay  = T::post( '', array( 'post_status' => 'publish' ) );
	$at    = array( "singular:post_type:page:id:$left", "singular:post_type:page:id:$stay" );
	$code  = '[et_pb_code]<script>1</script><iframe src="https://example.com"></iframe>[/et_pb_code]';
	$embed = T::post( $code, array( 'post_type' => 'et_footer_layout', 'post_status' => 'publish' ) );
	$place = $run( 'create-template', array( 'name' => 'Places', 'use_on' => $at, 'footer' => array( 'layout_id' => $embed ) ) )['template']['template_id'];
	$named = $bin( $place, array( 'name' => 'Places 2' ) );
	wp_set_current_user( T::user( 'administrator' ) );
	$twin = $run( 'create-template', array( 'name' => 'Twin', 'copy_of' => $place ) );
	T::same( array( $code, false ), array( T::content( $twin['template']['layouts']['footer']['layout_id'] ), strpos( implode( ' ', $twin['warnings'] ?? array() ), 'differs' ) ), 'a copy keeps code this account could not post' );
	wp_set_current_user( $admin );
	wp_trash_post( $left );
	T::same( array( true, 'Places', $at ), array( $undo( $named )['saved'] ?? null, $list()[ $place ]['name'], $list()[ $place ]['use_on'] ), 'a rename can be undone after a page of the template went to the Trash' );
	$binned = $bin( $place, array( 'trashed' => true ) );
	T::same( array( true, $at ), array( $undo( $binned )['saved'] ?? null, $list()[ $place ]['use_on'] ?? null ), 'so can moving it to the Trash' );
	$bin( $place, array( 'trashed' => true ) );
	T::same( array( true, $at ), array( $bin( $place, array( 'trashed' => false ) )['saved'] ?? null, $list()[ $place ]['use_on'] ?? null ), 'and it can be restored with its places' );
	$bin( $place, array( 'trashed' => true ) );
	wp_trash_post( $embed );
	$lock = Divi4_MCP\Bridge::lock( $embed );
	T::refused( $bin( $place, array( 'trashed' => false ) ), 'being saved', 'a template is not restored while its layout is being saved' );
	Divi4_MCP\Bridge::unlock( $embed, $lock );
	T::same( array( true, $at, $code ), array( $bin( $place, array( 'trashed' => false ) )['saved'] ?? null, $list()[ $place ]['use_on'] ?? null, T::content( $embed ) ), 'and the same call works afterwards' );
	$moved = $bin( $place, array( 'use_on' => array() ) );
	T::refused( $undo( $moved ), 'not a place', 'but a place that is gone is not given back' );
	wp_set_current_user( T::user( 'administrator' ) );
	$named = $bin( $place, array( 'name' => 'Food & Wine' ) );
	$again = $bin( $place, array( 'name' => 'Other' ) );
	T::same( true, $undo( $again )['saved'] ?? null, 'a name with & can be put back' );
	$bin( $place, array( 'trashed' => true ) );
	wp_set_current_user( $admin );
	wp_trash_post( $embed );
	T::same( $code, T::content( $embed ), 'the footer holds code' );
	wp_set_current_user( T::user( 'administrator' ) );
	T::same( array( true, 'publish', $code ), array( $bin( $place, array( 'trashed' => false ) )['saved'] ?? null, get_post_status( $embed ), T::content( $embed ) ), 'a layout from the Trash keeps code this account could not post' );
	$bin( $place, array( 'trashed' => true ) );
	wp_set_current_user( $admin );
	wp_delete_post( $embed, true );
	T::refused( $bin( $place, array( 'trashed' => false, 'footer' => array( 'visible' => true ) ) ), 'was deleted', 'a layout that is gone is noticed, also when only visible is sent' );

	// Restored with other values, then undone.
	$both = $run( 'create-template', array( 'name' => 'Both', 'use_on' => array( "singular:post_type:page:id:$stay" ) ) )['template']['template_id'];
	$bin( $both, array( 'trashed' => true ) );
	$back   = $bin( $both, array( 'trashed' => false, 'name' => 'Both 2', 'use_on' => array(), 'footer' => array( 'visible' => false ) ) );
	$undone = $undo( $back );
	$old    = array_column( T::run( 'list-template-conditions', array( 'trashed' => true ) )['templates'], null, 'template_id' )[ $both ] ?? null;
	T::same( array( true, 'Both', array( "singular:post_type:page:id:$stay" ), true ), array( is_wp_error( $undone ) ? $undone->get_error_message() : $undone['saved'], $old['name'] ?? null, $old['use_on'] ?? null, $old['layouts']['footer']['visible'] ?? null ), 'undoing a restore with other values puts the old ones back in the Trash' );
	$again = $undo( $undone );
	T::same( array( true, 'Both 2', array(), false ), array( is_wp_error( $again ) ? $again->get_error_message() : $again['saved'], $list()[ $both ]['name'] ?? null, $list()[ $both ]['use_on'] ?? null, $list()[ $both ]['layouts']['footer']['visible'] ?? null ), 'and that can be undone as well' );

	// Someone has the Theme Builder open.
	apply_filters( 'heartbeat_received', array(), array(), 'divi_page_et_theme_builder' );
	T::refused( $change( array( 'enabled' => true ) ), 'Theme Builder open', 'changes wait while the Theme Builder is open' );
	T::ok( ! empty( $change( array( 'enabled' => true, 'dry_run' => true ) )['warnings'] ), 'a dry run warns instead' );
	delete_post_meta( $builder, '_edit_lock' );
	$draft      = wp_insert_post( array( 'post_type' => 'et_theme_builder', 'post_status' => 'auto-draft' ) );
	T::$posts[] = $draft;
	T::ok( false !== strpos( implode( ' ', $change( array( 'name' => 'Other name' ) )['warnings'] ?? array() ), 'unsaved draft' ), 'an unsaved draft is pointed out' );
	wp_delete_post( $draft, true );

	// Accounts. None of these may reach Divi's wp_die().
	foreach ( array( 'editor', 'author' ) as $role ) {
		wp_set_current_user( T::user( $role ) );
		T::ok( is_wp_error( T::run( 'list-template-conditions', array() ) ) && is_wp_error( $run( 'create-template', array( 'name' => 'x' ) ) ), "$role: a clear error" );
	}
	wp_set_current_user( T::user( 'administrator' ) );
	T::role_off( 'administrator', 'theme_builder' );
	T::refused( $run( 'create-template', array( 'name' => 'x' ) ), 'cannot use', 'Role Editor: Theme Builder' );
	T::roles_back();
	T::same( true, $change( array( 'name' => 'By a site administrator' ) )['saved'] ?? null, 'an administrator of the site can change templates' );

	wp_set_current_user( $admin );
	wp_delete_post( $builder, true );

	// A Theme Builder without a default template, as on a site that never used it.
	$empty = wp_insert_post(
		array(
			'post_type'   => 'et_theme_builder',
			'post_status' => 'publish',
			'post_title'  => 'divi4-mcp test',
			'post_date'   => gmdate( 'Y-m-d H:i:s', time() + 120 ),
		)
	);
	T::$posts[] = $empty;
	wp_publish_post( $empty );
	T::same( $empty, Divi4_MCP\Open_Builders::theme_builder_id(), 'the test has an empty Theme Builder' );
	$reply = $run( 'create-template', array( 'name' => 'first', 'use_on' => array( '404' ), 'footer' => array( 'empty' => true ) ) );
	$all   = array_values( $list() );
	T::ok( false !== strpos( implode( ' ', $reply['warnings'] ?? array() ), 'no default template' ), 'the reply says that a default template is added', $reply );
	T::same( array( true, false ), array_column( $all, 'default' ), 'the first template gets a default template before it', $reply );
	T::$posts[] = $all[0]['template_id'];
	T::same( array( true, array( 0, 0, 0 ) ), array( $all[0]['enabled'], array_column( $all[0]['layouts'], 'layout_id' ) ), 'which holds no layouts' );
	T::same( array( 0, 0 ), $used( $one ), 'and changes no page' );
	$run( 'create-template', array( 'name' => 'second', 'use_on' => array( 'search' ) ) );
	T::same( array( true, false, false ), array_column( array_values( $list() ), 'default' ), 'and is added once' );
};
