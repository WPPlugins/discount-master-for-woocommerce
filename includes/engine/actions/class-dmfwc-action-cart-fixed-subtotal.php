<?php
/**
 * Action: Fixed amount off the cart subtotal.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fixed amount off the cart subtotal. Stores one amount; DMFWC_Public applies it to the cart totals.
 */
final class DMFWC_Action_Cart_Fixed_Subtotal extends DMFWC_Abstract_Cart_Amount_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'cart-fixed-subtotal';
	}
}
