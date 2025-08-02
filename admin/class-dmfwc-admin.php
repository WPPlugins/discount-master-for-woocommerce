<?php
if ( ! defined( 'ABSPATH' ) ) {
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
	 * Register the stylesheets for the admin area.
	 */
	public function enqueue_styles( $hook_suffix ) {
		$plugin_dir_url = plugin_dir_url( __FILE__ );
		
		wp_enqueue_style(
			DMFWC::$DMFWC_PLUGIN_SLUG . '-admin-global',
			$plugin_dir_url . 'css/dmfwc-admin-global.css',
			[],
			DMFWC::$DMFWC_PLUGIN_VERSION
		);
		
		if ( false !== strpos( $hook_suffix, 'dmfwc' ) ) {
			wp_enqueue_style(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-flatpickr',
				$plugin_dir_url . 'css/flatpickr.min.css',
				[],
				'4.6.9'
			);
			
			wp_enqueue_style(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-flexboxgrid',
				$plugin_dir_url . 'css/flexboxgrid.min.css',
				[],
				'6.3.1'
			);
			
			wp_enqueue_style(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-admin',
				$plugin_dir_url . 'css/dmfwc-admin.css',
				[],
				DMFWC::$DMFWC_PLUGIN_VERSION
			);
			
			wp_enqueue_style(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-admin-rtl',
				$plugin_dir_url . 'css/dmfwc-admin-rtl.css',
				[],
				DMFWC::$DMFWC_PLUGIN_VERSION
			);
		}
	}
	
	/**
	 * Register the JavaScript for the admin area.
	 */
	public function enqueue_scripts( $hook_suffix ) {
		if ( false !== strpos( $hook_suffix, 'dmfwc' ) ) {
			$plugin_dir_url = plugin_dir_url( __FILE__ );
			
			wp_enqueue_script(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-flatpickr',
				$plugin_dir_url . 'js/flatpickr.min.js',
				[ 'jquery' ],
				'4.6.9',
				true
			);
			
			wp_enqueue_script(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-sortable',
				$plugin_dir_url . 'js/sortable.min.js',
				[ 'jquery' ],
				'1.15.6',
				true
			);
			
			wp_enqueue_script(
				DMFWC::$DMFWC_PLUGIN_SLUG . '-admin',
				$plugin_dir_url . 'js/dmfwc-admin.js',
				[ 'jquery' ],
				DMFWC::$DMFWC_PLUGIN_VERSION,
				true
			);
			
			$i18n = [
				'placeholderSelect'          => esc_html__( 'Select', 'discount-master-for-woocommerce' ),
				'resetFormConfirm'           => esc_html__( 'Are you sure you want to reset the form values? this action is irreversible!', 'discount-master-for-woocommerce' ),
				'noResultsFound'             => esc_html__( 'No results found', 'discount-master-for-woocommerce' ),
				'searchError'                => esc_html__( 'An error occurred while searching', 'discount-master-for-woocommerce' ),
				'ajaxError'                  => esc_html__( 'General error occurred.', 'discount-master-for-woocommerce' ),
				'paginationOutOfRange'       => esc_html__( 'Page number is out of range.', 'discount-master-for-woocommerce' ),
				'commaSeparatedList'         => esc_html__( 'Comma separated list', 'discount-master-for-woocommerce' ),
				'confirmDiscountsDelete'     => esc_html__( 'Are you sure you want to delete the selected discounts?', 'discount-master-for-woocommerce' ),
				'confirmDiscountsActivate'   => esc_html__( 'Are you sure you want to activate the selected discounts?', 'discount-master-for-woocommerce' ),
				'confirmDiscountsDeactivate' => esc_html__( 'Are you sure you want to deactivate the selected discounts?', 'discount-master-for-woocommerce' ),
				'noDiscountsSelected'        => esc_html__( 'No discounts selected.', 'discount-master-for-woocommerce' ),
				'all'                        => esc_html__( 'All', 'discount-master-for-woocommerce' ),
				'activated'                  => esc_html__( 'Activated', 'discount-master-for-woocommerce' ),
				'deactivated'                => esc_html__( 'Deactivated', 'discount-master-for-woocommerce' ),
				'productsDescription'        => esc_html__( 'Select products to check if they are in cart or not before applying the discount.', 'discount-master-for-woocommerce' ),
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
					'discountsUrl'      => admin_url( '/admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts&tab=discounts' ),
				]
			);
		}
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
	 * Registers the main admin menu and its submenus for the plugin.
	 * Adds the primary plugin menu and dynamically generates submenu pages for discounts, settings, tools,
	 * and any additional menu pages passed via the 'dmfwc_menu_pages' filter.
	 * @return void This method does not return a value.
	 */
	public function admin_menu() {
		add_menu_page(
			__( 'Dashboard', 'discount-master-for-woocommerce' ),
			__( 'Discount Master', 'discount-master-for-woocommerce' ),
			'edit_posts',
			DMFWC::$DMFWC_PLUGIN_SLUG,
			[
				$this,
				'load_plugin_page',
			],
			plugins_url( 'img/icon-dmfwc.png', __FILE__ ),
			100
		);
		
		$current_tab = sanitize_key( wp_unslash( $_GET['tab'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		
		switch ( $current_tab ) {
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
				'capability' => 'edit_posts',
				'menu_slug'  => DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts',
				'callback'   => function() {
					include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-discounts.php' );
				},
				'position'   => 1,
			],
			'dmfwc-settings'  => [
				'page_title' => __( 'Settings', 'discount-master-for-woocommerce' ),
				'menu_title' => __( 'Settings', 'discount-master-for-woocommerce' ),
				'capability' => 'manage_options',
				'menu_slug'  => DMFWC::$DMFWC_PLUGIN_SLUG . '-settings',
				'callback'   => function() {
					include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-settings.php' );
				},
				'position'   => 2,
			],
			'dmfwc-tools'     => [
				'page_title' => __( 'Tools', 'discount-master-for-woocommerce' ),
				'menu_title' => __( 'Tools', 'discount-master-for-woocommerce' ),
				'capability' => 'manage_options',
				'menu_slug'  => DMFWC::$DMFWC_PLUGIN_SLUG . '-tools',
				'callback'   => function() {
					include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-tools.php' );
				},
				'position'   => 3,
			],
		];
		
		$menu_pages = apply_filters( 'dmfwc_menu_pages', $menu_pages );
		
		foreach ( $menu_pages as $menu_page ) {
			add_submenu_page(
				DMFWC::$DMFWC_PLUGIN_SLUG,
				$menu_page['page_title'],
				$menu_page['menu_title'],
				$menu_page['capability'],
				$menu_page['menu_slug'],
				$menu_page['callback'],
				$menu_page['position']
			);
		}
	}
	
	/**
	 * Loads the plugin page by including the specified content file.
	 * @return void This method does not return any value, it directly includes the designated plugin page content.
	 */
	public function load_plugin_page() {
		include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-dashboard.php' );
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
		
		if ( $search_term = $wp_query->get( 'search_by_title' ) ) {
			$search_term = $wpdb->esc_like( $search_term );
			$search_term = ' \'%' . $search_term . '%\'';
			$where       .= ' AND ' . $wpdb->posts . '.post_title LIKE ' . $search_term;
		}
		
		return $where;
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
			'menu_icon'           => plugins_url( 'img/icon-dmfwc.svg', __FILE__ ),
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => false,
			'can_export'          => true,
			'has_archive'         => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => true,
			'rewrite'             => false,
			'capability_type'     => 'post',
			'show_in_rest'        => false,
		];
		
		register_post_type( DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts', $args );
	}
	
	/**
	 * Shows custom notifications on admin panel
	 * @return void
	 */
	public function admin_notices() {
		global $post;
		
		if ( isset( $post ) && DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts' == $post->post_type && 'trash' !== $post->post_status ) {
			$errors = get_post_meta( $post->ID, DMFWC::$DMFWC_PLUGIN_SLUG . '_admin_notices', true );
			
			if ( ! empty( $errors ) ) {
				foreach ( $errors as $error ) {
					?>
					<div class="notice notice-error is-dismissible">
						<p><?php echo $error->get_error_message(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
					</div>
					<?php
				}
			}
		}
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
		
		include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . '/admin/partials/fields/content-' . $args['type'] . '.php' );
	}
	
	/**
	 * Add custom body class.
	 *
	 * @param $classes
	 *
	 * @return mixed|string
	 */
	public function admin_body_class( $classes ) {
		$current_screen = get_current_screen();
		
		if ( false !== strpos( $current_screen->base, 'dmfwc' ) ) {
			$classes .= ' dmfwc';
		}
		
		return $classes;
	}
	
	/**
	 * DMFWC ajax endpoint.
	 * @return void
	 * @throws Exception
	 */
	public function admin_ajax_endpoint() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( new WP_Error( 'unauthorized', __( 'You are not authorized to access this page.', 'discount-master-for-woocommerce' ) ) );
		}
		
		switch ( $_POST['callback'] ?? '' ) {
			case 'search':
			{
				$data_search = sanitize_text_field( wp_unslash( $_POST['data']['search'] ?? '' ) );
				
				if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_' . $data_search ) ) {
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
			case 'save_discount':
			{
				if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_save_discount_nonce' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$post_id       = sanitize_text_field( wp_unslash( $_POST['data']['postId'] ?? '' ) );
				$raw_form_data = isset( $_POST['data']['formData'] ) ? wp_unslash( $_POST['data']['formData'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				
				parse_str( $raw_form_data, $form_data );
				
				// Sanitize recursively
				$sanitized_form_data = map_deep( $form_data, 'sanitize_text_field' );
				
				$response = $this->save_discount( $post_id, $sanitized_form_data );
				
				break;
			}
			case 'delete_discounts':
			{
				if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_delete_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$post_ids = $_POST['data']['postIds'] ?? ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
				
				if ( is_array( $post_ids ) ) {
					$post_ids = array_map( 'absint', wp_unslash( $post_ids ) );
				} else {
					$post_ids = [ sanitize_text_field( wp_unslash( $post_ids ) ) ];
				}
				
				if ( empty( $post_ids ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty post ids.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->delete_discounts( $post_ids );
				
				break;
			}
			case 'populate_discount_fields':
			{
				if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_populate_discount_fields' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$discount_id = absint( wp_unslash( $_POST['data']['discountId'] ?? '' ) );
				
				if ( empty( $discount_id ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty discount id.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->populate_discount_fields( $discount_id );
				
				break;
			}
			case 'update_discounts_menu_order':
			{
				if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_menu_order_security' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$discount_ids = array_map( 'absint', wp_unslash( $_POST['data']['discountIds'] ?? [] ) );
				
				if ( empty( $discount_ids ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty discount ids.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->update_discounts_menu_order( $discount_ids );
				
				break;
			}
			case 'activate_discounts':
			{
				if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_activate_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$post_ids = array_map( 'absint', wp_unslash( $_POST['data']['postIds'] ?? [] ) );
				
				if ( empty( $post_ids ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty post ids.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->activate_discounts( $post_ids );
				
				break;
			}
			case 'deactivate_discounts':
			{
				if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_deactivate_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$post_ids = array_map( 'absint', wp_unslash( $_POST['data']['postIds'] ?? [] ) );
				
				if ( empty( $post_ids ) ) {
					$response = new WP_Error( 'empty_data', __( 'Empty post ids.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->deactivate_discounts( $post_ids );
				
				break;
			}
			case 'save_settings':
			{
				if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_save_settings' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$raw_form_data = isset( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				
				parse_str( $raw_form_data, $form_data );
				
				// Sanitize recursively
				$sanitized_form_data = map_deep( $form_data, 'sanitize_text_field' );
				
				$response = $this->save_settings( $sanitized_form_data ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				
				break;
			}
			case 'export_discounts':
			{
				if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_export_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->export_discounts();
				
				break;
			}
			case 'import_discounts':
			{
				if ( ! isset( $_POST['security'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['security'] ) ), DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_import_discounts' ) ) {
					$response = new WP_Error( 'invalid_nonce', __( 'Invalid nonce.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$uploaded_file = $_FILES['file'] ?? ''; // WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				
				if ( empty( $uploaded_file ) ) {
					$response = new WP_Error( 'invalid_file', __( 'Invalid file.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				if ( UPLOAD_ERR_OK !== $uploaded_file['error'] ) {
					$response = new WP_Error( 'invalid_file', __( 'Invalid file.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$file_type = wp_check_filetype_and_ext( $uploaded_file['tmp_name'], $uploaded_file['name'] );
				
				if ( ! $file_type['ext'] || 'csv' !== strtolower( $file_type['ext'] ) ) {
					$response = new WP_Error( 'invalid_file_type', __( 'Invalid file type.', 'discount-master-for-woocommerce' ) );
					
					break;
				}
				
				$response = $this->import_discounts( $uploaded_file );
				
				break;
			}
			default:
			{
				$response = new WP_Error( 'invalid_callback', __( 'Invalid callback.', 'discount-master-for-woocommerce' ) );
			}
		}
		
		if ( is_wp_error( $response ) || ! $response['success'] ) {
			wp_send_json_error( $response );
		}
		
		wp_send_json_success( $response['data'] );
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
		
		if ( empty( $data_search ) ) {
			return new WP_Error( 'empty_data', __( 'Empty search query.', 'discount-master-for-woocommerce' ) );
		}
		
		$posts_per_page = isset( $posted_data['data']['postsPerPage'] ) ? absint( $posted_data['data']['postsPerPage'] ) : 10;
		$page           = isset( $posted_data['data']['page'] ) ? absint( $posted_data['data']['page'] ) : 1;
		
		switch ( $data_search ) {
			case 'products':
			{
				$posts             = [];
				$returned_products = [];
				$searched_term     = $posted_data['data']['term'];
				$found_posts       = 0;
				$max_num_pages     = 1;
				
				if ( ! empty( $searched_term ) ) {
					$product_id = wc_get_product_id_by_sku( $searched_term );
					
					if ( ! empty( $product_id ) ) {
						$posts[]     = $product_id;
						$found_posts = 1;
					}
				}
				
				if ( empty( $found_posts ) ) {
					$args = [
						'post_type'        => [ 'product', 'product_variation' ],
						'post_status'      => 'publish',
						'posts_per_page'   => $posts_per_page,
						'offset'           => ( $page - 1 ) * $posts_per_page,
						'paged'            => $page,
						'orderby'          => 'title',
						'order'            => 'ASC',
						'suppress_filters' => false,
						'fields'           => 'ids',
					];
					
					if ( ! empty( $searched_term ) ) {
						$args['s'] = $searched_term;
					}
					
					$query = new WP_Query( $args );
					
					if ( $query->have_posts() ) {
						$posts         = $query->posts;
						$max_num_pages = $query->max_num_pages;
						$found_posts   = $query->found_posts;
					}
				}
				
				ob_start();
				
				if ( ! empty( $posts ) ) {
					?>
					<ul class="results">
						<?php
						$selected_values = isset( $posted_data['data']['selectedValues'] ) ? explode( ',', $posted_data['data']['selectedValues'] ) : [];
						
						foreach ( $posts as $product_post_id ) {
							$is_selected = in_array( $product_post_id, $selected_values );
							$product     = wc_get_product( $product_post_id );
							
							if ( ! $product ) {
								continue;
							}
							
							$product_type = $product->get_type();
							$product_type = str_replace( '_', ' ', $product_type );
							$product_type = ucwords( $product_type );
							
							$post_title = $product->get_name();
							?>
							<li data-post_id="<?php echo esc_attr( $product_post_id ); ?>"<?php echo in_array( $product_post_id, $selected_values ) ? ' class="selected" ' : ''; ?>>
								(<?php echo esc_html( $product_post_id ); ?>) <?php echo esc_html( $product_type ) . ': ' . esc_html( $post_title ); ?>
							</li>
							<?php
							if ( $is_selected ) {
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
					
					echo wp_kses( paginate_links( $pagination_args ), DMFWC_Helper::get_wp_kses_allowed_html() );
				} else {
					?>
					<div class="alert alert-info">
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
					'search'     => $posted_data['data']['term'],
				];
				
				$terms       = get_terms( $args );
				$total_terms = get_terms( [ 'taxonomy' => $data_search, 'fields' => 'count' ] );
				
				ob_start();
				
				if ( ! empty( $terms ) ) {
					?>
					<ul class="results">
						<?php
						$selected_values = isset( $posted_data['data']['selectedValues'] ) ? explode( ',', $posted_data['data']['selectedValues'] ) : [];
						
						foreach ( $terms as $term ) {
							$is_selected = in_array( $term->term_id, $selected_values );
							?>
							<li data-post_id="<?php echo esc_attr( $term->term_id ); ?>"<?php echo in_array( $term->term_id, $selected_values ) ? ' class="selected"' : ''; ?>>
								(<?php echo esc_html( $term->term_id ); ?>) <?php echo esc_html( $term->name ); ?>
							</li>
							<?php
							if ( $is_selected ) {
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
					
					echo wp_kses( paginate_links( $pagination_args ), DMFWC_Helper::get_wp_kses_allowed_html() );
				} else {
					?>
					<div class="alert alert-info">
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
			default:
			{
				$response = new WP_Error( 'invalid_search', __( 'Invalid search.', 'discount-master-for-woocommerce' ) );
				
				break;
			}
		}
		
		return apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_search', $response, $posted_data );
	}
	
	/**
	 * Saves or updates discount data for a specific post ID based on the provided form data.
	 * Validates input data and ensures required fields are properly filled out before saving or updating.
	 * Includes processing conditions, actions, and metadata for the discount.
	 *
	 * @param int|string $post_id The ID of the post to update. Use 0 or an empty value to create a new discount.
	 *                             If the post ID is invalid, a WP_Error is returned.
	 * @param array      $form_data The form data containing details about the discount, such as title, content,
	 *                                 actions, conditions, and metadata. Must be properly structured.
	 *                                 If the form data is empty, a WP_Error is returned.
	 *
	 * @return array|WP_Error Returns an array with the success status, discount post ID, and success message on valid input.
	 *                         Returns a WP_Error object in case of invalid input or errors during the save/update process.
	 */
	public function save_discount( $post_id, array $form_data ) {
		if ( empty( $form_data ) ) {
			return new WP_Error( 'empty_form_data', __( 'Empty form data.', 'discount-master-for-woocommerce' ) );
		}
		
		// Validation
		$post_title   = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_post_title' ] ?? '';
		$post_content = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_post_content' ] ?? '';
		
		if ( empty( $post_title ) ) {
			return new WP_Error( 'empty_post_title', __( 'Please enter a title.', 'discount-master-for-woocommerce' ) );
		}
		
		$discount_actions = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions' ] ?? [];
		
		if ( empty( $discount_actions[1] ) ) {
			return new WP_Error( 'empty_discount_actions', __( 'Please select discount actions.', 'discount-master-for-woocommerce' ) );
		}
		
		// Actions
		$discount_actions = apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions', $discount_actions, $form_data );
		
		if ( is_wp_error( $discount_actions ) || ! is_array( $discount_actions ) ) {
			return $discount_actions;
		}
		
		foreach ( $discount_actions as $key => $discount_action ) {
			if ( empty( $key ) ) {
				continue;
			}
			
			switch ( $discount_action ) {
				case 'product-percentage':
				case 'product-fixed':
				{
					if ( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ) ) {
						return new WP_Error( 'empty_discount_actions_amount', __( 'Please enter discount amount.', 'discount-master-for-woocommerce' ) );
					}
					
					if ( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_products' ][ $key ] ) ) {
						return new WP_Error( 'empty_discount_actions_products', __( 'Please select products.', 'discount-master-for-woocommerce' ) );
					}
					
					break;
				}
				case 'cart-percentage-subtotal':
				case 'cart-fixed-subtotal':
				case 'cart-percentage-total':
				case 'cart-fixed-total':
				{
					if ( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ) ) {
						return new WP_Error( 'empty_discount_actions_amount', __( 'Please enter discount amount.', 'discount-master-for-woocommerce' ) );
					}
					
					break;
				}
			}
		}
		
		// Conditions
		$discount_conditions = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions' ] ?? [];
		
		$discount_conditions = apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions', $discount_conditions, $form_data );
		
		if ( is_wp_error( $discount_conditions ) || ! is_array( $discount_conditions ) ) {
			return $discount_conditions;
		}
		
		foreach ( $discount_conditions as $key => $discount_condition ) {
			if ( empty( $key ) ) {
				continue;
			}
			
			switch ( $discount_condition ) {
				case 'products':
				{
					if ( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_products' ][ $key ] ) ) {
						return new WP_Error( 'empty_discount_conditions_products', __( 'Please select products.', 'discount-master-for-woocommerce' ) );
					}
					
					break;
				}
				case 'product-category':
				{
					if ( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_product_categories' ][ $key ] ) ) {
						return new WP_Error( 'empty_discount_conditions_product_categories', __( 'Please select product categories.', 'discount-master-for-woocommerce' ) );
					}
					
					break;
				}
				case 'product-tag':
				{
					if ( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_product_tags' ][ $key ] ) ) {
						return new WP_Error( 'empty_discount_conditions_product_tags', __( 'Please select product tags.', 'discount-master-for-woocommerce' ) );
					}
					
					break;
				}
				case 'cart-subtotal':
				{
					if ( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_cart_subtotal_value' ][ $key ] ) ) {
						return new WP_Error( 'empty_discount_conditions_cart_subtotal', __( 'Please enter a subtotal amount.', 'discount-master-for-woocommerce' ) );
					}
					
					break;
				}
				case 'cart-total':
				{
					if ( empty( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_cart_total_value' ][ $key ] ) ) {
						return new WP_Error( 'empty_discount_conditions_cart_total', __( 'Please enter a total amount.', 'discount-master-for-woocommerce' ) );
					}
					
					break;
				}
			}
		}
		
		if ( ! empty( $post_id ) ) {
			$discount_id = $post_id;
			
			$args = [
				'ID'           => $discount_id,
				'post_title'   => $post_title,
				'post_content' => $post_content,
			];
			
			wp_update_post( $args );
		} else {
			$data = [
				'post_type'    => DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts',
				'post_status'  => 'publish',
				'post_title'   => $post_title,
				'post_content' => $post_content,
			];
			
			$discount_id = wp_insert_post( $data, true );
			
			if ( is_wp_error( $discount_id ) ) {
				return new WP_Error( 'insert_post_error', $discount_id->get_error_message() );
			}
		}
		
		// Save meta data
		update_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_start_date', sanitize_text_field( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_start_date' ] ) );
		update_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_end_date', sanitize_text_field( $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_end_date' ] ) );
		
		foreach ( $form_data as $key => $value ) {
			if ( false === strpos( $key, DMFWC::$DMFWC_PLUGIN_SLUG ) ) {
				continue;
			}
			
			update_post_meta( $discount_id, $key, $value );
		}
		
		// Update a summary for the discount for front-end use
		$this->update_discount_summary( $discount_id );
		
		return [ 'success' => true, 'data' => [ 'postId' => $discount_id, 'message' => __( 'Discount saved successfully.', 'discount-master-for-woocommerce' ) ] ];
	}
	
	/**
	 * Updates the discount summary data for a given discount ID.
	 * This method retrieves metadata for the specified discount, processes the associated conditions
	 * and actions, and updates the active discount configuration with the processed data.
	 *
	 * @param int|string $discount_id The ID of the discount to update. This ID is used to fetch
	 *                                 the relevant metadata and apply changes.
	 *
	 * @return void This method performs an update operation and does not return any value.
	 */
	public function update_discount_summary( $discount_id ) {
		$discount_meta = DMFWC_Helper::get_discount_post_meta( get_post( $discount_id ) );
		$form_data     = [];
		
		foreach ( $discount_meta as $meta_key => $meta_value ) {
			$form_data[ $meta_key ] = maybe_unserialize( $meta_value[0] );
		}
		
		if ( empty( $form_data['dmfwc_discount_activated'] ) ) {
			$active_discounts = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
			
			if ( isset( $active_discounts[ $discount_id ] ) ) {
				unset( $active_discounts[ $discount_id ] );
			}
			
			update_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts', $active_discounts );
			
			return;
		}
		
		$actions    = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions' ] ?? [];
		$conditions = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions' ] ?? [];
		
		$args = [
			'visibility' => [
				'single_product'   => $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_display_on_single_product_pages' ] ?? false,
				'product_archives' => $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_display_on_product_archives' ] ?? false,
				'cart'             => $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_display_on_cart' ] ?? false,
				'checkout'         => $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_display_on_checkout' ] ?? false,
			],
		];
		
		foreach ( $actions as $key => $action ) {
			if ( empty( $key ) ) {
				continue;
			}
			
			switch ( $action ) {
				case 'product-percentage':
				case 'product-fixed':
				{
					$discount_actions_products = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_products' ] ?? '';
					
					if ( ! is_array( $discount_actions_products[ $key ] ) ) {
						$discount_actions_products[ $key ] = explode( ',', $discount_actions_products[ $key ] );
					} else {
						$discount_actions_products[ $key ] = [ $discount_actions_products[ $key ] ];
					}
					
					$amount = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ?? 0;
					
					foreach ( $discount_actions_products[ $key ] as $product_id ) {
						if ( ! empty( $product_id ) ) {
							$args['actions'][ $action ][ $product_id ] = [
								'product_price' => get_post_meta( $product_id, '_price', true ),
								'amount'        => $amount,
							];
						}
					}
					
					break;
				}
				case 'cart-percentage-subtotal':
				case 'cart-fixed-subtotal':
				case 'cart-percentage-total':
				case 'cart-fixed-total':
				{
					$args['actions'][ $action ] = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_actions_amount' ][ $key ] ?? 0;
					
					break;
				}
			}
		}
		
		$include_exclude = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_include_exclude' ] ?? [];
		
		foreach ( $conditions as $key => $condition ) {
			if ( empty( $key ) ) {
				continue;
			}
			
			switch ( $condition ) {
				case 'products':
				{
					$product_ids = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_products' ] ?? '';
					
					if ( ! is_array( $product_ids[ $key ] ) ) {
						$product_ids[ $key ] = explode( ',', $product_ids[ $key ] );
					} else {
						$product_ids[ $key ] = [ $product_ids[ $key ] ];
					}
					
					$row_include_exclude = $include_exclude[ $key ] ?? 'include';
					
					foreach ( $product_ids[ $key ] as $product_id ) {
						if ( ! empty( $product_id ) ) {
							$args['conditions'][ $condition ][ $product_id ] = $row_include_exclude;
						}
					}
					
					break;
				}
				case 'product-category':
				{
					$product_categories = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_product_categories' ] ?? [];
					$include_exclude    = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_include_exclude' ] ?? [];
					
					foreach ( $product_categories as $product_category_key => $product_category ) {
						if ( ! empty( $product_category ) ) {
							$args['conditions'][ $condition ][ $product_category ] = $include_exclude[ $product_category_key ] ?? 'include';
						}
					}
					
					break;
				}
				case 'product-tag':
				{
					$product_tags = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_product_tags' ] ?? [];
					
					if ( ! is_array( $product_tags[ $key ] ) ) {
						$product_tags[ $key ] = explode( ',', $product_tags[ $key ] );
					} else {
						$product_tags[ $key ] = [ $product_tags[ $key ] ];
					}
					
					$row_include_exclude = $include_exclude[ $key ] ?? 'include';
					
					foreach ( $product_tags[ $key ] as $product_id ) {
						if ( ! empty( $product_id ) ) {
							$args['conditions'][ $condition ][ $product_id ] = $row_include_exclude;
						}
					}
					
					break;
				}
				case 'cart-subtotal':
				{
					$cart_subtotal_value = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_cart_subtotal_value' ][ $key ] ?? 0;
					
					if ( ! empty( $cart_subtotal_value ) ) {
						$args['conditions'][ $condition ] = [
							'value'    => $cart_subtotal_value,
							'operator' => $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_cart_subtotal_operator' ][ $key ] ?? 'equals',
						];
					}
					
					break;
				}
				case 'cart-total':
				{
					$cart_total_value = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_cart_total_value' ][ $key ] ?? 0;
					
					if ( ! empty( $cart_total_value ) ) {
						$args['conditions'][ $condition ] = [
							'value'    => $cart_total_value,
							'operator' => $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_conditions_cart_total_operator' ][ $key ] ?? 'equals',
						];
					}
					
					break;
				}
			}
		}
		
		$discount_start_date = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_start_date' ] ?? [];
		
		if ( ! empty( $discount_start_date ) ) {
			$args['conditions']['start_date'] = $discount_start_date;
		}
		
		$discount_end_date = $form_data[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_end_date' ] ?? [];
		
		if ( ! empty( $discount_end_date ) ) {
			$args['conditions']['end_date'] = $discount_end_date;
		}
		
		$active_discounts = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		
		if ( empty( $active_discounts[ $discount_id ] ) ) {
			$active_discounts[ $discount_id ] = $args;
		} else {
			$active_discounts[ $discount_id ] = array_merge( $active_discounts[ $discount_id ], $args );
		}
		
		$active_discounts = apply_filters( DMFWC::$DMFWC_PLUGIN_SLUG . '_update_discount_summary', $active_discounts, $discount_id, $args );
		
		update_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts', $active_discounts );
	}
	
	/**
	 * Deletes one or multiple discounts by their IDs and updates the active discounts option.
	 *
	 * @param array $discount_ids The ID or an array of IDs of the discounts to delete.
	 *                                If empty or invalid, a WP_Error object is returned.
	 *
	 * @return array|WP_Error Returns an array with a success status, success message, and the count
	 *                         of active discounts remaining after deletion. Returns a WP_Error object
	 *                         if no discounts were deleted or the input is invalid.
	 */
	public function delete_discounts( array $discount_ids ) {
		if ( empty( $discount_ids ) ) {
			return new WP_Error( 'empty_discount_id', __( 'Please select discounts to delete.', 'discount-master-for-woocommerce' ) );
		}
		
		$active_discounts = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
		
		foreach ( $discount_ids as $discount_id ) {
			wp_delete_post( $discount_id );
			
			if ( ! empty( $active_discounts[ $discount_id ] ) ) {
				unset( $active_discounts[ $discount_id ] );
			}
		}
		
		if ( empty( $active_discounts ) ) {
			$active_discounts = [];
		}
		
		update_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts', $active_discounts );
		
		$active_discounts_count = is_countable( $active_discounts ) ? count( $active_discounts ) : 0;
		
		return [ 'success' => true, 'data' => [ 'message' => __( 'Discounts deleted successfully.', 'discount-master-for-woocommerce' ), 'activeDiscountsCount' => $active_discounts_count ] ];
	}
	
	/**
	 * Activates the specified discounts by updating their metadata and triggering the necessary processes.
	 *
	 * @param array $discount_ids An array of discount IDs to be activated.
	 *
	 * @return array|WP_Error Returns an array containing a success message and the count of active discounts on success,
	 *                        or a WP_Error object if the input is empty or another error occurs during activation.
	 */
	public function activate_discounts( array $discount_ids ) {
		if ( empty( $discount_ids ) ) {
			return new WP_Error( 'empty_discount_id', __( 'Please select discounts to activate.', 'discount-master-for-woocommerce' ) );
		}
		
		$count = 0;
		
		foreach ( $discount_ids as $discount_id ) {
			update_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_activated', true );
			
			$this->update_discount_summary( $discount_id );
			
			$count ++;
		}
		
		if ( 0 === $count ) {
			return new WP_Error( 'no_discount_posts', __( 'Error occurred.', 'discount-master-for-woocommerce' ) );
		}
		
		$active_discounts       = DMFWC_Helper::get_active_discounts( false );
		$active_discounts_count = is_countable( $active_discounts ) ? count( $active_discounts ) : 0;
		
		return [ 'success' => true, 'data' => [ 'message' => __( 'Discounts activated successfully.', 'discount-master-for-woocommerce' ), 'activeDiscountsCount' => $active_discounts_count ] ];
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
		if ( empty( $discount_ids ) ) {
			return new WP_Error( 'empty_discount_id', __( 'Please select discounts to deactivate.', 'discount-master-for-woocommerce' ) );
		}
		
		$count = 0;
		
		foreach ( $discount_ids as $discount_id ) {
			update_post_meta( $discount_id, DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_activated', false );
			
			$active_discounts = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts' );
			
			if ( ! empty( $active_discounts[ $discount_id ] ) ) {
				unset( $active_discounts[ $discount_id ] );
			}
			
			update_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_active_discounts', $active_discounts );
			
			$count ++;
		}
		
		if ( 0 === $count ) {
			return new WP_Error( 'no_discount_posts', __( 'Error occurred.', 'discount-master-for-woocommerce' ) );
		}
		
		$active_discounts       = DMFWC_Helper::get_active_discounts( false );
		$active_discounts_count = is_countable( $active_discounts ) ? count( $active_discounts ) : 0;
		
		return [ 'success' => true, 'data' => [ 'message' => __( 'Discounts deactivated successfully.', 'discount-master-for-woocommerce' ), 'activeDiscountsCount' => $active_discounts_count ] ];
	}
	
	/**
	 * Saves the provided settings by updating the corresponding WordPress options.
	 *
	 * @param array $form_data A URL-encoded string containing key-value pairs of settings to be saved.
	 *                           Each key represents an option name, and its value is the corresponding setting value.
	 *
	 * @return array|WP_Error Returns an array with a success message on successful save, or a WP_Error object
	 *                        if the form data is empty or invalid.
	 */
	public function save_settings( array $form_data ) {
		if ( empty( $form_data ) ) {
			return new WP_Error( 'empty_form_data', __( 'Please enter settings.', 'discount-master-for-woocommerce' ) );
		}
		
		foreach ( $form_data as $key => $value ) {
			update_option( $key, sanitize_text_field( $value ) );
		}
		
		return [ 'success' => true, 'data' => [ 'message' => __( 'Settings saved successfully.', 'discount-master-for-woocommerce' ) ] ];
	}
	
	/**
	 * Get all discounts for export to CSV
	 * @return array
	 */
	public function get_discounts_for_export(): array {
		$args = [
			'post_type'      => DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts',
			'post_status'    => 'publish',
			'posts_per_page' => - 1,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		];
		
		$query = new WP_Query( $args );
		
		$discounts = [];
		
		if ( ! empty( $query->posts ) ) {
			foreach ( $query->posts as $post ) {
				$discount_meta = DMFWC_Helper::get_discount_post_meta( $post );
				
				foreach ( $discount_meta as $meta_item_key => $meta_item_value ) {
					if ( ! empty( $meta_item_value[0] ) && is_serialized( $meta_item_value[0] ) ) {
						$meta_item_value = unserialize( $meta_item_value[0] );
					}
					
					if ( is_array( $meta_item_value ) ) {
						$meta_item_value = implode( '|', $meta_item_value );
					}
					
					$discount_meta[ $meta_item_key ] = $meta_item_value;
				}
				
				$discounts[] = array_merge( (array) $post, $discount_meta );
			}
		}
		
		return $discounts;
	}
	
	/**
	 * Export discounts to a CSV file and save it to the uploads directory.
	 * @return array|WP_Error Returns an array on success containing the file URL and success message, or a WP_Error object on failure.
	 * @throws DateInvalidTimeZoneException
	 */
	public function export_discounts() {
		// Initialize filesystem
		global $wp_filesystem;
		
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		
		$credentials = request_filesystem_credentials( site_url() );
		
		if ( ! WP_Filesystem( $credentials ) ) {
			return new WP_Error( 'filesystem_error', __( 'Filesystem access denied.', 'discount-master-for-woocommerce' ) );
		}
		
		$discounts = $this->get_discounts_for_export();
		
		// Generate CSV content
		$csv_content = '';
		
		if ( ! empty( $discounts ) ) {
			$headers     = array_keys( $discounts[0] );
			$csv_content .= '"' . implode( '","', $headers ) . '"' . PHP_EOL;
			
			foreach ( $discounts as $discount ) {
				$csv_content .= '"' . implode( '","', array_values( $discount ) ) . '"' . PHP_EOL;
			}
		}
		
		// Create file
		$timezone        = new DateTimeZone( wp_timezone_string() );
		$datetime_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$filename        = 'Discount Export - ' . wp_date( $datetime_format, null, $timezone ) . '.csv';
		$upload_dir      = wp_upload_dir();
		$upload_path     = $upload_dir['path'] . '/' . $filename;
		
		// Write file
		if ( ! $wp_filesystem->put_contents( $upload_path, $csv_content, FS_CHMOD_FILE ) ) {
			return new WP_Error( 'file_write_error', __( 'Error writing file.', 'discount-master-for-woocommerce' ) );
		}
		
		// Create attachment
		$attachment_args = [
			'post_mime_type' => 'text/csv',
			'post_title'     => $filename,
			'post_content'   => '',
			'post_status'    => 'inherit',
		];
		
		wp_insert_attachment( $attachment_args, $upload_path );
		
		return [
			'success' => true,
			'data'    => [
				'file'    => $upload_dir['url'] . '/' . $filename,
				'message' => __( 'Discounts exported successfully.', 'discount-master-for-woocommerce' ),
			],
		];
	}
	
	/**
	 * Imports discounts from an uploaded file by processing the file's content and saving discount data into the database.
	 *
	 * @param array $uploaded_file Contains uploaded file data including the file to be imported.
	 *
	 * @return array|WP_Error Returns success message data on successful import or WP_Error on failure.
	 */
	public function import_discounts( array $uploaded_file ) {
		if ( empty( $uploaded_file ) ) {
			return new WP_Error( 'empty_import_file', __( 'Please select a file to import.', 'discount-master-for-woocommerce' ) );
		}
		
		// Initialize filesystem
		global $wp_filesystem;
		
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		
		$credentials = request_filesystem_credentials( site_url() );
		
		if ( ! WP_Filesystem( $credentials ) ) {
			return new WP_Error( 'filesystem_error', __( 'Filesystem access denied.', 'discount-master-for-woocommerce' ) );
		}
		
		// Upload to media library
		$uploaded_file = wp_handle_upload( $uploaded_file, [ 'test_form' => false ] );
		
		if ( isset( $uploaded_file['error'] ) ) {
			return new WP_Error( 'upload_error', $uploaded_file['error'] );
		}
		
		// Read file contents
		$file_contents = $wp_filesystem->get_contents( $uploaded_file );
		
		if ( false === $file_contents ) {
			return new WP_Error( 'file_read_error', __( 'Error reading file contents.', 'discount-master-for-woocommerce' ) );
		}
		
		// Parse CSV
		$lines   = explode( PHP_EOL, $file_contents );
		$headers = str_getcsv( array_shift( $lines ) );
		
		foreach ( $lines as $line ) {
			if ( empty( trim( $line ) ) ) {
				continue;
			}
			
			$row = str_getcsv( $line );
			if ( count( $row ) !== count( $headers ) ) {
				continue;
			}
			
			$row       = array_combine( $headers, $row );
			$post_data = [
				'post_type'    => DMFWC::$DMFWC_PLUGIN_SLUG . '_discounts',
				'post_status'  => $row['post_status'] ?? 'publish',
				'post_title'   => $row['post_title'] ?? '',
				'post_content' => $row['post_content'] ?? '',
				'menu_order'   => $row['menu_order'] ?? 0,
			];
			
			$post_id = wp_insert_post( $post_data );
			
			if ( ! is_wp_error( $post_id ) ) {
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
				
				foreach ( $row as $meta_key => $meta_value ) {
					if ( ! in_array( $meta_key, $excludes ) ) {
						$meta_value = explode( '|', $meta_value );
					}
					
					update_post_meta( $post_id, $meta_key, $meta_value );
				}
			}
		}
		
		return [ 'success' => true, 'data' => [ 'message' => __( 'Discounts imported successfully.', 'discount-master-for-woocommerce' ) ] ];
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
		if ( empty( $discount_id ) ) {
			return new WP_Error( 'invalid_discount_id', __( 'Invalid discount ID.', 'discount-master-for-woocommerce' ) );
		}
		
		$discount = get_post( $discount_id );
		
		if ( empty( $discount ) ) {
			return new WP_Error( 'invalid_discount_id', __( 'Invalid discount ID.', 'discount-master-for-woocommerce' ) );
		}
		
		$discount_meta = DMFWC_Helper::get_discount_post_meta( $discount );
		
		$final_discount_meta = [];
		
		foreach ( $discount_meta as $meta_key => $meta_value ) {
			$final_discount_meta[ $meta_key ] = DMFWC_Helper::populate_discount_field_meta( $meta_key, $meta_value, $discount_meta );
		}
		
		$final_discount_meta['post_title']   = $discount->post_title;
		$final_discount_meta['post_content'] = $discount->post_content;
		
		return [ 'success' => true, 'data' => $final_discount_meta ];
	}
	
	/**
	 * Updates the menu order of the specified discounts.
	 *
	 * @param array $discount_ids A serialized or JSON string containing the IDs of the discounts to update.
	 *
	 * @return array|WP_Error Returns an array with a success message on successful update, or a WP_Error object
	 *                        if the provided discount IDs are empty or invalid.
	 */
	public function update_discounts_menu_order( array $discount_ids ) {
		if ( empty( $discount_ids ) ) {
			return new WP_Error( 'empty_discount_id', __( 'Please select discounts to update menu order.', 'discount-master-for-woocommerce' ) );
		}
		
		if ( ! is_array( $discount_ids ) ) {
			$discount_ids = [ $discount_ids ];
		}
		
		foreach ( $discount_ids as $key => $discount_id ) {
			wp_update_post( [
				'ID'         => $discount_id,
				'menu_order' => $key + 1,
			] );
		}
		
		return [ 'success' => true, 'data' => [ 'message' => __( 'Discounts menu order updated successfully.', 'discount-master-for-woocommerce' ) ] ];
	}
	
	/**
	 * Add "Go to page" input field to pagination links
	 *
	 * @param $r
	 * @param $args
	 *
	 * @return string
	 */
	public function paginate_links_output( $r, $args ): string {
		ob_start();
		?>
		<div class="row pagination-wrapper">
			<div class="col-xs-12">
				<div class="row">
					<?php
					if ( isset( $args['data']['found_posts'] ) && $args['data']['found_posts'] >= 10 && isset( $args['total'] ) && $args['total'] > 1 ) {
						$field_args = [
							'type'          => 'select',
							'class'         => 'posts-per-page',
							'wrapper_class' => 'col-sm-3 col-xs-12 posts-per-page-list',
							'label'         => __( '# Results', 'discount-master-for-woocommerce' ),
						];
						
						$field_args['options'] = [
							10 => 10,
							20 => 20,
						];
						
						if ( $args['data']['found_posts'] >= 50 ) {
							$field_args['options'][50] = 50;
						}
						
						if ( $args['data']['found_posts'] >= 100 ) {
							$field_args['options'][100] = 100;
						}
						
						if ( $args['data']['found_posts'] >= 200 ) {
							$field_args['options'][200] = 200;
						}
						
						$field_args['value'] = $args['data']['posts_per_page'];
						
						DMFWC_Admin::render_field( $field_args );
						?>
						<div class="col-sm-5 col-xs-12 pagination">
							<?php echo wp_kses( $r, wp_kses_allowed_html( 'post' ) ); ?>
						</div>
						<?php
						
						$field_args = [
							'type'          => 'text',
							'class'         => 'numeric-only',
							'wrapper_class' => 'col-sm-4 col-xs-12 end-xs go-to-page',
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
			</div>
		</div>
		<?php
		
		return ob_get_clean();
	}
	
	/**
	 * Load the content for the settings tab by including necessary panel files.
	 * @return void
	 */
	public function settings_tab_content() {
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/cross-subtotal.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/cross-total.php';
		include_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/panels/you-saved.php';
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
		if ( 'discount-master-for-woocommerce/dmfwc.php' === $plugin_file ) {
			$plugin_meta[1] = 'By <img src="' . plugins_url( 'img/icon-dmfwc.png', __FILE__ ) . '" class="dmfwc-icon" alt="" /> PrecisionWP'; // phpcs:ignore PluginCheck.CodeAnalysis.ImageFunctions.NonEnqueuedImage
			$plugin_meta[]  = '<a href="https://precisionwp.net/product/discount-master-for-woocommerce/" target="_blank" aria-label="' . esc_attr__( 'Upgrade to Pro', 'discount-master-for-woocommerce' ) . '">' . esc_attr__( 'Upgrade to Pro', 'discount-master-for-woocommerce' ) . '</a>';
		}
		
		return $plugin_meta;
	}
}