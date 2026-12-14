<?php
/**
 * The one REST endpoint Blogger Bank reads: the shop's basic details.
 *
 * The namespace starts with "wc-", so WooCommerce authenticates it with the API key the shop owner approved for
 * Blogger Bank (WC_REST_Authentication lets third-party "wc-" namespaces use its keys).
 *
 * @package BloggerBankForWooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * GET /wp-json/wc-bloggerbank/v1/site
 */
class BBWC_Rest {

	const NAMESPACE_V1 = 'wc-bloggerbank/v1';

	/**
	 * What a Blogger Bank key may read. WooCommerce's "read" scope covers orders, customers, coupons and reports
	 * too; the plugin narrows our key down to products and the shop's currency.
	 */
	const ALLOWED_ROUTES = array(
		'#^/wc/v3/products/?$#',
		'#^/wc/v3/products/\\d+/?$#',
		'#^/wc/v3/settings/general/woocommerce_currency/?$#',
		'#^/wc-bloggerbank/v1/site/?$#',
	);

	/**
	 * Register the route and the key limit.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_filter( 'rest_pre_dispatch', array( __CLASS__, 'limit_blogger_bank_key' ), 10, 3 );
	}

	/**
	 * Refuse any request made with a Blogger Bank key outside ALLOWED_ROUTES, and anything but GET.
	 *
	 * @param mixed           $result  Response to short-circuit with, or null.
	 * @param WP_REST_Server  $server  REST server.
	 * @param WP_REST_Request $request The request.
	 * @return mixed
	 */
	public static function limit_blogger_bank_key( $result, $server, $request ) {
		if ( null !== $result ) {
			return $result;
		}

		if ( ! self::uses_blogger_bank_key() ) {
			return $result;
		}

		if ( 'GET' === $request->get_method() ) {
			foreach ( self::ALLOWED_ROUTES as $pattern ) {
				if ( preg_match( $pattern, $request->get_route() ) ) {
					return $result;
				}
			}
		}

		return new WP_Error(
			'bbwc_key_limited',
			__( 'The Blogger Bank key may only read products.', 'blogger-bank-for-woocommerce' ),
			array( 'status' => 403 )
		);
	}

	/**
	 * Whether any consumer key in the request belongs to Blogger Bank.
	 *
	 * Every place WooCommerce may take a key from is checked, not only the first one found: WooCommerce prefers
	 * some of them over others, and a decoy key in one place must not hide a Blogger Bank key in another.
	 *
	 * @return bool
	 */
	private static function uses_blogger_bank_key() {
		foreach ( self::request_consumer_keys() as $consumer_key ) {
			if ( self::is_blogger_bank_key( $consumer_key ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Every WooCommerce consumer key in the request, from the places WooCommerce reads keys from: the query string
	 * and form body (Basic auth over https, OAuth 1.0a over http), HTTP Basic auth, and the Authorization header.
	 *
	 * @return string[]
	 */
	private static function request_consumer_keys() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only lookup of the API key, sanitized below; WooCommerce reads the same values.
		$candidates = array(
			isset( $_GET['consumer_key'] ) ? wp_unslash( $_GET['consumer_key'] ) : '',
			isset( $_GET['oauth_consumer_key'] ) ? wp_unslash( $_GET['oauth_consumer_key'] ) : '',
			isset( $_POST['consumer_key'] ) ? wp_unslash( $_POST['consumer_key'] ) : '',
			isset( $_POST['oauth_consumer_key'] ) ? wp_unslash( $_POST['oauth_consumer_key'] ) : '',
			isset( $_SERVER['PHP_AUTH_USER'] ) ? wp_unslash( $_SERVER['PHP_AUTH_USER'] ) : '',
			self::authorization_header_key(),
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$keys = array();
		foreach ( $candidates as $candidate ) {
			$candidate = sanitize_text_field( is_string( $candidate ) ? $candidate : '' );
			if ( 0 === strpos( $candidate, 'ck_' ) ) {
				$keys[] = $candidate;
			}
		}
		return array_unique( $keys );
	}

	/**
	 * The consumer key in the Authorization header: the user of "Basic", or oauth_consumer_key of "OAuth".
	 *
	 * @return string
	 */
	private static function authorization_header_key() {
		$header = '';
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Parsed below, never output.
		if ( ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) ) {
			$header = wp_unslash( $_SERVER['HTTP_AUTHORIZATION'] );
		} elseif ( ! empty( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			$header = wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] );
		} elseif ( function_exists( 'getallheaders' ) ) {
			foreach ( (array) getallheaders() as $name => $value ) {
				if ( 'authorization' === strtolower( (string) $name ) ) {
					$header = $value;
				}
			}
		}
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$header = trim( is_string( $header ) ? $header : '' );

		if ( 0 === stripos( $header, 'Basic ' ) ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- HTTP Basic credentials are base64 by definition.
			$credentials = base64_decode( substr( $header, 6 ), true );
			return false === $credentials ? '' : (string) strtok( $credentials, ':' );
		}

		if ( preg_match( '/oauth_consumer_key="?([^",]*)/i', $header, $match ) ) {
			return rawurldecode( $match[1] );
		}

		return '';
	}

	/**
	 * Whether the consumer key belongs to a key WooCommerce created for Blogger Bank.
	 *
	 * @param string $consumer_key Consumer key from the request.
	 * @return bool
	 */
	private static function is_blogger_bank_key( $consumer_key ) {
		global $wpdb;

		if ( ! function_exists( 'wc_api_hash' ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- WooCommerce's key table; WooCommerce looks keys up the same way.
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT key_id FROM {$wpdb->prefix}woocommerce_api_keys WHERE consumer_key = %s AND description LIKE %s",
				wc_api_hash( $consumer_key ),
				$wpdb->esc_like( BBWC_Connection::KEY_DESCRIPTION_PREFIX ) . '%'
			)
		);
	}

	/**
	 * Register GET /site.
	 */
	public static function register_routes() {
		register_rest_route(
			self::NAMESPACE_V1,
			'/site',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_site' ),
				'permission_callback' => array( __CLASS__, 'can_read' ),
			)
		);
	}

	/**
	 * Only a key (or a signed-in user) that may manage WooCommerce.
	 *
	 * @return bool
	 */
	public static function can_read() {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * The shop's details Blogger Bank shows in the account. Reading them marks the shop as connected.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_site() {
		BBWC_Connection::mark_connected();

		return rest_ensure_response(
			array(
				'home_url'       => home_url(),
				'name'           => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'admin_email'    => get_option( 'admin_email' ),
				'locale'         => get_locale(),
				'currency'       => get_woocommerce_currency(),
				'plugin_version' => BBWC_VERSION,
				'wc_version'     => defined( 'WC_VERSION' ) ? WC_VERSION : '',
			)
		);
	}
}
