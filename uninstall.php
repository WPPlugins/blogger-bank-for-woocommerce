<?php
/**
 * Deleting the plugin removes everything it stored and Blogger Bank's API keys.
 *
 * @package BloggerBankForWooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

delete_option( 'bbwc_connected_at' );

// The keys are normally gone already: deactivation deletes them. This covers a plugin removed by hand.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce's own key table has no API to delete keys by description.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->prefix}woocommerce_api_keys WHERE description LIKE %s",
		$wpdb->esc_like( 'Blogger Bank - API (' ) . '%'
	)
);
