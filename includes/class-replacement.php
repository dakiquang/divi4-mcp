<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Plans the replacement of texts and an image in a layout, and notes what it leaves alone. */
final class Replacement {

	const TEXT_TYPES = array( 'text', 'textarea', 'tiny_mce' );

	/** Names that say nothing to a visitor, in any module. */
	const NAMES_FOR_EDITORS = array( 'admin_label', 'admin_title', 'module_id', 'module_class' );

	/** Text fields that hold a setting, by the end of their name. */
	const SETTINGS = '/(?:^|_)(?:id|ids|class|css|url|uri|link|src|path|key|email|email_address|bcc|cc|skype|telegram|messenger|phone_number|sms_number|whatsapp_number|username|selector|shortcode|code)$/';

	/** The same for fields that Divi does not mark as text to show. */
	const UNMARKED_SETTINGS = '/(?:^|_)(?:address|format|height|width|number|percent|location|cursor|anchor|separator|taxonomy_name)$/';

	/** Values that are no text: an address, a number, a shortcode or an identifier. */
	const NO_TEXT = '~^(?:(?:[a-z][a-z0-9+.-]*:|/|#)\S+|[^\s@]+@[^\s@]+\.[^\s@]+|[\d.,]+(?:px|%|em|rem|vh|vw)?|\[.*\]|[a-z0-9]+(?:_[a-z0-9]+)+)$~is';

	private $content;
	private $modules;

	/** Text => replacement. */
	private $texts;

	/** Image_Swap or null. */
	private $image;

	private $edits   = array();
	private $written = array();
	private $counts  = array();
	private $images  = 0;
	private $changes = array();
	private $skipped = array();

	/** Position, refusal and address of the element at hand. */
	private $path;
	private $refusal;
	private $address;

	public function __construct( string $content, array $texts, ?Image_Swap $image ) {
		$this->content = $content;
		$this->modules = Bridge::modules();
		$this->texts   = $texts;
		$this->image   = $image;
	}

	/** Goes through an element and what it holds. */
	public function visit( array $path, string $address ): void {
		$item          = $path[ count( $path ) - 1 ];
		$this->path    = $path;
		$this->address = $address;
		$this->refusal = null;
		$fields        = $this->modules[ $item['tag'] ]['fields'] ?? array();
		foreach ( Attributes::of( $item ) as $name => list( $at, $raw, $readable ) ) {
			$base = Attributes::field( (string) $name, $fields );
			if ( null !== $base && '_' !== $name[0] ) {
				$this->value( (string) $name, $base, $fields[ $base ] ?? array(), $at, $raw, $readable );
			}
		}
		$children = array();
		foreach ( array_values( $item['children'] ) as $index => $child ) {
			if ( ! Bridge::is_text( $child ) ) {
				$children[ $index ] = $child;
			}
		}
		if ( array() === $children && null !== $item['content'] && $item['content_at'] >= 0 && isset( $this->modules[ $item['tag'] ] ) && ! in_array( $item['tag'], Library::STRUCTURE, true ) ) {
			$type = (string) ( $fields['content']['type'] ?? $fields['raw_content']['type'] ?? '' );
			if ( in_array( $type, self::TEXT_TYPES, true ) ) {
				$this->value( 'content', 'content', array( 'type' => 'tiny_mce' ), $item['content_at'], $item['content'], true, false );
			} elseif ( $this->mentions( $item['content'] ) || ( null !== $this->image && $this->image->remains( new Stored_Text( $item['content'], false ), array() ) ) ) {
				$this->skip( 'content', 'codemirror' === $type ? 'it holds code; change it in the Divi Builder.' : 'this module does not declare it as text; change it in the Divi Builder.' );
			}
		}
		foreach ( $children as $index => $child ) {
			$this->visit( array_merge( $path, array( $child ) ), $address . '.' . $index );
		}
	}

	public function edits(): array {
		return $this->edits;
	}

