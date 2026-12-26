<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The admin-specific functionality of the plugin.
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 * @package    DMFWC
 * @subpackage DMFWC/includes
 * @author     PrecisionWP <contact@precisionwp.net>
 */
class DMFWC_Admin {
	/**
	 * Per-request cache of collect_order_discounts(), keyed by order ID.
	 *
	 * The metabox is registered only when an order carries discount data, so the collection runs
	 * once on add_meta_boxes and again when the box renders. Both calls hit the same order.
	 *
	 * @var array
	 */
	private array $order_discounts = [];

	/**
	 * Register the stylesheets for the admin area.
	 */
	public function enqueue_styles( $hook_suffix ) {
		$admin_dir_url  = DMFWC::$DMFWC_PLUGIN_DIR_URL . 'admin/';
		$admin_dir_path = DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/';

		wp_enqueue_style(
			DMFWC::$DMFWC_PLUGIN_SLUG . '-admin-global',
			$admin_dir_url . 'css/dmfwc-admin-global.css',
			[],
			filemtime( $admin_dir_path . 'css/dmfwc-admin-global.css' )
		);

		if( false !== strpos( $hook_suffix, 'dmfwc' ) ) {
			$precisionwp_handle = DMFWC::$DMFWC_PLUGIN_SLUG . '-precisionwp';

			wp_enqueue_style(
				$precisionwp_handle,
				$admin_dir_url . 'css/PrecisionWP.css',
				[],
				filemtime( $admin_dir_path . 'css/PrecisionWP.css' )
			);

			wp_enqueue_style(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-flatpickr',
				$admin_dir_url . 'css/dmfwc-flatpickr.min.css',
				[],
				'4.6.13'
			);

			wp_enqueue_style(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-flexboxgrid',
				$admin_dir_url . 'css/dmfwc-flexboxgrid.min.css',
				[],
				'6.3.1'
			);

			wp_enqueue_style(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-admin',
				$admin_dir_url . 'css/dmfwc-admin.css',
				[ $precisionwp_handle ],
				filemtime( $admin_dir_path . 'css/dmfwc-admin.css' )
			);

			wp_enqueue_style(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-admin-rtl',
				$admin_dir_url . 'css/dmfwc-admin-rtl.css',
				[ DMFWC::$DMFWC_PLUGIN_SLUG . '-admin' ],
				filemtime( $admin_dir_path . 'css/dmfwc-admin-rtl.css' )
			);
		}

		if( $this->is_order_edit_screen() ) {
			wp_enqueue_style(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-admin-order',
				$admin_dir_url . 'css/dmfwc-admin-order.css',
				[],
				filemtime( $admin_dir_path . 'css/dmfwc-admin-order.css' )
			);
		}
	}
	
