<?php
/**
 * Base class for condition handlers.
 *
 * Supplies sensible defaults so parse-only condition types (those evaluated by
 * the PRO add-on via filter) only need to implement slug() and parse().
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract condition handler with hard-gate and matches() defaults.
 */
abstract class DMFWC_Abstract_Condition implements DMFWC_Condition_Type {

	/**
	 * Most conditions are not hard gates.
	 *
	 * @return bool
	 */
	public function is_hard_gate(): bool {
		return false;
	}

	/**
	 * Default: pass. Parse-only conditions defer real evaluation to PRO via the
	 * dmfwc_check_*_conditions filters, exactly as the legacy `default: true` did.
	 *
	 * @param mixed                  $condition_values Unused in the default handler.
	 * @param DMFWC_Discount_Context $context          Unused in the default handler.
	 *
	 * @return bool
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		return true;
	}
}
