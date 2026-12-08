<?php
/**
 * Base class for the shipping-cost amount actions.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A shipping amount action stores an amount plus the methods it is limited to.
 *
 * An empty method list means every method. Applying the reduction needs the shipping packages,
 * so like the cart actions these carry no apply step.
 */
abstract class DMFWC_Abstract_Shipping_Amount_Action extends DMFWC_Abstract_Action {

	/**
	 * {@inheritDoc}
	 */
	public function group(): string {
		return 'shipping';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
		$amount = isset( $form_data[ $slug . '_discount_actions_amount' ][ $key ] ) ? (float) $form_data[ $slug . '_discount_actions_amount' ][ $key ] : 0;

		if ( empty( $amount ) ) {
			return;
		}

		$actions[ $this->slug() ] = [
			'amount'           => $amount,
			'shipping_methods' => $this->read_shipping_methods( $key, $form_data, $slug ),
		];
	}
}
