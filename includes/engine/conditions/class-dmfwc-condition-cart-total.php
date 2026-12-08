<?php
/**
 * Condition: cart total compared against a threshold.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cart-total numeric condition.
 *
 * The fall-back computation (used only when no pre-computed total is supplied)
 * differs by scope, reproducing the original DMFWC_Public behaviour exactly:
 * product scope sums price × quantity; cart scope sums line_total + line_tax and
 * then subtracts shipping. Shipping scope takes the cart branch, because a rule
 * comparing the cart total must not count the shipping charge it is about to
 * discount.
 */
final class DMFWC_Condition_Cart_Total extends DMFWC_Abstract_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'cart-total';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$conditions ): void {
		$operator = $form_data[ $slug . '_discount_conditions_cart_total_operator' ][ $key ] ?? '';
		$value    = $form_data[ $slug . '_discount_conditions_cart_total_value' ][ $key ] ?? '';

		if ( empty( $operator ) || '' === $value ) {
			return;
		}

		$conditions['cart-total'] = [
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

		if ( $context->cart_total > 0 ) {
			$cart_total = $context->cart_total;
		} elseif ( ! $context->is_product_scope() ) {
			$cart_total = WC()->cart->get_total( 'edit' );

			if ( empty( $cart_total ) ) {
				$cart_total = 0.0;

				foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $ci ) {
					$cart_total += (float) $ci['line_total'] + (float) $ci['line_tax'];
				}
			}

			$shipping_total = WC()->cart->get_shipping_total();

			if ( $shipping_total > 0 ) {
				$cart_total -= $shipping_total;
			}
		} else {
			$cart_total = WC()->cart->get_total( 'edit' );

			if ( empty( $cart_total ) ) {
				$cart_total = 0.0;

				foreach ( DMFWC_Discount_Context::purchased_cart_items( $context->cart ) as $ci ) {
					$cart_total += (float) $ci['data']->get_price() * (int) $ci['quantity'];
				}
			}
		}

		return DMFWC_Numeric_Comparator::compare( (float) $cart_total, (string) $operator, (float) $value );
	}
}
