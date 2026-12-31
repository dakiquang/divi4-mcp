<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** Turns a style that is repeated on elements into a preset. */
final class Shared_Style_Abilities {

	const TOOL = 'promote-styles';

	public static function register(): void {
		$address = array(
			'type'    => 'string',
			'pattern' => Dynamic_Abilities::ADDRESS,
		);
		$list    = array(
			'type'  => 'array',
			'items' => array( 'type' => 'object' ),
		);
		Ability::register(
			self::TOOL,
			array(
				'label'       => 'Turn a repeated style into a Divi preset',
				'description' => 'Makes a preset from the Design settings of one element, gives it to the elements you name, and takes the settings they share with it off them. The page looks the same: an element that would look different is left alone and listed. inspect-styles with `repeated` finds such elements. To use a present preset on another page the same way, send preset_id instead of from and name.',
				'destructive' => true,
				'properties'  => array(
					'post_id'   => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'version'   => Ability::version_property( 'wp_get_page_layout or the previous edit' ),
					'from'      => array( 'description' => 'The element whose look becomes the preset. It gets the preset too.' ) + $address,
					'name'      => array(
						'type'        => 'string',
						'minLength'   => 1,
						'maxLength'   => 100,
						'description' => 'Name of the new preset.',
					),
					'preset_id' => array(
						'type'        => 'string',
						'description' => 'ID from list-presets, instead of from and name. The site gets no new preset.',
					),
					'elements'  => array(
						'type'        => 'array',
						'maxItems'    => 200,
						'uniqueItems' => true,
						'items'       => $address,
						'description' => 'The elements to give the preset, of the same type.',
					),
					'dry_run'   => Ability::dry_run_property(),
				),
				'required'    => array( 'post_id', 'version', 'elements' ),
				'can'         => static function ( $input = array() ): bool {
					$input = (array) $input;
					return Page_Abilities::can_edit( $input ) && ( isset( $input['preset_id'] ) || current_user_can( 'switch_themes' ) );
				},
				'run'         => array( self::class, 'promote' ),
				'output'      => array(
					'saved'               => array( 'type' => 'boolean' ),
					'version'             => array( 'type' => 'string' ),
					'restore_revision_id' => array( 'type' => 'integer' ),
					'preset'              => array( 'type' => 'object' ),
					'changes'             => $list,
					'skipped'             => $list,
					'change_id'           => array( 'type' => array( 'string', 'null' ) ),
				),
			)
		);
	}

	public static function promote( array $input ): array {
		$dry_run = ! empty( $input['dry_run'] );
		$new     = isset( $input['from'], $input['name'] ) && ! isset( $input['preset_id'] );
		if ( ! $new && ( ! isset( $input['preset_id'] ) || isset( $input['from'] ) || isset( $input['name'] ) ) ) {
			throw new Refusal( 'Send from and name for a new preset, or preset_id for a present one.' );
		}
		Site_Styles::require_support();
		if ( ! $new ) {
			$preset = null;
			return self::assign( $input, $dry_run, (string) $input['preset_id'], $preset ) + array( 'change_id' => null );
		}
		$name = trim( wp_strip_all_tags( (string) $input['name'] ) );
		if ( '' === $name ) {
			throw new Refusal( 'The new preset needs a name.' );
		}
		$id      = wp_generate_uuid4();
		$preset  = null;
		$planned = Site_Styles::change(
			true,
			static function () use ( $input, $id, &$preset, $name ): array {
				return self::assign( $input, true, $id, $preset, $name );
			}
		);
		if ( $dry_run ) {
			$planned['preset']['preset_id'] = null;
			return $planned + array( 'change_id' => null );
		}

		$module    = $planned['preset']['module'];
		$change_id = null;
		Site_Styles::change(
			false,
			static function () use ( $module, $id, $preset, &$change_id ): array {
				$presets = Preset_Items::copy( Site_Styles::presets() );
				if ( ! isset( $presets->$module->presets ) ) {
					$presets->$module = \ET_Builder_Global_Presets_Settings::generate_module_initial_presets_structure( $module, \ET_Builder_Element::get_modules() );
				}
				$presets->$module->presets->$id = $preset;

				$change_id = Site_Changes::record(
					self::TOOL,
					'presets',
					array( $module . '/' . $id => $preset ),
					static function () use ( $presets ): void {
						Site_Styles::save_presets( $presets );
					}
				);
				return array();
			}
		);
		try {
			return self::assign( $input, false, $id, $preset, $name ) + array( 'change_id' => $change_id );
		} catch ( \Throwable $e ) {
			$state = self::take_back( $module, $id, $change_id );
			throw new Refusal( sprintf( 'The page was not changed: %1$s %2$s', $e instanceof Refusal ? $e->getMessage() : 'it could not be saved.', $state ) );
		}
	}

