<?php
/**
 * Action: fixed amount off a product's price.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subtracts a fixed amount from the item's current price. 'all' beats a
 * per-product entry (first-match), matching the legacy cascade.
 */
final class DMFWC_Action_Product_Fixed extends DMFWC_Abstract_Action implements DMFWC_Product_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'product-fixed';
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
		return 10;
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float {
		if ( isset( $action_data['all'] ) ) {
			return max( 0, $context->current_price - $action_data['all']['amount'] );
		}

		if ( isset( $action_data[ $context->product_id ] ) ) {
			return max( 0, $context->current_price - $action_data[ $context->product_id ]['amount'] );
		}

		return null;
	}
}
