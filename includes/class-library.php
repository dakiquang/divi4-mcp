<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Divi Library items: finding them, preparing them for a page and storing new ones. */
final class Library {

	const POST_TYPE = 'et_pb_layout';

	const TYPES = array( 'layout', 'section', 'row', 'module' );

	const COLUMNS = array( 'et_pb_column', 'et_pb_column_inner' );

	/** Divi's name for the settings of a global module that each page keeps for itself. */
	const LEFT_TO_PAGES = '_et_pb_excluded_global_options';

	const STRUCTURE = array( 'et_pb_section', 'et_pb_row', 'et_pb_row_inner', 'et_pb_column', 'et_pb_column_inner' );

	const LABELS = array(
		'divi_library'        => 'Divi Library',
		'add_library'         => 'Add From Library',
		'load_layout'         => 'Load Layout',
		'save_library'        => 'Save To Library',
		'edit_global_library' => 'Edit Global Items',
	);

	public static function require_role( string ...$permissions ): void {
		foreach ( $permissions as $permission ) {
			if ( ! et_pb_is_allowed( $permission ) ) {
				throw new Refusal( sprintf( 'Divi\'s Role Editor does not give this account "%s" (Divi > Role Editor).', self::LABELS[ $permission ] ) );
			}
		}
	}

	/** A published item this account may see. */
	public static function item( int $item_id ): \WP_Post {
		$item = get_post( $item_id );
		if ( ! $item instanceof \WP_Post || self::POST_TYPE !== $item->post_type || 'publish' !== $item->post_status || ! current_user_can( 'read_post', $item_id ) ) {
			throw new Refusal( sprintf( 'There is no published Divi Library item %d for this account. Use list-library-items to find one.', $item_id ) );
		}
		return $item;
	}

	public static function describe( \WP_Post $item ): array {
		$found = array(
			'item_id'    => (int) $item->ID,
			'name'       => $item->post_title,
			'type'       => self::type( $item ),
			'global'     => self::is_global( $item ),
			'categories' => self::term_names( $item, 'layout_category' ),
			'tags'       => self::term_names( $item, 'layout_tag' ),
			'modified'   => mysql2date( 'c', $item->post_modified_gmt ),
		);
		if ( 'row' === $found['type'] ) {
			$found['columns'] = (string) get_post_meta( $item->ID, '_et_pb_row_layout', true );
		}
		if ( 'module' === $found['type'] ) {
			$found['module'] = (string) get_post_meta( $item->ID, '_et_pb_module_type', true );
		}
		if ( 'trash' === $item->post_status ) {
			$found['trashed'] = true;
		}
		$found['version'] = Site_Styles::version( $found );
		return $found;
	}

	public static function is_global( \WP_Post $item ): bool {
		return has_term( 'global', 'scope', $item );
	}

	/** Divi also stores types such as "fullwidth_section"; the last word is what the item holds. */
	public static function type( \WP_Post $item ): string {
		$terms = get_the_terms( $item, 'layout_type' );
		$slug  = is_array( $terms ) ? (string) $terms[0]->slug : 'layout';
		$type  = substr( $slug, (int) strrpos( '_' . $slug, '_' ) );
		return in_array( $type, self::TYPES, true ) ? $type : 'layout';
	}

	private static function term_names( \WP_Post $item, string $taxonomy ): array {
		$terms = get_the_terms( $item, $taxonomy );
		return is_array( $terms ) ? array_map( 'html_entity_decode', wp_list_pluck( $terms, 'name' ) ) : array();
	}

