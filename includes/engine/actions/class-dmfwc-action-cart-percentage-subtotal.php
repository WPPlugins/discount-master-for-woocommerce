<?php
/**
 * Action: Percentage off the cart subtotal.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Percentage off the cart subtotal. Stores one amount; DMFWC_Public applies it to the cart totals.
 */
final class DMFWC_Action_Cart_Percentage_Subtotal extends DMFWC_Abstract_Cart_Amount_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'cart-percentage-subtotal';
	}
}
