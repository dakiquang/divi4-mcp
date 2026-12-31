<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Finds the elements that take their style from a global color or a preset, the way Divi resolves both. */
final class Style_Usage {

	/** One call stops after this many seconds, layouts or listed places, and the next one goes on from there. */
	const SECONDS = 8;

	const LAYOUTS = 500;

	const PLACES = 100;

	const BATCH = 20;

	/** Repeated styles in one reply, those that say most first. */
	const GROUPS = 40;

	const STATUSES = array( 'publish', 'future', 'draft', 'pending', 'private' );

	/** Settings of a whole page, outside its content, that take a global color. */
	const PAGE_COLORS = array( '_et_pb_content_area_background_color', '_et_pb_section_background_color' );
	/** What a post held before Divi's builder was turned on. It comes back when the builder is turned off. */
	const OLD_CONTENT = '_et_pb_old_content';

	private $colors;
	private $presets;

	/** Colors in the settings of each preset, as module => preset ID => color => names of the settings. */
	private $preset_colors = array();

	/** Published global Library items, parsed, by ID. */
	private $items = array();

	public function __construct() {
		Bridge::require_ready();
		Site_Styles::require_support();
		Site_Styles::forget_loaded();
		$this->colors  = Site_Styles::active_colors();
		$this->presets = Site_Styles::presets();
		foreach ( (array) $this->presets as $module => $data ) {
			foreach ( (array) ( $data->presets ?? array() ) as $id => $preset ) {
				$this->preset_colors[ $module ][ $id ] = self::colors_in( (array) ( ( (object) $preset )->settings ?? array() ) );
			}
		}
	}

	/** Every color and preset with its totals, for the layouts of this call. */
	public function overview( string $cursor ): array {
		$colors = array();
		foreach ( $this->colors as $id => $color ) {
			$colors[ $id ] = self::color_row( $id, $color, count( $this->presets_with( $id ) ) );
		}
		$presets = array();
		foreach ( (array) $this->presets as $module => $data ) {
			foreach ( array_keys( (array) ( $data->presets ?? array() ) ) as $id ) {
				$presets[ $module . ' ' . $id ] = $this->preset_row( (string) $module, (string) $id ) + array(
					'places'     => 0,
					'elements'   => 0,
					'by_default' => 0,
				);
			}
		}
		$reply = $this->scan(
			'',
			$cursor,
			null,
			function ( \stdClass $post, array $uses ) use ( &$colors, &$presets ): bool {
				$here = array();
				foreach ( $uses as $use ) {
					$key = $use['module'] . ' ' . $use['preset_id'];
					if ( isset( $presets[ $key ] ) ) {
						$presets[ $key ]['elements']   += 1;
						$presets[ $key ]['by_default'] += (int) $use['by_default'];
						$here['presets'][ $key ]        = true;
					}
					foreach ( $use['colors'] as $id => $direct ) {
						$colors[ $id ]                      = $colors[ $id ] ?? self::color_row( $id, null, count( $this->presets_with( $id ) ) );
						$colors[ $id ]['elements']         += 1;
						$colors[ $id ]['through_presets'] += (int) ! $direct;
						$here['colors'][ $id ]              = true;
					}
				}
				foreach ( $post->page_colors as $id ) {
					$colors[ $id ]                   = $colors[ $id ] ?? self::color_row( $id, null, count( $this->presets_with( $id ) ) );
					$colors[ $id ]['page_settings'] += 1;
					$here['colors'][ $id ]           = true;
				}
				foreach ( array_keys( $here['presets'] ?? array() ) as $key ) {
					++$presets[ $key ]['places'];
				}
				foreach ( array_keys( $here['colors'] ?? array() ) as $id ) {
					++$colors[ $id ]['places'];
				}
				return false;
			}
		);
		return $reply + array(
			'colors'  => array_values( $colors ),
			'presets' => array_values( $presets ),
		);
	}

	/** The places that use one color, directly or through a preset. */
	public function of_color( string $id, string $cursor ): array {
		$needles = array( $id );
		$holders = $this->presets_with( $id );
		foreach ( $holders as $preset ) {
			$needles[] = '[' . Site_Styles::base_module( $preset['module'] );
		}
		return array( 'presets' => $holders ) + $this->places(
			$id,
			$cursor,
			$needles,
			'through_presets',
			static function ( array $use ) use ( $id ): ?bool {
				return isset( $use['colors'][ $id ] ) ? ! $use['colors'][ $id ] : null;
			},
			$id
		);
	}

