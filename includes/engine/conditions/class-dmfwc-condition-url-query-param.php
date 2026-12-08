<?php
/**
 * Condition: a single query parameter carried by the URL the visitor arrived on.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Matches one named parameter - utm_source, gclid, a custom affiliate tag - out of the
 * attributed landing URL, rather than pattern-matching the whole query string.
 */
final class DMFWC_Condition_Url_Query_Param extends DMFWC_Abstract_Url_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'url-query-param';
	}

	/**
	 * A row with no parameter name is not a test anyone can pass, so it fails outright
	 * rather than letting a negative operator turn the misconfiguration into a match.
	 *
	 * {@inheritDoc}
	 */
	public function matches( $condition_values, DMFWC_Discount_Context $context ): bool {
		if( !is_array( $condition_values ) || '' === (string) ( $condition_values['param'] ?? '' ) ) {
			return false;
		}

		return parent::matches( $condition_values, $context );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_subjects( array $condition_values, array $attribution ): array {
		$param  = sanitize_key( (string) ( $condition_values['param'] ?? '' ) );
		$params = (array) ( $attribution['params'] ?? [] );

		if( '' === $param || !array_key_exists( $param, $params ) ) {
			return [];
		}

		return [ (string) $params[ $param ] ];
	}
}
