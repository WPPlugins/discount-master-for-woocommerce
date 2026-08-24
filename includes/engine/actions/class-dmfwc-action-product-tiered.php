<?php
/**
 * Action: quantity-tiered product discount.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies the highest tier whose min_qty is met (tiers are pre-sorted ascending).
 * Transcribed verbatim from the legacy cascade, including the 'all'-before-id
 * precedence and the "unknown tier type keeps the current price" fall-through.
 */
final class DMFWC_Action_Product_Tiered extends DMFWC_Abstract_Action implements DMFWC_Product_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'product-tiered';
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
		return 50;
	}

	/**
	 * Tiered discounts carry their own per-tier amounts, not a single amount field.
	 *
	 * @return bool
	 */
	public function requires_amount(): bool {
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float {
		$tier_data = $action_data['all'] ?? $action_data[ $context->product_id ] ?? null;

		if ( null === $tier_data || empty( $tier_data['tiers'] ) ) {
			return null;
		}

		$applicable_tier = null;

		foreach ( $tier_data['tiers'] as $tier ) {
			if ( $context->quantity >= $tier['min_qty'] ) {
				$applicable_tier = $tier;
			} else {
				break;
			}
		}

		if ( null === $applicable_tier ) {
			return null;
		}

		if ( 'percentage' === $applicable_tier['type'] ) {
			return max( 0, $context->current_price - ( $context->current_price * $applicable_tier['amount'] / 100 ) );
		}

		if ( 'fixed' === $applicable_tier['type'] ) {
			return max( 0, $context->current_price - $applicable_tier['amount'] );
		}

		return $context->current_price;
	}
}
