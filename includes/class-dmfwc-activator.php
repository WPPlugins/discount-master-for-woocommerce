<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin activation tasks.
 * This class defines the necessary actions to be executed upon the activation of the plugin.
 * @package    DMFWC
 * @subpackage DMFWC/includes
 * @author     PrecisionWP <contact@precisionwp.net>
 */
class DMFWC_Activator {
	/**
	 * Activates the functionality by flushing the rewrite rules.
	 * @return void
	 */
	public static function activate() {
		flush_rewrite_rules();
	}
}