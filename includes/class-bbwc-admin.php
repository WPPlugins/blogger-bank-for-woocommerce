<?php
/**
 * Admin screens: the Blogger Bank page under Marketing and the "Promote with creators" product action.
 *
 * @package BloggerBankForWooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything the shop owner sees in wp-admin.
 */
class BBWC_Admin {

	const PAGE_SLUG = 'blogger-bank';

	/**
	 * Hook the admin screens.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_page' ), 60 );
		add_action( 'admin_post_bbwc_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'product_row_action' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( BBWC_FILE ), array( __CLASS__, 'plugin_action_links' ) );
	}

	/**
	 * Marketing → Blogger Bank.
	 */
	public static function register_page() {
		add_submenu_page(
			'woocommerce-marketing',
			__( 'Blogger Bank', 'blogger-bank-for-woocommerce' ),
			__( 'Blogger Bank', 'blogger-bank-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * URL of our admin page.
	 *
	 * @param array $args Extra query arguments.
	 * @return string
	 */
	public static function page_url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE_SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Where "Connect" sends the owner: the Blogger Bank page that signs them in (or creates the brand account),
	 * then sends them to this shop's WooCommerce "Approve access" page and back here.
	 *
	 * @return string
	 */
	public static function connect_url() {
		return BBWC_Plugin::app_page(
			'/embed/connect',
			array(
				'platform' => 'woocommerce',
				'shop'     => home_url(),
				'return'   => self::page_url(),
			)
		);
	}

	/**
	 * Styles for our page only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public static function enqueue_styles( $hook_suffix ) {
		if ( false === strpos( (string) $hook_suffix, self::PAGE_SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'bbwc-admin', BBWC_URL . 'assets/admin.css', array(), BBWC_VERSION );
	}

	/**
	 * Marketing → Blogger Bank.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only flags WooCommerce and our own redirect add to the URL.
		$returned_from_wc = isset( $_GET['success'] ) ? sanitize_key( wp_unslash( $_GET['success'] ) ) : '';
		$disconnected     = isset( $_GET['bbwc_disconnected'] );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$connected = BBWC_Connection::is_connected();
		?>
		<div class="wrap bbwc">
			<h1><?php esc_html_e( 'Blogger Bank', 'blogger-bank-for-woocommerce' ); ?></h1>

			<?php if ( '1' === $returned_from_wc && $connected ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Your shop is connected to Blogger Bank.', 'blogger-bank-for-woocommerce' ); ?></p></div>
			<?php elseif ( '1' === $returned_from_wc ) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'Access was approved, but Blogger Bank could not read your shop yet. Refresh this page in a minute; if it stays like this, connect again.', 'blogger-bank-for-woocommerce' ); ?></p></div>
			<?php elseif ( '0' === $returned_from_wc ) : ?>
				<div class="notice notice-warning"><p><?php esc_html_e( 'Access was not approved, so the shop is not connected.', 'blogger-bank-for-woocommerce' ); ?></p></div>
			<?php endif; ?>
			<?php if ( $disconnected ) : ?>
				<div class="notice notice-info"><p><?php esc_html_e( 'The shop is disconnected. Blogger Bank no longer has access to it.', 'blogger-bank-for-woocommerce' ); ?></p></div>
			<?php endif; ?>

			<div class="bbwc-card">
				<?php if ( $connected ) : ?>
					<p class="bbwc-status bbwc-status--on">
						<?php
						printf(
							/* translators: %s: date the shop was connected */
							esc_html__( 'Connected since %s', 'blogger-bank-for-woocommerce' ),
							esc_html( wp_date( get_option( 'date_format' ), BBWC_Connection::connected_at() ) )
						);
						?>
					</p>
					<h2><?php esc_html_e( 'Promote your products with creators', 'blogger-bank-for-woocommerce' ); ?></h2>
					<p><?php esc_html_e( 'Pick a product, and Blogger Bank turns it into a campaign brief. Creators apply, you choose who promotes it, and you pay only for accepted work.', 'blogger-bank-for-woocommerce' ); ?></p>
					<p>
						<a class="button button-primary button-hero" href="<?php echo esc_url( BBWC_Plugin::app_page( '/embed/products' ) ); ?>" target="_blank" rel="noopener">
							<?php esc_html_e( 'Choose a product', 'blogger-bank-for-woocommerce' ); ?>
						</a>
						<a class="button button-hero" href="<?php echo esc_url( BBWC_Plugin::app_page( '/embed' ) ); ?>" target="_blank" rel="noopener">
							<?php esc_html_e( 'Open Blogger Bank', 'blogger-bank-for-woocommerce' ); ?>
						</a>
					</p>
					<p class="description"><?php esc_html_e( 'Tip: in Products, hover over a product and click "Promote with creators".', 'blogger-bank-for-woocommerce' ); ?></p>
				<?php else : ?>
					<h2><?php esc_html_e( 'Find creators for your products', 'blogger-bank-for-woocommerce' ); ?></h2>
					<ul class="bbwc-steps">
						<li><?php esc_html_e( 'Connect the shop: sign in to Blogger Bank or create a free brand account, then approve read-only access to your products.', 'blogger-bank-for-woocommerce' ); ?></li>
						<li><?php esc_html_e( 'Pick a product: its name, description, photos and link fill the campaign brief for you.', 'blogger-bank-for-woocommerce' ); ?></li>
						<li><?php esc_html_e( 'Choose creators from the ones who apply, and pay only for accepted work.', 'blogger-bank-for-woocommerce' ); ?></li>
					</ul>
					<p>
						<a class="button button-primary button-hero" href="<?php echo esc_url( self::connect_url() ); ?>">
							<?php esc_html_e( 'Connect to Blogger Bank', 'blogger-bank-for-woocommerce' ); ?>
						</a>
					</p>
					<p class="description">
						<?php esc_html_e( 'WooCommerce will ask you to approve a read-only key and list everything such a key could read. This plugin limits the Blogger Bank key to products and basic shop details: it cannot read orders or customers and cannot change anything in your shop.', 'blogger-bank-for-woocommerce' ); ?>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( $connected ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bbwc-disconnect">
					<input type="hidden" name="action" value="bbwc_disconnect" />
					<?php wp_nonce_field( 'bbwc_disconnect' ); ?>
					<button type="submit" class="button-link button-link-delete" onclick="return confirm('<?php echo esc_js( __( 'Disconnect the shop? Blogger Bank will lose access to your products. Campaigns already published stay in your Blogger Bank account.', 'blogger-bank-for-woocommerce' ) ); ?>');">
						<?php esc_html_e( 'Disconnect the shop', 'blogger-bank-for-woocommerce' ); ?>
					</button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Disconnect form handler.
	 */
	public static function handle_disconnect() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'blogger-bank-for-woocommerce' ), 403 );
		}
		check_admin_referer( 'bbwc_disconnect' );

		BBWC_Connection::disconnect();

		wp_safe_redirect( self::page_url( array( 'bbwc_disconnected' => '1' ) ) );
		exit;
	}

	/**
	 * Products list: "Promote with creators" under each published product.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    The product post.
	 * @return array
	 */
	public static function product_row_action( $actions, $post ) {
		if ( 'product' !== $post->post_type || 'publish' !== $post->post_status ) {
			return $actions;
		}
		static $connected = null;
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return $actions;
		}
		if ( null === $connected ) {
			$connected = BBWC_Connection::is_connected();
		}
		if ( ! $connected ) {
			return $actions;
		}

		$actions['bbwc_promote'] = sprintf(
			'<a href="%s" target="_blank" rel="noopener">%s</a>',
			esc_url( BBWC_Plugin::app_page( '/embed/products', array( 'product' => (string) $post->ID ) ) ),
			esc_html__( 'Promote with creators', 'blogger-bank-for-woocommerce' )
		);

		return $actions;
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array $links Plugin action links.
	 * @return array
	 */
	public static function plugin_action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( self::page_url() ), esc_html__( 'Settings', 'blogger-bank-for-woocommerce' ) )
		);
		return $links;
	}
}
