<?php
/**
 * Plugin Name:       Divi 4 MCP
 * Plugin URI:        https://github.com/dakiquang/divi4-mcp
 * Description:       Extends Easy MCP AI with Divi 4 operations: new pages, sections and rows, replacing text and images, Library items, global colors, presets, Theme Builder templates, site design and undo.
 * Version:           0.3.1
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Requires Plugins:  easy-mcp-ai
 * Author:            Quang Dang
 * Author URI:        https://github.com/dakiquang
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       divi4-mcp
 *
 * @package Divi4_MCP
 */

namespace Divi4_MCP;

defined( 'ABSPATH' ) || exit;

const VERSION  = '0.3.1';
const CATEGORY = 'divi4-mcp';

foreach ( array( 'refusal', 'bridge', 'open-builders', 'ability', 'structure', 'layout-writer', 'opening-tag', 'page-abilities', 'library', 'library-abilities', 'site-styles', 'style-usage', 'style-abilities', 'attributes', 'stored-text', 'image-swap', 'replacement', 'replace-abilities', 'theme-builder', 'template-abilities', 'color-items', 'preset-items', 'template-items', 'library-items', 'setting-items', 'site-settings', 'site-changes', 'change-abilities', 'setting-abilities', 'dynamic-content', 'display-conditions', 'icons', 'dynamic-abilities', 'attribute-abilities', 'shared-styles', 'shared-style-abilities', 'page-css', 'fonts', 'global-elements', 'layout-transfer' ) as $divi4_mcp_file ) {
	require_once __DIR__ . '/includes/class-' . $divi4_mcp_file . '.php';
}
unset( $divi4_mcp_file );

add_action(
	'wp_abilities_api_categories_init',
	static function (): void {
		wp_register_ability_category(
			CATEGORY,
			array(
				'label'       => 'Divi 4',
				'description' => 'Builds Divi 4 pages, Library items, styles and Theme Builder templates.',
			)
		);
	}
);

add_action(
	'wp_abilities_api_init',
	static function (): void {
		if ( ! Bridge::divi4_active() ) {
			return;
		}
		Page_Abilities::register();
		Library_Abilities::register();
		Style_Abilities::register();
		Replace_Abilities::register();
		Template_Abilities::register();
		Setting_Abilities::register();
		Dynamic_Abilities::register();
		Attribute_Abilities::register();
		Shared_Style_Abilities::register();
		Page_Css::register();
		Fonts::register();
		Global_Elements::register();
		Layout_Transfer::register();
		Change_Abilities::register();
	}
);

Open_Builders::watch();

add_action(
	'admin_notices',
	static function (): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$problem = Bridge::site_problem();
		if ( null !== $problem ) {
			printf( '<div class="notice notice-warning"><p><strong>Divi 4 MCP:</strong> %s</p></div>', esc_html( $problem ) );
		}
	}
);
