<?php
/**
 * Plugin Name:       Blogger Bank for WooCommerce
 * Description:       Turn your WooCommerce products into influencer campaigns on Blogger Bank: connect the shop, pick a product, and creators apply to promote it.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Blogger Bank
 * Author URI:        https://blogger-bank.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       blogger-bank-for-woocommerce
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package BloggerBankForWooCommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'BBWC_VERSION', '1.0.0' );
define( 'BBWC_FILE', __FILE__ );
define( 'BBWC_DIR', plugin_dir_path( __FILE__ ) );
define( 'BBWC_URL', plugin_dir_url( __FILE__ ) );

require_once BBWC_DIR . 'includes/class-bbwc-plugin.php';
require_once BBWC_DIR . 'includes/class-bbwc-connection.php';
require_once BBWC_DIR . 'includes/class-bbwc-rest.php';
require_once BBWC_DIR . 'includes/class-bbwc-admin.php';

// Declare compatibility with WooCommerce's order tables: the plugin never reads orders.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', BBWC_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', BBWC_FILE, true );
		}
	}
);

register_deactivation_hook( __FILE__, array( 'BBWC_Connection', 'on_deactivation' ) );

add_action( 'plugins_loaded', array( 'BBWC_Plugin', 'init' ) );
