<?php
/**
 * The plugin bootstrap file
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 * @package           Discount Master for WooCommerce
 * @version           2.2.0
 * @author            PrecisionWP
 * @copyright         PrecisionWP
 * @license           GPL-2.0-or-later
 * @wordpress-plugin
 * Plugin Name: Discount Master - Dynamic Pricing & Discount Rules for WooCommerce
 * Requires Plugins: woocommerce
 * Plugin URI: https://precisionwp.net/product/discount-master-for-woocommerce/
 * Description: WooCommerce dynamic pricing and discounts: bulk, tiered, BOGO, role-based, and scheduled - all in one plugin.
 * Version: 2.2.0
 * Requires at least: 5.3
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
 * Declares compatibility with the WooCommerce features this plugin touches.
 *
 * custom_order_tables (HPOS): every order write goes through the CRUD layer -
 * DMFWC_Public::persist_order_savings() uses $order->update_meta_data() and $order->save() - and
 * every read either goes through wc_get_order() or resolves its table names from OrderUtil first,
 * so the plugin behaves identically on the legacy posts schema and on wc_orders / wc_orders_meta.
 *
 * cart_checkout_blocks: the savings meta is written on both checkout paths -
 * woocommerce_checkout_update_order_meta for the classic shortcode and
 * woocommerce_store_api_checkout_update_order_meta for the block - and the "You Saved",
 * crossed-total and crossed-subtotal displays are rendered on the Cart, Checkout and Mini Cart
 * blocks by DMFWC_Blocks_Integration, which publishes the figures on the Store API cart response.
 * Without this declaration WooCommerce renders an incompatibility warning inside the Checkout block
 * editor.
 *
 * Registered at file scope on purpose: WooCommerce fires before_woocommerce_init while the
 * plugins are still being loaded, which is earlier than plugins_loaded.
 *
 * @return void
 */
function dmfwc_declare_hpos_compatibility(): void {
	if( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
}

add_action( 'before_woocommerce_init', 'dmfwc_declare_hpos_compatibility' );

/**
 * Register the discount-engine autoloader (resolves includes/engine/ classes).
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-dmfwc-autoloader.php';
( new DMFWC_Autoloader( plugin_dir_path( __FILE__ ) ) )->register();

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
	DMFWC::get_instance()->run();
}

add_action( 'plugins_loaded', 'dmfwc_run', 10 );