	/** Refuses when the new layout does not hold exactly the values that were planned. */
	public function verify(): void {
		$items = Bridge::items( Layout_Writer::spliced( $this->content, $this->edits ) );
		foreach ( $this->written as list( $address, $field, $attribute, $value ) ) {
			$path = Structure::path( $items, $address );
			$item = $path[ count( $path ) - 1 ];
			if ( $attribute ) {
				$now  = Attributes::of( $item )[ $field ] ?? null;
				$same = null !== $now && $now[2] && $now[1] === $value;
			} else {
				$same = $item['content'] === $value;
			}
			if ( ! $same ) {
				throw new Refusal( sprintf( 'WordPress would not read "%1$s" of element %2$s back as sent, so nothing was changed.', $field, $address ) );
			}
		}
	}

	public function counts(): array {
		return $this->counts;
	}

	public function images(): int {
		return $this->images;
	}

	public function changes(): array {
		return $this->changes;
	}

	public function skipped(): array {
		return array_values( $this->skipped );
	}

	private function value( string $name, string $base, array $field, int $at, string $raw, bool $readable, bool $attribute = true ): void {
		if ( '' === $raw ) {
			return;
		}
		$stored = new Stored_Text( $raw, $attribute );
		$edits  = array();
		if ( null !== $this->image ) {
			$edits = $this->image_edits( $stored, $name, $base, $field, $readable );
		}
		if ( array() !== $this->texts ) {
			$edits += $this->text_edits( $stored, $name, $base, $field, $readable, $attribute );
		}
		if ( array() === $edits ) {
			return;
		}
		$this->written[] = array( $this->address, $name, $attribute, Layout_Writer::spliced( $raw, $edits ) );
		foreach ( $edits as list( $offset, $length, $text ) ) {
			$this->edits[ $at + $offset ] = array( $at + $offset, $length, $text );
		}
	}

