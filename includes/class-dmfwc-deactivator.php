<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the deactivation of the plugin by flushing rewrite rules.
 * @package    DMFWC
 * @subpackage DMFWC/includes
 * @author     PrecisionWP <contact@precisionwp.net>
 */
class DMFWC_Deactivator {
	/**
	 * Deactivates the plugin and flushes the rewrite rules.
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}