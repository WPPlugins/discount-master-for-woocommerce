<?php
/**
 * Action: tiered buy X, get 1 at % off (BOGO tiered).
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies a quantity-tiered BOGO percentage discount: the admin defines several
 * "Buy N, get 1 at Y% off" tiers and the highest tier the line qualifies for wins.
 * Reuses DMFWC_Action_Bogo_Percentage::compute_effective_price() so the tier picking,
 * bundle math, and "repeat" behaviour stay identical to the single-tier action.
 */
final class DMFWC_Action_Bogo_Tiered extends DMFWC_Abstract_Action implements DMFWC_Product_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'bogo-tiered';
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
		return 35;
	}

	/**
	 * The amount lives per tier, not in the shared amount field.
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
		$scope = $action_data['all'] ?? $action_data[ $context->product_id ] ?? null;

		if ( null === $scope || empty( $scope['tiers'] ) || ! is_array( $scope['tiers'] ) ) {
			return null;
		}

		return DMFWC_Action_Bogo_Percentage::compute_effective_price( $scope['tiers'], $context );
	}
}
