<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Divi's dynamic content: where a value can come from, and how a field stores that. */
final class Dynamic_Content {

	const BODY = 'content';

	const LIST_ATTRIBUTE = '_dynamic_attributes';

	/** The source that takes the name of any custom field. */
	const NAMED_FIELD = 'post_meta_key';

	const HIDDEN = 'a custom field this account may not see';

	/** Divi's Role Editor hides the names of custom fields from some accounts. */
	public static function sees_custom_fields(): bool {
		return (bool) et_pb_is_allowed( 'read_dynamic_content_custom_fields' );
	}

	/** The sources Divi offers for a post, without the custom fields this account may not see. */
	public static function sources( int $post_id ): array {
		if ( ! function_exists( 'et_builder_get_dynamic_content_fields' ) || ! function_exists( 'et_builder_serialize_dynamic_content' ) ) {
			throw new Refusal( sprintf( 'Divi %s has no dynamic content in the form used here. Update Divi.', Bridge::divi_version() ) );
		}
		// Divi remembers the list of the first post it was asked about.
		et_builder_clear_get_built_in_dynamic_content_fields_cache();
		$sources = (array) et_builder_get_dynamic_content_fields( $post_id, 'edit' );
		et_builder_clear_get_built_in_dynamic_content_fields_cache();
		if ( ! self::sees_custom_fields() ) {
			$sources = array_filter(
				$sources,
				static function ( string $id ): bool {
					return ! self::is_custom_field( $id );
				},
				ARRAY_FILTER_USE_KEY
			);
		}
		return $sources;
	}

	private static function is_custom_field( string $source ): bool {
		return self::NAMED_FIELD === $source || 0 === strpos( $source, 'custom_meta_' );
	}

	/** What a field takes: text, url or image. Null when Divi offers no dynamic content for it. */
	public static function accepts( string $tag, string $field ): ?string {
		$definition = Site_Styles::fields( $tag )[ $field ] ?? null;
		if ( null === $definition ) {
			return null;
		}
		$type = $definition['dynamic_content'] ?? null;
		if ( null === $type && 'background_image' === $field && 'upload' === ( $definition['type'] ?? '' ) ) {
			// Offered by the background settings of the builder, not by the definition of the field.
			return 'image';
		}
		return in_array( $type, array( 'text', 'url', 'image' ), true ) ? $type : null;
	}

	/** Fields of a module that take dynamic content, as name => type. */
	public static function fields( string $tag ): array {
		$fields = array();
		foreach ( array_keys( (array) Site_Styles::fields( $tag ) ) as $name ) {
			$type = self::accepts( $tag, (string) $name );
			if ( null !== $type ) {
				$fields[ (string) $name ] = $type;
			}
		}
		return $fields;
	}

	/** The binding a stored value holds, as source and settings, or null for a plain value. */
	public static function read( string $stored ): ?array {
		$value = et_builder_parse_dynamic_content( $stored );
		if ( ! $value->is_dynamic() ) {
			return null;
		}
		$source = (string) $value->get_content();
		if ( self::is_custom_field( $source ) && ! self::sees_custom_fields() ) {
			return array(
				'source'   => self::HIDDEN,
				'settings' => (object) array(),
			);
		}
		return array(
			'source'   => $source,
			'settings' => (object) self::settings( $value ),
		);
	}

