<?php
/**
 * Action: free shipping.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Waives the shipping cost. Stores the method IDs the waiver is limited to; an empty list means
 * every method, which is why the row is stored even when it names none.
 */
final class DMFWC_Action_Free_Shipping extends DMFWC_Abstract_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'free-shipping';
	}

	/**
	 * {@inheritDoc}
	 */
	public function group(): string {
		return 'shipping';
	}

	/**
	 * Free shipping carries no amount field.
	 *
	 * @return bool
	 */
	public function requires_amount(): bool {
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
		$actions['free-shipping'] = $this->read_shipping_methods( $key, $form_data, $slug );
	}
}
