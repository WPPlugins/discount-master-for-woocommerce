<?php
// Exit if accessed directly
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main class for the Discounts Master for Woocommerce plugin.
 * Handles initialization, dependencies, and hooks registration for the plugin's
 * functionality in both admin and public-facing areas.
 * @package    DMFWC
 * @author     PrecisionWP <contact@precisionwp.net>
 */
class DMFWC {
	public static string $DMFWC_PLUGIN_VERSION;
	public static string $DMFWC_PLUGIN_NAME;
	public static string $DMFWC_PLUGIN_SLUG;
	public static string $DMFWC_PLUGIN_SLUG_LONG;
	public static $DMFWC_PLUGIN_DIR_PATH;
	public static $DMFWC_PLUGIN_DIR_URL;
	public static string $DMFWC_PLUGIN_BASENAME;
	protected DMFWC_Loader $loader;
	
	/**
	 * Initialize the plugin by defining its properties and setting up the necessary dependencies,
	 * locale, admin, and public hooks for functionality.
	 * @return void
	 */
	public function __construct() {
		self::$DMFWC_PLUGIN_VERSION   = '2.8.0';
		self::$DMFWC_PLUGIN_NAME      = 'Discounts Master for Woocommerce';
		self::$DMFWC_PLUGIN_SLUG      = 'dmfwc';
		self::$DMFWC_PLUGIN_SLUG_LONG = 'discount-master-for-woocommerce';
		self::$DMFWC_PLUGIN_DIR_PATH  = str_replace( 'includes/', '', plugin_dir_path( __FILE__ ) );
		self::$DMFWC_PLUGIN_DIR_URL   = str_replace( 'includes/', '', plugin_dir_url( __FILE__ ) );
		self::$DMFWC_PLUGIN_BASENAME  = plugin_basename( __FILE__ );
		
		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		$this->define_integration_hooks();
	}
	
	/**
	 * Retrieve the single instance of the DMFWC class.
	 * @return DMFWC|null The instance of DMFWC, or null if it hasn't been initialized.
	 */
	public static function get_instance(): ?DMFWC {
		static $instance = null;
		
		if( null === $instance ) {
			$instance = new DMFWC();
		}
		
		return $instance;
	}
	
