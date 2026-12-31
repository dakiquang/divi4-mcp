<?php
/**
 * Removes the remembered changes of site-wide styles from every site.
 *
 * @package Divi4_MCP
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $divi4_mcp_site ) {
		delete_blog_option( $divi4_mcp_site, 'divi4_mcp_site_changes' );
	}
} else {
	delete_option( 'divi4_mcp_site_changes' );
}
