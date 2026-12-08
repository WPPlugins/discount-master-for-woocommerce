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
	public function parse( $key, array $form_data, string $slug, array &$actions ): void {
		$amount        = $form_data[ $slug . '_discount_actions_amount' ][ $key ] ?? '';
		$bogo_quantity = $form_data[ $slug . '_discount_actions_bogo_quantity' ][ $key ] ?? 1;
		$target_keys   = $this->read_target_keys( $key, $form_data, $slug );

		if ( '' === $amount || empty( $target_keys ) ) {
			return;
		}

		if ( ! isset( $actions['bogo-percentage'] ) ) {
			$actions['bogo-percentage'] = [];
		}

		foreach ( $target_keys as $entry_key ) {
			$actions['bogo-percentage'][ $entry_key ][] = [
				'amount'        => (float) $amount,
				'bogo_quantity' => max( 1, intval( $bogo_quantity ) ),
			];
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply_to_item( array $action_data, DMFWC_Item_Context $context ): ?float {
		$rows = $this->scope_for_item( $action_data, $context );

		if ( ! is_array( $rows ) ) {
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
	 * A row's `type` decides what `amount` means: `percentage` takes that share off the
	 * discounted unit, `fixed` takes that many currency units off it. Only `bogo-tiered` writes
	 * the key - `bogo-percentage` and `bogo-free` have no type field and never will - so an
	 * absent value means percentage, which is what every row saved before the field existed is.
	 *
	 * @param array             $rows    List of rows, each with `amount` + `bogo_quantity`, optionally `type`.
	 * @param DMFWC_Item_Context $context The item context (quantity, price, repeat flag).
	 *
	 * @return float|null The effective per-unit price, or null when no tier qualifies.
	 */
	public static function compute_effective_price( array $rows, DMFWC_Item_Context $context ): ?float {
		$best = self::select_row( $rows, (int) $context->quantity );

		if ( null === $best ) {
			return null;
		}

		$bogo_quantity   = (int) $best['bogo_quantity'];
		$group_size      = $bogo_quantity + 1;
		$bundles         = (int) floor( $context->quantity / $group_size );
		$free_count      = $context->bogo_repeat ? $bundles : 1;
		$amount          = (float) $best['amount'];
		$full_count      = $context->quantity - $free_count;
		$discounted_unit = self::discounted_unit_price( $context->current_price, $amount, $best['type'] ?? 'percentage' );
		$effective_price = ( ( $full_count * $context->current_price ) + ( $free_count * $discounted_unit ) ) / $context->quantity;

		return max( 0, $effective_price );
	}

	/**
	 * Prices one discounted unit under a tier.
	 *
	 * The fixed branch is floored at zero on its own rather than only at the blended figure: an
	 * amount larger than the unit price would otherwise turn the discounted unit negative and pay
	 * for part of the units the customer is meant to be charged full price for. The percentage
	 * branch is left exactly as the legacy cascade wrote it, floor and all applied once at the end,
	 * so no rule priced by the old code changes what it charges.
	 *
	 * @param float  $unit_price The undiscounted per-unit price.
	 * @param float  $amount     The tier's amount.
	 * @param string $type       Either `percentage` or `fixed`; anything else is read as percentage.
	 *
	 * @return float
	 */
	private static function discounted_unit_price( float $unit_price, float $amount, string $type ): float {
		if ( 'fixed' === $type ) {
			return max( 0, $unit_price - $amount );
		}

		return $unit_price * ( 1 - $amount / 100 );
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