	/**
	 * Load the required dependencies for the plugin.
	 * This method includes the necessary class files for the plugin's functionality
	 * and initializes the loader instance to manage the hooks.
	 * @return void
	 */
	private function load_dependencies() {
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-loader.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-helper.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-attribution.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-usage.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-admin.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'public/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-public.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-review-request.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-catalog-price.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-currency.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-omnibus.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-product-feed-integration.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-product-feed-manager-integration.php';
		require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-abilities.php';

		DMFWC_Abilities::init();

		if( defined( 'WP_CLI' ) && WP_CLI ) {
			require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-cli.php';

			require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-cli-settings.php';
			require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'includes/class-' . DMFWC::$DMFWC_PLUGIN_SLUG . '-cli-schema.php';

			WP_CLI::add_command( DMFWC::$DMFWC_PLUGIN_SLUG . ' rule', 'DMFWC_CLI' );
			WP_CLI::add_command( DMFWC::$DMFWC_PLUGIN_SLUG . ' settings', 'DMFWC_CLI_Settings' );
			WP_CLI::add_command( DMFWC::$DMFWC_PLUGIN_SLUG . ' schema', 'DMFWC_CLI_Schema' );
		}

		$this->loader = new DMFWC_Loader();
	}
	
	
	/**
	 * Defines the hooks related to the admin area of the WordPress plugin.
	 * This method registers the action and filter hooks for handling admin-specific
	 * functionality, such as enqueueing scripts and styles, setting up admin menus,
	 * and handling AJAX requests.
	 * @return void
	 */
	private function define_admin_hooks() {
		$DMFWC_Admin = new DMFWC_Admin();

		if( is_admin() ) {
			new DMFWC_Review_Request();
		}

		$this->loader->add_action( 'admin_enqueue_scripts', $DMFWC_Admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $DMFWC_Admin, 'enqueue_scripts' );
		$this->loader->add_action( 'admin_menu', $DMFWC_Admin, 'admin_menu' );
		$this->loader->add_action( 'admin_page_access_denied', $DMFWC_Admin, 'redirect_legacy_pages' );
		$this->loader->add_action( 'init', $DMFWC_Admin, 'create_custom_post_type' );
		$this->loader->add_action( 'deleted_post', $DMFWC_Admin, 'clear_active_discounts_cache', 10, 2 );
		$this->loader->add_action( 'transition_post_status', $DMFWC_Admin, 'clear_active_discounts_cache', 10, 3 );
		$this->loader->add_action( 'added_post_meta', $DMFWC_Admin, 'clear_active_discounts_cache_on_meta', 10, 3 );
		$this->loader->add_action( 'updated_post_meta', $DMFWC_Admin, 'clear_active_discounts_cache_on_meta', 10, 3 );
		$this->loader->add_action( 'deleted_post_meta', $DMFWC_Admin, 'clear_active_discounts_cache_on_meta', 10, 3 );
		$this->loader->add_action( 'current_screen', $DMFWC_Admin, 'redirect_native_screens' );
		$this->loader->add_action( 'wp_ajax_dmfwc_admin_ajax_endpoint', $DMFWC_Admin, 'admin_ajax_endpoint' );
		$this->loader->add_action( 'wp_ajax_admin_ajax_endpoint', $DMFWC_Admin, 'legacy_admin_ajax_endpoint' );
		$this->loader->add_action( 'admin_post_dmfwc_export_discounts', $DMFWC_Admin, 'handle_export_discounts' );
		$this->loader->add_action( 'admin_init', $DMFWC_Admin, 'maybe_backfill_hpos_savings_meta' );
		$this->loader->add_action( 'admin_init', $DMFWC_Admin, 'maybe_remove_old_export_files' );
		$this->loader->add_action( 'admin_init', $DMFWC_Admin, 'add_privacy_policy_content' );
		$this->loader->add_action( 'dmfwc_settings_tab_content_display', $DMFWC_Admin, 'settings_tab_content_display' );
		$this->loader->add_action( 'dmfwc_settings_tab_content_pricing', $DMFWC_Admin, 'settings_tab_content_pricing' );
		$this->loader->add_action( 'dmfwc_settings_tab_content_performance', $DMFWC_Admin, 'settings_tab_content_performance' );
		$this->loader->add_action( 'dmfwc_settings_tab_content_attribution', $DMFWC_Admin, 'settings_tab_content_attribution' );
		$this->loader->add_action( 'dmfwc_settings_tab_content_advanced', $DMFWC_Admin, 'settings_tab_content_advanced' );
		$this->loader->add_action( 'admin_notices', $DMFWC_Admin, 'product_catalog_feed_notice' );
		$this->loader->add_action( 'admin_notices', $DMFWC_Admin, 'product_catalog_feed_conflict_notice' );
		$this->loader->add_action( 'admin_notices', $DMFWC_Admin, 'product_feed_manager_notice' );
		$this->loader->add_action( 'admin_notices', $DMFWC_Admin, 'product_feed_manager_attribute_notice' );
		$this->loader->add_action( 'add_meta_boxes', $DMFWC_Admin, 'add_product_rules_metabox', 10, 2 );
		
		$this->loader->add_filter( 'admin_body_class', $DMFWC_Admin, 'admin_body_class' );
		$this->loader->add_filter( 'posts_where', $DMFWC_Admin, 'title_filter', 10, 2 );
		$this->loader->add_filter( 'paginate_links_output', $DMFWC_Admin, 'paginate_links_output', 10, 2 );
		$this->loader->add_filter( 'plugin_action_links_' . self::$DMFWC_PLUGIN_SLUG_LONG . '/' . self::$DMFWC_PLUGIN_SLUG . '.php', $DMFWC_Admin, 'action_links' );
		$this->loader->add_filter( 'plugin_row_meta', $DMFWC_Admin, 'plugin_row_meta', 10, 4 );

		$this->loader->add_action( 'woocommerce_after_order_itemmeta', $DMFWC_Admin, 'render_order_item_applied_discount', 10, 2 );
		$this->loader->add_filter( 'woocommerce_order_item_display_meta_key', $DMFWC_Admin, 'order_item_display_meta_key', 10, 3 );
		$this->loader->add_filter( 'woocommerce_order_item_display_meta_value', $DMFWC_Admin, 'order_item_display_meta_value', 10, 3 );
		$this->loader->add_filter( 'woocommerce_order_item_get_formatted_meta_data', $DMFWC_Admin, 'order_item_formatted_meta_data' );
		$this->loader->add_action( 'add_meta_boxes', $DMFWC_Admin, 'add_order_discounts_metabox', 10, 2 );
		$this->loader->add_filter( 'manage_edit-shop_order_columns', $DMFWC_Admin, 'add_order_saved_column', 20 );
		$this->loader->add_filter( 'manage_woocommerce_page_wc-orders_columns', $DMFWC_Admin, 'add_order_saved_column', 20 );
		$this->loader->add_action( 'manage_shop_order_posts_custom_column', $DMFWC_Admin, 'render_order_saved_column', 10, 2 );
		$this->loader->add_action( 'manage_woocommerce_page_wc-orders_custom_column', $DMFWC_Admin, 'render_order_saved_column', 10, 2 );
	}
	
