<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Remembers what site-wide styles, templates and Library items were before each change made here, so it
 * can be undone later. WordPress keeps revisions of the content of posts only.
 */
final class Site_Changes {

	const OPTION = 'divi4_mcp_site_changes';

	const DAYS = 30;

	const LIMIT = 50;

	/** Stored size that old changes are dropped for. The newest one always stays. */
	const BYTES = 1000000;

	/** The class that reads and puts back the items of each kind. */
	const KINDS = array(
		'colors'    => Color_Items::class,
		'presets'   => Preset_Items::class,
		'templates' => Template_Items::class,
		'library'   => Library_Items::class,
		'settings'  => Setting_Items::class,
	);

	/**
	 * Saves the present values, runs the change, then records what it left behind. The caller holds the
	 * lock of the site. Nothing is changed when the present values cannot be saved first. Returns the ID
	 * of the record, or null when every value is the same as before.
	 *
	 * @param array    $after Item => the value it is about to get, or null when the change removes it.
	 * @param callable $save  Makes the change. Returns the items it touched when they are known only then.
	 */
	public static function record( string $tool, string $kind, array $after, callable $save, ?string $undoes = null ): ?string {
		$items  = self::KINDS[ $kind ];
		$before = $items::read( array_keys( $after ) );
		$id     = bin2hex( random_bytes( 6 ) );
		$change = array(
			'id'     => $id,
			'time'   => time(),
			'user'   => get_current_user_id(),
			'tool'   => $tool,
			'kind'   => $kind,
			'undoes' => $undoes,
			'before' => $before,
			'after'  => $after,
		);
		if ( ! self::store( array_merge( self::all(), array( $change ) ) ) ) {
			throw new Refusal( 'WordPress did not store the present values, so this change could not be undone later. Nothing was changed.' );
		}
		try {
			$touched = $save();
			$before += is_array( $touched ) ? array_fill_keys( $touched, null ) : array();
		} finally {
			// Also after an error: a part of the change may be in place.
			$change['before'] = $before;
			$change['after']  = $items::read( array_keys( $before ) );
			$left             = array_diff_key( array_column( self::all(), null, 'id' ), array( $id => 1 ) );
			$changed          = array_filter(
				array_keys( $before ),
				static function ( $item ) use ( $items, $change ): bool {
					return ! $items::same( $change['before'][ $item ], $change['after'][ $item ] );
				}
			);
			self::store( array_merge( array_values( $left ), array() === $changed ? array() : array( $change ) ) );
		}
		return array() === $changed ? null : $id;
	}

	/** Gives items new values and makes sure that they have them. */
	public static function write( string $tool, string $kind, array $values, ?string $undoes = null ): ?string {
		$items     = self::KINDS[ $kind ];
		$change_id = self::record(
			$tool,
			$kind,
			$values,
			static function () use ( $items, $values ): void {
				$items::put( $values );
			},
			$undoes
		);
		foreach ( $items::read( array_keys( $values ) ) as $item => $value ) {
			if ( ! $items::same( $value, $values[ $item ] ) ) {
				throw new Refusal( sprintf( '%1$s did not get the value it should have: Divi or another plugin changed it. list-site-changes shows what was stored (%2$s).', $item, $change_id ?? 'nothing' ) );
			}
		}
		return $change_id;
	}

	/** Whether this account could have made at least one kind of these changes. */
	public static function can_any(): bool {
		foreach ( self::KINDS as $items ) {
			if ( $items::can() ) {
				return true;
			}
		}
		return false;
	}

	/** Whether this account could have made this change. */
	public static function can( array $change ): bool {
		return self::KINDS[ $change['kind'] ]::can( array_keys( $change['before'] ) );
	}

	/** The remembered changes, the oldest first. */
	public static function all(): array {
		wp_cache_delete( self::OPTION, 'options' );
		$stored = get_option( self::OPTION );
		$since  = time() - self::DAYS * DAY_IN_SECONDS;
		return array_values(
			array_filter(
				is_array( $stored ) ? $stored : array(),
				static function ( $change ) use ( $since ): bool {
					return is_array( $change ) && isset( $change['id'], $change['kind'], self::KINDS[ $change['kind'] ] ) && $change['time'] >= $since;
				}
			)
		);
	}

	public static function find( string $id ): ?array {
		return array_column( self::all(), null, 'id' )[ $id ] ?? null;
	}

	private static function store( array $changes ): bool {
		$changes = array_slice( $changes, -self::LIMIT );
		while ( count( $changes ) > 1 && strlen( (string) maybe_serialize( $changes ) ) > self::BYTES ) {
			array_shift( $changes );
		}
		update_option( self::OPTION, $changes, false );
		// update_option() also says "false" when nothing had to change, so the stored value decides.
		wp_cache_delete( self::OPTION, 'options' );
		return maybe_serialize( get_option( self::OPTION ) ) === maybe_serialize( $changes );
	}

	/** An item whose name reads as WordPress stores it for an account that may not post any HTML: "&" as "&amp;". */
	public static function with_stored_name( array $flat ): array {
		return isset( $flat['name'] ) ? array( 'name' => wp_kses_normalize_entities( $flat['name'] ) ) + $flat : $flat;
	}

	/** What the items of these changes are now, as kind => values, read once. */
	public static function present( array $changes ): array {
		$items = array();
		foreach ( $changes as $change ) {
			$items[ $change['kind'] ] = ( $items[ $change['kind'] ] ?? array() ) + $change['after'];
		}
		$now = array();
		foreach ( $items as $kind => $values ) {
			$now[ $kind ] = self::KINDS[ $kind ]::read( array_keys( $values ) );
		}
		return $now;
	}

	/** Items that no longer have the value the change gave them. */
	public static function moved_on( array $change, array $present = array() ): array {
		$items = self::KINDS[ $change['kind'] ];
		$now   = ( $present ? $present : self::present( array( $change ) ) )[ $change['kind'] ];
		$moved = array();
		foreach ( $change['after'] as $item => $value ) {
			if ( ! $items::same( $value, $now[ $item ] ) ) {
				$moved[] = (string) $item;
			}
		}
		return $moved;
	}

	/** The parts of an item that a change set, as setting => array( before, after ). */
	public static function differences( array $change, string $item ): array {
		$items  = self::KINDS[ $change['kind'] ];
		$before = $items::flat( $change['before'][ $item ] ?? null );
		$after  = $items::flat( $change['after'][ $item ] ?? null );
		$list   = array();
		foreach ( array_keys( $before + $after ) as $name ) {
			$pair = array( $before[ $name ] ?? null, $after[ $name ] ?? null );
			if ( $pair[0] !== $pair[1] ) {
				$list[ $name ] = $pair;
			}
		}
		return $list;
	}
}