	/** Removes the new preset after the page could not be saved, unless something uses it. */
	private static function take_back( string $module, string $id, ?string $change_id ): string {
		try {
			Site_Styles::change(
				false,
				static function () use ( $module, $id, $change_id ): array {
					Preset_Items::require_unused( $module, $id );
					Site_Changes::write( self::TOOL, 'presets', array( $module . '/' . $id => null ), $change_id );
					return array();
				}
			);
		} catch ( \Throwable $e ) {
			return sprintf( 'The new preset %1$s of %2$s is still there. Remove it with undo-site-change (%3$s).', $id, $module, $change_id );
		}
		return 'The new preset was removed again.';
	}

	/**
	 * Gives elements a preset and takes off what they share with it.
	 *
	 * @param object|null $preset A new preset. Made from the element when still null and a name is given.
	 */
	private static function assign( array $input, bool $dry_run, string $id, ?object &$preset, string $name = '' ): array {
		$done  = array();
		$reply = Layout_Writer::edit(
			(int) $input['post_id'],
			(string) $input['version'],
			$dry_run,
			static function ( string $content, array $items ) use ( $input, $id, $name, &$preset, &$done ): array {
				Site_Styles::forget_loaded();
				$presets   = Site_Styles::presets();
				$addresses = array_values( array_unique( array_merge( isset( $input['from'] ) ? array( (string) $input['from'] ) : array(), array_map( 'strval', $input['elements'] ) ) ) );
				if ( array() === $addresses ) {
					throw new Refusal( 'Send elements.' );
				}
				$first  = Structure::path( $items, $addresses[0] );
				$module = Site_Styles::preset_module( $first );
				if ( '' !== $name ) {
					$preset   = $preset ?? Shared_Styles::preset_from( $presets, $first, $addresses[0], $name );
					$settings = (array) $preset->settings;
					$label    = $name;
				} elseif ( isset( $presets->$module->presets->$id ) ) {
					$settings = (array) ( $presets->$module->presets->$id->settings ?? array() );
					$label    = (string) ( $presets->$module->presets->$id->name ?? '' );
				} else {
					throw new Refusal( sprintf( 'Element %1$s: %2$s has no preset "%3$s". Use list-presets.', $addresses[0], $module, $id ) );
				}
				$edits = array();
				$done  = array(
					'preset'  => array(
						'module'    => $module,
						'preset_id' => $id,
						'name'      => $label,
						'settings'  => (object) array_diff_key( $settings, array_flip( Shared_Styles::NOT_STYLE ) ),
					),
					'changes' => array(),
					'skipped' => array(),
				);
				foreach ( $addresses as $address ) {
					$path    = Structure::path( $items, $address );
					$element = $path[ count( $path ) - 1 ];
					$set     = Site_Styles::preset_module( $path ) === $module ? Shared_Styles::moved( $presets, $path, $id, $settings ) : sprintf( 'it is a %s and has presets of its own.', $element['tag'] );
					$names   = is_array( $set ) ? array_keys( $set ) : array();
					if ( 1 === count( $path ) && ! in_array( $element['tag'], Library::STRUCTURE, true ) && has_term( 'global', 'scope', (int) $input['post_id'] ) ) {
						$set = 'it is a global module. Each page names the preset of its own copy, so pages that use it would not follow this one.';
					}
					$reason = is_array( $set ) ? Bridge::restyle_refusal( $path, array( '_module_preset' ), false ) : $set;
					foreach ( array_diff( $names, array( '_module_preset' ) ) as $setting ) {
						$reason = $reason ?? Bridge::replace_field_refusal( $element, (string) $setting, (string) preg_replace( Site_Styles::STATES, '', (string) $setting ) );
					}
					if ( null === $reason && ( $element['atts']['_module_preset'] ?? '' ) === $id && 1 === count( $names ) ) {
						$reason = 'it has this preset already, and nothing of its own that is in it.';
					}
					if ( null !== $reason ) {
						$done['skipped'][] = array(
							'address' => $address,
							'module'  => $element['tag'],
							'reason'  => $reason,
						);
						continue;
					}
					$edits[ $element['start'] ] = Opening_Tag::edit( $content, $element, $address, $set + Attribute_Abilities::colors_index( $element, $set ) );
					$done['changes'][]          = array(
						'address'         => $address,
						'module'          => $element['tag'],
						'previous_preset' => (string) ( $element['atts']['_module_preset'] ?? '' ),
						'removed'         => array_values( array_diff( $names, array( '_module_preset' ) ) ),
					);
				}
				if ( isset( $input['from'] ) && ! isset( $edits[ $first[ count( $first ) - 1 ]['start'] ] ) ) {
					throw new Refusal( sprintf( 'Element %1$s cannot get the preset: %2$s', $addresses[0], $done['skipped'][0]['reason'] ) );
				}
				if ( array() === $edits ) {
					throw new Refusal( sprintf( 'Nothing was changed. Element %1$s: %2$s', $done['skipped'][0]['address'], $done['skipped'][0]['reason'] ) );
				}
				return $edits;
			}
		);
		return $reply + $done;
	}
}
