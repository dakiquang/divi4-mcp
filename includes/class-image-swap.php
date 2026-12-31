<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Finds an image in stored values, in any size WordPress made of it, and puts another in its place. */
final class Image_Swap {

	/** Address without scheme => name of the size. */
	private $urls = array();

	/** ID of the old image, or 0 when it is not in the Media Library. */
	private $from;

	private $to;

	public function __construct( int $from, string $from_url, int $to ) {
		if ( ! self::is_image( $to ) ) {
			throw new Refusal( sprintf( 'Attachment %d is not an image in the Media Library that this account can use.', $to ) );
		}
		if ( $from <= 0 && '' === $from_url ) {
			throw new Refusal( 'Send from_id or from_url, the image to replace.' );
		}
		if ( $from > 0 && ! self::is_image( $from ) ) {
			throw new Refusal( sprintf( 'Attachment %d is not an image in the Media Library. If it was deleted, send its address as from_url.', $from ) );
		}
		if ( $from <= 0 ) {
			$from = self::find( $from_url );
		}
		if ( $from === $to ) {
			throw new Refusal( 'The old and the new image are the same.' );
		}
		$this->from = $from;
		$this->to   = $to;
		$this->urls = $from > 0 ? self::addresses( $from ) : array( self::bare( $from_url ) => 'full' );
	}

	/** A field that holds nothing but the address of the image. */
	public function as_value( Stored_Text $stored ): ?array {
		$url  = $stored->html();
		$size = $this->urls[ self::bare( $url ) ] ?? null;
		if ( null === $size ) {
			return null;
		}
		$new  = $this->replacement( $size )[0];
		$edit = $stored->edit( 0, strlen( $url ), $new );
		return array( array( $edit[0] => $edit ), 1, $url, $new );
	}

	/** A list of attachment IDs. */
	public function in_gallery( Stored_Text $stored ): ?array {
		$list = $stored->html();
		if ( $this->from <= 0 || ! preg_match_all( '/(?<!\d)' . $this->from . '(?!\d)/', $list, $matches, PREG_OFFSET_CAPTURE ) ) {
			return null;
		}
		$edits = array();
		$new   = array();
		foreach ( $matches[0] as list( $id, $at ) ) {
			$edit              = $stored->edit( $at, $at + strlen( $id ), (string) $this->to );
			$edits[ $edit[0] ] = $edit;
			$new[ $at ]        = array( $at, strlen( $id ), (string) $this->to );
		}
		return array( $edits, 1, $list, Layout_Writer::spliced( $list, $new ) );
	}

	/** Images in HTML. */
	public function in_html( Stored_Text $stored ): ?array {
		$html   = $stored->html();
		$edits  = array();
		$before = array();
		$after  = array();
		preg_match_all( '~<img\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*+>~i', $html, $tags, PREG_OFFSET_CAPTURE );
		foreach ( $tags[0] as list( $tag, $at ) ) {
			$atts = self::tag_attributes( $tag );
			$old  = $atts['src'][2] ?? '';
			$size = $this->urls[ self::bare( html_entity_decode( $old, ENT_QUOTES, 'UTF-8' ) ) ] ?? null;
			if ( null === $size ) {
				continue;
			}
			list( $new, $width, $height ) = $this->replacement( $size );
			$changes                      = array( array( $atts['src'][1], strlen( $old ), $new ) );
			if ( $this->from > 0 && isset( $atts['class'] ) && preg_match( '/\bwp-image-' . $this->from . '\b/', $atts['class'][2], $class, PREG_OFFSET_CAPTURE ) ) {
				$changes[] = array( $atts['class'][1] + $class[0][1], strlen( $class[0][0] ), 'wp-image-' . $this->to );
			}
			if ( isset( $atts['width'], $atts['height'] ) && ctype_digit( $atts['width'][2] ) && ctype_digit( $atts['height'][2] ) && $width > 0 && $height > 0 ) {
				$changes[] = array( $atts['height'][1], strlen( $atts['height'][2] ), (string) max( 1, (int) round( (int) $atts['width'][2] * $height / $width ) ) );
			}
			foreach ( array( 'srcset', 'sizes' ) as $name ) {
				// WordPress adds them again for the new image.
				if ( isset( $atts[ $name ] ) ) {
					$changes[] = array( $atts[ $name ][0], strlen( $atts[ $name ][3] ), '' );
				}
			}
			foreach ( $changes as list( $offset, $length, $text ) ) {
				$edit              = $stored->edit( $at + $offset, $at + $offset + $length, $text );
				$edits[ $edit[0] ] = $edit;
			}
			$before[] = $old;
			$after[]  = $new;
		}
		return array() === $edits ? null : array( $edits, count( $before ), implode( ', ', $before ), implode( ', ', $after ) );
	}

