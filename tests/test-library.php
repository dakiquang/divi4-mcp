<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	$b     = '_builder_version="4.27.9" _module_preset="default"';
	$tricky = '<p style="color:red">"nháy" \\ \\n %22 &#91;x&#93; tiếng Việt 🐎 $1 {"a":"b"}</p>';
	$text  = "[et_pb_text admin_label=\"T\" $b link=\"%22a%22\"]{$tricky}[/et_pb_text]";
	$blurb = "[et_pb_blurb title=\"B\" $b][/et_pb_blurb]";
	$slide = "[et_pb_fullwidth_header title=\"H\" $b][/et_pb_fullwidth_header]";
	$row   = "[et_pb_row column_structure=\"1_2,1_2\" $b][et_pb_column type=\"1_2\" $b]{$text}{$blurb}[/et_pb_column][et_pb_column type=\"1_2\" $b][/et_pb_column][/et_pb_row]";
	$page  = "[et_pb_section fb_built=\"1\" $b]{$row}[/et_pb_section]\n\n[et_pb_section fb_built=\"1\" fullwidth=\"on\" $b]{$slide}[/et_pb_section]";
	$id    = T::post( $page );
	$tag   = 'Mẫu "' . wp_rand() . '" \\ x';
	T::$terms['layout_category'] = 'divi4-mcp test';
	$save  = static function ( array $input ) use ( $id, $tag ) {
		$reply = T::run( 'create-library-item', $input + array( 'post_id' => $id, 'version' => T::version( $id ), 'name' => $tag, 'categories' => array( 'divi4-mcp test' ) ) );
		if ( is_array( $reply ) && isset( $reply['item_id'] ) ) {
			T::$posts[] = $reply['item_id'];
		}
		return $reply;
	};
	$terms = static function ( int $item, string $taxonomy ): array {
		return wp_get_object_terms( $item, $taxonomy, array( 'fields' => 'slugs' ) );
	};

	// Saving.
	$count = (int) wp_count_posts( 'et_pb_layout' )->publish;
	$dry   = $save( array( 'address' => '0.0', 'dry_run' => true ) );
	wp_cache_flush();
	T::same( array( false, $count, false ), array( $dry['saved'] ?? null, (int) wp_count_posts( 'et_pb_layout' )->publish, get_term_by( 'name', 'divi4-mcp test', 'layout_category' ) ), 'a dry run stores no item and no category' );
	$items = array(
		'layout'    => $save( array() ),
		'section'   => $save( array( 'address' => '0' ) ),
		'row'       => $save( array( 'address' => '0.0' ) ),
		'module'    => $save( array( 'address' => '0.0.0.0' ) ),
		'fullwidth' => $save( array( 'address' => '1.0' ) ),
	);
	$bytes = array(
		'layout'    => $page,
		'section'   => "[et_pb_section fb_built=\"1\" $b]{$row}[/et_pb_section]",
		'row'       => $row,
		'module'    => $text,
		'fullwidth' => $slide,
	);
	foreach ( $bytes as $kind => $expected ) {
		$item = is_array( $items[ $kind ] ) ? $items[ $kind ]['item_id'] : 0;
		T::same( $expected, $item ? T::content( $item ) : $items[ $kind ], "a saved $kind has the bytes of the page" );
		T::same( array( array( 'fullwidth' === $kind ? 'module' : $kind ), array( 'not_global' ), array( 'fullwidth' === $kind ? 'fullwidth' : 'regular' ), array( 'divi4-mcp-test' ) ), array( $terms( $item, 'layout_type' ), $terms( $item, 'scope' ), $terms( $item, 'module_width' ), $terms( $item, 'layout_category' ) ), "a saved $kind has the terms Divi gives it" );
	}
	T::same( $page, T::content( $id ), 'saving does not touch the page' );
	T::same( $tag, get_post( $items['row']['item_id'] )->post_title, 'the name keeps quotes and backslash' );
	T::same( array( '1_2,1_2', 'et_pb_text' ), array( get_post_meta( $items['row']['item_id'], '_et_pb_row_layout', true ), get_post_meta( $items['module']['item_id'], '_et_pb_module_type', true ) ), 'row and module meta as Divi stores it' );
	T::refused( $save( array( 'address' => '0.0.0' ) ), 'The Library stores', 'a column cannot be saved' );
	T::refused( $save( array( 'address' => '9' ) ), 'no element', 'an unknown address is refused' );
	T::refused( $save( array( 'version' => 'old', 'address' => '0' ) ), 'changed since', 'a stale version is refused' );

	// Divi's own Library query finds them.
	$found = wp_list_pluck( et_pb_retrieve_templates( 'row', '', 'false', '0', 'page' ), 'ID' );
	T::ok( in_array( $items['row']['item_id'], $found, true ), 'the builder lists the saved row' );

	// Listing.
	$list = T::run( 'list-library-items', array( 'category' => 'divi4-mcp test', 'per_page' => 2 ) );
	T::same( array( 5, 2 ), array( $list['total'], count( $list['items'] ) ), 'list by category, paged' );
	$list = T::run( 'list-library-items', array( 'category' => 'divi4-mcp-test', 'type' => 'module' ) );
	T::same( array( 'et_pb_text', 'et_pb_fullwidth_header' ), array_column( $list['items'], 'module' ), 'list by type' );
	T::same( $tag, $list['items'][0]['name'], 'names are returned as typed' );
	T::same( 0, T::run( 'list-library-items', array( 'category' => 'no such category' ) )['total'], 'an unknown category lists nothing' );
	T::same( 0, T::run( 'list-library-items', array( 'category' => 'divi4-mcp test', 'global' => true ) )['total'], 'none of them is global' );

	// Using.
	$apply = static function ( int $post, string $kind, array $input = array() ) use ( $items ) {
		return T::run( 'apply-library-item', $input + array( 'post_id' => $post, 'version' => T::version( $post ), 'item_id' => is_numeric( $kind ) ? (int) $kind : $items[ $kind ]['item_id'] ) );
	};
	$empty = T::post( '' );
	$reply = $apply( $empty, 'layout' );
	T::same( array( true, $page ), array( $reply['saved'] ?? $reply, T::content( $empty ) ), 'a layout fills an empty page byte for byte' );
	T::same( 'on', get_post_meta( $empty, '_et_pb_use_builder', true ), 'the empty page now uses the builder' );
	$reply = $apply( $empty, 'section', array( 'position' => 0 ) );
	T::same( $bytes['section'] . $page, T::content( $empty ), 'a section goes in front' );
	T::same( '0', $reply['added'][0]['address'] ?? $reply, 'its address is returned' );
	$apply( $empty, 'row', array( 'parent' => '0', 'position' => 0 ) );
	T::same( "[et_pb_section fb_built=\"1\" $b]{$row}{$row}[/et_pb_section]" . $page, T::content( $empty ), 'a row goes into a section' );
	$apply( $empty, 'module', array( 'parent' => '0.0.1' ) );
	$filled = str_replace( "[et_pb_column type=\"1_2\" $b][/et_pb_column]", "[et_pb_column type=\"1_2\" $b]{$text}[/et_pb_column]", $row );
	T::same( "[et_pb_section fb_built=\"1\" $b]{$filled}{$row}[/et_pb_section]" . $page, T::content( $empty ), 'a module goes into an empty column' );
	$at    = T::content( $empty );
	$apply( $empty, 'module', array( 'parent' => '0.1.0', 'position' => 1 ) );
	T::same( "[et_pb_section fb_built=\"1\" $b]{$filled}" . str_replace( $text . $blurb, $text . $text . $blurb, $row ) . '[/et_pb_section]' . $page, T::content( $empty ), 'a module goes between modules' );
	T::refused( $apply( $empty, 'module', array( 'parent' => '0.1' ) ), 'column', 'a module does not go into a row' );
	T::refused( $apply( $empty, 'fullwidth', array( 'parent' => '0.1.0' ) ), 'fullwidth section', 'a fullwidth module does not go into a column' );
	T::refused( $apply( $empty, 'module' ), '"parent"', 'a module needs a parent' );
	T::refused( $apply( $empty, 'section', array( 'parent' => '0' ) ), 'leave out', 'a section takes no parent' );
	T::refused( $apply( $empty, 'row', array( 'parent' => '1', 'mode' => 'replace' ) ), 'replace', 'a row cannot replace a page' );
	$fullwidth = $apply( $id, 'fullwidth', array( 'parent' => '1' ) );
	T::same( str_replace( $slide, $slide . $slide, $page ), T::content( $id ), 'a fullwidth module goes into a fullwidth section' );
	$was   = T::content( $empty );
	T::same( false, $apply( $empty, 'section', array( 'mode' => 'replace', 'dry_run' => true ) )['saved'] ?? null, 'replace can be tried first' );
	T::same( $was, T::content( $empty ), 'and changes nothing then' );
	$reply = $apply( $empty, 'section', array( 'mode' => 'replace' ) );
	T::same( $bytes['section'], T::content( $empty ), 'replace swaps the whole layout' );
	T::same( $was, get_post( $reply['restore_revision_id'] ?? 0 )->post_content ?? null, 'the replaced layout is in a revision' );
	T::refused( $apply( $empty, (string) $id ), 'no published', 'a page is not a Library item' );

	// Global items stay linked, the way the Visual Builder links them.
	$global = array();
	foreach ( array( 'section', 'row', 'module' ) as $kind ) {
		$scope_id = $save( array( 'address' => array( 'section' => '0', 'row' => '0.0', 'module' => '0.0.0.0' )[ $kind ] ) )['item_id'];
		wp_set_object_terms( $scope_id, 'global', 'scope' );
		$global[ $kind ] = $scope_id;
		if ( 'module' === $kind ) {
			T::refused( $apply( $id, (string) $scope_id, array( 'parent' => '0.0.0' ) ), 'old Divi version', 'a global module without sync settings is refused' );
			update_post_meta( $scope_id, '_et_pb_excluded_global_options', '[]' );
		}
		$target          = T::post( "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b][/et_pb_column][/et_pb_row][/et_pb_section]" );
		$reply           = $apply( $target, (string) $scope_id, array_filter( array( 'parent' => array( 'row' => '0', 'module' => '0.0.0' )[ $kind ] ?? null ), 'is_string' ) );
		T::same( 1, substr_count( T::content( $target ), " global_module=\"{$scope_id}\"]" ), "a global $kind is linked once" );
		$html = static function () use ( $target ): string {
			return do_shortcode( T::content( $target ) );
		};
		T::ok( false === strpos( $html(), 'CHANGED-IN-LIBRARY' ), "global $kind: before the change" );
		wp_update_post( wp_slash( array( 'ID' => $scope_id, 'post_content' => str_replace( 'tiếng Việt', 'CHANGED-IN-LIBRARY', T::content( $scope_id ) ) ) ) );
		T::ok( false !== strpos( $html(), 'CHANGED-IN-LIBRARY' ), "a page follows the global $kind it uses", substr( $html(), 0, 300 ) );
		T::refused( T::run( 'create-library-item', array( 'post_id' => $target, 'version' => T::version( $target ), 'name' => 'x', 'address' => $reply['added'][0]['address'] ) ), 'global Library item', "a used global $kind is not saved again" );
	}
	T::refused( $apply( $global['row'], (string) $global['section'] ), 'cannot hold a global item', 'global items are not nested in Library items' );
	T::refused( $apply( $global['section'], (string) $global['section'] ), 'cannot hold a global item', 'an item is not put into itself' );

	// Broken items.
	$bad = static function ( string $type, string $content ): string {
		$post = T::post( $content, array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish' ) );
		wp_set_object_terms( $post, $type, 'layout_type' );
		return (string) $post;
	};
	T::refused( $apply( $empty, $bad( 'section', $row ) ), 'something else', 'a row stored as a section is refused' );
	T::refused( $apply( $empty, $bad( 'section', 'text ' . $bytes['section'] ) ), 'something else', 'loose text is refused' );
	T::refused( $apply( $empty, $bad( 'layout', '<p>x</p>' ) ), 'no Divi 4 element', 'an item without elements is refused' );

	// Accounts.
	$editor = T::user( 'editor' );
	wp_set_current_user( $editor );
	T::same( true, $apply( $empty, 'section' )['saved'] ?? null, 'an editor can use an item' );
	foreach ( array( 'divi_library' => 'Divi Library', 'add_library' => 'Add From Library', 'et_pb_blurb' => 'Module Use' ) as $permission => $label ) {
		T::role_off( 'editor', $permission );
		T::refused( $apply( $empty, 'section' ), $label, "Role Editor: without $permission nothing is added" );
	}
	T::role_off( 'editor', 'divi_library' );
	T::refused( T::run( 'list-library-items', array() ), 'Divi Library', 'Role Editor: nothing is listed without the Library' );
	T::role_off( 'editor', 'save_library' );
	T::refused( $save( array( 'address' => '0' ) ), 'Save To Library', 'Role Editor: nothing is saved without Save To Library' );
	T::role_off( 'editor', 'lock_module' );
	$locked = T::post( str_replace( 'admin_label="T"', 'admin_label="T" locked="on"', $page ) );
	T::refused( $apply( $locked, 'section', array( 'mode' => 'replace' ) ), 'locked', 'a locked element is not replaced away' );
	T::roles_back();
	wp_set_current_user( T::user( 'subscriber' ) );
	T::ok( is_wp_error( T::run( 'list-library-items', array() ) ), 'a subscriber lists nothing' );
	T::ok( is_wp_error( $apply( $empty, 'section' ) ), 'a subscriber adds nothing' );

	// HTML this account may not save.
	wp_set_current_user( $admin );
	$script = T::post( "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b][et_pb_code $b]<script>1</script>[/et_pb_code][/et_pb_column][/et_pb_row][/et_pb_section]" );
	$item   = $save( array( 'post_id' => $script, 'version' => T::version( $script ) ) )['item_id'];
	$author = T::user( 'author' );
	wp_set_current_user( $author );
	$own = T::post( '', array( 'post_author' => $author, 'post_type' => 'post' ) );
	T::ok( is_wp_error( $apply( $own, (string) $item ) ), 'an item with a script is refused for an account that may not save scripts' );
	T::same( '', T::content( $own ), 'and nothing is stored' );

	// Name, categories, tags and Trash.
	wp_set_current_user( $admin );
	delete_option( Divi4_MCP\Site_Changes::OPTION );
	T::$terms['layout_tag'] = 'divi4-mcp tag';
	$see    = static function ( int $item, bool $trashed = false ): ?array {
		$all = T::run( 'list-library-items', array( 'per_page' => 100, 'trashed' => $trashed ) );
		return array_column( $all['items'], null, 'item_id' )[ $item ] ?? null;
	};
	$change = static function ( int $item, array $input ) use ( $see ) {
		return T::run( 'update-library-item', array( 'item_id' => $item, 'version' => ( $see( $item ) ?? $see( $item, true ) )['version'] ?? 'none' ) + $input );
	};
	$undo   = static function ( $reply ) {
		return T::run( 'undo-site-change', array( 'change_id' => (string) ( $reply['change_id'] ?? '' ) ) );
	};
	$code   = "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b][et_pb_code $b]<script>var a = \"\\\\n\";</script>[/et_pb_code][/et_pb_column][/et_pb_row][/et_pb_section]";
	$own    = T::post( $code, array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish', 'post_title' => 'Old name' ) );
	$start  = $see( $own );
	$dry    = $change( $own, array( 'name' => 'New', 'tags' => array( 'divi4-mcp tag' ), 'dry_run' => true ) );
	T::same( array( false, 'New', $start, false ), array( $dry['saved'] ?? $dry, $dry['item']['name'] ?? null, $see( $own ), get_term_by( 'name', 'divi4-mcp tag', 'layout_tag' ) ), 'a dry run changes no item and creates no tag' );
	$filter = static function ( $content ) {
		return str_replace( 'script', 'removed', $content );
	};
	add_filter( 'content_save_pre', $filter );
	$name    = 'Tên "mới" \\ & co';
	$renamed = $change( $own, array( 'name' => $name, 'categories' => array( 'DIVI4-MCP test' ), 'tags' => array( 'divi4-mcp tag', ' divi4-mcp tag ' ) ) );
	remove_filter( 'content_save_pre', $filter );
	$now = $see( $own );
	T::same( array( $name, array( 'divi4-mcp test' ), array( 'divi4-mcp tag' ) ), array( $now['name'], $now['categories'], $now['tags'] ), 'name, categories and tags are changed', $renamed );
	T::same( $code, T::content( $own ), 'the content keeps every byte, whatever filters content that is saved' );
	T::same( $now['version'], $renamed['item']['version'] ?? null, 'the reply has the version for the next change' );
	T::refused( T::run( 'update-library-item', array( 'item_id' => $own, 'version' => $start['version'], 'name' => 'x' ) ), 'changed since', 'a stale version is refused' );
	T::refused( $change( $own, array() ), 'changes nothing', 'an empty change is refused' );
	T::refused( $change( $own, array( 'trashed' => true, 'name' => 'x' ) ), 'alone', 'the Trash goes alone' );
	$gone = $change( $own, array( 'trashed' => true ) );
	T::same( array( true, null, true ), array( $gone['saved'] ?? $gone, $see( $own ), $see( $own, true )['trashed'] ?? null ), 'an item goes to the Trash and is listed there' );
	T::refused( $change( $own, array( 'name' => 'x' ) ), 'in the Trash', 'an item in the Trash is not renamed' );
	$back = $change( $own, array( 'trashed' => false ) );
	T::same( array( 'publish', $now['name'], $now['categories'], $now['tags'], $code ), array( get_post_status( $own ), $see( $own )['name'] ?? $back, $see( $own )['categories'], $see( $own )['tags'], T::content( $own ) ), 'and comes back as it was' );
	$undo( $back );
	T::same( 'trash', get_post_status( $own ), 'undoing the restore throws it away again' );
	$undo( $gone );
	T::same( 'publish', get_post_status( $own ), 'an older change that is in place again can be undone' );
	T::same( true, $undo( $renamed )['saved'] ?? null, 'names are undone' );
	T::same( array( 'Old name', array(), array() ), array( $see( $own )['name'], $see( $own )['categories'], $see( $own )['tags'] ), 'with categories and tags' );

	// A global item in use.
	$global = T::post( $text, array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish', 'post_title' => 'Global' ) );
	wp_set_object_terms( $global, 'global', 'scope' );
	wp_set_object_terms( $global, 'module', 'layout_type' );
	$user = T::post( str_replace( '[et_pb_blurb ', "[et_pb_blurb global_module=\"$global\" ", $page ), array( 'post_title' => 'Shows the global item' ) );
	T::refused( $change( $global, array( 'trashed' => true ) ), 'Shows the global item', 'a global item in use is not thrown away' );
	T::same( true, $change( $global, array( 'name' => 'Global 2' ) )['saved'] ?? null, 'but it can be renamed' );
	wp_delete_post( $user, true );
	$near = T::post( str_replace( '[et_pb_blurb ', "[et_pb_blurb global_module=\"{$global}1\" ", $page ) );
	T::same( true, $change( $global, array( 'trashed' => true ) )['saved'] ?? null, 'one that is not used can go, also when a longer ID starts the same' );
	wp_delete_post( $near, true );
	wp_update_post( array( 'ID' => $own, 'post_status' => 'draft' ) );
	wp_trash_post( $own );
	T::refused( $change( $own, array( 'trashed' => false ) ), 'was not published', 'a draft from the Trash is not published' );
	T::refused( T::run( 'update-library-item', array( 'item_id' => $id, 'version' => 'x', 'name' => 'x' ) ), 'no Divi Library item', 'a page is not a Library item' );

	// Accounts.
	$log = array_column( T::run( 'list-site-changes', array() )['changes'], 'change_id' );
	wp_set_current_user( T::user( 'author' ) );
	T::ok( is_wp_error( T::run( 'update-library-item', array( 'item_id' => $global, 'version' => 'x', 'name' => 'x' ) ) ), 'an author cannot change the item of someone else' );
	T::same( array( array(), array() ), array( T::run( 'list-site-changes', array() )['changes'], T::run( 'list-library-items', array( 'trashed' => true ) )['items'] ), 'nor see its changes, or find it in the Trash' );
	$mine = T::post( $code, array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish', 'post_title' => 'Mine' ) );
	T::refused( $change( $mine, array( 'categories' => array( 'brand new category' ) ) ), 'cannot create it', 'or create a category' );
	$made = $change( $mine, array( 'name' => 'Mine 2' ) );
	T::same( array( $made['change_id'] ?? $made ), array_column( T::run( 'list-site-changes', array() )['changes'], 'change_id' ), 'but sees changes of an own item' );
	T::same( 'Mine', $undo( $made )['item']['name'] ?? null, 'and can undo them' );
	$author = get_current_user_id();
	wp_set_current_user( $admin );
	$coded = T::post( $code, array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish', 'post_title' => 'Food & Wine', 'post_author' => $author ) );
	wp_set_current_user( $author );
	$gone  = $change( $coded, array( 'trashed' => true ) );
	T::same( array( true, $code ), array( $gone['saved'] ?? $gone, T::content( $coded ) ), 'the Trash keeps code this account could not post' );
	T::same( array( true, 'publish', 'Food & Wine', $code ), array( $undo( $gone )['saved'] ?? null, get_post_status( $coded ), get_post( $coded )->post_title, T::content( $coded ) ), 'and so does coming back' );
	$named = $change( $coded, array( 'name' => 'Bread & Butter' ) );
	T::same( array( true, true, $code ), array( $named['saved'] ?? $named, $undo( $named )['saved'] ?? null, T::content( $coded ) ), 'a name with & is stored without a false alarm' );
	$revision = current( wp_get_post_revisions( $coded, array( 'numberposts' => 1 ) ) );
	T::same( $code, $revision ? $revision->post_content : null, 'and its newest revision has the code too' );
	T::role_off( 'author', 'divi_library' );
	T::refused( T::run( 'update-library-item', array( 'item_id' => $mine, 'version' => 'x', 'name' => 'x' ) ), 'Role Editor', 'Role Editor: Divi Library' );
	T::roles_back();
	wp_set_current_user( $admin );

	// Someone else saves the item at the same moment.
	$race  = T::post( $code, array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish', 'post_title' => 'Race' ) );
	$newer = str_replace( 'var a', 'var b', $code );
	$other = static function ( $id ) use ( $race, $newer ) {
		if ( (int) $id === $race ) {
			$GLOBALS['wpdb']->update( $GLOBALS['wpdb']->posts, array( 'post_content' => $newer ), array( 'ID' => $race ) );
		}
	};
	add_action( 'wp_trash_post', $other );
	$gone = $change( $race, array( 'trashed' => true ) );
	remove_action( 'wp_trash_post', $other );
	T::same( array( true, $newer ), array( $gone['saved'] ?? $gone, T::content( $race ) ), 'a save by someone else just before the Trash is kept' );
	$lock = Divi4_MCP\Bridge::lock( $race );
	T::refused( $change( $race, array( 'trashed' => false ) ), 'being saved', 'an item is not restored while another call saves it' );
	Divi4_MCP\Bridge::unlock( $race, $lock );
	T::same( array( true, 'publish', false ), array( $change( $race, array( 'trashed' => false ) )['saved'] ?? null, get_post_status( $race ), has_filter( 'wp_untrash_post_status' ) && 'publish' === apply_filters( 'wp_untrash_post_status', 'draft', 0, 'draft' ) ), 'and afterwards it is' );

	// Restored with other values, then undone.
	$both = T::post( $code, array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish', 'post_title' => 'Both' ) );
	$change( $both, array( 'categories' => array( 'DIVI4-MCP test' ) ) );
	$change( $both, array( 'trashed' => true ) );
	$old  = $see( $both, true );
	$back = $change( $both, array( 'trashed' => false, 'name' => 'Both 2', 'categories' => array() ) );
	T::same( array( true, 'Both 2', array() ), array( $back['saved'] ?? $back, $see( $both )['name'] ?? null, $see( $both )['categories'] ?? null ), 'an item can come back with other values' );
	$undone = $undo( $back );
	T::same( array( true, 'Both', array( 'divi4-mcp test' ), 'trash' ), array( is_wp_error( $undone ) ? $undone->get_error_message() : $undone['saved'], $see( $both, true )['name'] ?? null, $see( $both, true )['categories'] ?? null, get_post_status( $both ) ), 'undoing that puts the old values back too' );
	T::ok( count( $log ) >= 5, 'the changes were remembered' );
};
