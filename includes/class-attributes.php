<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Finds attribute values of an element in the stored layout. */
final class Attributes {

	/**
	 * Attributes with a name, as name => [offset in the layout, stored value, readable].
	 * A value is readable when WordPress hands it to Divi the way it is stored.
	 */
	public static function of( array $item ): array {
		$found = array();
		preg_match_all( get_shortcode_atts_regex(), $item['atts_raw'], $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		foreach ( $matches as $match ) {
			foreach ( array( 1, 3, 5 ) as $group ) {
				if ( '' === ( $match[ $group ][0] ?? '' ) ) {
					continue;
				}
				list( $value, $at ) = $match[ $group + 1 ];
				$name               = strtolower( $match[ $group ][0] );
				$read               = preg_replace( '/[\x{00a0}\x{200b}]+/u', ' ', $value );
				$found[ $name ]     = array( $item['atts_at'] + $at, $value, ( $item['atts'][ $name ] ?? null ) === $read );
			}
		}
		return $found;
	}

	/** The field an attribute belongs to: title for title_tablet or title__hover. Null when it only says that such a value is on. */
	public static function field( string $name, array $fields ): ?string {
		if ( preg_match( '/(?:_last_edited|__hover_enabled|__sticky_enabled)$/', $name ) ) {
			return null;
		}
		$base = (string) preg_replace( Site_Styles::STATES, '', $name );
		return isset( $fields[ $base ] ) || ! isset( $fields[ $name ] ) ? $base : $name;
	}
}
