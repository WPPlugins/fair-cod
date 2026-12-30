<?php
/**
 * Pure rule checks. Takes a context and the settings, returns a decision.
 * Kept free of WordPress calls so it can be unit tested on its own.
 *
 * @package FairCOD
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rule engine.
 */
class FairCOD_Rules {

	/**
	 * Decide if cash on delivery is offered.
	 *
	 * Context keys: total (float), country, postcode, shipping_methods (string[]),
	 * category_ids (int[]), shipping_class_ids (int[]), all_virtual (bool),
	 * is_guest (bool), roles (string[]).
	 *
	 * @param array $ctx Checkout context.
	 * @param array $s   Settings (see FairCOD_Settings::defaults()).
	 * @return array { allowed: bool, reason: string }
	 */
	public static function check( array $ctx, array $s ) {
		$total = isset( $ctx['total'] ) ? (float) $ctx['total'] : 0.0;

		if ( '' !== $s['min_total'] && null !== $s['min_total'] && $total < (float) $s['min_total'] ) {
			return self::no( 'order total below minimum' );
		}
		if ( '' !== $s['max_total'] && null !== $s['max_total'] && $total > (float) $s['max_total'] ) {
			return self::no( 'order total above maximum' );
		}

		$country   = isset( $ctx['country'] ) ? strtoupper( (string) $ctx['country'] ) : '';
		$countries = array_map( 'strtoupper', (array) $s['countries'] );
		if ( 'only' === $s['countries_mode'] && $countries && ! in_array( $country, $countries, true ) ) {
			return self::no( 'country not in allowed list' );
		}
		if ( 'except' === $s['countries_mode'] && in_array( $country, $countries, true ) ) {
			return self::no( 'country is blocked' );
		}

		if ( 'off' !== $s['postcodes_mode'] && '' !== trim( (string) $s['postcodes'] ) ) {
			$match = self::postcode_matches( isset( $ctx['postcode'] ) ? (string) $ctx['postcode'] : '', (string) $s['postcodes'] );
			if ( 'only' === $s['postcodes_mode'] && ! $match ) {
				return self::no( 'postcode not in allowed list' );
			}
			if ( 'except' === $s['postcodes_mode'] && $match ) {
				return self::no( 'postcode is blocked' );
			}
		}

		$allowed_methods = array_filter( (array) $s['shipping_methods'] );
		if ( $allowed_methods ) {
			$chosen = isset( $ctx['shipping_methods'] ) ? (array) $ctx['shipping_methods'] : array();
			if ( ! $chosen && empty( $ctx['all_virtual'] ) ) {
				return self::no( 'no shipping method chosen yet' );
			}
			foreach ( $chosen as $rate_id ) {
				if ( ! self::shipping_method_allowed( (string) $rate_id, $allowed_methods ) ) {
					return self::no( 'shipping method not allowed: ' . $rate_id );
				}
			}
		}

		$blocked_cats = array_map( 'intval', (array) $s['blocked_categories'] );
		if ( $blocked_cats && array_intersect( $blocked_cats, array_map( 'intval', (array) ( isset( $ctx['category_ids'] ) ? $ctx['category_ids'] : array() ) ) ) ) {
			return self::no( 'cart has a product in a blocked category' );
		}

		$blocked_classes = array_map( 'intval', (array) $s['blocked_classes'] );
		if ( $blocked_classes && array_intersect( $blocked_classes, array_map( 'intval', (array) ( isset( $ctx['shipping_class_ids'] ) ? $ctx['shipping_class_ids'] : array() ) ) ) ) {
			return self::no( 'cart has a product in a blocked shipping class' );
		}

		if ( 'yes' === $s['block_virtual'] && ! empty( $ctx['all_virtual'] ) ) {
			return self::no( 'cart has only virtual products' );
		}

		if ( ! empty( $ctx['is_guest'] ) ) {
			if ( 'yes' !== $s['allow_guests'] ) {
				return self::no( 'guests cannot use cash on delivery' );
			}
		} else {
			$roles = array_filter( (array) $s['roles'] );
			if ( $roles && ! array_intersect( $roles, (array) ( isset( $ctx['roles'] ) ? $ctx['roles'] : array() ) ) ) {
				return self::no( 'customer role not allowed' );
			}
		}

		return array(
			'allowed' => true,
			'reason'  => 'all rules passed',
		);
	}

