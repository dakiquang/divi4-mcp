<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Builds section, row and column shortcodes the way Divi 4's Visual Builder saves them, and finds where they go. */
final class Structure {

	const SECTION = 'et_pb_section';

	const ROW = 'et_pb_row';

	/** Column structures Divi offers for a regular section, such as "1_2,1_2". */
	public static function row_structures(): array {
		$columns = function_exists( 'et_builder_get_columns' ) ? et_builder_get_columns() : array();
		return array_values( array_unique( (array) ( $columns['regular'] ?? array() ) ) );
	}

	public static function sections( array $sections ): string {
		$markup = '';
		foreach ( array_values( $sections ) as $index => $section ) {
			$type = $section['type'] ?? 'regular';
			$rows = $section['rows'] ?? null;
			if ( 'specialty' === $type ) {
				throw new Refusal( sprintf( 'Section %d: specialty sections cannot be created here. Duplicate an existing one with wp_update_page_layout instead.', $index ) );
			}
			if ( 'fullwidth' === $type ) {
				if ( ! empty( $rows ) ) {
					throw new Refusal( sprintf( 'Section %d: a fullwidth section holds fullwidth modules and no rows.', $index ) );
				}
				$markup .= self::element( self::SECTION, array( 'fb_built' => '1', 'fullwidth' => 'on' ), '' );
				continue;
			}
			if ( 'regular' !== $type ) {
				throw new Refusal( sprintf( 'Section %1$d: "%2$s" is not a section type. Use "regular" or "fullwidth".', $index, $type ) );
			}
			$markup .= self::element( self::SECTION, array( 'fb_built' => '1' ), self::rows( empty( $rows ) ? array( '4_4' ) : $rows ) );
		}
		return $markup;
	}

	public static function rows( array $rows ): string {
		$allowed = self::row_structures();
		$markup  = '';
		foreach ( $rows as $row ) {
			$structure = str_replace( ' ', '', (string) $row );
			if ( ! in_array( $structure, $allowed, true ) ) {
				throw new Refusal( sprintf( '"%1$s" is not a column structure Divi offers. Use one of: %2$s.', $structure, implode( ' | ', $allowed ) ) );
			}
			$columns = '';
			foreach ( explode( ',', $structure ) as $type ) {
				$columns .= self::element( 'et_pb_column', array( 'type' => $type ), '' );
			}
			$markup .= self::element( self::ROW, '4_4' === $structure ? array() : array( 'column_structure' => $structure ), $columns );
		}
		return $markup;
	}

	private static function element( string $tag, array $atts, string $content ): string {
		$atts  += array(
			'_builder_version' => Bridge::divi_version(),
			'_module_preset'   => 'default',
		);
		$markup = '[' . $tag;
		foreach ( $atts as $name => $value ) {
			$markup .= sprintf( ' %s="%s"', $name, $value );
		}
		return $markup . ']' . $content . '[/' . $tag . ']';
	}

	/**
	 * Byte offset at which a new child goes.
	 *
	 * @param array       $siblings Parsed items at that level.
	 * @param string|null $tag      The only element allowed at that level; null for any module.
	 * @param int|null    $position Position among the elements, from 0; null for the end.
	 * @param int         $empty_at Offset to use when the level holds no element.
	 * @param string      $where    Name of the level for messages.
	 */
	public static function offset( array $siblings, ?string $tag, ?int $position, int $empty_at, string $where ): int {
		$elements = array_values(
			array_filter(
				$siblings,
				static function ( array $item ): bool {
					return ! Bridge::is_text( $item );
				}
			)
		);
		foreach ( $elements as $element ) {
			if ( null === $tag ? in_array( $element['tag'], Library::STRUCTURE, true ) : $element['tag'] !== $tag ) {
				throw new Refusal( sprintf( '%1$s holds a %2$s, so a %3$s cannot be added to it.', $where, $element['tag'], $tag ?? 'module' ) );
			}
		}
		$count = count( $elements );
		if ( null !== $position && ( $position < 0 || $position > $count ) ) {
			throw new Refusal( sprintf( 'Position %1$d does not exist: %2$s has %3$d, so use 0 to %3$d.', $position, $where, $count ) );
		}
		if ( 0 === $count ) {
			return $empty_at;
		}
		return null === $position || $position === $count ? $elements[ $count - 1 ]['end'] : $elements[ $position ]['start'];
	}

	/** The item at an address such as "0.1.0", with its ancestors first. */
	public static function path( array $items, string $address ): array {
		$path = array();
		foreach ( explode( '.', $address ) as $index ) {
			$item = ctype_digit( $index ) ? ( $items[ (int) $index ] ?? null ) : null;
			if ( null === $item || Bridge::is_text( $item ) ) {
				throw new Refusal( sprintf( 'There is no element at address "%s". Read the layout again with wp_get_page_layout.', $address ) );
			}
			$path[] = $item;
			$items  = $item['children'];
		}
		return $path;
	}

	/** Addresses of the elements that start inside a byte range, nested, down to columns. */
	public static function outline( array $items, int $from, int $to, string $prefix = '' ): array {
		$found = array();
		foreach ( array_values( $items ) as $index => $item ) {
			$address = '' === $prefix ? (string) $index : $prefix . '.' . $index;
			if ( Bridge::is_text( $item ) ) {
				continue;
			}
			if ( $item['start'] >= $from && $item['end'] <= $to ) {
				$entry    = array(
					'address' => $address,
					'type'    => $item['tag'],
				);
				$children = self::outline( $item['children'], $from, $to, $address );
				if ( array() !== $children ) {
					$entry['children'] = $children;
				}
				$found[] = $entry;
			} elseif ( $item['start'] < $from && $item['end'] > $to ) {
				$found = array_merge( $found, self::outline( $item['children'], $from, $to, $address ) );
			}
		}
		return $found;
	}
}
