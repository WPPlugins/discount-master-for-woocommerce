<?php
/**
 * Base class for condition handlers.
 *
 * Supplies sensible defaults so a parse-only condition type - one that reads the admin
 * form but leaves the scoring to a handler registered elsewhere - only needs to implement
 * slug() and parse().
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract condition handler with a matches() default.
 */
abstract class DMFWC_Abstract_Condition implements DMFWC_Condition_Type {

	/**
	 * Default: pass. Kept so a parse-only condition type stays harmless if its scoring handler
	 * is not registered, exactly as the legacy `default: true` did.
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
