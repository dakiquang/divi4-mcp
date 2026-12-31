<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Changes attributes of one element. */
final class Opening_Tag {

	/**
	 * The edit that sets or removes attributes in an opening tag and leaves its other bytes alone.
	 *
	 * @param array $set Attribute name => stored value, or null to remove the attribute.
	 */
	public static function edit( string $content, array $element, string $address, array $set ): array {
		$end = $element['content_at'] >= 0 ? $element['content_at'] : $element['end'];
		$old = substr( $content, $element['start'], $end - $element['start'] );
		$new = $old;
		foreach ( $set as $name => $value ) {
			$name    = (string) $name;
			$pattern = '/\s' . preg_quote( $name, '/' ) . '="[^"]*"/';
			$found   = preg_match_all( $pattern, $new );
			if ( 1 === $found ) {
				$new = preg_replace_callback(
					$pattern,
					static function ( array $part ) use ( $name, $value ): string {
						return null === $value ? '' : sprintf( '%1$s%2$s="%3$s"', $part[0][0], $name, $value );
					},
					$new
				);
			} elseif ( 0 === $found && null === $value && ! isset( $element['atts'][ $name ] ) ) {
				continue;
			} elseif ( 0 === $found && preg_match( '/\s*\/?\]$/', $new, $close ) && ! isset( $element['atts'][ $name ] ) ) {
				$new = substr( $new, 0, -strlen( $close[0] ) ) . sprintf( ' %s="%s"', $name, $value ) . $close[0];
			} else {
				throw new Refusal( sprintf( 'Element %1$s writes "%2$s" in a form that cannot be edited here. Open and save the page in the Visual Builder first.', $address, $name ) );
			}
		}
		return array( $element['start'], strlen( $old ), $new );
	}
}
