<?php
/**
 * The shop's connection to Blogger Bank: its state, and disconnecting.
 *
 * Connecting happens through WooCommerce's own "Approve access" page (wc-auth): Blogger Bank receives a read-only
 * REST API key and reads the shop's details through BBWC_Rest. This class only keeps what the plugin needs to
 * show, and on disconnect deletes the key so Blogger Bank loses access at once.
 *
 * @package BloggerBankForWooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Connection state stored in WordPress options.
 */
class BBWC_Connection {

	const OPTION_CONNECTED_AT = 'bbwc_connected_at';

	/**
	 * Description prefix WooCommerce gives the keys it creates for our app ("Blogger Bank - API (date)").
	 */
	const KEY_DESCRIPTION_PREFIX = 'Blogger Bank - API (';

	/**
	 * Whether Blogger Bank has read the shop with a working key.
	 *
	 * @return bool
	 */
	public static function is_connected() {
		return (bool) get_option( self::OPTION_CONNECTED_AT ) && self::count_keys() > 0;
	}

	/**
	 * When Blogger Bank first read the shop with its key, as a Unix timestamp, or 0.
	 *
	 * @return int
	 */
	public static function connected_at() {
		return (int) get_option( self::OPTION_CONNECTED_AT, 0 );
	}

	/**
	 * Called when Blogger Bank reads the shop's details with its key.
	 */
	public static function mark_connected() {
		if ( ! get_option( self::OPTION_CONNECTED_AT ) ) {
			update_option( self::OPTION_CONNECTED_AT, time(), false );
		}
	}

	/**
	 * Delete Blogger Bank's API keys and tell Blogger Bank the shop is gone.
	 */
	public static function disconnect() {
		self::delete_keys();
		delete_option( self::OPTION_CONNECTED_AT );
		self::notify_disconnected();
	}

	/**
	 * Deactivating the plugin disconnects the shop: Blogger Bank keeps no access to a shop without the plugin.
	 */
	public static function on_deactivation() {
		if ( self::count_keys() > 0 || get_option( self::OPTION_CONNECTED_AT ) ) {
			self::disconnect();
		}
	}

	/**
	 * Number of WooCommerce API keys created for Blogger Bank.
	 *
	 * @return int
	 */
	public static function count_keys() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce keeps API keys in its own table with no API to list them.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_api_keys WHERE description LIKE %s",
				$wpdb->esc_like( self::KEY_DESCRIPTION_PREFIX ) . '%'
			)
		);
	}

	/**
	 * Delete every WooCommerce API key created for Blogger Bank.
	 */
	public static function delete_keys() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Same table as above; WooCommerce deletes keys the same way.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}woocommerce_api_keys WHERE description LIKE %s",
				$wpdb->esc_like( self::KEY_DESCRIPTION_PREFIX ) . '%'
			)
		);
	}

	/**
	 * Tell Blogger Bank the shop disconnected. Blogger Bank checks it by trying its key, so this carries no secret;
	 * it only makes the shop disappear from the Blogger Bank account right away instead of on the next failed read.
	 */
	public static function notify_disconnected() {
		wp_remote_post(
			BBWC_Plugin::api_url() . '/connector/v1/woocommerce/appstore/',
			array(
				'timeout'  => 5,
				'blocking' => false,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode(
					array(
						'action'   => 'uninstall',
						'shop_url' => home_url(),
					)
				),
			)
		);
	}
}
