<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	$layout = static function ( int $id ): array {
		return Divi4_MCP\Bridge::items( T::content( $id ) );
	};
	$types  = static function ( array $items ): array {
		return array_column( $items, 'tag' );
	};

	// New page.
	$input = array(
		'title'    => 'It\'s "new" \ tiếng Việt 🐎',
		'sections' => array( array( 'rows' => array( '1_2,1_2', '4_4' ) ), array( 'type' => 'fullwidth' ), array() ),
	);
	$count = (int) wp_count_posts( 'page' )->draft;
	$dry   = T::run( 'create-page', $input + array( 'dry_run' => true ) );
	T::same( false, $dry['saved'] ?? null, 'create-page dry run saves nothing', $dry );
	wp_cache_flush();
	T::same( $count, (int) wp_count_posts( 'page' )->draft, 'create-page dry run creates no post' );
	$page = T::run( 'create-page', $input );
	$id   = (int) $page['post_id'];
	T::same( $dry['added'], $page['added'], 'the dry run announces the same elements' );
	T::same( '0.0.1', $page['added'][0]['children'][0]['children'][1]['address'], 'columns are addressed' );
	T::same( $input['title'], get_post( $id )->post_title, 'the title keeps quotes, backslash and Unicode' );
	T::same( 'draft', get_post_status( $id ), 'a new page is a draft' );
	T::same( array( 'on', 'page', 'off' ), array( get_post_meta( $id, '_et_pb_use_builder', true ), get_post_meta( $id, '_et_pb_built_for_post_type', true ), get_post_meta( $id, '_et_pb_show_page_creation', true ) ), 'same meta as a page saved in the Visual Builder' );
	T::same( T::version( $id ), $page['version'], 'the returned version is current' );
	T::refused( T::run( 'create-page', array( 'post_type' => 'et_pb_layout' ) + $input ), 'not available', 'Library items are not pages' );
	T::ok( is_wp_error( T::run( 'create-page', array( 'post_type' => 'nope' ) + $input ) ), 'an unknown post type is refused' );
	T::refused( T::run( 'create-page', array( 'title' => ' <b></b> ' ) + $input ), 'title', 'an empty title is refused' );
	$post = T::run( 'create-page', array( 'post_type' => 'post' ) + $input );
	T::same( 'post', get_post_type( $post['post_id'] ?? 0 ), 'works for posts' );

	// Sections: first edit of a page that has no revision yet.
	$before  = T::content( $id );
	$section = array(
		'post_id'  => $id,
		'version'  => $page['version'],
		'position' => 1,
		'sections' => array( array( 'rows' => array( '1_3,2_3' ) ) ),
	);
	$state   = static function () use ( $id ): array {
		wp_cache_flush();
		return array( T::content( $id ), get_post( $id )->post_modified_gmt, count( wp_get_post_revisions( $id ) ) );
	};
	$was     = $state();
	$dry     = T::run( 'add-section', $section + array( 'dry_run' => true ) );
	T::same( $was, $state(), 'add-section dry run changes nothing' );
	$added = T::run( 'add-section', $section );
	T::same( $dry['added'], $added['added'], 'dry run and save agree' );
	T::same( '1', $added['added'][0]['address'], 'the section is where it was asked' );
	T::same( $before, (string) get_post( $added['restore_revision_id'] ?? 0 )->post_content, 'the returned revision holds the content before the edit' );
	$after = T::content( $id );
	$at    = strpos( $after, '[et_pb_row column_structure="1_3,2_3"' );
	$start = strrpos( substr( $after, 0, $at ), '[et_pb_section' );
	$end   = strpos( $after, '[/et_pb_section]', $at ) + 16;
	T::same( $before, substr( $after, 0, $start ) . substr( $after, $end ), 'every other byte is unchanged' );
	T::refused( T::run( 'add-section', $section ), 'changed since', 'an old version is refused' );
	wp_restore_post_revision( $added['restore_revision_id'] );
	T::same( $before, T::content( $id ), 'restoring the revision brings the page back' );

	// Rows.
	$version = T::version( $id );
	$row     = T::run( 'add-row', array( 'post_id' => $id, 'version' => $version, 'section' => '2', 'position' => 0, 'rows' => array( '1_4,3_4', '4_4' ) ) );
	T::same( array( '2.0', '2.1' ), array_column( $row['added'], 'address' ), 'two rows at the top of section 2' );
	T::same( 3, count( $layout( $id )[2]['children'] ), 'the section keeps its own row' );
	T::refused( T::run( 'add-row', array( 'post_id' => $id, 'version' => $row['version'], 'section' => '1', 'rows' => array( '4_4' ) ) ), 'fullwidth', 'a fullwidth section takes no rows' );
	T::refused( T::run( 'add-row', array( 'post_id' => $id, 'version' => $row['version'], 'section' => '9', 'rows' => array( '4_4' ) ) ), 'no element', 'an unknown address is refused' );
	T::ok( is_wp_error( T::run( 'add-row', array( 'post_id' => $id, 'version' => $row['version'], 'section' => '0.0', 'rows' => array( '4_4' ) ) ) ), 'a row address is not a section' );

	// Content that could confuse a parser.
	$tricky = '[et_pb_section fb_built="1" _builder_version="4.27.9"][et_pb_row _builder_version="4.27.9"][et_pb_column type="4_4" _builder_version="4.27.9"][et_pb_code _builder_version="4.27.9"]Ngựa đua 🐎 [et_pb_section and \\ "quotes" %22 [/et_pb_code][et_pb_text _builder_version="4.27.9"]<p>Đường &amp; phố</p>[/et_pb_text][/et_pb_column][/et_pb_row][/et_pb_section]';
	$id2    = T::post( $tricky );
	foreach ( array( 0, 1, 2 ) as $position ) {
		$reply = T::run( 'add-section', array( 'post_id' => $id2, 'version' => T::version( $id2 ), 'position' => $position, 'sections' => array( array( 'type' => 'fullwidth' ) ) ) );
		T::same( (string) $position, $reply['added'][0]['address'] ?? $reply, 'position ' . $position . ' beside code with a stray tag' );
	}
	T::same( 1, substr_count( T::content( $id2 ), $tricky ), 'the original section is intact, byte for byte' );

	// Pages this plugin must leave alone.
	$classic = T::post( '' );
	wp_update_post( array( 'ID' => $classic, 'post_content' => '<!-- wp:paragraph --><p>Hi</p><!-- /wp:paragraph -->' ) );
	T::refused( T::run( 'add-section', array( 'post_id' => $classic, 'version' => T::version( $classic ), 'sections' => array( array() ) ) ), 'not a Divi 4 layout', 'other content is not overwritten' );
	$empty = T::post( '' );
	$reply = T::run( 'add-section', array( 'post_id' => $empty, 'version' => T::version( $empty ), 'sections' => array( array() ) ) );
	T::same( true, $reply['saved'] ?? null, 'an empty page can be started' );
	T::same( 'on', get_post_meta( $empty, '_et_pb_use_builder', true ), 'and Divi is switched on for it' );
	$global = T::post( '[et_pb_section fb_built="1" global_module="999" _builder_version="4.27.9"][/et_pb_section]' );
	T::refused( T::run( 'add-row', array( 'post_id' => $global, 'version' => T::version( $global ), 'section' => '0', 'rows' => array( '4_4' ) ) ), 'global', 'a global section is edited in the Library' );

	// Open editors.
	$other = T::user( 'administrator' );
	foreach ( array( 'another account' => $other, 'the same account' => $admin ) as $who => $user ) {
		update_post_meta( $id, '_edit_lock', time() . ':' . $user );
		$edit = array( 'post_id' => $id, 'version' => T::version( $id ), 'sections' => array( array() ) );
		$was  = $state();
		T::refused( T::run( 'add-section', $edit ), 'open in the editor', 'refused while ' . $who . ' has the page open' );
		T::same( $was, $state(), 'nothing changed' );
		T::ok( ! empty( T::run( 'add-section', $edit + array( 'dry_run' => true ) )['warnings'] ), 'a dry run warns instead' );
	}
	delete_post_meta( $id, '_edit_lock' );
	$lock = Divi4_MCP\Bridge::lock( $id );
	T::refused( T::run( 'add-section', $edit ), 'being saved', 'refused while another call saves the page' );
	Divi4_MCP\Bridge::unlock( $id, $lock );
	T::same( true, T::run( 'add-section', array( 'version' => T::version( $id ) ) + $edit )['saved'] ?? null, 'the lock is released after a refusal' );

	// Accounts.
	$page_edit = array( 'post_id' => $id, 'version' => T::version( $id ), 'sections' => array( array() ) );
	foreach ( array( 'contributor', 'subscriber', 'author' ) as $role ) {
		wp_set_current_user( T::user( $role ) );
		T::ok( is_wp_error( T::run( 'add-section', $page_edit ) ), $role . ' cannot edit a page of someone else' );
		T::ok( is_wp_error( T::run( 'create-page', $input ) ), $role . ' cannot create pages' );
	}
	wp_set_current_user( 0 );
	T::ok( is_wp_error( T::run( 'create-page', $input ) ), 'a visitor cannot create pages' );
	wp_set_current_user( T::user( 'editor' ) );
	$locked = T::post( '[et_pb_section fb_built="1" locked="on" _builder_version="4.27.9"][/et_pb_section]' );
	foreach ( array( 'use_visual_builder', 'add_module' ) as $permission ) {
		T::role_off( 'editor', $permission );
		T::refused( T::run( 'add-section', $page_edit ), 'Role Editor', 'editor without ' . $permission . ' cannot add' );
		T::refused( T::run( 'create-page', $input ), 'Role Editor', 'editor without ' . $permission . ' cannot create' );
	}
	T::role_off( 'editor', 'divi_builder_control' );
	T::refused( T::run( 'create-page', $input ), 'Role Editor', 'editor without Toggle Divi Builder cannot start a page' );
	T::role_off( 'editor', 'lock_module' );
	T::refused( T::run( 'add-row', array( 'post_id' => $locked, 'version' => T::version( $locked ), 'section' => '0', 'rows' => array( '4_4' ) ) ), 'locked', 'editor without Lock Item cannot add to a locked section' );
	T::roles_back();
	T::same( true, T::run( 'add-section', $page_edit )['saved'] ?? null, 'an editor with default Divi permissions can add' );

	if ( ! current_user_can( 'unfiltered_html' ) ) {
		$frame  = '[et_pb_section fb_built="1" _builder_version="4.27.9"][et_pb_row _builder_version="4.27.9"][et_pb_column type="4_4" _builder_version="4.27.9"][et_pb_code _builder_version="4.27.9"]<iframe src="https://example.com/"></iframe>[/et_pb_code][/et_pb_column][/et_pb_row][/et_pb_section]';
		$editor = get_current_user_id();
		wp_set_current_user( $admin );
		$framed = T::post( $frame );
		wp_set_current_user( $editor );
		T::refused( T::run( 'add-section', array( 'post_id' => $framed, 'version' => T::version( $framed ), 'sections' => array( array() ) ) ), 'save filters', 'refused when saving would strip HTML elsewhere on the page' );
		T::same( $frame, T::content( $framed ), 'the iframe is still there' );
	}
};