	/** All settings of a value Divi parsed. Divi itself only gives them one at a time. */
	private static function settings( \ET_Builder_Value $value ): array {
		$data = json_decode( (string) base64_decode( substr( $value->serialize(), strlen( '@ET-DC@' ), -1 ), true ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- how Divi stores it.
		return (array) ( $data['settings'] ?? array() );
	}

	/** Names of the fields an element says are dynamic. */
	public static function bound( array $item ): array {
		return array_values( array_filter( explode( ',', (string) ( $item['atts'][ self::LIST_ATTRIBUTE ] ?? '' ) ) ) );
	}

	/** The value to store for a binding, after checking that the source fits the field. */
	public static function value( array $sources, string $type, string $id, array $settings, int $post_id ): string {
		$source = $sources[ $id ] ?? null;
		if ( null === $source ) {
			throw new Refusal( sprintf( '"%s" is not a source this account can use for this post. Use list-dynamic-content.', $id ) );
		}
		if ( 'any' !== $source['type'] && $type !== $source['type'] ) {
			throw new Refusal( sprintf( 'the field takes a source of type %1$s, and "%2$s" is of type %3$s.', $type, $id, $source['type'] ) );
		}
		$known = (array) ( $source['fields'] ?? array() );
		$clean = array();
		foreach ( $settings as $name => $value ) {
			$name = (string) $name;
			if ( ! isset( $known[ $name ] ) ) {
				throw new Refusal( 'enable_html' === $name && isset( $known['before'] ) && self::is_custom_field( $id ) ? 'enable_html needs an account that may post any HTML (unfiltered_html).' : sprintf( 'source "%1$s" has no setting "%2$s". It has: %3$s.', $id, $name, array() === $known ? 'none' : implode( ', ', array_keys( $known ) ) ) );
			}
			$refusal = self::setting_refusal( $known[ $name ], $name, (string) $value );
			if ( null !== $refusal ) {
				throw new Refusal( sprintf( 'setting "%1$s" of source "%2$s" %3$s', $name, $id, $refusal ) );
			}
			$clean[ $name ] = (string) $value;
		}
		if ( self::NAMED_FIELD === $id && '' === trim( $clean['meta_key'] ?? '' ) ) {
			throw new Refusal( sprintf( 'source "%s" needs the setting meta_key, the name of the custom field.', $id ) );
		}
		foreach ( $known as $name => $field ) {
			if ( 'select_post' === ( $field['type'] ?? '' ) && ! isset( $clean[ $name ] ) ) {
				throw new Refusal( sprintf( 'source "%1$s" needs the setting %2$s, the ID of the post to link to.', $id, $name ) );
			}
		}
		// In the order Divi lists them, which is the order the builder stores them in.
		$clean  = array_merge( array_intersect_key( array_fill_keys( array_keys( $known ), '' ), $clean ), $clean );
		$stored = et_builder_serialize_dynamic_content( true, $id, $clean );
		$back   = et_builder_parse_dynamic_content( $stored );
		if ( ! $back->is_dynamic() || $back->get_content() !== $id || array_keys( self::settings( $back ) ) !== array_keys( $clean ) ) {
			throw new Refusal( sprintf( 'Divi does not read the binding to "%s" back the way it was written, so nothing was saved.', $id ) );
		}
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			// What Divi makes of every binding when such an account saves.
			$back->set_settings( 'enable_html', 'off' );
			$stored = $back->serialize();
		}
		return $stored;
	}

	private static function setting_refusal( array $field, string $name, string $value ): ?string {
		switch ( $field['type'] ?? 'text' ) {
			case 'yes_no_button':
				return in_array( $value, array( 'on', 'off' ), true ) ? null : 'takes on or off.';
			case 'select':
				return isset( $field['options'][ $value ] ) ? null : sprintf( 'takes one of: %s.', implode( ' | ', array_keys( (array) ( $field['options'] ?? array() ) ) ) );
			case 'select_post':
				$post = ctype_digit( $value ) ? get_post( (int) $value ) : null;
				$type = (string) ( $field['post_type'] ?? '' );
				return $post instanceof \WP_Post && ( '' === $type || $type === $post->post_type ) && current_user_can( 'read_post', $post->ID ) ? null : 'takes the ID of a post of that type which this account can read.';
		}
		if ( 'meta_key' === $name ) {
			return self::is_hidden( $value ) ? 'names a field WordPress keeps hidden. Bind it in the Visual Builder if it is meant to be public.' : null;
		}
		if ( preg_match( '/[<>]/', $value ) ) {
			if ( ! current_user_can( 'unfiltered_html' ) ) {
				return 'holds HTML, which needs an account that may post any HTML (unfiltered_html).';
			}
			if ( html_entity_decode( wp_kses_post( $value ) ) !== html_entity_decode( $value ) ) {
				return 'holds HTML that Divi takes out again.';
			}
		}
		return null;
	}

	/** Whether a name leads to a custom field that is kept from visitors. Divi filters the name as HTML before it reads the field. */
	public static function is_hidden( string $name ): bool {
		foreach ( array( $name, wp_kses_post( $name ), wp_strip_all_tags( $name ) ) as $read ) {
			$read = trim( $read );
			if ( '_' === ( $read[0] ?? '' ) || is_protected_meta( $read, 'post' ) ) {
				return true;
			}
		}
		return false;
	}

	/** Why a text of a file may not be stored, or null. $bound says that Divi reads all of it as dynamic content, $shown that it stands outside of the settings. */
	public static function field_refusal( string $stored, bool $bound, bool $shown ): ?string {
		$stored = trim( $stored );
		$unsure = 'holds dynamic content in a form that cannot be checked. Open and save it in the Visual Builder of the other site, and export it again.';
		// For excerpts Divi takes tags out and then fills what is left, without asking the element.
		$bare   = html_entity_decode( wp_strip_all_tags( (string) preg_replace( '/\[[^\]]*\]/', '', $stored ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$whole  = '';
		foreach ( array( $stored, $bare ) as $copy => $text ) {
			$found = preg_match_all( '~@ET-DC@([A-Za-z0-9+/]+=*)@~', $text, $parts );
			// Before it had a code of its own, dynamic content was JSON, and Divi still reads that, with many kinds of quotes.
			$json = preg_replace_callback(
				'/\\\\+u00([0-7][0-9a-f])/i',
				static function ( array $part ): string {
					return chr( (int) hexdec( $part[1] ) );
				},
				str_replace( array( '%22', '“', '”', '″', '\\"' ), '"', $text )
			);
			if ( substr_count( $text, '@ET-DC@' ) !== $found || preg_match( '/"\s*dynamic\s*"\s*:/', (string) $json ) ) {
				return $unsure;
			}
			foreach ( $parts[1] as $index => $code ) {
				$value = json_decode( (string) base64_decode( $code, true ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- how Divi stores it.
				$token = $parts[0][ $index ];
				$whole = '' === $whole ? $token : $whole;
				if ( ! is_array( $value ) || true !== ( $value['dynamic'] ?? null ) || ! is_string( $value['content'] ?? null ) || ! is_array( $value['settings'] ?? null ) ) {
					return $unsure;
				}
				// WordPress changes some letters of a text before Divi reads it, but none in settings.
				if ( $shown && 1 === $copy && wptexturize( $token ) !== $token ) {
					return $unsure;
				}
				$source = $value['content'];
				if ( sanitize_text_field( $source ) !== $source || preg_match( '/@ET|"\s*dynamic/', $source . implode( "\n", array_filter( $value['settings'], 'is_scalar' ) ) ) ) {
					return $unsure;
				}
				if ( self::is_custom_field( $source ) ) {
					$name    = self::NAMED_FIELD === $source ? $value['settings']['meta_key'] ?? '' : substr( $source, strlen( 'custom_meta_' ) );
					$refusal = is_string( $name ) ? self::name_refusal( $name ) : $unsure;
					if ( null !== $refusal ) {
						return $refusal;
					}
				}
			}
		}
		return $bound && ! in_array( $stored, array( '', $whole, "<p>{$whole}</p>" ), true ) ? $unsure : null;
	}

	/** Why this account may not bring in an element that uses this custom field, or null. */
	public static function name_refusal( string $name ): ?string {
		if ( self::is_hidden( $name ) ) {
			return 'uses a custom field that WordPress keeps hidden. Import it in the Visual Builder if the field is meant to be public.';
		}
		return self::sees_custom_fields() ? null : 'uses a custom field, and Divi\'s Role Editor does not give this account "Dynamic Content Custom Fields".';
	}

	/** Whether Divi will drop most HTML of these settings, because of who wrote the post. */
	public static function loses_html( int $post_id, array $settings ): bool {
		return (bool) preg_match( '/[<>]/', implode( '', $settings ) ) && ! user_can( (int) get_post_field( 'post_author', $post_id ), 'unfiltered_html' );
	}
}