	/**
	 * Define and register all hooks related to the public-facing functionality of the plugin.
	 * This method sets up actions and filters for enqueuing styles and scripts, manipulating
	 * WooCommerce totals, and customizing the display of WooCommerce cart and product information.
	 * It ensures that the public-specific hooks are properly added to loader for execution.
	 * @return void
	 */
	private function define_public_hooks() {
		$DMFWC_Public = DMFWC_Public::get_instance();
		
		add_action( 'delete_transient_' . self::$DMFWC_PLUGIN_SLUG . '_active_discounts', [ 'DMFWC_Catalog_Price', 'forget_active_discounts' ] );
		add_action( 'set_transient_' . self::$DMFWC_PLUGIN_SLUG . '_active_discounts', [ 'DMFWC_Catalog_Price', 'forget_active_discounts' ] );
		
		$this->loader->add_action( 'wp_enqueue_scripts', $DMFWC_Public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $DMFWC_Public, 'enqueue_scripts' );
		$this->loader->add_action( 'woocommerce_before_calculate_totals', $DMFWC_Public, 'before_calculate_totals' );
		$this->loader->add_action( 'woocommerce_cart_calculate_fees', $DMFWC_Public, 'cart_calculate_fees' );
		$this->loader->add_action( 'woocommerce_after_calculate_totals', $DMFWC_Public, 'record_cart_discount_gross', 5 );
		$this->loader->add_action( 'woocommerce_single_product_summary', $DMFWC_Public, 'render_bulk_table', 25 );
		$this->loader->add_action( 'woocommerce_after_add_to_cart_form', $DMFWC_Public, 'render_bulk_table' );
		$this->loader->add_shortcode( 'dmfwc_bulk_table', $DMFWC_Public, 'bulk_table_shortcode' );
		$this->loader->add_filter( 'woocommerce_cart_totals_order_total_html', $DMFWC_Public, 'cart_totals_order_total_html' );
		$this->loader->add_filter( 'woocommerce_cart_totals_fee_html', $DMFWC_Public, 'cart_totals_fee_html', 10, 2 );
		$this->loader->add_filter( 'woocommerce_cart_subtotal', $DMFWC_Public, 'cart_subtotal', 10, 3 );
		$this->loader->add_action( 'woocommerce_cart_totals_before_order_total', $DMFWC_Public, 'cart_totals_before_order_total' );
		$this->loader->add_action( 'woocommerce_review_order_before_order_total', $DMFWC_Public, 'review_order_before_order_total' );
		$this->loader->add_action( 'woocommerce_before_cart', $DMFWC_Public, 'print_spend_more_notice', 11 );
		$this->loader->add_action( 'woocommerce_before_checkout_form', $DMFWC_Public, 'print_spend_more_notice', 11 );
		$this->loader->add_action( 'woocommerce_checkout_update_order_meta', $DMFWC_Public, 'checkout_update_order_meta', 10, 2 );
		$this->loader->add_action( 'woocommerce_store_api_checkout_update_order_meta', $DMFWC_Public, 'store_api_checkout_update_order_meta' );
		$this->loader->add_action( 'woocommerce_blocks_loaded', $DMFWC_Public, 'register_blocks_integration' );
		$this->loader->add_action( 'woocommerce_checkout_create_order_line_item', $DMFWC_Public, 'checkout_create_order_line_item', 10, 4 );
		$this->loader->add_action( 'woocommerce_email_order_meta', $DMFWC_Public, 'email_order_meta', 10, 4 );

		$this->loader->add_filter( 'woocommerce_post_class', $DMFWC_Public, 'woocommerce_post_class', 10, 2 );
		$this->loader->add_filter( 'woocommerce_cart_item_price', $DMFWC_Public, 'cart_item_price', 10, 4 );
		$this->loader->add_filter( 'woocommerce_cart_item_subtotal', $DMFWC_Public, 'cart_item_subtotal', 10, 3 );
		$this->loader->add_filter( 'woocommerce_cart_item_class', $DMFWC_Public, 'item_class', 10, 3 );
		$this->loader->add_filter( 'woocommerce_order_item_class', $DMFWC_Public, 'item_class', 10, 3 );
		$this->loader->add_filter( 'woocommerce_get_price_html', $DMFWC_Public, 'get_price_html', 10, 2 );
		add_action( 'woocommerce_update_product', [ 'DMFWC_Omnibus', 'record_on_save' ] );
		add_action( 'woocommerce_update_product_variation', [ 'DMFWC_Omnibus', 'record_on_save' ] );
		$this->loader->add_filter( 'woocommerce_available_variation', $DMFWC_Public, 'available_variation' );
		$this->loader->add_filter( 'woocommerce_structured_data_product_offer', $DMFWC_Public, 'structured_data_product_offer', 10, 2 );
		$this->loader->add_filter( 'woocommerce_package_rates', $DMFWC_Public, 'apply_flat_shipping', 9, 2 );
		$this->loader->add_filter( 'woocommerce_package_rates', $DMFWC_Public, 'apply_free_shipping', 10, 2 );
		$this->loader->add_filter( 'woocommerce_cart_shipping_method_full_label', $DMFWC_Public, 'shipping_method_full_label', 10, 2 );
		$this->loader->add_filter( 'woocommerce_get_item_data', $DMFWC_Public, 'get_item_data', 10, 2 );
		$this->loader->add_action( 'woocommerce_email_before_order_table', $DMFWC_Public, 'email_table_start', 1, 0 );
		$this->loader->add_action( 'woocommerce_email_after_order_table', $DMFWC_Public, 'email_table_end', 999, 0 );
		$this->loader->add_filter( 'woocommerce_get_order_item_totals', $DMFWC_Public, 'get_order_item_totals', 10, 2 );
		$this->loader->add_filter( 'woocommerce_order_item_display_meta_key', $DMFWC_Public, 'order_item_display_meta_key', 10, 3 );
		$this->loader->add_filter( 'woocommerce_display_item_meta', $DMFWC_Public, 'display_item_meta', 10, 3 );
		$this->loader->add_filter( 'woocommerce_coupon_is_valid', $DMFWC_Public, 'block_coupons', 10, 3 );
		$this->loader->add_filter( 'woocommerce_coupon_is_valid_for_product', $DMFWC_Public, 'exclude_discounted_lines', 10, 4 );
		$this->loader->add_filter( 'woocommerce_coupon_is_valid_for_sale_items', $DMFWC_Public, 'exclude_discounted_cart', 10, 3 );
		$this->loader->add_filter( 'woocommerce_coupon_error', $DMFWC_Public, 'blocked_coupon_removed_message', 10, 3 );

		$DMFWC_Usage = new DMFWC_Usage();

		foreach( [ 'pending', 'completed', 'processing', 'on-hold', 'cancelled', 'failed' ] as $order_status ) {
			$this->loader->add_action( 'woocommerce_order_status_' . $order_status, $DMFWC_Usage, 'update_usage_counts' );
		}

		$this->loader->add_action( 'woocommerce_trash_order', $DMFWC_Usage, 'update_usage_counts' );
		$this->loader->add_action( 'woocommerce_checkout_process', $DMFWC_Usage, 'remember_checkout_rules' );
		$this->loader->add_action( 'woocommerce_after_checkout_validation', $DMFWC_Usage, 'check_usage_at_checkout', 10, 2 );
	}
	
