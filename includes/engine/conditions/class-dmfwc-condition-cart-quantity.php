<?php
/**
 * Condition: total cart item quantity compared against a threshold.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart-quantity numeric condition. Reads the live cart contents count.
 */
final class DMFWC_Condition_Cart_Quantity extends DMFWC_Abstract_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'cart-quantity';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$conditions ): void {
		$operator = $form_data[ $slug . '_discount_conditions_cart_quantity_operator' ][ $key ] ?? '';
		$value    = $form_data[ $slug . '_discount_conditions_cart_quantity_value' ][ $key ] ?? '';

		if ( empty( $operator ) || '' === $value ) {
			return;
		}

		$conditions['cart-quantity'] = [
			'operator' => $operator,
			'value'    => $value,
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		$value         = $condition_values['value'] ?? '';
		$operator      = $condition_values['operator'] ?? '';
		$cart_quantity = $context->cart_quantity ?? self::count_items( $context->cart );

		return DMFWC_Numeric_Comparator::compare( (float) $cart_quantity, (string) $operator, (float) $value );
	}

	/**
	 * Counts the items the customer chose to buy, free gift lines left out.
	 *
	 * @param WC_Cart|null $cart Cart to read; falls back to the global cart.
	 * @return int The total quantity.
	 */
	public static function count_items( $cart = null ): int {
		$cart_quantity = 0;

		foreach ( DMFWC_Discount_Context::purchased_cart_items( $cart ) as $ci ) {
			$cart_quantity += (int) $ci['quantity'];
		}

		return $cart_quantity;
	}
}
