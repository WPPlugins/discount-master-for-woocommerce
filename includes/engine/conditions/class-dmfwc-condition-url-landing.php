<?php
/**
 * Condition: the URL the visitor entered the site on.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Matches the path and query string of the attributed landing page.
 */
final class DMFWC_Condition_Url_Landing extends DMFWC_Abstract_Url_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'url-landing';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_subjects( array $condition_values, array $attribution ): array {
		$landing = (string) ( $attribution['landing'] ?? '' );

		return ( '' === $landing ) ? [] : [ $landing ];
	}
}