	private function text_edits( Stored_Text $stored, string $name, string $base, array $field, bool $readable, bool $attribute ): array {
		$type = (string) ( $field['type'] ?? '' );
		if ( in_array( $base, self::NAMES_FOR_EDITORS, true ) || ! in_array( $type, array_merge( self::TEXT_TYPES, array( 'options_list' ) ), true ) ) {
			return array();
		}
		$html = $stored->html();
		if ( 0 === strpos( $html, '@ET-DC@' ) ) {
			$setting = json_decode( (string) base64_decode( substr( $html, 7 ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- how Divi stores dynamic content.
			if ( $this->mentions( (string) wp_json_encode( $setting, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) ) {
				$this->skip( $name, 'it is filled by Divi dynamic content; change that in the Divi Builder.' );
			}
			return array();
		}
		if ( 'options_list' === $type ) {
			if ( $this->mentions( $html ) ) {
				$this->skip( $name, 'it is a list of options; change it in the Divi Builder.' );
			}
			return array();
		}
		if ( self::is_setting( $base, $field, $html ) ) {
			if ( $this->mentions( $html ) || $this->dials( $html ) ) {
				$this->skip( $name, 'it holds a link or a setting, not a text to read; change it with wp_update_page_layout.' );
			}
			return array();
		}

		if ( ! $readable ) {
			if ( $this->mentions( $html ) ) {
				$this->skip( $name, 'WordPress does not read this value the way it is stored; correct it in the Divi Builder.' );
			}
			return array();
		}
		$found   = $stored->replace( $this->texts, 'tiny_mce' !== $type );
		$refusal = null === $found ? null : $this->refusal( $name, $base );
		if ( null !== $refusal ) {
			$this->skip( $name, $refusal );
			return array();
		}
		if ( $this->in_a_tag( $html ) ) {
			$this->skip( $name, 'a link, or a text inside an HTML tag, holds it too; change that with wp_update_page_layout.' );
		}
		if ( null === $found ) {
			return array();
		}
		list( $edits, $counts, $before, $after ) = $found;
		foreach ( $counts as $text => $count ) {
			$text    = (string) $text;
			$problem = $attribute ? Bridge::value_refusal( $this->tag(), $name, (string) $this->texts[ $text ] ) : null;
			if ( null !== $problem ) {
				throw new Refusal( sprintf( 'Element %1$s: the replacement of "%2$s" in %3$s %4$s.', $this->address, $text, $name, $problem ) );
			}
			$this->counts[ $text ] = ( $this->counts[ $text ] ?? 0 ) + $count;
		}
		$this->change( $name, array_sum( $counts ), $before, $after );
		return $edits;
	}

	private function image_edits( Stored_Text $stored, string $name, string $base, array $field, bool $readable ): array {
		$found = 'upload-gallery' === ( $field['type'] ?? '' ) || 'gallery_ids' === $base ? $this->image->in_gallery( $stored ) : null;
		if ( null === $found && 'url' !== ( $field['dynamic_content'] ?? '' ) && ! in_array( $field['type'] ?? '', self::TEXT_TYPES, true ) ) {
			// Fields of other types that hold only the address of an image show it: Divi keeps some without the type "upload".
			$found = $this->image->as_value( $stored );
		}
		$found = $found ?? $this->image->in_html( $stored );
		if ( null !== $found ) {
			$refusal = $readable ? $this->refusal( $name, $base ) : 'WordPress does not read this value the way it is stored; correct it in the Divi Builder.';
			if ( null !== $refusal ) {
				$this->skip( $name, $refusal );
				return array();
			}
		}
		list( $edits, $count, $before, $after ) = $found ?? array( array(), 0, '', '' );
		if ( $this->image->remains( $stored, $edits ) ) {
			$this->skip( $name, 'a link, CSS or a shortcode leads to the old image; change that by hand if it should follow.' );
		}
		if ( $count > 0 ) {
			$this->images += $count;
			$this->change( $name, $count, $before, $after );
		}
		return $edits;
	}

	private static function is_setting( string $base, array $field, string $value ): bool {
		$marked = (string) ( $field['dynamic_content'] ?? '' );
		if ( 'url' === $marked || preg_match( self::SETTINGS, $base ) ) {
			return true;
		}
		return 'text' !== $marked && 'tiny_mce' !== ( $field['type'] ?? '' ) && ( preg_match( self::UNMARKED_SETTINGS, $base ) || preg_match( self::NO_TEXT, trim( $value ) ) );
	}

	private function mentions( string $value ): bool {
		$value = Stored_Text::spaced( html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		foreach ( array_keys( $this->texts ) as $text ) {
			if ( false !== strpos( $value, (string) $text ) ) {
				return true;
			}
		}
		return false;
	}

	/** Whether a link calls one of the texts, however either is written. */
	private function dials( string $link ): bool {
		if ( 0 !== stripos( ltrim( $link ), 'tel:' ) ) {
			return false;
		}
		$called = (string) preg_replace( '/\D/', '', $link );
		foreach ( array_keys( $this->texts ) as $text ) {
			$digits = ltrim( (string) preg_replace( '/\D/', '', (string) $text ), '0' );
			if ( strlen( $digits ) >= 6 && preg_match( '/^[\d\s().+-]+$/', (string) $text ) && substr( $called, -strlen( $digits ) ) === $digits ) {
				return true;
			}
		}
		return false;
	}

	private function in_a_tag( string $html ): bool {
		preg_match_all( '~\s(?:href|alt|title)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', implode( ' ', self::tags( $html ) ), $matches, PREG_SET_ORDER );
		foreach ( $matches as $match ) {
			$value = $match[2] ?? $match[1];
			if ( $this->mentions( $value ) || $this->dials( $value ) ) {
				return true;
			}
		}
		return false;
	}

	private static function tags( string $html ): array {
		preg_match_all( '~<[a-z](?:[^>"\']|"[^"]*"|\'[^\']*\')*+>~i', $html, $matches );
		return $matches[0];
	}

	private function tag(): string {
		return $this->path[ count( $this->path ) - 1 ]['tag'];
	}

	private function refusal( string $name, string $base ): ?string {
		if ( null === $this->refusal ) {
			$this->refusal = (string) Bridge::replace_refusal( $this->path );
		}
		return '' !== $this->refusal ? $this->refusal : Bridge::replace_field_refusal( $this->path[ count( $this->path ) - 1 ], $name, $base );
	}

	private function change( string $name, int $count, string $before, string $after ): void {
		$this->changes[] = array(
			'address' => $this->address,
			'type'    => $this->tag(),
			'field'   => $name,
			'count'   => $count,
			'before'  => $before,
			'after'   => $after,
		);
	}

	private function skip( string $name, string $reason ): void {
		$this->skipped[ $this->address . ' ' . $name ] = array(
			'address' => $this->address,
			'type'    => $this->tag(),
			'field'   => $name,
			'reason'  => $reason,
		);
	}
}
