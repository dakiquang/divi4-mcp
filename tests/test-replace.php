<?php

use Divi4_MCP_Tests as T;

return static function ( int $admin ): void {
	$window = static function (): int {
		return -1000;
	};
	add_filter( 'wp_check_post_lock_window', $window );

	$v       = '_builder_version="4.27.9" _module_preset="default"';
	$page    = static function ( string $modules, string $section = '' ) use ( $v ): string {
		return "[et_pb_section fb_built=\"1\" $v$section][et_pb_row $v][et_pb_column type=\"4_4\" $v]{$modules}[/et_pb_column][/et_pb_row][/et_pb_section]";
	};
	$text    = static function ( string $html, string $atts = '' ) use ( $v ): string {
		return "[et_pb_text $v$atts]{$html}[/et_pb_text]";
	};
	$replace = static function ( int $id, array $input ) {
		return T::run( 'replace-in-layout', $input + array( 'post_id' => $id, 'version' => T::version( $id ) ) );
	};
	/** Replaces one text on a new page and gives the stored content. */
	$try = static function ( string $before, string $find, string $with ) use ( $replace ): string {
		$id    = T::post( $before );
		$reply = $replace( $id, array( 'texts' => array( array( 'find' => $find, 'replace' => $with ) ) ) );
		return is_wp_error( $reply ) ? 'REFUSED ' . $reply->get_error_message() : T::content( $id );
	};

	// Text: only the text changes, and it is stored the way Divi reads it.
	$cases = array(
		'Vietnamese'              => array( '<p>Gọi ngay: Đặng Quảng</p>', 'Đặng Quảng', 'Trần Ánh', '<p>Gọi ngay: Trần Ánh</p>' ),
		'an ampersand'            => array( '<p>Tom &amp; Jerry &amp; co</p>', 'Tom & Jerry', 'R&D <1>', '<p>R&amp;D &lt;1&gt; &amp; co</p>' ),
		'quotes and brackets'     => array( '<p>say "hi" &#91;now&#93;</p>', '"hi" [now]', '"x" [y]', '<p>say "x" &#91;y&#93;</p>' ),
		'a non-breaking space'    => array( '<p>0900&nbsp;123 456</p>', '0900 123 456', '0911 000 111', '<p>0911 000 111</p>' ),
		'a backslash'             => array( '<p>a one b</p>', 'one', 'c\\d', '<p>a c\\d b</p>' ),
		'link and class unmoved'  => array( '<p class="acme"><a href="https://acme.test/acme" title="acme">acme</a> acme</p>', 'acme', 'Zeta', '<p class="acme"><a href="https://acme.test/acme" title="acme">Zeta</a> Zeta</p>' ),
		'comment, style, script'  => array( '<!-- acme --><style>.acme{}</style>acme', 'acme', 'Zeta', '<!-- acme --><style>.acme{}</style>Zeta' ),
		'another shortcode'       => array( '<p>acme</p>[caption id="acme"]x[/caption]', 'acme', 'Zeta', '<p>Zeta</p>[caption id="acme"]x[/caption]' ),
		'entities around it'      => array( '<p>It&#8217;s acme&nbsp;&copy; &lt;ok&gt;</p>', 'acme', 'Zeta', '<p>It&#8217;s Zeta&nbsp;&copy; &lt;ok&gt;</p>' ),
		'a shortcode of no plugin' => array( '<p>acme</p>[gone_plugin title="acme" /]', 'acme', 'Zeta', '<p>Zeta</p>[gone_plugin title="acme" /]' ),
		'something like an entity' => array( '<p>acme</p>', 'acme', '&lt; [gallery]', '<p>&amp;lt; &#91;gallery&#93;</p>' ),
		'removing a text'         => array( '<p>old new</p>', 'old ', '', '<p>new</p>' ),
	);
	foreach ( $cases as $name => list( $before, $find, $with, $after ) ) {
		T::same( $page( $text( $after ) ), $try( $page( $text( $before ) ), $find, $with ), "text with $name" );
	}

	// Attributes, with Divi's own escapes and values per device.
	$blurb  = static function ( string $atts, string $html = '<p>x</p>' ) use ( $v ): string {
		return "[et_pb_blurb $atts $v]{$html}[/et_pb_blurb]";
	};
	$fields = array(
		'Divi escapes'    => array( 'title="Say %22hi%22 %91now%93 100%"', '"hi" [now]', '"a" [b]', 'title="Say %22a%22 %91b%93 100%"' ),
		'a plain and'     => array( 'title="A & B"', 'A & B', 'C & D', 'title="C & D"' ),
		'other escapes'   => array( 'title="a%5cb acme &#8217;"', 'acme', 'Zeta', 'title="a%5cb Zeta &#8217;"' ),
		'a tag sign'      => array( 'title="acme"', 'acme', '1 < 2', 'title="1 &lt; 2"' ),
		'a stored entity' => array( 'title="A &amp; B"', 'A & B', 'C & D', 'title="C &amp; D"' ),
		'markup in it'    => array( 'title="<span class=%22acme%22>acme</span>"', 'acme', 'Zeta', 'title="<span class=%22acme%22>Zeta</span>"' ),
		'single quotes'   => array( "title='acme'", 'acme', 'Zeta', "title='Zeta'" ),
		'a backslash'     => array( 'title="one two"', 'one', 'a\\b', 'title="a%92b two"' ),
		'devices, hover'  => array( 'title="acme" title_tablet="acme t" title_phone="acme p" title_last_edited="on|phone" title__hover="acme h" title__hover_enabled="on|hover"', 'acme', 'Zeta', 'title="Zeta" title_tablet="Zeta t" title_phone="Zeta p" title_last_edited="on|phone" title__hover="Zeta h" title__hover_enabled="on|hover"' ),
		'HTML per device' => array( 'title="x" content_tablet="<p class=%22acme%22>acme &amp; x</p>"', 'acme & x', 'R&D', 'title="x" content_tablet="<p class=%22acme%22>R&amp;D</p>"' ),
		'settings'        => array( 'title="acme" url="https://acme.test" admin_label="acme" module_id="acme" module_class="acme" alt="acme" custom_css_main_element="acme" header_font="acme||||"', 'acme', 'Zeta', 'title="Zeta" url="https://acme.test" admin_label="acme" module_id="acme" module_class="acme" alt="Zeta" custom_css_main_element="acme" header_font="acme||||"' ),
	);
	foreach ( $fields as $name => list( $before, $find, $with, $after ) ) {
		T::same( $page( $blurb( $after ) ), $try( $page( $blurb( $before ) ), $find, $with ), "fields with $name" );
	}

	// Several texts are replaced at once, not one after the other.
	$id    = T::post( $page( $text( '<p>red blue redder</p>' ) . $blurb( 'title="blue"' ) ) );
	$start = T::content( $id );
	$swap  = array( 'texts' => array( array( 'find' => 'red', 'replace' => 'blue' ), array( 'find' => 'blue', 'replace' => 'red' ), array( 'find' => 'redder', 'replace' => 'green' ) ) );
	$dry   = $replace( $id, $swap + array( 'dry_run' => true ) );
	T::same( array( false, $start ), array( $dry['saved'] ?? $dry, T::content( $id ) ), 'a dry run saves nothing' );
	$done = $replace( $id, $swap );
	T::same( $page( $text( '<p>blue red green</p>' ) . $blurb( 'title="red"' ) ), T::content( $id ), 'texts can be swapped, and the longest match wins' );
	T::same( $dry['changes'], $done['changes'], 'a dry run tells what is saved' );
	T::same( array( 4, 2, '0.0.0.0', 'content', 3, 'red blue redder', 'blue red green' ), array( $done['replaced'], count( $done['changes'] ), $done['changes'][0]['address'], $done['changes'][0]['field'], $done['changes'][0]['count'], $done['changes'][0]['before'], $done['changes'][0]['after'] ), 'the reply names each place' );
	T::same( array( array( 'find' => 'red', 'count' => 1 ), array( 'find' => 'blue', 'count' => 2 ), array( 'find' => 'redder', 'count' => 1 ) ), $done['found'], 'and counts each text' );
	T::same( $done['version'], T::version( $id ), 'the returned version is current' );
	T::same( $start, (string) get_post( $done['restore_revision_id'] )->post_content, 'a revision holds the previous content' );

	// Limits and refusals leave the page alone.
	$id    = T::post( $page( $text( '<p>acme acme <b>ac</b>me</p>' ) . $blurb( 'title="acme"' ) ) );
	$start = T::content( $id );
	$one   = static function ( array $entry, array $more = array() ) use ( $replace, $id ) {
		return $replace( $id, $more + array( 'texts' => array( $entry + array( 'find' => 'acme', 'replace' => 'Zeta' ) ) ) );
	};
	T::refused( $one( array( 'expected_count' => 2 ) ), '3 times', 'a count that differs is refused' );
	T::refused( $one( array( 'find' => 'Acme' ) ), 'not found', 'case matters, and no match is a refusal' );
	T::refused( $one( array( 'replace' => 'acme' ) ), 'same', 'nothing to change' );
	T::refused( $one( array( 'replace' => "a\nb" ) ), 'line break', 'line breaks are refused' );
	T::refused( $one( array( 'replace' => '50%22' ), array( 'element' => '0.0.0.1' ) ), '%22', 'a value Divi would show differently is refused' );
	T::refused( $one( array( 'replace' => '[gallery]' ), array( 'element' => '0.0.0.1' ) ), 'read', 'a value WordPress would read as something else is refused' );
	T::refused( $one( array(), array( 'version' => 'old' ) ), 'changed since', 'a stale version is refused' );
	T::refused( $one( array(), array( 'element' => '0.9' ) ), 'no element', 'an unknown address is refused' );
	T::refused( $replace( $id, array() ), 'texts', 'something to replace is needed' );
	T::refused( $replace( $id, array( 'texts' => array( array( 'find' => 'a', 'replace' => 'b' ), array( 'find' => 'a', 'replace' => 'c' ) ) ) ), 'twice', 'a text listed twice is refused' );
	T::same( $start, T::content( $id ), 'refusals change nothing' );
	T::same( 1, $one( array( 'expected_count' => 1 ), array( 'element' => '0.0.0.1' ) )['replaced'] ?? null, 'one element only' );
	T::same( $page( $text( '<p>acme acme <b>ac</b>me</p>' ) . $blurb( 'title="Zeta"' ) ), T::content( $id ), 'the other elements stay' );

	// What is found but left alone is named.
	$form    = "[et_pb_contact_form email=\"a@acme.test\" title=\"a@acme.test\" $v][et_pb_contact_field field_id=\"acme\" field_title=\"acme\" $v][/et_pb_contact_field][/et_pb_contact_form]";
	$id      = T::post( $page( $form . $text( '<p><a href="mailto:a@acme.test">a@acme.test</a></p>' ) ) );
	$reply   = $replace( $id, array( 'texts' => array( array( 'find' => 'a@acme.test', 'replace' => 'b@zeta.test' ) ) ) );
	T::same( array( 2, array( 'email', 'content' ) ), array( $reply['replaced'] ?? $reply, array_column( $reply['skipped'] ?? array(), 'field' ) ), 'the address a form sends to and a link stay, and are named' );
	$id    = T::post( $page( $text( '<p><a href="tel:+84900123456">0900 123 456</a></p>' ) . "[et_pb_button button_text=\"Call\" button_url=\"tel:0900123456\" $v][/et_pb_button]" ) );
	$reply = $replace( $id, array( 'texts' => array( array( 'find' => '0900 123 456', 'replace' => '0911 000 111' ) ) ) );
	T::same( array( 'content', 'button_url' ), array_column( $reply['skipped'] ?? array(), 'field' ), 'links that dial the old number are named' );

	$id    = T::post( $page( $blurb( 'title="<b acme"' ) . $text( 'acme' ) ) );
	$reply = $replace( $id, array( 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ) ) );
	T::same( array( 1, array( 'title' ) ), array( $reply['replaced'] ?? $reply, array_column( $reply['skipped'] ?? array(), 'field' ) ), 'a field WordPress reads as empty is left alone and named' );

	$global  = str_replace( '[et_pb_blurb ', '[et_pb_blurb global_module="77" ', $blurb( 'title="acme"' ) );
	$dynamic = $blurb( '_dynamic_attributes="title" title="@ET-DC@eyJkeW5hbWljIjp0cnVlLCJjb250ZW50IjoicG9zdF90aXRsZSIsInNldHRpbmdzIjp7ImJlZm9yZSI6ImFjbWUifX0=@"', '<p>acme</p>' );
	$code    = "[et_pb_code $v]<b>acme</b>[/et_pb_code]";
	$old     = '[et_pb_text]acme[/et_pb_text]';
	$id      = T::post( $page( $global . $dynamic . $code . $old ) );
	$reply   = $replace( $id, array( 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ) ) );
	T::same( $page( $global . str_replace( '<p>acme</p>', '<p>Zeta</p>', $dynamic ) . $code . $old ), T::content( $id ), 'global elements, dynamic content, code and unversioned elements stay' );
	$why = array_column( $reply['skipped'] ?? array(), 'reason', 'address' );
	T::ok( false !== strpos( $why['0.0.0.0'] ?? '', '77' ) && false !== strpos( $why['0.0.0.2'] ?? '', 'code' ) && isset( $why['0.0.0.3'] ), 'each with its reason and the Library item to edit', $why );
	T::refused( $replace( T::post( $page( $global ) ), array( 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ) ) ), 'Library item 77', 'when nothing can be changed, the refusal says why' );

	// The skipped element names an item in which the change can be made.
	$source = T::post( $page( $text( '<p>acme</p>' ) ) );
	$item   = T::run( 'create-library-item', array( 'post_id' => $source, 'version' => T::version( $source ), 'name' => 'x', 'address' => '0' ) )['item_id'];
	T::$posts[] = $item;
	wp_set_object_terms( $item, 'global', 'scope' );
	$target = T::post( $page( $text( '<p>Zeta</p>' ) ) );
	T::run( 'apply-library-item', array( 'item_id' => $item, 'post_id' => $target, 'version' => T::version( $target ) ) );
	$words = array( 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ) );
	T::ok( false !== strpos( T::content( $target ), "global_module=\"$item\"" ), 'the page uses a global item', T::content( $target ) );
	T::ok( is_wp_error( $replace( $target, $words ) ), 'the page itself holds nothing to replace' );
	T::same( 1, $replace( $item, $words )['replaced'] ?? null, 'the global item does' );
	T::ok( false !== strpos( apply_filters( 'the_content', T::content( $target ) ), 'Zeta' ), 'and the page shows it' );

	// Locked elements follow the same rule as in the builder.
	$locked = $page( str_replace( '[et_pb_text ', '[et_pb_text locked="on" ', $text( '<p>acme</p>' ) ) ) . str_replace( '[et_pb_row ', '[et_pb_row locked="on" ', $page( $text( '<p>acme</p>' ) ) ) . $page( $text( '<p>acme</p>' ) );
	$id     = T::post( $locked );
	T::role_off( 'administrator', 'lock_module' );
	$reply = $replace( $id, $words );
	T::same( array( 1, array( '0.0.0.0', '1.0.0.0' ) ), array( $reply['replaced'] ?? $reply, array_column( $reply['skipped'] ?? array(), 'address' ) ), 'without "Lock Item", a locked element and what it holds stay' );
	T::ok( false !== strpos( $reply['skipped'][1]['reason'] ?? '', 'locked' ), 'and the reason is given', $reply );
	T::roles_back();
	T::same( 2, $replace( $id, $words )['replaced'] ?? null, 'an account that may lock elements can change them' );

	// Role Editor and editors.
	$id = T::post( $page( $text( '<p>acme</p>' ) ) );
	T::role_off( 'administrator', 'edit_content' );
	T::refused( $replace( $id, array( 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ) ) ), 'Role Editor', 'Role Editor: content' );
	T::roles_back();
	T::role_off( 'administrator', 'edit_module' );
	T::refused( $replace( $id, array( 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ) ) ), 'Edit Item', 'Role Editor: items' );
	T::roles_back();
	wp_set_current_user( T::user( 'author' ) );
	T::ok( is_wp_error( $replace( $id, array( 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ) ) ) ), 'an author cannot edit the page of someone else' );
	wp_set_current_user( $admin );

	// Modules of other plugins.
	if ( isset( Divi4_MCP\Bridge::modules()['dsm_flipbox_child'] ) ) {
		$flip = "[dsm_flipbox $v][dsm_flipbox_child title=\"acme\" button_url=\"https://acme.test\" $v]<p>acme</p>[/dsm_flipbox_child][/dsm_flipbox]";
		T::same( $page( str_replace( array( '"acme"', '<p>acme' ), array( '"Zeta"', '<p>Zeta' ), $flip ) ), $try( $page( $flip ), 'acme', 'Zeta' ), 'a module of another plugin' );
	}

	// Images.
	$image = static function ( string $name, int $width, int $height ): int {
		$canvas = imagecreatetruecolor( $width, $height );
		ob_start();
		imagepng( $canvas );
		$file = wp_upload_bits( $name . '.png', null, ob_get_clean() );
		$id   = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $name ), $file['file'] );
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
		T::$posts[] = $id;
		return $id;
	};
	$from   = $image( 'd4m-old', 800, 600 );
	$to     = $image( 'd4m-new', 900, 450 );
	$url    = static function ( int $id, string $size = 'full' ): string {
		return wp_get_attachment_image_src( $id, $size )[0];
	};
	$http   = static function ( string $address ): string {
		return 0 === strpos( $address, 'https:' ) ? 'http:' . substr( $address, 6 ) : 'https:' . substr( $address, 5 );
	};
	$layout = static function ( string $full, string $other, string $medium, int $id, string $size, string $link ) use ( $page, $text, $v ): string {
		return $page(
			"[et_pb_image src=\"$full\" url=\"$link\" alt=\"Old\" $v][/et_pb_image][et_pb_gallery gallery_ids=\"5,$id,7\" $v][/et_pb_gallery]"
			. $text( "<p><img class=\"alignleft wp-image-$id size-medium\" src=\"$medium\" alt=\"a\" $size /> text</p>" )
			. $text( 'x', " content_tablet=\"<img src=%22$full%22 alt=%22%91a%93%22>\"" ),
			" background_image=\"$full\" background_image_tablet=\"$other\" background_image_last_edited=\"on|tablet\""
		);
	};
	$old    = $layout( $url( $from ), $http( $url( $from ) ), $url( $from, 'medium' ), $from, 'width="300" height="225"', $url( $from ) );
	$new    = $layout( $url( $to ), $url( $to ), $url( $to, 'medium' ), $to, 'width="300" height="150"', $url( $from ) );
	$id     = T::post( $old );
	$dry    = $replace( $id, array( 'image' => array( 'from_id' => $from, 'to_id' => $to ), 'dry_run' => true ) );
	$reply  = $replace( $id, array( 'image' => array( 'from_id' => $from, 'to_id' => $to, 'expected_count' => 6 ) ) );
	T::same( $new, T::content( $id ), 'an image is replaced in modules, backgrounds, galleries and text' );
	T::same( array( 6, $dry['changes'] ), array( $reply['replaced'] ?? $reply, $reply['changes'] ?? null ), 'and each place is named, in a dry run too' );
	T::same( array( 'url' ), array_column( $reply['skipped'] ?? array(), 'field' ), 'a link to the old file is named and left alone' );
	$html = apply_filters( 'the_content', T::content( $id ) );
	T::ok( false !== strpos( $html, $url( $to ) ) && false === strpos( $html, '[et_pb' ), 'Divi shows the new image', substr( $html, 0, 400 ) );

	$id = T::post( $old );
	T::same( 6, $replace( $id, array( 'image' => array( 'from_url' => $url( $from, 'medium' ), 'to_id' => $to ) ) )['replaced'] ?? null, 'the address of any size finds the image' );
	$id    = T::post( $page( $text( '<p><a href="' . $url( $from ) . '"><img src="' . $url( $from, 'medium' ) . '" srcset="' . $url( $from ) . ' 800w" sizes="100vw"></a></p>' ) ) );
	$reply = $replace( $id, array( 'image' => array( 'from_id' => $from, 'to_id' => $to ) ) );
	T::same( $page( $text( '<p><a href="' . $url( $from ) . '"><img src="' . $url( $to, 'medium' ) . '"></a></p>' ) ), T::content( $id ), 'sizes of the old image do not stay behind' );
	T::same( array( 'content' ), array_column( $reply['skipped'] ?? array(), 'field' ), 'the link around it is named' );
	$both = $replace( T::post( $page( "[et_pb_image src=\"{$url( $from )}\" alt=\"acme\" $v][/et_pb_image]" ) ), array( 'image' => array( 'from_id' => $from, 'to_id' => $to ), 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ) ) );
	T::same( array( 2, array( 'src', 'alt' ) ), array( $both['replaced'] ?? $both, array_column( $both['changes'] ?? array(), 'field' ) ), 'an image and its text in one call' );
	T::refused( $replace( T::post( $old ), array( 'image' => array( 'from_id' => $from, 'to_id' => $to, 'expected_count' => 5 ) ) ), '6 times', 'a count of images that differs is refused' );

	$id = T::post( $page( $blurb( "background_image__hover=\"{$url( $from )}\" background_image__hover_enabled=\"on|hover\" background_image__sticky=\"{$url( $from )}\"" ), " bg_img_1=\"{$url( $from )}\"" ) );
	T::same( 3, $replace( $id, array( 'image' => array( 'from_id' => $from, 'to_id' => $to ) ) )['replaced'] ?? null, 'backgrounds of columns, for hover and for sticky elements' );
	T::same( false, strpos( T::content( $id ), 'd4m-old' ), 'hold the new image' );
	$id = T::post( $page( "[et_pb_image src=\"https://cdn.test/a.png\" $v][/et_pb_image]" ) );
	T::same( 1, $replace( $id, array( 'image' => array( 'from_url' => 'https://cdn.test/a.png', 'to_id' => $to ) ) )['replaced'] ?? null, 'an image that is not in the Media Library' );
	T::refused( $replace( $id, array( 'image' => array( 'from_id' => $from, 'to_id' => $to ) ) ), 'not found', 'no match is a refusal' );
	T::refused( $replace( $id, array( 'image' => array( 'from_id' => $from, 'to_id' => $id ) ) ), 'not an image', 'the new image must be an image' );
	T::refused( $replace( $id, array( 'image' => array( 'to_id' => $to ) ) ), 'from_id', 'the old image is needed' );
	T::refused( $replace( $id, array( 'image' => array( 'from_id' => $to, 'to_id' => $to ) ) ), 'same', 'the same image is refused' );

	// Fields that a module of another plugin declares without saying what they hold.
	$guess = new ReflectionMethod( Divi4_MCP\Replacement::class, 'is_setting' );
	$guess->setAccessible( true );
	foreach ( array( 'Phone:' => false, 'Open 24/7' => false, 'Sale 50% off' => false, 'https://acme.test/a' => true, 'a@acme.test' => true, '12px' => true, '[form id="1"]' => true, 'main_menu' => true ) as $value => $setting ) {
		T::same( $setting, $guess->invoke( null, 'some_field', array( 'type' => 'text' ), $value ), "\"$value\" is " . ( $setting ? 'a setting' : 'a text' ) );
	}

	// A long page.
	$id    = T::post( str_repeat( $page( $text( str_repeat( '<p>Lorem <b>ipsum</b> &amp; acme dolor</p>', 40 ) ) . $blurb( 'title="acme" url="/x"' ) ), 150 ) );
	$began = microtime( true );
	$reply = $replace( $id, array( 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ), 'dry_run' => true ) );
	T::same( 6150, $reply['replaced'] ?? $reply, 'a page with 600 elements' );
	T::ok( microtime( true ) - $began < 10, 'takes seconds, not minutes', round( microtime( true ) - $began, 1 ) );

	// Library items and Theme Builder layouts.
	$footer = T::post( $page( $text( '<p>acme</p>' ) ), array( 'post_type' => 'et_footer_layout', 'post_status' => 'publish' ) );
	T::same( 1, $replace( $footer, array( 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ) ) )['replaced'] ?? null, 'a footer of the Theme Builder' );
	$item = T::post( $text( '<p>acme</p>' ), array( 'post_type' => 'et_pb_layout', 'post_status' => 'publish' ) );
	T::same( 1, $replace( $item, array( 'texts' => array( array( 'find' => 'acme', 'replace' => 'Zeta' ) ) ) )['replaced'] ?? null, 'a Library item' );
	T::same( $text( '<p>Zeta</p>' ), T::content( $item ), 'is changed the same way' );

	remove_filter( 'wp_check_post_lock_window', $window );
};