	/** The places that use one preset, chosen on the element or as the default of its module. */
	public function of_preset( string $module, string $id, string $cursor ): array {
		$initial = \ET_Builder_Global_Presets_Settings::MODULE_INITIAL_PRESET_ID === $id && null !== Site_Styles::fields( $module );
		if ( ! $initial && ! isset( $this->presets->$module->presets->$id ) ) {
			throw new Refusal( sprintf( '%1$s has no preset "%2$s". Use list-presets.', $module, $id ) );
		}
		return array( 'preset' => $this->preset_row( $module, $id ) ) + $this->places(
			$module . ' ' . $id,
			$cursor,
			array( '[' . Site_Styles::base_module( $module ) ),
			'by_default',
			static function ( array $use ) use ( $module, $id ): ?bool {
				return $module === $use['module'] && $id === $use['preset_id'] ? $use['by_default'] : null;
			}
		);
	}

	/** Elements that repeat the same Design settings, on one layout or on those of this call. */
	public function repeated( int $post_id, string $cursor ): array {
		$groups = array();
		$add    = function ( \stdClass $post, array $uses, array $items ) use ( &$groups ): bool {
			if ( self::may_name( $post ) ) {
				$this->group( $groups, $post, $items );
			}
			return false;
		};
		if ( $post_id > 0 ) {
			$found = get_post( $post_id );
			if ( ! $found instanceof \WP_Post || ! self::may_name( (object) $found->to_array() ) ) {
				throw new Refusal( sprintf( 'There is no layout with ID %d that this account may edit.', $post_id ) );
			}
			$add( (object) $found->to_array(), array(), self::read( $found->post_content ) );
			$reply = array(
				'done'            => true,
				'next_cursor'     => null,
				'layouts_checked' => 1,
				'layouts_unread'  => 0,
			);
		} else {
			$reply = $this->scan( 'repeated', $cursor, null, $add );
		}
		$groups = array_values(
			array_filter(
				$groups,
				static function ( array $group ): bool {
					return $group['elements'] > 1;
				}
			)
		);
		usort(
			$groups,
			static function ( array $one, array $two ): int {
				return ( $two['elements'] - 1 ) * count( $two['settings'] ) <=> ( $one['elements'] - 1 ) * count( $one['settings'] );
			}
		);
		foreach ( $groups as $index => $group ) {
			$groups[ $index ]['places'] = array_values( $group['places'] );
		}
		return $reply + array(
			'groups'      => array_slice( $groups, 0, self::GROUPS ),
			'more_groups' => max( 0, count( $groups ) - self::GROUPS ),
		);
	}

	private function group( array &$groups, \stdClass $post, array $items, array $path = array(), string $prefix = '' ): void {
		foreach ( array_values( $items ) as $index => $item ) {
			// What a page stores of a global element is not what it shows. The Library item is looked at itself.
			if ( Bridge::is_text( $item ) || (int) ( $item['atts']['global_module'] ?? 0 ) > 0 ) {
				continue;
			}
			$steps = array_merge( $path, array( $item ) );
			$own   = Shared_Styles::own( $steps );
			if ( array() !== $own ) {
				$module = Site_Styles::preset_module( $steps );
				$preset = Shared_Styles::preset_of( $this->presets, $steps );
				$key    = md5( wp_json_encode( array( $module, $preset, $own ) ) );
				if ( ! isset( $groups[ $key ] ) ) {
					$groups[ $key ] = array(
						'style_id'  => substr( $key, 0, 16 ),
						'module'    => $module,
						'preset_id' => $preset,
						'settings'  => $own,
						'elements'  => 0,
						'places'    => array(),
					);
				}
				++$groups[ $key ]['elements'];
				if ( ! isset( $groups[ $key ]['places'][ $post->ID ] ) && count( $groups[ $key ]['places'] ) < self::PLACES ) {
					$groups[ $key ]['places'][ $post->ID ] = array(
						'post_id'   => (int) $post->ID,
						'title'     => $post->post_title,
						'type'      => $post->post_type,
						'status'    => $post->post_status,
						'addresses' => array(),
					);
				}
				if ( isset( $groups[ $key ]['places'][ $post->ID ] ) ) {
					$groups[ $key ]['places'][ $post->ID ]['addresses'][] = $prefix . $index;
				}
			}
			$this->group( $groups, $post, $item['children'], $steps, $prefix . $index . '.' );
		}
	}

