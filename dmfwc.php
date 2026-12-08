<?php
/**
 * The plugin bootstrap file
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 * @package           Discount Master for WooCommerce
 * @version           2.7.0
 * @author            PrecisionWP
 * @copyright         PrecisionWP
 * @license           GPL-2.0-or-later
 * @wordpress-plugin
 * Plugin Name: Discount Master - Dynamic Pricing, Tiered Pricing & Discount Rules for WooCommerce
 * Requires Plugins: woocommerce
 * Plugin URI: https://precisionwp.net/product/discount-master-for-woocommerce/
 * Description: WooCommerce dynamic pricing and discounts: bulk, tiered, BOGO, role-based, and scheduled - all in one plugin.
 * Version: 2.7.0
 * Requires at least: 5.3
 * Requires PHP: 7.4
 * WC requires at least: 7.8
 * WC tested up to: 11.2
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
 * The oldest PRO build that reads its own condition rows.
 *
 * Up to 2.2.0 this plugin carried a parser for every PRO condition type as well as its own, and
 * PRO only scored the rows it was handed. From 2.3.0 each condition type both reads and scores
 * its own rows, so a PRO older than this registers handlers that read nothing: its conditions
 * would be missing from every rule, and a rule meant to be limited by them would apply to
 * everyone. Checked the opposite way round to PRO's own DMFWC_PRO_MIN_FREE_VERSION gate.
 */
define( 'DMFWC_MIN_PRO_VERSION', '2.3.0' );

/**
 * The version of the active PRO add-on, or an empty string when it is not active.
 *
 * @return string
 */
function dmfwc_pro_version(): string {
	if( !class_exists( 'DMFWC_Pro' ) || !isset( DMFWC_Pro::$DMFWC_PRO_PLUGIN_VERSION ) ) {
		return '';
	}

	return (string) DMFWC_Pro::$DMFWC_PRO_PLUGIN_VERSION;
}

/**
 * Warns when the active PRO add-on is too old to read its own conditions.
 *
 * @return void
 */
function dmfwc_pro_version_notice(): void {
	$pro_version = dmfwc_pro_version();

	if( '' === $pro_version || version_compare( $pro_version, DMFWC_MIN_PRO_VERSION, '>=' ) ) {
		return;
	}

	if( !current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html(
			sprintf(
				/* translators: 1: minimum required version of the Pro add-on, 2: version of the Pro add-on currently installed. */
				__( 'Discount Master for WooCommerce needs Discount Master for WooCommerce Pro version %1$s or later, but version %2$s is installed. Please update Pro: until you do, discount rules that use Pro conditions ignore those conditions and can apply to orders they were meant to exclude.', 'discount-master-for-woocommerce' ),
				DMFWC_MIN_PRO_VERSION,
				$pro_version
			)
		)
	);
}

add_action( 'admin_notices', 'dmfwc_pro_version_notice' );

/**
 * Begins execution of the plugin.
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 */
function dmfwc_run() {
	if( !function_exists( 'wc_get_price_decimals' ) ) {
		add_action(
			'admin_notices',
			function (): void {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'Discount Master for WooCommerce requires WooCommerce to be installed and activated.', 'discount-master-for-woocommerce' ) . '</p></div>';
			}
		);

		return;
	}

	DMFWC::get_instance()->run();
}

add_action( 'plugins_loaded', 'dmfwc_run', 10 );

/**
 * Points WordPress at the translations bundled with the plugin.
 *
 * They are not found on their own: WordPress looks in wp-content/languages, where the
 * wordpress.org language pack lands, and in whatever folder a plugin registers for itself,
 * and nowhere else. A pack still wins when one exists; registering ours covers the gap
 * before it does, so a finished locale is on screen the day the plugin is installed rather
 * than whenever translate.wordpress.org approves it.
 *
 * On init rather than plugins_loaded, because WordPress 6.7 and later warn about a text
 * domain loaded any earlier. Built from this file, which sits in the plugin root, so the
 * relative path is the plugin folder and not something one level too deep.
 *
 * @return void
 */
function dmfwc_load_textdomain() {
	// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- The bundled translations are unreachable without it.
	load_plugin_textdomain( 'discount-master-for-woocommerce', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}

add_action( 'init', 'dmfwc_load_textdomain' );
