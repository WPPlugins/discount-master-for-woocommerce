<?php
/**
 * Contract for a discount condition type (one implementation per condition slug).
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A discount condition type parses its admin form data and evaluates whether a
 * given cart/product context satisfies the condition.
 */
interface DMFWC_Condition_Type {

	/**
	 * The condition slug this handler is responsible for (e.g. 'cart-subtotal').
	 *
	 * @return string
	 */
	public function slug(): string;

	/**
	 * Whether this condition is a hard gate (e.g. start/end date) that short-circuits
	 * evaluation and bypasses the AND/OR reduction.
	 *
	 * @return bool
	 */
	public function is_hard_gate(): bool;

	/**
	 * Parses submitted admin form data for this condition into the processed
	 * conditions array. Mutates $conditions in place; a no-op skips the row.
	 *
	 * @param int|string $key        Index of the condition row being processed.
	 * @param array      $form_data  The full sanitized submitted form data.
	 * @param string     $slug       The condition slug (matches slug()).
	 * @param array      $conditions The processed conditions array to write into.
	 *
	 * @return void
	 */
	public function parse( $key, array $form_data, string $slug, array &$conditions ): void;

	/**
	 * Evaluates whether the given context satisfies this condition. Returning true
	 * by default defers evaluation to PRO (via filter) for parse-only condition types.
	 *
	 * @param mixed                  $condition_values The stored config for this condition.
	 * @param DMFWC_Discount_Context $context          The evaluation context.
	 *
	 * @return bool
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool;
}
