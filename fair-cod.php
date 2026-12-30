<?php
/**
 * Plugin Name:       Fair COD – Cash on Delivery Fees and Rules for WooCommerce
 * Description:       Add a cash on delivery fee and choose exactly when cash on delivery is offered: by order total, country, postcode, shipping method, product category, shipping class and customer role. Works with the classic and block checkout.
 * Version:           0.1.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            North Lit Studios
 * Author URI:        https://profiles.wordpress.org/northlitstudios/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       fair-cod
 * WC requires at least: 8.0
 * WC tested up to:   11.4
 *
 * @package FairCOD
 */

defined( 'ABSPATH' ) || exit;

define( 'FAIRCOD_VERSION', '0.1.1' );
define( 'FAIRCOD_FILE', __FILE__ );
define( 'FAIRCOD_DIR', plugin_dir_path( __FILE__ ) );
define( 'FAIRCOD_URL', plugin_dir_url( __FILE__ ) );

// Tell WooCommerce we support HPOS and the block checkout.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', FAIRCOD_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', FAIRCOD_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once FAIRCOD_DIR . 'includes/class-faircod-settings.php';
		require_once FAIRCOD_DIR . 'includes/class-faircod-rules.php';
		require_once FAIRCOD_DIR . 'includes/class-faircod-plugin.php';
		FairCOD_Plugin::instance();
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$url = admin_url( 'admin.php?page=wc-settings&tab=fair_cod' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'fair-cod' ) . '</a>' );
		return $links;
	}
);