	/** Whether the value still leads to the old image after the edits. */
	public function remains( Stored_Text $stored, array $edits ): bool {
		$html = $stored->after( $edits )->html();
		foreach ( array_keys( $this->urls ) as $url ) {
			if ( false !== strpos( $html, $url ) ) {
				return true;
			}
		}
		return $this->from > 0 && preg_match( '/\[gallery\b[^\]]*\bids=["\'][^"\']*(?<!\d)' . $this->from . '(?!\d)/', $html );
	}

	/** [address, width, height] of the new image in a size, or in full when it has no such size. */
	private function replacement( string $size ): array {
		$image = 'full' === $size ? false : wp_get_attachment_image_src( $this->to, $size );
		if ( ! $image ) {
			$meta  = wp_get_attachment_metadata( $this->to );
			$image = array( wp_get_attachment_url( $this->to ), $meta['width'] ?? 0, $meta['height'] ?? 0 );
		}
		return array( (string) $image[0], (int) $image[1], (int) $image[2] );
	}

	private static function is_image( int $id ): bool {
		return 'attachment' === get_post_type( $id ) && 0 === strpos( (string) get_post_mime_type( $id ), 'image/' ) && current_user_can( 'read_post', $id );
	}

	private static function addresses( int $id ): array {
		$full = (string) wp_get_attachment_url( $id );
		$urls = array( self::bare( $full ) => 'full' );
		$meta = wp_get_attachment_metadata( $id );
		foreach ( (array) ( $meta['sizes'] ?? array() ) as $size => $data ) {
			if ( ! empty( $data['file'] ) ) {
				$urls += array( self::bare( self::sibling( $full, $data['file'] ) ) => (string) $size );
			}
		}
		if ( ! empty( $meta['original_image'] ) ) {
			$urls += array( self::bare( self::sibling( $full, $meta['original_image'] ) ) => 'full' );
		}
		return $urls;
	}

	/** The attachment an address belongs to, in any size, or 0. */
	private static function find( string $url ): int {
		$original = (string) preg_replace( '/-\d+x\d+(?=\.[a-z0-9]+$)/i', '', $url );
		foreach ( array_unique( array( $url, $original, (string) preg_replace( '/(?=\.[a-z0-9]+$)/i', '-scaled', $original, 1 ) ) ) as $candidate ) {
			$id = attachment_url_to_postid( $candidate );
			if ( $id > 0 && isset( self::addresses( $id )[ self::bare( $url ) ] ) ) {
				return $id;
			}
		}
		return 0;
	}

	private static function sibling( string $url, string $file ): string {
		return substr( $url, 0, (int) strrpos( $url, '/' ) + 1 ) . $file;
	}

	private static function bare( string $url ): string {
		return (string) preg_replace( '~^https?:~i', '', trim( $url ) );
	}

	/** Attributes of an HTML tag, as name => [offset, offset of the value, value, whole attribute]. */
	private static function tag_attributes( string $tag ): array {
		$atts = array();
		preg_match_all( '~\s+([a-z][\w-]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $tag, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $matches as $match ) {
			$value                               = $match[3] ?? $match[2];
			$atts[ strtolower( $match[1][0] ) ] = array( $match[0][1], $value[1], $value[0], $match[0][0] );
		}
		return $atts;
	}
}
