<?php
/**
 * Hooks into WooCommerce: hides cash on delivery when rules fail, adds the fee.
 *
 * @package FairCOD
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
class FairCOD_Plugin {

	const GATEWAY = 'cod';

	/**
	 * Single instance.
	 *
	 * @var FairCOD_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Decisions already logged this request.
	 *
	 * @var array
	 */
	private $logged = array();

	/**
	 * Get the instance.
	 *
	 * @return FairCOD_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register hooks.
	 */
	private function __construct() {
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_settings_page' ) );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_gateways' ), 50 );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'add_fee' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		add_action( 'woocommerce_blocks_loaded', array( $this, 'register_store_api_callback' ) );
		add_action( 'woocommerce_store_api_checkout_update_customer_from_request', array( $this, 'sync_checkout_payment_method' ), 10, 2 );
	}

	/**
	 * Add the settings tab.
	 *
	 * @param array $pages Settings pages.
	 * @return array
	 */
	public function add_settings_page( $pages ) {
		require_once FAIRCOD_DIR . 'includes/class-faircod-settings-page.php';
		$pages[] = new FairCOD_Settings_Page();
		return $pages;
	}

	/**
	 * All settings as an array for the rule engine.
	 *
	 * @return array
	 */
	public function settings() {
		$out = array();
		foreach ( array_keys( FairCOD_Settings::defaults() ) as $key ) {
			$out[ $key ] = FairCOD_Settings::get( $key );
		}
		foreach ( array( 'fee_amount', 'fee_min', 'fee_max', 'fee_free_above', 'min_total', 'max_total' ) as $key ) {
			$out[ $key ] = '' === (string) $out[ $key ] ? '' : (string) wc_format_decimal( $out[ $key ] );
		}
		return $out;
	}

	/**
	 * Should we act on this request? Not in wp-admin screens (except ajax).
	 *
	 * @return bool
	 */
	private function is_storefront() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}
		return function_exists( 'WC' ) && WC()->cart && WC()->session;
	}

	/**
	 * Cart amount before our fee: items + shipping, with their taxes.
	 *
	 * @param WC_Cart $cart Cart.
	 * @return float
	 */
	private function cart_base( $cart ) {
		return (float) $cart->get_cart_contents_total() + (float) $cart->get_cart_contents_tax()
			+ (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax();
	}

	/**
	 * Category ids for a product, including parent categories.
	 *
	 * @param WC_Product $product Product.
	 * @return int[]
	 */
	private function product_category_ids( $product ) {
		$id  = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$ids = wc_get_product_term_ids( $id, 'product_cat' );
		$all = $ids;
		foreach ( $ids as $term_id ) {
			$all = array_merge( $all, get_ancestors( $term_id, 'product_cat', 'taxonomy' ) );
		}
		return array_map( 'intval', array_unique( $all ) );
	}

	/**
	 * Customer part of the context.
	 *
	 * @param int $user_id User id, 0 for guest.
	 * @return array
	 */
	private function customer_context( $user_id ) {
		$user = $user_id ? get_userdata( $user_id ) : false;
		return array(
			'is_guest' => ! $user,
			'roles'    => $user ? (array) $user->roles : array(),
		);
	}

	/**
	 * Build the context from the current cart.
	 *
	 * @return array
	 */
	public function cart_context() {
		$cart     = WC()->cart;
		$customer = WC()->customer;
		$cats     = array();
		$classes  = array();
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['data'] ) || ! is_a( $item['data'], 'WC_Product' ) ) {
				continue;
			}
			$cats      = array_merge( $cats, $this->product_category_ids( $item['data'] ) );
			$classes[] = (int) $item['data']->get_shipping_class_id();
		}
		$needs_shipping = $cart->needs_shipping();
		$use_shipping   = $needs_shipping && $customer && $customer->get_shipping_country();
		$country        = $customer ? ( $use_shipping ? $customer->get_shipping_country() : $customer->get_billing_country() ) : '';
		$postcode       = $customer ? ( $use_shipping ? $customer->get_shipping_postcode() : $customer->get_billing_postcode() ) : '';

		return array_merge(
			array(
				'total'              => $this->cart_base( $cart ),
				'country'            => $country,
				'postcode'           => $postcode,
				'shipping_methods'   => $needs_shipping ? array_filter( (array) WC()->session->get( 'chosen_shipping_methods' ) ) : array(),
				'category_ids'       => array_unique( $cats ),
				'shipping_class_ids' => array_unique( array_filter( $classes ) ),
				'all_virtual'        => ! $needs_shipping,
			),
			$this->customer_context( get_current_user_id() )
		);
	}

	/**
	 * Build the context from an existing order (pay-for-order page).
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	public function order_context( $order ) {
		$cats     = array();
		$classes  = array();
		$virtual  = true;
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) {
				continue;
			}
			$cats      = array_merge( $cats, $this->product_category_ids( $product ) );
			$classes[] = (int) $product->get_shipping_class_id();
			if ( $product->needs_shipping() ) {
				$virtual = false;
			}
		}
		$methods = array();
		foreach ( $order->get_shipping_methods() as $ship ) {
			$methods[] = $ship->get_method_id() . ':' . $ship->get_instance_id();
		}
		$country  = $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country();
		$postcode = $order->get_shipping_country() ? $order->get_shipping_postcode() : $order->get_billing_postcode();

		return array_merge(
			array(
				'total'              => (float) $order->get_total(),
				'country'            => $country,
				'postcode'           => $postcode,
				'shipping_methods'   => $methods,
				'category_ids'       => array_unique( $cats ),
				'shipping_class_ids' => array_unique( array_filter( $classes ) ),
				'all_virtual'        => $virtual,
			),
			$this->customer_context( $order->get_customer_id() )
		);
	}

	/**
	 * Decide for the current request.
	 *
	 * @return array { allowed, reason }
	 */
	public function decide() {
		global $wp;
		$ctx = null;
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) && ! empty( $wp->query_vars['order-pay'] ) ) {
			$order = wc_get_order( absint( $wp->query_vars['order-pay'] ) );
			if ( $order ) {
				$ctx = $this->order_context( $order );
			}
		}
		if ( null === $ctx ) {
			$ctx = $this->cart_context();
		}
		$decision = FairCOD_Rules::check( $ctx, $this->settings() );

		/**
		 * Filter the decision so developers can add their own rules.
		 *
		 * @param array $decision { allowed: bool, reason: string }
		 * @param array $ctx      Checkout context.
		 */
		$decision = apply_filters( 'faircod_decision', $decision, $ctx );
		$this->log( $decision, $ctx );
		return $decision;
	}

	/**
	 * Remove cash on delivery when the rules say no.
	 *
	 * @param array $gateways Available gateways.
	 * @return array
	 */
	public function filter_gateways( $gateways ) {
		if ( ! isset( $gateways[ self::GATEWAY ] ) || ! $this->is_storefront() ) {
			return $gateways;
		}
		$decision = $this->decide();
		if ( ! $decision['allowed'] ) {
			unset( $gateways[ self::GATEWAY ] );
		}
		return $gateways;
	}

	/**
	 * Add the fee when cash on delivery is the chosen method.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public function add_fee( $cart ) {
		if ( ! $this->is_storefront() ) {
			return;
		}
		if ( self::GATEWAY !== WC()->session->get( 'chosen_payment_method' ) ) {
			return;
		}
		$gateways = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		if ( empty( $gateways[ self::GATEWAY ] ) || 'yes' !== $gateways[ self::GATEWAY ]->enabled ) {
			return;
		}
		$decision = $this->decide();
		if ( ! $decision['allowed'] ) {
			return;
		}
		$settings = $this->settings();
		$fee      = FairCOD_Rules::fee( $this->cart_base( $cart ), $settings );

		/**
		 * Filter the fee amount.
		 *
		 * @param float   $fee  Fee.
		 * @param WC_Cart $cart Cart.
		 */
		$fee = (float) apply_filters( 'faircod_fee_amount', $fee, $cart );
		if ( $fee <= 0 ) {
			return;
		}
		$label   = '' !== trim( (string) $settings['fee_label'] ) ? $settings['fee_label'] : __( 'Cash on delivery fee', 'fair-cod' );
		$taxable = 'yes' === $settings['fee_taxable'];
		$cart->add_fee( $label, $fee, $taxable, $taxable ? $settings['fee_tax_class'] : '' );
	}

	/**
	 * Load the small script that refreshes totals when the payment method changes.
	 */
	public function enqueue_scripts() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		wp_enqueue_script(
			'fair-cod-checkout',
			FAIRCOD_URL . 'assets/js/checkout.js',
			array( 'jquery', 'wp-data' ),
			FAIRCOD_VERSION,
			true
		);
	}

	/**
	 * Let the block checkout tell us which payment method is picked.
	 */
	public function register_store_api_callback() {
		if ( ! function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			return;
		}
		woocommerce_store_api_register_update_callback(
			array(
				'namespace' => 'fair-cod',
				'callback'  => function ( $data ) {
					$method = isset( $data['method'] ) ? sanitize_key( $data['method'] ) : '';
					if ( WC()->session ) {
						WC()->session->set( 'chosen_payment_method', $method );
					}
				},
			)
		);
	}

	/**
	 * Store API checkout: use the payment method being placed, not the last one the
	 * browser reported, so the fee is added for COD and never charged on other methods.
	 * Runs before WooCommerce recalculates the cart totals for the order.
	 *
	 * @param WC_Customer     $customer Customer.
	 * @param WP_REST_Request $request  Checkout request.
	 */
	public function sync_checkout_payment_method( $customer, $request ) {
		unset( $customer );
		if ( ! WC()->session || ! is_a( $request, 'WP_REST_Request' ) ) {
			return;
		}
		$method = sanitize_key( (string) $request->get_param( 'payment_method' ) );
		if ( '' !== $method ) {
			WC()->session->set( 'chosen_payment_method', $method );
		}
	}

	/**
	 * Write a line to WooCommerce > Status > Logs when debug is on.
	 *
	 * @param array $decision Decision.
	 * @param array $ctx      Context.
	 */
	private function log( $decision, $ctx ) {
		if ( ! FairCOD_Settings::on( 'debug_log' ) ) {
			return;
		}
		$key = md5( wp_json_encode( array( $decision, $ctx ) ) );
		if ( isset( $this->logged[ $key ] ) ) {
			return;
		}
		$this->logged[ $key ] = true;
		$line                 = sprintf(
			'COD %s: %s | total %s, country %s, postcode %s, shipping %s',
			$decision['allowed'] ? 'shown' : 'hidden',
			$decision['reason'],
			wc_format_decimal( $ctx['total'], 2 ),
			$ctx['country'] ? $ctx['country'] : '-',
			$ctx['postcode'] ? $ctx['postcode'] : '-',
			$ctx['shipping_methods'] ? implode( ',', $ctx['shipping_methods'] ) : '-'
		);
		wc_get_logger()->info( $line, array( 'source' => 'fair-cod' ) );
	}
}
