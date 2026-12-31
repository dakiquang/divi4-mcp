<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** The one path by which this plugin changes a stored layout. */
final class Layout_Writer {

	/**
	 * Lets WordPress save a post for another reason and keeps its text as stored. WordPress sends the text
	 * through its filters on every save, and would take code out of it when this account may not post code.
	 *
	 * @param callable $save Gets the ID of the post.
	 */
	public static function keep_text( int $post_id, callable $save, array $fields = array( 'post_title', 'post_content' ) ) {
		$lock = Bridge::lock( $post_id );
		if ( '' === $lock ) {
			throw new Refusal( sprintf( 'Another change of post %d is being saved. Try again in a moment.', $post_id ) );
		}
		$keep = static function ( array $data, array $post ) use ( $post_id, $fields ): array {
			// The revision of this save is a post of its own, and goes through the same filters.
			$is_revision = 'revision' === $data['post_type'] && (int) $data['post_parent'] === $post_id;
			if ( ! $is_revision && (int) ( $post['ID'] ?? 0 ) !== $post_id ) {
				return $data;
			}
			// Read as late as possible, so a save by someone else a moment ago is not replaced by older text.
			global $wpdb;
			// phpcs:ignore WordPress.DB -- only what is stored now counts.
			$text = $wpdb->get_row( $wpdb->prepare( "SELECT post_title, post_content FROM {$wpdb->posts} WHERE ID = %d", $post_id ), ARRAY_A );
			return array_merge( $data, wp_slash( array_intersect_key( (array) $text, array_flip( $fields ) ) ) );
		};
		add_filter( 'wp_insert_post_data', $keep, PHP_INT_MAX, 2 );
		try {
			clean_post_cache( $post_id );
			return $save( $post_id );
		} finally {
			remove_filter( 'wp_insert_post_data', $keep, PHP_INT_MAX );
			Bridge::unlock( $post_id, $lock );
		}
	}

	/** Inserts markup into a post without changing any other byte of its content. */
	public static function insert( int $post_id, string $version, bool $dry_run, callable $plan ): array {
		return self::write(
			$post_id,
			$version,
			$dry_run,
			static function ( string $content, array $items ) use ( $plan ): array {
				list( $at, $markup ) = $plan( $content, $items );
				$planned             = substr( $content, 0, $at ) . $markup . substr( $content, $at );
				$after               = Bridge::items( $planned );
				if ( self::shape( $items, $at, strlen( $markup ) ) !== self::shape( $after, null, 0, $at, $at + strlen( $markup ) ) ) {
					throw new Refusal( 'The new elements would change how Divi reads the rest of the page, so nothing was saved.' );
				}
				return array( $planned, Structure::outline( $after, $at, $at + strlen( $markup ) ) );
			}
		);
	}

	/** Rewrites parts of a layout, given as [offset, length, new text], keeping every element where it is. */
	public static function edit( int $post_id, string $version, bool $dry_run, callable $plan ): array {
		$reply = self::write(
			$post_id,
			$version,
			$dry_run,
			static function ( string $content, array $items ) use ( $plan ): array {
				$planned = self::spliced( $content, $plan( $content, $items ) );
				if ( self::tags( $items ) !== self::tags( Bridge::items( $planned ) ) ) {
					throw new Refusal( 'The change would alter the structure of the page, so nothing was saved.' );
				}
				return array( $planned, array() );
			},
			false
		);
		unset( $reply['added'] );
		return $reply;
	}

	/** Puts other markup in the place of one element, given as [offset, length, new markup], and changes no other byte. */
	public static function swap( int $post_id, string $version, bool $dry_run, callable $plan ): array {
		$reply = self::write(
			$post_id,
			$version,
			$dry_run,
			static function ( string $content, array $items ) use ( $plan ): array {
				list( $at, $length, $markup ) = $plan( $content, $items );
				$planned                      = substr_replace( $content, $markup, $at, $length );
				$after                        = Bridge::items( $planned );
				$new                          = Structure::outline( $after, $at, $at + strlen( $markup ) );
				$rest                         = self::shape( $items, $at + $length, strlen( $markup ) - $length, $at, $at + $length );
				if ( 1 !== count( $new ) || self::shape( $after, null, 0, $at, $at + strlen( $markup ) ) !== $rest ) {
					throw new Refusal( 'The new element would change how Divi reads the rest of the page, so nothing was saved.' );
				}
				return array( $planned, array() );
			},
			false
		);
		unset( $reply['added'] );
		return $reply;
	}