	/**
	 * Register the hooks for integrations with other plugins.
	 *
	 * Each integration is opt-in and off until the merchant turns it on, because these change
	 * what other plugins publish outside the site. The target plugin is deliberately not detected
	 * here: plugins are loaded alphabetically, so a plugin sorting after this one has not been
	 * included yet and cannot be found. Detection is left to the hook itself, which only ever
	 * fires when the target plugin is present and running.
	 * @return void
	 */
	private function define_integration_hooks() {
		if( !empty( get_option( self::$DMFWC_PLUGIN_SLUG . '_product_catalog_feed_activated', 0 ) ) ) {
			$DMFWC_Product_Feed_Integration = new DMFWC_Product_Feed_Integration();

			$this->loader->add_filter( 'wpwoof_store_info', $DMFWC_Product_Feed_Integration, 'start_feed_context', 5 );
		}

		if( !empty( get_option( self::$DMFWC_PLUGIN_SLUG . '_product_feed_manager_activated', 0 ) ) ) {
			$DMFWC_Product_Feed_Manager_Integration = new DMFWC_Product_Feed_Manager_Integration();

			$this->loader->add_filter( 'rex_feed_product_price_before_formatting', $DMFWC_Product_Feed_Manager_Integration, 'product_price', 5, 3 );
			$this->loader->add_filter( 'rex_wpfm_attributes', $DMFWC_Product_Feed_Manager_Integration, 'feed_attributes' );
			$this->loader->add_filter( 'rexfeed_product_attribute_raw_value', $DMFWC_Product_Feed_Manager_Integration, 'feed_attribute_value', 10, 3 );
		}
	}

	/**
	 * Executes the run method of the loader component.
	 * @return void
	 */
	public function run() {
		$this->loader->run();
	}
	
	/**
	 * Logs a message with a specified log level using the WooCommerce logger.
	 * @param string $log_msg The message to be logged.
	 * @param string $log_level The log level for this message. Defaults to WC_Log_Levels::NOTICE.
	 * @return void
	 */
	public static function log( string $log_msg, string $log_level = WC_Log_Levels::NOTICE ) {
		$WC_Logger = wc_get_logger();
		$WC_Logger->log( $log_level, $log_msg, [ 'source' => self::$DMFWC_PLUGIN_NAME ] );
	}
}
