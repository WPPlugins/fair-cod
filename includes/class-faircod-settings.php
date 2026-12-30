<?php
/**
 * Reads the plugin settings with safe defaults.
 *
 * @package FairCOD
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings helper.
 */
class FairCOD_Settings {

	/**
	 * Default values for every option.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'fee_enabled'         => 'yes',
			'fee_type'            => 'fixed',
			'fee_amount'          => '',
			'fee_min'             => '',
			'fee_max'             => '',
			'fee_label'           => __( 'Cash on delivery fee', 'fair-cod' ),
			'fee_taxable'         => 'no',
			'fee_tax_class'       => '',
			'fee_free_above'      => '',
			'min_total'           => '',
			'max_total'           => '',
			'countries_mode'      => 'all',
			'countries'           => array(),
			'postcodes_mode'      => 'off',
			'postcodes'           => '',
			'shipping_methods'    => array(),
			'blocked_categories'  => array(),
			'blocked_classes'     => array(),
			'block_virtual'       => 'no',
			'roles'               => array(),
			'allow_guests'        => 'yes',
			'debug_log'           => 'no',
		);
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key Setting key without prefix.
	 * @return mixed
	 */
	public static function get( $key ) {
		$defaults = self::defaults();
		$default  = isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
		$value    = get_option( 'faircod_' . $key, $default );
		if ( is_array( $default ) && ! is_array( $value ) ) {
			$value = '' === $value ? array() : (array) $value;
		}
		return $value;
	}

	/**
	 * Get a setting as a float, or null when empty.
	 *
	 * @param string $key Setting key.
	 * @return float|null
	 */
	public static function number( $key ) {
		$value = self::get( $key );
		if ( '' === $value || null === $value ) {
			return null;
		}
		return (float) wc_format_decimal( $value );
	}

	/**
	 * Whether a yes/no setting is on.
	 *
	 * @param string $key Setting key.
	 * @return bool
	 */
	public static function on( $key ) {
		return 'yes' === self::get( $key );
	}
}
