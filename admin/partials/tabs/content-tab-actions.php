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
                <h2><?php esc_html_e( 'Actions', 'discount-master-for-woocommerce' ); ?></h2>

                <p class="pwp-field-desc"><?php esc_html_e( 'Select the actions you want to make when the discount is applied.', 'discount-master-for-woocommerce' ); ?></p>
            </div>

            <div class="col-sm-3 col-xs-12 m-t-xs-20 start-xs end-sm">
                <div class="pwp-field-group">
                    <button type="button" class="pwp-btn pwp-btn-secondary repeater-add">
						<?php esc_html_e( 'Add action', 'discount-master-for-woocommerce' ); ?>
                        <svg class="dmfwc-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/><path d="M12 8v8"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </header>

    <article class="pwp-form-card-body">
		<?php
		do_action( 'dmfwc_before_actions_repeater' );
		?>

        <div class="row animated fadeInUp dmfwc-discount-limits">
			<?php
			$args = [
				'type'          => 'text',
				'name'          => 'discount_max_discount',
				'id'            => 'discount_max_discount',
				'wrapper_class' => 'col-sm-4 col-xs-12',
				'class'         => 'only-numeric',
				'label'         => __( 'Maximum discount', 'discount-master-for-woocommerce' ),
				'attributes'    => [
					'inputmode' => 'decimal',
				],
				'description'   => __( 'The most this rule may take off. On product actions it is the largest saving per item; on cart actions it is the largest saving on the whole cart. Leave empty for no limit.', 'discount-master-for-woocommerce' ),
				'value'         => '',
			];

			DMFWC_Admin::render_field( $args );

			$args = [
				'type'          => 'text',
				'name'          => 'discount_min_price',
				'id'            => 'discount_min_price',
				'wrapper_class' => 'col-sm-4 col-xs-12',
				'class'         => 'only-numeric',
				'label'         => __( 'Minimum price', 'discount-master-for-woocommerce' ),
				'attributes'    => [
					'inputmode' => 'decimal',
				],
				'description'   => __( 'The lowest price this rule may leave an item at. Applies to product actions only. Leave empty for no limit.', 'discount-master-for-woocommerce' ),
				'value'         => '',
			];

			DMFWC_Admin::render_field( $args );

			$args = [
				'type'          => 'text',
				'name'          => 'discount_max_units',
				'id'            => 'discount_max_units',
				'wrapper_class' => 'col-sm-4 col-xs-12',
				'class'         => 'only-numeric',
				'label'         => __( 'Max units discounted', 'discount-master-for-woocommerce' ),
				'attributes'    => [
					'inputmode' => 'numeric',
				],
				'description'   => __( 'How many units of each product in the cart get the discount. The rest stay at full price. Applies to percentage, fixed, set price and tiered product actions. Leave empty for no limit.', 'discount-master-for-woocommerce' ),
				'value'         => '',
			];

			DMFWC_Admin::render_field( $args );

			// Child of each row's Target field: the JS shows it while a row targets all products, categories or tags.
			$args = [
				'type'             => 'search',
				'name'             => 'discount_actions_exclude_products',
				'id'               => 'discount_actions_exclude_products',
				'wrapper_class'    => 'col-xs-12 flex flex-column dmfwc-exclude-products hide',
				'label'            => __( 'Except these products', 'discount-master-for-woocommerce' ),
				'attributes'       => [
					'data-callback' => 'search',
					'data-search'   => 'products',
					'data-delay'    => '500',
					'data-multiple' => 'true',
					'data-security' => wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_products' ),
				],
				'description'      => __( 'These products keep their normal price, even when an action targets all products, a category or a tag. Pick a variable product to leave out all its variations. Applies to every product action in this rule.', 'discount-master-for-woocommerce' ),
				'show_all_results' => true,
			];

			DMFWC_Admin::render_field( $args );
			?>
        </div>

        <div class="row dmfwc-repeater">
            <div class="col-xs-12">
                <div class="row reverse-xs animated fadeInUp dmfwc-repeater-template">
                    <div class="col-sm-11 col-xs-12 p-r-xs-0 p-l-xs-0">
                        <div class="row">
							<?php
							do_action( 'dmfwc_before_fields_actions' );
							
							$args = [
								'type'          => 'select',
								'name'          => 'discount_actions[]',
								'wrapper_class' => 'col-sm-6 col-xs-12',
								'class'         => 'repeater-static',
								'label'         => __( 'Discount action', 'discount-master-for-woocommerce' ),
								'options'       => [
									'product'  => [
										'label'   => __( 'Product', 'discount-master-for-woocommerce' ),
										'options' => [
											'product-percentage' => [
												'name' => __( 'Percentage off product price', 'discount-master-for-woocommerce' ),
											],
											'product-fixed'      => [
												'name' => __( 'Fixed amount off product price', 'discount-master-for-woocommerce' ),
											],
											'product-price'      => [
												'name' => __( 'Set product price to a fixed amount', 'discount-master-for-woocommerce' ),
											],
											'product-tiered'     => [
												'name'     => __( 'Product tiered discount', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'bundle-price'       => [
												'name'     => __( 'Bundle price (any N for a fixed price)', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'cart'     => [
										'label'   => __( 'Cart', 'discount-master-for-woocommerce' ),
										'options' => [
											'cart-percentage-subtotal' => [
												'name' => __( 'Percentage off cart subtotal', 'discount-master-for-woocommerce' ),
											],
											'cart-fixed-subtotal'      => [
												'name' => __( 'Fixed amount off cart subtotal', 'discount-master-for-woocommerce' ),
											],
											'cart-percentage-total'    => [
												'name' => __( 'Percentage off cart total', 'discount-master-for-woocommerce' ),
											],
											'cart-fixed-total'         => [
												'name' => __( 'Fixed amount off cart total', 'discount-master-for-woocommerce' ),
											],
										],
									],
									'bogo'     => [
										'label'   => __( 'Buy X Get Y', 'discount-master-for-woocommerce' ),
										'options' => [
											'bogo-percentage'       => [
												'name' => __( 'Buy X get 1 at % off (BOGO)', 'discount-master-for-woocommerce' ),
											],
											'bogo-tiered'           => [
												'name'     => __( 'Tiered: Buy X get 1 at % or fixed amount off (BOGO)', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'bogo-free'             => [
												'name'     => __( 'Buy X get 1 free (BOGO)', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'bogo-cross-percentage' => [
												'name'     => __( 'Buy X get Y at % off (mix and match)', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'shipping' => [
										'label'   => __( 'Shipping', 'discount-master-for-woocommerce' ),
										'options' => [
											'free-shipping'       => [
												'name' => __( 'Free shipping', 'discount-master-for-woocommerce' ),
											],
											'shipping-flat'       => [
												'name' => __( 'Flat shipping rate', 'discount-master-for-woocommerce' ),
											],
											'shipping-percentage' => [
												'name'     => __( 'Percentage off shipping cost', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
											'shipping-fixed'      => [
												'name'     => __( 'Fixed amount off shipping cost', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'coupons'  => [
										'label'   => __( 'Coupons', 'discount-master-for-woocommerce' ),
										'options' => [
											'apply-coupon' => [
												'name'     => __( 'Apply coupon(s)', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
									'gifts'    => [
										'label'   => __( 'Free gift(s)', 'discount-master-for-woocommerce' ),
										'options' => [
											'free-gifts' => [
												'name'     => __( 'Give free gift(s)', 'discount-master-for-woocommerce' ),
												'disabled' => true,
											],
										],
									],
								],
								'description'   => __( 'Select the action to apply', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'text',
								'name'          => 'discount_actions_amount[]',
								'wrapper_class' => 'col-sm-6 col-xs-12',
								'class'         => 'only-numeric repeater-static',
								'label'         => __( 'Discount amount', 'discount-master-for-woocommerce' ),
								'value'         => $post_meta[ DMFWC::$DMFWC_PLUGIN_SLUG . '_discount_amount' ][0] ?? '',
								'attributes'    => [
									'inputmode' => 'decimal',
								],
								'description'   => __( 'Enter the discount amount', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'text',
								'name'          => 'discount_actions_bogo_quantity[]',
								'wrapper_class' => 'col-sm-6 col-xs-12 hide',
								'class'         => 'only-numeric repeater-static',
								'label'         => __( 'Buy quantity', 'discount-master-for-woocommerce' ),
								'attributes'    => [
									'inputmode' => 'numeric',
								],
								'description'   => __( 'Number of items the customer must buy to trigger the BOGO discount.', 'discount-master-for-woocommerce' ),
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'               => 'search',
								'name'               => 'discount_actions_shipping_methods[]',
								'wrapper_class'      => 'col-xs-12 flex flex-column hide',
								'label'              => __( 'Shipping methods', 'discount-master-for-woocommerce' ),
								'attributes'         => [
									'data-callback' => 'search',
									'data-search'   => 'shipping_methods',
									'data-delay'    => '500',
									'data-multiple' => 'true',
									'data-security' => wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_shipping_methods' ),
								],
								'tooltip'            => [
									'placement' => 'label',
									'content'   => 'Format: [(Shipping zone id) Shipping zone title] (Shipping method id) Shipping method title',
								],
								'description'        => __( 'Apply discount to any of the selected shipping methods.', 'discount-master-for-woocommerce' ),
								'show_all_results'   => true,
							];

							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'select',
								'name'          => 'discount_actions_target_type[]',
								'wrapper_class' => 'col-sm-6 col-xs-12 hide',
								'label'         => __( 'Target', 'discount-master-for-woocommerce' ),
								'options'       => [
									DMFWC_Abstract_Action::TARGET_ALL        => __( 'All products', 'discount-master-for-woocommerce' ),
									DMFWC_Abstract_Action::TARGET_PRODUCTS   => __( 'Specific products', 'discount-master-for-woocommerce' ),
									DMFWC_Abstract_Action::TARGET_CATEGORIES => __( 'Product categories', 'discount-master-for-woocommerce' ),
									DMFWC_Abstract_Action::TARGET_TAGS       => __( 'Product tags', 'discount-master-for-woocommerce' ),
								],
								'value'         => DMFWC_Abstract_Action::TARGET_PRODUCTS,
								'description'   => __( 'What this action discounts. Categories and tags cover every product in them, including ones added later.', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'               => 'search',
								'name'               => 'discount_actions_product_categories[]',
								'wrapper_class'      => 'col-xs-12 flex flex-column hide',
								'label'              => __( 'Product categories', 'discount-master-for-woocommerce' ),
								'attributes'         => [
									'data-callback' => 'search',
									'data-search'   => 'product_cat',
									'data-delay'    => '500',
									'data-multiple' => 'true',
									'data-security' => wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_product_cat' ),
								],
								'description'        => __( 'Apply discount to any product in the selected categories.', 'discount-master-for-woocommerce' ),
								'show_all_results'   => true,
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'               => 'search',
								'name'               => 'discount_actions_product_tags[]',
								'wrapper_class'      => 'col-xs-12 flex flex-column hide',
								'label'              => __( 'Product tags', 'discount-master-for-woocommerce' ),
								'attributes'         => [
									'data-callback' => 'search',
									'data-search'   => 'product_tag',
									'data-delay'    => '500',
									'data-multiple' => 'true',
									'data-security' => wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_product_tag' ),
								],
								'description'        => __( 'Apply discount to any product carrying the selected tags.', 'discount-master-for-woocommerce' ),
								'show_all_results'   => true,
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'               => 'search',
								'name'               => 'discount_actions_products[]',
								'wrapper_class'      => 'col-xs-12 flex flex-column hide',
								'label'              => __( 'Products', 'discount-master-for-woocommerce' ),
								'attributes'         => [
									'data-callback' => 'search',
									'data-search'   => 'products',
									'data-delay'    => '500',
									'data-multiple' => 'true',
									'data-security' => wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_products' ),
								],
								'description'        => __( 'Apply discount to any of the selected products.', 'discount-master-for-woocommerce' ),
								'show_all_results'   => true,
								'select_all_results' => true,
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'          => 'select',
								'name'          => 'discount_actions_tier_count[]',
								'wrapper_class' => 'col-sm-6 col-xs-12 hide',
								'label'         => __( 'Count quantities', 'discount-master-for-woocommerce' ),
								'options'       => [
									DMFWC_Action_Product_Tiered::COUNT_LINE     => __( 'Each cart item on its own', 'discount-master-for-woocommerce' ),
									DMFWC_Action_Product_Tiered::COUNT_PRODUCT  => __( 'All variations of a product together', 'discount-master-for-woocommerce' ),
									DMFWC_Action_Product_Tiered::COUNT_TARGETED => __( 'Everything this action covers together (mix and match)', 'discount-master-for-woocommerce' ),
								],
								'value'         => DMFWC_Action_Product_Tiered::COUNT_LINE,
								'description'   => __( 'Which quantity picks the tier. With mix and match, 2 shirts and 3 hats in the cart count as 5.', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );

							$args = [
								'type'          => 'select',
								'name'          => 'discount_actions_bundle_units[]',
								'wrapper_class' => 'col-sm-6 col-xs-12 hide',
								'label'         => __( 'Units in a bundle', 'discount-master-for-woocommerce' ),
								'options'       => [
									DMFWC_Action_Bundle_Price::UNITS_CHEAPEST  => __( 'The cheapest units', 'discount-master-for-woocommerce' ),
									DMFWC_Action_Bundle_Price::UNITS_EXPENSIVE => __( 'The most expensive units', 'discount-master-for-woocommerce' ),
								],
								'value'         => DMFWC_Action_Bundle_Price::UNITS_CHEAPEST,
								'description'   => __( 'Which units go into a bundle when the products cost different amounts. The cheapest is safer for the shop, the most expensive gives a bigger saving.', 'discount-master-for-woocommerce' ),
							];

							DMFWC_Admin::render_field( $args );
							?>

							<!-- Tiered discount nested repeater -->
							<div class="pwp-field-group dmfwc-tiers col-xs-12 hide">
								<span class="pwp-field-label"><?php esc_html_e( 'Pricing Tiers', 'discount-master-for-woocommerce' ); ?></span>

								<p class="pwp-field-desc">
									<?php esc_html_e( 'Add multiple quantity breakpoints. Each tier applies when the quantity meets the minimum. Example: Tier 1: Min Qty 1, 10% off | Tier 2: Min Qty 5, 20% off.', 'discount-master-for-woocommerce' ); ?>
								</p>

								<div class="dmfwc-tier-head" aria-hidden="true">
									<span class="dmfwc-tier-head-index"></span>
									<span><?php esc_html_e( 'Min Qty', 'discount-master-for-woocommerce' ); ?></span>
									<span><?php esc_html_e( 'Type', 'discount-master-for-woocommerce' ); ?></span>
									<span><?php esc_html_e( 'Amount', 'discount-master-for-woocommerce' ); ?></span>
									<span class="dmfwc-tier-head-action"></span>
								</div>

								<div class="dmfwc-tiers-repeater">
									<!-- Template row (hidden, cloned by JS) -->
									<div class="dmfwc-tier-row dmfwc-tier-template">
										<div class="dmfwc-tier-fields">
											<span class="dmfwc-tier-index" aria-hidden="true"></span>
											<input type="number"
												name="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG ); ?>_discount_actions_tier_min_qty[][]"
												placeholder="<?php esc_attr_e( 'Min Qty', 'discount-master-for-woocommerce' ); ?>"
												min="1"
												class="pwp-field-input dmfwc-tier-min-qty"
												aria-label="<?php esc_attr_e( 'Tier minimum quantity', 'discount-master-for-woocommerce' ); ?>" />
											<select name="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG ); ?>_discount_actions_tier_type[][]"
												class="pwp-field-select dmfwc-tier-type"
												aria-label="<?php esc_attr_e( 'Tier discount type', 'discount-master-for-woocommerce' ); ?>">
												<option value="percentage"><?php esc_html_e( '%', 'discount-master-for-woocommerce' ); ?></option>
												<option value="fixed"><?php esc_html_e( 'Fixed', 'discount-master-for-woocommerce' ); ?></option>
											</select>
											<input type="number"
												name="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG ); ?>_discount_actions_tier_amount[][]"
												placeholder="<?php esc_attr_e( 'Amount', 'discount-master-for-woocommerce' ); ?>"
												step="0.01"
												min="0"
												class="pwp-field-input dmfwc-tier-amount"
												aria-label="<?php esc_attr_e( 'Tier discount amount', 'discount-master-for-woocommerce' ); ?>" />
											<button type="button"
												class="dmfwc-tier-remove pwp-btn pwp-btn-sm pwp-btn-secondary"
												aria-label="<?php esc_attr_e( 'Remove tier', 'discount-master-for-woocommerce' ); ?>">
												<svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
											</button>
										</div>
									</div>
								</div>

								<div class="dmfwc-tier-foot">
									<button type="button" class="dmfwc-tier-add pwp-btn pwp-btn-sm pwp-btn-primary">
										<?php esc_html_e( '+ Add Tier', 'discount-master-for-woocommerce' ); ?>
									</button>
								</div>
							</div>

							<!-- Tiered BOGO nested repeater -->
							<div class="pwp-field-group dmfwc-bogo-tiers col-xs-12 hide">
								<span class="pwp-field-label"><?php esc_html_e( 'BOGO Tiers', 'discount-master-for-woocommerce' ); ?></span>

								<p class="pwp-field-desc">
									<?php esc_html_e( 'Add escalating tiers, e.g. Buy 2 get 1 at 10% off, Buy 3 get 1 at 20% off. Each tier can take a percentage or a fixed amount off, so "Buy 3 get 1 at 5 off" works too. The highest tier the cart qualifies for is applied, and the top tier acts as "or more".', 'discount-master-for-woocommerce' ); ?>
								</p>

								<div class="dmfwc-bogo-tiers-repeater">
									<!-- Template row (hidden, cloned by JS) -->
									<div class="dmfwc-bogo-tier-row dmfwc-bogo-tier-template">
										<div class="dmfwc-bogo-tier-fields">
											<span class="dmfwc-tier-index" aria-hidden="true"></span>
											<span class="dmfwc-bogo-tier-prefix"><?php esc_html_e( 'Buy', 'discount-master-for-woocommerce' ); ?></span>
											<input type="number"
												name="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG ); ?>_discount_actions_bogo_tier_qty[][]"
												placeholder="<?php esc_attr_e( 'Qty', 'discount-master-for-woocommerce' ); ?>"
												min="1"
												class="pwp-field-input dmfwc-bogo-tier-qty"
												aria-label="<?php esc_attr_e( 'Tier buy quantity', 'discount-master-for-woocommerce' ); ?>" />
											<span class="dmfwc-bogo-tier-mid"><?php esc_html_e( 'get 1 at', 'discount-master-for-woocommerce' ); ?></span>
											<select name="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG ); ?>_discount_actions_bogo_tier_type[][]"
												class="pwp-field-select dmfwc-bogo-tier-type"
												aria-label="<?php esc_attr_e( 'Tier discount type', 'discount-master-for-woocommerce' ); ?>">
												<option value="percentage"><?php esc_html_e( '%', 'discount-master-for-woocommerce' ); ?></option>
												<option value="fixed"><?php esc_html_e( 'Fixed', 'discount-master-for-woocommerce' ); ?></option>
											</select>
											<input type="number"
												name="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG ); ?>_discount_actions_bogo_tier_amount[][]"
												placeholder="<?php esc_attr_e( 'Amount', 'discount-master-for-woocommerce' ); ?>"
												step="0.01"
												min="0"
												max="100"
												class="pwp-field-input dmfwc-bogo-tier-amount"
												aria-label="<?php esc_attr_e( 'Tier discount amount', 'discount-master-for-woocommerce' ); ?>" />
											<span class="dmfwc-bogo-tier-suffix"><?php esc_html_e( '% off', 'discount-master-for-woocommerce' ); ?></span>
											<button type="button"
												class="dmfwc-bogo-tier-remove pwp-btn pwp-btn-sm pwp-btn-secondary"
												aria-label="<?php esc_attr_e( 'Remove tier', 'discount-master-for-woocommerce' ); ?>">
												<svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
											</button>
										</div>
									</div>
								</div>

								<div class="dmfwc-tier-foot">
									<button type="button" class="dmfwc-bogo-tier-add pwp-btn pwp-btn-sm pwp-btn-primary">
										<?php esc_html_e( '+ Add Tier', 'discount-master-for-woocommerce' ); ?>
									</button>
								</div>
							</div>

							<?php
							do_action( 'dmfwc_after_fields_actions' );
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

                <div class="dmfwc-repeater-items" id="items"></div>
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