	/**
	 * Lists the layouts with elements that match.
	 *
	 * @param callable    $match Null for an element that does not match; otherwise whether it counts for $indirect too.
	 * @param string|null $color A color to look for in the page settings as well.
	 */
	private function places( string $question, string $cursor, array $needles, string $indirect, callable $match, ?string $color = null ): array {
		$places = array();
		$hidden = array(
			'places'   => 0,
			'elements' => 0,
		);
		$reply  = $this->scan(
			$question,
			$cursor,
			$needles,
			static function ( \stdClass $post, array $uses ) use ( &$places, &$hidden, $indirect, $match, $color ): bool {
				$place = array(
					'elements'             => 0,
					$indirect              => 0,
					'through_global_items' => 0,
				);
				if ( null !== $color ) {
					$place['page_settings'] = count( array_keys( $post->page_colors, $color, true ) );
				}
				foreach ( $uses as $use ) {
					$found = $match( $use );
					if ( null !== $found ) {
						++$place['elements'];
						$place[ $indirect ]            += (int) $found;
						$place['through_global_items'] += (int) $use['through_global_item'];
					}
				}
				if ( 0 === $place['elements'] && empty( $place['page_settings'] ) ) {
					return false;
				}
				if ( ! self::may_name( $post ) ) {
					++$hidden['places'];
					$hidden['elements'] += $place['elements'];
					return false;
				}
				$places[] = array(
					'post_id' => (int) $post->ID,
					'title'   => $post->post_title,
					'type'    => $post->post_type,
					'status'  => $post->post_status,
				) + $place;
				return count( $places ) >= self::PLACES;
			}
		);
		return $reply + array(
			'places' => self::with_templates( $places ),
			'hidden' => $hidden,
		);
	}

	/**
	 * Goes through the stored layouts in order of their ID.
	 *
	 * @param string     $question What is looked for; a cursor goes on with the same only.
	 * @param array|null $needles Layouts without any of these texts are not parsed; null for all.
	 * @param callable   $each    Takes a post, the elements in it and its parsed layout; true ends this call.
	 */
	private function scan( string $question, string $cursor, ?array $needles, callable $each ): array {
		$styles = Site_Styles::version( array( $this->colors, $this->presets, $question ) );
		$last   = 0;
		if ( '' !== $cursor ) {
			$parts = explode( '-', $cursor );
			$last  = (int) $parts[0];
			if ( $styles !== $parts[1] ) {
				throw new Refusal( 'This cursor belongs to another color or preset, or the styles changed since the first part was read, so the parts would not fit together. Start again without cursor.' );
			}
		}
		$until   = microtime( true ) + self::SECONDS;
		$checked = 0;
		$unread  = array();
		$done    = false;
		$stop    = false;
		while ( ! $stop && ! $done ) {
			$posts = self::posts( $last );
			$done  = count( $posts ) < self::BATCH;
			foreach ( $posts as $index => $post ) {
				$last = (int) $post->ID;
				++$checked;
				if ( null === $needles || array() !== $post->page_colors || self::holds( $post->post_content, $needles ) ) {
					try {
						$items = self::read( $post->post_content );
						$stop  = $each( $post, $this->uses( $items ), $items );
					} catch ( Refusal $e ) {
						$unread[] = $post;
					}
				}
				if ( $stop || $checked >= self::LAYOUTS || microtime( true ) > $until ) {
					$stop = true;
					$done = $done && count( $posts ) - 1 === $index;
					break;
				}
			}
		}
		return array(
			'done'            => $done,
			'next_cursor'     => $done ? null : $last . '-' . $styles,
			'layouts_checked' => $checked,
			'layouts_unread'  => count( $unread ),
			'unread_ids'      => array_map( 'intval', array_column( array_filter( $unread, array( self::class, 'may_name' ) ), 'ID' ) ),
		);
	}

