<?php
/**
 * The plugin bootstrap file
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 * @package           Discount Master for WooCommerce
 * @version           1.1.2
 * @author            PrecisionWP
 * @copyright         PrecisionWP
 * @license           GPL-2.0-or-later
 * @wordpress-plugin
 * Plugin Name: Discount Master for WooCommerce
 * Requires Plugins: woocommerce
 * Plugin URI: https://precisionwp.net/product/discount-master-for-woocommerce/
 * Description: Empowering Your WooCommerce Store with Flexible Discounts! Discount Master for WooCommerce is a versatile WooCommerce plugin that enables store administrators to create and manage a wide array of discounts with customizable conditions, enhancing promotional strategies and boosting sales.
 * Version: 1.1.2
 * Requires at least: 5.2
 * Requires PHP: 7.4
 * Author: PrecisionWP
 * Author URI: https://precisionwp.net/
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: discount-master-for-woocommerce
 * Domain Path: /languages
 */

// If this file is called directly, abort.
if( !defined( 'WPINC' ) ) {
	die();
}

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-dmfwc-activator.php
 */
function dmfwc_activate_plugin() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-dmfwc-activator.php';

	DMFWC_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-dmfwc-deactivator.php
 */
function dmfwc_deactivate_plugin() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-dmfwc-deactivator.php';

	DMFWC_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'dmfwc_activate_plugin' );
register_deactivation_hook( __FILE__, 'dmfwc_deactivate_plugin' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-dmfwc.php';

/**
 * Begins execution of the plugin.
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 */
function dmfwc_run() {
	$plugin = new DMFWC();
	$plugin->run();
}

add_action( 'plugins_loaded', 'dmfwc_run', 10 );