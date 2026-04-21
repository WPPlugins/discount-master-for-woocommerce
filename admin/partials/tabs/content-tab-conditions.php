<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.
?>
<section class="panel">
	<header class="panel-header">
		<div class="row end-xs bottom-xs animated fadeInUp">
			<div class="col-sm-9 col-xs-12 start-xs">
				<h2><?php esc_html_e( 'Conditions', 'discount-master-for-woocommerce' ); ?></h2>
				
				<p class="description"><?php esc_html_e( 'Select conditions. If all conditions are passed the the discount action(s) will apply.', 'discount-master-for-woocommerce' ); ?></p>
			</div>
			
			<div class="col-sm-3 col-xs-12 m-t-xs-20 start-xs end-sm">
				<div class="form-group">
					<button type="button" class="btn btn-primary repeater-add">
						<?php esc_html_e( 'Add Condition', 'discount-master-for-woocommerce' ); ?>
						<span class="dashicons dashicons-plus-alt"></span>
					</button>
				</div>
			</div>
		</div>
	</header>
	
	<article class="panel-content">
		<div class="row m-b-20 animated fadeInUp">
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
									'Users'            => [
										'label'   => __( 'Users', 'discount-master-for-woocommerce' ),
										'options' => [
											'users'             => [
												'name'     => __( 'Select users', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'user-roles'        => [
												'name'     => __( 'User roles', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'user-logged-in'    => [
												'name' => __( 'User login status', 'discount-master-for-woocommerce' ),
											],
											'user-not-loggedin' => [
												'name'     => __( 'User not logged in', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'user-email'        => [
												'name'     => __( 'User email', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'user-meta'         => [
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
									/*'shipping_zones'   => [
										'label'   => __( 'Shipping zones', 'discount-master-for-woocommerce' ),
										'options' => [
											'shipping-zones' => [
												'name'     => __( 'Shipping zone(s) selected', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],*/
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
								'type'             => 'search',
								'name'             => 'discount_conditions_products[]',
								'wrapper_class'    => 'col-lg-7 col-xs-12 hide',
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
								'wrapper_class'    => 'col-lg-7 col-xs-12 hide',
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
								'wrapper_class'    => 'col-lg-7 col-xs-12 hide',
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

							do_action( 'dmfwc_after_fields_conditions' );
							?>
						</div>
					</div>
					
					<div class="col-sm-1 col-xs-12 p-r-xs-0 p-l-xs-0">
						<div class="btn-group flex-direction-column">
							<button type="button" class="btn btn-primary btn-small repeater-remove">
								<span class="dashicons dashicons-no-alt"></span>
							</button>
							
							<button type="button" class="btn btn-secondary btn-small repeater-clone">
								<span class="dashicons dashicons-admin-page"></span>
							</button>
							
							<button type="button" class="btn btn-secondary btn-small repeater-move">
								<span class="dashicons dashicons-move"></span>
							</button>
						</div>
					</div>
				</div>
				
				<div class="dmfwc-repeater-items"></div>
			</div>
		</div>
	</article>
	
	<footer class="panel-footer">
		<div class="row animated fadeInUp">
			<div class="col-xs-12 end-xs">
				<div class="form-group">
					<div class="btn-group">
						<button class="btn btn-secondary btn-prev">
							<?php esc_html_e( 'Previous', 'discount-master-for-woocommerce' ); ?>
						</button>
						
						<button class="btn btn-primary btn-next">
							<?php esc_html_e( 'Next', 'discount-master-for-woocommerce' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
	</footer>
</section>