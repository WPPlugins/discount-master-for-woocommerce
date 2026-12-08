<?php
/**
 * Condition: cart subtotal compared against a threshold.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart-subtotal numeric condition. Identical behaviour in product and cart scope.
 */
final class DMFWC_Condition_Cart_Subtotal extends DMFWC_Abstract_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'cart-subtotal';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$conditions ): void {
		$operator = $form_data[ $slug . '_discount_conditions_cart_subtotal_operator' ][ $key ] ?? '';
		$value    = $form_data[ $slug . '_discount_conditions_cart_subtotal_value' ][ $key ] ?? '';

		if ( empty( $operator ) || '' === $value ) {
			return;
		}

		$conditions['cart-subtotal'] = [
			'operator' => $operator,
			'value'    => $value,
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		$value    = $condition_values['value'] ?? '';
		$operator = $condition_values['operator'] ?? '';

		if ( $context->cart_subtotal > 0 ) {
			$cart_subtotal = $context->cart_subtotal;
		} else {
			$cart_subtotal = WC()->cart->get_subtotal();

			if ( empty( $cart_subtotal ) ) {
				$cart_subtotal = 0;

				foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $ci ) {
					$cart_subtotal += $ci['data']->get_price() * $ci['quantity'];
				}
			}
		}

		return DMFWC_Numeric_Comparator::compare( (float) $cart_subtotal, (string) $operator, (float) $value );
	}
}
