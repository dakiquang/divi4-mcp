<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Text as a visitor reads it, with the place of every character in the stored value. A replacement
 * writes only over the characters it matched, so entities, escapes and markup around them stay as they are.
 */
final class Stored_Text {

	/** What Divi stores in attributes for characters that would end them. */
	const ESCAPES = array(
		'%22' => '"',
		'%92' => '\\',
		'%91' => '[',
		'%93' => ']',
		'%5c' => '\\',
	);

	const NBSP = "\xC2\xA0";

	/** Comments, scripts, styles, tags and what may be a shortcode. */
	const MARKUP = '~<!--.*?(?:-->|$)|<(script|style)\b.*?</\1\s*>|</?[a-z!](?:[^>"\']|"[^"]*"|\'[^\']*\')*+>|\[/?([a-z][\w-]*)(\s[^\]]*)?\]~is';

	private $raw;
	private $attribute;

	/** The value without Divi's escapes: HTML, or text that may hold HTML. */
	private $html;

	/** Offset in the stored value of each byte of $html. */
	private $map;

	public function __construct( string $raw, bool $attribute ) {
		$this->raw                       = $raw;
		$this->attribute                 = $attribute;
		list( $this->html, $this->map ) = $attribute ? self::decoded(
			$raw,
			'/%(?:22|91|92|93|5c)/',
			static function ( string $escape ): string {
				return self::ESCAPES[ $escape ];
			}
		) : self::decoded( $raw, '', null );
	}

	public function html(): string {
		return $this->html;
	}

	/** Turns a range of html() into an edit of the stored value. */
	public function edit( int $from, int $to, string $html ): array {
		return array( $this->map[ $from ], $this->map[ $to ] - $this->map[ $from ], $this->attribute ? self::escaped( $html ) : $html );
	}

	/** The value with edits applied. */
	public function after( array $edits ): self {
		return array() === $edits ? $this : new self( Layout_Writer::spliced( $this->raw, $edits ), $this->attribute );
	}

	/**
	 * Replaces texts, all at once.
	 *
	 * @param array $texts Text => replacement, both as a visitor reads them.
	 * @param bool  $plain Whether the field is a plain text field, where a lone "&" is stored as it is.
	 * @return array|null [edits by offset, text => count, before, after], or null when nothing matches.
	 */
	public function replace( array $texts, bool $plain ): ?array {
		$finds = array_keys( $texts );
		usort(
			$finds,
			static function ( $a, $b ): int {
				return strlen( (string) $b ) - strlen( (string) $a );
			}
		);
		$pattern = '~' . implode(
			'|',
			array_map(
				static function ( $find ): string {
					return preg_quote( (string) $find, '~' );
				},
				$finds
			)
		) . '~';
		$edits    = array();
		$counts   = array();
		$before   = array();
		$after    = array();
		$expected = array();
		foreach ( $this->segments() as list( $text, $map ) ) {
			if ( ! preg_match_all( $pattern, $text, $matches, PREG_OFFSET_CAPTURE ) ) {
				$expected[] = $text;
				continue;
			}
			$changed = array();
			foreach ( $matches[0] as list( $match, $at ) ) {
				$from             = $map[ $at ];
				$to               = $map[ $at + strlen( $match ) ];
				$edits[ $from ]   = array( $from, $to - $from, $this->encoded( (string) $texts[ $match ], $plain ) );
				$counts[ $match ] = ( $counts[ $match ] ?? 0 ) + 1;
				$changed[ $at ]   = array( $at, strlen( $match ), self::spaced( (string) $texts[ $match ] ) );
			}
			$new        = Layout_Writer::spliced( $text, $changed );
			$expected[] = $new;
			$before[]   = self::excerpt( $text );
			$after[]    = self::excerpt( $new );
		}
		if ( array() === $edits ) {
			return null;
		}
		if ( array_column( $this->after( $edits )->segments(), 0 ) !== $expected ) {
			throw new Refusal( sprintf( 'With this replacement, "%s" would be read as something else than text, so nothing was changed.', implode( ' … ', $after ) ) );
		}
		return array( $edits, $counts, implode( ' … ', $before ), implode( ' … ', $after ) );
	}

	/** Text with each kind of space as a plain one, which is how it is compared. */
	public static function spaced( string $text ): string {
		return str_replace( self::NBSP, ' ', $text );
	}

	/** Runs of text between markup, as [text, offsets in the stored value]. Empty runs are included. */
	private function segments(): array {
		if ( false === preg_match_all( self::MARKUP, $this->html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			throw new Refusal( 'A text on this page is too complex to be searched. Limit the call to one element with `element`.' );
		}
		$segments = array();
		$from     = 0;
		foreach ( $matches as $match ) {
			if ( isset( $match[2] ) && '' !== $match[2][0] && ! shortcode_exists( $match[2][0] ) && false === strpos( $match[3][0] ?? '', '=' ) ) {
				// Words in brackets.
				continue;
			}
			$segments[] = $this->segment( $from, $match[0][1] );
			$from       = $match[0][1] + strlen( $match[0][0] );
		}
		$segments[] = $this->segment( $from, strlen( $this->html ) );
		return $segments;
	}

	private function segment( int $from, int $to ): array {
		list( $text, $map ) = self::decoded(
			substr( $this->html, $from, $to - $from ),
			'/&(?:#\d+|#x[0-9a-f]+|[a-z][a-z0-9]*);|\xC2\xA0/i',
			static function ( string $entity ): string {
				return self::spaced( html_entity_decode( $entity, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			}
		);
		foreach ( $map as $i => $at ) {
			$map[ $i ] = $this->map[ $from + $at ];
		}
		return array( $text, $map );
	}

	/** Decodes parts of a text, and gives the offset each decoded byte came from, with one more for the end. */
	private static function decoded( string $text, string $pattern, ?callable $decode ): array {
		$length = strlen( $text );
		if ( '' === $pattern || ! preg_match_all( $pattern, $text, $matches, PREG_OFFSET_CAPTURE ) ) {
			return array( $text, range( 0, $length ) );
		}
		$decoded = '';
		$map     = array();
		$from    = 0;
		foreach ( $matches[0] as list( $part, $at ) ) {
			$new = $decode( $part );
			if ( $new === $part ) {
				continue;
			}
			for ( $i = $from; $i < $at; $i++ ) {
				$map[] = $i;
			}
			for ( $i = 0; $i < strlen( $new ); $i++ ) {
				$map[] = $at;
			}
			$decoded .= substr( $text, $from, $at - $from ) . $new;
			$from     = $at + strlen( $part );
		}
		for ( $i = $from; $i <= $length; $i++ ) {
			$map[] = $i;
		}
		return array( $decoded . substr( $text, $from ), $map );
	}

	/** Text the way this value stores it. */
	private function encoded( string $text, bool $plain ): string {
		if ( ! $plain || false !== strpos( $this->raw, '&amp;' ) || preg_match( '/&#?\w+;/', $text ) ) {
			$text = str_replace( '&', '&amp;', $text );
		}
		$text = str_replace( array( '<', '>' ), array( '&lt;', '&gt;' ), $text );
		return $this->attribute ? self::escaped( $text ) : str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), $text );
	}

	private static function escaped( string $value ): string {
		return str_replace( array( '\\', '"', '[', ']' ), array( '%92', '%22', '%91', '%93' ), $value );
	}

	private static function excerpt( string $text ): string {
		$text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
		return mb_strlen( $text ) > 200 ? mb_substr( $text, 0, 200 ) . '…' : $text;
	}
}
