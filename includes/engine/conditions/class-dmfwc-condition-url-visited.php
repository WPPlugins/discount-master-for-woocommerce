<?php
/**
 * Condition: a page the visitor viewed earlier in the attribution window.
 *
 * @package    DMFWC
 * @subpackage DMFWC/includes/engine/conditions
 */

if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Matches against every path the visitor has viewed, most recent first. The list is
 * capped, so on a long browsing session the oldest pages fall off it.
 */
final class DMFWC_Condition_Url_Visited extends DMFWC_Abstract_Url_Condition {

	/**
	 * {@inheritDoc}
	 */
	public function slug(): string {
		return 'url-visited';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function get_subjects( array $condition_values, array $attribution ): array {
		return array_values( array_filter( (array) ( $attribution['visited'] ?? [] ), 'strlen' ) );
	}
}
