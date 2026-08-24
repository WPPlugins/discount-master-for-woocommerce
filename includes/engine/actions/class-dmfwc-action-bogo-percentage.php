<?php
/**
 * Action: buy X, get 1 at % off (BOGO percentage).
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/actions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Distributes a percentage discount across the "free" units and averages it over
 * the whole line quantity to an effective per-unit price. Transcribed verbatim
 * from the legacy cascade.
 */
final class DMFWC_Action_Bogo_Percentage extends DMFWC_Abstract_Action implements DMFWC_Product_Action {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'bogo-percentage';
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
		return 30;
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float {
		$rows = $action_data['all'] ?? $action_data[ $context->product_id ] ?? null;

		if ( null === $rows ) {
			return null;
		}

		return self::compute_effective_price( $rows, $context );
	}

	/**
	 * Computes the blended per-unit price for a list of BOGO tier rows.
	 *
	 * Picks the highest qualifying tier (see `select_row()`), discounts one unit per bundle -
	 * or every bundle when the discount is set to repeat - and averages the saving over the
	 * whole line quantity. Shared by both the single-tier (`bogo-percentage`) and multi-tier
	 * (`bogo-tiered`) handlers so the math and the repeat behaviour have one source of truth.
	 *
	 * @param array             $rows    List of rows, each with `amount` + `bogo_quantity`.
	 * @param DMFWC_Item_Context $context The item context (quantity, price, repeat flag).
	 *
	 * @return float|null The effective per-unit price, or null when no tier qualifies.
	 */
	public static function compute_effective_price( array $rows, DMFWC_Item_Context $context ): ?float {
		$best = self::select_row( $rows, (int) $context->quantity );

		if ( null === $best ) {
			return null;
		}

		$bogo_quantity       = (int) $best['bogo_quantity'];
		$group_size          = $bogo_quantity + 1;
		$bundles             = (int) floor( $context->quantity / $group_size );
		$free_count          = $context->bogo_repeat ? $bundles : 1;
		$discount_percentage = $best['amount'];
		$full_count          = $context->quantity - $free_count;
		$effective_price     = ( ( $full_count * $context->current_price ) + ( $free_count * $context->current_price * ( 1 - $discount_percentage / 100 ) ) ) / $context->quantity;

		return max( 0, $effective_price );
	}

	/**
	 * Selects the applicable BOGO row for a given line quantity.
	 *
	 * "Buy N, get 1" is treated as a bundle of N + 1 units: a line qualifies only when it holds
	 * at least one full bundle. Among the qualifying rows the one with the largest `bogo_quantity`
	 * (the highest tier reached) wins. Shared with the label helper so the displayed tier always
	 * matches the tier that priced the line.
	 *
	 * @param array $rows     List of BOGO rows, each with `amount` + `bogo_quantity`.
	 * @param int   $quantity The cart-line quantity to match against.
	 *
	 * @return array|null The winning row (with `bogo_quantity` normalized) or null when none qualify.
	 */
	public static function select_row( array $rows, int $quantity ): ?array {
		$best = null;

		foreach ( $rows as $bogo_data ) {
			if ( ! isset( $bogo_data['bogo_quantity'] ) ) {
				continue;
			}

			$bogo_qty   = max( 1, (int) $bogo_data['bogo_quantity'] );
			$group_size = $bogo_qty + 1;

			if ( (int) floor( $quantity / $group_size ) >= 1 ) {
				if ( null === $best || $bogo_qty > (int) $best['bogo_quantity'] ) {
					$best                  = $bogo_data;
					$best['bogo_quantity'] = $bogo_qty;
				}
			}
		}

		return $best;
	}
}