	/** The item's markup as the Visual Builder puts it on a page. */
	public static function markup( \WP_Post $item ): string {
		$content  = trim( (string) $item->post_content );
		$type     = self::type( $item );
		$elements = array_values(
			array_filter(
				Bridge::items( $content ),
				static function ( array $element ): bool {
					return ! Bridge::is_text( $element );
				}
			)
		);
		if ( array() === $elements ) {
			throw new Refusal( sprintf( 'Library item %d holds no Divi 4 element.', $item->ID ) );
		}
		$end = 0;
		foreach ( $elements as $element ) {
			$holds = array_search( $element['tag'], array( 'section' => Structure::SECTION, 'row' => Structure::ROW ), true );
			$holds = false !== $holds ? $holds : ( in_array( $element['tag'], self::STRUCTURE, true ) ? $element['tag'] : 'module' );
			if ( ( 'layout' === $type ? 'section' : $type ) !== $holds || '' !== trim( substr( $content, $end, $element['start'] - $end ) ) ) {
				throw new Refusal( sprintf( 'Library item %1$d is stored as a %2$s but holds something else, so it cannot be used here.', $item->ID, $type ) );
			}
			$refusal = Bridge::module_refusals( $element );
			if ( null !== $refusal ) {
				throw new Refusal( $refusal );
			}
			$end = $element['end'];
		}
		if ( '' !== trim( substr( $content, $end ) ) || ( 'layout' !== $type && count( $elements ) > 1 ) ) {
			throw new Refusal( sprintf( 'Library item %1$d is stored as a %2$s but holds something else, so it cannot be used here.', $item->ID, $type ) );
		}
		return self::is_global( $item ) ? self::linked( $item, $type, $content, $elements[0] ) : $content;
	}

	/** Adds the link that makes a page follow the global item. */
	private static function linked( \WP_Post $item, string $type, string $content, array $root ): string {
		$link = (string) ( $root['atts']['global_module'] ?? '' );
		if ( (string) $item->ID === $link ) {
			return $content;
		}
		if ( 'module' === $type && ! metadata_exists( 'post', $item->ID, self::LEFT_TO_PAGES ) ) {
			throw new Refusal( sprintf( 'Global module %d was saved by an old Divi version and pages would not follow it. Open and save it in the Divi Library first.', $item->ID ) );
		}
		$at = $root['content_at'] - 1;
		if ( 'layout' === $type || '' !== $link || $at < 1 || ']' !== $content[ $at ] ) {
			throw new Refusal( sprintf( 'Library item %d is global but cannot be linked from here. Add it in the Visual Builder.', $item->ID ) );
		}
		return substr( $content, 0, $at ) . sprintf( ' global_module="%d"', $item->ID ) . substr( $content, $at );
	}

	/** Byte offset at which a module goes, inside a column or a fullwidth section. */
	public static function module_offset( array $path, string $address, string $module, ?int $position ): int {
		$parent    = $path[ count( $path ) - 1 ];
		$fullwidth = 0 === strpos( $module, 'et_pb_fullwidth_' );
		$fits      = $fullwidth ? Structure::SECTION === $parent['tag'] && 'on' === ( $parent['atts']['fullwidth'] ?? '' ) : in_array( $parent['tag'], self::COLUMNS, true );
		if ( ! $fits ) {
			throw new Refusal( sprintf( '%1$s goes into a %2$s, and element %3$s is not one.', $module, $fullwidth ? 'fullwidth section' : 'column', $address ) );
		}
		if ( $parent['content_at'] < 0 ) {
			throw new Refusal( sprintf( 'Element %s has no closing tag, so nothing can be added to it.', $address ) );
		}
		foreach ( $path as $element ) {
			$refusal = Bridge::inside_refusal( $element );
			if ( null !== $refusal ) {
				throw new Refusal( sprintf( 'Element %1$s cannot be changed: %2$s', $address, $refusal ) );
			}
		}
		return Structure::offset( $parent['children'], null, $position, $parent['content_at'], 'element ' . $address );
	}

