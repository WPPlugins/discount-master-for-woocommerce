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
 * Applies a quantity-tiered BOGO discount: the admin defines several "Buy N, get 1 at Y off"
 * tiers and the highest tier the line qualifies for wins. Each tier carries its own type, so
 * one rule can mix "get 1 at 20% off" with "get 1 at $5 off". Reuses
 * DMFWC_Action_Bogo_Percentage::compute_effective_price() so the tier picking, bundle math,
 * and "repeat" behaviour stay identical to the single-tier action.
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
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
		$tier_qty_raw    = $form_data[ $slug . '_discount_actions_bogo_tier_qty' ][ $key ] ?? [];
		$tier_amount_raw = $form_data[ $slug . '_discount_actions_bogo_tier_amount' ][ $key ] ?? [];
		$tier_type_raw   = $form_data[ $slug . '_discount_actions_bogo_tier_type' ][ $key ] ?? [];
		$target_keys     = $this->read_target_keys( $key, $form_data, $slug );

		if ( empty( $target_keys ) ) {
			return;
		}

		$tier_qty    = is_array( $tier_qty_raw ) ? $tier_qty_raw : [];
		$tier_amount = is_array( $tier_amount_raw ) ? $tier_amount_raw : [];
		$tier_type   = is_array( $tier_type_raw ) ? $tier_type_raw : [];

		$tiers = [];

		foreach ( $tier_qty as $t => $qty ) {
			if ( '' === $qty || ! isset( $tier_amount[ $t ] ) || '' === $tier_amount[ $t ] ) {
				continue;
			}

			$tiers[] = [
				'bogo_quantity' => max( 1, absint( $qty ) ),
				'type'          => self::normalize_tier_type( $tier_type[ $t ] ?? '' ),
				'amount'        => (float) $tier_amount[ $t ],
			];
		}

		if ( empty( $tiers ) ) {
			return;
		}

		usort(
			$tiers,
			static function ( array $a, array $b ): int {
				return $a['bogo_quantity'] <=> $b['bogo_quantity'];
			}
		);

		if ( ! isset( $actions['bogo-tiered'] ) ) {
			$actions['bogo-tiered'] = [];
		}

		foreach ( $target_keys as $entry_key ) {
			$actions['bogo-tiered'][ $entry_key ] = [
				'tiers' => $tiers,
			];
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float {
		$scope = $this->scope_for_item( $action_data, $context );

		if ( null === $scope || empty( $scope['tiers'] ) || ! is_array( $scope['tiers'] ) ) {
			return null;
		}

		return DMFWC_Action_Bogo_Percentage::compute_effective_price( $scope['tiers'], $context );
	}

	/**
	 * Reads a submitted tier type down to one of the two values the pricing math understands.
	 *
	 * Only an explicit `fixed` gives a fixed amount; everything else - an empty string, a tier
	 * saved before the field existed, a value that arrives mangled - is percentage. Deliberately
	 * not a pass-through with a fall-through branch at apply time: an unrecognised type would
	 * then price the line at full price and the rule would look broken rather than wrong.
	 *
	 * @param mixed $raw The submitted value.
	 *
	 * @return string Either `fixed` or `percentage`.
	 */
	public static function normalize_tier_type( $raw ): string {
		return ( 'fixed' === sanitize_key( (string) $raw ) ) ? 'fixed' : 'percentage';
	}
}
