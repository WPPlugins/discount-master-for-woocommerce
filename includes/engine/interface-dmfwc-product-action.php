<?php
/**
 * Contract for a product-level discount action that mutates a cart item's price.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A product-level action. The engine iterates product actions in priority order
 * and takes the first non-null price returned ("first match wins"), reproducing
 * the current if/elseif cascade in DMFWC_Public::apply_product_discount().
 */
interface DMFWC_Product_Action extends DMFWC_Action_Type {

	/**
	 * Cascade order. Lower values are evaluated first.
	 *
	 * @return int
	 */
	public function priority(): int;

	/**
	 * Computes the new per-item price for the given cart item, or null if this
	 * action does not fire for the item.
	 *
	 * @param array              $action_data The stored config for this action.
	 * @param DMFWC_Item_Context $context     The cart item being evaluated.
	 *
	 * @return float|null New per-item price, or null when the action does not apply.
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float;
}
