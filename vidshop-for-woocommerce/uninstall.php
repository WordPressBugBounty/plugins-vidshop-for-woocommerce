<?php
/**
 * Uninstall VidShop for WooCommerce: videos, feeds and settings are kept as before; the cloud token and the shared opt-in record are removed.
 *
 * @package vidshop-for-woocommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Removes the shared opt-in options only when no other WPCreatix plugin still bundles the client.
require __DIR__ . '/lib/bridge-client/uninstall.php';

/**
 * Remove the cloud access token and its caches from the current site.
 *
 * @return void
 */
function vsfw_uninstall_cloud_connection() {
	delete_option( 'vsfw_cloud_connection' );
	delete_transient( 'vsfw_cloud_usage' );
	delete_transient( 'vsfw_cloud_gen_options' );
}

// The token is stored per site, so every site of a network is cleaned.
if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $vsfw_site_id ) {
		switch_to_blog( $vsfw_site_id );
		vsfw_uninstall_cloud_connection();
		restore_current_blog();
	}
} else {
	vsfw_uninstall_cloud_connection();
}

// Leftover dismissal flag from the ended 2026 sale notice.
delete_metadata( 'user', 0, 'vsfw_bf26_notice_dismissed', '', true );
