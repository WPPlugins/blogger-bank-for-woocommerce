<?php
/**
 * Plugin bootstrap and the addresses of Blogger Bank.
 *
 * @package BloggerBankForWooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin up once WooCommerce is loaded.
 */
class BBWC_Plugin {

	/**
	 * Hook everything. WooCommerce is required (Requires Plugins header); without it the plugin stays idle.
	 */
	public static function init() {
		load_plugin_textdomain( 'blogger-bank-for-woocommerce', false, dirname( plugin_basename( BBWC_FILE ) ) . '/languages' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		BBWC_Rest::init();

		if ( is_admin() ) {
			BBWC_Admin::init();
		}
	}

	/**
	 * Blogger Bank web app, where the brand cabinet lives. A site may override it with the
	 * BLOGGER_BANK_APP_URL constant (test environments).
	 *
	 * @return string
	 */
	public static function app_url() {
		$url = defined( 'BLOGGER_BANK_APP_URL' ) ? BLOGGER_BANK_APP_URL : 'https://blogger-bank.com';
		return untrailingslashit( (string) apply_filters( 'bbwc_app_url', $url ) );
	}

	/**
	 * Blogger Bank API. A site may override it with the BLOGGER_BANK_API_URL constant (test environments).
	 *
	 * @return string
	 */
	public static function api_url() {
		$url = defined( 'BLOGGER_BANK_API_URL' ) ? BLOGGER_BANK_API_URL : 'https://api.blogger-bank.com';
		return untrailingslashit( (string) apply_filters( 'bbwc_api_url', $url ) );
	}

	/**
	 * Language of the Blogger Bank pages we open: Polish for a Polish admin, English otherwise.
	 *
	 * @return string
	 */
	public static function app_locale() {
		$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
		return 0 === strpos( $locale, 'pl' ) ? 'pl' : 'en';
	}

	/**
	 * A Blogger Bank page in the brand cabinet.
	 *
	 * @param string $path  Path after the locale, starting with a slash.
	 * @param array  $query Query arguments.
	 * @return string
	 */
	public static function app_page( $path, $query = array() ) {
		$query = array_merge(
			$query,
			array(
				'utm_source'   => 'woocommerce',
				'utm_medium'   => 'plugin',
				'utm_campaign' => 'shop_app',
			)
		);
		return add_query_arg( array_map( 'rawurlencode', $query ), self::app_url() . '/' . self::app_locale() . $path );
	}
}
