<?php
/**
 * Action: Fixed amount off the cart total.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fixed amount off the cart total. Stores one amount; DMFWC_Public applies it to the cart totals.
 */
final class DMFWC_Action_Cart_Fixed_Total extends DMFWC_Abstract_Cart_Amount_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'cart-fixed-total';
	}
}
