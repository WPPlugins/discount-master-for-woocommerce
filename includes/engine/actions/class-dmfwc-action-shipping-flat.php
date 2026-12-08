<?php
/**
 * Action: charge a flat shipping rate.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replaces the cost of the matching shipping rates with a flat amount. DMFWC_Public applies it
 * to the package rates.
 *
 * parse() is its own rather than the shipping base class's because a flat rate of zero is a
 * real setting, and the base class reads an empty amount and a zero amount the same way. A rule
 * saved as "flat rate 0" would otherwise store nothing and quietly charge full price.
 */
final class DMFWC_Action_Shipping_Flat extends DMFWC_Abstract_Shipping_Amount_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'shipping-flat';
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
		$amount = $form_data[ $slug . '_discount_actions_amount' ][ $key ] ?? '';

		if ( '' === $amount ) {
			return;
		}

		$actions[ $this->slug() ] = [
			'amount'           => max( 0.0, (float) $amount ),
			'shipping_methods' => $this->read_shipping_methods( $key, $form_data, $slug ),
		];
	}
}
