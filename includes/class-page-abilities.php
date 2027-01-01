<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** New pages, sections and rows. */
final class Page_Abilities {

	/** Post types Divi manages with their own rules; a page is never created in them. */
	const EXCLUDED_TYPES = array( 'et_pb_layout', 'et_template', 'et_theme_builder', 'et_header_layout', 'et_body_layout', 'et_footer_layout', 'attachment', 'revision' );

	public static function register(): void {
		Ability::register(
			'create-page',
			array(
				'label'       => 'Create a Divi 4 page',
				'description' => 'Creates a new draft page built with Divi 4, such as a landing page, from a list of sections and rows, and returns the address of every column. Use it instead of wp_create_page for a page that is to be edited in Divi. Then add modules with wp_update_page_layout (op "insert", "parent" set to a column address).',
				'properties'  => array(
					'title'     => array(
						'type'      => 'string',
						'minLength' => 1,
					),
					'post_type' => array(
						'type'        => 'string',
						'default'     => 'page',
						'description' => 'A post type the Divi Builder is on for.',
					),
					'sections'  => self::sections_property(),
					'dry_run'   => Ability::dry_run_property(),
				),
				'required'    => array( 'title', 'sections' ),
				'can'         => static function ( array $input ): bool {
					$type = get_post_type_object( (string) ( $input['post_type'] ?? 'page' ) );
					return null !== $type && current_user_can( $type->cap->create_posts );
				},
				'run'         => array( self::class, 'create_page' ),
				'output'      => array(
					'saved'   => array( 'type' => 'boolean' ),
					'post_id' => array( 'type' => 'integer' ),
					'version' => array( 'type' => 'string' ),
					'added'   => self::added_output(),
				),
			)
		);
		Ability::register(
			'add-section',
			array(
				'label'       => 'Add sections to a Divi 4 page',
				'description' => 'Adds new sections, with rows and empty columns, to a Divi 4 layout or to an empty page. The rest of the page is not touched.',
				'properties'  => array(
					'post_id'  => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version'  => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'position' => array(
						'type'        => 'integer',
						'minimum'     => 0,
						'description' => 'Position among the sections, from 0. Default: the end.',
					),
					'sections' => self::sections_property(),
					'dry_run'  => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'sections' ),
				'can'         => array( self::class, 'can_edit' ),
				'run'         => array( self::class, 'add_section' ),
				'output'      => self::edit_output(),
			)
		);
		Ability::register(
			'add-row',
			array(
				'label'       => 'Add rows to a Divi 4 section',
				'description' => 'Adds new rows with empty columns to a regular section of a Divi 4 layout. The rest of the page is not touched.',
				'properties'  => array(
					'post_id'  => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version'  => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'section'  => array(
						'type'        => 'string',
						'pattern'     => '^[0-9]+$',
						'description' => 'Address of the section, such as "0".',
					),
					'position' => array(
						'type'        => 'integer',
						'minimum'     => 0,
						'description' => 'Position among the rows of the section, from 0. Default: the end.',
					),
					'rows'     => self::rows_property(),
					'dry_run'  => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'section', 'rows' ),
				'can'         => array( self::class, 'can_edit' ),
				'run'         => array( self::class, 'add_row' ),
				'output'      => self::edit_output(),
			)
		);
	}

	public static function can_edit( array $input ): bool {
		return current_user_can( 'edit_post', (int) ( $input['post_id'] ?? 0 ) );
	}

	public static function create_page( array $input ): array {
		Bridge::require_tested_divi();
		$type  = (string) ( $input['post_type'] ?? 'page' );
		$title = trim( sanitize_text_field( (string) $input['title'] ) );
		if ( '' === $title ) {
			throw new Refusal( 'The title is empty.' );
		}
		if ( in_array( $type, self::EXCLUDED_TYPES, true ) || ! et_builder_enabled_for_post_type( $type ) ) {
			throw new Refusal( sprintf( 'The Divi Builder is not available for post type "%s".', $type ) );
		}
		$refusal = Bridge::type_refusal( $type ) ?? Bridge::start_refusal() ?? Bridge::insert_refusal();
		if ( null !== $refusal ) {
			throw new Refusal( $refusal );
		}
		$content  = Structure::sections( $input['sections'] );
		$problems = Bridge::save_problems( $content );
		if ( array() !== $problems ) {
			throw new Refusal( implode( ' ', $problems ) );
		}
		$dry_run = ! empty( $input['dry_run'] );
		$reply   = array(
			'dry_run' => $dry_run,
			'saved'   => false,
			'status'  => 'draft',
			'added'   => Structure::outline( Bridge::items( $content ), 0, strlen( $content ) ),
		);
		if ( $dry_run ) {
			return $reply;
		}
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $type,
					'post_status'  => 'draft',
					'post_title'   => $title,
					'post_content' => $content,
				)
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			throw new Refusal( 'WordPress did not create the page: ' . $post_id->get_error_message() );
		}
		Layout_Writer::enable_builder( $post_id );
		Bridge::after_save( $post_id );
		return array(
			'saved'    => true,
			'post_id'  => $post_id,
			'version'  => Bridge::version( get_post( $post_id ) ),
			'edit_url' => (string) get_edit_post_link( $post_id, 'raw' ),
		) + $reply;
	}

	public static function add_section( array $input ): array {
		$markup = Structure::sections( $input['sections'] );
		return Layout_Writer::insert(
			(int) $input['post_id'],
			(string) $input['version'],
			! empty( $input['dry_run'] ),
			static function ( string $content, array $items ) use ( $input, $markup ): array {
				return array( Structure::offset( $items, Structure::SECTION, $input['position'] ?? null, strlen( $content ), 'the page' ), $markup );
			}
		);
	}

	public static function add_row( array $input ): array {
		$markup = Structure::rows( $input['rows'] );
		return Layout_Writer::insert(
			(int) $input['post_id'],
			(string) $input['version'],
			! empty( $input['dry_run'] ),
			static function ( string $content, array $items ) use ( $input, $markup ): array {
				$path    = Structure::path( $items, (string) $input['section'] );
				$section = $path[0];
				return array( self::row_offset( $section, (string) $input['section'], $input['position'] ?? null ), $markup );
			}
		);
	}

	/** Where a row goes in a section, after checking that the section takes rows. */
	public static function row_offset( array $section, string $address, ?int $position ): int {
		if ( Structure::SECTION !== $section['tag'] ) {
			throw new Refusal( sprintf( 'Element %1$s is a %2$s, not a section.', $address, $section['tag'] ) );
		}
		foreach ( array( 'fullwidth', 'specialty' ) as $kind ) {
			if ( 'on' === ( $section['atts'][ $kind ] ?? '' ) ) {
				throw new Refusal( sprintf( 'Section %1$s is a %2$s section, which holds no rows of its own.', $address, $kind ) );
			}
		}
		if ( $section['content_at'] < 0 ) {
			throw new Refusal( sprintf( 'Section %s has no closing tag, so nothing can be added to it.', $address ) );
		}
		$refusal = Bridge::inside_refusal( $section );
		if ( null !== $refusal ) {
			throw new Refusal( sprintf( 'Section %1$s cannot be changed: %2$s', $address, $refusal ) );
		}
		return Structure::offset( $section['children'], Structure::ROW, $position, $section['content_at'], 'section ' . $address );
	}

	private static function sections_property(): array {
		return array(
			'type'        => 'array',
			'minItems'    => 1,
			'maxItems'    => 30,
			'description' => 'Sections in order, such as [{"rows": ["4_4", "1_2,1_2"]}, {"type": "fullwidth"}].',
			'items'       => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'properties'           => array(
					'type' => array(
						'type'        => 'string',
						'enum'        => array( 'regular', 'fullwidth', 'specialty' ),
						'default'     => 'regular',
						'description' => 'A fullwidth section has no rows. Specialty sections can only be duplicated, not created.',
					),
					'rows' => self::rows_property(),
				),
			),
		);
	}

	private static function rows_property(): array {
		return array(
			'type'        => 'array',
			'minItems'    => 1,
			'maxItems'    => 30,
			'description' => 'One column structure per row: ' . implode( ' | ', Structure::row_structures() ) . '. "4_4" is one full column.',
			'items'       => array( 'type' => 'string' ),
		);
	}

	private static function added_output(): array {
		return array(
			'type'        => 'array',
			'description' => 'The new elements with their addresses, for wp_update_page_layout.',
			'items'       => array( 'type' => 'object' ),
		);
	}

	/** Reply of every ability that edits a layout. */
	public static function edit_output(): array {
		return array(
			'saved'               => array( 'type' => 'boolean' ),
			'version'             => array( 'type' => 'string' ),
			'added'               => self::added_output(),
			'restore_revision_id' => array( 'type' => 'integer' ),
		);
	}
}
