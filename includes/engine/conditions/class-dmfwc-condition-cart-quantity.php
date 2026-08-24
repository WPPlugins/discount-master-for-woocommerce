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
		$cart_quantity = 0;

		foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $ci ) {
			$cart_quantity += (int) $ci['quantity'];
		}

		return DMFWC_Numeric_Comparator::compare( (float) $cart_quantity, (string) $operator, (float) $value );
	}
}