	/** Applies edits, given as offset => [offset, length, new text]. */
	public static function spliced( string $content, array $edits ): string {
		krsort( $edits );
		foreach ( $edits as list( $at, $length, $text ) ) {
			$content = substr_replace( $content, $text, $at, $length );
		}
		return $content;
	}

	/** Replaces the whole layout of a post. */
	public static function replace( int $post_id, string $version, bool $dry_run, string $markup ): array {
		return self::write(
			$post_id,
			$version,
			$dry_run,
			static function ( string $content, array $items ) use ( $markup ): array {
				foreach ( $items as $item ) {
					$refusal = Bridge::remove_refusal( $item );
					if ( null !== $refusal ) {
						throw new Refusal( 'The present layout cannot be replaced: ' . $refusal );
					}
				}
				return array( $markup, Structure::outline( Bridge::items( $markup ), 0, strlen( $markup ) ) );
			}
		);
	}

	private static function write( int $post_id, string $version, bool $dry_run, callable $plan, bool $adds = true ): array {
		Bridge::require_tested_divi();
		self::editable_post( $post_id );
		$lock = $dry_run ? '' : Bridge::lock( $post_id );
		if ( ! $dry_run && '' === $lock ) {
			throw new Refusal( sprintf( 'Another edit of post %d is being saved. Read the layout again and redo the edit.', $post_id ) );
		}
		try {
			$post    = self::editable_post( $post_id );
			$content = (string) $post->post_content;
			$starts  = ! Bridge::owns( $post );
			self::check( $post, $starts, $version, $adds );

			list( $planned, $added ) = $plan( $content, Bridge::items( $content ) );
			$problems                = Bridge::save_problems( $planned );
			if ( array() !== $problems ) {
				throw new Refusal( implode( ' ', $problems ) );
			}

			$warnings = array();
			$editing  = Bridge::editing_user( $post_id );
			if ( null !== $editing ) {
				$open = sprintf( '%1$s has post %2$d open in the editor, and the next save there replaces the whole layout.', $editing, $post_id );
				if ( ! $dry_run ) {
					throw new Refusal( $open . ' Nothing was saved. Try again a few minutes after the editor is closed.' );
				}
				$warnings[] = $open;
			}
			if ( ! wp_revisions_enabled( $post ) ) {
				$warnings[] = 'WordPress keeps no revisions of this post, so the change cannot be undone from revisions.';
			}

			$reply = array(
				'post_id' => $post_id,
				'dry_run' => $dry_run,
				'saved'   => false,
				'version' => Bridge::version( $post ),
				'added'   => $added,
			);
			if ( ! $dry_run ) {
				if ( ! Bridge::holds( $post_id, $lock ) ) {
					throw new Refusal( sprintf( 'This edit of post %d took too long and another edit took over, so nothing was saved.', $post_id ) );
				}
				$reply = self::save( $post, $planned, $starts, $warnings ) + $reply;
			}
			return self::with_warnings( $reply, $warnings );
		} finally {
			if ( '' !== $lock ) {
				Bridge::unlock( $post_id, $lock );
			}
		}
	}

