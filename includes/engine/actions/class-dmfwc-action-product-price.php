<?php
/**
 * Action: set a product's price to a fixed amount.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replaces the item's price with a fixed amount rather than reducing it, which is what a
 * wholesale or member price list needs - the same price whatever the product normally costs.
 *
 * The override is ignored when it is not below the price the item would otherwise carry. This
 * plugin discounts; a rule that raised a price would be reported as a saving everywhere the
 * amount is rendered, struck-through original included, and would raise the catalog price the
 * shopper sees on the archive. Priority 5 puts it ahead of every other product action, because
 * a set price is an answer, not an adjustment to combine with one.
 */
final class DMFWC_Action_Product_Price extends DMFWC_Abstract_Action implements DMFWC_Product_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'product-price';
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
		return 5;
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
				'amount' => max( 0.0, (float) $amount ),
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

		$price = max( 0.0, (float) $entry['amount'] );

		if ( $price >= $context->current_price ) {
			return null;
		}

		return $price;
	}
}
