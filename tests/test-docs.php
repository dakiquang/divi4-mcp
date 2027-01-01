<?php

use Divi4_MCP_Tests as T;

/** The tool reference must name exactly the abilities and parameters that exist, mention every key inside them, and give valid examples. */
return static function (): void {
	$text = (string) file_get_contents( dirname( __DIR__ ) . '/docs/reference.md' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
	$real = array();
	foreach ( wp_get_abilities() as $name => $ability ) {
		if ( 0 === strpos( $name, 'divi4-mcp/' ) ) {
			$real[ $name ] = $ability;
		}
	}
	$parts = preg_split( '/^### `(divi4-mcp\/[a-z-]+)`\n/m', $text, -1, PREG_SPLIT_DELIM_CAPTURE );
	$pages = array();
	for ( $i = 1; $i < count( $parts ); $i += 2 ) {
		$pages[ $parts[ $i ] ] = $parts[ $i + 1 ];
	}
	$differ = array_merge( array_diff( array_keys( $real ), array_keys( $pages ) ), array_diff( array_keys( $pages ), array_keys( $real ) ) );
	T::same( array(), $differ, 'the reference describes the abilities that exist' );
	foreach ( array_intersect_key( $pages, $real ) as $name => $page ) {
		$schema  = $real[ $name ]->get_input_schema();
		$notes   = $real[ $name ]->get_meta()['annotations'];
		$summary = sprintf( '| [`%1$s`](#%2$s) | %3$s | %4$s |', $name, str_replace( '/', '', $name ), $notes['readonly'] ? 'No' : 'Yes', $notes['destructive'] ? 'Yes' : 'No' );
		T::ok( false !== strpos( $text, $summary ), "$name is in the overview", $summary );

		$expected = array();
		foreach ( $schema['properties'] as $key => $property ) {
			$default          = $property['default'] ?? null;
			$expected[ $key ] = array( $property['type'], in_array( $key, $schema['required'], true ) ? 'Yes' : 'No', null === $default || is_string( $default ) ? $default : wp_json_encode( $default ) );
		}
		$told = array();
		preg_match_all( '/^\| `([a-z_]+)` \| ([a-z]+) \| (Yes|No) \| ([^\n]+) \|$/m', $page, $rows, PREG_SET_ORDER );
		foreach ( $rows as $row ) {
			$told[ $row[1] ] = array( $row[2], $row[3], preg_match( '/Default `([^`]+)`/', $row[4], $default ) ? $default[1] : null );
		}
		ksort( $expected );
		ksort( $told );
		T::same( $expected, $told, "$name: parameters, types, required and defaults" );

		// "As in `create-page`" sends the reader to the section of that ability.
		preg_match_all( '/As in `([a-z-]+)`/', $page, $others );
		$with_others = $page;
		foreach ( array_unique( $others[1] ) as $other ) {
			$with_others .= $pages[ 'divi4-mcp/' . $other ];
		}
		foreach ( $schema['properties'] as $key => $property ) {
			foreach ( array_keys( ( $property['items']['properties'] ?? array() ) + ( $property['properties'] ?? array() ) ) as $inner ) {
				T::ok( false !== strpos( $with_others, "`$inner`" ), "$name: $key describes $inner" );
			}
		}

		foreach ( array_keys( $real[ $name ]->get_output_schema()['properties'] ) as $key ) {
			T::ok( false !== strpos( $page, "`$key`" ), "$name: the reply holds $key" );
		}
		$examples = array_slice( explode( "```json\n", $page ), 1 );
		T::same( array() === $schema['properties'] ? 0 : 1, count( $examples ), "$name: one example" );
		foreach ( $examples as $example ) {
			$valid = rest_validate_value_from_schema( json_decode( strstr( $example, '```', true ), true ), $schema, 'input' );
			T::ok( true === $valid, "$name: the example is valid input", is_wp_error( $valid ) ? $valid->get_error_message() : $valid );
		}
	}

	// A client offers "divi4-mcp/create-page" as "wp_ability_divi4_mcp_create_page". Pages and descriptions may name only tools that exist.
	$by_tool = array();
	$verbs   = array();
	foreach ( $real as $name => $ability ) {
		$by_tool[ 'wp_ability_' . str_replace( array( '/', '-' ), '_', $name ) ] = $ability;
		$verbs[] = strtok( substr( $name, strlen( 'divi4-mcp/' ) ), '-' );
	}
	$root = dirname( __DIR__ );
	foreach ( array_merge( array( "$root/README.md", "$root/AGENTS.md" ), glob( "$root/docs/*.md" ) ) as $file ) {
		$page = str_replace( '`…', '`wp_ability_divi4_mcp_', (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
		preg_match_all( '/wp_ability_divi4_mcp_[a-z_]*[a-z]/', $page, $tools );
		T::same( array(), array_values( array_diff( array_unique( $tools[0] ), array_keys( $by_tool ) ) ), basename( $file ) . ' names tools that exist' );
	}
	$verbs = implode( '|', array_unique( $verbs ) );
	foreach ( $real as $name => $ability ) {
		$description = $ability->get_description();
		preg_match_all( '/(?<![\w\/-])(?:' . $verbs . ')-[a-z-]*[a-z]/', $description, $others );
		foreach ( $others[0] as $other ) {
			T::ok( isset( $real[ "divi4-mcp/$other" ] ), "$name: its description names $other, which exists" );
		}
		T::ok( strlen( $description ) < 2000, "$name: no client cuts the description" );
	}

	// Each call in the examples stands below the name of its tool.
	$parts = explode( "```json\n", (string) file_get_contents( "$root/docs/examples.md" ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
	T::ok( count( $parts ) > 20, 'the examples were found' );
	for ( $i = 1; $i < count( $parts ); $i++ ) {
		$named = preg_match( '/^`(wp_[a-z0-9_]+)`\n\n\z/m', $parts[ $i - 1 ], $tool );
		$input = json_decode( (string) strstr( $parts[ $i ], '```', true ), true );
		T::ok( 1 === $named && is_array( $input ), "call $i of the examples names its tool and is valid JSON", substr( $parts[ $i ], 0, 200 ) );
		if ( 1 === $named && isset( $by_tool[ $tool[1] ] ) ) {
			$valid = rest_validate_value_from_schema( $input, $by_tool[ $tool[1] ]->get_input_schema(), 'input' );
			T::ok( true === $valid, "call $i of the examples is valid input for {$tool[1]}", is_wp_error( $valid ) ? $valid->get_error_message() : $valid );
		}
	}
};
