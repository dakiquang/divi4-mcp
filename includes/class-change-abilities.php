<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** The remembered site-wide changes, undoing them, and removing styles nothing uses. */
final class Change_Abilities {

	public static function register(): void {
		$can = static function (): bool {
			return current_user_can( 'edit_theme_options' );
		};
		Ability::register(
			'list-site-changes',
			array(
				'label'       => 'List changes of Divi colors, presets and templates',
				'description' => 'Lists the changes that tools of divi4-mcp made to global colors, presets and Theme Builder templates in the last 30 days, the newest first, and whether each can still be undone. Send change_id for the values before and after.',
				'readonly'    => true,
				'properties'  => array(
					'change_id' => self::change_id_property( 'Leave out for the whole list.' ),
				),
				'can'         => $can,
				'run'         => array( self::class, 'list_changes' ),
				'output'      => array(
					'changes' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
			)
		);
		Ability::register(
			'undo-site-change',
			array(
				'label'       => 'Undo a change of Divi colors, presets or templates',
				'description' => 'Puts back what one change replaced, on every page it reaches. A new color is marked as removed, a new preset is removed and a new template goes to the Trash. Refused when something it changed was changed again since, or when a color or preset it would remove is in use. The undo can be undone too.',
				'destructive' => true,
				'properties'  => array(
					'change_id' => self::change_id_property( '' ),
					'dry_run'   => Ability::dry_run_property(),
				),
				'required'    => array( 'change_id' ),
				'can'         => $can,
				'run'         => array( self::class, 'undo' ),
				'output'      => self::output() + array( 'undone' => array( 'type' => 'string' ) ),
			)
		);
		Ability::register(
			'remove-unused-styles',
			array(
				'label'       => 'Remove an unused Divi color or preset',
				'description' => 'Removes one global color or preset that no page, Library item, Theme Builder layout or preset names, posts in the Trash included. Otherwise it is refused and says where it is used. The default preset of a module stays. Undo with undo-site-change.',
				'destructive' => true,
				'properties'  => array(
					'version'   => Ability::version_property( 'list-global-colors for a color, or from list-presets for a preset' ),
					'color_id'  => array(
						'type'        => 'string',
						'pattern'     => '^gcid-[0-9a-zA-Z-]+$',
						'description' => 'ID from list-global-colors. Send it without module and preset_id.',
					),
					'module'    => array(
						'type'        => 'string',
						'pattern'     => '^[a-z0-9_]+$',
						'description' => 'Module such as et_pb_button. Goes with preset_id.',
					),
					'preset_id' => array(
						'type'        => 'string',
						'minLength'   => 1,
						'description' => 'ID from list-presets.',
					),
					'dry_run'   => Ability::dry_run_property(),
				),
				'required'    => array( 'version' ),
				'can'         => $can,
				'run'         => array( self::class, 'remove' ),
				'output'      => self::output() + array( 'version' => array( 'type' => 'string' ) ),
			)
		);
	}

	private static function change_id_property( string $more ): array {
		return array(
			'type'        => 'string',
			'pattern'     => '^[0-9a-f]{12}$',
			'description' => trim( 'The `change_id` from list-site-changes or from the reply of the change. ' . $more ),
		);
	}

	private static function output(): array {
		return array(
			'saved'     => array( 'type' => 'boolean' ),
			'change_id' => array( 'type' => array( 'string', 'null' ) ),
			'items'     => array(
				'type'  => 'array',
				'items' => array( 'type' => 'object' ),
			),
		);
	}

	public static function list_changes( array $input ): array {
		Bridge::require_ready();
		$changes = Site_Changes::all();
		if ( isset( $input['change_id'] ) ) {
			$changes = array( self::allowed( (string) $input['change_id'] ) );
		}
		$list = array();
		foreach ( array_reverse( $changes ) as $change ) {
			if ( ! Site_Changes::KINDS[ $change['kind'] ]::can() ) {
				continue;
			}
			$user   = get_userdata( (int) $change['user'] );
			$moved  = Site_Changes::moved_on( $change );
			$list[] = array(
				'change_id' => $change['id'],
				'time'      => gmdate( 'Y-m-d\TH:i:s\Z', $change['time'] ),
				'user'      => $user ? $user->display_name : null,
				'tool'      => $change['tool'],
				'undoes'    => $change['undoes'],
				'in_place'  => array() !== $change['after'] && array() === $moved,
				'items'     => self::items( $change, isset( $input['change_id'] ) ),
			);
		}
		return array( 'changes' => $list );
	}

	/** The change, or a refusal that does not tell whether it exists to an account that could not have made it. */
	private static function allowed( string $id ): array {
		$change = Site_Changes::find( $id );
		if ( null === $change || ! Site_Changes::KINDS[ $change['kind'] ]::can() ) {
			throw new Refusal( sprintf( 'There is no change %s that this account may see. Changes are kept for %d days. Use list-site-changes.', $id, Site_Changes::DAYS ) );
		}
		return $change;
	}

	/** What a change did to each item, with the values when they are asked for. */
	private static function items( array $change, bool $values ): array {
		$kind = Site_Changes::KINDS[ $change['kind'] ];
		$list = array();
		foreach ( array_keys( $change['after'] ) as $item ) {
			$before = $change['before'][ $item ] ?? null;
			$after  = $change['after'][ $item ];
			$action = 'changed';
			if ( $kind::is_gone( $before ) || $kind::is_gone( $after ) ) {
				$action = $kind::is_gone( $before ) ? 'added' : 'removed';
			}
			$differences = Site_Changes::differences( $change, (string) $item );
			$row         = array(
				'item'   => (string) $item,
				'name'   => $kind::name( (string) $item, $after ?? $before ),
				'action' => $action,
			);
			if ( $values ) {
				$row['before'] = array();
				$row['after']  = array();
				foreach ( $differences as $setting => $pair ) {
					$row['before'][ $setting ] = $pair[0];
					$row['after'][ $setting ]  = $pair[1];
				}
				$row['before'] = (object) $row['before'];
				$row['after']  = (object) $row['after'];
			} else {
				$row['settings'] = array_map( 'strval', array_keys( $differences ) );
			}
			$list[] = $row;
		}
		return $list;
	}

	public static function undo( array $input ): array {
		$dry_run = ! empty( $input['dry_run'] );
		$id      = (string) $input['change_id'];
		Bridge::require_ready();
		$kind = Site_Changes::KINDS[ self::allowed( $id )['kind'] ];
		return $kind::change(
			$dry_run,
			static function () use ( $id, $kind, $dry_run ): array {
				$change = self::allowed( $id );
				$moved  = Site_Changes::moved_on( $change );
				if ( array() === $change['after'] || array() !== $moved ) {
					throw new Refusal( sprintf( 'Change %1$s is no longer in place: %2$s changed since, or it was undone already. Nothing was changed. list-site-changes shows later changes; undo those first.', $id, implode( ', ', $moved ) ) );
				}
				$kind::check( $change );
				$back      = array(
					'kind'   => $change['kind'],
					'before' => $change['after'],
					'after'  => $change['before'],
				);
				$change_id = $dry_run ? null : self::write( 'undo-site-change', $change['kind'], $change['before'], $id );
				return array(
					'dry_run'   => $dry_run,
					'saved'     => ! $dry_run,
					'undone'    => $id,
					'change_id' => $change_id,
					'items'     => self::items( $back, true ),
				) + $kind::state( array_keys( $change['before'] ) );
			}
		);
	}

	/** Gives items new values and makes sure that they have them. */
	private static function write( string $tool, string $kind, array $values, ?string $undoes = null ): ?string {
		$items     = Site_Changes::KINDS[ $kind ];
		$change_id = Site_Changes::record(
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

	public static function remove( array $input ): array {
		$dry_run = ! empty( $input['dry_run'] );
		$color   = $input['color_id'] ?? null;
		$module  = $input['module'] ?? null;
		$preset  = $input['preset_id'] ?? null;
		if ( ( null === $color ) === ( null === $preset ) || ( null === $module ) !== ( null === $preset ) ) {
			throw new Refusal( 'Send color_id alone, or module and preset_id together.' );
		}
		$kind  = null === $color ? 'presets' : 'colors';
		$items = Site_Changes::KINDS[ $kind ];
		if ( ! $items::can() ) {
			throw new Refusal( null === $color ? 'This account cannot change presets.' : ( Bridge::color_refusal() ?? 'This account cannot change global colors.' ) );
		}
		return $items::change(
			$dry_run,
			static function () use ( $input, $dry_run, $color, $module, $preset, $kind, $items ): array {
				if ( null !== $color ) {
					Style_Abilities::same_version( Site_Styles::colors(), (string) $input['version'], 'global colors', 'list-global-colors' );
					if ( in_array( $color, Site_Styles::CUSTOMIZER_COLORS, true ) ) {
						throw new Refusal( sprintf( '%s belongs to the Customizer and stays.', $color ) );
					}
					$item   = (string) $color;
					$before = $items::read( array( $item ) );
					if ( $items::is_gone( $before[ $item ] ) ) {
						throw new Refusal( sprintf( 'There is no active global color %s. Use list-global-colors.', $color ) );
					}
					Color_Items::require_unused( $item );
				} else {
					Style_Abilities::same_version( Site_Styles::presets(), (string) $input['version'], 'presets', 'list-presets' );
					$item    = $module . '/' . $preset;
					$default = $module . '/' . Preset_Items::DEFAULT_ITEM;
					$before  = $items::read( array( $item, $default ) );
					if ( ! is_object( $before[ $item ] ) ) {
						throw new Refusal( sprintf( '%1$s has no preset "%2$s". Use list-presets.', $module, $preset ) );
					}
					if ( $before[ $default ] === $preset || \ET_Builder_Global_Presets_Settings::MODULE_INITIAL_PRESET_ID === $preset ) {
						throw new Refusal( sprintf( 'Preset "%1$s" is the default of %2$s, or the one Divi starts with, so it stays.', $preset, $module ) );
					}
					Preset_Items::require_unused( (string) $module, (string) $preset );
				}
				$change = array(
					'kind'   => $kind,
					'before' => array( $item => $before[ $item ] ),
					'after'  => array( $item => null ),
				);
				return array(
					'dry_run'   => $dry_run,
					'saved'     => ! $dry_run,
					'change_id' => $dry_run ? null : self::write( 'remove-unused-styles', $kind, $change['after'] ),
					'items'     => self::items( $change, true ),
				) + $items::state( array( $item ) );
			}
		);
	}
}
