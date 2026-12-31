<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Name, categories, tags, scope and Trash of Divi Library items, as items of a remembered change. */
final class Library_Items {

	/** Whether this account may change Library items, and these in particular. */
	public static function can( array $ids = array() ): bool {
		foreach ( $ids as $id ) {
			if ( ! current_user_can( 'edit_post', (int) $id ) ) {
				return false;
			}
		}
		return Bridge::divi4_active() && current_user_can( 'edit_posts' ) && et_pb_is_allowed( 'divi_library' );
	}

	/** Runs a change of these items alone. */
	public static function change( bool $dry_run, callable $change ): array {
		Bridge::require_tested_divi();
		$lock = $dry_run ? '' : Bridge::lock( 0 );
		if ( ! $dry_run && '' === $lock ) {
			throw new Refusal( 'Another change of the site is being saved. Try again in a moment.' );
		}
		try {
			return $change();
		} finally {
			if ( '' !== $lock ) {
				Bridge::unlock( 0, $lock );
			}
		}
	}

	public static function read( array $ids ): array {
		$found = array();
		foreach ( $ids as $id ) {
			clean_post_cache( (int) $id );
			$item         = get_post( (int) $id );
			$found[ $id ] = null;
			if ( $item instanceof \WP_Post && Library::POST_TYPE === $item->post_type ) {
				$found[ $id ] = array( 'trashed' => 'trash' === $item->post_status ) + array_intersect_key( Library::describe( $item ), array_flip( array( 'name', 'categories', 'tags', 'global' ) ) );
			}
		}
		return $found;
	}

	public static function is_gone( $item ): bool {
		return null === $item || $item['trashed'];
	}

	public static function same( $one, $two ): bool {
		if ( ! isset( $one['global'], $two['global'] ) ) {
			// Changes remembered before version 0.4.0 say nothing about it.
			unset( $one['global'], $two['global'] );
		}
		return Site_Changes::with_stored_name( self::flat( $one ) ) === Site_Changes::with_stored_name( self::flat( $two ) );
	}

	public static function flat( $item ): array {
		if ( null === $item ) {
			return array();
		}
		sort( $item['categories'] );
		sort( $item['tags'] );
		return array(
			'name'       => $item['name'],
			'categories' => $item['categories'],
			'tags'       => $item['tags'],
			'trashed'    => $item['trashed'],
		) + array_intersect_key( $item, array( 'global' => true ) );
	}

	public static function name( string $id, $item ): string {
		return (string) ( $item['name'] ?? '' );
	}

	/** Refuses when these values cannot be put back. */
	public static function check( array $change ): void {
		foreach ( $change['before'] as $id => $item ) {
			self::check_one( (int) $id, $item );
		}
	}

	public static function check_one( int $id, ?array $planned ): void {
		$now = self::read( array( $id ) )[ $id ];
		if ( null === $now || null === $planned ) {
			throw new Refusal( sprintf( 'Library item %d was deleted.', $id ) );
		}
		if ( ! current_user_can( 'edit_post', $id ) ) {
			throw new Refusal( sprintf( 'This account cannot change Library item %d.', $id ) );
		}
		$editing = Bridge::editing_user( $id );
		if ( null !== $editing ) {
			throw new Refusal( sprintf( '%1$s has Library item %2$d open. Nothing was saved. Try again a few minutes after it is closed.', $editing, $id ) );
		}
		if ( $planned['trashed'] !== $now['trashed'] && ! current_user_can( 'delete_post', $id ) ) {
			throw new Refusal( sprintf( 'This account cannot delete Library item %d.', $id ) );
		}
		$global = $planned['global'] ?? $now['global'];
		if ( $global !== $now['global'] ) {
			self::check_scope( get_post( $id ), $global );
		}
		if ( $planned['trashed'] && ! $now['trashed'] ) {
			if ( ! EMPTY_TRASH_DAYS ) {
				throw new Refusal( 'The Trash is turned off on this site (EMPTY_TRASH_DAYS), so WordPress would delete the item for good. Remove it in the Divi Library.' );
			}
			if ( Library::is_global( get_post( $id ) ) ) {
				Style_Usage::require_unnamed( "global_module=\"$id\"", sprintf( 'Global Library item %d', $id ), array(), $id );
			}
		}
		if ( $now['trashed'] && ! $planned['trashed'] && 'publish' !== get_post_meta( $id, '_wp_trash_meta_status', true ) ) {
			throw new Refusal( sprintf( 'Library item %d was not published before it went to the Trash. Restore it in the Divi Library.', $id ) );
		}
		Library::term_ids( $planned['categories'], 'layout_category', true );
		Library::term_ids( $planned['tags'], 'layout_tag', true );
	}

	private static function check_scope( \WP_Post $item, bool $global ): void {
		Library::require_role( 'edit_global_library' );
		if ( ! $global ) {
			Style_Usage::require_unnamed( "global_module=\"{$item->ID}\"", sprintf( 'Global Library item %d', $item->ID ), array(), $item->ID );
			return;
		}
		if ( 'layout' === Library::type( $item ) ) {
			throw new Refusal( sprintf( 'Library item %d is a whole layout. Only a section, a row or a module can be global.', $item->ID ) );
		}
		if ( Global_Elements::holds_link( Bridge::items( (string) $item->post_content ) ) ) {
			throw new Refusal( sprintf( 'Library item %d holds a global element, and Divi keeps no global element inside another.', $item->ID ) );
		}
	}

	public static function put( array $values ): void {
		foreach ( $values as $id => $planned ) {
			$now = self::read( array( $id ) )[ $id ];
			if ( ! $planned['trashed'] ) {
				Theme_Builder::restore( $id );
			}
			if ( $planned['name'] !== $now['name'] ) {
				self::rename( $id, $planned['name'] );
			}
			foreach ( array(
				'layout_category' => 'categories',
				'layout_tag'      => 'tags',
			) as $taxonomy => $field ) {
				if ( $planned[ $field ] !== $now[ $field ] ) {
					wp_set_object_terms( $id, Library::term_ids( $planned[ $field ], $taxonomy, false ), $taxonomy );
				}
			}
			if ( isset( $planned['global'] ) && $planned['global'] !== $now['global'] ) {
				wp_set_object_terms( $id, $planned['global'] ? 'global' : 'not_global', 'scope' );
				if ( $planned['global'] && 'module' === Library::type( get_post( $id ) ) ) {
					add_post_meta( $id, Library::LEFT_TO_PAGES, '[]', true );
				}
				\ET_Core_PageResource::remove_static_resources( 'all', 'all' );
			}
			if ( $planned['trashed'] && ! $now['trashed'] && ! Layout_Writer::keep_text( $id, 'wp_trash_post' ) ) {
				throw new Refusal( sprintf( 'WordPress did not put Library item %d in the Trash.', $id ) );
			}
		}
	}

	/** WordPress saves the content again with the name, and would filter code out of it when this account may not post it. */
	private static function rename( int $id, string $name ): void {
		Layout_Writer::keep_text(
			$id,
			static function ( int $id ) use ( $name ) {
				return wp_update_post(
					array(
						'ID'         => $id,
						'post_title' => wp_slash( $name ),
					)
				);
			},
			array( 'post_content' )
		);
	}

	/** What a reply says about the state after a change. */
	public static function state( array $ids ): array {
		clean_post_cache( (int) $ids[0] );
		return array( 'item' => Library::describe( get_post( (int) $ids[0] ) ) );
	}
}
