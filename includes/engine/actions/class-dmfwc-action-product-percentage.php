<?php
/**
 * Action: percentage off a product's price.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subtracts a percentage from the item's current price. 'all' beats a
 * per-product entry (first-match), matching the legacy cascade.
 */
final class DMFWC_Action_Product_Percentage extends DMFWC_Abstract_Action implements DMFWC_Product_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'product-percentage';
	}

	/**
	 * {@inheritDoc}
	 */
	public function group(): string {
		return 'product';
	}

	/**
	 * {@inheritDoc}
	 */
	public function priority(): int {
		return 20;
	}

	/**
	 * {@inheritDoc}
	 */
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
		$amount      = $form_data[ $slug . '_discount_actions_amount' ][ $key ] ?? '';
		$target_keys = $this->read_target_keys( $key, $form_data, $slug );

		if ( '' === $amount || empty( $target_keys ) ) {
			return;
		}

		$action_slug = $this->slug();

		if ( ! isset( $actions[ $action_slug ] ) ) {
			$actions[ $action_slug ] = [];
		}

		foreach ( $target_keys as $entry_key ) {
			$actions[ $action_slug ][ $entry_key ] = [
				'amount' => (float) $amount,
			];
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float {
		$entry = $this->scope_for_item( $action_data, $context );

		if ( null === $entry || ! isset( $entry['amount'] ) ) {
			return null;
		}

		$price = $context->current_price;

		return max( 0, $price - ( $price * $entry['amount'] / 100 ) );
	}
}
