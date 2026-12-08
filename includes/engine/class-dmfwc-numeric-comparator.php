<?php
/**
 * Pure numeric comparison used by the numeric cart conditions.
 *
 * Extracted from DMFWC_Public::compare_numeric(), which now delegates here, as do PRO's
 * numeric condition handlers - one set of operator semantics rather than three copies that
 * could disagree about what "equals" means.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Evaluates a numeric comparison from an operator string.
 */
final class DMFWC_Numeric_Comparator {

	/**
	 * How close two amounts must be to count as equal.
	 *
	 * `equals` and `not_equals` compared floats with === / !== until 2026-08-19. Every value on
	 * the left of these comparisons is a running sum - a cart subtotal, a line total, an order
	 * total - so a cart that ought to be exactly 100.00 routinely arrives as 99.999999999999986
	 * and "equals 100" never matched. Set an order of magnitude finer than the four decimal
	 * places WooCommerce allows, so no two distinct amounts a store can express collide.
	 */
	private const EPSILON = 0.00001;

	/**
	 * @param float  $actual   The actual value (e.g. cart subtotal).
	 * @param string $operator One of equals, not_equals, greater_than,
	 *                         greater_than_or_equal_to, less_than, less_than_or_equal_to.
	 * @param float  $expected The threshold value.
	 *
	 * @return bool Result of the comparison; false for an unknown operator.
	 */
	public static function compare( float $actual, string $operator, float $expected ): bool {
		switch ( $operator ) {
			case 'equals':
				return abs( $actual - $expected ) < self::EPSILON;
			case 'not_equals':
				return abs( $actual - $expected ) >= self::EPSILON;
			case 'greater_than':
				return $actual > $expected;
			case 'greater_than_or_equal_to':
				return $actual >= $expected;
			case 'less_than':
				return $actual < $expected;
			case 'less_than_or_equal_to':
				return $actual <= $expected;
			default:
				return false;
		}
	}
}
