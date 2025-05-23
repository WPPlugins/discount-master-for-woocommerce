<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the internationalization of the plugin.
 * This class is responsible for managing the loading of translations
 * to ensure the plugin can be used in multiple languages.
 * @package    DMFWC
 * @subpackage DMFWC/includes
 * @author     PrecisionWP <contact@precisionwp.net>
 */
class DMFWC_i18n {
	/**
	 * Loads the plugin's translated strings for localization.
	 * This method helps in making the plugin translation-ready by loading the text
	 * domain for localization and ensuring that translations are available.
	 * @return void
	 */
	public function load_plugin_textdomain() {
		load_plugin_textdomain( 'discount-master-for-woocommerce', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
}