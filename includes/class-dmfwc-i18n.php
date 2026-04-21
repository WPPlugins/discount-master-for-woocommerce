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
	 * This method is kept for backward compatibility but is no longer needed.
	 * WordPress 4.6+ automatically handles text domain loading for plugins.
	 * @return void
	 */
	public function load_plugin_textdomain() {
		// load_plugin_textdomain is deprecated since WordPress 4.6.
		// WordPress automatically loads translations for plugins on WordPress.org.
	}
}