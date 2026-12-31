<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Divi's own list of icons, which holds its icon font and Font Awesome. */
final class Icons {

	public static function find( array $input ): array {
		Bridge::require_ready();
		$words = preg_split( '/[\s,_-]+/', strtolower( trim( (string) $input['search'] ) ), -1, PREG_SPLIT_NO_EMPTY );
		$style = (string) ( $input['style'] ?? '' );
		$found = array();
		foreach ( self::all() as $icon ) {
			$name   = strtolower( (string) $icon['name'] );
			$terms  = preg_split( '/[\s,_-]+/', strtolower( $icon['search_terms'] . ' ' . $icon['name'] ), -1, PREG_SPLIT_NO_EMPTY );
			$styles = array_map( 'strval', (array) $icon['styles'] );
			if ( array() === $words || ( '' !== $style && ! in_array( $style, $styles, true ) ) ) {
				continue;
			}
			$rank = $name === implode( ' ', $words ) || $name === implode( '-', $words ) ? 3 : 0;
			foreach ( $words as $word ) {
				$whole = in_array( $word, $terms, true );
				if ( ! $whole && array() === preg_grep( '/^' . preg_quote( $word, '/' ) . '/', $terms ) ) {
					continue 2;
				}
				$rank += $whole ? 1 : 0;
			}
			$value = self::value( $icon );
			// Only values that Divi reads back as this icon.
			if ( et_pb_check_and_convert_icon_raw_value( $value ) === $value ) {
				$found[] = array(
					'rank'   => $rank,
					'name'   => (string) $icon['name'],
					'value'  => $value,
					'styles' => $styles,
				);
			}
		}
		$order = array_keys( $found );
		array_multisort( array_column( $found, 'rank' ), SORT_DESC, $order, SORT_ASC, $found );
		return array(
			'found' => count( $found ),
			'icons' => array_map(
				static function ( array $icon ): array {
					unset( $icon['rank'] );
					return $icon;
				},
				array_slice( $found, 0, (int) ( $input['limit'] ?? 20 ) )
			),
		);
	}

	/** Names of the fields of a module that hold an icon. */
	public static function fields( string $tag ): array {
		return array_map(
			'strval',
			array_keys(
				array_filter(
					Site_Styles::fields( $tag ) ?? array(),
					static function ( $field ): bool {
						return 'select_icon' === ( $field['type'] ?? '' );
					}
				)
			)
		);
	}

	/** Whether a value is an icon of the list, the way Divi stores it. */
	public static function is_value( string $value ): bool {
		static $known = null;
		if ( null === $known ) {
			$known = array();
			foreach ( self::all() as $icon ) {
				$known[ self::value( $icon ) ] = true;
			}
		}
		return isset( $known[ $value ] );
	}

	private static function value( array $icon ): string {
		return et_pb_build_extended_font_icon_value( $icon['unicode'], empty( $icon['is_divi_icon'] ) ? 'fa' : 'divi', (string) $icon['font_weight'] );
	}

	private static function all(): array {
		$file  = defined( 'ET_BUILDER_DIR' ) ? ET_BUILDER_DIR . 'feature/icon-manager/full_icons_list.json' : '';
		$icons = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
		if ( ! is_array( $icons ) || ! function_exists( 'et_pb_build_extended_font_icon_value' ) || ! function_exists( 'et_pb_check_and_convert_icon_raw_value' ) ) {
			throw new Refusal( sprintf( 'Divi %s has no icon list in the form used here. Update Divi.', Bridge::divi_version() ) );
		}
		return $icons;
	}
}
