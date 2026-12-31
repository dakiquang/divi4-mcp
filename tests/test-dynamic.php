<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	$b      = '_builder_version="' . ET_BUILDER_PRODUCT_VERSION . '" _module_preset="default"';
	$layout = static function ( string $modules ) use ( $b ): string {
		return "[et_pb_section fb_built=\"1\" $b][et_pb_row $b][et_pb_column type=\"4_4\" $b]{$modules}[/et_pb_column][/et_pb_row][/et_pb_section]";
	};
	$page   = $layout( "[et_pb_blurb $b][/et_pb_blurb][et_pb_image src=\"https://example.com/a.png\" $b][/et_pb_image][et_pb_text $b]<p>Text “đẹp”</p>[/et_pb_text][et_pb_button button_text=\"Go\" $b][/et_pb_button]" );
	$post   = T::post( $page, array( 'post_title' => 'Tiêu đề "one" & <two>', 'post_author' => $admin ) );
	update_post_meta( $post, 'divi4mcp_open', 'Open value' );
	update_post_meta( $post, '_divi4mcp_hidden', 'Hidden value' );
	$set = static function ( array $fields, array $more = array() ) use ( $post ) {
		return T::run( 'set-dynamic-content', $more + array( 'post_id' => $post, 'version' => T::version( $post ), 'fields' => $fields ) );
	};
	$bind = static function ( string $address, string $field, string $source, array $settings = array() ): array {
		return array( 'address' => '0.0.0.' . $address, 'field' => $field, 'source' => $source ) + ( $settings ? array( 'settings' => $settings ) : array() );
	};
	$list = static function ( array $more = array() ) use ( $post ) {
		return T::run( 'list-dynamic-content', array( 'post_id' => $post ) + $more );
	};

	// The sources.
	$reply   = $list( array( 'address' => '0.0.0.0' ) );
	$sources = array_column( $reply['sources'] ?? array(), null, 'source' );
	T::same( array( 'text', 'image', 'url', 'any' ), array( $sources['post_title']['type'], $sources['post_featured_image']['type'], $sources['home_url']['type'], $sources['custom_meta_divi4mcp_open']['type'] ), 'sources are listed with what they give' );
	T::ok( ! isset( $sources['custom_meta__divi4mcp_hidden'] ) && false === strpos( wp_json_encode( $reply ), 'Open value' ), 'hidden fields and the values of fields are not listed' );
	T::same( array( 'before', 'after', 'date_format', 'custom_date_format' ), array_keys( (array) $sources['post_date']['settings'] ), 'with their settings' );
	T::same( array( 'text', 'text', 'url', 'image', 'image' ), array_map( static function ( string $name ) use ( $reply ) {
		return array_column( $reply['fields'], 'type', 'field' )[ $name ] ?? null;
	}, array( 'title', 'content', 'url', 'image', 'background_image' ) ), 'an address lists the fields that can be bound' );
	T::same( array(), $reply['bound'], 'nothing is bound yet' );

	// Binding and unbinding.
	$dry = $set( array( $bind( '0', 'title', 'post_title' ) ), array( 'dry_run' => true ) );
	T::same( array( false, $page ), array( is_wp_error( $dry ) ? $dry->get_error_message() : $dry['saved'], T::content( $post ) ), 'a dry run stores nothing' );
	$reply = $set( array( $bind( '0', 'title', 'post_title', array( 'before' => 'By "x" <b>& ', 'after' => '</b> é' ) ), $bind( '0', 'background_image', 'post_featured_image' ) ) );
	T::same( true, is_wp_error( $reply ) ? $reply->get_error_message() : $reply['saved'], 'two fields of one element are bound' );
	T::ok( (bool) preg_match( '/^\[et_pb_blurb ' . preg_quote( $b, '/' ) . ' title="(@ET-DC@[A-Za-z0-9+\/=]+@)" background_image="@ET-DC@[A-Za-z0-9+\/=]+@" _dynamic_attributes="title,background_image"\]$/', substr( T::content( $post ), strpos( T::content( $post ), '[et_pb_blurb' ), strpos( T::content( $post ), '[/et_pb_blurb' ) - strpos( T::content( $post ), '[et_pb_blurb' ) ), $found ), 'stored the way the builder stores them', T::content( $post ) );
	T::same( '{"dynamic":true,"content":"post_title","settings":{"before":"By \"x\" <b>& ","after":"</b> é"}}', wp_json_encode( json_decode( base64_decode( substr( $found[1] ?? '', 7, -1 ) ) ), 320 ), 'with the same data' );
	$back = $set( array( $bind( '0', 'title', '' ), $bind( '0', 'background_image', '' ) ) );
	T::same( array( true, $page ), array( $back['saved'] ?? $back, T::content( $post ) ), 'and removed again without a trace' );
	T::same( array( 'post_title', '' ), array( $back['changes'][0]['previous']['source'] ?? null, $back['changes'][0]['source'] ?? null ), 'the reply names the binding that was removed' );

	$reply = $set( array( $bind( '2', 'content', 'post_title', array( 'before' => '<h2>', 'after' => '</h2>' ) ), $bind( '1', 'src', 'post_featured_image' ), $bind( '3', 'button_url', 'home_url' ) ) );
	T::same( array( '<p>Text “đẹp”</p>', 'https://example.com/a.png', null ), array_column( $reply['changes'] ?? array(), 'previous' ), 'the values that were there are returned' );
	T::ok( (bool) preg_match( '/_dynamic_attributes="content"\]@ET-DC@[A-Za-z0-9+\/=]+@\[\/et_pb_text\]/', T::content( $post ) ), 'the text of a module is bound between its tags' );
	T::same( array( array( '0.0.0.1', 'src', 'post_featured_image' ), array( '0.0.0.2', 'content', 'post_title' ), array( '0.0.0.3', 'button_url', 'home_url' ) ), array_map( static function ( array $entry ): array {
		return array( $entry['address'], $entry['field'], $entry['source'] );
	}, $list()['bound'] ), 'and listed' );

	// What visitors get.
	$image = wp_insert_attachment( array( 'post_title' => 'divi4-mcp test', 'post_mime_type' => 'image/png', 'guid' => 'https://example.com/featured.png' ), 'divi4mcp-featured.png' );
	T::$posts[] = $image;
	set_post_thumbnail( $post, $image );
	$show = static function () use ( $post ): string {
		$query               = $GLOBALS['wp_query'];
		$GLOBALS['wp_query'] = new WP_Query( array( 'page_id' => $post, 'post_status' => 'any' ) );
		$GLOBALS['wp_query']->the_post();
		$html                = do_shortcode( T::content( $post ) );
		$GLOBALS['wp_query'] = $query;
		wp_reset_postdata();
		return $html;
	};
	$html = $show();
	T::ok( false === strpos( $html, '@ET-DC@' ), 'no encoded text reaches the page' );
	T::ok( false !== strpos( $html, '<h2>Tiêu đề' ) && false !== strpos( $html, 'divi4mcp-featured.png' ) && false !== strpos( $html, home_url( '/' ) ), 'title, featured image and link come from the post', trim( (string) preg_replace( '/\s+/', ' ', substr( $html, (int) strpos( $html, 'et_pb_image_0' ) ) ) ) );

	// Custom fields.
	$reply = $set( array( $bind( '0', 'title', 'custom_meta_divi4mcp_open' ), $bind( '0', 'content', 'post_meta_key', array( 'meta_key' => 'divi4mcp_open' ) ) ) );
	T::ok( ! is_wp_error( $reply ) && 2 === substr_count( $show(), 'Open value' ), 'custom fields can be bound', $reply );
	$refused = array(
		array( $bind( '0', 'title', 'post_meta_key', array( 'meta_key' => '_divi4mcp_hidden' ) ), 'keeps hidden', 'a hidden field' ),
		array( $bind( '0', 'title', 'post_meta_key', array( 'meta_key' => '<x>_divi4mcp_hidden' ) ), 'keeps hidden', 'a hidden field behind a tag that Divi takes out' ),
		array( $bind( '0', 'title', 'post_meta_key' ), 'needs the setting meta_key', 'a custom field without a name' ),
		array( $bind( '0', 'title', 'post_featured_image' ), 'takes a source of type text', 'an image for a text field' ),
		array( $bind( '1', 'src', 'post_title' ), 'takes a source of type image', 'a text for an image field' ),
		array( $bind( '0', 'title', 'nothing' ), 'not a source', 'an unknown source' ),
		array( $bind( '0', 'title', 'post_title', array( 'size' => '1' ) ), 'no setting "size"', 'an unknown setting' ),
		array( $bind( '0', 'title', 'post_date', array( 'date_format' => 'Y' ) ), 'takes one of', 'an unknown date format' ),
		array( $bind( '3', 'button_url', 'post_link_url_page' ), 'needs the setting post_id', 'a link without a post' ),
		array( $bind( '3', 'button_url', 'post_link_url_page', array( 'post_id' => (string) $image ) ), 'ID of a post of that type', 'a link to a post of another type' ),
		array( $bind( '0', 'title', 'post_title', array( 'before' => '<script>x</script>' ) ), 'takes out again', 'HTML that Divi drops' ),
		array( $bind( '0', 'text_orientation', 'post_title' ), 'takes no dynamic content', 'a field without dynamic content' ),
		array( $bind( '3', 'button_text', '' ), 'no dynamic content to remove', 'removing what is not there' ),
	);
	foreach ( $refused as list( $field, $message, $what ) ) {
		T::refused( $set( array( $field ) ), $message, "refused: $what" );
	}
	T::refused( $set( array( $bind( '0', 'title', 'post_title' ), $bind( '0', 'title', '' ) ) ), 'listed twice', 'refused: one field twice' );
	T::refused( T::run( 'set-dynamic-content', array( 'post_id' => $post, 'version' => 'old', 'fields' => array( $bind( '0', 'title', 'post_title' ) ) ) ), 'changed since', 'refused: a stale version' );

	// Accounts with fewer rights.
	$editor = T::user( 'editor' );
	wp_set_current_user( $editor );
	T::role_off( 'editor', 'read_dynamic_content_custom_fields' );
	$reply = $list();
	T::ok( false === strpos( wp_json_encode( $reply ), 'divi4mcp_open' ) && 'a custom field this account may not see' === $reply['bound'][0]['source'], 'names of custom fields are hidden when the Role Editor says so', $reply['bound'] );
	T::ok( array() === array_filter( array_column( $reply['sources'], 'source' ), static function ( string $source ): bool {
		return 0 === strpos( $source, 'custom_meta_' ) || 'post_meta_key' === $source;
	} ), 'and so are the sources' );
	$real = $set( array( $bind( '1', 'title_text', 'custom_meta_divi4mcp_open' ) ) );
	$none = $set( array( $bind( '1', 'title_text', 'custom_meta_divi4mcp_none' ) ) );
	T::same( str_replace( '_open', '_none', $real->get_error_message() ), $none->get_error_message(), 'the refusal does not tell whether a field exists' );
	T::roles_back();
	if ( ! user_can( $editor, 'unfiltered_html' ) ) {
		$GLOBALS['et_pb_role_settings'] = array( 'editor' => array( 'read_dynamic_content_custom_fields' => 'on' ) );
		T::refused( $set( array( $bind( '1', 'title_text', 'post_title' ) ) ), 'save filters', 'refused: Divi would rewrite bindings of someone else on this page' );
		$own   = T::post( $page );
		$mine  = array( 'post_id' => $own, 'version' => T::version( $own ), 'fields' => array( $bind( '0', 'title', 'custom_meta_divi4mcp_open', array( 'before' => 'x ' ) ) ) );
		update_post_meta( $own, 'divi4mcp_open', 'Open value' );
		$reply = T::run( 'set-dynamic-content', $mine );
		T::same( array( true, false ), array( $reply['saved'] ?? $reply, strpos( implode( ' ', $reply['warnings'] ?? array() ), 'differs' ) ), 'such an account can bind fields, and Divi stores what was planned' );
		T::role_off( 'editor', 'read_dynamic_content_custom_fields' );
		$gone = T::run( 'set-dynamic-content', array( 'version' => T::version( $own ), 'fields' => array( $bind( '0', 'title', '' ) ) ) + $mine );
		T::ok( ! is_wp_error( $gone ) && false === strpos( wp_json_encode( $gone ), 'divi4mcp_open' ) && $page === T::content( $own ), 'removing a binding does not tell the name of its field', $gone );
		$GLOBALS['et_pb_role_settings'] = array( 'editor' => array( 'read_dynamic_content_custom_fields' => 'on' ) );
		T::refused( $set( array( $bind( '1', 'title_text', 'post_title', array( 'before' => '<b>' ) ) ) ), 'unfiltered_html', 'HTML needs the right to post it' );
		T::refused( $set( array( $bind( '1', 'title_text', 'custom_meta_divi4mcp_open', array( 'enable_html' => 'on' ) ) ) ), 'unfiltered_html', 'and so does raw HTML from a field' );
		T::roles_back();
	}
	T::role_off( 'editor', 'edit_content' );
	T::ok( is_wp_error( $set( array( $bind( '1', 'title_text', 'post_title' ) ) ) ), 'Role Editor: content' );
	T::roles_back();
	wp_set_current_user( T::user( 'contributor' ) );
	T::ok( is_wp_error( $list() ) && is_wp_error( $set( array( $bind( '1', 'title_text', 'post_title' ) ) ) ), 'an account that cannot edit the post gets nothing' );
	wp_set_current_user( $admin );

	// Icons.
	$icons = static function ( string $search, array $more = array() ): array {
		return T::run( 'find-icons', array( 'search' => $search ) + $more )['icons'] ?? array();
	};
	T::same( '&#x24;||divi||400', $icons( 'arrow right', array( 'style' => 'divi' ) )[0]['value'] ?? null, 'an icon of Divi is found by name' );
	$solid = $icons( 'phone', array( 'style' => 'fa' ) );
	T::ok( '&#xf095;||fa||900' === $solid[0]['value'] && array() === array_filter( $solid, static function ( array $icon ): bool {
		return ! preg_match( '/^&#x[0-9a-f]+;\|\|fa\|\|(400|900)$/', $icon['value'] );
	} ), 'and one of Font Awesome with its weight', $solid );
	T::same( array( 1, array() ), array( count( $icons( 'arrow', array( 'limit' => 1 ) ) ), $icons( 'zzzz' ) ), 'limit and no match' );
	$all = $icons( 'a', array( 'limit' => 100 ) );
	T::same( array_column( $all, 'value' ), array_map( 'et_pb_check_and_convert_icon_raw_value', array_column( $all, 'value' ) ), 'Divi reads each value back as it is' );
	$plain = T::post( $layout( "[et_pb_blurb $b][/et_pb_blurb][et_pb_icon $b][/et_pb_icon][et_pb_text $b]x[/et_pb_text]" ) );
	$style = static function ( string $address, array $values ) use ( $plain ) {
		return T::run( 'style-elements', array( 'post_id' => $plain, 'version' => T::version( $plain ), 'elements' => array( array( 'address' => $address, 'icons' => $values ) ) ) );
	};
	$before = T::content( $plain );
	foreach ( array( $admin, T::user( 'editor' ) ) as $user ) {
		wp_set_current_user( $user );
		$reply = $style( '0.0.0.1', array( 'font_icon' => $solid[0]['value'] ) );
		T::same( str_replace( "[et_pb_icon $b]", "[et_pb_icon $b font_icon=\"&#xf095;||fa||900\"]", $before ), is_wp_error( $reply ) ? $reply->get_error_message() : str_replace( '&#xF095;', '&#xf095;', T::content( $plain ) ), 'an icon is stored the way the builder stores it' );
		$style( '0.0.0.1', array( 'font_icon' => '' ) );
		T::same( $before, T::content( $plain ), 'and removed again' );
	}
	wp_set_current_user( $admin );
	T::refused( $style( '0.0.0.1', array( 'font_icon' => '&#x1;||fa||900' ) ), 'not an icon', 'refused: a made up icon' );
	T::refused( $style( '0.0.0.2', array( 'font_icon' => $solid[0]['value'] ) ), 'not an icon field', 'refused: a field that holds no icon' );
};
