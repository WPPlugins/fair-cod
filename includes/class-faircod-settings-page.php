<?php
/**
 * WooCommerce > Settings > Fair COD tab.
 *
 * @package FairCOD
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings page.
 */
class FairCOD_Settings_Page extends WC_Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'fair_cod';
		$this->label = __( 'Fair COD', 'fair-cod' );
		parent::__construct();
	}

	/**
	 * Shipping method choices: each zone's method plus "any" of each type.
	 *
	 * @return array
	 */
	private function shipping_choices() {
		$choices = array();
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return $choices;
		}
		foreach ( WC()->shipping()->get_shipping_methods() as $method ) {
			/* translators: %s: shipping method name, e.g. Flat rate */
			$choices[ $method->id ] = sprintf( __( 'Any "%s"', 'fair-cod' ), $method->get_method_title() );
		}
		$zones   = WC_Shipping_Zones::get_zones();
		$zones[] = array( 'zone_id' => 0 );
		foreach ( $zones as $z ) {
			$zone = new WC_Shipping_Zone( $z['zone_id'] );
			foreach ( $zone->get_shipping_methods() as $instance ) {
				$choices[ $instance->id . ':' . $instance->get_instance_id() ] = $zone->get_zone_name() . ' – ' . $instance->get_title();
			}
		}
		return $choices;
	}

	/**
	 * Product category choices.
	 *
	 * @return array
	 */
	private function category_choices() {
		$choices = array();
		$terms   = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$choices[ $term->term_id ] = $term->name;
			}
		}
		return $choices;
	}

	/**
	 * Shipping class choices.
	 *
	 * @return array
	 */
	private function class_choices() {
		$choices = array();
		foreach ( WC()->shipping()->get_shipping_classes() as $class ) {
			$choices[ $class->term_id ] = $class->name;
		}
		return $choices;
	}

	/**
	 * Settings fields.
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		$d        = FairCOD_Settings::defaults();
		$currency = get_woocommerce_currency_symbol();
		$gw_url   = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=cod' );

		return array(
			array(
				'title' => __( 'Cash on delivery fee', 'fair-cod' ),
				'type'  => 'title',
				/* translators: %s: link to the cash on delivery payment settings */
				'desc'  => sprintf( __( 'These rules apply to WooCommerce\'s built-in Cash on delivery method. Make sure it is turned on in <a href="%s">Payments</a>.', 'fair-cod' ), esc_url( $gw_url ) ),
				'id'    => 'faircod_fee',
			),
			array(
				'title'   => __( 'Charge a fee', 'fair-cod' ),
				'desc'    => __( 'Add a fee when the customer picks cash on delivery', 'fair-cod' ),
				'id'      => 'faircod_fee_enabled',
				'type'    => 'checkbox',
				'default' => $d['fee_enabled'],
			),
			array(
				'title'   => __( 'Fee type', 'fair-cod' ),
				'id'      => 'faircod_fee_type',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => $d['fee_type'],
				'options' => array(
					'fixed'   => __( 'Fixed amount', 'fair-cod' ),
					'percent' => __( 'Percentage of the order (items + shipping)', 'fair-cod' ),
				),
			),
			array(
				'title'       => __( 'Fee amount', 'fair-cod' ),
				'desc'        => __( 'A number, e.g. 2.50 for a fixed fee or 3 for 3%.', 'fair-cod' ),
				'desc_tip'    => true,
				'id'          => 'faircod_fee_amount',
				'type'        => 'text',
				'placeholder' => '0',
				'default'     => $d['fee_amount'],
			),
			array(
				/* translators: %s: currency symbol */
				'title'    => sprintf( __( 'Minimum fee (%s)', 'fair-cod' ), $currency ),
				'desc'     => __( 'Optional. Useful with a percentage fee.', 'fair-cod' ),
				'desc_tip' => true,
				'id'       => 'faircod_fee_min',
				'type'     => 'text',
				'default'  => $d['fee_min'],
			),
			array(
				/* translators: %s: currency symbol */
				'title'    => sprintf( __( 'Maximum fee (%s)', 'fair-cod' ), $currency ),
				'desc'     => __( 'Optional. Useful with a percentage fee.', 'fair-cod' ),
				'desc_tip' => true,
				'id'       => 'faircod_fee_max',
				'type'     => 'text',
				'default'  => $d['fee_max'],
			),
			array(
				/* translators: %s: currency symbol */
				'title'    => sprintf( __( 'No fee for orders from (%s)', 'fair-cod' ), $currency ),
				'desc'     => __( 'Optional. Orders at or above this amount pay no fee.', 'fair-cod' ),
				'desc_tip' => true,
				'id'       => 'faircod_fee_free_above',
				'type'     => 'text',
				'default'  => $d['fee_free_above'],
			),
			array(
				'title'   => __( 'Fee label', 'fair-cod' ),
				'desc'    => __( 'Shown to the customer in the order totals.', 'fair-cod' ),
				'desc_tip' => true,
				'id'      => 'faircod_fee_label',
				'type'    => 'text',
				'default' => $d['fee_label'],
			),
			array(
				'title'   => __( 'Taxable', 'fair-cod' ),
				'desc'    => __( 'Charge tax on the fee', 'fair-cod' ),
				'id'      => 'faircod_fee_taxable',
				'type'    => 'checkbox',
				'default' => $d['fee_taxable'],
			),
			array(
				'title'   => __( 'Fee tax class', 'fair-cod' ),
				'id'      => 'faircod_fee_tax_class',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => $d['fee_tax_class'],
				'options' => wc_get_product_tax_class_options(),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'faircod_fee',
			),

			array(
				'title' => __( 'When to offer cash on delivery', 'fair-cod' ),
				'type'  => 'title',
				'desc'  => __( 'Cash on delivery is hidden at checkout unless every rule below passes. Leave a rule empty to skip it.', 'fair-cod' ),
				'id'    => 'faircod_rules',
			),
			array(
				/* translators: %s: currency symbol */
				'title'    => sprintf( __( 'Minimum order (%s)', 'fair-cod' ), $currency ),
				'desc'     => __( 'Items + shipping, with tax, before the fee.', 'fair-cod' ),
				'desc_tip' => true,
				'id'       => 'faircod_min_total',
				'type'     => 'text',
				'default'  => $d['min_total'],
			),
			array(
				/* translators: %s: currency symbol */
				'title'    => sprintf( __( 'Maximum order (%s)', 'fair-cod' ), $currency ),
				'desc'     => __( 'Large orders are a common cash on delivery risk.', 'fair-cod' ),
				'desc_tip' => true,
				'id'       => 'faircod_max_total',
				'type'     => 'text',
				'default'  => $d['max_total'],
			),
			array(
				'title'   => __( 'Countries', 'fair-cod' ),
				'id'      => 'faircod_countries_mode',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => $d['countries_mode'],
				'options' => array(
					'all'    => __( 'All countries', 'fair-cod' ),
					'only'   => __( 'Only the countries below', 'fair-cod' ),
					'except' => __( 'All except the countries below', 'fair-cod' ),
				),
			),
			array(
				'title'   => __( 'Country list', 'fair-cod' ),
				'id'      => 'faircod_countries',
				'type'    => 'multi_select_countries',
				'default' => $d['countries'],
			),
			array(
				'title'   => __( 'Postcodes', 'fair-cod' ),
				'id'      => 'faircod_postcodes_mode',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => $d['postcodes_mode'],
				'options' => array(
					'off'    => __( 'Don\'t check postcodes', 'fair-cod' ),
					'only'   => __( 'Only the postcodes below', 'fair-cod' ),
					'except' => __( 'All except the postcodes below', 'fair-cod' ),
				),
			),
			array(
				'title'       => __( 'Postcode list', 'fair-cod' ),
				'desc'        => __( 'One per line. Use * as a wildcard (R3T*) and ... for number ranges (10000...19999).', 'fair-cod' ),
				'id'          => 'faircod_postcodes',
				'type'        => 'textarea',
				'css'         => 'min-height:100px;',
				'default'     => $d['postcodes'],
			),
			array(
				'title'    => __( 'Shipping methods', 'fair-cod' ),
				'desc'     => __( 'Only offer cash on delivery with these shipping methods. Leave empty for all.', 'fair-cod' ),
				'desc_tip' => true,
				'id'       => 'faircod_shipping_methods',
				'type'     => 'multiselect',
				'class'    => 'wc-enhanced-select',
				'options'  => $this->shipping_choices(),
				'default'  => $d['shipping_methods'],
			),
			array(
				'title'    => __( 'Blocked categories', 'fair-cod' ),
				'desc'     => __( 'Hide cash on delivery if the cart has a product in any of these categories (sub-categories included).', 'fair-cod' ),
				'desc_tip' => true,
				'id'       => 'faircod_blocked_categories',
				'type'     => 'multiselect',
				'class'    => 'wc-enhanced-select',
				'options'  => $this->category_choices(),
				'default'  => $d['blocked_categories'],
			),
			array(
				'title'    => __( 'Blocked shipping classes', 'fair-cod' ),
				'desc'     => __( 'Hide cash on delivery if the cart has a product in any of these shipping classes.', 'fair-cod' ),
				'desc_tip' => true,
				'id'       => 'faircod_blocked_classes',
				'type'     => 'multiselect',
				'class'    => 'wc-enhanced-select',
				'options'  => $this->class_choices(),
				'default'  => $d['blocked_classes'],
			),
			array(
				'title'   => __( 'Virtual-only carts', 'fair-cod' ),
				'desc'    => __( 'Hide cash on delivery when nothing in the cart is shipped', 'fair-cod' ),
				'id'      => 'faircod_block_virtual',
				'type'    => 'checkbox',
				'default' => $d['block_virtual'],
			),
			array(
				'title'   => __( 'Guests', 'fair-cod' ),
				'desc'    => __( 'Offer cash on delivery to customers who are not logged in', 'fair-cod' ),
				'id'      => 'faircod_allow_guests',
				'type'    => 'checkbox',
				'default' => $d['allow_guests'],
			),
			array(
				'title'    => __( 'Customer roles', 'fair-cod' ),
				'desc'     => __( 'Logged-in customers need one of these roles. Leave empty for all.', 'fair-cod' ),
				'desc_tip' => true,
				'id'       => 'faircod_roles',
				'type'     => 'multiselect',
				'class'    => 'wc-enhanced-select',
				'options'  => wp_roles()->get_names(),
				'default'  => $d['roles'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'faircod_rules',
			),

			array(
				'title' => __( 'Troubleshooting', 'fair-cod' ),
				'type'  => 'title',
				'id'    => 'faircod_debug',
			),
			array(
				'title'   => __( 'Decision log', 'fair-cod' ),
				/* translators: %s: link to WooCommerce logs */
				'desc'    => sprintf( __( 'Log why cash on delivery was shown or hidden. View in <a href="%s">Status &gt; Logs</a> (source: fair-cod).', 'fair-cod' ), esc_url( admin_url( 'admin.php?page=wc-status&tab=logs' ) ) ),
				'id'      => 'faircod_debug_log',
				'type'    => 'checkbox',
				'default' => $d['debug_log'],
			),
			array(
				'type' => 'sectionend',
				'id'   => 'faircod_debug',
			),
		);
	}
}
