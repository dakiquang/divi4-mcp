<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	$b    = '_builder_version="' . ET_BUILDER_PRODUCT_VERSION . '" _module_preset="default"';
	$page = "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b][et_pb_text $b]<p>shown-or-not</p>[/et_pb_text][et_pb_text $b]<p>always</p>[/et_pb_text][/et_pb_column][/et_pb_row][/et_pb_section]";
	$post = T::post( $page, array( 'post_status' => 'publish', 'post_author' => $admin ) );
	$kept = get_option( 'et_display_conditions_tracking_post_ids', null );
	$set  = static function ( ?array $conditions, array $more = array() ) use ( $post ) {
		return T::run( 'set-display-conditions', $more + array( 'post_id' => $post, 'version' => T::version( $post ), 'address' => '0.0.0.0' ) + ( null === $conditions ? array() : array( 'conditions' => $conditions ) ) );
	};
	$raw  = static function () use ( $post ): string {
		return preg_match( '/ display_conditions="([^"]*)"/', T::content( $post ), $found ) ? $found[1] : '';
	};
	$list = static function () use ( $raw ): array {
		return (array) json_decode( base64_decode( $raw() ), true );
	};

	// Everything the builder stores for each type, taken from a page it saved. IDs and texts are replaced.
	$term   = wp_insert_term( 'divi4mcp "cat" é', 'category' );
	$tag    = wp_insert_term( 'divi4mcp tag', 'post_tag' );
	T::$terms = array( 'category' => 'divi4mcp "cat" é', 'post_tag' => 'divi4mcp tag' ) + T::$terms;
	$cat_id = (string) $term['term_id'];
	$tag_id = (string) $tag['term_id'];
	$blog   = T::post( '', array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'divi4mcp blog', 'post_author' => $admin ) );
	wp_set_post_terms( $blog, array( (int) $cat_id ), 'category' );
	wp_set_post_terms( $blog, array( (int) $tag_id ), 'post_tag' );
	$today  = current_datetime()->format( 'Y-m-d' );
	$name   = get_userdata( $admin )->display_name;
	$term_of = static function ( string $id, string $taxonomy, string $label ): array {
		return array( 'label' => $label, 'value' => $id, 'group' => get_taxonomy( $taxonomy )->label, 'groupSlug' => $taxonomy, 'isCatchAll' => 0 === strpos( $id, 'all_' ) );
	};
	$date   = static function ( array $own ) use ( $today ): array {
		return array_merge( array( 'displayRule' => '', 'date' => $today, 'time' => '00:00', 'weekdays' => '|', 'allDay' => 'on', 'fromTime' => '00:00', 'untilTime' => '00:00', 'repeat' => 'off', 'repeatFrequency' => 'monthly', 'repeatFrequencySpecificDays' => 'weekly', 'repeatEnd' => 'never', 'repeatUntilDate' => $today, 'repeatTimes' => '3', 'adminLabel' => 'Date & Time', 'enableCondition' => 'on' ), $own );
	};
	$golden = array(
		array( array( 'type' => 'loggedInStatus', 'rule' => 'loggedIn' ), array( 'displayRule' => 'loggedIn', 'adminLabel' => 'Logged In Status', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'userRole', 'rule' => 'is', 'values' => array( 'administrator' ), 'user_ids' => array( 3, 4 ) ), array( 'displayRule' => 'is', 'userRoles' => array( array( 'label' => translate_user_role( 'Administrator' ), 'value' => 'administrator' ) ), 'userIds' => '3,4', 'adminLabel' => 'User Role', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'postType', 'rule' => 'is', 'values' => array( 'post', 'page' ) ), array( 'displayRule' => 'is', 'postTypes' => array( array( 'label' => get_post_type_object( 'post' )->label, 'value' => 'post' ), array( 'label' => get_post_type_object( 'page' )->label, 'value' => 'page' ) ), 'adminLabel' => 'Post Type', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'author', 'rule' => 'isNot', 'values' => array( (string) $admin ) ), array( 'displayRule' => 'isNot', 'authors' => array( array( 'label' => $name, 'value' => (string) $admin ) ), 'adminLabel' => 'Author', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'categories', 'rule' => 'is', 'values' => array( 'all_category', $cat_id ) ), array( 'displayRule' => 'is', 'categories' => array( $term_of( 'all_category', 'category', 'All ' . get_taxonomy( 'category' )->label ), $term_of( $cat_id, 'category', 'divi4mcp "cat" é' ) ), 'adminLabel' => 'Post Category', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'tags', 'rule' => 'is', 'values' => array( $tag_id ) ), array( 'displayRule' => 'is', 'tags' => array( $term_of( $tag_id, 'post_tag', 'divi4mcp tag' ) ), 'adminLabel' => 'Post Tag', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'categoryPage', 'rule' => 'is', 'values' => array( $cat_id ) ), array( 'displayRule' => 'is', 'categories' => array( $term_of( $cat_id, 'category', 'divi4mcp "cat" é' ) ), 'adminLabel' => 'Category Page', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'tagPage', 'rule' => 'is', 'values' => array( $tag_id ) ), array( 'displayRule' => 'is', 'tags' => array( $term_of( $tag_id, 'post_tag', 'divi4mcp tag' ) ), 'adminLabel' => 'Tag Page', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'dateArchive', 'rule' => 'isAfter', 'date' => '2026-12-31' ), array( 'displayRule' => 'isAfter', 'dateArchive' => '2026-12-31', 'adminLabel' => 'Date Archive', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'searchResults', 'rule' => 'specificSearchQueries', 'values' => array( 'abc', 'đẹp x' ) ), array( 'displayRule' => 'specificSearchQueries', 'specificSearchQueries' => 'abc,đẹp x', 'excludedSearchQueries' => '', 'adminLabel' => 'Search Results', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'page', 'rule' => 'is', 'values' => array( (string) $post ) ), array( 'displayRule' => 'is', 'dynamicPosts' => array( array( 'label' => 'divi4-mcp test', 'value' => (string) $post ) ), 'postTypeLabel' => get_post_type_object( 'page' )->label, 'adminLabel' => get_post_type_object( 'page' )->label, 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'pageVisit', 'rule' => 'hasVisitedSpecificPage', 'values' => array( (string) $post ) ), array( 'displayRule' => 'hasVisitedSpecificPage', 'pages' => array( array( 'label' => 'divi4-mcp test', 'value' => (string) $post ) ), 'adminLabel' => 'Page Visit', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'postVisit', 'rule' => 'hasNotVisitedSpecificPage', 'values' => array( (string) $blog ) ), array( 'displayRule' => 'hasNotVisitedSpecificPage', 'pages' => array( array( 'label' => 'divi4mcp blog', 'value' => (string) $blog ) ), 'adminLabel' => 'Post Visit', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'numberOfViews', 'views' => 3 ), array( 'numberOfViews' => 3, 'resetAfterDuration' => 'off', 'displayAgainAfter' => '', 'displayAgainAfterUnit' => 'days', 'adminLabel' => 'Number of Views', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'urlParameter', 'rule' => 'equals', 'name' => 'abc', 'value' => 'x' ), array( 'selectUrlParameter' => 'specificUrlParameter', 'urlParameterName' => 'abc', 'displayRule' => 'equals', 'urlParameterValue' => 'x', 'adminLabel' => 'URL Parameter', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'browser', 'rule' => 'is', 'values' => array( 'chrome', 'firefox' ) ), array( 'displayRule' => 'is', 'browsers' => 'chrome|firefox||||||', 'adminLabel' => 'Browser', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'operatingSystem', 'rule' => 'is', 'values' => array( 'windows', 'macos' ) ), array( 'displayRule' => 'is', 'operatingSystems' => 'windows|macos||||||||||', 'adminLabel' => 'Operating System', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'cookie', 'rule' => 'cookieValueEquals', 'name' => 'abc', 'value' => 'x' ), array( 'displayRule' => 'cookieValueEquals', 'cookieName' => 'abc', 'cookieValue' => 'x', 'adminLabel' => 'Cookie', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'customField', 'rule' => 'is', 'name' => 'abc', 'value' => 'é/"x"' ), array( 'selectConditionalMetaField' => base64_encode( '{"displayRule":"is","selectedFieldName":"manualCustomFieldName","customFieldName":"abc","selectedFieldValue":"manualCustomFieldValue","customFieldValue":"é/\"x\""}' ), 'adminLabel' => 'Custom Field', 'enableCondition' => 'on' ) ),
		array( array( 'type' => 'dateTime', 'rule' => 'isAfter', 'date' => '2026-12-31' ), $date( array( 'displayRule' => 'isAfter', 'date' => '2026-12-31' ) ) ),
		array( array( 'type' => 'dateTime', 'rule' => 'isOnSpecificDays', 'values' => array( 'tuesday' ), 'from_time' => '08:00', 'until_time' => '17:30' ), $date( array( 'displayRule' => 'isOnSpecificDays', 'weekdays' => '|tuesday|||||', 'allDay' => 'off', 'fromTime' => '08:00', 'untilTime' => '17:30' ) ) ),
		array( array( 'type' => 'dateTime', 'rule' => 'isOnSpecificDate', 'date' => '2026-12-31', 'repeat' => 'annually', 'repeat_times' => 5 ), $date( array( 'displayRule' => 'isOnSpecificDate', 'date' => '2026-12-31', 'repeat' => 'on', 'repeatFrequency' => 'annually', 'repeatEnd' => 'afterNumberOfTimes', 'repeatTimes' => '5' ) ) ),
	);
	foreach ( $golden as list( $condition, $settings ) ) {
		$what  = $condition['type'] . ' ' . ( $condition['rule'] ?? '' );
		$reply = $set( array( $condition ) );
		$one   = $list()[0] ?? array();
		T::same( array( array( 'id', 'condition', 'conditionSettings', 'operator' ), $condition['type'], $settings, 'OR' ), array( array_keys( $one ), $one['condition'] ?? null, $one['conditionSettings'] ?? $reply, $one['operator'] ?? null ), "$what is stored as the builder stores it" );
		T::same( $condition, array_intersect_key( $reply['conditions'][0] ?? array(), $condition ), "$what is read back as it was sent" );
	}

	// Lists.
	$reply = $set( array( array( 'type' => 'loggedInStatus', 'rule' => 'loggedIn', 'label' => 'Members <b>' ), array( 'type' => 'postType', 'rule' => 'is', 'values' => array( 'page' ), 'enabled' => false ) ), array( 'match' => 'all' ) );
	$both  = $list();
	T::same( array( 'all', array( 'AND', 'AND' ), 'Members', 'off' ), array( $reply['match'] ?? $reply, array_column( $both, 'operator' ), $both[0]['conditionSettings']['adminLabel'], $both[1]['conditionSettings']['enableCondition'] ), 'match all, a label and a condition that is off' );
	// A condition of an add-on, and one with the keys of an older Divi.
	$own = array( array( 'id' => 'own-1', 'condition' => 'someAddOn', 'conditionSettings' => array( 'x' => 'a/b é', 'list' => array() ), 'operator' => 'OR' ), array( 'id' => 'old-1', 'condition' => 'loggedInStatus', 'conditionSettings' => array( 'loggedInStatus' => 'loggedIn' ), 'operator' => 'OR' ) );
	$own = base64_encode( str_replace( '"list":[]', '"list":{}', wp_json_encode( $own, 320 ) ) );
	wp_update_post( wp_slash( array( 'ID' => $post, 'post_content' => preg_replace( '/ display_conditions="[^"]*"/', ' display_conditions="' . $own . '"', T::content( $post ) ) ) ) );
	$read = $set( null, array( 'dry_run' => true ) );
	T::same( array( array( 'own-1', 'old-1' ), false, 'a/b é' ), array( array_column( $read['conditions'] ?? array(), 'id' ), $read['saved'] ?? $read, $read['conditions'][0]['divi_settings']->x ?? null ), 'a dry run without conditions reads the present ones, unknown ones included' );
	$same = $set( array( array( 'id' => 'own-1' ), array( 'id' => 'old-1' ) ) );
	T::same( array( true, $own ), array( $same['saved'] ?? $same, $raw() ), 'conditions sent by ID keep every byte' );
	$set( array( array( 'type' => 'postType', 'rule' => 'is', 'values' => array( 'page' ) ), array( 'id' => 'own-1' ) ) );
	T::ok( false !== strpos( base64_decode( $raw() ), substr( base64_decode( $own ), 1, strpos( base64_decode( $own ), '},{' ) ) ), 'also when others change', base64_decode( $raw() ) );
	$now = $raw();
	T::refused( $set( array() ), 'Send its id to keep it', 'refused: removing a condition of an add-on' );
	T::refused( $set( array( array( 'id' => 'own-1' ) ), array( 'match' => 'all' ) ), 'Keep the present match', 'refused: another match for a condition of an add-on' );
	T::refused( $set( array( array( 'id' => 'own-1', 'type' => 'loggedInStatus', 'rule' => 'loggedIn' ) ) ), 'not one this tool can change', 'refused: another condition in its place' );
	T::same( $now, $raw(), 'the condition of the add-on is still there' );
	try {
		$lost = Divi4_MCP\Display_Conditions::planned( array( (object) array( 'id' => '', 'condition' => 'someAddOn', 'conditionSettings' => (object) array(), 'operator' => 'OR' ) ), array( array( 'type' => 'loggedInStatus', 'rule' => 'loggedIn' ) ), null );
	} catch ( Divi4_MCP\Refusal $e ) {
		$lost = $e->getMessage();
	}
	T::ok( is_string( $lost ) && false !== strpos( $lost, 'Send its id to keep it' ), 'also when it has no ID', $lost );
	wp_update_post( wp_slash( array( 'ID' => $post, 'post_content' => preg_replace( '/ display_conditions="[^"]*"/', '', T::content( $post ) ) ) ) );
	$roles = array( array( 'type' => 'userRole', 'rule' => 'is', 'values' => array( 'editor' ) ), array( 'type' => 'userRole', 'rule' => 'is', 'values' => array( 'author' ) ) );
	$both  = $set( $roles, array( 'match' => 'all' ) );
	$ids   = array_map( static function ( array $one ): array { return array( 'id' => $one['id'] ); }, $both['conditions'] ?? array() );
	T::refused( $set( $ids, array( 'match' => 'any' ) ), 'ignores the others', 'refused: any for two kept conditions of one type' );
	$gone = $set( array() );
	T::same( array( true, $page ), array( $gone['saved'] ?? $gone, T::content( $post ) ), 'removing all leaves the page as it was' );
	T::refused( $set( null ), 'Send conditions', 'refused: nothing to do' );

	$status  = array( 'type' => 'loggedInStatus', 'rule' => 'loggedIn' );
	$refused = array(
		array( array( 'type' => 'nothing', 'rule' => 'is' ), 'no such type' ),
		array( array( 'type' => 'et_pb_layout', 'rule' => 'is', 'values' => array( '1' ) ), 'no such type' ),
		array( array( 'type' => 'loggedInStatus', 'rule' => 'is' ), 'loggedIn, loggedOut' ),
		array( array( 'type' => 'loggedInStatus', 'rule' => 'loggedIn', 'values' => array( 'x' ) ), 'does not use values' ),
		array( array( 'rule' => 'is' ), 'needs a type' ),
		array( array( 'id' => 'none' ), 'no condition with the ID' ),
		array( array( 'type' => 'userRole', 'rule' => 'is' ), 'role names' ),
		array( array( 'type' => 'userRole', 'rule' => 'is', 'values' => array( 'boss' ) ), 'no role "boss"' ),
		array( array( 'type' => 'author', 'rule' => 'is', 'values' => array( '99999999' ) ), 'not the ID of a user' ),
		array( array( 'type' => 'categories', 'rule' => 'is', 'values' => array( $tag_id ) ), 'not the ID of a category' ),
		array( array( 'type' => 'tags', 'rule' => 'is', 'values' => array( 'all_category' ) ), 'not the ID of a tag' ),
		array( array( 'type' => 'page', 'rule' => 'is', 'values' => array( (string) $blog ) ), 'not the ID of a page' ),
		array( array( 'type' => 'page', 'rule' => 'is' ), 'send values' ),
		array( array( 'type' => 'searchResults', 'rule' => 'specificSearchQueries', 'values' => array( 'a,b' ) ), 'no comma' ),
		array( array( 'type' => 'dateTime', 'rule' => 'isAfter', 'date' => '2026-02-30' ), 'date that exists' ),
		array( array( 'type' => 'dateTime', 'rule' => 'isAfter' ), 'date that exists' ),
		array( array( 'type' => 'dateTime', 'rule' => 'isOnSpecificDate', 'date' => '2026-02-20', 'from_time' => '10:00' ), 'later until_time' ),
		array( array( 'type' => 'dateTime', 'rule' => 'isOnSpecificDays', 'values' => array( 'monday' ), 'repeat' => 'monthly' ), 'does not use repeat' ),
		array( array( 'type' => 'numberOfViews', 'views' => 1, 'again_after' => 2 ), 'together' ),
		array( array( 'type' => 'customField', 'rule' => 'is', 'name' => '_x', 'value' => '1' ), 'keep hidden' ),
		array( array( 'type' => 'cookie', 'rule' => 'cookieExists' ), 'name of the cookie' ),
		array( array( 'type' => 'cookie', 'rule' => 'cookieValueEquals', 'name' => 'a' ), 'needs a value' ),
		array( array( 'type' => 'browser', 'rule' => 'is', 'values' => array( 'netscape' ) ), 'not one of' ),
	);
	foreach ( $refused as list( $condition, $message ) ) {
		T::refused( $set( array( $condition ) ), $message, 'refused: ' . wp_json_encode( $condition ) );
	}
	T::refused( $set( array( $status, array( 'type' => 'loggedInStatus', 'rule' => 'loggedOut' ) ) ), 'ignores the others', 'refused: conditions Divi would ignore' );
	T::same( $page, T::content( $post ), 'refusals leave the page alone' );

	// What visitors see. Every type with a case that shows the element and one that hides it.
	$fields = ET_Builder_Module_Fields_Factory::get( 'DisplayConditions' );
	$query  = array( $GLOBALS['wp_query'], $_COOKIE, $_GET, $_SERVER['HTTP_USER_AGENT'] ?? null );
	$errors = array();
	set_error_handler( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- notices from Divi on conditions written here are failures.
		static function ( int $level, string $message, string $file ) use ( &$errors ): bool {
			if ( false !== strpos( $file, 'display-conditions' ) ) {
				$errors[] = $message;
			}
			return false;
		}
	);
	$shown = static function ( array $condition, array $where = array() ) use ( $set, $post, $list, $fields, $admin ) {
		wp_set_current_user( $admin );
		$reply = $set( array( $condition ) );
		if ( is_wp_error( $reply ) ) {
			return $reply->get_error_message();
		}
		$GLOBALS['wp_query'] = new WP_Query( $where['query'] ?? array( 'page_id' => $post ) );
		$_COOKIE             = $where['cookies'] ?? array();
		$_GET                = $where['get'] ?? array();
		$id                  = $list()[0]['id'];
		if ( isset( $where['seen'] ) ) {
			$_COOKIE['divi_module_views'] = base64_encode( wp_json_encode( array( $id => array( 'id' => $id, 'visit_count' => $where['seen'][0], 'first_visit_timestamp' => time() - $where['seen'][1] ) ) ) );
		}
		$_SERVER['HTTP_USER_AGENT'] = $where['agent'] ?? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36';
		wp_set_current_user( $where['user'] ?? 0 );
		$fields->override_current_date( isset( $where['now'] ) ? new DateTimeImmutable( $where['now'], wp_timezone() ) : '' );
		$html = do_shortcode( T::content( $post ) );
		wp_set_current_user( $admin );
		return false !== strpos( $html, 'always' ) ? false !== strpos( $html, 'shown-or-not' ) : 'page broken';
	};
	$visit  = static function ( int $id ): array {
		return array( 'divi_post_visit' => base64_encode( wp_json_encode( array( array( 'id' => $id ) ) ) ) );
	};
	update_post_meta( $post, 'divi4mcp_field', '5' );
	$is     = static function ( string $type, array $values, string $rule = 'is' ): array {
		return array( 'type' => $type, 'rule' => $rule, 'values' => $values );
	};
	$when   = static function ( string $rule, array $more ): array {
		return array( 'type' => 'dateTime', 'rule' => $rule ) + $more;
	};
	$single = array( 'query' => array( 'p' => $blog ) );
	$mac    = array( 'agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.1 Safari/605.1.15' );
	$cases  = array(
		array( $status, array( 'user' => $admin ), array() ),
		array( $is( 'userRole', array( 'administrator', 'editor' ) ), array( 'user' => T::user( 'editor' ) ), array( 'user' => T::user( 'subscriber' ) ) ),
		array( $is( 'postType', array( 'page' ) ), array(), $single ),
		array( $is( 'author', array( (string) $admin ) ), array(), array( 'query' => array( 'p' => T::post( '', array( 'post_type' => 'post', 'post_status' => 'publish', 'post_author' => T::user( 'author' ) ) ) ) ) ),
		array( $is( 'categories', array( $cat_id ) ), $single, array() ),
		array( $is( 'categories', array( 'all_category' ) ), $single, array() ),
		array( $is( 'tags', array( $tag_id ) ), $single, array() ),
		array( $is( 'categoryPage', array( $cat_id ) ), array( 'query' => array( 'cat' => (int) $cat_id ) ), array( 'query' => array( 'cat' => (int) get_option( 'default_category' ) ) ) ),
		array( $is( 'tagPage', array( 'all_post_tag' ) ), array( 'query' => array( 'tag_id' => (int) $tag_id ) ), array( 'query' => array( 'cat' => (int) $cat_id ) ) ),
		array( array( 'type' => 'dateArchive', 'rule' => 'isAfter', 'date' => '2020-05-01' ), array( 'query' => array( 'year' => 2020, 'monthnum' => 6 ) ), array( 'query' => array( 'year' => 2020, 'monthnum' => 4 ) ) ),
		array( $is( 'searchResults', array( 'abc', 'x y' ), 'specificSearchQueries' ), array( 'query' => array( 's' => 'x y' ) ), array( 'query' => array( 's' => 'other' ) ) ),
		array( $is( 'searchResults', array( 'abc' ), 'excludedSearchQueries' ), array( 'query' => array( 's' => 'other' ) ), array( 'query' => array( 's' => 'abc' ) ) ),
		array( $is( 'page', array( (string) $post ) ), array(), $single ),
		array( $is( 'post', array( (string) $blog ), 'isNot' ), array(), $single ),
		array( $is( 'pageVisit', array( (string) $post ), 'hasVisitedSpecificPage' ), array( 'cookies' => $visit( $post ) ), array() ),
		array( $is( 'postVisit', array( (string) $blog ), 'hasNotVisitedSpecificPage' ), array(), array( 'cookies' => $visit( $blog ) ) ),
		array( array( 'type' => 'numberOfViews', 'views' => 2 ), array( 'seen' => array( 1, 60 ) ), array( 'seen' => array( 2, 60 ) ) ),
		array( array( 'type' => 'numberOfViews', 'views' => 2, 'again_after' => 1, 'again_unit' => 'hours' ), array( 'seen' => array( 9, 7200 ) ), array( 'seen' => array( 9, 60 ) ) ),
		array( array( 'type' => 'urlParameter', 'rule' => 'equals', 'name' => 'from', 'value' => 'ad' ), array( 'get' => array( 'from' => 'ad' ) ), array( 'get' => array( 'from' => 'x' ) ) ),
		array( array( 'type' => 'urlParameter', 'rule' => 'contains', 'value' => 'ad' ), array( 'get' => array( 'any' => 'an ad' ) ), array() ),
		array( $is( 'browser', array( 'chrome' ) ), array(), $mac ),
		array( $is( 'operatingSystem', array( 'macos' ) ), $mac, array() ),
		array( array( 'type' => 'cookie', 'rule' => 'cookieExists', 'name' => 'a' ), array( 'cookies' => array( 'a' => '' ) ), array() ),
		array( array( 'type' => 'cookie', 'rule' => 'cookieValueEquals', 'name' => 'a', 'value' => 'b' ), array( 'cookies' => array( 'a' => 'b' ) ), array( 'cookies' => array( 'a' => 'c' ) ) ),
		array( array( 'type' => 'customField', 'rule' => 'isGreaterThan', 'name' => 'divi4mcp_field', 'value' => '4' ), array(), $single ),
		array( $when( 'isAfter', array( 'date' => '2027-03-01', 'time' => '09:30' ) ), array( 'now' => '2027-03-01 09:31' ), array( 'now' => '2027-03-01 09:29' ) ),
		array( $when( 'isBefore', array( 'date' => '2027-03-01' ) ), array( 'now' => '2027-02-28 23:59' ), array( 'now' => '2027-03-01 00:01' ) ),
		array( $when( 'isOnSpecificDate', array( 'date' => '2027-03-01', 'from_time' => '08:00', 'until_time' => '10:00' ) ), array( 'now' => '2027-03-01 09:00' ), array( 'now' => '2027-03-01 11:00' ) ),
		array( $when( 'isOnSpecificDate', array( 'date' => '2027-03-01', 'repeat' => 'monthly', 'repeat_until' => '2027-06-30' ) ), array( 'now' => '2027-05-01 11:00' ), array( 'now' => '2027-07-01 11:00' ) ),
		array( $when( 'isNotOnSpecificDate', array( 'date' => '2027-03-01' ) ), array( 'now' => '2027-03-02 11:00' ), array( 'now' => '2027-03-01 11:00' ) ),
		array( $when( 'isOnSpecificDays', array( 'values' => array( 'monday', 'friday' ) ) ), array( 'now' => '2027-03-01 11:00' ), array( 'now' => '2027-03-02 11:00' ) ),
		array( $when( 'isFirstDayOfMonth', array() ), array( 'now' => '2027-03-01 11:00' ), array( 'now' => '2027-03-02 11:00' ) ),
	);
	$last   = new DateTimeImmutable( 'last day of this month', wp_timezone() );
	$cases[] = array( $when( 'isLastDayOfMonth', array() ), array( 'now' => $last->format( 'Y-m-d' ) . ' 11:00' ), array( 'now' => $last->modify( '-1 day' )->format( 'Y-m-d' ) . ' 11:00' ) );
	$tested = array();
	if ( class_exists( 'WooCommerce' ) ) {
		$product = static function ( string $stock ): string {
			$new = new WC_Product_Simple();
			$new->set_name( 'divi4mcp product' );
			$new->set_status( 'publish' );
			$new->set_regular_price( '1' );
			$new->set_stock_status( $stock );
			T::$posts[] = $new->save();
			return (string) $new->get_id();
		};
		$in      = $product( 'instock' );
		$out     = $product( 'outofstock' );
		$buyer   = T::user( 'customer' );
		$order   = wc_create_order( array( 'customer_id' => $buyer, 'status' => 'completed' ) );
		$order->add_product( wc_get_product( $in ) );
		$order->save();
		wc_load_cart();
		WC()->cart->empty_cart();
		$cases[] = array( $is( 'productStock', array( $in ), 'isInStock' ), array(), null );
		$cases[] = array( $is( 'productStock', array( $out ), 'isInStock' ), null, array() );
		$cases[] = array( array( 'type' => 'productPurchase', 'rule' => 'hasBoughtProduct' ), array( 'user' => $buyer ), array( 'user' => $admin ) );
		$cases[] = array( $is( 'productPurchase', array( $in ), 'hasBoughtSpecificProduct' ), array( 'user' => $buyer ), array( 'user' => $admin ) );
		$cases[] = array( array( 'type' => 'cartContents', 'rule' => 'isEmpty' ), array(), null );
		$cases[] = array( array( 'type' => 'cartContents', 'rule' => 'hasProducts' ), null, array() );
		T::refused( $set( array( array( 'type' => 'cartContents', 'rule' => 'isEmpty', 'values' => array( $in ) ) ) ), 'does not use values', 'refused: products for an empty cart' );
	}
	foreach ( $cases as list( $condition, $yes, $no ) ) {
		$what                         = $condition['type'] . ' ' . ( $condition['rule'] ?? '' );
		$tested[ $condition['type'] ] = true;
		if ( null !== $yes ) {
			T::same( true, $shown( $condition, $yes ), "$what: shown" );
		}
		if ( null !== $no ) {
			T::same( false, $shown( $condition, $no ), "$what: hidden" );
		}
	}
	if ( class_exists( 'WooCommerce' ) ) {
		WC()->cart->add_to_cart( (int) $in );
		T::same( true, $shown( $is( 'cartContents', array( $in ), 'hasSpecificProduct' ), array() ), 'cartContents hasSpecificProduct: shown' );
		T::same( false, $shown( $is( 'cartContents', array( $out ), 'hasSpecificProduct' ), array() ), 'cartContents hasSpecificProduct: hidden' );
		WC()->cart->empty_cart();
		$order->delete( true );
		T::same( array(), array_values( array_diff( array_keys( Divi4_MCP\Display_Conditions::TYPES ), array_keys( $tested ) ) ), 'every type is tried on a page' );
	}
	restore_error_handler();
	$fields->override_current_date( '' );
	list( $GLOBALS['wp_query'], $_COOKIE, $_GET, $_SERVER['HTTP_USER_AGENT'] ) = $query;
	T::same( array(), array_unique( $errors ), 'Divi reads every condition without a notice' );

	// Divi only remembers visits to the pages in this option.
	$set( array( $is( 'pageVisit', array( (string) $post ), 'hasVisitedSpecificPage' ), $is( 'postVisit', array( (string) $blog ), 'hasVisitedSpecificPage' ) ) );
	T::same( array( $post, $blog ), get_option( 'et_display_conditions_tracking_post_ids' )[ $post ] ?? null, 'Divi is told which visits to remember' );
	$warned = $set( array() );
	T::ok( ! isset( get_option( 'et_display_conditions_tracking_post_ids' )[ $post ] ) && ! isset( $warned['warnings'] ), 'and to stop' );
	T::ok( false !== strpos( implode( ' ', $set( array( $status ), array( 'dry_run' => true ) )['warnings'] ?? array() ), 'page cache' ), 'the reply warns about page caches' );

	// Rights.
	$set( array( array( 'type' => 'customField', 'rule' => 'is', 'name' => 'divi4mcp_field', 'value' => 'secret' ) ) );
	wp_set_current_user( T::user( 'editor' ) );
	T::role_off( 'editor', 'read_dynamic_content_custom_fields' );
	$read = $set( null, array( 'dry_run' => true ) );
	T::ok( ! is_wp_error( $read ) && ! preg_match( '/divi4mcp_field|secret/', wp_json_encode( $read ) ), 'Role Editor: names of custom fields are hidden', $read );
	T::refused( $set( array( array( 'type' => 'customField', 'rule' => 'is', 'name' => 'a', 'value' => 'b' ) ) ), 'Role Editor', 'Role Editor: custom fields' );
	T::role_off( 'editor', 'custom_css_settings' );
	T::refused( $set( array( $status ) ), 'Advanced Settings', 'Role Editor: advanced settings' );
	T::roles_back();
	wp_set_current_user( $admin );
	null === $kept ? delete_option( 'et_display_conditions_tracking_post_ids' ) : update_option( 'et_display_conditions_tracking_post_ids', $kept );
};
