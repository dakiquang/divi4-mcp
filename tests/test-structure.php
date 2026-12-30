<?php

use Divi4_MCP\Bridge;
use Divi4_MCP\Refusal;
use Divi4_MCP\Structure;
use Divi4_MCP_Tests as T;

return static function (): void {
	$refusal = static function ( callable $call ): string {
		try {
			$call();
		} catch ( Refusal $e ) {
			return $e->getMessage();
		}
		return '';
	};

	T::same( array(), Bridge::missing(), 'Easy MCP AI still has every function the plugin calls' );
	T::same( null, Bridge::site_problem(), 'the site is ready' );

	$v = ' _builder_version="' . ET_BUILDER_PRODUCT_VERSION . '" _module_preset="default"]';
	T::same(
		'[et_pb_section fb_built="1"' . $v . '[et_pb_row column_structure="2_5,3_5"' . $v . '[et_pb_column type="2_5"' . $v . '[/et_pb_column][et_pb_column type="3_5"' . $v . '[/et_pb_column][/et_pb_row][/et_pb_section][et_pb_section fb_built="1" fullwidth="on"' . $v . '[/et_pb_section]',
		Structure::sections( array( array( 'rows' => array( '2_5, 3_5' ) ), array( 'type' => 'fullwidth' ) ) ),
		'same markup the Visual Builder saves'
	);
	T::same( 1, substr_count( Structure::sections( array( array() ) ), 'type="4_4"' ), 'a regular section without rows gets one full-width column' );
	T::ok( count( Structure::row_structures() ) >= 20, 'column structures come from Divi' );
	T::ok( false !== strpos( $refusal( static function () { Structure::rows( array( '1_2,1_3' ) ); } ), '1_2,1_2' ), 'an unknown structure is refused with the list of valid ones' );
	T::ok( false !== strpos( $refusal( static function () { Structure::sections( array( array( 'type' => 'specialty' ) ) ); } ), 'Duplicate' ), 'a new specialty section is refused with a way forward' );
	T::ok( '' !== $refusal( static function () { Structure::sections( array( array( 'type' => 'fullwidth', 'rows' => array( '4_4' ) ) ) ); } ), 'a fullwidth section with rows is refused' );

	$content = '[et_pb_section]A[/et_pb_section] stray [et_pb_section][et_pb_row][et_pb_column type="4_4"][/et_pb_column][/et_pb_row][/et_pb_section]';
	$items   = Bridge::items( $content );
	T::same( 0, Structure::offset( $items, 'et_pb_section', 0, 0, 'the page' ), 'first position' );
	T::same( strpos( $content, '[et_pb_section][et_pb_row]' ), Structure::offset( $items, 'et_pb_section', 1, 0, 'the page' ), 'middle position' );
	T::same( strlen( $content ), Structure::offset( $items, 'et_pb_section', null, 0, 'the page' ), 'end position' );
	T::ok( '' !== $refusal( static function () use ( $items ) { Structure::offset( $items, 'et_pb_section', 3, 0, 'the page' ); } ), 'a position past the end is refused' );
	T::same( 'et_pb_column', Structure::path( $items, '2.0.0' )[2]['tag'], 'addresses count text between sections, as wp_get_page_layout does' );
	T::ok( '' !== $refusal( static function () use ( $items ) { Structure::path( $items, '1' ); } ), 'text has no usable address' );
};