	/**
	 * Register the JavaScript for the admin area.
	 */
	public function enqueue_scripts( $hook_suffix ) {
		if( false !== strpos( $hook_suffix, 'dmfwc' ) ) {
			$plugin_dir_url = DMFWC::$DMFWC_PLUGIN_DIR_URL;
			
			wp_enqueue_script(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-flatpickr',
				$plugin_dir_url . 'admin/js/dmfwc-flatpickr.min.js',
				[ 'jquery' ],
				'4.6.13',
				true
			);
			
			wp_enqueue_script(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-sortable',
				$plugin_dir_url . 'admin/js/dmfwc-sortable.min.js',
				[ 'jquery' ],
				'1.15.7',
				true
			);
			
			wp_enqueue_script(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-admin',
				$plugin_dir_url . 'admin/js/dmfwc-admin.js',
				[ 'jquery' ],
				filemtime( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/js/dmfwc-admin.js' ),
				true
			);
			
			$i18n = [
				'placeholderSelect'          => esc_html__( 'Select', 'discount-master-for-woocommerce' ),
				'resetFormConfirm'           => esc_html__( 'Are you sure you want to reset the form values? this action is irreversible!', 'discount-master-for-woocommerce' ),
				'noResultsFound'             => esc_html__( 'No results found', 'discount-master-for-woocommerce' ),
				'searchError'                => esc_html__( 'An error occurred while searching', 'discount-master-for-woocommerce' ),
				'searching'                  => esc_html__( 'Searching...', 'discount-master-for-woocommerce' ),
				'searchComplete'             => esc_html__( 'Done!', 'discount-master-for-woocommerce' ),
				'ajaxError'                  => esc_html__( 'General error occurred.', 'discount-master-for-woocommerce' ),
				'paginationOutOfRange'       => esc_html__( 'Page number is out of range.', 'discount-master-for-woocommerce' ),
				'commaSeparatedList'         => esc_html__( 'Comma separated list', 'discount-master-for-woocommerce' ),
				'confirmDiscountsDelete'     => esc_html__( 'Delete the selected discounts permanently? This cannot be undone.', 'discount-master-for-woocommerce' ),
				'confirmDiscountDelete'      => esc_html__( 'Delete this discount permanently? This cannot be undone.', 'discount-master-for-woocommerce' ),
				'confirmDiscountsActivate'   => esc_html__( 'Are you sure you want to activate the selected discounts?', 'discount-master-for-woocommerce' ),
				'confirmDiscountsDeactivate' => esc_html__( 'Are you sure you want to deactivate the selected discounts?', 'discount-master-for-woocommerce' ),
				'noDiscountsSelected'        => esc_html__( 'No discounts selected.', 'discount-master-for-woocommerce' ),
				'all'                        => esc_html__( 'All', 'discount-master-for-woocommerce' ),
				'productsDescription'        => esc_html__( 'Select products to check if they are in cart or not before applying the discount.', 'discount-master-for-woocommerce' ),
				'confirmDiscountDuplicate'   => esc_html__( 'Duplicate this discount rule?', 'discount-master-for-woocommerce' ),
				'confirmResetUsage'          => esc_html__( 'Reset the usage count of this rule to 0? Its Orders figure starts again from 0 too, and the rule applies again until it reaches its limit.', 'discount-master-for-woocommerce' ),
				'reorderMove'                => esc_html__( 'Move', 'discount-master-for-woocommerce' ),
				'saveErrorsFound'            => esc_html__( 'Some fields need attention. They are marked in red.', 'discount-master-for-woocommerce' ),
				/* translators: %d: number of settings changed from their default. */
				'advancedChanged'            => esc_html__( '%d changed', 'discount-master-for-woocommerce' ),
				'testerNoProduct'            => esc_html__( 'Pick a product to test this rule against.', 'discount-master-for-woocommerce' ),
				'checkerNoRules'             => esc_html__( 'There are no rules yet.', 'discount-master-for-woocommerce' ),
				'checkerApplies'             => esc_html__( 'Applies', 'discount-master-for-woocommerce' ),
				'checkerDepends'             => esc_html__( 'Applies if the cart conditions pass', 'discount-master-for-woocommerce' ),
				'checkerFailed'              => esc_html__( 'The check failed. Please try again.', 'discount-master-for-woocommerce' ),
				'checkerEdit'                => esc_html__( 'Edit this rule', 'discount-master-for-woocommerce' ),
				'checkerSkipped'             => esc_html__( 'Does not apply', 'discount-master-for-woocommerce' ),
				'urlPathPlaceholder'         => esc_html__( '/product/shirt-green/', 'discount-master-for-woocommerce' ),
				'urlReferrerPlaceholder'     => esc_html__( 'https://www.google.com/', 'discount-master-for-woocommerce' ),
				'urlQueryValuePlaceholder'   => esc_html__( 'summer-sale', 'discount-master-for-woocommerce' ),
				'actionAmountCopy'           => self::get_action_amount_copy(),
				'bogoTierSuffix'             => self::get_bogo_tier_suffix_copy(),
			];
			
			wp_localize_script(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-admin',
				DMFWC::$DMFWC_PLUGIN_SLUG . 'AjaxObj',
				[
					'siteUrl'           => site_url(),
					'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
					'ajaxPostDeleteUrl' => admin_url( 'post.php' ),
					'dateFormat'        => get_option( 'date_format' ) . ' H:i',
					'startOfWeek'       => get_option( 'start_of_week' ),
					'i18n'              => $i18n,
					'discountsUrl'      => admin_url( '/admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '#tab-discounts' ),
					'saveThemeSecurity' => wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_save_theme' ),
					'theme'             => self::get_admin_theme(),
				]
			);
		}
	}
	
	/**
	 * Label and description for the amount field on an action row, keyed by action type.
	 *
	 * One text input serves every action, so a single fixed label has to stand for a percentage, an
	 * amount off, a replacement price and a shipping rate all at once, and reads wrong for most of
	 * them. "Discount amount" on "Set product price to a fixed amount" is the worst of it: the
	 * field takes the selling price, so a merchant following the label types what they meant to
	 * take off and sells the product for it instead.
	 *
	 * discountActionsChanged() swaps the copy in when the row's action changes. The 'default' entry
	 * is what the field is rendered with in content-tab-actions.php and what an action missing from
	 * this map falls back to, so an unmapped action is no worse off than before.
	 *
	 * @return array
	 */
	private static function get_action_amount_copy(): array {
		$percentage = esc_html__( 'Discount percentage', 'discount-master-for-woocommerce' );
		$amount     = esc_html__( 'Discount amount', 'discount-master-for-woocommerce' );

		return [
			'default'                  => [
				'label'       => $amount,
				'description' => esc_html__( 'Enter the discount amount', 'discount-master-for-woocommerce' ),
			],
			'product-percentage'       => [
				'label'       => $percentage,
				'description' => esc_html__( 'Percentage off each item, for example 10 for 10% off', 'discount-master-for-woocommerce' ),
			],
			'product-fixed'            => [
				'label'       => $amount,
				'description' => esc_html__( 'Amount off each item', 'discount-master-for-woocommerce' ),
			],
			'product-price'            => [
				'label'       => esc_html__( 'New price', 'discount-master-for-woocommerce' ),
				'description' => esc_html__( 'The price these products will sell at. Products that already cost less are left alone', 'discount-master-for-woocommerce' ),
			],
			'bundle-price'             => [
				'label'       => esc_html__( 'Bundle price', 'discount-master-for-woocommerce' ),
				'description' => esc_html__( 'What one full bundle sells for, for example 10 for any 3 for $10. Bundles that would not save the customer anything are left alone', 'discount-master-for-woocommerce' ),
			],
			'cart-percentage-subtotal' => [
				'label'       => $percentage,
				'description' => esc_html__( 'Percentage off the cart subtotal, for example 10 for 10% off', 'discount-master-for-woocommerce' ),
			],
			'cart-fixed-subtotal'      => [
				'label'       => $amount,
				'description' => esc_html__( 'Amount off the cart subtotal', 'discount-master-for-woocommerce' ),
			],
			'cart-percentage-total'    => [
				'label'       => $percentage,
				'description' => esc_html__( 'Percentage off the cart total, for example 10 for 10% off', 'discount-master-for-woocommerce' ),
			],
			'cart-fixed-total'         => [
				'label'       => $amount,
				'description' => esc_html__( 'Amount off the cart total', 'discount-master-for-woocommerce' ),
			],
			'bogo-percentage'          => [
				'label'       => $percentage,
				'description' => esc_html__( 'Percentage off the next item, for example 50 for half price or 100 to give it away', 'discount-master-for-woocommerce' ),
			],
			'bogo-cross-percentage'    => [
				'label'       => $percentage,
				'description' => esc_html__( 'Percentage off the products the customer gets, for example 50 for half price', 'discount-master-for-woocommerce' ),
			],
			'shipping-flat'            => [
				'label'       => esc_html__( 'Shipping rate', 'discount-master-for-woocommerce' ),
				'description' => esc_html__( 'The flat amount to charge for shipping. Rates that already cost less are left alone', 'discount-master-for-woocommerce' ),
			],
			'shipping-percentage'      => [
				'label'       => $percentage,
				'description' => esc_html__( 'Percentage off the shipping cost, for example 10 for 10% off', 'discount-master-for-woocommerce' ),
			],
			'shipping-fixed'           => [
				'label'       => $amount,
				'description' => esc_html__( 'Amount off the shipping cost', 'discount-master-for-woocommerce' ),
			],
		];
	}

	/**
	 * Trailing copy for a BOGO tier row's amount field, keyed by tier type.
	 *
	 * The row reads as a sentence - "Buy 3 get 1 at [ type ] [ amount ] ___" - so the tail has to
	 * change with the type or a fixed tier reads as a percentage. The fixed tail carries the store
	 * currency symbol rather than a bare "off" so the merchant can see which currency the number is
	 * in without leaving the row. The symbol arrives as an HTML entity, which is why the script sets
	 * it with html() rather than text().
	 *
	 * @return array
	 */
	private static function get_bogo_tier_suffix_copy(): array {
		$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '';

		return [
			'percentage' => esc_html__( '% off', 'discount-master-for-woocommerce' ),
			/* translators: %s: the store currency symbol. */
			'fixed'      => trim( sprintf( esc_html__( '%s off', 'discount-master-for-woocommerce' ), $symbol ) ),
		];
	}

	/**
	 * Add a link to the Dashboard page on the plugins.php page.
	 *
	 * @param array $links List of existing plugin action links.
	 *
	 * @return array List of modified plugin action links.
	 */
	function action_links( array $links ): array {
		return array_merge(
			[
				'<a href="' . esc_url( admin_url( '/admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG ) ) . '">' . __( 'Dashboard', 'discount-master-for-woocommerce' ) . '</a>',
			],
			$links
		);
	}
	
	/**
	 * The sub pages of the plugin, as the menu registers them. Filterable through 'dmfwc_menu_pages'.
	 * @return array[] Keyed by page, each with page_title, menu_title, capability, menu_slug, callback and position.
	 */
	private function get_menu_pages(): array {
		$current_tab = sanitize_key( wp_unslash( $_GET['tab'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		
		switch( $current_tab ) {
			case 'add-discount':
			{
				$discounts_title = esc_html__( 'Add Discount', 'discount-master-for-woocommerce' );
				break;
			}
			case 'edit-discount':
			{
				$discounts_title = esc_html__( 'Edit Discount', 'discount-master-for-woocommerce' );
				break;
			}
			default:
			{
				$discounts_title = esc_html__( 'Discounts', 'discount-master-for-woocommerce' );
				break;
			}
		}
		
		$menu_pages = [
			'dmfwc-discounts' => [
				'page_title' => $discounts_title,
				'menu_title' => __( 'Discounts', 'discount-master-for-woocommerce' ),
				'capability' => 'manage_woocommerce',
				'menu_slug'  => DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts',
				'callback'   => function() {
					include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-discounts.php' );
				},
				'position'   => 1,
			],
			'dmfwc-settings'  => [
				'page_title' => __( 'Settings', 'discount-master-for-woocommerce' ),
				'menu_title' => __( 'Settings', 'discount-master-for-woocommerce' ),
				'capability' => 'manage_woocommerce',
				'menu_slug'  => DMFWC::$DMFWC_PLUGIN_SLUG . '-settings',
				'callback'   => function() {
					include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-settings.php' );
				},
				'position'   => 2,
			],
			'dmfwc-tools'     => [
				'page_title' => __( 'Tools', 'discount-master-for-woocommerce' ),
				'menu_title' => __( 'Tools', 'discount-master-for-woocommerce' ),
				'capability' => 'manage_woocommerce',
				'menu_slug'  => DMFWC::$DMFWC_PLUGIN_SLUG . '-tools',
				'callback'   => function() {
					include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-tools.php' );
				},
				'position'   => 3,
			],
			'license'         => [
				'page_title' => __( 'License', 'discount-master-for-woocommerce' ),
				'menu_title' => __( 'License', 'discount-master-for-woocommerce' ),
				'capability' => 'manage_options',
				'menu_slug'  => DMFWC::$DMFWC_PLUGIN_SLUG . '-license',
				'callback'   => function() {
					include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-license.php' );
				},
				'position'   => 4,
			],
		];
		
		return apply_filters( 'dmfwc_menu_pages', $menu_pages );
	}
	
	/**
	 * The tab key of a menu page: its slug without the plugin prefix ('dmfwc-settings' is 'settings').
	 *
	 * @param string $menu_slug The page's menu_slug.
	 *
	 * @return string
	 */
	private static function tab_key_from_slug( string $menu_slug ): string {
		return sanitize_key( preg_replace( '/^' . preg_quote( DMFWC::$DMFWC_PLUGIN_SLUG, '/' ) . '-/', '', $menu_slug ) );
	}
	
	/**
	 * The panels of the plugin page, one per tab, in render order.
	 *
	 * The plugin is a single admin page and every tab is a panel inside it, reached through
	 * admin.php?page=dmfwc#tab-<key>. The Dashboard comes first, then every page that
	 * 'dmfwc_menu_pages' registered, keyed by its slug without the prefix. A panel the current user
	 * lacks the capability for is left out, so its tab is left out too.
	 *
	 * @return array[] Keyed by tab key, each with a 'callback' that prints the panel.
	 */
	public function get_panels(): array {
		$panels = [];
		
		if( current_user_can( 'manage_woocommerce' ) ) {
			$panels['dashboard'] = [
				'callback' => function() {
					include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-dashboard.php' );
				},
			];
		}
		
		foreach( $this->get_menu_pages() as $menu_page ) {
			$key = self::tab_key_from_slug( (string) ( $menu_page['menu_slug'] ?? '' ) );
			
			if( 0 !== strpos( (string) ( $menu_page['menu_slug'] ?? '' ), DMFWC::$DMFWC_PLUGIN_SLUG . '-' ) || '' === $key || isset( $panels[ $key ] ) || empty( $menu_page['callback'] ) || ! current_user_can( $menu_page['capability'] ?? 'manage_options' ) ) {
				continue;
			}
			
			$panels[ $key ] = [ 'callback' => $menu_page['callback'] ];
		}
		
		return $panels;
	}
	
	/**
	 * Registers the main admin menu and its submenus for the plugin.
	 *
	 * The menu keeps one entry per tab, but they all open the one plugin page: each submenu link
	 * is admin.php?page=dmfwc#tab-<key>, which dmfwc-admin.js opens without a page load. The old
	 * admin.php?page=dmfwc-<key> addresses are sent there by redirect_legacy_pages().
	 * @return void This method does not return a value.
	 */
	public function admin_menu() {
		add_menu_page(
			__( 'Dashboard', 'discount-master-for-woocommerce' ),
			__( 'Discount Master', 'discount-master-for-woocommerce' ),
			'manage_woocommerce',
			DMFWC::$DMFWC_PLUGIN_SLUG,
			[
				$this,
				'load_plugin_page',
			],
			DMFWC::$DMFWC_PLUGIN_DIR_URL . 'admin/img/icon-dmfwc.png',
			100
		);

		add_submenu_page(
			DMFWC::$DMFWC_PLUGIN_SLUG,
			__( 'Dashboard', 'discount-master-for-woocommerce' ),
			__( 'Dashboard', 'discount-master-for-woocommerce' ),
			'manage_woocommerce',
			DMFWC::$DMFWC_PLUGIN_SLUG,
			[
				$this,
				'load_plugin_page',
			],
			0
		);

		foreach( $this->get_menu_pages() as $menu_page ) {
			$is_tab = 0 === strpos( (string) $menu_page['menu_slug'], DMFWC::$DMFWC_PLUGIN_SLUG . '-' );
			
			add_submenu_page(
				DMFWC::$DMFWC_PLUGIN_SLUG,
				$menu_page['page_title'],
				$menu_page['menu_title'],
				$menu_page['capability'],
				$is_tab ? 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '#tab-' . self::tab_key_from_slug( (string) $menu_page['menu_slug'] ) : $menu_page['menu_slug'],
				$is_tab ? '' : ( $menu_page['callback'] ?? '' ),
				$menu_page['position']
			);
		}
	}
	
	/**
	 * Sends the old per-tab addresses (admin.php?page=dmfwc-settings and the like) to the one plugin
	 * page, on the matching tab. Bookmarks, emails and links in older Pro versions keep working.
	 *
	 * Those pages are no longer registered, so WordPress refuses them; this runs on
	 * 'admin_page_access_denied', the last action before it does, because the refusal comes before
	 * 'admin_init'.
	 * @return void
	 */
	public function redirect_legacy_pages() {
		global $pagenow;

		if( 'admin.php' !== $pagenow ) {
			return;
		}
		
		$page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$base = DMFWC::$DMFWC_PLUGIN_SLUG . '-';
		
		if( 0 !== strpos( $page, $base ) || strlen( $page ) === strlen( $base ) ) {
			return;
		}
		
		$args = [];
		
		foreach( [ 'tab', 'post_id', 'discount_search', 'discount_status', 'per_page', 'paged' ] as $arg ) {
			if( isset( $_GET[ $arg ] ) && is_scalar( $_GET[ $arg ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only forwarded to the same screen, nothing is read from it here.
				$args[ $arg ] = rawurlencode( sanitize_text_field( wp_unslash( $_GET[ $arg ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}
		
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG ) ) . '#tab-' . substr( $page, strlen( $base ) ) );
		exit;
	}
	
	/**
	 * Prints the plugin page: the brand bar and tab rail, then every tab as a panel.
	 * Only the active tab's panel is visible; dmfwc-admin.js switches panels without a page load.
	 * @return void
	 */
	public function load_plugin_page() {
		$panels = $this->get_panels();
		
		$active_tab = in_array( sanitize_key( wp_unslash( $_GET['tab'] ?? '' ) ), [ 'add-discount', 'edit-discount' ], true ) ? 'discounts' : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		
		if( ! isset( $panels[ $active_tab ] ) ) {
			$active_tab = (string) key( $panels );
		}
		
		include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-app.php' );
	}
	
	/**
	 * Change WP_Query to search by post title
	 *
	 * @param $where
	 * @param $wp_query
	 *
	 * @return mixed|string
	 */
	public function title_filter( $where, $wp_query ) {
		global $wpdb;
		
		$search_term = $wp_query->get( 'search_by_title' );

		if ( ! empty( $search_term ) ) {
			$like   = '%' . $wpdb->esc_like( $search_term ) . '%';
			$where .= $wpdb->prepare( " AND {$wpdb->posts}.post_title LIKE %s", $like );
		}
		
		return $where;
	}
	
	/**
	 * Works out where to send a visit to WordPress's own list, add or edit screen of the rules.
	 *
	 * Rules are made, changed and deleted from the plugin's own page. The post type needs
	 * manage_woocommerce, but code that calls wp_delete_post() or WP_Query on it (a bulk delete tool, WP-CLI)
	 * still works; only the three native screens are closed. A request that carries an action (trash,
	 * delete, a bulk action) is left alone, so a tool that posts to those screens keeps working.
	 * @param WP_Screen $screen The screen being loaded.
	 * @return string The plugin page address to go to, or an empty string to leave the screen alone.
	 */
	public function get_native_screen_redirect( $screen ): string {
		if( ! $screen instanceof WP_Screen || DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' !== $screen->post_type ) {
			return '';
		}
		
		$action = sanitize_key( wp_unslash( $_REQUEST['action'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only to decide where to go, nothing is changed.
		$action = in_array( $action, [ '', '-1' ], true ) ? sanitize_key( wp_unslash( $_REQUEST['action2'] ?? '' ) ) : $action; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page   = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG );
		
		if( 'post' === $screen->base && 'add' === $screen->action ) {
			return $page . '&tab=add-discount#tab-discounts';
		}
		
		if( 'post' === $screen->base && 'edit' === $action ) {
			$post_id = absint( wp_unslash( $_GET['post'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			
			return $page . ( $post_id ? '&tab=edit-discount&post_id=' . $post_id : '' ) . '#tab-discounts';
		}
		
		if( 'edit' === $screen->base && ( '' === $action || '-1' === $action ) ) {
			return $page . '#tab-discounts';
		}
		
		return '';
	}
	
	/**
	 * Sends a visit to WordPress's own screens for the rules to the plugin's page.
	 * @param WP_Screen $screen The screen being loaded.
	 * @return void
	 */
	public function redirect_native_screens( $screen ): void {
		$url = $this->get_native_screen_redirect( $screen );
		
		if( '' !== $url ) {
			wp_safe_redirect( $url );
			exit;
		}
	}
	
	/**
	 * Creates DMFWC Discounts post type.
	 * @return void
	 */
	public function create_custom_post_type() {
		$labels = [
			'name'                  => _x( 'Discounts', 'Post Type General Name', 'discount-master-for-woocommerce' ),
			'singular_name'         => _x( 'Discount', 'Post Type Singular Name', 'discount-master-for-woocommerce' ),
			'menu_name'             => __( 'Discounts', 'discount-master-for-woocommerce' ),
			'name_admin_bar'        => __( 'Discounts', 'discount-master-for-woocommerce' ),
			'archives'              => __( 'Discount Archives', 'discount-master-for-woocommerce' ),
			'attributes'            => __( 'Discount Attributes', 'discount-master-for-woocommerce' ),
			'parent_item_colon'     => __( 'Parent Discount:', 'discount-master-for-woocommerce' ),
			'all_items'             => __( 'All Discounts', 'discount-master-for-woocommerce' ),
			'add_new_item'          => __( 'Add New Discount', 'discount-master-for-woocommerce' ),
			'add_new'               => __( 'Add New Discount', 'discount-master-for-woocommerce' ),
			'new_item'              => __( 'New Discount', 'discount-master-for-woocommerce' ),
			'edit_item'             => __( 'Edit Discount', 'discount-master-for-woocommerce' ),
			'update_item'           => __( 'Update Discount', 'discount-master-for-woocommerce' ),
			'view_item'             => __( 'View Discount', 'discount-master-for-woocommerce' ),
			'view_items'            => __( 'View Discounts', 'discount-master-for-woocommerce' ),
			'search_items'          => __( 'Search Discount', 'discount-master-for-woocommerce' ),
			'not_found'             => __( 'Not found', 'discount-master-for-woocommerce' ),
			'not_found_in_trash'    => __( 'Not found in Trash', 'discount-master-for-woocommerce' ),
			'featured_image'        => __( 'Featured Image', 'discount-master-for-woocommerce' ),
			'set_featured_image'    => __( 'Set featured image', 'discount-master-for-woocommerce' ),
			'remove_featured_image' => __( 'Remove featured image', 'discount-master-for-woocommerce' ),
			'use_featured_image'    => __( 'Use as featured image', 'discount-master-for-woocommerce' ),
			'insert_into_item'      => __( 'Insert into Discount', 'discount-master-for-woocommerce' ),
			'uploaded_to_this_item' => __( 'Uploaded to this Discount', 'discount-master-for-woocommerce' ),
			'items_list'            => __( 'Discounts list', 'discount-master-for-woocommerce' ),
			'items_list_navigation' => __( 'Discounts list navigation', 'discount-master-for-woocommerce' ),
			'filter_items_list'     => __( 'Filter Discounts list', 'discount-master-for-woocommerce' ),
		];
		
		$args = [
			'label'               => __( 'Discounts', 'discount-master-for-woocommerce' ),
			'description'         => __( 'Discounts Master for Woocommerce post type.', 'discount-master-for-woocommerce' ),
			'labels'              => $labels,
			'supports'            => [ 'title', 'page-attributes' ],
			'hierarchical'        => false,
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => false,
			'menu_position'       => 100,
			'menu_icon'           => DMFWC::$DMFWC_PLUGIN_DIR_URL . 'admin/img/icon-dmfwc.png',
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => false,
			'can_export'          => true,
			'has_archive'         => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'rewrite'             => false,
			'capability_type'     => 'post',
			'capabilities'        => [
				'edit_posts'             => 'manage_woocommerce',
				'edit_others_posts'      => 'manage_woocommerce',
				'publish_posts'          => 'manage_woocommerce',
				'read_private_posts'     => 'manage_woocommerce',
				'delete_posts'           => 'manage_woocommerce',
				'delete_private_posts'   => 'manage_woocommerce',
				'delete_published_posts' => 'manage_woocommerce',
				'delete_others_posts'    => 'manage_woocommerce',
				'edit_private_posts'     => 'manage_woocommerce',
				'edit_published_posts'   => 'manage_woocommerce',
				'create_posts'           => 'manage_woocommerce',
			],
			'map_meta_cap'        => true,
			'show_in_rest'        => false,
		];
		
		register_post_type( DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts', $args );
	}
	
	/**
	 * Clears the active rules cache when a rule is trashed, restored, deleted or changes status
	 * by any route (WordPress's own screens, WP-CLI, another plugin), so it takes effect at once.
	 * Trash and restore go through wp_update_post(), so transition_post_status covers them.
	 * @param int|string   $post_id_or_status The post ID (deleted_post) or the new status (transition_post_status).
	 * @param mixed        $old_status        The post (deleted_post) or the old status (transition_post_status).
	 * @param WP_Post|null $post              The post (transition_post_status only).
	 * @return void
	 */
	public function clear_active_discounts_cache( $post_id_or_status = 0, $old_status = null, $post = null ): void {
		$post = $post instanceof WP_Post ? $post : $old_status;
		
		if( $post instanceof WP_Post && DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' === $post->post_type ) {
			delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
			DMFWC_Helper::clear_shipping_rates_cache();
		}
	}

	/**
	 * Clears the active rules cache when a rule's settings meta is added, updated or deleted by any
	 * route (update_post_meta() from another plugin, WP-CLI, REST, a sync tool), so it takes effect at once.
	 * Only public dmfwc_ keys count: the _dmfwc_usage_* counters change on every order and must not clear it.
	 * @param int|int[] $meta_id   The meta ID, or IDs on deleted_post_meta.
	 * @param int       $object_id The post ID.
	 * @param string    $meta_key  The meta key.
	 * @return void
	 */
	public function clear_active_discounts_cache_on_meta( $meta_id, int $object_id, string $meta_key ): void {
		if( 0 !== strpos( $meta_key, DMFWC::$DMFWC_PLUGIN_SLUG . '_' ) ) {
			return;
		}

		if( DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' !== get_post_type( $object_id ) ) {
			return;
		}

		delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		DMFWC_Helper::clear_shipping_rates_cache();
	}

	/**
	 * Shows custom notifications on admin panel
	 * @return void
	 */
	public function admin_notices() {
		global $post;
		
		$discounts_post_type = DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts';

		if ( isset( $post ) && $discounts_post_type === $post->post_type && 'trash' !== $post->post_status ) {
			$errors = get_post_meta( $post->ID, DMFWC::$DMFWC_PLUGIN_SLUG . '_admin_notices', true );
			
			if( !empty( $errors ) ) {
				foreach( $errors as $error ) {
					?>
                    <div class="notice notice-error is-dismissible">
                        <p><?php echo esc_html( $error->get_error_message() ); ?></p>
                    </div>
					<?php
				}
			}
		}
	}
	
	/**
	 * Adds the design system's .pwp-page-btn/.active classes to paginate_links() markup.
	 *
	 * Core owns the page-numbers/current/dots classes and has no filter to add custom ones
	 * while the links are being built, so they are injected into the finished <a>/<span>
	 * tags here instead.
	 *
	 * @param string $html HTML containing <a>/<span> elements with a "page-numbers" class.
	 *
	 * @return string
	 */
	public static function add_pagination_btn_classes( string $html ): string {
		return preg_replace_callback(
			'/<(a|span)([^>]*)>/',
			function( $tag_matches ) {
				if( false === strpos( $tag_matches[2], 'page-numbers' ) || false !== strpos( $tag_matches[2], 'dots' ) ) {
					return $tag_matches[0];
				}

				$attributes = preg_replace_callback(
					'/class="([^"]*)"/',
					function( $class_matches ) {
						$classes = $class_matches[1] . ' pwp-page-btn';

						if( false !== strpos( $class_matches[1], 'current' ) ) {
							$classes .= ' active';
						}

						return 'class="' . $classes . '"';
					},
					$tag_matches[2]
				);

				return '<' . $tag_matches[1] . $attributes . '>';
			},
			$html
		);
	}

	/**
	 * Renders a field.
	 *
	 * @param $args
	 *
	 * @return void
	 */
	public static function render_field( $args ) {
		$defaults = [
			'type'              => '',
			'id'                => '',
			'name'              => '',
			'class'             => '',
			'wrapper_class'     => '',
			'label'             => '',
			'description'       => '',
			'placeholder'       => '',
			'options'           => [],
			'custom_attributes' => '',
		];
		
		$args = apply_filters( 'dmfwc_render_field_args', wp_parse_args( $args, $defaults ) );
		
		$field_type = sanitize_file_name( $args['type'] );
		$field_file = DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/fields/content-' . $field_type . '.php';

		if ( '' === $field_type || ! file_exists( $field_file ) ) {
			return;
		}

		include $field_file;
	}

	/**
	 * HTML tags allowed inside a discount description.
	 *
	 * The description is authored in a plain textarea - there is no rich-text editor on
	 * this screen - and is customer-facing, so whatever an admin types is run through
	 * wp_kses() with this list before it is stored. The set is deliberately small:
	 * emphasis, line breaks, links, lists, and a class/style hook on span and p for
	 * styling. wp_kses() filters the style attribute itself through safecss_filter_attr().
	 *
	 * content-tab-general.php builds the field description from these same keys, so a
	 * tag added here is documented in the UI automatically.
	 *
	 * @return array Tag => allowed attributes, in wp_kses() format.
	 */
	public static function get_allowed_description_html(): array {
		$allowed_html = [
			'strong' => [],
			'em'     => [],
			'u'      => [],
			'br'     => [],
			'a'      => [
				'href'   => [],
				'title'  => [],
				'target' => [],
				'rel'    => [],
			],
			'span'   => [
				'class' => [],
				'style' => [],
			],
			'p'      => [
				'class' => [],
				'style' => [],
			],
			'ul'     => [
				'class' => [],
				'style' => [],
			],
			'ol'     => [
				'class' => [],
				'style' => [],
			],
			'li'     => [
				'class' => [],
				'style' => [],
			],
		];

		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_allowed_description_html', $allowed_html );
	}

	/**
	 * Get the current user's admin colour scheme.
	 * Returns 'light', 'dark', or 'auto' (auto follows the OS via CSS, so no
	 * body theme class is emitted for it).
	 *
	 * @return string
	 */
	public static function get_admin_theme() {
		$theme = get_user_meta( get_current_user_id(), 'dmfwc_admin_theme', true );

		return in_array( $theme, [ 'light', 'dark' ], true ) ? $theme : 'auto';
	}

	/**
	 * Adds the PrecisionWP root and theme classes to the admin <body> on this plugin's screens.
	 *
	 * pwp-app goes on <body> as well as on the app wrapper so that body-level chrome selectors
	 * and component selectors both resolve. The 'auto' theme emits no class, leaving the
	 * prefers-color-scheme block in PrecisionWP.css in charge.
	 *
	 * @param string $classes Space-separated body classes.
	 *
	 * @return string
	 */
	public function admin_body_class( $classes ) {
		$current_screen = get_current_screen();

		if ( $current_screen && false !== strpos( $current_screen->base, 'dmfwc' ) ) {
			$classes .= ' pwp-app';

			$theme = self::get_admin_theme();

			if( 'light' === $theme || 'dark' === $theme ) {
				$classes .= ' pwp-theme-' . $theme;
			}
		}

		return $classes;
	}
	
	/**
	 * The old, unprefixed admin AJAX action, kept for one release so an admin tab left open across
	 * the update keeps working.
	 *
	 * Another plugin may post the same plain name, so this answers only requests whose callback is
	 * one of ours and stays silent otherwise, leaving the request to that plugin's own handler.
	 * Remove it, with its hook in includes/class-dmfwc.php, in the release after. The list must
	 * match the cases in admin_ajax_endpoint().
	 *
	 * @return void
	 */
	public function legacy_admin_ajax_endpoint(): void {
		$callbacks = [ 'activate_discounts', 'check_product_rules', 'deactivate_discounts', 'delete_discounts', 'duplicate_discount', 'import_discounts', 'list_discounts', 'populate_discount_fields', 'preview_discount_conditions', 'save_discount', 'save_settings', 'save_theme', 'search', 'update_discounts_menu_order' ];

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Only routes the request; admin_ajax_endpoint() checks the capability and the nonce.
		$callback = sanitize_key( wp_unslash( $_POST['callback'] ?? '' ) );

		if( !in_array( $callback, $callbacks, true ) ) {
			return;
		}

		$this->admin_ajax_endpoint();
	}

	/**
	 * DMFWC ajax endpoint.
	 * @return void
	 * @throws Exception
	 */
	public function admin_ajax_endpoint() {
		if( !current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( new WP_Error( 'unauthorized', __( 'You are not authorized to access this page.', 'discount-master-for-woocommerce' ) ) );
		}
		
		$callback = sanitize_key( wp_unslash( $_POST['callback'] ?? '' ) );
		
		switch( $callback ) {
			case 'search':
			{
				$data_search = sanitize_text_field( wp_unslash( $_POST['data']['search'] ?? '' ) );
				
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_' . $data_search ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$args = [
					'data' => [
						'search'         => $data_search,
						'postsPerPage'   => absint( wp_unslash( $_POST['data']['postsPerPage'] ?? '10' ) ),
						'page'           => absint( wp_unslash( $_POST['data']['page'] ?? '1' ) ),
						'term'           => sanitize_text_field( wp_unslash( $_POST['data']['term'] ?? '' ) ),
						'selectedValues' => sanitize_text_field( wp_unslash( $_POST['data']['selectedValues'] ?? '' ) ),
					],
				];
				
				$response = $this->free_search( $args );

				break;
			}
			case 'list_discounts':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_list_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );

					break;
				}

				$search   = sanitize_text_field( wp_unslash( $_POST['data']['search'] ?? '' ) );
				$per_page = absint( wp_unslash( $_POST['data']['perPage'] ?? 10 ) );
				$paged    = absint( wp_unslash( $_POST['data']['paged'] ?? 1 ) );
				$status   = sanitize_key( wp_unslash( $_POST['data']['status'] ?? '' ) );

				$response = $this->list_discounts( $search, $per_page, $paged, $status );

				break;
			}
			case 'save_discount':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_save_discount_nonce' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$post_id       = sanitize_text_field( wp_unslash( $_POST['data']['postId'] ?? '' ) );
				$raw_form_data = isset( $_POST['data']['formData'] ) ? wp_unslash( $_POST['data']['formData'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$response      = self::form_data_too_large_error( is_string( $raw_form_data ) ? $raw_form_data : '' );

				if( is_wp_error( $response ) ) {
					break;
				}
				
				parse_str( $raw_form_data, $form_data );

				$content_key = DMFWC::$DMFWC_PLUGIN_SLUG . '_post_content';
				$notes_key   = DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_notes';
				$free_text   = array_intersect_key(
					$form_data,
					[
						$content_key => true,
						$notes_key   => true,
					]
				);

				$sanitized_form_data = map_deep( array_diff_key( $form_data, $free_text ), 'sanitize_text_field' );

				if( isset( $free_text[ $content_key ] ) && is_string( $free_text[ $content_key ] ) ) {
					$sanitized_form_data[ $content_key ] = $free_text[ $content_key ];
				}

				if( isset( $free_text[ $notes_key ] ) && is_string( $free_text[ $notes_key ] ) ) {
					$sanitized_form_data[ $notes_key ] = sanitize_textarea_field( $free_text[ $notes_key ] );
				}

				$response = $this->save_discount( $post_id, wp_slash( $sanitized_form_data ) );

				break;
			}
			case 'preview_discount_conditions':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_preview_discount_conditions' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );

					break;
				}

				$product_id    = absint( wp_unslash( $_POST['data']['productId'] ?? 0 ) );
				$discount_id   = absint( wp_unslash( $_POST['data']['postId'] ?? 0 ) );
				$raw_form_data = isset( $_POST['data']['formData'] ) ? wp_unslash( $_POST['data']['formData'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$response      = self::form_data_too_large_error( is_string( $raw_form_data ) ? $raw_form_data : '' );

				if( is_wp_error( $response ) ) {
					break;
				}

				parse_str( $raw_form_data, $form_data );

				$response = $this->preview_discount_conditions( $product_id, map_deep( $form_data, 'sanitize_text_field' ), $discount_id );

				break;
			}
			case 'check_product_rules':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_check_product_rules' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );

					break;
				}

				$response = $this->check_product_rules( absint( wp_unslash( $_POST['data']['productId'] ?? 0 ) ) );

				break;
			}
			case 'delete_discounts':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_delete_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via absint/sanitize_text_field below.
				$post_ids = isset( $_POST['data']['postIds'] ) ? wp_unslash( $_POST['data']['postIds'] ) : '';
				
				if( is_array( $post_ids ) ) {
					$post_ids = array_map( 'absint', $post_ids );
				} else {
					$post_ids = [ sanitize_text_field( $post_ids ) ];
				}
				
				if( empty( $post_ids ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty post ids.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->delete_discounts( $post_ids, 1 === absint( wp_unslash( $_POST['data']['force'] ?? 0 ) ) );

				break;
			}
			case 'restore_discounts':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_restore_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );

					break;
				}

				$post_ids = array_map( 'absint', (array) wp_unslash( $_POST['data']['postIds'] ?? [] ) );

				if( empty( $post_ids ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty post ids.', 'discount-master-for-woocommerce' ) );

					break;
				}

				$response = $this->restore_discounts( $post_ids );

				break;
			}
			case 'populate_discount_fields':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_populate_discount_fields' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$discount_id = absint( wp_unslash( $_POST['data']['discountId'] ?? '' ) );
				
				if( empty( $discount_id ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty discount id.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->populate_discount_fields( $discount_id );
				
				break;
			}
			case 'update_discounts_menu_order':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_menu_order_security' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$discount_ids = array_map( 'absint', wp_unslash( $_POST['data']['discountIds'] ?? [] ) );
				$offset       = absint( wp_unslash( $_POST['data']['offset'] ?? 0 ) );
				$filtered     = 1 === absint( wp_unslash( $_POST['data']['filtered'] ?? 0 ) );

				if( empty( $discount_ids ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty discount ids.', 'discount-master-for-woocommerce' ) );

					break;
				}

				$response = $this->update_discounts_menu_order( $discount_ids, $offset, $filtered );
				
				break;
			}
			case 'activate_discounts':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_activate_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$post_ids = array_map( 'absint', wp_unslash( $_POST['data']['postIds'] ?? [] ) );
				
				if( empty( $post_ids ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty post ids.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->activate_discounts( $post_ids );
				
				break;
			}
			case 'deactivate_discounts':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_deactivate_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$post_ids = array_map( 'absint', wp_unslash( $_POST['data']['postIds'] ?? [] ) );
				
				if( empty( $post_ids ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty post ids.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->deactivate_discounts( $post_ids );
				
				break;
			}
			case 'save_settings':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_save_settings' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				if( !current_user_can( 'manage_woocommerce' ) ) {
					$response = new WP_Error( 'insufficient_permissions', __( 'You do not have permission to save settings.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$raw_form_data = isset( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$response      = self::form_data_too_large_error( is_string( $raw_form_data ) ? $raw_form_data : '' );

				if( is_wp_error( $response ) ) {
					break;
				}
				
				parse_str( $raw_form_data, $form_data );
				
				$sanitized_form_data = map_deep( $form_data, 'sanitize_text_field' );
				
				$response = $this->save_settings( $sanitized_form_data ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				
				break;
			}
			case 'reset_rule_usage':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_reset_rule_usage' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );

					break;
				}

				$response = $this->reset_rule_usage( absint( wp_unslash( $_POST['data']['postId'] ?? 0 ) ) );

				break;
			}
			case 'duplicate_discount':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_duplicate_discount' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$post_id = absint( wp_unslash( $_POST['data']['postId'] ?? 0 ) );
				
				if( empty( $post_id ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty post ID.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->duplicate_discount( $post_id );
				
				break;
			}
			case 'import_discounts':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_import_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				if( !current_user_can( 'manage_options' ) ) {
					$response = new WP_Error( 'insufficient_permissions', __( 'You do not have permission to import discounts.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				if( !isset( $_FILES['file'] ) ) {
					$response = new WP_Error( 'invalid_file', __( 'Invalid file.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$uploaded_file = [
					'name'     => sanitize_file_name( $_FILES['file']['name'] ?? '' ),
					'type'     => sanitize_mime_type( $_FILES['file']['type'] ?? '' ),
					'tmp_name' => $_FILES['file']['tmp_name'] ?? '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- PHP writes this path, and wp_handle_upload() validates it with is_uploaded_file(). Altering it here only breaks it.
					'error'    => absint( $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE ),
					'size'     => absint( $_FILES['file']['size'] ?? 0 ),
				];
				
				if( UPLOAD_ERR_OK !== $uploaded_file['error'] ) {
					$response = new WP_Error( 'invalid_file', __( 'Invalid file.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$file_type = wp_check_filetype_and_ext( $uploaded_file['tmp_name'], $uploaded_file['name'] );
				
				if( !$file_type['ext'] || 'csv' !== strtolower( $file_type['ext'] ) ) {
					$response = new WP_Error( 'invalid_file_type', __( 'Invalid file type.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->import_discounts( $uploaded_file );
				
				break;
			}
			case 'save_theme':
			{
				if( !isset( $_POST['security'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_save_theme' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );

					break;
				}

				$theme = sanitize_key( wp_unslash( $_POST['theme'] ?? '' ) );

				if( !in_array( $theme, [ 'light', 'dark', 'auto' ], true ) ) {
					$response = new WP_Error( 'invalid_theme', __( 'Invalid theme.', 'discount-master-for-woocommerce' ) );

					break;
				}

				update_user_meta( get_current_user_id(), 'dmfwc_admin_theme', $theme );

				$response = [
					'success' => true,
					'data'    => [ 'theme' => $theme ],
				];

				break;
			}
			default:
			{
				$response = new WP_Error( 'invalid_callback', __( 'Invalid callback.', 'discount-master-for-woocommerce' ) );
			}
		}
		
		if ( is_wp_error( $response ) ) {
			wp_send_json_error( self::format_error_response( $response ) );
		}

		if ( empty( $response['success'] ) ) {
			wp_send_json_error( $response );
		}

		wp_send_json_success( $response['data'] );
	}

	/**
	 * Sets a rule's "Used X of Y" count back to zero from the rules list.
	 *
	 * @param int $post_id The rule's post ID.
	 *
	 * @return WP_Error|array
	 */
	public function reset_rule_usage( int $post_id ) {
		if( !current_user_can( 'manage_woocommerce' ) ) {
			return new WP_Error( 'unauthorized', __( 'You are not authorized to access this page.', 'discount-master-for-woocommerce' ) );
		}

		if( !DMFWC_Usage::reset_usage_count( $post_id ) ) {
			return new WP_Error( 'invalid_post', __( 'This is not a discount rule.', 'discount-master-for-woocommerce' ) );
		}

		$usage_limit = absint( get_post_meta( $post_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_usage_limit', true ) );

		return [
			'success' => true,
			'data'    => [
				'message'   => __( 'Usage count reset.', 'discount-master-for-woocommerce' ),
				/* translators: 1: number of orders the rule has been used on, 2: the rule's usage limit. */
				'usageText' => sprintf( __( 'Used %1$s of %2$s', 'discount-master-for-woocommerce' ), number_format_i18n( 0 ), number_format_i18n( $usage_limit ) ),
				'orders'    => number_format_i18n( 0 ),
			],
		];
	}

	/**
	 * Refuses a serialized form that holds more fields than PHP will read.
	 *
	 * parse_str() stops at max_input_vars (1000 by default) and drops the rest without a word, so
	 * a rule aimed at a long list of products or categories would save only part of it. Counting
	 * the fields first lets the editor say so instead of saving an incomplete rule.
	 *
	 * @param string $raw_form_data The form as sent by jQuery's serialize().
	 *
	 * @return WP_Error|null An error when the form is too large, null when it fits.
	 */
	public static function form_data_too_large_error( string $raw_form_data ): ?WP_Error {
		$limit = (int) ini_get( 'max_input_vars' );

		if( $limit < 1 || '' === $raw_form_data ) {
			return null;
		}

		$separators = (string) ini_get( 'arg_separator.input' );
		$separators = '' === $separators ? '&' : $separators;
		$fields     = count( preg_split( '/[' . preg_quote( $separators, '/' ) . ']/', $raw_form_data, -1, PREG_SPLIT_NO_EMPTY ) );

		if( $fields <= $limit ) {
			return null;
		}

		return new WP_Error(
			'too_many_form_fields',
			sprintf(
				/* translators: 1: number of form fields sent, 2: the server's max_input_vars limit. */
				__( 'This form has too many selections to save (%1$d fields, the server accepts %2$d). Nothing was saved. Remove some selections, or ask your host to raise max_input_vars.', 'discount-master-for-woocommerce' ),
				$fields,
				$limit
			)
		);
	}

	/**
	 * Flattens a WP_Error into the shape the admin scripts expect.
	 *
	 * wp_send_json_error() keeps only the code and the message, and the save routine needs to
	 * say more than that: which step and which repeater row each failure belongs to. Building
	 * the payload here keeps the existing list of code and message pairs and folds whatever
	 * else the error carries into the same entry.
	 *
	 * @param WP_Error $error The error to convert.
	 *
	 * @return array
	 */
	private static function format_error_response( WP_Error $error ): array {
		$result = [];

		foreach( $error->get_error_codes() as $code ) {
			$entry = [
				'code'    => $code,
				'message' => $error->get_error_message( $code ),
			];

			$data = $error->get_error_data( $code );

			if( is_array( $data ) ) {
				$entry = array_merge( $entry, $data );
			}

			$result[] = $entry;
		}

		return $result;
	}
	
	/**
	 * Free search.
	 *
	 * @param $posted_data
	 *
	 * @return WP_Error|array
	 */
	public function free_search( $posted_data ) {
		$data_search = $posted_data['data']['search'] ?? 0;
		
		if( empty( $data_search ) ) {
			return new WP_Error( 'empty_data', __( 'Empty search query.', 'discount-master-for-woocommerce' ) );
		}
		
		$posts_per_page = isset( $posted_data['data']['postsPerPage'] ) ? absint( $posted_data['data']['postsPerPage'] ) : 10;
		$page           = isset( $posted_data['data']['page'] ) ? absint( $posted_data['data']['page'] ) : 1;
		switch( $data_search ) {
			case 'products':
			{
				$posts             = [];
				$returned_products = [];
				$searched_term     = $posted_data['data']['term'] ?? '';
				$found_posts       = 0;
				$max_num_pages     = 1;
				
				if( empty( $found_posts ) ) {
					$args = [
						'post_type'        => [ 'product', 'product_variation' ],
						'post_status'      => [ 'publish', 'future', 'draft', 'private' ],
						'posts_per_page'   => $posts_per_page,
						'offset'           => ( $page - 1 ) * $posts_per_page,
						'paged'            => $page,
						'orderby'          => 'title',
						'order'            => 'ASC',
						'suppress_filters' => false,
						'fields'           => 'ids',
					];
					
					if( !empty( $searched_term ) ) {
						$matched_ids      = array_filter( array_map( 'absint', WC_Data_Store::load( 'product' )->search_products( $searched_term, '', true, true, 1000 ) ) );
						$args['post__in'] = !empty( $matched_ids ) ? $matched_ids : [ 0 ];
					}
					$query = new WP_Query( $args );
					
					if( $query->have_posts() ) {
						$posts         = $query->posts;
						$max_num_pages = $query->max_num_pages;
						$found_posts   = $query->found_posts;
					}
				}
				
				ob_start();
				
				if( !empty( $posts ) ) {
					?>
                    <ul class="results">
						<?php
						$selected_values = isset( $posted_data['data']['selectedValues'] ) ? explode( ',', $posted_data['data']['selectedValues'] ) : [];
						$selected_map    = array_flip( $selected_values );
						
						$products_indexed = [];
						foreach( $posts as $batch_id ) {
							$product_obj = wc_get_product( $batch_id );
							if( false !== $product_obj ) {
								$products_indexed[ $batch_id ] = $product_obj;
							}
						}
						foreach( $posts as $product_post_id ) {
							if( !isset( $products_indexed[ $product_post_id ] ) ) {
								continue;
							}
							
							$product      = $products_indexed[ $product_post_id ];
							$is_selected  = isset( $selected_map[ $product_post_id ] );
							$product_type = $product->get_type();
							$product_type = str_replace( '_', ' ', $product_type );
							$product_type = ucwords( $product_type );
							$post_title   = $product->get_name();
							$status_obj   = 'publish' !== $product->get_status() ? get_post_status_object( $product->get_status() ) : null;
							$status_label = $status_obj ? ' (' . $status_obj->label . ')' : '';
							?>
                            <li data-post_id="<?php echo esc_attr( $product_post_id ); ?>"<?php echo $is_selected ? ' class="selected" ' : ''; ?>>
                                (<?php echo esc_html( $product_post_id ); ?>) <?php echo esc_html( $product_type ) . ': ' . esc_html( $post_title . $status_label ); ?>
                            </li>
							<?php
							if( $is_selected ) {
								$returned_products[ $product_post_id ] = $post_title;
							}
						}
						?>
                    </ul>
					<?php
					$pagination_args = [
						'base'      => '',
						'format'    => '',
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
						'total'     => $max_num_pages,
						'current'   => $page,
						'type'      => 'list',
						'mid_size'  => 3,
						'data'      => [
							'search'         => $posted_data['data']['search'],
							'term'           => $searched_term,
							'posts_per_page' => $posts_per_page,
							'found_posts'    => $found_posts,
						],
					];
					
					echo wp_kses( (string) paginate_links( $pagination_args ), DMFWC_Helper::get_wp_kses_allowed_html() );
				} else {
					?>
                    <div class="pwp-alert pwp-alert-info">
                        <p><?php echo esc_html__( 'No products found.', 'discount-master-for-woocommerce' ); ?></p>
                    </div>
					<?php
				}
				
				$html = ob_get_clean();
				
				wp_reset_postdata();
				
				$response = [
					'success' => true,
					'data'    => [
						'html'           => $html,
						'selectedValues' => [ $returned_products ],
					],
				];
				
				break;
			}
			case 'product_tag':
			case 'product_cat':
			{
				$returned_terms = [];
				$args           = [
					'taxonomy'   => $data_search,
					'hide_empty' => false,
					'orderby'    => 'name',
					'order'      => 'ASC',
					'number'     => $posts_per_page,
					'offset'     => ( $page - 1 ) * $posts_per_page,
					'search'     => $posted_data['data']['term'] ?? '',
				];

				$count_args = array_merge( $args, [ 'fields' => 'count' ] );

				unset( $count_args['number'], $count_args['offset'], $count_args['orderby'], $count_args['order'] );

				$terms       = get_terms( $args );
				$total_terms = (int) get_terms( $count_args );
				
				ob_start();
				
				if( !empty( $terms ) ) {
					?>
                    <ul class="results">
						<?php
						$selected_values = isset( $posted_data['data']['selectedValues'] ) ? explode( ',', $posted_data['data']['selectedValues'] ) : [];
						
						$selected_map = array_flip( $selected_values );
						
						foreach( $terms as $term ) {
							$is_selected = isset( $selected_map[ $term->term_id ] );
							?>
                            <li data-post_id="<?php echo esc_attr( $term->term_id ); ?>"<?php echo $is_selected ? ' class="selected"' : ''; ?>>
                                (<?php echo esc_html( $term->term_id ); ?>) <?php echo esc_html( $term->name ); ?>
                            </li>
							<?php
							if( $is_selected ) {
								$returned_terms[ $term->term_id ] = $term->name;
							}
						}
						?>
                    </ul>
					<?php
					$pagination_args = [
						'base'      => '',
						'format'    => '',
						'prev_text' => '&laquo;',
						'next_text' => '&raquo;',
						'total'     => ceil( $total_terms / $posts_per_page ),
						'current'   => $page,
						'type'      => 'list',
						'mid_size'  => 1,
						'data'      => [
							'search'         => $posted_data['data']['search'],
							'term'           => $posted_data['data']['term'],
							'posts_per_page' => $posts_per_page,
							'found_posts'    => $total_terms,
						],
					];
					
					echo wp_kses( (string) paginate_links( $pagination_args ), DMFWC_Helper::get_wp_kses_allowed_html() );
				} else {
					?>
                    <div class="pwp-alert pwp-alert-info">
                        <p><?php echo esc_html__( 'No terms found.', 'discount-master-for-woocommerce' ); ?></p>
                    </div>
					<?php
				}
				
				$html = ob_get_clean();
				
				wp_reset_postdata();
				
				$response = [
					'success' => true,
					'data'    => [
						'html'           => $html,
						'selectedValues' => [ $returned_terms ],
					],
				];
				
				break;
			}
			case 'shipping_methods':
			{
				$term                      = (string) ( $posted_data['data']['term'] ?? '' );
				$rows                      = [];
				$returned_shipping_methods = [];
				$selected_values           = isset( $posted_data['data']['selectedValues'] ) ? explode( ',', $posted_data['data']['selectedValues'] ) : [];

				foreach( DMFWC_Helper::get_shipping_zones() as $shipping_zone ) {
					foreach( $shipping_zone['shipping_methods'] as $shipping_method ) {
						$label = DMFWC_Helper::get_shipping_method_label( $shipping_zone, $shipping_method );

						if( !DMFWC_Helper::label_matches_term( $label, $term ) ) {
							continue;
						}

						$id   = $shipping_zone['zone_id'] . ':' . $shipping_method->id . ':' . $shipping_method->instance_id;
						$rows[] = [
							'id'       => $id,
							'label'    => $label,
							'selected' => in_array( $id, $selected_values, true ),
						];
					}
				}

				if( !empty( $rows ) ) {
					ob_start();
					?>
                    <ul class="results">
						<?php
						foreach( $rows as $row ) {
							?>
                            <li data-post_id="<?php echo esc_attr( $row['id'] ); ?>"<?php echo $row['selected'] ? ' class="selected"' : ''; ?>>
								<?php echo esc_html( $row['label'] ); ?>
                            </li>
							<?php
							if( $row['selected'] ) {
								$returned_shipping_methods[] = $row['id'];
							}
						}
						?>
                    </ul>
					<?php
				} else {
					?>
                    <div class="pwp-alert pwp-alert-info">
                        <p><?php echo esc_html__( 'No shipping methods found.', 'discount-master-for-woocommerce' ); ?></p>
                    </div>
					<?php
				}
				
				$html = ob_get_clean();
				
				$response = [
					'success' => true,
					'data'    => [
						'html'           => $html,
						'selectedValues' => [ $returned_shipping_methods ],
					],
				];
				
				break;
			}
			default:
			{
				$response = new WP_Error( 'invalid_search', __( 'Invalid search.', 'discount-master-for-woocommerce' ) );
				
				break;
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_search', $response, $posted_data );
	}
	
	/**
	 * Checks the tiers of a tiered pricing row: every tier needs a whole minimum quantity of 1 or
	 * more, no two tiers may start at the same quantity, and a percentage tier cannot pass 100.
	 * The editor posts a blank hidden template row first, which is skipped. Errors carry no field, so the editor marks the whole action row.
	 *
	 * @param int|string $key     The action row number.
	 * @param array      $min_qty The tier minimum quantities of the row.
	 * @param array      $types   The tier types ('percentage' or 'fixed') of the row.
	 * @param array      $amounts The tier amounts of the row.
	 * @param array      $errors  The errors so far, added to by reference.
	 *
	 * @return void
	 */
	private function validate_tier_rows( $key, array $min_qty, array $types, array $amounts, array &$errors ): void {
		$seen  = [];
		$n     = 0;
		$first = array_key_first( $min_qty );

		foreach( $min_qty as $t => $qty ) {
			if( $t === $first && '' === trim( (string) $qty ) && '' === trim( (string) ( $amounts[ $t ] ?? '' ) ) ) {
				continue;
			}

			++$n;

			$qty = trim( (string) $qty );

			if( '' === $qty ) {
				/* translators: %d: position of the tier in the list. */
				$message = sprintf( __( 'Tier %d needs a quantity.', 'discount-master-for-woocommerce' ), $n );
				$code    = 'empty_discount_actions_tier_qty';
			} elseif( !preg_match( '/^\d+$/', $qty ) || 1 > (int) $qty ) {
				/* translators: %d: position of the tier in the list. */
				$message = sprintf( __( 'Tier %d quantity must be a whole number of 1 or more.', 'discount-master-for-woocommerce' ), $n );
				$code    = 'invalid_discount_actions_tier_qty';
			} elseif( isset( $seen[ (int) $qty ] ) ) {
				/* translators: %d: the minimum quantity two tiers share. */
				$message = sprintf( __( 'Two tiers start at %d.', 'discount-master-for-woocommerce' ), (int) $qty );
				$code    = 'duplicate_discount_actions_tier_qty';
			} else {
				$seen[ (int) $qty ] = true;

				$amount = is_scalar( $amounts[ $t ] ?? '' ) ? trim( (string) ( $amounts[ $t ] ?? '' ) ) : '';

				if( '' === $amount ) {
					/* translators: %d: position of the tier in the list. */
					$message = sprintf( __( 'Tier %d needs an amount.', 'discount-master-for-woocommerce' ), $n );
					$code    = 'empty_discount_actions_tier_amount';
				} elseif( !is_numeric( $amount ) ) {
					/* translators: %d: position of the tier in the list. */
					$message = sprintf( __( 'Tier %d amount must be a number.', 'discount-master-for-woocommerce' ), $n );
					$code    = 'invalid_discount_actions_tier_amount';
				} elseif( 'fixed' === ( $types[ $t ] ?? 'percentage' ) && is_numeric( $amount ) && 0 > (float) $amount ) {
					/* translators: %d: position of the tier in the list. */
					$message = sprintf( __( 'Tier %d amount cannot be negative.', 'discount-master-for-woocommerce' ), $n );
					$code    = 'invalid_discount_actions_tier_amount';
				} elseif( 'fixed' !== ( $types[ $t ] ?? 'percentage' ) && is_numeric( $amount ) && ( 0 > (float) $amount || 100 < (float) $amount ) ) {
					/* translators: %d: position of the tier in the list. */
					$message = sprintf( __( 'Tier %d percentage must be between 0 and 100.', 'discount-master-for-woocommerce' ), $n );
					$code    = 'invalid_discount_actions_tier_percentage';
				} else {
					continue;
				}
			}

			$errors[] = [ 'code' => $code, 'message' => $message, 'tab' => 'actions', 'row' => $key, 'field' => '' ];
		}
		if( 0 === $n ) {
			$errors[] = [ 'code' => 'empty_discount_actions_tiers', 'message' => __( 'Please add at least one pricing tier.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => '' ];
		}
	}

	/**
	 * Refuses an amount that cannot be a sensible discount: a percentage under 0 or over 100, or a
	 * fixed amount below 0. An empty or non-numeric amount is left to the checks around it.
	 *
	 * @param string $action    The action type of the row.
	 * @param int    $key       The row number.
	 * @param array  $form_data The editor form.
	 * @param array  $errors    The errors so far, added to by reference.
	 *
	 * @return void
	 */
	private function validate_action_amount_range( string $action, $key, array $form_data, array &$errors ): void {
		$amount = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ?? '';

		if( !is_numeric( $amount ) ) {
			return;
		}

		$amount     = (float) $amount;
		$field      = DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount[]';
		$percentage = false !== strpos( $action, 'percentage' );

		if( $percentage && ( $amount < 0 || $amount > 100 ) ) {
			$errors[] = [ 'code' => 'invalid_discount_actions_percentage', 'message' => __( 'Percentage must be between 0 and 100.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => $field ];
		} elseif( !$percentage && $amount < 0 ) {
			$errors[] = [ 'code' => 'invalid_discount_actions_amount', 'message' => __( 'Discount amount cannot be negative.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => $field ];
		}
	}

	/**
	 * Saves or updates discount data for a specific post ID based on the provided form data.
	 * Validates input data and ensures required fields are properly filled out before saving or updating.
	 * Includes processing conditions, actions, and metadata for the discount.
	 *
	 * Every field is checked before anything is written, and all the failures are reported
	 * together rather than one per attempt. The returned WP_Error carries them under an
	 * 'errors' key, each with the step, the repeater row and the field name behind it, so the
	 * editor can mark the fields instead of showing one message with no place attached to it.
	 *
	 * @param int|string $post_id The ID of the post to update. Use 0 or an empty value to create a new discount.
	 *                             If the post ID is invalid, a WP_Error is returned.
	 * @param array      $form_data The form data containing details about the discount, such as title, content,
	 *                                 actions, conditions, and metadata. Must be properly structured and slashed,
	 *                                 as WordPress slashes a request. If the form data is empty, a WP_Error is returned.
	 *
	 * @return array|WP_Error Returns an array with the success status, discount post ID, and success message on valid input.
	 *                         Returns a WP_Error object in case of invalid input or errors during the save/update process.
	 */
	public function save_discount( $post_id, array $form_data ) {
		if( empty( $form_data ) ) {
			return new WP_Error( 'empty_form_data', __( 'Empty form data.', 'discount-master-for-woocommerce' ) );
		}

		if( !empty( $post_id ) ) {
			$post_id  = absint( $post_id );
			$existing = $post_id ? get_post( $post_id ) : null;

			if( !( $existing instanceof WP_Post ) || DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' !== $existing->post_type ) {
				return new WP_Error( 'invalid_post', __( 'Invalid discount.', 'discount-master-for-woocommerce' ) );
			}
		}
		
		$form_data = wp_unslash( $form_data );

		$slug   = DMFWC::$DMFWC_PLUGIN_SLUG;
		$errors = [];
		
		$post_title   = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_post_title' ] ?? '';
		$post_content = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_post_content' ] ?? '';

		$post_content = wp_kses( $post_content, self::get_allowed_description_html() );

		$form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_post_content' ] = $post_content;

		if( empty( $post_title ) ) {
			$errors[] = [ 'code' => 'empty_post_title', 'message' => __( 'Please enter a title.', 'discount-master-for-woocommerce' ), 'tab' => 'general', 'row' => 0, 'field' => $slug . '_post_title' ];
		}

		$usage_limit = trim( (string) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_usage_limit' ] ?? '' ) );

		if( '' !== $usage_limit && !preg_match( '/^\d+$/', $usage_limit ) ) {
			$errors[] = [ 'code' => 'invalid_discount_usage_limit', 'message' => __( 'Usage limit must be a whole number.', 'discount-master-for-woocommerce' ), 'tab' => 'general', 'row' => 0, 'field' => $slug . '_discount_usage_limit' ];
		}
		
		$discount_actions = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions' ] ?? [];
		
		if( empty( $discount_actions[1] ) ) {
			$errors[] = [ 'code' => 'empty_discount_actions', 'message' => __( 'Please select discount actions.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => 1, 'field' => $slug . '_discount_actions[]' ];
		}
		
		$discount_actions = apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions', $discount_actions, $form_data );
		
		if( is_wp_error( $discount_actions ) || !is_array( $discount_actions ) ) {
			return $discount_actions;
		}
		
		foreach( $discount_actions as $key => $discount_action ) {
			if( empty( $key ) ) {
				continue;
			}
			
			switch( $discount_action ) {
				case 'product-percentage':
				case 'product-fixed':
				{
					if( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ) ) {
						$errors[] = [ 'code' => 'empty_discount_actions_amount', 'message' => __( 'Please enter discount amount.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => $slug . '_discount_actions_amount[]' ];
					}

					$this->validate_action_amount_range( $discount_action, $key, $form_data, $errors );

					$this->validate_action_target( $key, $form_data, $errors );

					break;
				}
				case 'bogo-percentage':
				{
					if( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ) ) {
						$errors[] = [ 'code' => 'empty_discount_actions_amount', 'message' => __( 'Please enter discount amount.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => $slug . '_discount_actions_amount[]' ];
					}

					$this->validate_action_amount_range( $discount_action, $key, $form_data, $errors );

					$this->validate_action_target( $key, $form_data, $errors );

					break;
				}
				case 'free-shipping':
				{
					break;
				}
				case 'product-price':
				{
					if( '' === trim( (string) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ?? '' ) ) ) {
						$errors[] = [ 'code' => 'empty_discount_actions_amount', 'message' => __( 'Please enter the price to set.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => $slug . '_discount_actions_amount[]' ];
					}

					$this->validate_action_target( $key, $form_data, $errors );

					break;
				}
				case 'bundle-price':
				{
					if( !is_numeric( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ?? '' ) || (float) $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] < 0 ) {
						$errors[] = [ 'code' => 'empty_discount_actions_amount', 'message' => __( 'Please enter the bundle price.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => $slug . '_discount_actions_amount[]' ];
					}

					if( (int) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_bogo_quantity' ][ $key ] ?? 0 ) < 1 ) {
						$errors[] = [ 'code' => 'empty_discount_actions_bogo_quantity', 'message' => __( 'Please enter a buy quantity of at least 1.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => $slug . '_discount_actions_bogo_quantity[]' ];
					}

					$this->validate_action_target( $key, $form_data, $errors );

					break;
				}
				case 'shipping-flat':
				{
					if( '' === trim( (string) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ?? '' ) ) ) {
						$errors[] = [ 'code' => 'empty_discount_actions_amount', 'message' => __( 'Please enter the shipping rate to charge.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => $slug . '_discount_actions_amount[]' ];
					}

					break;
				}
				case 'product-tiered':
				{
					$this->validate_action_target( $key, $form_data, $errors );

					$tier_min_qty = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_tier_min_qty' ][ $key ] ?? [];
					if( empty( $tier_min_qty ) || !is_array( $tier_min_qty ) ) {
						$errors[] = [ 'code' => 'empty_discount_actions_tiers', 'message' => __( 'Please add at least one pricing tier.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => '' ];
					}
					else {
						$this->validate_tier_rows( $key, $tier_min_qty, (array) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_tier_type' ][ $key ] ?? [] ), (array) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_tier_amount' ][ $key ] ?? [] ), $errors );
					}
					
					break;
				}
				case 'cart-percentage-subtotal':
				case 'cart-fixed-subtotal':
				case 'cart-percentage-total':
				case 'cart-fixed-total':
				{
					if( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ) ) {
						$errors[] = [ 'code' => 'empty_discount_actions_amount', 'message' => __( 'Please enter discount amount.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => $key, 'field' => $slug . '_discount_actions_amount[]' ];
					}

					$this->validate_action_amount_range( $discount_action, $key, $form_data, $errors );
					
					break;
				}
			}
		}
		
		$discount_limits = [
			'_discount_max_discount' => __( 'Maximum discount must be a number.', 'discount-master-for-woocommerce' ),
			'_discount_min_price'    => __( 'Minimum price must be a number.', 'discount-master-for-woocommerce' ),
		];

		foreach( $discount_limits as $limit_field => $limit_message ) {
			$limit_value = trim( (string) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . $limit_field ] ?? '' ) );

			if( '' !== $limit_value && !is_numeric( $limit_value ) ) {
				$errors[] = [ 'code' => 'invalid' . $limit_field, 'message' => $limit_message, 'tab' => 'actions', 'row' => 0, 'field' => $slug . $limit_field ];
			}
		}

		$max_units = trim( (string) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_max_units' ] ?? '' ) );

		if( '' !== $max_units && !preg_match( '/^\d+$/', $max_units ) ) {
			$errors[] = [ 'code' => 'invalid_discount_max_units', 'message' => __( 'Max units discounted must be a whole number.', 'discount-master-for-woocommerce' ), 'tab' => 'actions', 'row' => 0, 'field' => $slug . '_discount_max_units' ];
		}

		$start_ts = strtotime( (string) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_start_date' ] ?? '' ) );
		$end_ts   = strtotime( (string) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_end_date' ] ?? '' ) );

		if( false !== $start_ts && false !== $end_ts && $end_ts < $start_ts ) {
			$errors[] = [ 'code' => 'invalid_discount_end_date', 'message' => __( 'The end date cannot be before the start date.', 'discount-master-for-woocommerce' ), 'tab' => 'general', 'row' => 0, 'field' => $slug . '_discount_end_date' ];
		}

		$discount_conditions = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions' ] ?? [];

		$discount_conditions = apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions', $discount_conditions, $form_data );
		
		if( is_wp_error( $discount_conditions ) || !is_array( $discount_conditions ) ) {
			return $discount_conditions;
		}
		
		foreach( $discount_conditions as $key => $discount_condition ) {
			if( empty( $key ) ) {
				continue;
			}
			
			switch( $discount_condition ) {
				case 'products':
				{
					if( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_products' ][ $key ] ) ) {
						$errors[] = [ 'code' => 'empty_discount_conditions_products', 'message' => __( 'Please select products.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_products[]' ];
					}
					
					break;
				}
				case 'product-category':
				{
					if( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_product_categories' ][ $key ] ) ) {
						$errors[] = [ 'code' => 'empty_discount_conditions_product_categories', 'message' => __( 'Please select product categories.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_product_categories[]' ];
					}
					
					break;
				}
				case 'product-tag':
				{
					if( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_product_tags' ][ $key ] ) ) {
						$errors[] = [ 'code' => 'empty_discount_conditions_product_tags', 'message' => __( 'Please select product tags.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_product_tags[]' ];
					}
					
					break;
				}
				case 'cart-subtotal':
				{
					if( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_cart_subtotal_value' ][ $key ] ) ) {
						$errors[] = [ 'code' => 'empty_discount_conditions_cart_subtotal', 'message' => __( 'Please enter a subtotal amount.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_cart_subtotal_value[]' ];
					}
					
					break;
				}
				case 'cart-total':
				{
					if( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_cart_total_value' ][ $key ] ) ) {
						$errors[] = [ 'code' => 'empty_discount_conditions_cart_total', 'message' => __( 'Please enter a total amount.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_cart_total_value[]' ];
					}
					
					break;
				}
				case 'user-logged-in':
				{
					break;
				}
				case 'cart-quantity':
				{
					if( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_cart_quantity_value' ][ $key ] ) ) {
						$errors[] = [ 'code' => 'empty_discount_conditions_cart_quantity', 'message' => __( 'Please enter a cart quantity.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_cart_quantity_value[]' ];
					}
					
					break;
				}
				case 'cart-distinct-items':
				{
					if( '' === ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_cart_distinct_items_value' ][ $key ] ?? '' ) ) {
						$errors[] = [ 'code' => 'empty_discount_conditions_cart_distinct_items', 'message' => __( 'Please enter a distinct products count.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_cart_distinct_items_value[]' ];
					}
					
					break;
				}
				case 'url-landing':
				case 'url-query-param':
				case 'url-visited':
				case 'url-referrer':
				{
					$url_operator = (string) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_url_operator' ][ $key ] ?? '' );
					$url_value    = (string) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_url_value' ][ $key ] ?? '' );
					$url_param    = sanitize_key( (string) ( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_url_param' ][ $key ] ?? '' ) );

					if( !array_key_exists( $url_operator, DMFWC_Helper::get_operator_options( 'string' ) ) ) {
						$errors[] = [ 'code' => 'invalid_discount_conditions_url_operator', 'message' => __( 'Please select a valid comparison for the URL condition.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_url_operator[]' ];

						break;
					}

					if( 'url-query-param' === $discount_condition && '' === $url_param ) {
						$errors[] = [ 'code' => 'empty_discount_conditions_url_param', 'message' => __( 'Please enter a query parameter name, for example utm_source.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_url_param[]' ];
					}

					if( '' === $url_value && !DMFWC_String_Comparator::is_valueless( $url_operator ) ) {
						$errors[] = [ 'code' => 'empty_discount_conditions_url_value', 'message' => __( 'Please enter a value to match for the URL condition.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_url_value[]' ];
					}

					if( DMFWC_String_Comparator::is_regex_operator( $url_operator ) ) {
						if( strlen( $url_value ) > DMFWC_String_Comparator::MAX_PATTERN_LENGTH ) {
							$errors[] = [
								'code'    => 'long_discount_conditions_url_pattern',
								'message' => sprintf(
									/* translators: %d: maximum number of characters allowed in a regular expression. */
									__( 'The regular expression is too long. Please keep it under %d characters.', 'discount-master-for-woocommerce' ),
									DMFWC_String_Comparator::MAX_PATTERN_LENGTH
								),
								'tab'     => 'conditions',
								'row'     => $key,
								'field'   => $slug . '_discount_conditions_url_value[]',
							];

							break;
						}

						if( !DMFWC_String_Comparator::is_valid_regex( $url_value ) ) {
							$errors[] = [ 'code' => 'invalid_discount_conditions_url_pattern', 'message' => __( 'That regular expression could not be compiled. Please check the syntax.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_url_value[]' ];
						}
					}

					break;
				}
				case 'shipping-methods':
				{
					if( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_shipping_methods' ][ $key ] ) ) {
						$errors[] = [ 'code' => 'empty_discount_conditions_shipping_methods', 'message' => __( 'Please select shipping methods.', 'discount-master-for-woocommerce' ), 'tab' => 'conditions', 'row' => $key, 'field' => $slug . '_discount_conditions_shipping_methods[]' ];
					}
					
					break;
				}
			}
		}
		
		/**
		 * Filters the editor's errors before anything is saved. Any error stops the save.
		 *
		 * @since 2.4.0
		 *
		 * @param array $errors    Errors shaped [ 'code', 'message', 'tab', 'row', 'field' ], so the editor
		 *                         can open the step and mark the field.
		 * @param array $form_data The editor form.
		 */
		$errors = array_values( array_filter( (array) apply_filters( 'dmfwc_discount_validation_errors', $errors, $form_data ), 'is_array' ) );

		if( !empty( $errors ) ) {
			return new WP_Error( $errors[0]['code'], $errors[0]['message'], [ 'errors' => $errors ] );
		}
		
		$url_value_key = DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_url_value';

		if( isset( $form_data[ $url_value_key ] ) && is_array( $form_data[ $url_value_key ] ) ) {
			foreach( $discount_conditions as $key => $discount_condition ) {
				if( 'url-landing' !== $discount_condition && 'url-visited' !== $discount_condition ) {
					continue;
				}

				if( !isset( $form_data[ $url_value_key ][ $key ] ) ) {
					continue;
				}

				$form_data[ $url_value_key ][ $key ] = DMFWC_Abstract_Url_Condition::to_site_relative_path( (string) $form_data[ $url_value_key ][ $key ] );
			}
		}

		if( !empty( $post_id ) ) {
			$discount_id = $post_id;
			
			$args = [
				'ID'           => $discount_id,
				'post_title'   => $post_title,
				'post_content' => $post_content,
			];
			
			wp_update_post( wp_slash( $args ) );
		} else {
			$data = [
				'post_type'    => DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts',
				'post_status'  => 'publish',
				'post_title'   => $post_title,
				'post_content' => $post_content,
			];
			
			$discount_id = wp_insert_post( wp_slash( $data ), true );
			
			if( is_wp_error( $discount_id ) ) {
				return new WP_Error( 'insert_post_error', $discount_id->get_error_message() );
			}
		}
		
		update_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_start_date', sanitize_text_field( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_start_date' ] ) );
		update_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_end_date', sanitize_text_field( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_end_date' ] ) );
		
		foreach( $form_data as $key => $value ) {
			if( false === strpos( $key, DMFWC::$DMFWC_PLUGIN_SLUG ) || 0 === strpos( $key, '_' ) ) {
				continue;
			}
			
			update_post_meta( $discount_id, $key, wp_slash( $value ) );
		}
		
		delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		DMFWC_Helper::clear_shipping_rates_cache();

		return [ 'success' => true, 'data' => [ 'postId' => $discount_id, 'message' => __( 'Discount saved successfully.', 'discount-master-for-woocommerce' ) ] ];
	}

	/**
	 * Checks that a product-scope action row names something to discount.
	 *
	 * Which field has to be filled depends on the row's Target choice, so both the message and
	 * the field the editor marks follow that choice. Pointing at the product picker regardless
	 * would send the shop owner to a field the row is not showing.
	 *
	 * @param int|string $key       Index of the action row being validated.
	 * @param array      $form_data The submitted form data.
	 * @param array      $errors    Collected errors, appended to.
	 *
	 * @return void
	 */
	private function validate_action_target( $key, array $form_data, array &$errors ): void {
		$slug        = DMFWC::$DMFWC_PLUGIN_SLUG;
		$empty_field = DMFWC_Abstract_Action::empty_target_field( $key, $form_data, $slug );

		if( '' === $empty_field ) {
			return;
		}

		$messages = [
			'_discount_actions_products'           => __( 'Please select products.', 'discount-master-for-woocommerce' ),
			'_discount_actions_product_categories' => __( 'Please select product categories.', 'discount-master-for-woocommerce' ),
			'_discount_actions_product_tags'       => __( 'Please select product tags.', 'discount-master-for-woocommerce' ),
		];

		$errors[] = [
			'code'    => 'empty' . $empty_field,
			'message' => $messages[ $empty_field ],
			'tab'     => 'actions',
			'row'     => $key,
			'field'   => $slug . $empty_field . '[]',
		];
	}

	/**
	 * Scores the rule that is open in the editor against one product, without saving anything.
	 *
	 * The editor posts its own form, so a rule can be tried before it exists as a post and an
	 * edit can be tried before it is committed. The product is treated as the only thing in the
	 * cart, which is the one reading that does not need a shopper: it answers "would this rule
	 * pick this product up", which is the question an admin building a rule is asking.
	 *
	 * Conditions that turn on the rest of the cart, on the visitor or on the session are listed
	 * but left unjudged. Answering them here would score them against the shop manager's own
	 * session instead of a customer's, so a wrong answer would look like a right one.
	 *
	 * A usage limit is judged like the dates, from the limit in the form and the count the saved
	 * rule has reached. Only the rule's own total is read: a limit added through the
	 * dmfwc_rule_usage_available filter can turn on the shopper, so it is left to the cart.
	 *
	 * @param int   $product_id  The product to test against.
	 * @param array $form_data   The editor form, parsed and sanitized.
	 * @param int   $discount_id The rule's post ID, or 0 for a rule that is not saved yet.
	 *
	 * @return array|WP_Error
	 */
	public function preview_discount_conditions( int $product_id, array $form_data, int $discount_id = 0 ) {
		if( empty( $product_id ) ) {
			return new WP_Error( 'empty_preview_product', __( 'Please pick a product to test against.', 'discount-master-for-woocommerce' ) );
		}

		$product = wc_get_product( $product_id );

		if( empty( $product ) ) {
			return new WP_Error( 'invalid_preview_product', __( 'That product could not be found.', 'discount-master-for-woocommerce' ) );
		}

		$slug              = DMFWC::$DMFWC_PLUGIN_SLUG;
		$parent_product_id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product_id;
		$logic             = ( 'or' === ( $form_data[ $slug . '_discount_conditions_logic' ] ?? 'and' ) ) ? 'or' : 'and';

		/**
		 * Filters the condition types the rule tester can answer from a product alone.
		 *
		 * @param array $types Condition type slugs.
		 */
		$testable = (array) apply_filters( 'dmfwc_preview_product_conditions', [ 'products', 'product-category', 'product-tag' ] );

		$registry = DMFWC_Engine_Bootstrap::conditions();
		$context  = new DMFWC_Discount_Context(
			DMFWC_Discount_Context::SCOPE_PRODUCT,
			[
				'product_id'        => $product_id,
				'parent_product_id' => $parent_product_id,
				'cart_product_ids'  => array_unique( [ $product_id, $parent_product_id ] ),
				'conditions_logic'  => $logic,
			]
		);

		$rows        = [];
		$results     = [];
		$skipped     = 0;
		$gate_failed = false;

		foreach( [ 'start' => __( 'Starts', 'discount-master-for-woocommerce' ), 'end' => __( 'Ends', 'discount-master-for-woocommerce' ) ] as $edge => $label ) {
			$date = (string) ( $form_data[ $slug . '_discount_' . $edge . '_date' ] ?? '' );

			if( '' === $date ) {
				continue;
			}

			$passed = ( 'start' === $edge )
				? ( current_time( 'timestamp' ) >= strtotime( $date ) ) // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
				: ( current_time( 'timestamp' ) <= strtotime( $date ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested

			$gate_failed = $gate_failed || !$passed;

			$rows[] = [
				'label'  => $label,
				'value'  => $this->format_schedule_date( $date ),
				'status' => $passed ? 'pass' : 'fail',
				'note'   => '',
			];
		}

		$usage_limit = absint( $form_data[ $slug . '_discount_usage_limit' ] ?? 0 );

		if( $usage_limit > 0 ) {
			$usage_count = DMFWC_Usage::get_usage_count( $discount_id );
			$passed      = $usage_count < $usage_limit;
			$gate_failed = $gate_failed || !$passed;

			$rows[] = [
				'label'  => __( 'Usage limit', 'discount-master-for-woocommerce' ),
				/* translators: 1: number of orders the rule has been used on, 2: the rule's usage limit. */
				'value'  => sprintf( __( 'Used %1$s of %2$s', 'discount-master-for-woocommerce' ), number_format_i18n( $usage_count ), number_format_i18n( $usage_limit ) ),
				'status' => $passed ? 'pass' : 'fail',
				'note'   => '',
			];
		}

		/**
		 * Filters extra usage rows for the rule tester, shown after the usage limit.
		 *
		 * A row with the status 'fail' stops the rule, the way a reached usage limit does.
		 *
		 * @since 2.4.0
		 *
		 * @param array $usage_rows  Rows shaped [ 'label', 'value', 'status', 'note' ]. The status is
		 *                           'pass', 'fail' or 'cart' (not checked here).
		 * @param array $form_data   The editor form, parsed and sanitized.
		 * @param int   $discount_id The rule's post ID, or 0 for a rule that is not saved yet.
		 */
		$usage_rows = (array) apply_filters( 'dmfwc_preview_usage_rows', [], $form_data, $discount_id );

		foreach( $usage_rows as $usage_row ) {
			if( !is_array( $usage_row ) ) {
				continue;
			}

			$status      = (string) ( $usage_row['status'] ?? '' );
			$gate_failed = $gate_failed || 'fail' === $status;

			$rows[] = [
				'label'  => (string) ( $usage_row['label'] ?? '' ),
				'value'  => (string) ( $usage_row['value'] ?? '' ),
				'status' => $status,
				'note'   => (string) ( $usage_row['note'] ?? '' ),
			];
		}

		$conditions = $form_data[ $slug . '_discount_conditions' ] ?? [];
		$currency   = get_woocommerce_currency();

		if( is_array( $conditions ) ) {
			foreach( $conditions as $key => $type ) {
				if( empty( $key ) || empty( $type ) ) {
					continue;
				}

				$described = $this->describe_condition( (string) $type, $key, $form_data, $currency );
				$handler   = $registry->get( $type );
				$parsed    = [];

				if( null !== $handler ) {
					$handler->parse( $key, $form_data, $slug, $parsed );
				}

				if( null === $handler ) {
					$results[] = false;

					$rows[] = [
						'label'  => $described['label'],
						'value'  => $described['value'],
						'status' => 'fail',
						'note'   => __( 'This condition is not available (is the add-on that provides it active?), so the rule will not apply.', 'discount-master-for-woocommerce' ),
					];

					continue;
				}

				if( empty( $parsed ) ) {
					$rows[] = [
						'label'  => $described['label'],
						'value'  => $described['value'],
						'status' => 'empty',
						'note'   => __( 'Nothing picked, so this row is ignored.', 'discount-master-for-woocommerce' ),
					];

					continue;
				}

				if( !in_array( $type, $testable, true ) ) {
					$skipped++;

					$rows[] = [
						'label'  => $described['label'],
						'value'  => $described['value'],
						'status' => 'cart',
						'note'   => __( 'Not checked here: this one depends on the cart or the shopper.', 'discount-master-for-woocommerce' ),
					];

					continue;
				}

				$passed = true;

				foreach( $parsed as $parsed_type => $parsed_values ) {
					$parsed_handler = $registry->get( $parsed_type );

					if( null === $parsed_handler ) {
						continue;
					}

					$passed = $passed && $parsed_handler->matches( $parsed_values, $context );
				}

				$results[] = $passed;

				$rows[] = [
					'label'  => $described['label'],
					'value'  => $described['value'],
					'status' => $passed ? 'pass' : 'fail',
					'note'   => '',
				];
			}
		}

		if( empty( $results ) ) {
			$matches = true;
		} elseif( 'or' === $logic ) {
			$matches = in_array( true, $results, true );
		} else {
			$matches = !in_array( false, $results, true );
		}

		if( true === $gate_failed ) {
			$matches = false;
		}

		$summary = $matches
			/* translators: %s: product name. */
			? sprintf( __( 'This rule picks up %s.', 'discount-master-for-woocommerce' ), $product->get_name() )
			/* translators: %s: product name. */
			: sprintf( __( 'This rule does not pick up %s.', 'discount-master-for-woocommerce' ), $product->get_name() );

		$note = '';

		if( $skipped > 0 ) {
			$note = sprintf(
				/* translators: %d: number of conditions that were not checked. */
				_n(
					'%d condition can only be answered by a real cart, so it was left out of this result.',
					'%d conditions can only be answered by a real cart, so they were left out of this result.',
					$skipped,
					'discount-master-for-woocommerce'
				),
				$skipped
			);
		}

		return [
			'success' => true,
			'data'    => [
				'matches' => $matches,
				'summary' => $summary,
				'note'    => $note,
				'rows'    => $rows,
			],
		];
	}

	/**
	 * Runs one product past every saved rule and says which ones pick it up.
	 *
	 * Each rule is answered by preview_discount_conditions(), the same code the editor's rule tester
	 * uses, fed the saved rule in the shape the editor form posts. A rule that is not active is
	 * reported as not applying whatever its conditions say, because the pricing engine skips it.
	 * Conditions that need a real cart or shopper are left out of the verdict and flagged, as in the
	 * tester.
	 *
	 * @param int $product_id Product or variation ID.
	 *
	 * @return array|WP_Error
	 */
	public function check_product_rules( int $product_id ) {
		if( empty( $product_id ) ) {
			return new WP_Error( 'empty_preview_product', __( 'Please pick a product to test against.', 'discount-master-for-woocommerce' ) );
		}

		$product = wc_get_product( $product_id );

		if( empty( $product ) ) {
			return new WP_Error( 'invalid_preview_product', __( 'That product could not be found.', 'discount-master-for-woocommerce' ) );
		}

		$status_labels = [
			'active'    => __( 'Active', 'discount-master-for-woocommerce' ),
			'scheduled' => __( 'Scheduled', 'discount-master-for-woocommerce' ),
			'expired'   => __( 'Expired', 'discount-master-for-woocommerce' ),
			'inactive'  => __( 'Inactive', 'discount-master-for-woocommerce' ),
		];

		$rules    = [];
		$applying = 0;

		$discounts = DMFWC_Helper::get_discounts( [ 'post_status' => 'publish', 'posts_per_page' => 201 ] );
		$truncated = count( $discounts ) > 200;
		$parent_id = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();

		foreach( array_slice( $discounts, 0, 200 ) as $discount ) {
			$raw_meta = DMFWC_Helper::get_discount_post_meta( $discount );
			$fields   = [];

			foreach( $raw_meta as $meta_key => $meta_value ) {
				$fields[ $meta_key ] = maybe_unserialize( $meta_value[0] ?? '' );
			}

			$preview = $this->preview_discount_conditions( $product->get_id(), $fields, $discount->ID );

			if( is_wp_error( $preview ) ) {
				continue;
			}

			$status  = DMFWC_Helper::get_discount_status( $discount->ID );
			$result  = $preview['data'];
			$applies = 'active' === $status && $result['matches'];
			$rows    = [];

			if( 'inactive' === $status ) {
				$rows[] = [
					'label'  => __( 'Status', 'discount-master-for-woocommerce' ),
					'value'  => $status_labels[ $status ],
					'status' => 'fail',
					'note'   => __( 'A rule that is not active is skipped at the shop.', 'discount-master-for-woocommerce' ),
				];
			}

			$rows = array_merge( $rows, $result['rows'] );

			$processed = DMFWC_Helper::process_discount_meta( $discount->ID, $raw_meta );
			$targeted  = $this->action_targets_product( $processed, $product->get_id(), $parent_id );

			if( !$targeted ) {
				$applies = false;
				$rows[]  = [
					'label'  => __( 'Action target', 'discount-master-for-woocommerce' ),
					'value'  => '',
					'status' => 'fail',
					'note'   => __( 'The conditions can pass, but the products this rule discounts do not include this one.', 'discount-master-for-woocommerce' ),
				];
			}

			if( DMFWC_Helper::is_product_excluded( $processed, $product->get_id(), $product->is_type( 'variation' ) ? $product->get_parent_id() : 0 ) ) {
				$applies = false;
				$rows[]  = [
					'label'  => __( 'Except these products', 'discount-master-for-woocommerce' ),
					'value'  => '',
					'status' => 'fail',
					'note'   => __( 'This product is listed under "Except these products", so the rule leaves it at full price.', 'discount-master-for-woocommerce' ),
				];
			}

			if( $product->is_on_sale() && !DMFWC_Helper::discount_includes_on_sale( $processed ) ) {
				$applies = false;
				$rows[]  = [
					'label'  => __( 'Products already on sale', 'discount-master-for-woocommerce' ),
					'value'  => '',
					'status' => 'fail',
					'note'   => __( 'This rule skips products that already have a sale price.', 'discount-master-for-woocommerce' ),
				];
			}

			$applying += $applies ? 1 : 0;

			$rules[] = [
				'id'      => $discount->ID,
				'title'   => '' !== $discount->post_title ? wp_specialchars_decode( $discount->post_title ) : __( '(no title)', 'discount-master-for-woocommerce' ),
				'url'     => admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts&tab=edit-discount&post_id=' . $discount->ID ),
				'status'  => $status_labels[ $status ],
				'applies' => $applies,
				'cart'    => $applies && '' !== $result['note'],
				'note'    => $result['note'],
				'rows'    => $rows,
			];
		}

		/* translators: 1: product name, 2: number of rules that pick it up, 3: number of rules. */
		$summary = sprintf( __( '%1$s: %2$d of %3$d rules pick it up.', 'discount-master-for-woocommerce' ), $product->get_name(), $applying, count( $rules ) );

		return [
			'success' => true,
			'data'    => [
				'summary' => $summary,
				'rules'   => $rules,
				'note'    => $truncated ? __( 'Only the first 200 rules were checked.', 'discount-master-for-woocommerce' ) : '',
			],
		];
	}

	/**
	 * Registers the "which rules apply" box on the product edit screen.
	 *
	 * Skipped for a product that was never saved (auto-draft): it has no categories, price or
	 * other data for the rules to be judged against yet.
	 *
	 * @param string       $post_type Post type of the screen.
	 * @param WP_Post|null $post      The post being edited.
	 *
	 * @return void
	 */
	public function add_product_rules_metabox( $post_type, $post = null ): void {
		if( 'product' !== $post_type || !$post instanceof WP_Post || 'auto-draft' === $post->post_status ) {
			return;
		}

		if( !current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		add_meta_box(
			'dmfwc_product_rules',
			__( 'Discount Master - rules for this product', 'discount-master-for-woocommerce' ),
			[ $this, 'render_product_rules_metabox' ],
			'product',
			'side',
			'low'
		);
	}

	/**
	 * Renders the product box: the active rules that pick this product up, each linked to its editor.
	 *
	 * The verdicts come from check_product_rules(), so the box and Tools > Product check agree.
	 *
	 * @param WP_Post $post The product being edited.
	 *
	 * @return void
	 */
	public function render_product_rules_metabox( $post ): void {
		if( !$post instanceof WP_Post || !current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$result = $this->check_product_rules( (int) $post->ID );
		$rules  = [];

		if( !is_wp_error( $result ) ) {
			foreach( $result['data']['rules'] as $rule ) {
				if( $rule['applies'] ) {
					$rules[] = $rule;
				}
			}
		}

		if( empty( $rules ) ) {
			echo '<p>' . esc_html__( 'No rule applies.', 'discount-master-for-woocommerce' ) . '</p>';
		} else {
			echo '<ul>';

			foreach( $rules as $rule ) {
				echo '<li><a href="' . esc_url( $rule['url'] ) . '">' . esc_html( $rule['title'] ) . '</a>';

				if( $rule['cart'] ) {
					echo ' <span class="description">' . esc_html__( '(if the cart conditions pass)', 'discount-master-for-woocommerce' ) . '</span>';
				}

				echo '</li>';
			}

			echo '</ul>';
		}

		if( !is_wp_error( $result ) && '' !== $result['data']['note'] ) {
			echo '<p class="description">' . esc_html( $result['data']['note'] ) . '</p>';
		}

		echo '<p class="description">' . esc_html__( 'Checked against the saved product. Save your changes to refresh.', 'discount-master-for-woocommerce' ) . '</p>';
	}

	/**
	 * Whether a rule's product actions cover the product, the way the pricing engine decides it.
	 *
	 * A rule with no product action (cart-level actions only) is not narrowed by a target.
	 *
	 * @param array $discount   The rule as built by DMFWC_Helper::process_discount_meta().
	 * @param int   $product_id Product or variation ID.
	 * @param int   $parent_id  The parent product ID, or the product's own ID.
	 *
	 * @return bool
	 */
	private function action_targets_product( array $discount, int $product_id, int $parent_id ): bool {
		$has_product_action = false;

		foreach( (array) ( $discount['actions'] ?? [] ) as $action_slug => $action_data ) {
			$handler = DMFWC_Engine_Bootstrap::actions()->get( $action_slug );

			if( !( $handler instanceof DMFWC_Product_Action ) || !is_array( $action_data ) ) {
				continue;
			}

			$has_product_action = true;

			if( isset( $action_data['all'] ) || isset( $action_data[ $product_id ] ) || isset( $action_data[ $parent_id ] ) ) {
				return true;
			}

			if( null !== DMFWC_Abstract_Action::term_entry( $action_data, $parent_id ) ) {
				return true;
			}
		}

		return !$has_product_action;
	}

	/**
	 * Duplicates an existing discount post and all its meta, setting the clone as inactive.
	 *
	 * @param int $source_id The post ID to duplicate.
	 *
	 * @return array|WP_Error
	 */
	public function duplicate_discount( int $source_id ) {
		$source = get_post( $source_id );
		
		if( empty( $source ) || DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' !== $source->post_type ) {
			return new WP_Error( 'invalid_post', __( 'Invalid discount.', 'discount-master-for-woocommerce' ) );
		}
		
		$new_id = wp_insert_post( [
			'post_type'    => $source->post_type,
			'post_status'  => 'publish',
			// translators: %s is the original discount title.
			'post_title'   => wp_slash( sprintf( __( '%s (copy)', 'discount-master-for-woocommerce' ), $source->post_title ) ),
			'post_content' => wp_slash( $source->post_content ),
			'menu_order'   => $source->menu_order,
		], true );
		
		if( is_wp_error( $new_id ) ) {
			return $new_id;
		}
		
		$source_meta = get_post_meta( $source_id );
		
		foreach( $source_meta as $meta_key => $meta_values ) {
			if( false === strpos( $meta_key, DMFWC::$DMFWC_PLUGIN_SLUG ) || 0 === strpos( $meta_key, '_' ) ) {
				continue;
			}
			
			foreach( $meta_values as $meta_value ) {
				add_post_meta( $new_id, $meta_key, wp_slash( maybe_unserialize( $meta_value ) ) );
			}
		}
		
		update_post_meta( $new_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_activated', '' );
		
		delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		DMFWC_Helper::clear_shipping_rates_cache();
		
		return [ 'success' => true, 'data' => [ 'newPostId' => $new_id, 'message' => __( 'Discount duplicated successfully.', 'discount-master-for-woocommerce' ) ] ];
	}

	/**
	 * Renders the discounts list - rows and footer/pagination - as HTML strings for the AJAX-driven
	 * table on the Discounts screen. Reuses DMFWC_Helper::query_discounts() and the same two partials
	 * as the initial server render, so the AJAX list can never drift out of sync with the page load.
	 *
	 * @param string $search   Title search term.
	 * @param int    $per_page Rows per page. Falls back to 10 unless one of the offered choices.
	 * @param int    $paged    Current page number.
	 * @param string $status   Optional. Only list discounts in this state. Anything unknown lists them all.
	 *
	 * @return array Contains a success flag and the rendered rowsHtml/footerHtml.
	 */
	public function list_discounts( string $search, int $per_page, int $paged, string $status = '' ): array {
		$per_page_options = [ 10, 20, 50, 100 ];

		if( !in_array( $per_page, $per_page_options, true ) ) {
			$per_page = 10;
		}

		$paged = max( 1, $paged );

		if( 'trash' !== $status && !in_array( $status, DMFWC_Helper::get_discount_statuses(), true ) ) {
			$status = '';
		}

		$discounts_query = DMFWC_Helper::query_discounts( [
			'posts_per_page'  => $per_page,
			'paged'           => $paged,
			'search_by_title' => $search,
			'discount_status' => $status,
		] );

		$discounts   = $discounts_query->posts;
		$total_pages = (int) $discounts_query->max_num_pages;
		$list_url    = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts' );

		$pagination_args = [];

		if( '' !== $search ) {
			$pagination_args['discount_search'] = $search;
		}

		if( 10 !== $per_page ) {
			$pagination_args['per_page'] = $per_page;
		}

		if( '' !== $status ) {
			$pagination_args['discount_status'] = $status;
		}

		$discount_stats = DMFWC_Helper::get_discount_stats();

		ob_start();
		include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-discounts-rows.php';
		$rows_html = ob_get_clean();

		ob_start();
		include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-discounts-footer.php';
		$footer_html = ob_get_clean();

		return [
			'success' => true,
			'data'    => [
				'rowsHtml'      => $rows_html,
				'footerHtml'    => $footer_html,
				'reorderOffset' => ( $paged - 1 ) * $per_page,
				'reorderFiltered' => ( '' !== $search || '' !== $status ) ? 1 : 0,
			],
		];
	}

	/**
	 * Keeps only the IDs that belong to discount rules.
	 *
	 * The bulk handlers take IDs from the request, so any post ID could arrive.
	 *
	 * @param array $ids Raw IDs.
	 *
	 * @return array Positive IDs whose post type is the discount rule type, original order kept.
	 */
	private function only_discount_ids( array $ids ): array {
		$type  = DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts';
		$clean = [];
		
		foreach( $ids as $id ) {
			$id = absint( $id );
			
			if( $id && $type === get_post_type( $id ) ) {
				$clean[] = $id;
			}
		}
		
		return $clean;
	}
	
	/**
	 * Moves one or multiple discounts to the Trash, or deletes them permanently, and updates the counts.
	 *
	 * For a custom post type wp_delete_post() without $force_delete deletes for good, so the Trash
	 * goes through wp_trash_post(). When the site sets EMPTY_TRASH_DAYS to 0, core deletes there too.
	 *
	 * @param array $discount_ids The ID or an array of IDs of the discounts to delete.
	 *                                If empty or invalid, a WP_Error object is returned.
	 * @param bool  $force        Optional. True deletes permanently, false (the default) moves to the Trash.
	 *                            The CLI and the abilities API pass true.
	 *
	 * @return array|WP_Error Returns an array with a success status, success message, and the count
	 *                         of active discounts remaining after deletion. Returns a WP_Error object
	 *                         if no discounts were deleted or the input is invalid.
	 */
	public function delete_discounts( array $discount_ids, bool $force = false ) {
		if( empty( $discount_ids ) ) {
			return new WP_Error( 'empty_discount_id', __( 'Please select discounts to delete.', 'discount-master-for-woocommerce' ) );
		}

		$discount_ids = $this->only_discount_ids( $discount_ids );

		if( empty( $discount_ids ) ) {
			return new WP_Error( 'invalid_post', __( 'Invalid discount.', 'discount-master-for-woocommerce' ) );
		}

		foreach( $discount_ids as $discount_id ) {
			if( $force ) {
				wp_delete_post( $discount_id, true );
			} else {
				wp_trash_post( $discount_id );
			}
		}

		delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		DMFWC_Helper::clear_shipping_rates_cache();

		$discount_stats         = DMFWC_Helper::get_discount_stats();
		$active_discounts_count = $discount_stats['active'];
		$message                = $force ? __( 'Discounts deleted successfully.', 'discount-master-for-woocommerce' ) : __( 'Discounts moved to the Trash.', 'discount-master-for-woocommerce' );

		return [ 'success' => true, 'data' => [ 'message' => $message, 'activeDiscountsCount' => $active_discounts_count, 'statusCounts' => self::get_status_counts( $discount_stats ) ] ];
	}

	/**
	 * Restores discounts from the Trash as published rules.
	 *
	 * Since WordPress 5.6 wp_untrash_post() restores a post as a draft, and the list and the engine
	 * only read published rules, so the wp_untrash_post_status filter puts it back to publish.
	 * The rule's meta is untouched by the Trash, so its toggle, dates and usage come back as they were.
	 *
	 * @param array $discount_ids IDs of the discounts to restore.
	 *
	 * @return array|WP_Error The same shape as delete_discounts(), or a WP_Error for empty or invalid input.
	 */
	public function restore_discounts( array $discount_ids ) {
		if( empty( $discount_ids ) ) {
			return new WP_Error( 'empty_discount_id', __( 'Please select discounts to restore.', 'discount-master-for-woocommerce' ) );
		}

		$discount_ids = $this->only_discount_ids( $discount_ids );

		if( empty( $discount_ids ) ) {
			return new WP_Error( 'invalid_post', __( 'Invalid discount.', 'discount-master-for-woocommerce' ) );
		}

		$publish = static function(): string {
			return 'publish';
		};

		add_filter( 'wp_untrash_post_status', $publish );

		foreach( $discount_ids as $discount_id ) {
			if( 'trash' === get_post_status( $discount_id ) ) {
				wp_untrash_post( $discount_id );
			}
		}

		remove_filter( 'wp_untrash_post_status', $publish );

		delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		DMFWC_Helper::clear_shipping_rates_cache();

		$discount_stats         = DMFWC_Helper::get_discount_stats();
		$active_discounts_count = $discount_stats['active'];

		return [ 'success' => true, 'data' => [ 'message' => __( 'Discounts restored.', 'discount-master-for-woocommerce' ), 'activeDiscountsCount' => $active_discounts_count, 'statusCounts' => self::get_status_counts( $discount_stats ) ] ];
	}
	
	/**
	 * Activates the specified discounts by updating their metadata and triggering the necessary processes.
	 *
	 * @param array $discount_ids An array of discount IDs to be activated.
	 *
	 * @return array|WP_Error Returns an array containing a success message and the count of active discounts on success,
	 *                        or a WP_Error object if the input is empty or holds no discount rule.
	 */
	public function activate_discounts( array $discount_ids ) {
		if( empty( $discount_ids ) ) {
			return new WP_Error( 'empty_discount_id', __( 'Please select discounts to activate.', 'discount-master-for-woocommerce' ) );
		}
		
		$discount_ids = $this->only_discount_ids( $discount_ids );
		
		if( empty( $discount_ids ) ) {
			return new WP_Error( 'invalid_post', __( 'Invalid discount.', 'discount-master-for-woocommerce' ) );
		}
		
		foreach( $discount_ids as $discount_id ) {
			update_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_activated', true );
		}
		
		delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		DMFWC_Helper::clear_shipping_rates_cache();
		
		$discount_stats         = DMFWC_Helper::get_discount_stats();
		$active_discounts_count = $discount_stats['active'];
		
		return [ 'success' => true, 'data' => [ 'message' => __( 'Discounts activated successfully.', 'discount-master-for-woocommerce' ), 'activeDiscountsCount' => $active_discounts_count, 'statusCounts' => self::get_status_counts( $discount_stats ), 'badges' => self::get_discount_badges( $discount_ids ) ] ];
	}
	
	/**
	 * Deactivates a list of discounts by updating their metadata and removing them from the active discounts list.
	 *
	 * @param array $discount_ids An array of discount IDs to deactivate.
	 *
	 * @return array|WP_Error Returns an array on success with a success message and the count of active discounts,
	 *                        or a WP_Error object if no discounts were provided or deactivation failed.
	 */
	public function deactivate_discounts( array $discount_ids ) {
		if( empty( $discount_ids ) ) {
			return new WP_Error( 'empty_discount_id', __( 'Please select discounts to deactivate.', 'discount-master-for-woocommerce' ) );
		}
		
		$discount_ids = $this->only_discount_ids( $discount_ids );
		
		if( empty( $discount_ids ) ) {
			return new WP_Error( 'invalid_post', __( 'Invalid discount.', 'discount-master-for-woocommerce' ) );
		}
		
		foreach( $discount_ids as $discount_id ) {
			update_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_activated', false );
		}
		
		delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		DMFWC_Helper::clear_shipping_rates_cache();
		
		$discount_stats         = DMFWC_Helper::get_discount_stats();
		$active_discounts_count = $discount_stats['active'];
		
		return [ 'success' => true, 'data' => [ 'message' => __( 'Discounts deactivated successfully.', 'discount-master-for-woocommerce' ), 'activeDiscountsCount' => $active_discounts_count, 'statusCounts' => self::get_status_counts( $discount_stats ), 'badges' => self::get_discount_badges( $discount_ids ) ] ];
	}

	/**
	 * The per-state totals the Discounts list's filter links show, keyed by the link they belong to.
	 *
	 * Sent back with every bulk action so the links keep agreeing with the rows without a reload.
	 *
	 * @param array $stats The result of DMFWC_Helper::get_discount_stats().
	 *
	 * @return int[] Counts keyed `total`, `active`, `scheduled`, `expired`, `inactive` and `trash`.
	 */
	private static function get_status_counts( array $stats ): array {
		return [
			'total'     => (int) $stats['total'],
			'active'    => (int) $stats['active'],
			'scheduled' => (int) $stats['scheduled'],
			'expired'   => (int) $stats['expired'],
			'inactive'  => (int) $stats['inactive'],
			'trash'     => DMFWC_Helper::count_trashed_discounts(),
		];
	}

	/**
	 * Resolves the status badge each discount should now be showing after a bulk action.
	 *
	 * The browser used to relabel rows optimistically: activate meant "Active", deactivate meant
	 * "Inactive". That is wrong for anything carrying a schedule - activating a discount whose
	 * start date has not arrived leaves it Scheduled, not Active - and the row would then
	 * contradict the counters, which do apply the date test. The server resolves the real state
	 * with the same DMFWC_Helper::get_discount_status() the table itself renders from, and the
	 * browser just paints what it is told.
	 *
	 * @param array $discount_ids Discount post IDs the bulk action touched.
	 *
	 * @return array Map of discount ID to [ 'label' => string, 'class' => string ].
	 */
	private static function get_discount_badges( array $discount_ids ): array {
		$states = [
			'active'    => [ 'label' => __( 'Active', 'discount-master-for-woocommerce' ), 'class' => 'pwp-badge-primary' ],
			'scheduled' => [ 'label' => __( 'Scheduled', 'discount-master-for-woocommerce' ), 'class' => 'pwp-badge-info' ],
			'expired'   => [ 'label' => __( 'Expired', 'discount-master-for-woocommerce' ), 'class' => 'pwp-badge-info' ],
			'inactive'  => [ 'label' => __( 'Inactive', 'discount-master-for-woocommerce' ), 'class' => 'pwp-badge-danger' ],
		];

		$badges = [];

		foreach( $discount_ids as $discount_id ) {
			$status = DMFWC_Helper::get_discount_status( (int) $discount_id );

			$badges[ (int) $discount_id ] = $states[ $status ];
		}

		return $badges;
	}

	/**
	 * The option names the settings screen is allowed to save, so the WP-CLI settings commands and
	 * save_settings() share one list.
	 *
	 * @return string[]
	 */
	public static function get_allowed_settings(): array {
		return [
			DMFWC::$DMFWC_PLUGIN_SLUG . '_cross_subtotal_activated',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_cross_total_activated',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_activated',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_custom_text',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_round',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_activated',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_custom_text',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_fee_tax_suffix_activated',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_fee_tax_suffix_custom_text',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_savings_cache_duration',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_on_sale_products',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_best_discount_activated',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_round_prices',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_attribution_model',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_attribution_window',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_activated',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_discount_type',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_custom_text',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_round',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_background_color',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_font_size',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_font_weight',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_color',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_border_style',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_border_width',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_border_color',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_border_radius',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_position',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_padding',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_sales_flash_margin',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_activated',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_animation',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_animation_duration',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_delay',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_distance',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_interactive',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_min_width',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_max_width',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_reposition_on_scroll',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_side',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_trigger',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_open_triggers',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_close_triggers',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_background_color',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_tooltips_color',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_spend_more_progress_activated',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_delete_data_on_uninstall',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_product_catalog_feed_activated',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_product_catalog_feed_price_field',
			DMFWC::$DMFWC_PLUGIN_SLUG . '_product_feed_manager_activated',
		];
	}

	/**
	 * Saves the provided settings by updating the corresponding WordPress options.
	 *
	 * Saving the Product Feed Manager toggle also clears that plugin's cached attribute dropdown.
	 * It stores the dropdown as rendered HTML in a transient for three hours, so the Discount Master
	 * price attributes would otherwise not appear until the cache happened to expire.
	 *
	 * A value the option does not recognise used to be dropped on the floor and the screen still
	 * reported that everything had been saved. One button saves five sidebar panels, so a setting
	 * that quietly refused to change was all but impossible to find. Rejections are collected
	 * instead, and the returned WP_Error names the panel and the field behind each one so the
	 * screen can open that panel and mark the setting. Everything that did pass is still saved.
	 *
	 * @param array $form_data A URL-encoded string containing key-value pairs of settings to be saved.
	 *                           Each key represents an option name, and its value is the corresponding setting value.
	 *
	 * @return array|WP_Error Returns an array with a success message on successful save, or a WP_Error object
	 *                        if the form data is empty or invalid.
	 */
	public function save_settings( array $form_data ) {
		if( empty( $form_data ) ) {
			return new WP_Error( 'empty_form_data', __( 'Please enter settings.', 'discount-master-for-woocommerce' ) );
		}
		
		$allowed_settings = self::get_allowed_settings();

		/**
		 * Lets an add-on name the settings it keeps on the Settings screen. Values are saved as text.
		 *
		 * @param string[] $allowed_settings Option names the screen may save.
		 */
		$allowed_settings = (array) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_allowed_settings', $allowed_settings );

		$savings_cache_duration_key = DMFWC::$DMFWC_PLUGIN_SLUG . '_savings_cache_duration';
		$on_sale_products_key       = DMFWC::$DMFWC_PLUGIN_SLUG . '_on_sale_products';
		$round_prices_key           = DMFWC::$DMFWC_PLUGIN_SLUG . '_round_prices';
		$attribution_model_key      = DMFWC::$DMFWC_PLUGIN_SLUG . '_attribution_model';
		$attribution_window_key     = DMFWC::$DMFWC_PLUGIN_SLUG . '_attribution_window';
		$product_catalog_feed_key   = DMFWC::$DMFWC_PLUGIN_SLUG . '_product_catalog_feed_price_field';
		$product_feed_manager_key   = DMFWC::$DMFWC_PLUGIN_SLUG . '_product_feed_manager_activated';

		$setting_labels = [
			$savings_cache_duration_key => [ 'performance', __( 'Refresh interval', 'discount-master-for-woocommerce' ) ],
			$on_sale_products_key       => [ 'pricing', __( 'Default for all discounts', 'discount-master-for-woocommerce' ) ],
			$round_prices_key           => [ 'pricing', __( 'Round discounted prices', 'discount-master-for-woocommerce' ) ],
			$attribution_model_key      => [ 'attribution', __( 'Attribution model', 'discount-master-for-woocommerce' ) ],
			$attribution_window_key     => [ 'attribution', __( 'Attribution window', 'discount-master-for-woocommerce' ) ],
			$product_catalog_feed_key   => [ 'pricing', __( 'Write the discounted price into', 'discount-master-for-woocommerce' ) ],
		];

		$errors = [];

		foreach( $form_data as $key => $value ) {
			$key = sanitize_key( $key );

			if( !in_array( $key, $allowed_settings, true ) ) {
				continue;
			}

			if( DMFWC::$DMFWC_PLUGIN_SLUG . '_delete_data_on_uninstall' === $key && !current_user_can( 'manage_options' ) && !( defined( 'WP_CLI' ) && WP_CLI ) ) {
				continue;
			}

			if( !self::is_valid_setting_value( $key, $value ) ) {
				$errors[] = $this->rejected_setting_error( $key, $setting_labels );

				continue;
			}

			if( $savings_cache_duration_key === $key ) {
				$value = absint( $value );

				if( !array_key_exists( $value, DMFWC_Helper::get_savings_cache_duration_options() ) ) {
					$errors[] = $this->rejected_setting_error( $key, $setting_labels );

					continue;
				}

				delete_transient( DMFWC::$DMFWC_PLUGIN_SLUG . '_savings_stats_v3' );
			} elseif( $on_sale_products_key === $key ) {
				$value = sanitize_key( $value );

				if( !array_key_exists( $value, DMFWC_Helper::get_global_on_sale_policy_options() ) ) {
					$errors[] = $this->rejected_setting_error( $key, $setting_labels );

					continue;
				}
			} elseif( $round_prices_key === $key ) {
				$value = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';

				if( !array_key_exists( $value, DMFWC_Helper::get_round_prices_options() ) ) {
					$errors[] = $this->rejected_setting_error( $key, $setting_labels );

					continue;
				}
			} elseif( $attribution_model_key === $key ) {
				$value = sanitize_key( $value );

				if( !array_key_exists( $value, DMFWC_Attribution::get_model_options() ) ) {
					$errors[] = $this->rejected_setting_error( $key, $setting_labels );

					continue;
				}
			} elseif( $attribution_window_key === $key ) {
				$value = absint( $value );

				if( !array_key_exists( $value, DMFWC_Attribution::get_window_options() ) ) {
					$errors[] = $this->rejected_setting_error( $key, $setting_labels );

					continue;
				}
			} elseif( $product_catalog_feed_key === $key ) {
				$value = sanitize_key( $value );

				if( !array_key_exists( $value, DMFWC_Product_Feed_Integration::get_price_field_options() ) ) {
					$errors[] = $this->rejected_setting_error( $key, $setting_labels );

					continue;
				}
			} elseif( $product_feed_manager_key === $key ) {
				$value = sanitize_text_field( $value );

				delete_transient( '_wpfm_cache_product_attributes_dropdown' );
			} else {
				$value = sanitize_text_field( $value );

				if( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_activated' === $key && !empty( $value ) && empty( get_option( $key ) ) ) {
					update_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_since', time() );
				}
			}

			update_option( $key, $value );
		}

		if( !empty( $errors ) ) {
			return new WP_Error( $errors[0]['code'], $errors[0]['message'], [ 'errors' => $errors ] );
		}

		return [ 'success' => true, 'data' => [ 'message' => __( 'Settings saved successfully.', 'discount-master-for-woocommerce' ) ] ];
	}

	/**
	 * Says whether a value fits the kind of setting it is saved to.
	 *
	 * Switches take 1 or 0 (empty counts as off), colours a hex colour (or nothing, which means the theme's own), and
	 * the tooltip timings and sizes a plain number from zero up. An add-on can name the only values a
	 * choice setting accepts through the `dmfwc_setting_choices` filter. Everything else is free
	 * text and passes, and so does the five settings whose own branch in save_settings() checks
	 * them against their option lists.
	 *
	 * @param string $key   The option name.
	 * @param mixed  $value The submitted value.
	 *
	 * @return bool
	 */
	public static function is_valid_setting_value( string $key, $value ): bool {
		$name = substr( $key, strlen( DMFWC::$DMFWC_PLUGIN_SLUG . '_' ) );

		$switches = [ 'cross_subtotal_activated', 'cross_total_activated', 'you_saved_activated', 'you_saved_round', 'omnibus_activated', 'fee_tax_suffix_activated', 'best_discount_activated', 'sales_flash_activated', 'sales_flash_round', 'tooltips_activated', 'tooltips_interactive', 'tooltips_reposition_on_scroll', 'spend_more_progress_activated', 'delete_data_on_uninstall', 'product_catalog_feed_activated', 'product_feed_manager_activated' ];
		$colours  = [ 'tooltips_background_color', 'tooltips_color' ];
		$numbers  = [ 'tooltips_animation_duration', 'tooltips_delay', 'tooltips_distance', 'tooltips_min_width', 'tooltips_max_width' ];

		if( in_array( $name, $switches, true ) ) {
			$value = is_scalar( $value ) ? (string) $value : $value;

			return in_array( $value, [ '', '0', '1' ], true );
		}

		if( in_array( $name, $colours, true ) ) {
			return is_string( $value ) && ( '' === $value || null !== sanitize_hex_color( $value ) );
		}

		if( in_array( $name, $numbers, true ) ) {
			return is_string( $value ) && ( '' === $value || ( is_numeric( $value ) && (float) $value >= 0 ) );
		}

		/**
		 * Lets an add-on name the only values a choice setting may be saved with.
		 *
		 * @param array<string, string[]> $choices Option name to its accepted values. A setting not listed is not checked.
		 */
		$choices = (array) apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_setting_choices', [] );

		if( isset( $choices[ $key ] ) ) {
			return is_string( $value ) && in_array( $value, array_map( 'strval', (array) $choices[ $key ] ), true );
		}

		return true;
	}

	/**
	 * Describes one setting the save refused, together with the panel it lives on.
	 *
	 * @param string $key    The option name that was rejected.
	 * @param array  $labels Option name to panel slug and field label.
	 *
	 * @return array
	 */
	private function rejected_setting_error( string $key, array $labels ): array {
		$label = $labels[ $key ][1] ?? $key;

		return [
			'code'    => 'invalid_setting',
			/* translators: %s: name of the setting. */
			'message' => sprintf( __( '"%s" was left unchanged: that value does not fit this setting.', 'discount-master-for-woocommerce' ), $label ),
			'panel'   => $labels[ $key ][0] ?? '',
			'field'   => $key,
		];
	}
	
	/**
	 * Get all discounts for export to CSV
	 *
	 * Meta values are JSON encoded rather than flattened onto a pipe separator. A pipe cannot
	 * say whether a cell held one string or a one-item list, so import_discounts() had to guess
	 * and guessed "list" every time - every scalar came back as an array, which is why an
	 * imported rule read "Array" for its notes and had every display toggle switched back on.
	 * implode() also reduced the nested tier and BOGO meta to the literal string "Array" here,
	 * before the file was ever written. JSON survives both shapes, and import_discounts() still
	 * reads a file exported by an older version.
	 *
	 * The post columns are encoded the same way, for two reasons: JSON turns the line breaks in
	 * a description into a literal \n, so one discount is always one line of the file; and every
	 * text cell then starts with a quote, which is what lets the import undo the leading
	 * apostrophe the spreadsheet-formula guard adds without ever mistaking it for real content.
	 *
	 * @return array
	 */
	public function get_discounts_for_export(): array {
		$args = [
			'post_type'      => DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts',
			'post_status'    => 'any',
			'posts_per_page' => - 1,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		];
		
		$query = new WP_Query( $args );
		
		$discounts = [];
		
		if( !empty( $query->posts ) ) {
			foreach( $query->posts as $post ) {
				$discount_meta = DMFWC_Helper::get_discount_post_meta( $post );
				$post_fields   = [];

				foreach( $discount_meta as $meta_item_key => $meta_item_value ) {
					$meta_item_value = maybe_unserialize( $meta_item_value[0] ?? '' );
					$encoded_value   = wp_json_encode( $meta_item_value );

					$discount_meta[ $meta_item_key ] = ( false === $encoded_value ) ? '' : $encoded_value;
				}

				foreach( (array) $post as $post_field_key => $post_field_value ) {
					$encoded_value = wp_json_encode( $post_field_value );

					$post_fields[ $post_field_key ] = ( false === $encoded_value ) ? '' : $encoded_value;
				}

				$discounts[] = array_merge( $post_fields, $discount_meta );
			}
		}
		
		$all_keys = [];
		foreach( $discounts as $discount ) {
			foreach( array_keys( $discount ) as $key ) {
				$all_keys[ $key ] = true;
			}
		}
		$all_keys = array_keys( $all_keys );
		
		foreach( $discounts as &$discount ) {
			foreach( $all_keys as $key ) {
				if( !array_key_exists( $key, $discount ) ) {
					$discount[ $key ] = '';
				}
			}
			$discount = array_merge( array_flip( $all_keys ), $discount );
		}
		unset( $discount );
		
		return $discounts;
	}
	
	/**
	 * Builds the CSV text of every discount rule.
	 *
	 * @return string The file contents, empty when there are no rules.
	 */
	public function export_discounts_csv(): string {
		$discounts = $this->get_discounts_for_export();
		
		$csv_content = '';
		
		if( !empty( $discounts ) ) {
			$headers     = array_keys( $discounts[0] );
			$csv_content .= '"' . implode( '","', array_map( [ $this, 'csv_escape_cell' ], $headers ) ) . '"' . PHP_EOL;
			
			foreach( $discounts as $discount ) {
				$cells        = array_map( [ $this, 'csv_escape_cell' ], array_values( $discount ) );
				$csv_content .= '"' . implode( '","', $cells ) . '"' . PHP_EOL;
			}
		}
		
		return $csv_content;
	}
	
	/**
	 * Sends the discount rules to the browser as a CSV download (admin-post handler).
	 *
	 * Nothing is written to the uploads folder or the Media Library, so the file is never public.
	 *
	 * @return void
	 */
	public function handle_export_discounts(): void {
		check_admin_referer( DMFWC::$DMFWC_PLUGIN_SLUG . '_export_discounts' );
		
		if( !current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export discounts.', 'discount-master-for-woocommerce' ), '', [ 'response' => 403 ] );
		}
		
		$timezone        = new DateTimeZone( wp_timezone_string() );
		$datetime_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$filename        = sanitize_file_name( 'Discount Export - ' . wp_date( $datetime_format, null, $timezone ) . '.csv' );
		
		while( ob_get_level() > 0 ) {
			ob_end_clean();
		}
		
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		
		echo $this->export_discounts_csv(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A CSV download, every cell is escaped by csv_escape_cell().
		
		exit;
	}
	
	/**
	 * Escapes a single CSV cell against RFC 4180 quoting and spreadsheet formula injection.
	 *
	 * @param mixed $value The raw cell value.
	 *
	 * @return string The escaped cell value, safe to wrap in double quotes.
	 */
	private function csv_escape_cell( $value ): string {
		$value = (string) $value;

		if ( '' !== $value && in_array( $value[0], [ '=', '+', '-', '@', "\t", "\r" ], true ) ) {
			$value = "'" . $value;
		}

		return str_replace( '"', '""', $value );
	}

	/**
	 * Removes the apostrophe csv_escape_cell() adds in front of a cell a spreadsheet would
	 * otherwise read as a formula.
	 *
	 * Exact inverse of that guard: the apostrophe only comes off when the character behind it is
	 * one of the six that triggered it. Every cell this plugin writes is JSON, so a text value
	 * always opens with a quote and can never be confused with an escaped one.
	 *
	 * @param string $value The cell as read from the file.
	 *
	 * @return string The original cell value.
	 */
	private function csv_unescape_cell( string $value ): string {
		if ( 2 <= strlen( $value ) && "'" === $value[0] && in_array( $value[1], [ '=', '+', '-', '@', "\t", "\r" ], true ) ) {
			return substr( $value, 1 );
		}

		return $value;
	}

	/**
	 * Splits the raw file into one string per CSV record.
	 *
	 * Line breaks inside a quoted cell belong to the value, not to the file, so splitting on the
	 * newline alone tore a discount whose description ran over several lines into fragments and
	 * imported each one as a separate rule. Quote state is tracked across the whole file, and a
	 * doubled quote flips it twice and therefore leaves it where it was.
	 *
	 * @param string $contents The raw file contents.
	 *
	 * @return array List of record strings, blank lines removed.
	 */
	private function csv_split_records( string $contents ): array {
		$records   = [];
		$record    = '';
		$in_quotes = false;
		$length    = strlen( $contents );

		for ( $index = 0; $index < $length; $index++ ) {
			$character = $contents[ $index ];

			if ( '"' === $character ) {
				$in_quotes = !$in_quotes;
			}

			if ( !$in_quotes && ( "\n" === $character || "\r" === $character ) ) {
				if ( '' !== trim( $record ) ) {
					$records[] = $record;
				}

				$record = '';

				continue;
			}

			$record .= $character;
		}

		if ( '' !== trim( $record ) ) {
			$records[] = $record;
		}

		return $records;
	}

	/**
	 * Parses one CSV record into its cells.
	 *
	 * The escape character is passed as an empty string on purpose. PHP's default is a backslash,
	 * which is not part of the CSV format at all: it swallowed the backslashes JSON puts in front
	 * of a quote inside a string, so any value containing a quotation mark came back broken.
	 *
	 * @param string $record One record as returned by csv_split_records().
	 *
	 * @return array The cell values.
	 */
	private function csv_parse_record( string $record ): array {
		return array_map( [ $this, 'csv_unescape_cell' ], array_map( 'strval', str_getcsv( $record, ',', '"', '' ) ) );
	}

	/**
	 * Imports discounts from an uploaded file by processing the file's content and saving discount data into the database.
	 *
	 * Two cell formats are read. A cell written by get_discounts_for_export() is JSON, and
	 * decodes back to exactly the shape the meta key held when it was exported. Anything that
	 * is not valid JSON came from a file exported before that change, where a list was
	 * flattened onto pipes and a scalar was written bare: those are split on the pipe only
	 * when one is present, and the five keys in $excludes are left alone because their values
	 * are free text that may legitimately contain one. The pipe is never applied to a cell that
	 * decoded as JSON, so a current export whose custom text happens to contain one keeps it.
	 * Everything is still run through sanitize_text_field() at whatever depth it arrives, and a
	 * cell holding JSON null is read as an empty string so nothing hands map_deep() a null.
	 *
	 * @param array $uploaded_file Contains uploaded file data including the file to be imported.
	 *
	 * @return array|WP_Error Returns success message data on successful import or WP_Error on failure.
	 */
	public function import_discounts( array $uploaded_file ) {
		if( empty( $uploaded_file ) ) {
			return new WP_Error( 'empty_import_file', __( 'Please select a file to import.', 'discount-master-for-woocommerce' ) );
		}
		
		global $wp_filesystem;
		
		if( !function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		
		$credentials = request_filesystem_credentials( site_url() );
		
		if( !WP_Filesystem( $credentials ) ) {
			return new WP_Error( 'filesystem_error', __( 'Filesystem access denied.', 'discount-master-for-woocommerce' ) );
		}
		
		$uploaded_file = wp_handle_upload( $uploaded_file, [ 'test_form' => false ] );
		
		if( isset( $uploaded_file['error'] ) ) {
			return new WP_Error( 'upload_error', $uploaded_file['error'] );
		}
		
		$file_contents = $wp_filesystem->get_contents( $uploaded_file['file'] );
		
		wp_delete_file( $uploaded_file['file'] );
		
		if( false === $file_contents ) {
			return new WP_Error( 'file_read_error', __( 'Error reading file contents.', 'discount-master-for-woocommerce' ) );
		}
		
		return $this->import_discounts_from_csv( (string) $file_contents );
	}
	
	/**
	 * Creates a discount for every record of CSV text written by export_discounts_csv().
	 *
	 * Takes the text itself, so nothing is written to the uploads folder.
	 *
	 * @param string $file_contents The CSV text.
	 * @param int    $max_records   Optional. The most records to accept, 0 for no limit.
	 *
	 * @return array|WP_Error Returns success message data and the new rule ids, or WP_Error on failure.
	 */
	public function import_discounts_from_csv( string $file_contents, int $max_records = 0 ) {
		$created = [];
		$records = $this->csv_split_records( $file_contents );

		if( empty( $records ) ) {
			return new WP_Error( 'empty_import_file', __( 'The selected file contains no discounts.', 'discount-master-for-woocommerce' ) );
		}

		if( 0 < $max_records && count( $records ) > $max_records + 1 ) {
			return new WP_Error( 'too_many_records', __( 'The CSV text holds too many discounts.', 'discount-master-for-woocommerce' ) );
		}

		$headers = $this->csv_parse_record( (string) array_shift( $records ) );

		foreach( $records as $record ) {
			$row          = $this->csv_parse_record( $record );
			$row_count    = count( $row );
			$header_count = count( $headers );
			if( $row_count < $header_count ) {
				$row = array_pad( $row, $header_count, '' );
			} elseif( $row_count > $header_count ) {
				$row = array_slice( $row, 0, $header_count );
			}
			if( empty( $row ) ) {
				continue;
			}

			$row        = array_combine( $headers, $row );
			$json_cells = [];

			foreach( $row as $cell_key => $cell_value ) {
				$decoded_value = json_decode( (string) $cell_value, true );

				if( JSON_ERROR_NONE !== json_last_error() ) {
					continue;
				}

				$row[ $cell_key ]        = ( null === $decoded_value ) ? '' : $decoded_value;
				$json_cells[ $cell_key ] = true;
			}

			$post_data = [
				'post_type'    => DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts',
				'post_status'  => $row['post_status'] ?? 'publish',
				'post_title'   => $row['post_title'] ?? '',
				'post_content' => $row['post_content'] ?? '',
				'menu_order'   => $row['menu_order'] ?? 0,
			];
			
			$post_id = wp_insert_post( wp_slash( $post_data ) );
			
			if( !is_wp_error( $post_id ) ) {
				if( 0 < (int) $post_id ) {
					$created[] = (int) $post_id;
				}

				$row = array_filter(
					$row,
					function( $key ) {
						return false !== strpos( $key, DMFWC::$DMFWC_PLUGIN_SLUG );
					},
					ARRAY_FILTER_USE_KEY
				);
				
				$excludes = [
					'dmfwc_post_title',
					'dmfwc_post_content',
					'dmfwc_discount_start_date',
					'dmfwc_discount_end_date',
					'dmfwc_discount_activated',
				];

				foreach( $row as $cell_key => $meta_value ) {
					$is_legacy_cell = empty( $json_cells[ $cell_key ] );
					$meta_key       = sanitize_key( $cell_key );

					if( 0 === strpos( $meta_key, '_' ) ) {
						continue;
					}

					if( $is_legacy_cell && is_string( $meta_value ) && !in_array( $meta_key, $excludes, true ) && false !== strpos( $meta_value, '|' ) ) {
						$meta_value = explode( '|', $meta_value );
					}

					$meta_value = map_deep( $meta_value, 'sanitize_text_field' );

					update_post_meta( $post_id, $meta_key, wp_slash( $meta_value ) );
				}
			}
		}
		
		return [ 'success' => true, 'data' => [ 'message' => __( 'Discounts imported successfully.', 'discount-master-for-woocommerce' ), 'ids' => $created ] ];
	}
	
	/**
	 * Populates discount fields with metadata and post information for a given discount ID.
	 *
	 * @param int|string $discount_id The ID of the discount to populate fields for.
	 *                                 If the ID is invalid or corresponds to a non-existent post, an error is returned.
	 *
	 * @return array|WP_Error Returns an array with the success status and populated discount data if valid.
	 *                         Returns a WP_Error object in case of an invalid or empty discount ID.
	 */
	public function populate_discount_fields( $discount_id ) {
		if( empty( $discount_id ) ) {
			return new WP_Error( 'invalid_discount_id', __( 'Invalid discount ID.', 'discount-master-for-woocommerce' ) );
		}
		
		$discount = get_post( $discount_id );
		
		if( empty( $discount ) || DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' !== $discount->post_type || 'trash' === $discount->post_status ) {
			return new WP_Error( 'invalid_discount_id', __( 'Invalid discount ID.', 'discount-master-for-woocommerce' ) );
		}
		
		$discount_meta = DMFWC_Helper::get_discount_post_meta( $discount );
		
		$final_discount_meta = [];
		
		foreach( $discount_meta as $meta_key => $meta_value ) {
			$final_discount_meta[ $meta_key ] = DMFWC_Helper::populate_discount_field_meta( $meta_key, $meta_value, $discount_meta );
		}
		
		$final_discount_meta = $this->backfill_condition_match_modes( $final_discount_meta );

		$final_discount_meta['post_title']   = $discount->post_title;
		$final_discount_meta['post_content'] = $discount->post_content;

		return [ 'success' => true, 'data' => $final_discount_meta ];
	}

	/**
	 * Fills in the per-row Match choice for rules saved before that field existed.
	 *
	 * Those rows had no say in how several picked items combine: categories and tags always
	 * needed every one of them, and products followed the rule's own AND/OR setting. Opening
	 * such a rule in an editor that now shows the field and saving it would write whatever the
	 * select happened to land on, quietly changing the rule, so the old meaning is written into
	 * the form instead.
	 *
	 * @param array $meta Flattened discount meta as returned to the editor.
	 *
	 * @return array The same meta, with a Match choice for every product, category and tag row.
	 */
	private function backfill_condition_match_modes( array $meta ): array {
		$slug       = DMFWC::$DMFWC_PLUGIN_SLUG;
		$conditions = $meta[ $slug . '_discount_conditions' ] ?? [];

		if( !is_array( $conditions ) || empty( $conditions ) ) {
			return $meta;
		}

		$match_mode_key = $slug . '_discount_conditions_match_mode';
		$match_modes    = $meta[ $match_mode_key ] ?? [];
		$logic_default  = ( 'or' === ( $meta[ $slug . '_discount_conditions_logic' ] ?? 'and' ) ) ? 'any' : 'all';

		if( !is_array( $match_modes ) ) {
			$match_modes = [];
		}

		foreach( $conditions as $row => $type ) {
			if( !in_array( $type, [ 'products', 'product-category', 'product-tag' ], true ) ) {
				continue;
			}

			if( !empty( $match_modes[ $row ] ) ) {
				continue;
			}

			$match_modes[ $row ] = ( 'products' === $type ) ? $logic_default : 'all';
		}

		$meta[ $match_mode_key ] = $match_modes;

		return $meta;
	}
	
	/**
	 * Updates the menu order of the specified discounts.
	 *
	 * The IDs arrive in the order the rows are shown on one page of the list, so the position they
	 * are written to has to be counted from the start of that page rather than from 1. Without the
	 * offset, dragging a row on page 2 renumbers those rows 1..10 and moves the whole page to the
	 * front of the list.
	 *
	 * A search or status filter shows a scattered subset of the list, so there is no range to count
	 * from. With $filtered the IDs only swap places among the slots they already hold in the full
	 * list, and every rule that is not in the result keeps its place.
	 *
	 * @param array $discount_ids IDs of the discounts to update, in their new display order.
	 * @param int   $offset       Number of discounts shown on the pages before this one.
	 * @param bool  $filtered     True when the IDs come from a filtered list. The offset is ignored.
	 *
	 * @return array|WP_Error Returns an array with a success message on successful update, or a WP_Error object
	 *                        if the provided discount IDs are empty or invalid.
	 */
	public function update_discounts_menu_order( array $discount_ids, int $offset = 0, bool $filtered = false ) {
		if( empty( $discount_ids ) ) {
			return new WP_Error( 'empty_discount_id', __( 'Please select discounts to update menu order.', 'discount-master-for-woocommerce' ) );
		}
		
		$discount_ids = $this->only_discount_ids( $discount_ids );
		
		if( empty( $discount_ids ) ) {
			return new WP_Error( 'invalid_post', __( 'Invalid discount.', 'discount-master-for-woocommerce' ) );
		}

		if( $filtered ) {
			foreach( $this->merge_into_full_order( $discount_ids ) as $discount_id => $menu_order ) {
				if( (int) get_post_field( 'menu_order', $discount_id ) === $menu_order ) {
					continue;
				}

				wp_update_post( [
					'ID'         => $discount_id,
					'menu_order' => $menu_order,
				] );
			}

			return [
				'success' => true,
				'data'    => [
					'message' => __( 'Discounts menu order updated successfully.', 'discount-master-for-woocommerce' ),
					'offset'  => 0,
				],
			];
		}

		$offset = max( 0, $offset );

		foreach( array_values( $discount_ids ) as $key => $discount_id ) {
			wp_update_post( [
				'ID'         => $discount_id,
				'menu_order' => $offset + $key + 1,
			] );
		}

		return [
			'success' => true,
			'data'    => [
				'message' => __( 'Discounts menu order updated successfully.', 'discount-master-for-woocommerce' ),
				'offset'  => $offset,
			],
		];
	}
	
	/**
	 * Works out the new priorities of the reordered rules of a filtered list.
	 *
	 * The dragged rules swap the priorities they already hold among themselves, so every rule that
	 * is not in the result keeps its place and its number. When two of the dragged rules share a
	 * priority, swapping numbers cannot order them, so the whole list is renumbered 1..N instead,
	 * with the dragged rules in their new order inside the slots they held. Ties are read in ID
	 * order, so the result does not depend on how the database breaks them.
	 *
	 * @param array $discount_ids IDs of the filtered rules, in their new display order.
	 *
	 * @return array New menu_order values keyed by rule ID. Empty when no ID is a listed rule.
	 */
	private function merge_into_full_order( array $discount_ids ): array {
		$rules = DMFWC_Helper::get_discounts( [
			'orderby' => [
				'menu_order' => 'ASC',
				'ID'         => 'ASC',
			],
		] );

		$full_order = array_map( 'intval', wp_list_pluck( $rules, 'ID' ) );
		$moved      = array_values( array_intersect( array_unique( array_map( 'intval', $discount_ids ) ), $full_order ) );

		if( empty( $moved ) ) {
			return [];
		}

		$slots       = array_keys( array_intersect( $full_order, $moved ) );
		$slot_orders = [];

		foreach( $slots as $slot ) {
			$slot_orders[] = (int) $rules[ $slot ]->menu_order;
		}

		if( count( array_unique( $slot_orders ) ) === count( $slot_orders ) ) {
			return array_combine( $moved, $slot_orders );
		}

		foreach( $slots as $index => $slot ) {
			$full_order[ $slot ] = $moved[ $index ];
		}

		$new_orders = [];

		foreach( $full_order as $position => $discount_id ) {
			$new_orders[ $discount_id ] = $position + 1;
		}

		return $new_orders;
	}

	/**
	 * Add "Go to page" input field to pagination links
	 *
	 * `paginate_links_output` is a global WordPress filter, not an admin-only one, so it also
	 * runs on every front-end call to paginate_links() - WooCommerce's shop/category pagination
	 * and the theme's blog pagination included. Only this plugin's own AJAX widgets pass a
	 * `data` argument, so a call missing it is not this plugin's own markup to wrap and must be
	 * returned untouched. See the 2026-09-23 changelog entry for the report.
	 *
	 * @param $r
	 * @param $args
	 *
	 * @return string
	 */
	public function paginate_links_output( $r, $args ): string {
		if ( ! isset( $args['data'] ) ) {
			return $r;
		}

		$r = self::add_pagination_btn_classes( $r );

		ob_start();
		?>
        <div class="pagination-wrapper">
			<?php
			if( isset( $args['data']['found_posts'] ) && $args['data']['found_posts'] >= 10 && isset( $args['total'] ) && $args['total'] > 1 ) {
				$field_args = [
					'type'          => 'select',
					'class'         => 'posts-per-page',
					'wrapper_class' => 'posts-per-page-list',
					'label'         => __( '# Results', 'discount-master-for-woocommerce' ),
				];

				$field_args['options'] = [
					10 => 10,
					20 => 20,
				];

				if( $args['data']['found_posts'] >= 50 ) {
					$field_args['options'][50] = 50;
				}

				if( $args['data']['found_posts'] >= 100 ) {
					$field_args['options'][100] = 100;
				}

				if( $args['data']['found_posts'] >= 200 ) {
					$field_args['options'][200] = 200;
				}

				$field_args['value'] = $args['data']['posts_per_page'];

				DMFWC_Admin::render_field( $field_args );
				?>
                <div class="pwp-pagination">
					<?php echo wp_kses( $r, wp_kses_allowed_html( 'post' ) ); ?>
                </div>
				<?php

				$field_args = [
					'type'          => 'text',
					'class'         => 'numeric-only',
					'wrapper_class' => 'go-to-page',
					'label'         => __( 'Go to page', 'discount-master-for-woocommerce' ),
					'attributes'    => [
						'data-min' => 1,
						'data-max' => $args['total'],
					],
				];

				DMFWC_Admin::render_field( $field_args );
			}
			?>
        </div>
		<?php
		
		return ob_get_clean();
	}
	
	/**
	 * Load the panels for the settings tab's "Display" sidebar category.
	 * @return void
	 */
	public function settings_tab_content_display() {
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/cross-subtotal.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/cross-total.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/you-saved.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/fee-tax-suffix.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/omnibus.php';
	}

	/**
	 * Load the panels for the settings tab's "Pricing" sidebar category.
	 * @return void
	 */
	public function settings_tab_content_pricing() {
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/on-sale-products.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/best-discount.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/round-prices.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/product-catalog-feed.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/product-feed-manager.php';
	}

	/**
	 * Load the panels for the settings tab's "Performance" sidebar category.
	 * @return void
	 */
	public function settings_tab_content_performance() {
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/savings-cache.php';
	}

	/**
	 * Load the panels for the settings tab's "Attribution" sidebar category.
	 * @return void
	 */
	public function settings_tab_content_attribution() {
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/attribution.php';
	}

	/**
	 * Load the panels for the settings tab's "Advanced" sidebar category.
	 * @return void
	 */
	public function settings_tab_content_advanced() {
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/use-with-claude.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/delete-data-on-uninstall.php';
	}

	/**
	 * Names this plugin as the source of feed prices, on the feed plugin's own screens.
	 *
	 * Product Catalog Feed offers no seam for labelling where a mapped value came from, so the
	 * disclosure is printed beside its settings instead. Without it a discounted price in a feed
	 * reads as a fault in the feed rather than as a setting in this plugin.
	 * @return void
	 */
	public function product_catalog_feed_notice() {
		if( empty( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_catalog_feed_activated', 0 ) ) ) {
			return;
		}

		$screen = get_current_screen();

		if( !$screen instanceof WP_Screen || false === strpos( $screen->id, 'wpwoof' ) ) {
			return;
		}

		if( 'price' === get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_catalog_feed_price_field', 'sale_price' ) ) {
			$message = __( 'Discount Master is sending its own discounted price as the price in these feeds, so they carry no sale price at all.', 'discount-master-for-woocommerce' );
		} else {
			$message = __( 'Discount Master is replacing the sale price in these feeds with its own discounted price. The regular price is left as it is.', 'discount-master-for-woocommerce' );
		}

		printf(
			'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html( $message ),
			esc_url( admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-settings' ) ),
			esc_html__( 'Change this setting', 'discount-master-for-woocommerce' )
		);
	}

	/**
	 * Warns that another plugin is pricing the Product Catalog Feed feeds instead.
	 *
	 * Product Catalog Feed prices each product through WooCommerce Dynamic Pricing & Discounts when
	 * that plugin is installed, after the price getters DMFWC filters have already run, and it seeds
	 * that calculation from whatever those getters returned. Both plugins in play would publish a
	 * price discounted twice over, so DMFWC supplies nothing for those runs. Without this notice the
	 * setting simply looks as though it stopped working.
	 * @return void
	 */
	public function product_catalog_feed_conflict_notice() {
		if( empty( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_catalog_feed_conflict', 0 ) ) ) {
			return;
		}

		if( empty( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_catalog_feed_activated', 0 ) ) ) {
			return;
		}

		$screen = get_current_screen();

		if( !$screen instanceof WP_Screen || false === strpos( $screen->id, DMFWC::$DMFWC_PLUGIN_SLUG ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%1$s</p></div>',
			esc_html__( 'Product Catalog Feed prices its feeds through WooCommerce Dynamic Pricing & Discounts, which is active on this site, so Discount Master sent no prices to the last feed it generated. Using both would put a price in your feeds that is discounted twice over and that no shopper is ever charged. Deactivate one of the two plugins to decide which one prices your feeds. This notice clears itself the next time a feed is generated without it.', 'discount-master-for-woocommerce' )
		);
	}

	/**
	 * Names this plugin as the source of feed prices, on Product Feed Manager's own screens.
	 *
	 * Its price seam carries no way to label where a rewritten value came from - the multi-currency
	 * integrations that share the seam do not label theirs either - so the disclosure is printed
	 * beside its feeds instead. Without it a discounted price in a feed reads as a fault in the feed
	 * rather than as a setting in this plugin.
	 * @return void
	 */
	public function product_feed_manager_notice() {
		if( empty( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_feed_manager_activated', 0 ) ) ) {
			return;
		}

		$screen = get_current_screen();

		if( !$screen instanceof WP_Screen || false === strpos( $screen->id, 'product-feed' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-info"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'Discount Master is replacing the sale price and the current price in these feeds with its own discounted price. The regular price is left as it is, so a feed that does not map a Sale Price attribute will not change.', 'discount-master-for-woocommerce' ),
			esc_url( admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-settings' ) ),
			esc_html__( 'Change this setting', 'discount-master-for-woocommerce' )
		);
	}

	/**
	 * Warns that the Discount Master price attributes have stopped resolving.
	 *
	 * DMFWC_Product_Feed_Manager_Integration reads the product being exported off Product Feed
	 * Manager's data retriever through a bound closure, because its filter does not pass one. That
	 * is the only part of the integration not resting on a public seam, so when it stops reading -
	 * a renamed property, a rewritten retriever - the attributes quietly fall back to the feed's own
	 * price. Without this notice that shows up as feeds slowly going undiscounted with nothing to
	 * explain why.
	 * @return void
	 */
	public function product_feed_manager_attribute_notice() {
		if( empty( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_feed_manager_attribute_broken', 0 ) ) ) {
			return;
		}

		if( empty( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_product_feed_manager_activated', 0 ) ) ) {
			return;
		}

		$screen = get_current_screen();

		if( !$screen instanceof WP_Screen || false === strpos( $screen->id, DMFWC::$DMFWC_PLUGIN_SLUG ) ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%1$s</p></div>',
			esc_html__( 'The Discount Master price attributes could not read the product being exported the last time a feed was generated, so they fell back to the price the feed had already worked out. Product Feed Manager has most likely changed, and this plugin needs an update to follow it. Any feed using a Sale Price attribute is unaffected. This notice clears itself the next time the attributes resolve.', 'discount-master-for-woocommerce' )
		);
	}

	/**
	 * Modifies the row meta displayed for the plugin on the plugins page.
	 *
	 * @param array  $plugin_meta Array of the plugin's metadata.
	 * @param string $plugin_file Path to the plugin file, relative to the plugins directory.
	 * @param array  $plugin_data Array of plugin data.
	 * @param string $status Plugin status (e.g., 'active', 'inactive').
	 *
	 * @return array Modified array of plugin metadata.
	 */
	public function plugin_row_meta( array $plugin_meta, string $plugin_file, array $plugin_data, string $status ): array {
		if( 'discount-master-for-woocommerce/dmfwc.php' === $plugin_file ) {
			$plugin_meta[] = '<a href="https://precisionwp.net/product/discount-master-for-woocommerce/" target="_blank" aria-label="' . esc_attr__( '⚡ Upgrade to Pro', 'discount-master-for-woocommerce' ) . '">' . esc_html__( '⚡ Upgrade to Pro', 'discount-master-for-woocommerce' ) . '</a>';
		}
		
		return $plugin_meta;
	}
	
	/**
	 * Runs the one-time HPOS savings-meta backfill.
	 *
	 * Hooked to admin_init rather than to plugin activation, because a store can switch HPOS on
	 * long after the plugin was activated and that is the point at which the legacy rows become
	 * unreachable. Skipped on AJAX and gated on a capability so it only ever runs on a real
	 * admin page load by someone entitled to trigger a migration.
	 *
	 * @return void
	 */
	public function maybe_backfill_hpos_savings_meta(): void {
		if( wp_doing_ajax() || !current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		DMFWC_Helper::backfill_hpos_savings_meta();
	}

	/**
	 * Adds suggested text about the attribution cookie to Settings > Privacy > Policy Guide.
	 *
	 * Only while an active rule uses a URL condition, the same check that decides whether the
	 * capture script, and so the cookie, is loaded at all. The stated lifetime follows the
	 * attribution window setting.
	 *
	 * @return void
	 */
	public function add_privacy_policy_content(): void {
		if( !function_exists( 'wp_add_privacy_policy_content' ) || !DMFWC_Attribution::is_needed() ) {
			return;
		}

		$window = DMFWC_Attribution::get_window();

		if( 0 === $window ) {
			$lifetime = __( 'It is deleted when you close your browser.', 'discount-master-for-woocommerce' );
		} else {
			$options = DMFWC_Attribution::get_window_options();
			/* translators: %s: how long the cookie is kept, for example "30 days". */
			$lifetime = sprintf( __( 'It is kept for %s after your last visit to our store.', 'discount-master-for-woocommerce' ), $options[ $window ] );
		}

		$content  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Discount Master for WooCommerce sets the dmfwc_attribution cookie only while a discount rule uses a URL condition (landing page, campaign parameter, referrer or visited pages).', 'discount-master-for-woocommerce' ) . '</p>';
		$content .= '<strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'discount-master-for-woocommerce' ) . ' </strong>';
		/* translators: %s: the cookie name. */
		$content .= '<p>' . sprintf( esc_html__( 'When you visit our store we set a cookie named %s in your browser. It records the pages you arrived on from other websites or campaign links, their campaign parameters (such as utm_source or an ad click ID), the website that referred you and up to 20 pages you viewed here. We use it only to apply discounts that depend on how you reached our store.', 'discount-master-for-woocommerce' ), '<code>' . esc_html( DMFWC_Attribution::COOKIE_NAME ) . '</code>' ) . ' ' . esc_html( $lifetime ) . '</p>';

		wp_add_privacy_policy_content( __( 'Discount Master for WooCommerce', 'discount-master-for-woocommerce' ), $content );
	}

	/**
	 * Runs once: deletes the export CSVs older versions left in the uploads folder.
	 *
	 * Older versions wrote every export into uploads under a name starting with "Discount-Export"
	 * and added it to the Media Library, and an import of such a file left a copy there too. Some of
	 * those files have no extension at all, and one was written as "Discount Export - <date>" with
	 * spaces. Only plain files in uploads, or in a year/month folder of it, whose name starts with
	 * "Discount-Export" or "Discount Export" are touched, so other files a shop uploaded stay. The done
	 * marker is "2": a site that finished the first, .csv only version (marker "1") runs this once more.
	 * Skipped on AJAX and gated on a capability, like the other one-time migrations.
	 *
	 * @return void
	 */
	public function maybe_remove_old_export_files(): void {
		$option_key = DMFWC::$DMFWC_PLUGIN_SLUG . '_old_export_files_removed';

		if( wp_doing_ajax() || !current_user_can( 'manage_options' ) || '2' === get_option( $option_key, '' ) ) {
			return;
		}

		$attachments = get_posts( [
			'post_type'              => 'attachment',
			'post_status'            => 'inherit',
			'post_mime_type'         => 'text/csv',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		] );

		foreach( $attachments as $attachment_id ) {
			if( 0 === strpos( wp_basename( (string) get_attached_file( $attachment_id ) ), 'Discount-Export' ) ) {
				wp_delete_attachment( $attachment_id, true );
			}
		}

		$upload_dir = wp_upload_dir();
		$base_dir   = untrailingslashit( $upload_dir['basedir'] );
		$files      = array_merge(
			glob( $base_dir . '/Discount[- ]Export[-. ]*' ) ?: [],
			glob( $base_dir . '/[0-9][0-9][0-9][0-9]/[0-9][0-9]/Discount[- ]Export[-. ]*' ) ?: []
		);

		$real_base = (string) realpath( $base_dir );

		foreach( $files as $file ) {
			if( is_file( $file ) && !is_link( $file ) && '' !== $real_base && 0 === strpos( (string) realpath( dirname( $file ) ), $real_base ) ) {
				wp_delete_file( $file );
			}
		}

		update_option( $option_key, '2', false );
	}

	/**
	 * Labels the raw per-line savings meta keys on the Edit Order screen.
	 *
	 * Only ever reached in the admin: the front-end renders item meta through
	 * get_formatted_meta_data() with its default underscore hide-prefix, which drops both keys
	 * before these display filters run.
	 *
	 * @param string        $display_key The key WooCommerce is about to print.
	 * @param object        $meta The meta row being rendered.
	 * @param WC_Order_Item $item The line item the meta belongs to.
	 *
	 * @return string The label to print.
	 */
	public function order_item_display_meta_key( $display_key, $meta, $item ): string {
		$labels = [
			'_dmfwc_item_saved'          => __( 'Saved', 'discount-master-for-woocommerce' ),
			'_dmfwc_item_saved_incl_tax' => __( 'Saved (incl. tax)', 'discount-master-for-woocommerce' ),
		];

		$key = (string) ( $meta->key ?? '' );

		return (string) ( $labels[ $key ] ?? $display_key );
	}

	/**
	 * Formats the per-line savings meta as money in the order's own currency.
	 *
	 * The stored value is a bare decimal written by DMFWC_Public::persist_item_savings(). The order
	 * currency is read from the item rather than from the store setting so a historical order still
	 * prints in the currency it was actually placed in.
	 *
	 * @param string        $display_value The value WooCommerce is about to print.
	 * @param object        $meta The meta row being rendered.
	 * @param WC_Order_Item $item The line item the meta belongs to.
	 *
	 * @return string The value to print.
	 */
	public function order_item_display_meta_value( $display_value, $meta, $item ): string {
		$key = (string) ( $meta->key ?? '' );

		if( '_dmfwc_item_saved' !== $key && '_dmfwc_item_saved_incl_tax' !== $key ) {
			return (string) $display_value;
		}

		$order    = is_a( $item, 'WC_Order_Item' ) ? $item->get_order() : null;
		$currency = is_a( $order, 'WC_Order' ) ? $order->get_currency() : get_woocommerce_currency();

		return $this->format_amount( (float) ( $meta->value ?? 0 ), $currency );
	}

	/**
	 * Hides the `_dmfwc_applied_discount_{id}` audit rows, which WooCommerce's order screen would
	 * otherwise print under their raw key, and drops the tax-inclusive savings row when it would only
	 * repeat the row above it. The audit line under the item still reads the raw meta.
	 *
	 * Decided from the two figures the line itself recorded rather than from wc_tax_enabled(), so the
	 * answer follows the order and not the store's current setting: an order placed while tax was
	 * charged keeps both rows even if the shop later switches tax off, and a zero-rated line on a
	 * taxed store drops the duplicate. Both figures are still stored either way.
	 *
	 * The two are compared as the strings they would print, at the store's decimal precision, which
	 * settles the question directly and without float-epsilon guesswork.
	 *
	 * @param array $formatted_meta Meta rows WooCommerce is about to render, keyed by meta ID.
	 *
	 * @return array The rows to render.
	 */
	public function order_item_formatted_meta_data( $formatted_meta ): array {
		$formatted_meta = (array) $formatted_meta;
		$rows           = [];

		foreach( $formatted_meta as $meta_id => $meta ) {
			$key = (string) ( $meta->key ?? '' );

			if( 0 === strpos( $key, '_dmfwc_applied_discount_' ) ) {
				unset( $formatted_meta[ $meta_id ] );

				continue;
			}

			if( '_dmfwc_item_saved' === $key || '_dmfwc_item_saved_incl_tax' === $key ) {
				$rows[ $key ] = [
					'id'      => $meta_id,
					'display' => (string) ( $meta->display_value ?? '' ),
				];
			}
		}

		if( !isset( $rows['_dmfwc_item_saved'], $rows['_dmfwc_item_saved_incl_tax'] ) ) {
			return $formatted_meta;
		}

		if( $rows['_dmfwc_item_saved']['display'] === $rows['_dmfwc_item_saved_incl_tax']['display'] ) {
			unset( $formatted_meta[ $rows['_dmfwc_item_saved_incl_tax']['id'] ] );
		}

		return $formatted_meta;
	}

	/**
	 * Renders the admin-only audit line beneath each order-item row on the Edit Order screen,
	 * exposing `_dmfwc_applied_discount_*` meta that is hidden from the customer.
	 *
	 * @param int           $item_id Order item ID.
	 * @param WC_Order_Item $item Order item instance.
	 *
	 * @return void
	 */
	public function render_order_item_applied_discount( int $item_id, $item ): void {
		if( !is_a( $item, 'WC_Order_Item' ) ) {
			return;
		}

		$public_key    = __( 'Discount', 'discount-master-for-woocommerce' );
		$public_labels = [];
		$audit_labels  = [];

		foreach( $item->get_meta_data() as $meta ) {
			$key = $meta->key ?? '';

			if( $public_key === $key ) {
				$public_labels[] = (string) $meta->value;
			} elseif( 0 === strpos( $key, '_dmfwc_applied_discount_' ) ) {
				$audit_labels[] = (string) $meta->value;
			}
		}

		$labels = array_diff( $audit_labels, $public_labels );

		if( empty( $labels ) ) {
			return;
		}

		echo '<div class="dmfwc-admin-applied-discount">';
		echo '<strong>' . esc_html__( 'Discount:', 'discount-master-for-woocommerce' ) . '</strong> ';
		echo esc_html( implode( ', ', $labels ) );
		echo '</div>';
	}

	/**
	 * Registers the applied-discounts metabox on the Edit Order screen.
	 *
	 * The two `add_meta_boxes` arguments differ by schema: WordPress passes ( post_type, WP_Post )
	 * on the legacy `shop_order` screen, while WooCommerce's HPOS editor passes
	 * ( screen_id, WC_Order ) - see woocommerce/src/Internal/Admin/Orders/Edit.php:170. Both first
	 * arguments equal OrderUtil::get_order_admin_screen() on their respective schema, so a single
	 * comparison covers the two and doubles as the screen guard.
	 *
	 * The box is registered only when the order actually carries discount data, so an order no
	 * rule ever touched does not gain an empty panel.
	 *
	 * @param string           $post_type_or_screen_id Post type (legacy) or screen id (HPOS).
	 * @param WP_Post|WC_Order $post_or_order The order being edited, in either representation.
	 *
	 * @return void
	 */
	public function add_order_discounts_metabox( $post_type_or_screen_id, $post_or_order = null ): void {
		if( !class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
			return;
		}

		if( \Automattic\WooCommerce\Utilities\OrderUtil::get_order_admin_screen() !== $post_type_or_screen_id ) {
			return;
		}

		if( !current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		$order = self::resolve_order( $post_or_order );

		if( !$order instanceof WC_Order ) {
			return;
		}

		$data = $this->collect_order_discounts( $order );

		if( empty( $data['discounts'] ) ) {
			return;
		}

		add_meta_box(
			'dmfwc_order_discounts',
			__( 'Discount Master - applied discounts', 'discount-master-for-woocommerce' ),
			[ $this, 'render_order_discounts_metabox' ],
			$post_type_or_screen_id,
			'normal',
			'low'
		);
	}

	/**
	 * Adds the Discount column to the WooCommerce Orders list, right after the order total.
	 *
	 * Hooked on both list tables: `manage_edit-shop_order_columns` (legacy post storage) and
	 * `manage_woocommerce_page_wc-orders_columns` (HPOS).
	 *
	 * @param array $columns Column labels keyed by column id.
	 *
	 * @return array
	 */
	public function add_order_saved_column( $columns ): array {
		$columns = (array) $columns;
		$label   = __( 'Discount', 'discount-master-for-woocommerce' );

		if( !isset( $columns['order_total'] ) ) {
			$columns['dmfwc_saved'] = $label;

			return $columns;
		}

		$with_column = [];

		foreach( $columns as $key => $value ) {
			$with_column[ $key ] = $value;

			if( 'order_total' === $key ) {
				$with_column['dmfwc_saved'] = $label;
			}
		}

		return $with_column;
	}

	/**
	 * Prints the Discount column cell: the amount saved on the order, or a dash.
	 *
	 * Reads `_dmfwc_you_saved` from the order object the list table already loaded, so the
	 * column adds no query per row. The meta exists with a zero value on orders no rule touched,
	 * which is why the amount is tested instead of the key.
	 *
	 * @param string       $column           Column id being rendered.
	 * @param int|WC_Order $post_id_or_order Post ID (legacy list) or order object (HPOS list).
	 *
	 * @return void
	 */
	public function render_order_saved_column( $column, $post_id_or_order ): void {
		if( 'dmfwc_saved' !== $column ) {
			return;
		}

		$order = $post_id_or_order instanceof WC_Order ? $post_id_or_order : wc_get_order( $post_id_or_order );
		$saved = $order instanceof WC_Order ? (float) $order->get_meta( '_dmfwc_you_saved' ) : 0.0;

		if( $saved <= 0 ) {
			echo '<span aria-hidden="true">&ndash;</span><span class="screen-reader-text">' . esc_html__( 'No discount', 'discount-master-for-woocommerce' ) . '</span>';

			return;
		}

		$allowed_html        = wp_kses_allowed_html( 'post' );
		$allowed_html['bdi'] = [];

		echo wp_kses( wc_price( $saved, [ 'currency' => $order->get_currency() ] ), $allowed_html );
	}

	/**
	 * Renders the applied-discounts metabox.
	 *
	 * @param WP_Post|WC_Order $post_or_order The order being edited, in either representation.
	 *
	 * @return void
	 */
	public function render_order_discounts_metabox( $post_or_order ): void {
		$order = self::resolve_order( $post_or_order );

		if( !$order instanceof WC_Order ) {
			return;
		}

		$dmfwc_order_discounts = $this->collect_order_discounts( $order );

		include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/order-discounts-metabox.php';
	}

	/**
	 * Normalises whichever order representation the current schema hands us.
	 *
	 * @param WP_Post|WC_Order|null $post_or_order Value received from an order-screen hook.
	 *
	 * @return WC_Order|null The order, or null when it cannot be resolved. Refunds resolve to null:
	 *                       wc_get_order() can return WC_Order_Refund, which carries none of the
	 *                       meta this panel reads.
	 */
	private static function resolve_order( $post_or_order ): ?WC_Order {
		if( $post_or_order instanceof WC_Order ) {
			return $post_or_order;
		}

		$order = $post_or_order instanceof WP_Post ? wc_get_order( $post_or_order->ID ) : null;

		return $order instanceof WC_Order ? $order : null;
	}

	/**
	 * Builds everything the metabox renders, so the partial only escapes and prints.
	 *
	 * Three sources are merged by discount ID: the cart-level map in `_dmfwc_cart_applied_discounts`,
	 * the per-line-item `_dmfwc_applied_discount_{id}` audit keys, and Pro's `_dmfwc_discount_id` on
	 * the free-gift lines it adds. Labels recorded on the order are the historical fact and are
	 * always kept; the configuration beside them is read live from the discount CPT and may have
	 * changed since - hence the `modified` flag.
	 *
	 * @param WC_Order $order The order being viewed.
	 *
	 * @return array {
	 *     @type float|null $total_saved `_dmfwc_you_saved`, or null when the meta is absent.
	 *     @type string     $currency    Order currency code.
	 *     @type array      $discounts   One entry per attributed discount.
	 * }
	 */
	private function collect_order_discounts( WC_Order $order ): array {
		$order_id = $order->get_id();

		if( isset( $this->order_discounts[ $order_id ] ) ) {
			return $this->order_discounts[ $order_id ];
		}

		$currency  = $order->get_currency();
		$created   = $order->get_date_created();
		$order_ts  = null === $created ? 0 : $created->getTimestamp();
		$you_saved = $order->get_meta( '_dmfwc_you_saved' );
		$cart_map  = $order->get_meta( '_dmfwc_cart_applied_discounts' );
		$prefix    = '_dmfwc_applied_discount_';

		$rows = [];

		if( is_array( $cart_map ) ) {
			foreach( $cart_map as $discount_id => $label ) {
				$discount_id = (int) $discount_id;

				if( $discount_id <= 0 ) {
					continue;
				}

				$rows[ $discount_id ]['labels'][]       = wp_strip_all_tags( (string) $label );
				$rows[ $discount_id ]['scopes']['cart'] = true;
			}
		}

		foreach( $order->get_items() as $item ) {
			$item_name  = $item->get_name();
			$item_qty   = (int) $item->get_quantity();
			$item_gift  = !empty( $item->get_meta( '_dmfwc_free_gift' ) );
			$item_saved = $this->describe_item_saved( $item, $currency );
			$attributed = [];

			foreach( $item->get_meta_data() as $meta ) {
				$key = $meta->key ?? '';

				if( 0 !== strpos( $key, $prefix ) ) {
					continue;
				}

				$discount_id = (int) substr( $key, strlen( $prefix ) );

				if( $discount_id <= 0 ) {
					continue;
				}

				$attributed[ $discount_id ] = wp_strip_all_tags( (string) $meta->value );
			}

			$pro_discount_id = (int) $item->get_meta( '_dmfwc_discount_id' );

			if( $pro_discount_id > 0 && !isset( $attributed[ $pro_discount_id ] ) ) {
				$rows[ $pro_discount_id ]['scopes']['cart'] = true;

				$attributed[ $pro_discount_id ] = '';
			}

			$line_saved = ( count( $attributed ) > 1 )
				? [
					'saved' => '',
					'alt'   => '',
				]
				: $item_saved;

			foreach( $attributed as $discount_id => $label ) {
				if( '' !== $label ) {
					$rows[ $discount_id ]['labels'][]          = $label;
					$rows[ $discount_id ]['scopes']['product'] = true;
				}

				$rows[ $discount_id ]['items'][] = [
					'name'  => $item_name,
					'qty'   => $item_qty,
					'gift'  => $item_gift,
					'saved' => $line_saved['saved'],
					'alt'   => $line_saved['alt'],
				];
			}
		}

		$discounts = [];

		foreach( $rows as $discount_id => $row ) {
			$post   = get_post( $discount_id );
			$exists = ( $post instanceof WP_Post && DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' === $post->post_type );

			$entry = [
				'id'       => $discount_id,
				'exists'   => $exists,
				'title'    => $exists ? $post->post_title : '',
				'status'   => '',
				'labels'   => array_values( array_unique( $row['labels'] ?? [] ) ),
				'scopes'   => array_keys( $row['scopes'] ?? [] ),
				'items'    => $row['items'] ?? [],
				'edit_url' => '',
				'modified' => false,
				'config'   => [],
			];

			if( $exists ) {
				$entry['status']   = DMFWC_Helper::get_discount_status( $discount_id );
				$entry['edit_url'] = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '&tab=edit-discount&post_id=' . $discount_id . '#tab-discounts' );
				$entry['modified'] = ( $order_ts > 0 && strtotime( $post->post_modified_gmt . ' UTC' ) > $order_ts );
				$entry['config']   = $this->describe_discount_config( $discount_id, $currency );
			}

			$discounts[] = $entry;
		}

		$data = [
			'total_saved' => ( '' === $you_saved || null === $you_saved ) ? null : (float) $you_saved,
			'currency'    => $currency,
			'discounts'   => $discounts,
		];

		$this->order_discounts[ $order_id ] = $data;

		return $data;
	}

	/**
	 * Reads a discount's current configuration into display-ready strings.
	 *
	 * Works off the raw repeater meta rather than DMFWC_Helper::process_discount_meta(), because the
	 * raw arrays are row-indexed exactly as the wizard saved them - which is what an admin auditing
	 * the rule expects to see - while the processed array is normalised for the pricing engine and
	 * collapses rows of the same type together.
	 *
	 * @param int    $discount_id The discount post ID.
	 * @param string $currency Order currency, so money reads in the currency the order was paid in.
	 *
	 * @return array Actions, conditions, logic and schedule, all as strings.
	 */
	private function describe_discount_config( int $discount_id, string $currency ): array {
		$slug = DMFWC::$DMFWC_PLUGIN_SLUG;
		$raw  = get_post_meta( $discount_id );
		$meta = [];

		foreach( $raw as $key => $value ) {
			$meta[ $key ] = maybe_unserialize( $value[0] ?? '' );
		}

		$config = [
			'actions'    => [],
			'conditions' => [],
			'logic'      => '',
			'start_date' => '',
			'end_date'   => '',
		];

		$actions = $meta[ $slug . '_discount_actions' ] ?? [];

		if( is_array( $actions ) ) {
			foreach( $actions as $row => $type ) {
				if( empty( $row ) || empty( $type ) ) {
					continue;
				}

				$config['actions'][] = $this->describe_action( (string) $type, $row, $meta, $currency );
			}
		}

		$conditions = $meta[ $slug . '_discount_conditions' ] ?? [];

		if( is_array( $conditions ) ) {
			foreach( $conditions as $row => $type ) {
				if( empty( $row ) || empty( $type ) ) {
					continue;
				}

				$config['conditions'][] = $this->describe_condition( (string) $type, $row, $meta, $currency );
			}
		}

		$logic = $meta[ $slug . '_discount_conditions_logic' ] ?? 'and';

		$config['logic'] = ( 'or' === $logic )
			? __( 'Any condition may match', 'discount-master-for-woocommerce' )
			: __( 'All conditions must match', 'discount-master-for-woocommerce' );

		$config['start_date'] = $this->format_schedule_date( (string) ( $meta[ $slug . '_discount_start_date' ] ?? '' ) );
		$config['end_date']   = $this->format_schedule_date( (string) ( $meta[ $slug . '_discount_end_date' ] ?? '' ) );

		return $config;
	}

	/**
	 * Formats a stored schedule date in the site's date, time and timezone settings.
	 *
	 * The datepicker writes `Y-m-d H:i` with no offset, so the stored string is site-local wall
	 * clock - which is also how the engine reads it, comparing `strtotime()` against
	 * `current_time( 'timestamp' )` in DMFWC_Helper::get_discount_status(). Passing that
	 * `strtotime()` result to wp_date() would shift it a second time, printing 18:00 for a rule
	 * an admin scheduled at 15:00 on a UTC+3 store. Parsing in wp_timezone() first turns the wall
	 * clock into a real instant, so wp_date() renders back the time that was chosen, and DST is
	 * handled by the timezone database rather than by a fixed offset.
	 *
	 * Public and static so the Discounts list rows partial, which is also rendered outside this
	 * class, prints the same time the editor saved.
	 *
	 * @param string $date   Stored schedule date, or an empty string when none is set.
	 * @param string $format PHP date format, or an empty string for the site's date and time formats.
	 *
	 * @return string Formatted date, or an empty string when nothing is stored or it will not parse.
	 */
	public static function format_schedule_date( string $date, string $format = '' ): string {
		if( '' === $date ) {
			return '';
		}

		$parsed = date_create_immutable( $date, wp_timezone() );

		if( false === $parsed ) {
			return '';
		}

		if( '' === $format ) {
			$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		}

		return (string) wp_date( $format, $parsed->getTimestamp() );
	}

	/**
	 * Describes one saved action row.
	 *
	 * @param string     $type Action type slug.
	 * @param int|string $row Repeater row index.
	 * @param array      $meta Flattened discount post meta.
	 * @param string     $currency Currency code for money formatting.
	 *
	 * @return array { @type string $label, @type string $value, @type string $target }
	 */
	private function describe_action( string $type, $row, array $meta, string $currency ): array {
		$slug   = DMFWC::$DMFWC_PLUGIN_SLUG;
		$labels = self::get_action_type_labels();
		$amount = (string) $this->get_meta_row( $meta, $slug . '_discount_actions_amount', $row );
		$qty    = (string) $this->get_meta_row( $meta, $slug . '_discount_actions_bogo_quantity', $row );
		$value  = '';

		switch( $type ) {
			case 'product-fixed':
			case 'cart-fixed-subtotal':
			case 'cart-fixed-total':
			case 'shipping-fixed':
			{
				$value = $this->format_amount( (float) $amount, $currency );

				break;
			}
			case 'product-percentage':
			case 'cart-percentage-subtotal':
			case 'cart-percentage-total':
			case 'shipping-percentage':
			{
				$value = $amount . '%';

				break;
			}
			case 'bogo-percentage':
			{
				$value = $qty . ' × ' . $amount . '%';

				break;
			}
			case 'bundle-price':
			{
				/* translators: 1: number of items in a bundle, 2: formatted bundle price. */
				$value = sprintf( __( 'Any %1$s for %2$s', 'discount-master-for-woocommerce' ), '' === $qty ? '1' : $qty, $this->format_amount( (float) $amount, $currency ) );

				break;
			}
			case 'bogo-free':
			{
				/* translators: %s: number of items that must be bought. */
				$value = sprintf( __( 'Buy %s, get 1 free', 'discount-master-for-woocommerce' ), '' === $qty ? '1' : $qty );

				break;
			}
			case 'bogo-tiered':
			{
				$tier_qty    = $this->get_meta_row( $meta, $slug . '_discount_actions_bogo_tier_qty', $row );
				$tier_amount = $this->get_meta_row( $meta, $slug . '_discount_actions_bogo_tier_amount', $row );
				$tier_type   = $this->get_meta_row( $meta, $slug . '_discount_actions_bogo_tier_type', $row );
				$tiers       = [];

				if( is_array( $tier_qty ) ) {
					foreach( $tier_qty as $t => $tier_quantity ) {
						if( '' === $tier_quantity || !isset( $tier_amount[ $t ] ) || '' === $tier_amount[ $t ] ) {
							continue;
						}

						$tier_value = ( 'fixed' === ( $tier_type[ $t ] ?? 'percentage' ) )
							? $this->format_amount( (float) $tier_amount[ $t ], $currency )
							: $tier_amount[ $t ] . '%';

						$tiers[] = $tier_quantity . ' × ' . $tier_value;
					}
				}

				$value = implode( ', ', $tiers );

				break;
			}
			case 'product-tiered':
			{
				$tier_min  = $this->get_meta_row( $meta, $slug . '_discount_actions_tier_min_qty', $row );
				$tier_type = $this->get_meta_row( $meta, $slug . '_discount_actions_tier_type', $row );
				$tier_amt  = $this->get_meta_row( $meta, $slug . '_discount_actions_tier_amount', $row );
				$tiers     = [];

				if( is_array( $tier_min ) ) {
					foreach( $tier_min as $t => $min_qty ) {
						if( empty( $min_qty ) || !isset( $tier_amt[ $t ] ) || '' === $tier_amt[ $t ] ) {
							continue;
						}

						$tier_value = ( 'fixed' === ( $tier_type[ $t ] ?? 'percentage' ) )
							? $this->format_amount( (float) $tier_amt[ $t ], $currency )
							: $tier_amt[ $t ] . '%';

						$tiers[] = $min_qty . '+ → ' . $tier_value;
					}
				}

				$value = implode( ', ', $tiers );

				$count_labels = [
					DMFWC_Action_Product_Tiered::COUNT_PRODUCT  => __( 'variations counted together', 'discount-master-for-woocommerce' ),
					DMFWC_Action_Product_Tiered::COUNT_TARGETED => __( 'mix and match', 'discount-master-for-woocommerce' ),
				];
				$count        = (string) $this->get_meta_row( $meta, $slug . '_discount_actions_tier_count', $row );

				if( '' !== $value && isset( $count_labels[ $count ] ) ) {
					$value .= ' (' . $count_labels[ $count ] . ')';
				}

				break;
			}
			case 'free-shipping':
			{
				$methods = DMFWC_Helper::describe_shipping_methods( $this->get_meta_row( $meta, $slug . '_discount_actions_shipping_methods', $row ) );
				$value   = ( '' === $methods )
					? __( 'All shipping methods', 'discount-master-for-woocommerce' )
					: $methods;

				break;
			}
			case 'shipping-flat':
			{
				$methods = DMFWC_Helper::describe_shipping_methods( $this->get_meta_row( $meta, $slug . '_discount_actions_shipping_methods', $row ) );
				$value   = $this->format_amount( (float) $amount, $currency );

				if( '' !== $methods ) {
					$value .= ' (' . $methods . ')';
				}

				break;
			}
		}

		return [
			'label'  => $labels[ $type ] ?? $type,
			'value'  => $value,
			'target' => $this->describe_action_target( $meta, $row, $slug ),
		];
	}

	/**
	 * Says in full what one action row discounts, following the row's Target choice.
	 *
	 * The sentence carries its own label rather than leaving the panel to add one, because the
	 * label has to change with the choice. A row targeting a category read as "Products: Shirts"
	 * while the panel owned the wording, which names the wrong thing and invites the shop owner
	 * to go looking for a product that does not exist.
	 *
	 * A row saved before the target field existed has no choice stored, and names products, which
	 * is what it has always meant.
	 *
	 * @param array      $meta Flattened discount post meta.
	 * @param int|string $row  Repeater row index.
	 * @param string     $slug The plugin's meta key prefix.
	 *
	 * @return string The sentence, or an empty string when the row named nothing.
	 */
	private function describe_action_target( array $meta, $row, string $slug ): string {
		$target_type = (string) $this->get_meta_row( $meta, $slug . '_discount_actions_target_type', $row );

		if( DMFWC_Abstract_Action::TARGET_ALL === $target_type ) {
			return __( 'All products', 'discount-master-for-woocommerce' );
		}

		if( DMFWC_Abstract_Action::TARGET_CATEGORIES === $target_type ) {
			$categories = $this->format_id_list( $this->get_meta_row( $meta, $slug . '_discount_actions_product_categories', $row ), 'term' );

			/* translators: %s: comma-separated product category names. */
			return ( '' === $categories ) ? '' : sprintf( __( 'Categories: %s', 'discount-master-for-woocommerce' ), $categories );
		}

		if( DMFWC_Abstract_Action::TARGET_TAGS === $target_type ) {
			$tags = $this->format_id_list( $this->get_meta_row( $meta, $slug . '_discount_actions_product_tags', $row ), 'term' );

			/* translators: %s: comma-separated product tag names. */
			return ( '' === $tags ) ? '' : sprintf( __( 'Tags: %s', 'discount-master-for-woocommerce' ), $tags );
		}

		$products = $this->format_id_list( $this->get_meta_row( $meta, $slug . '_discount_actions_products', $row ), 'product' );

		/* translators: %s: comma-separated product names. */
		return ( '' === $products ) ? '' : sprintf( __( 'Products: %s', 'discount-master-for-woocommerce' ), $products );
	}

	/**
	 * Describes one saved condition row.
	 *
	 * @param string     $type Condition type slug.
	 * @param int|string $row Repeater row index.
	 * @param array      $meta Flattened discount post meta.
	 * @param string     $currency Currency code for money formatting.
	 *
	 * @return array { @type string $label, @type string $value }
	 */
	private function describe_condition( string $type, $row, array $meta, string $currency ): array {
		$slug            = DMFWC::$DMFWC_PLUGIN_SLUG;
		$labels          = self::get_condition_type_labels();
		$include_exclude = (string) $this->get_meta_row( $meta, $slug . '_discount_conditions_include_exclude', $row );
		$value           = '';

		switch( $type ) {
			case 'products':
			case 'purchased-products':
			{
				$value = $this->format_id_list( $this->get_meta_row( $meta, $slug . '_discount_conditions_products', $row ), 'product' );

				break;
			}
			case 'product-category':
			{
				$value = $this->format_id_list( $this->get_meta_row( $meta, $slug . '_discount_conditions_product_categories', $row ), 'term' );

				break;
			}
			case 'product-tag':
			{
				$value = $this->format_id_list( $this->get_meta_row( $meta, $slug . '_discount_conditions_product_tags', $row ), 'term' );

				break;
			}
			case 'product-attribute':
			{
				$value = $this->format_id_list( $this->get_meta_row( $meta, $slug . '_discount_conditions_product_attribute_values', $row ), 'term' );

				break;
			}
			case 'cart-subtotal':
			case 'cart-total':
			case 'total-spent':
			{
				$map      = [
					'cart-subtotal' => '_discount_conditions_cart_subtotal',
					'cart-total'    => '_discount_conditions_cart_total',
					'total-spent'   => '_discount_conditions_total_spent',
				];
				$operator = (string) $this->get_meta_row( $meta, $slug . $map[ $type ] . '_operator', $row );
				$amount   = (string) $this->get_meta_row( $meta, $slug . $map[ $type ] . '_value', $row );
				$value    = trim( $this->format_operator( $operator ) . ' ' . $this->format_amount( (float) $amount, $currency ) );

				break;
			}
			case 'cart-quantity':
			case 'cart-distinct-items':
			case 'total-orders-made':
			{
				$map      = [
					'cart-quantity'       => '_discount_conditions_cart_quantity',
					'cart-distinct-items' => '_discount_conditions_cart_distinct_items',
					'total-orders-made'   => '_discount_conditions_total_orders_made',
				];
				$operator = (string) $this->get_meta_row( $meta, $slug . $map[ $type ] . '_operator', $row );
				$number   = (string) $this->get_meta_row( $meta, $slug . $map[ $type ] . '_value', $row );
				$value    = trim( $this->format_operator( $operator ) . ' ' . $number );

				break;
			}
			case 'user-logged-in':
			{
				$login_status = (string) $this->get_meta_row( $meta, $slug . '_discount_conditions_user_login_status', $row );
				$value        = ( 'guest' === $login_status )
					? __( 'Guest (logged out)', 'discount-master-for-woocommerce' )
					: __( 'Logged in', 'discount-master-for-woocommerce' );

				break;
			}
			case 'url-landing':
			case 'url-query-param':
			case 'url-visited':
			case 'url-referrer':
			{
				$operator = (string) $this->get_meta_row( $meta, $slug . '_discount_conditions_url_operator', $row );
				$expected = (string) $this->get_meta_row( $meta, $slug . '_discount_conditions_url_value', $row );
				$param    = (string) $this->get_meta_row( $meta, $slug . '_discount_conditions_url_param', $row );
				$parts    = [];

				if( 'url-query-param' === $type && '' !== $param ) {
					$parts[] = $param;
				}

				$parts[] = strtolower( $this->format_operator( $operator, 'string' ) );

				if( !DMFWC_String_Comparator::is_valueless( $operator ) ) {
					$parts[] = $expected;
				}

				$value = trim( implode( ' ', array_filter( $parts ) ) );

				$include_exclude = '';

				break;
			}
			case 'user-roles':
			{
				$value = $this->format_id_list( $this->get_meta_row( $meta, $slug . '_discount_conditions_user_roles', $row ), 'role' );

				break;
			}
			case 'users':
			case 'first-purchase':
			{
				$value = $this->format_id_list( $this->get_meta_row( $meta, $slug . '_discount_conditions_users', $row ), 'user' );

				break;
			}
			case 'coupon-applied':
			case 'coupon-not-applied':
			{
				$coupon_field = ( 'coupon-applied' === $type ) ? '_discount_conditions_shop_coupon_applied' : '_discount_conditions_shop_coupon_not_applied';
				$value        = $this->format_id_list( $this->get_meta_row( $meta, $slug . $coupon_field, $row ), 'coupon' );

				break;
			}
			case 'shipping-methods':
			{
				$value = DMFWC_Helper::describe_shipping_methods( $this->get_meta_row( $meta, $slug . '_discount_conditions_shipping_methods', $row ) );

				break;
			}
			case 'payment-gateways':
			{
				$value = $this->format_id_list( $this->get_meta_row( $meta, $slug . '_discount_conditions_payment_gateways', $row ), 'slug' );

				break;
			}
			case 'day-of-week':
			{
				$days = $this->get_meta_row( $meta, $slug . '_discount_conditions_days_of_week', $row );
				$days = is_array( $days ) ? $days : explode( ',', (string) $days );

				sort( $days, SORT_NUMERIC );

				$value = $this->format_id_list( $days, 'weekday' );

				$include_exclude = '';

				break;
			}
			case 'time-of-day':
			{
				$time_from = trim( (string) $this->get_meta_row( $meta, $slug . '_discount_conditions_time_from', $row ) );
				$time_to   = trim( (string) $this->get_meta_row( $meta, $slug . '_discount_conditions_time_to', $row ) );

				if( '' !== $time_from || '' !== $time_to ) {
					/* translators: 1: start time, 2: end time, both in 24 hour format such as 09:00 and 17:00. */
					$value = sprintf( __( '%1$s to %2$s', 'discount-master-for-woocommerce' ), $time_from, $time_to );
				}

				$include_exclude = '';

				break;
			}
		}

		if( '' !== $value && 'exclude' !== $include_exclude && in_array( $type, [ 'products', 'product-category', 'product-tag' ], true ) ) {
			$match_mode = (string) $this->get_meta_row( $meta, $slug . '_discount_conditions_match_mode', $row );

			if( 'any' === $match_mode || 'all' === $match_mode ) {
				$qualifier = ( 'any' === $match_mode )
					? __( 'any of', 'discount-master-for-woocommerce' )
					: __( 'all of', 'discount-master-for-woocommerce' );

				$value = $qualifier . ' ' . $value;
			}
		}

		if( '' !== $value && in_array( $include_exclude, [ 'include', 'exclude' ], true ) ) {
			$prefix = ( 'exclude' === $include_exclude )
				? __( 'Exclude', 'discount-master-for-woocommerce' )
				: __( 'Include', 'discount-master-for-woocommerce' );

			$value = $prefix . ': ' . $value;
		}

		return [
			'label' => $labels[ $type ] ?? $type,
			'value' => $value,
		];
	}

	/**
	 * Reads one row out of a serialized repeater meta array.
	 *
	 * @param array      $meta Flattened discount post meta.
	 * @param string     $key Meta key.
	 * @param int|string $row Repeater row index.
	 *
	 * @return mixed The row value - a string for most fields, an array for nested tier fields -
	 *               or an empty string when the key or the row is absent.
	 */
	private function get_meta_row( array $meta, string $key, $row ) {
		$values = $meta[ $key ] ?? [];

		if( !is_array( $values ) ) {
			return '';
		}

		return $values[ $row ] ?? '';
	}

	/**
	 * Turns a stored operator key into its comparison symbol.
	 *
	 * @param string $operator Operator key, e.g. 'greater_than_or_equal_to'.
	 * @param string $set Operator set the key belongs to. Defaults to 'numeric'.
	 *
	 * @return string The symbol, or the key unchanged when it is not part of that set.
	 */
	private function format_operator( string $operator, string $set = 'numeric' ): string {
		$operators = DMFWC_Helper::get_operator_options( $set );

		return $operators[ $operator ] ?? $operator;
	}

	/**
	 * Formats money as plain text in the order's currency.
	 *
	 * wc_price() returns markup, and the partial escapes everything with esc_html(). Reducing it to
	 * text here keeps the partial free of wp_kses() calls; the entity decode is needed because the
	 * currency formatter inserts &nbsp;, which esc_html() would otherwise show literally.
	 *
	 * @param float  $amount The amount.
	 * @param string $currency Currency code.
	 *
	 * @return string Plain-text price.
	 */
	private function format_amount( float $amount, string $currency ): string {
		$price = wc_price( $amount, [ 'currency' => $currency ] );

		return trim( html_entity_decode( wp_strip_all_tags( $price ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Formats the per-line saving recorded at checkout, in whichever tax basis the store displays.
	 *
	 * DMFWC_Public::persist_item_savings() writes both bases on every line it discounts, so this only
	 * has to choose. Which one leads follows the cart/checkout tax display setting, so the figure
	 * matches what the customer was shown when they bought; the other is offered beside it, and only
	 * when tax actually made the two differ. Orders placed before 2.0.0 carry neither key and get
	 * empty strings, never a misleading zero.
	 *
	 * @param WC_Order_Item $item The line item.
	 * @param string        $currency Order currency code.
	 *
	 * @return array {
	 *     @type string $saved Amount in the displayed basis, or '' when nothing was recorded.
	 *     @type string $alt   The other basis, already labelled, or '' when the two match.
	 * }
	 */
	private function describe_item_saved( $item, string $currency ): array {
		$blank = [
			'saved' => '',
			'alt'   => '',
		];

		$excluding_tax = $item->get_meta( '_dmfwc_item_saved' );

		if( '' === $excluding_tax || null === $excluding_tax ) {
			return $blank;
		}

		$excluding_tax = (float) $excluding_tax;

		if( $excluding_tax <= 0 ) {
			return $blank;
		}

		$including_tax = $item->get_meta( '_dmfwc_item_saved_incl_tax' );
		$including_tax = ( '' === $including_tax || null === $including_tax ) ? $excluding_tax : (float) $including_tax;

		$shows_tax = ( 'incl' === get_option( 'woocommerce_tax_display_cart', 'excl' ) );
		$primary   = $this->format_amount( $shows_tax ? $including_tax : $excluding_tax, $currency );
		$secondary = $this->format_amount( $shows_tax ? $excluding_tax : $including_tax, $currency );

		if( $primary === $secondary ) {
			return [
				'saved' => $primary,
				'alt'   => '',
			];
		}

		$note = $shows_tax
			? __( 'excl. tax', 'discount-master-for-woocommerce' )
			: __( 'incl. tax', 'discount-master-for-woocommerce' );

		return [
			'saved' => $primary,
			'alt'   => $secondary . ' ' . $note,
		];
	}

	/**
	 * Resolves a stored ID list into readable names.
	 *
	 * @param mixed  $raw Comma-separated string or array of IDs, as the wizard saved it.
	 * @param string $kind One of 'product', 'term', 'user', 'coupon', 'role', 'weekday' or 'slug'.
	 *                     'weekday' reads ISO-8601 day numbers, 1 for Monday to 7 for Sunday.
	 *                     'slug' passes values straight through - shipping and gateway identifiers
	 *                     are already readable and resolving them would mean booting every gateway.
	 *
	 * @return string Comma-separated names, or an empty string when nothing is stored.
	 */
	private function format_id_list( $raw, string $kind ): string {
		$ids = is_array( $raw ) ? $raw : ( '' === (string) $raw ? [] : explode( ',', (string) $raw ) );
		$ids = array_filter( array_map( 'trim', array_map( 'strval', $ids ) ), 'strlen' );

		if( empty( $ids ) ) {
			return '';
		}

		$names = [];

		foreach( $ids as $id ) {
			if( 'all' === $id ) {
				$names[] = __( 'All', 'discount-master-for-woocommerce' );

				continue;
			}

			/* translators: %d: ID of an entity that no longer exists. */
			$missing = sprintf( __( '#%d (deleted)', 'discount-master-for-woocommerce' ), (int) $id );

			switch( $kind ) {
				case 'product':
				{
					$product = wc_get_product( (int) $id );
					$names[] = $product ? $product->get_name() : $missing;

					break;
				}
				case 'term':
				{
					$term    = get_term( (int) $id );
					$names[] = ( $term instanceof WP_Term ) ? $term->name : $missing;

					break;
				}
				case 'user':
				{
					$user    = get_userdata( (int) $id );
					$names[] = $user ? $user->display_name : $missing;

					break;
				}
				case 'coupon':
				{
					$coupon  = get_post( (int) $id );
					$names[] = ( $coupon instanceof WP_Post ) ? $coupon->post_title : $missing;

					break;
				}
				case 'role':
				{
					$roles   = wp_roles()->role_names;
					$names[] = $roles[ $id ] ?? $id;

					break;
				}
				case 'weekday':
				{
					global $wp_locale;

					$names[] = ( preg_match( '/^[1-7]$/', $id ) && $wp_locale instanceof WP_Locale ) ? $wp_locale->get_weekday( (int) $id % 7 ) : $id;

					break;
				}
				default:
				{
					$names[] = $id;
				}
			}
		}

		return implode( ', ', $names );
	}

	/**
	 * Human-readable names for every action type, matching the wizard's own wording.
	 * @return array Slug => label.
	 */
	public static function get_action_type_labels(): array {
		return [
			'product-price'            => __( 'Set a fixed product price', 'discount-master-for-woocommerce' ),
			'product-percentage'       => __( 'Percentage off product price', 'discount-master-for-woocommerce' ),
			'product-fixed'            => __( 'Fixed amount off product price', 'discount-master-for-woocommerce' ),
			'product-tiered'           => __( 'Product tiered discount', 'discount-master-for-woocommerce' ),
			'bundle-price'             => __( 'Bundle price (any N for a fixed price)', 'discount-master-for-woocommerce' ),
			'cart-percentage-subtotal' => __( 'Percentage off cart subtotal', 'discount-master-for-woocommerce' ),
			'cart-fixed-subtotal'      => __( 'Fixed amount off cart subtotal', 'discount-master-for-woocommerce' ),
			'cart-percentage-total'    => __( 'Percentage off cart total', 'discount-master-for-woocommerce' ),
			'cart-fixed-total'         => __( 'Fixed amount off cart total', 'discount-master-for-woocommerce' ),
			'bogo-percentage'          => __( 'Buy X get 1 at % off (BOGO)', 'discount-master-for-woocommerce' ),
			'bogo-tiered'              => __( 'Tiered: Buy X get 1 at % or fixed amount off (BOGO)', 'discount-master-for-woocommerce' ),
			'bogo-free'                => __( 'Buy X get 1 free (BOGO)', 'discount-master-for-woocommerce' ),
			'bogo-cross-percentage'    => __( 'Buy X get Y at % off (mix and match)', 'discount-master-for-woocommerce' ),
			'free-shipping'            => __( 'Free shipping', 'discount-master-for-woocommerce' ),
			'shipping-flat'            => __( 'Flat shipping rate', 'discount-master-for-woocommerce' ),
			'shipping-percentage'      => __( 'Percentage off shipping cost', 'discount-master-for-woocommerce' ),
			'shipping-fixed'           => __( 'Fixed amount off shipping cost', 'discount-master-for-woocommerce' ),
		];
	}

	/**
	 * Human-readable names for every condition type, matching the wizard's own wording.
	 * @return array Slug => label.
	 */
	public static function get_condition_type_labels(): array {
		return [
			'products'            => __( 'Select products', 'discount-master-for-woocommerce' ),
			'product-category'    => __( 'Product categories', 'discount-master-for-woocommerce' ),
			'product-tag'         => __( 'Product tags', 'discount-master-for-woocommerce' ),
			'product-attribute'   => __( 'Product attributes', 'discount-master-for-woocommerce' ),
			'cart-subtotal'       => __( 'Cart subtotal', 'discount-master-for-woocommerce' ),
			'cart-total'          => __( 'Cart total', 'discount-master-for-woocommerce' ),
			'cart-quantity'       => __( 'Cart item quantity', 'discount-master-for-woocommerce' ),
			'cart-distinct-items' => __( 'Number of distinct products in cart', 'discount-master-for-woocommerce' ),
			'url-query-param'     => __( 'Campaign parameter', 'discount-master-for-woocommerce' ),
			'url-landing'         => __( 'Landing page URL', 'discount-master-for-woocommerce' ),
			'url-visited'         => __( 'Visited a page', 'discount-master-for-woocommerce' ),
			'url-referrer'        => __( 'Referring site', 'discount-master-for-woocommerce' ),
			'users'               => __( 'Select users', 'discount-master-for-woocommerce' ),
			'user-roles'          => __( 'User roles', 'discount-master-for-woocommerce' ),
			'user-logged-in'      => __( 'User login status', 'discount-master-for-woocommerce' ),
			'total-orders-made'   => __( 'Total orders made', 'discount-master-for-woocommerce' ),
			'total-spent'         => __( 'Total spent', 'discount-master-for-woocommerce' ),
			'first-purchase'      => __( 'First purchase', 'discount-master-for-woocommerce' ),
			'purchased-products'  => __( 'Purchased products', 'discount-master-for-woocommerce' ),
			'coupon-applied'      => __( 'Coupon applied in cart', 'discount-master-for-woocommerce' ),
			'coupon-not-applied'  => __( 'Coupon not applied in cart', 'discount-master-for-woocommerce' ),
			'payment-gateways'    => __( 'Payment gateway(s) selected', 'discount-master-for-woocommerce' ),
			'shipping-methods'    => __( 'Shipping method(s) selected', 'discount-master-for-woocommerce' ),
			'day-of-week'         => __( 'Day of the week', 'discount-master-for-woocommerce' ),
			'time-of-day'         => __( 'Time of day', 'discount-master-for-woocommerce' ),
		];
	}

	/**
	 * Whether the current screen is a single order being edited.
	 *
	 * Under HPOS the orders list and the order editor share one screen id, so the id alone is not
	 * enough - the list would load the stylesheet for nothing. Reading $_GET is safe here: the
	 * value is only compared, never stored or echoed, and nothing changes state.
	 *
	 * @return bool
	 */
	private function is_order_edit_screen(): bool {
		if( !class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
			return false;
		}

		$screen = get_current_screen();

		if( null === $screen || \Automattic\WooCommerce\Utilities\OrderUtil::get_order_admin_screen() !== $screen->id ) {
			return false;
		}

		if( 'post' === $screen->base ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check.
		return isset( $_GET['action'] ) && 'edit' === sanitize_key( wp_unslash( $_GET['action'] ) );
	}
}