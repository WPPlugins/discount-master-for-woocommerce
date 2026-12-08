<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.
?>
<section class="pwp-form-card">
	<header class="pwp-form-card-head">
		<div class="row end-xs bottom-xs animated fadeInUp">
			<div class="col-sm-9 col-xs-12 start-xs">
				<h2><?php esc_html_e( 'Conditions', 'discount-master-for-woocommerce' ); ?></h2>
				
				<p class="pwp-field-desc"><?php esc_html_e( 'Select conditions. If all conditions are passed the the discount action(s) will apply.', 'discount-master-for-woocommerce' ); ?></p>
			</div>
			
			<div class="col-sm-3 col-xs-12 m-t-xs-20 start-xs end-sm">
				<div class="pwp-field-group">
					<button type="button" class="pwp-btn pwp-btn-secondary repeater-add">
						<?php esc_html_e( 'Add Condition', 'discount-master-for-woocommerce' ); ?>
						<svg class="dmfwc-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/><path d="M12 8v8"/></svg>
					</button>
				</div>
			</div>
		</div>
	</header>
	
	<article class="pwp-form-card-body">
		<div class="row pwp-mb-5 animated fadeInUp">
			<div class="col-xs-12 col-sm-5">
				<?php
				$args = [
					'type'        => 'select',
					'name'        => 'discount_conditions_logic',
					'label'       => __( 'Conditions logic', 'discount-master-for-woocommerce' ),
					'options'     => [
						'and' => __( 'All conditions must match (AND)', 'discount-master-for-woocommerce' ),
						'or'  => __( 'Any condition must match (OR)', 'discount-master-for-woocommerce' ),
					],
					'description' => __( 'Choose whether all or any one of the conditions must be met.', 'discount-master-for-woocommerce' ),
				];

				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</div>

		<div class="row dmfwc-repeater">
			<div class="col-xs-12">
				<div class="row reverse-xs animated fadeInUp dmfwc-repeater-template">
					<div class="col-sm-11 col-xs-12 p-r-xs-0 p-l-xs-0">
						<div class="row">
							<?php
							do_action( 'dmfwc_before_fields_conditions' );
							
							$args = [
								'type'          => 'select',
								'name'          => 'discount_conditions[]',
								'wrapper_class' => 'col-lg-3 col-xs-12',
								'label'         => __( 'Select a condition', 'discount-master-for-woocommerce' ),
								'options'       => [
									'products'         => [
										'label'   => __( 'Products', 'discount-master-for-woocommerce' ),
										'options' => [
											'products'          => [
												'name' => __( 'Select products', 'discount-master-for-woocommerce' ),
											],
											'product-category'  => [
												'name' => __( 'Product categories', 'discount-master-for-woocommerce' ),
											],
											'product-tag'       => [
												'name' => __( 'Product tags', 'discount-master-for-woocommerce' ),
											],
											'product-attribute' => [
												'name'     => __( 'Product attributes', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'product-taxonomy'  => [
												'name'     => __( 'Product taxonomy', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'product-meta'      => [
												'name'     => __( 'Product meta', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'cart'             => [
										'label'   => __( 'Cart', 'discount-master-for-woocommerce' ),
										'options' => [
											'cart-subtotal'       => [
												'name' => __( 'Cart subtotal', 'discount-master-for-woocommerce' ),
											],
											'cart-total'          => [
												'name' => __( 'Cart total', 'discount-master-for-woocommerce' ),
											],
											'cart-quantity'       => [
												'name' => __( 'Cart item quantity', 'discount-master-for-woocommerce' ),
											],
											'cart-distinct-items' => [
												'name' => __( 'Number of distinct products in cart', 'discount-master-for-woocommerce' ),
											],
										],
									],
									'url'              => [
										'label'   => __( 'URL & traffic source', 'discount-master-for-woocommerce' ),
										'options' => [
											'url-query-param' => [
												'name' => __( 'Campaign parameter (utm_source, gclid, ...)', 'discount-master-for-woocommerce' ),
											],
											'url-landing'     => [
												'name' => __( 'Landing page URL', 'discount-master-for-woocommerce' ),
											],
											'url-visited'     => [
												'name' => __( 'Visited a page', 'discount-master-for-woocommerce' ),
											],
											'url-referrer'    => [
												'name' => __( 'Referring site', 'discount-master-for-woocommerce' ),
											],
										],
									],
									'Users'            => [
										'label'   => __( 'Users', 'discount-master-for-woocommerce' ),
										'options' => [
											'users'          => [
												'name'     => __( 'Select users', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'user-roles'     => [
												'name'     => __( 'User roles', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'user-logged-in' => [
												'name' => __( 'User login status', 'discount-master-for-woocommerce' ),
											],
											'user-email'     => [
												'name'     => __( 'User email', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'user-meta'      => [
												'name'     => __( 'User meta', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'customers'        => [
										'label'   => __( 'Customers', 'discount-master-for-woocommerce' ),
										'options' => [
											'total-orders-made'  => [
												'name'     => __( 'Total orders made', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'total-spent'        => [
												'name'     => __( 'Total spent', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'first-purchase'     => [
												'name'     => __( 'First purchase', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'purchased-products' => [
												'name'     => __( 'Purchased products', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'reviewed-products'  => [
												'name'     => __( 'Reviewed products', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'num-of-reviews'     => [
												'name'     => __( 'Number of reviews', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'coupons'          => [
										'label'   => __( 'Coupons', 'discount-master-for-woocommerce' ),
										'options' => [
											'coupon-applied'     => [
												'name'     => __( 'Coupon applied in cart', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'coupon-not-applied' => [
												'name'     => __( 'Coupon not applied in cart', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'payment_gateways' => [
										'label'   => __( 'Payment gateways', 'discount-master-for-woocommerce' ),
										'options' => [
											'payment-gateways' => [
												'name'     => __( 'Payment gateway(s) selected', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'shipping_methods' => [
										'label'   => __( 'Shipping methods', 'discount-master-for-woocommerce' ),
										'options' => [
											'shipping-methods' => [
												'name'     => __( 'Shipping method(s) selected', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'shipping_zones'   => [
										'label'   => __( 'Shipping zones', 'discount-master-for-woocommerce' ),
										'options' => [
											'shipping-zones' => [
												'name'     => __( 'Shipping zone(s) matched', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'date_time'        => [
										'label'   => __( 'Date and time', 'discount-master-for-woocommerce' ),
										'options' => [
											'day-of-week' => [
												'name'     => __( 'Day of the week', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'time-of-day' => [
												'name'     => __( 'Time of day', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
								],
								'description'   => __( 'Select a condition to apply the discount', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'select',
								'name'          => 'discount_conditions_include_exclude[]',
								'wrapper_class' => 'col-lg-2 col-xs-12 hide',
								'label'         => __( 'Include or exclude', 'discount-master-for-woocommerce' ),
								'options'       => [
									'include' => __( 'Include', 'discount-master-for-woocommerce' ),
									'exclude' => __( 'Exclude', 'discount-master-for-woocommerce' ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
								],
								'value'         => 'include',
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'          => 'select',
								'name'          => 'discount_conditions_match_mode[]',
								'wrapper_class' => 'col-lg-2 col-xs-12 hide',
								'label'         => __( 'Match', 'discount-master-for-woocommerce' ),
								'options'       => [
									'any' => __( 'Any of these', 'discount-master-for-woocommerce' ),
									'all' => __( 'All of these', 'discount-master-for-woocommerce' ),
								],
								'value'         => 'any',
								'description'   => __( 'Whether one of the items you pick is enough on its own, or every one of them is needed.', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'          => 'select',
								'name'          => 'discount_conditions_user_login_status[]',
								'wrapper_class' => 'col-lg-7 col-xs-12 hide',
								'label'         => __( 'Login status', 'discount-master-for-woocommerce' ),
								'options'       => [
									'logged-in' => __( 'Logged in', 'discount-master-for-woocommerce' ),
									'guest'     => __( 'Guest (logged out)', 'discount-master-for-woocommerce' ),
								],
								'value'         => 'logged-in',
								'description'   => __( 'The login state the customer must be in. Combined with the include or exclude choice on the left.', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'             => 'search',
								'name'             => 'discount_conditions_products[]',
								'wrapper_class'    => 'col-lg-5 col-xs-12 flex flex-column hide',
								'label'            => __( 'Products', 'discount-master-for-woocommerce' ),
								'attributes'       => [
									'data-callback' => 'search',
									'data-search'   => 'products',
									'data-delay'    => '500',
									'data-multiple' => 'true',
									'data-security' => wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_products' ),
								],
								'description'      => __( 'Select products to check if they are in cart or not before applying the discount.', 'discount-master-for-woocommerce' ),
								'show_all_results' => true,
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'             => 'search',
								'name'             => 'discount_conditions_product_categories[]',
								'wrapper_class'    => 'col-lg-5 col-xs-12 flex flex-column hide',
								'label'            => __( 'Product categories', 'discount-master-for-woocommerce' ),
								'attributes'       => [
									'data-callback' => 'search',
									'data-search'   => 'product_cat',
									'data-delay'    => '500',
									'data-multiple' => 'true',
									'data-security' => wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_product_cat' ),
								],
								'description'      => __( 'Search for products that have these categories', 'discount-master-for-woocommerce' ),
								'show_all_results' => true,
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'             => 'search',
								'name'             => 'discount_conditions_product_tags[]',
								'wrapper_class'    => 'col-lg-5 col-xs-12 flex flex-column hide',
								'label'            => __( 'Product tags', 'discount-master-for-woocommerce' ),
								'attributes'       => [
									'data-callback' => 'search',
									'data-search'   => 'product_tag',
									'data-delay'    => '500',
									'data-multiple' => 'true',
									'data-security' => wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_product_tag' ),
								],
								'description'      => __( 'Search for products that have these tags', 'discount-master-for-woocommerce' ),
								'show_all_results' => true,
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'select',
								'name'          => 'discount_conditions_cart_subtotal_operator[]',
								'wrapper_class' => 'col-lg-2 col-xs-12 hide',
								'label'         => __( 'Compare', 'discount-master-for-woocommerce' ),
								'options'       => DMFWC_Helper::get_operator_options( 'numeric' ),
								'description'   => __( 'The comparison operator to use', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'text',
								'name'          => 'discount_conditions_cart_subtotal_value[]',
								'class'         => 'numeric-only',
								'wrapper_class' => 'col-lg-7 col-xs-12 hide',
								'label'         => __( 'Cart subtotal value', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'select',
								'name'          => 'discount_conditions_cart_total_operator[]',
								'wrapper_class' => 'col-lg-2 col-xs-12 hide',
								'label'         => __( 'Compare', 'discount-master-for-woocommerce' ),
								'options'       => DMFWC_Helper::get_operator_options( 'numeric' ),
								'description'   => __( 'The comparison operator to use', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'text',
								'name'          => 'discount_conditions_cart_total_value[]',
								'class'         => 'numeric-only',
								'wrapper_class' => 'col-lg-7 col-xs-12 hide',
								'label'         => __( 'Cart total value', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'select',
								'name'          => 'discount_conditions_cart_quantity_operator[]',
								'wrapper_class' => 'col-lg-2 col-xs-12 hide',
								'label'         => __( 'Compare', 'discount-master-for-woocommerce' ),
								'options'       => DMFWC_Helper::get_operator_options( 'numeric' ),
								'description'   => __( 'The comparison operator to use', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'          => 'text',
								'name'          => 'discount_conditions_cart_quantity_value[]',
								'class'         => 'numeric-only',
								'wrapper_class' => 'col-lg-7 col-xs-12 hide',
								'label'         => __( 'Quantity value', 'discount-master-for-woocommerce' ),
								'description'   => __( 'Total number of items in the cart.', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'          => 'select',
								'name'          => 'discount_conditions_cart_distinct_items_operator[]',
								'wrapper_class' => 'col-lg-2 col-xs-12 hide',
								'label'         => __( 'Compare', 'discount-master-for-woocommerce' ),
								'options'       => DMFWC_Helper::get_operator_options( 'numeric' ),
								'description'   => __( 'The comparison operator to use', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'          => 'text',
								'name'          => 'discount_conditions_cart_distinct_items_value[]',
								'class'         => 'numeric-only',
								'wrapper_class' => 'col-lg-7 col-xs-12 hide',
								'label'         => __( 'Distinct products value', 'discount-master-for-woocommerce' ),
								'description'   => __( 'Number of unique products (different product IDs) in the cart.', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'          => 'text',
								'name'          => 'discount_conditions_url_param[]',
								'wrapper_class' => 'col-lg-3 col-xs-12 hide',
								'label'         => __( 'Parameter name', 'discount-master-for-woocommerce' ),
								'placeholder'   => 'utm_source',
								'description'   => __( 'The query parameter to look at, without the question mark. For example utm_source, utm_campaign or gclid.', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'          => 'select',
								'name'          => 'discount_conditions_url_operator[]',
								'wrapper_class' => 'col-lg-2 col-xs-12 hide',
								'label'         => __( 'Compare', 'discount-master-for-woocommerce' ),
								'options'       => DMFWC_Helper::get_operator_options( 'string' ),
								'description'   => __( 'The comparison operator to use', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'          => 'text',
								'name'          => 'discount_conditions_url_value[]',
								'wrapper_class' => 'col-lg-7 col-xs-12 hide',
								'label'         => __( 'Value to match', 'discount-master-for-woocommerce' ),
								'description'   => __( 'Matching is case-insensitive. Landing page and visited page values are site paths that begin with a slash and include the query string, for example /product/shirt-green/?utm_campaign=summer - paste a full URL and it is reduced to a path when you save. Referring site values are full URLs. Because the query string is part of the value, prefer Starts with over Is exactly when visitors may arrive with campaign parameters attached. This is a marketing attribution signal recorded in the visitor\'s browser, not a security control - a shopper who knows the value can reproduce it. Note that the negative operators also match visitors with no recorded visit at all.', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );

							do_action( 'dmfwc_after_fields_conditions' );
							?>
						</div>
					</div>
					
					<div class="col-sm-1 col-xs-12 p-r-xs-0 p-l-xs-0">
						<div class="pwp-action-group flex-direction-column">
							<button type="button" class="pwp-btn pwp-btn-primary pwp-btn-sm repeater-remove">
								<svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
							</button>
							
							<button type="button" class="pwp-btn pwp-btn-secondary pwp-btn-sm repeater-clone">
								<svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
							</button>
							
							<button type="button" class="pwp-btn pwp-btn-secondary pwp-btn-sm repeater-move">
								<svg class="dmfwc-icon dmfwc-icon-grip" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="9" cy="12" r="1"/><circle cx="9" cy="5" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="19" r="1"/></svg>
							</button>
						</div>
					</div>
				</div>
				
				<div class="dmfwc-repeater-items"></div>
			</div>
		</div>
	</article>
	
	<footer class="pwp-form-card-foot">
		<div class="row animated fadeInUp">
			<div class="col-xs-12 end-xs">
				<div class="pwp-field-group">
					<div class="pwp-action-group">
						<button class="pwp-btn pwp-btn-secondary btn-prev">
							<?php esc_html_e( 'Previous', 'discount-master-for-woocommerce' ); ?>
						</button>
						
						<button class="pwp-btn pwp-btn-secondary btn-next">
							<?php esc_html_e( 'Next', 'discount-master-for-woocommerce' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
	</footer>
</section>

<section class="pwp-form-card dmfwc-rule-tester" data-preview_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_preview_discount_conditions' ) ); ?>">
	<header class="pwp-form-card-head">
		<div class="row animated fadeInUp">
			<div class="col-xs-12">
				<h2><?php esc_html_e( 'Test this rule', 'discount-master-for-woocommerce' ); ?></h2>

				<p class="pwp-field-desc"><?php esc_html_e( 'Pick a product and see which conditions it passes, without saving first. The product is checked as if it were the only item in the cart.', 'discount-master-for-woocommerce' ); ?></p>
			</div>
		</div>
	</header>

	<article class="pwp-form-card-body">
		<div class="row animated fadeInUp">
			<div class="col-lg-5 col-xs-12">
				<div class="pwp-field-group flex flex-column">
					<input type="hidden" class="dmfwc-tester-product" />

					<label class="pwp-field-label">
						<?php esc_html_e( 'Product', 'discount-master-for-woocommerce' ); ?>
						<span class="show-all-results pwp-badge pwp-badge-success"><?php esc_html_e( 'Show all', 'discount-master-for-woocommerce' ); ?></span>
					</label>

					<input type="search" data-callback="search" data-search="products" data-delay="500" data-multiple="false" data-security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_products' ) ); ?>" />

					<div class="search-results"></div>

					<ul class="selected-values"></ul>
				</div>
			</div>

			<div class="col-lg-3 col-xs-12">
				<div class="pwp-field-group">
					<button type="button" class="pwp-btn pwp-btn-secondary dmfwc-tester-run">
						<?php esc_html_e( 'Run test', 'discount-master-for-woocommerce' ); ?>
					</button>
				</div>
			</div>
		</div>

		<div class="row animated fadeInUp">
			<div class="col-xs-12">
				<div class="dmfwc-tester-results" aria-live="polite"></div>
			</div>
		</div>
	</article>
</section>