	private static function posts( int $after ): array {
		global $wpdb;
		$statuses = implode( ', ', array_fill( 0, count( self::STATUSES ), '%s' ) );
		$keys     = implode( ', ', array_fill( 0, count( self::PAGE_COLORS ), '%s' ) );
		// A Library item may hold a single module of an add-on, which has a prefix of its own. Page settings may stay on a page without a layout.
		// phpcs:ignore WordPress.DB -- counts must match what is stored now, and get_posts() lets other plugins hide posts.
		$posts = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title, post_type, post_status, post_content FROM {$wpdb->posts} WHERE ID > %d AND post_type <> 'revision' AND post_status IN ( $statuses ) AND ( post_content LIKE %s OR post_type = %s OR ID IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ( $keys ) AND meta_value LIKE 'gcid-%%' ) ) ORDER BY ID LIMIT %d", array_merge( array( $after ), self::STATUSES, array( '%' . $wpdb->esc_like( '[et_pb_' ) . '%', Library::POST_TYPE ), self::PAGE_COLORS, array( self::BATCH ) ) ) );
		self::require_database();
		return self::with_page_colors( $posts );
	}

	/**
	 * Refuses when any post names an ID, or another text that stands for a use. This looks further than the lists above: at posts in the Trash,
	 * at the hidden copy a page has of a global element, at layouts that cannot be parsed, and at the content from before the builder.
	 *
	 * @param array $found  Other places that use it, as text.
	 * @param int   $except A post that does not count.
	 */
	public static function require_unnamed( string $id, string $what, array $found, int $except = 0 ): void {
		global $wpdb;
		$until  = microtime( true ) + self::SECONDS;
		$hidden = 0;
		$last   = 0;
		$like   = '%' . $wpdb->esc_like( $id ) . '%';
		$keys   = implode( ', ', array_fill( 0, count( self::PAGE_COLORS ), '%s' ) );
		do {
			// phpcs:ignore WordPress.DB -- only what is stored now counts.
			$posts = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_title, post_type, post_status, post_content FROM {$wpdb->posts} WHERE ID > %d AND ID <> %d AND post_type <> 'revision' AND ( post_content LIKE %s OR ID IN ( SELECT post_id FROM {$wpdb->postmeta} WHERE ( meta_key IN ( $keys ) AND meta_value = %s ) OR ( meta_key = %s AND meta_value LIKE %s ) ) ) ORDER BY ID LIMIT %d", array_merge( array( $last, $except, $like ), self::PAGE_COLORS, array( $id, self::OLD_CONTENT, $like, self::BATCH ) ) ) );
			self::require_database();
			foreach ( $posts as $post ) {
				$last = (int) $post->ID;
				// Divi's own index of colors may name some that are gone.
				$content = preg_replace( '/\sglobal_colors_info="[^"]*"/', '', $post->post_content );
				if ( null !== $content && false === stripos( $content, $id ) && false !== stripos( $post->post_content, $id ) && ! self::has_page_color( $last, $id ) && false === stripos( (string) get_post_meta( $last, self::OLD_CONTENT, true ), $id ) ) {
					continue;
				}
				if ( self::may_name( $post ) ) {
					$found[] = sprintf( '"%1$s" (%2$d, %3$s, %4$s)', $post->post_title, $post->ID, $post->post_type, $post->post_status );
				} else {
					++$hidden;
				}
			}
			if ( microtime( true ) > $until && count( $posts ) === self::BATCH ) {
				throw new Refusal( $what . ': the site has too many layouts to check in one call, so nothing was removed. Remove it in the Visual Builder.' );
			}
		} while ( count( $posts ) === self::BATCH && count( $found ) + $hidden < self::BATCH );
		if ( array() !== $found || $hidden > 0 ) {
			$list = array_slice( $found, 0, 10 );
			$more = count( $found ) - count( $list ) + $hidden;
			if ( $more > 0 ) {
				$list[] = sprintf( '%d more, some of which this account may not see', $more );
			}
			throw new Refusal( sprintf( '%1$s is still named in: %2$s. Posts in the Trash count too, and so does the content a post had before Divi\'s builder was turned on. Nothing was changed.', $what, implode( '; ', $list ) ) );
		}
	}

	private static function has_page_color( int $post_id, string $id ): bool {
		foreach ( self::PAGE_COLORS as $key ) {
			if ( get_post_meta( $post_id, $key, true ) === $id ) {
				return true;
			}
		}
		return false;
	}

	private static function with_page_colors( array $posts ): array {
		global $wpdb;
		$colors = array();
		if ( array() !== $posts ) {
			$ids  = implode( ', ', array_map( 'intval', array_column( $posts, 'ID' ) ) );
			$keys = implode( ', ', array_fill( 0, count( self::PAGE_COLORS ), '%s' ) );
			// phpcs:ignore WordPress.DB -- read together with the posts above, for the same reason.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ( $ids ) AND meta_key IN ( $keys ) AND meta_value LIKE 'gcid-%%' ORDER BY meta_id DESC", self::PAGE_COLORS ) );
			self::require_database();
			foreach ( $rows as $row ) {
				$colors[ $row->post_id ][ $row->meta_key ] = $row->meta_value;
			}
		}
		foreach ( $posts as $post ) {
			$post->page_colors = array_values( $colors[ $post->ID ] ?? array() );
		}
		return $posts;
	}

	/** WordPress answers a failed query with an empty result, which would read as "nothing found". */
	private static function require_database(): void {
		global $wpdb;
		if ( '' !== $wpdb->last_error ) {
			throw new Refusal( 'The database did not answer, so nothing can be said about where styles are used. Try again.' );
		}
	}

	/** Parses a layout. The parser returns a part it cannot read as text, and the elements in it would be missed. */
	private static function read( string $content ): array {
		$items = Bridge::items( $content );
		self::require_elements( $items );
		return $items;
	}

	private static function require_elements( array $items ): void {
		foreach ( $items as $item ) {
			// [[et_pb_text]] is the way to write a shortcode as text.
			if ( Bridge::is_text( $item ) && preg_match( '/(?<!\[)\[et_pb_[a-z]/', $item['content'] ) ) {
				throw new Refusal( 'This layout has elements that cannot be read.' );
			}
			self::require_elements( $item['children'] );
		}
	}

	/** A page with a global element shows the Library item, whatever its own copy says. */
	private static function holds( string $content, array $needles ): bool {
		foreach ( array_merge( $needles, array( 'global_module="' ) ) as $needle ) {
			if ( false !== strpos( $content, $needle ) ) {
				return true;
			}
		}
		return false;
	}

	/** Every element of a layout with its preset and its colors. */
	private function uses( array $items, array $path = array(), array $inside = array() ): array {
		$uses = array();
		foreach ( $items as $item ) {
			if ( Bridge::is_text( $item ) ) {
				continue;
			}
			$within = $inside;
			$global = (int) ( $item['atts']['global_module'] ?? 0 );
			if ( $global > 0 && ! isset( $inside[ $global ] ) && null !== $this->global_item( $global ) ) {
				$item              = $this->rendered( $item, $global );
				$within[ $global ] = true;
			}
			$steps  = array_merge( $path, array( $item ) );
			$uses[] = $this->element( $steps ) + array( 'through_global_item' => array() !== $within );
			$uses   = array_merge( $uses, $this->uses( $item['children'], $steps, $within ) );
		}
		return $uses;
	}

	private function element( array $path ): array {
		$atts   = (array) $path[ count( $path ) - 1 ]['atts'];
		$module = Site_Styles::preset_module( $path );
		$id     = (string) ( $atts['_module_preset'] ?? '' );
		// Divi takes the default as well when the preset of an element is gone.
		$by_default = '' === $id || ! isset( $this->presets->$module->presets->$id );
		if ( $by_default ) {
			$id = self::default_preset( $this->presets, $module );
		}
		$colors = array_fill_keys( array_keys( self::colors_in( $atts ) ), true );
		foreach ( $this->preset_colors[ $module ][ $id ] ?? array() as $color => $settings ) {
			// A setting of the element itself wins over its preset.
			if ( ! isset( $colors[ $color ] ) && array() !== array_diff( $settings, array_keys( $atts ) ) ) {
				$colors[ $color ] = false;
			}
		}
		return array(
			'module'     => $module,
			'preset_id'  => $id,
			'by_default' => $by_default,
			'colors'     => $colors,
		);
	}

	/** The element as Divi shows it: settings and content of the global item, except those kept separate on each page. */
	private function rendered( array $item, int $global ): array {
		$root   = $this->global_item( $global );
		$apart  = array();
		$synced = true;
		$stored = get_post_meta( $global, '_et_pb_excluded_global_options' );
		if ( ! empty( $stored ) ) {
			$apart = (array) json_decode( (string) $stored[0], true );
			// Sections, rows and columns always show what the Library item holds inside them.
			$synced = in_array( $item['tag'], Library::STRUCTURE, true ) || ! in_array( 'et_pb_content_field', $apart, true );
		} elseif ( isset( $item['atts']['saved_tabs'] ) ) {
			$synced = 'all' === $item['atts']['saved_tabs'] || false !== strpos( (string) $item['atts']['saved_tabs'], 'general' );
		}
		if ( ! in_array( $item['tag'], Library::STRUCTURE, true ) ) {
			$apart = array_merge( $apart, Global_Elements::kept_by_page( (string) get_post( $global )->post_content, $root ) );
		}
		$item['atts'] = array_diff_key( (array) $root['atts'], array_flip( array_filter( $apart, 'is_string' ) ) ) + (array) $item['atts'];
		if ( $synced ) {
			$item['children'] = 'et_pb_row_inner' === $item['tag'] ? self::inner_columns( $root['children'] ) : $root['children'];
		}
		return $item;
	}

	/** Divi stores a global row of a specialty section as a normal row. */
	private static function inner_columns( array $children ): array {
		foreach ( $children as $index => $child ) {
			if ( 'et_pb_column' === $child['tag'] ) {
				$children[ $index ]['tag'] = 'et_pb_column_inner';
			}
		}
		return $children;
	}

	/** The element a published Library item holds, or null. */
	private function global_item( int $id ): ?array {
		if ( ! array_key_exists( $id, $this->items ) ) {
			$found = null;
			$post  = get_post( $id );
			if ( null === $post ) {
				self::require_database();
			}
			if ( $post instanceof \WP_Post && Library::POST_TYPE === $post->post_type && 'publish' === $post->post_status ) {
				foreach ( self::read( $post->post_content ) as $item ) {
					if ( ! Bridge::is_text( $item ) ) {
						$found = $item;
						break;
					}
				}
			}
			// Not reached when the item cannot be read, so every page that shows it is reported.
			$this->items[ $id ] = $found;
		}
		return $this->items[ $id ];
	}

	/** Colors a list of settings uses, as ID => names of the settings. */
	private static function colors_in( array $settings ): array {
		$found = array();
		foreach ( $settings as $name => $value ) {
			// Divi replaces the IDs only in settings with "color" in their name. Its own index of colors may name some that are gone.
			if ( 'global_colors_info' !== $name && false !== strpos( (string) $name, 'color' ) && is_string( $value ) && false !== strpos( $value, 'gcid-' ) ) {
				foreach ( Site_Styles::color_ids( $value ) as $id ) {
					$found[ $id ][] = (string) $name;
				}
			}
		}
		return $found;
	}

	private function presets_with( string $color ): array {
		$found = array();
		foreach ( $this->preset_colors as $module => $presets ) {
			foreach ( $presets as $id => $colors ) {
				if ( isset( $colors[ $color ] ) ) {
					$found[] = $this->preset_row( (string) $module, (string) $id );
				}
			}
		}
		return $found;
	}

	private function preset_row( string $module, string $id ): array {
		return array(
			'module'    => $module,
			'preset_id' => $id,
			'name'      => (string) ( $this->presets->$module->presets->$id->name ?? '' ),
			'default'   => self::default_preset( $this->presets, $module ) === $id,
		);
	}

	private static function color_row( string $id, ?string $color, int $presets ): array {
		return array(
			'id'              => $id,
			'color'           => $color,
			'presets'         => $presets,
			'places'          => 0,
			'elements'        => 0,
			'through_presets' => 0,
			'page_settings'   => 0,
		);
	}

	private static function default_preset( object $presets, string $module ): string {
		return (string) ( $presets->$module->default ?? \ET_Builder_Global_Presets_Settings::MODULE_INITIAL_PRESET_ID );
	}

	/** Whether this account may learn about the post: it can edit it, and Divi's Role Editor lets it in. */
	private static function may_name( \stdClass $post ): bool {
		if ( ! current_user_can( 'edit_post', (int) $post->ID ) || null !== Bridge::type_refusal( $post->post_type ) ) {
			return false;
		}
		return ! in_array( $post->post_type, Theme_Builder::AREAS, true ) || Theme_Builder::can();
	}

	/** Names the templates that show each Theme Builder layout. */
	private static function with_templates( array $places ): array {
		$templates = null;
		foreach ( $places as $index => $place ) {
			if ( ! in_array( $place['type'], Theme_Builder::AREAS, true ) ) {
				continue;
			}
			$templates                     = $templates ?? Theme_Builder::templates();
			$places[ $index ]['templates'] = array();
			foreach ( $templates as $template ) {
				if ( in_array( $place['post_id'], array_column( $template['layouts'], 'layout_id' ), true ) ) {
					$places[ $index ]['templates'][] = array_intersect_key( $template, array_flip( array( 'template_id', 'name', 'default', 'enabled' ) ) );
				}
			}
		}
		return $places;
	}
}