	/**
	 * Work out the fee for a given base amount.
	 *
	 * @param float $base Cart amount the percentage applies to.
	 * @param array $s    Settings.
	 * @return float Fee, 0 when none.
	 */
	public static function fee( $base, array $s ) {
		if ( 'yes' !== $s['fee_enabled'] || '' === (string) $s['fee_amount'] ) {
			return 0.0;
		}
		$base = (float) $base;
		if ( '' !== (string) $s['fee_free_above'] && $base >= (float) $s['fee_free_above'] ) {
			return 0.0;
		}
		$amount = (float) $s['fee_amount'];
		$fee    = 'percent' === $s['fee_type'] ? $base * $amount / 100 : $amount;
		if ( '' !== (string) $s['fee_min'] ) {
			$fee = max( $fee, (float) $s['fee_min'] );
		}
		if ( '' !== (string) $s['fee_max'] ) {
			$fee = min( $fee, (float) $s['fee_max'] );
		}
		return max( 0.0, round( $fee, 2 ) );
	}

	/**
	 * Check a postcode against a list. One pattern per line or comma.
	 * Supports exact codes, * wildcards (e.g. "SW1*") and numeric ranges ("10000...19999").
	 *
	 * @param string $postcode Customer postcode.
	 * @param string $list     Patterns.
	 * @return bool
	 */
	public static function postcode_matches( $postcode, $list ) {
		$pc = self::clean_postcode( $postcode );
		if ( '' === $pc ) {
			return false;
		}
		$patterns = preg_split( '/[\r\n,]+/', (string) $list );
		foreach ( $patterns as $raw ) {
			$p = self::clean_postcode( $raw );
			if ( '' === $p ) {
				continue;
			}
			if ( false !== strpos( $p, '...' ) ) {
				list( $lo, $hi ) = array_map( 'trim', explode( '...', $p, 2 ) );
				if ( is_numeric( $lo ) && is_numeric( $hi ) && is_numeric( $pc ) && (float) $pc >= (float) $lo && (float) $pc <= (float) $hi ) {
					return true;
				}
				continue;
			}
			if ( false !== strpos( $p, '*' ) ) {
				$regex = '/^' . str_replace( '\*', '.*', preg_quote( $p, '/' ) ) . '$/';
				if ( preg_match( $regex, $pc ) ) {
					return true;
				}
				continue;
			}
			if ( $p === $pc ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Uppercase and strip spaces and dashes (but keep "..." for ranges).
	 *
	 * @param string $pc Postcode.
	 * @return string
	 */
	public static function clean_postcode( $pc ) {
		$pc = strtoupper( trim( (string) $pc ) );
		$pc = preg_replace( '/[\s\-]+/', '', $pc );
		return (string) $pc;
	}

	/**
	 * A rate id like "flat_rate:3" is allowed if the list has "flat_rate:3" or "flat_rate".
	 *
	 * @param string $rate_id Chosen rate id.
	 * @param array  $allowed Allowed ids.
	 * @return bool
	 */
	public static function shipping_method_allowed( $rate_id, array $allowed ) {
		if ( in_array( $rate_id, $allowed, true ) ) {
			return true;
		}
		$parts = explode( ':', $rate_id );
		return in_array( $parts[0], $allowed, true );
	}

	/**
	 * Build a "no" decision.
	 *
	 * @param string $reason Why.
	 * @return array
	 */
	private static function no( $reason ) {
		return array(
			'allowed' => false,
			'reason'  => $reason,
		);
	}
}