	/** What an element of a page is in the Library, with what Divi stores next to it. */
	public static function element_kind( array $path, string $address ): array {
		$element = $path[ count( $path ) - 1 ];
		$parent  = $path[ count( $path ) - 2 ] ?? null;
		foreach ( $path as $step ) {
			$link = (string) ( $step['atts']['global_module'] ?? '' );
			if ( '' !== $link ) {
				throw new Refusal( sprintf( 'Element %1$s belongs to global Library item %2$s already.', $address, $link ) );
			}
		}
		if ( Structure::SECTION === $element['tag'] ) {
			return array( 'section', array(), 'regular' );
		}
		if ( Structure::ROW === $element['tag'] ) {
			$columns = array();
			foreach ( $element['children'] as $child ) {
				if ( ! Bridge::is_text( $child ) ) {
					$columns[] = (string) ( $child['atts']['type'] ?? '4_4' );
				}
			}
			return array( 'row', array( '_et_pb_row_layout' => implode( ',', $columns ) ), 'regular' );
		}
		if ( in_array( $element['tag'], self::STRUCTURE, true ) || null === $parent || ! ( in_array( $parent['tag'], self::COLUMNS, true ) || Structure::SECTION === $parent['tag'] ) ) {
			throw new Refusal( sprintf( 'Element %1$s is a %2$s. The Library stores sections, rows and modules.', $address, $element['tag'] ) );
		}
		return array( 'module', array( '_et_pb_module_type' => $element['tag'] ), 0 === strpos( $element['tag'], 'et_pb_fullwidth_' ) ? 'fullwidth' : 'regular' );
	}

	/**
	 * Stores a new item the way Divi does.
	 *
	 * @param array $kind  From element_kind().
	 * @param array $terms Term IDs of categories and tags, by taxonomy.
	 */
	public static function store( string $name, string $content, array $kind, string $post_type, array $terms, bool $is_global ): int {
		list( $type, $meta, $width )       = $kind;
		$meta['_et_pb_built_for_post_type'] = Bridge::is_divi_type( $post_type ) ? 'page' : $post_type;
		if ( $is_global && 'module' === $type ) {
			$meta[ self::LEFT_TO_PAGES ] = '[]';
		}
		// Divi passes both texts straight to wp_insert_post(), which removes one level of slashes.
		$item_id = (int) et_pb_create_layout(
			wp_slash( $name ),
			wp_slash( $content ),
			$meta,
			array(
				'scope'        => $is_global ? 'global' : 'not_global',
				'layout_type'  => $type,
				'module_width' => $width,
			) + $terms
		);
		if ( $item_id < 1 ) {
			throw new Refusal( 'Divi did not create the Library item.' );
		}
		wp_cache_delete( $item_id, 'posts' );
		return $item_id;
	}

	/** Names the way WordPress has them, or will have them. */
	public static function clean_names( array $names, string $taxonomy ): array {
		$clean = array();
		foreach ( $names as $name ) {
			$name = trim( sanitize_text_field( (string) $name ) );
			if ( '' !== $name ) {
				$term    = get_term_by( 'name', $name, $taxonomy );
				$clean[] = $term instanceof \WP_Term ? html_entity_decode( $term->name ) : $name;
			}
		}
		return array_values( array_unique( $clean ) );
	}

	/** Term IDs for names, creating the missing ones when this account may. */
	public static function term_ids( array $names, string $taxonomy, bool $dry_run ): array {
		$ids = array();
		foreach ( $names as $name ) {
			$name = trim( sanitize_text_field( (string) $name ) );
			if ( '' === $name ) {
				continue;
			}
			$term = get_term_by( 'name', $name, $taxonomy );
			if ( $term instanceof \WP_Term ) {
				$ids[] = $term->term_id;
				continue;
			}
			if ( ! current_user_can( get_taxonomy( $taxonomy )->cap->edit_terms ) ) {
				throw new Refusal( sprintf( '"%1$s" does not exist in %2$s and this account cannot create it.', $name, $taxonomy ) );
			}
			if ( $dry_run ) {
				continue;
			}
			$term = wp_insert_term( wp_slash( $name ), $taxonomy );
			if ( is_wp_error( $term ) ) {
				throw new Refusal( sprintf( 'WordPress did not create "%1$s" in %2$s: %3$s', $name, $taxonomy, $term->get_error_message() ) );
			}
			$ids[] = (int) $term['term_id'];
		}
		return $ids;
	}
}
