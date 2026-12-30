<?php
/**
 * Remove settings when the plugin is deleted.
 *
 * @package FairCOD
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$faircod_keys = array(
	'fee_enabled', 'fee_type', 'fee_amount', 'fee_min', 'fee_max', 'fee_label', 'fee_taxable', 'fee_tax_class',
	'fee_free_above', 'min_total', 'max_total', 'countries_mode', 'countries', 'postcodes_mode', 'postcodes',
	'shipping_methods', 'blocked_categories', 'blocked_classes', 'block_virtual', 'roles', 'allow_guests', 'debug_log',
);
foreach ( $faircod_keys as $faircod_key ) {
	delete_option( 'faircod_' . $faircod_key );
}
