<?php
/**
 * Base class for the cart-level amount actions.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A cart action stores a single amount against its own slug.
 *
 * The four cart actions differ only in which total they reduce and whether the amount is read
 * as a percentage or a currency figure, and both of those questions are answered where the
 * totals are calculated rather than here. Applying them needs the whole cart, so unlike the
 * product actions they implement no apply step: DMFWC_Public reduces the totals once, after the
 * per-item cascade has run.
 */
abstract class DMFWC_Abstract_Cart_Amount_Action extends DMFWC_Abstract_Action {

	/**
	 * {@inheritDoc}
	 */
	public function group(): string {
		return 'cart';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
		$amount = $form_data[ $slug . '_discount_actions_amount' ][ $key ] ?? '';

		if ( '' === $amount ) {
			return;
		}

		$actions[ $this->slug() ] = (float) $amount;
	}
}