	/** The post as it is stored now, when this account may edit it. */
	public static function editable_post( int $post_id ): \WP_Post {
		wp_cache_delete( $post_id, 'posts' );
		wp_cache_delete( $post_id, 'post_meta' );
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post || in_array( $post->post_type, array( 'revision', 'attachment' ), true ) || 'trash' === $post->post_status || ! current_user_can( 'edit_post', $post_id ) ) {
			throw new Refusal( sprintf( 'Post %d does not exist or this account cannot edit it.', $post_id ) );
		}
		return $post;
	}

	private static function check( \WP_Post $post, bool $starts, string $version, bool $adds ): void {
		if ( $starts && '' !== trim( (string) $post->post_content ) ) {
			throw new Refusal( sprintf( 'Post %d holds content that is not a Divi 4 layout, so it is left alone. Create a new page instead.', $post->ID ) );
		}
		if ( $starts && ! Bridge::is_divi_type( $post->post_type ) && ! et_builder_enabled_for_post_type( $post->post_type ) ) {
			throw new Refusal( sprintf( 'The Divi Builder is off for post type "%s" (Divi > Theme Options > Builder).', $post->post_type ) );
		}
		$refusal = Bridge::edit_refusal( $post ) ?? ( $adds ? Bridge::insert_refusal() : null ) ?? ( $starts && ! Bridge::is_divi_type( $post->post_type ) ? Bridge::start_refusal() : null );
		if ( null !== $refusal ) {
			throw new Refusal( $refusal );
		}
		$current = Bridge::version( $post );
		if ( $version !== $current ) {
			throw new Refusal( sprintf( 'Post %1$d changed since it was read (version "%2$s", now "%3$s"). Read it again with wp_get_page_layout and redo the edit.', $post->ID, $version, $current ) );
		}
	}

	private static function save( \WP_Post $post, string $planned, bool $starts, array &$warnings ): array {
		$post_id = (int) $post->ID;
		// Keeps the content as it was: WordPress alone would only store the new version.
		wp_save_post_revision( $post_id );
		if ( self::stored( $post_id ) !== (string) $post->post_content ) {
			throw new Refusal( sprintf( 'Post %d changed while this edit was being prepared, so nothing was saved. Read it again and redo the edit.', $post_id ) );
		}
		if ( $starts && ! Bridge::is_divi_type( $post->post_type ) ) {
			self::enable_builder( $post_id );
		}
		$saved = wp_update_post(
			wp_slash(
				array(
					'ID'            => $post_id,
					'post_content'  => $planned,
					'page_template' => null,
				)
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			throw new Refusal( sprintf( 'WordPress did not save post %1$d: %2$s', $post_id, $saved->get_error_message() ) );
		}
		Bridge::after_save( $post_id );
		$stored = self::stored( $post_id );
		if ( $stored === (string) $post->post_content && $stored !== $planned ) {
			throw new Refusal( sprintf( 'Post %d still holds its previous layout: a plugin or filter kept the change from being saved.', $post_id ) );
		}
		if ( $stored !== $planned ) {
			$warnings[] = 'The stored layout differs from the planned one: a plugin or filter changed it while saving. Read it again before the next edit.';
		}
		$reply = array(
			'saved'   => true,
			'version' => Bridge::version( get_post( $post_id ) ),
		);
		foreach ( wp_get_post_revisions( $post_id ) as $revision ) {
			if ( (string) $revision->post_content === (string) $post->post_content ) {
				$reply['restore_revision_id'] = (int) $revision->ID;
				break;
			}
		}
		if ( ! isset( $reply['restore_revision_id'] ) && wp_revisions_enabled( $post ) ) {
			$warnings[] = 'No revision holds the previous content.';
		}
		return $reply;
	}

	/** Same meta Divi's Visual Builder leaves on a page it saved. */
	public static function enable_builder( int $post_id ): void {
		et_builder_enable_for_post( $post_id, false );
		update_post_meta( $post_id, '_et_pb_built_for_post_type', 'page' );
	}

	public static function with_warnings( array $reply, array $warnings ): array {
		return array() === $warnings ? $reply : $reply + array( 'warnings' => $warnings );
	}

	private static function stored( int $post_id ): string {
		wp_cache_delete( $post_id, 'posts' );
		$post = get_post( $post_id );
		return $post instanceof \WP_Post ? (string) $post->post_content : '';
	}

	/** Elements and the text between them. Whether an element without elements holds text is not structure. */
	private static function tags( array $items ): array {
		$tags = array();
		if ( array() === array_filter( $items, static function ( array $item ): bool {
			return ! Bridge::is_text( $item );
		} ) ) {
			return $tags;
		}
		foreach ( $items as $item ) {
			$tags[] = array( $item['tag'], self::tags( $item['children'] ) );
		}
		return $tags;
	}

	/** Tags and offsets of a tree, with offsets after an insert moved and elements inside a range left out. */
	private static function shape( array $items, ?int $at, int $moved_by, int $skip_from = -1, int $skip_to = -1 ): array {
		$shape = array();
		foreach ( $items as $item ) {
			if ( Bridge::is_text( $item ) || ( $item['start'] >= $skip_from && $item['end'] <= $skip_to && $skip_to >= 0 ) ) {
				continue;
			}
			$shape[] = array(
				$item['tag'],
				$item['start'] + ( null !== $at && $item['start'] >= $at ? $moved_by : 0 ),
				$item['end'] + ( null !== $at && $item['end'] > $at ? $moved_by : 0 ),
				self::shape( $item['children'], $at, $moved_by, $skip_from, $skip_to ),
			);
		}
		return $shape;
	}
}
