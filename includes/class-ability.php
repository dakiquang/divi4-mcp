<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Registers one ability and turns refusals into WP_Error replies. */
final class Ability {

	/**
	 * @param array $args {
	 *     label, description, properties, required (list), can (callable), run (callable),
	 *     readonly (bool), destructive (bool), output (properties of the reply).
	 * }
	 */
	public static function register( string $name, array $args ): void {
		$run      = $args['run'];
		$can      = $args['can'];
		$readonly = ! empty( $args['readonly'] );
		wp_register_ability(
			'divi4-mcp/' . $name,
			array(
				'label'               => $args['label'],
				'description'         => $args['description'],
				'category'            => CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => $args['properties'],
					'required'             => $args['required'] ?? array(),
					'additionalProperties' => false,
					'default'              => array(),
				),
				'output_schema'       => array(
					'type'                 => 'object',
					'properties'           => $args['output'],
					'additionalProperties' => true,
				),
				'permission_callback' => static function ( $input = array() ) use ( $can ) {
					return self::guarded( $can, $input );
				},
				'execute_callback'    => static function ( $input = array() ) use ( $run ) {
					return self::guarded( $run, $input );
				},
				'meta'                => array(
					'annotations'  => array(
						'readonly'    => $readonly,
						'destructive' => ! empty( $args['destructive'] ),
						'idempotent'  => $readonly,
					),
					'show_in_rest' => false,
				),
			)
		);
	}

	private static function guarded( callable $callback, $input ) {
		try {
			return $callback( is_array( $input ) ? $input : array() );
		} catch ( Refusal $e ) {
			return new \WP_Error( 'divi4_mcp_refused', $e->getMessage(), array( 'status' => 403 ) );
		}
	}

	public static function dry_run_property(): array {
		return array(
			'type'        => 'boolean',
			'default'     => false,
			'description' => 'Check the request and return the planned result without saving.',
		);
	}

	public static function version_property( string $source ): array {
		return array(
			'type'        => 'string',
			'minLength'   => 1,
			'description' => sprintf( 'The `version` from %s. The call is refused when something changed since.', $source ),
		);
	}
}
