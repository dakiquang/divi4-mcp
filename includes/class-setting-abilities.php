<?php

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

/** The design settings of the whole site, and Divi's generated CSS. */
final class Setting_Abilities {

	/** Seconds between two calls that clear the CSS of the whole site. */
	const PAUSE = 300;

	const CLEARED = 'divi4_mcp_css_cleared';

	public static function register(): void {
		$post_id = array(
			'type'    => 'integer',
			'minimum' => 1,
		);
		Ability::register(
			'get-site-design',
			array(
				'label'       => 'Read the design settings of a Divi site',
				'description' => 'Reads the fonts, Customizer colors, text sizes, logo, navigation, social links and default color palette of the whole site, from Divi\'s Theme Options and Customizer, and whether it has custom CSS or integration code. Read it before you design a page. API keys are never returned.',
				'readonly'    => true,
				'properties'  => array(
					'post_id'   => array( 'description' => 'Also returns the design settings and custom CSS of this page.' ) + $post_id,
					'with_code' => array(
						'type'        => 'boolean',
						'default'     => false,
						'description' => 'Also returns the custom CSS of the site, and the integration code to an administrator who may post any HTML.',
					),
				),
				'can'         => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
				'run'         => array( self::class, 'read' ),
				'output'      => array(
					'settings'    => array( 'type' => 'object' ),
					'version'     => array( 'type' => 'string' ),
					'typography'  => array( 'type' => 'object' ),
					'layout'      => array( 'type' => 'object' ),
					'colors'      => array( 'type' => 'object' ),
					'integration' => array( 'type' => 'object' ),
				),
			)
		);
		$social = array(
			'type'                 => 'object',
			'additionalProperties' => false,
			'properties'           => array(
				'show' => array( 'type' => 'boolean' ),
				'url'  => array( 'type' => 'string' ),
			),
		);
		$font   = array(
			'type'        => 'string',
			'minLength'   => 1,
			'description' => 'Name of a font in Divi, such as "Lora", or "none" for Divi\'s default.',
		);
		Ability::register(
			'update-site-design',
			array(
				'label'       => 'Change the design settings of a Divi site',
				'description' => 'Changes the heading or body font, logo, fixed navigation bar, back-to-top button, social links or default color palette of the whole site, as in Divi\'s Theme Options and Customizer. This changes every page at once. What is left out stays as it is. Undo with undo-site-change and the `change_id` of the reply. The logo, navigation bar and social links show only where the theme\'s own header or footer is used.',
				'destructive' => true,
				'properties'  => array(
					'version'       => Ability::version_property( 'get-site-design' ),
					'heading_font'  => $font,
					'body_font'     => $font,
					'logo_id'       => array(
						'type'        => 'integer',
						'minimum'     => 0,
						'description' => 'ID of an image in the Media Library. 0 uses Divi\'s own logo.',
					),
					'fixed_nav'     => array(
						'type'        => 'boolean',
						'description' => 'Whether the navigation bar stays at the top while scrolling.',
					),
					'back_to_top'   => array( 'type' => 'boolean' ),
					'social'        => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array_fill_keys( array_keys( Site_Settings::SOCIAL ), $social ),
					),
					'color_palette' => array(
						'type'        => 'array',
						'minItems'    => 8,
						'maxItems'    => 8,
						'items'       => array( 'type' => 'string' ),
						'description' => 'The eight colors that Divi\'s color picker offers. Changes no page.',
					),
					'dry_run'       => Ability::dry_run_property(),
				),
				'required'    => array( 'version' ),
				'can'         => static function (): bool {
					return current_user_can( 'edit_theme_options' );
				},
				'run'         => array( self::class, 'update' ),
				'output'      => array(
					'saved'     => array( 'type' => 'boolean' ),
					'settings'  => array( 'type' => 'object' ),
					'version'   => array( 'type' => 'string' ),
					'change_id' => array( 'type' => array( 'string', 'null' ) ),
				),
			)
		);
		Ability::register(
			'clear-css-cache',
			array(
				'label'       => 'Clear the CSS cache of Divi',
				'description' => 'Clears Divi\'s static CSS cache for a page that still shows an old design, or for the whole site. Divi writes its CSS files again when a page is opened. Every edit with these tools clears the CSS it affects already, so use this only when a page still shows an old design. For the whole site it works once in five minutes.',
				'properties'  => array(
					'post_id' => array( 'description' => 'Leave out for the whole site.' ) + $post_id,
					'dry_run' => Ability::dry_run_property(),
				),
				'can'         => static function ( array $input ): bool {
					return isset( $input['post_id'] ) ? current_user_can( 'edit_post', (int) $input['post_id'] ) : current_user_can( 'edit_theme_options' );
				},
				'run'         => array( self::class, 'clear' ),
				'output'      => array(
					'saved'   => array( 'type' => 'boolean' ),
					'cleared' => array( 'type' => 'string' ),
				),
			)
		);
	}

	public static function read( array $input ): array {
		Bridge::require_ready();
		$reply = Site_Settings::describe() + Site_Settings::context( ! empty( $input['with_code'] ) );
		return $reply + ( isset( $input['post_id'] ) ? array( 'page' => Site_Settings::page( (int) $input['post_id'] ) ) : array() );
	}

	public static function update( array $input ): array {
		$dry_run = ! empty( $input['dry_run'] );
		return Setting_Items::change(
			$dry_run,
			static function () use ( $input, $dry_run ): array {
				$previous = Site_Settings::describe();
				if ( $previous['version'] !== $input['version'] ) {
					throw new Refusal( sprintf( 'The design settings changed since they were read (version "%1$s", now "%2$s"). Read them again with get-site-design.', $input['version'], $previous['version'] ) );
				}
				$planned = Site_Settings::planned( $input );
				if ( array() === $planned ) {
					throw new Refusal( 'Send at least one setting to change.' );
				}
				if ( ! Setting_Items::can( array_keys( $planned ) ) ) {
					throw new Refusal( 'Divi\'s Role Editor does not give this account the Theme Customizer for fonts, or the Theme Options for the other settings (Divi > Role Editor).' );
				}
				$change_id = $dry_run ? null : Site_Changes::write( 'update-site-design', 'settings', $planned );
				$reply     = $dry_run ? array( 'settings' => Site_Settings::describe( $planned )['settings'] ) + $previous : Site_Settings::describe();
				return array(
					'dry_run'   => $dry_run,
					'saved'     => ! $dry_run,
					'previous'  => $previous['settings'],
					'change_id' => $change_id,
				) + $reply;
			}
		);
	}

	public static function clear( array $input ): array {
		Bridge::require_ready();
		$dry_run = ! empty( $input['dry_run'] );
		$post_id = (int) ( $input['post_id'] ?? 0 );
		if ( ! \ET_Core_PageResource::can_write_to_filesystem() ) {
			throw new Refusal( 'WordPress cannot write to Divi\'s cache folder (wp-content/et-cache), so there is nothing it could clear. Ask whoever runs the server to check the owner of that folder.' );
		}
		$wait = $post_id > 0 ? 0 : (int) get_transient( self::CLEARED ) + self::PAUSE - time();
		if ( $wait > 0 ) {
			throw new Refusal( sprintf( 'The CSS of the whole site was cleared a moment ago. Try again in %d seconds, or send post_id for one page.', $wait ) );
		}
		if ( ! $dry_run ) {
			if ( 0 === $post_id ) {
				set_transient( self::CLEARED, time(), self::PAUSE );
			}
			\ET_Core_PageResource::remove_static_resources( $post_id > 0 ? $post_id : 'all', 'all' );
		}
		return array(
			'dry_run' => $dry_run,
			'saved'   => ! $dry_run,
			'cleared' => $post_id > 0 ? 'page' : 'site',
		);
	}
}
