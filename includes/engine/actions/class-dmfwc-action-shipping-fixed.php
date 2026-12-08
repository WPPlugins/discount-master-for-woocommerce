<?php
/**
 * Action: Fixed amount off the shipping cost.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fixed amount off the shipping cost. DMFWC_Public applies it to the shipping package rates.
 */
final class DMFWC_Action_Shipping_Fixed extends DMFWC_Abstract_Shipping_Amount_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'shipping-fixed';
	}
}
