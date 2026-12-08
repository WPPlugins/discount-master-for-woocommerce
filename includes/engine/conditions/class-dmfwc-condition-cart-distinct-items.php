<?php
/**
 * Condition: number of distinct products in the cart compared against a threshold.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart-distinct-items numeric condition. Counts distinct product IDs (not units).
 */
final class DMFWC_Condition_Cart_Distinct_Items extends DMFWC_Abstract_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'cart-distinct-items';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$conditions ): void {
		$operator = $form_data[ $slug . '_discount_conditions_cart_distinct_items_operator' ][ $key ] ?? '';
		$value    = $form_data[ $slug . '_discount_conditions_cart_distinct_items_value' ][ $key ] ?? '';

		if ( empty( $operator ) || '' === $value ) {
			return;
		}

		$conditions['cart-distinct-items'] = [
			'operator' => $operator,
			'value'    => $value,
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		$value          = $condition_values['value'] ?? '';
		$operator       = $condition_values['operator'] ?? '';
		$distinct_count = count( array_unique( wp_list_pluck( DMFWC_Discount_Context::purchased_cart_items( $context->cart ), 'product_id' ) ) );

		return DMFWC_Numeric_Comparator::compare( (float) $distinct_count, (string) $operator, (float) $value );
	}
}
