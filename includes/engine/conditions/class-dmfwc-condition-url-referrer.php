<?php
/**
 * Condition: the external site the visitor arrived from.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Matches the referrer recorded for the attributed touch. Only external referrers are
 * captured, so an internal link never overwrites the site the visitor came from.
 */
final class DMFWC_Condition_Url_Referrer extends DMFWC_Abstract_Url_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'url-referrer';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_subjects( array $condition_values, array $attribution ): array {
		$referrer = (string) ( $attribution['referrer'] ?? '' );

		return ( '' === $referrer ) ? [] : [ $referrer ];
	}
}
