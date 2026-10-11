<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-header.php';


$is_pro_active = is_plugin_active( 'discount-master-for-woocommerce-pro/dmfwc-pro.php' );

$feature_tables = [
	[
		'title'    => __( 'Discount Actions', 'discount-master-for-woocommerce' ),
		'features' => [
			[ __( 'Percentage off product price', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Fixed amount off product price', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Percentage / fixed amount off cart subtotal', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Percentage / fixed amount off cart total', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Buy X get 1 at % off (BOGO)', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Free shipping', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Product tiered discount', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Tiered: Buy X get 1 at % or fixed amount off (BOGO)', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Buy X get 1 free (BOGO)', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Buy X get Y at % off (mix and match)', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Percentage / fixed amount off shipping cost', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Apply coupon(s) automatically', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Give free gift(s)', 'discount-master-for-woocommerce' ), false ],
		],
	],
	[
		'title'    => __( 'Targeting & Conditions', 'discount-master-for-woocommerce' ),
		'features' => [
			[ __( 'Schedule (start / end date)', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Products, categories and tags', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Cart subtotal, total and item quantity', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Number of distinct products in cart', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Campaign parameter (utm_source, gclid, ...)', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Landing page, visited page and referring site', 'discount-master-for-woocommerce' ), true ],
			[ __( 'User login status', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Product attributes', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Product taxonomy and product meta', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Specific users and user roles', 'discount-master-for-woocommerce' ), false ],
			[ __( 'User email and user meta', 'discount-master-for-woocommerce' ), false ],
			[ __( 'First purchase', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Total orders made and total spent', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Purchased products', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Reviewed products and number of reviews', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Coupon applied / not applied in cart', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Payment gateway(s) selected', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Shipping method(s) and shipping zone(s)', 'discount-master-for-woocommerce' ), false ],
		],
	],
	[
		'title'    => __( 'Extra Features', 'discount-master-for-woocommerce' ),
		'features' => [
			[ __( 'Unlimited discount rules with AND / OR logic', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Bulk discount table on the product page', 'discount-master-for-woocommerce' ), true ],
			[ __( '"You saved" row in cart and checkout totals', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Cross-sell notices (spend more to save)', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Discount details as cart item and order meta', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Discount attribution reporting', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Import / export discount rules', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Custom sales flash badge', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Discount tooltips', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Discounted shipping label with original price', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Product feed integration', 'discount-master-for-woocommerce' ), true ],
			[ __( 'Automatic plugin updates', 'discount-master-for-woocommerce' ), false ],
			[ __( 'Priority support', 'discount-master-for-woocommerce' ), false ],
		],
	],
];
?>
<div id="content">
    <div class="container-fluid">
		<?php
		if( !is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
			?>
            <div class="row">
                <div class="col-xs-12 pwp-mb-5 animated fadeInUp">
                    <div class="pwp-alert pwp-alert-fail animated fadeInUp">
						<?php esc_html_e( 'WooCommerce is not active. Please activate WooCommerce in order to use Discounts Master for Woocommerce.', 'discount-master-for-woocommerce' ); ?>
                    </div>
                </div>
            </div>
			<?php
		}
		?>
        <!-- Row 1: Dashboard / Support / Feature Request -->
        <div class="row pwp-mb-5 dmfwc-dashboard-row">
            <!-- Dashboard Panel -->
            <div class="col-md-4 col-xs-12 animated fadeInUp">
                <div class="pwp-form-card">
                    <header class="pwp-form-card-head">
                        <h1 class="pwp-section-title"><svg class="dmfwc-icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg><?php esc_html_e( 'Dashboard', 'discount-master-for-woocommerce' ); ?></h1>
                    </header>

                    <div class="pwp-form-card-body">
                        <div>
                            <h2 class="m-t-0"><?php esc_html_e( 'Welcome to Discount Master for WooCommerce', 'discount-master-for-woocommerce' ); ?></h2>
                            <p class="pwp-t-desc m-0"><?php esc_html_e( 'The smart, flexible discount engine for your WooCommerce store.', 'discount-master-for-woocommerce' ); ?></p>
                        </div>
                        <p><?php esc_html_e( 'Create powerful, targeted discounts to boost conversions, clear inventory, and maximize your profits. From simple percentage discounts to advanced coupon logic, you control every deal.', 'discount-master-for-woocommerce' ); ?></p>
                    </div>
                </div>
            </div>

            <!-- Support Panel -->
            <div class="col-md-4 col-xs-12 animated fadeInUp">
                <div class="pwp-form-card">
                    <header class="pwp-form-card-head">
                        <h2 class="pwp-section-title"><svg class="dmfwc-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m4.93 4.93 4.24 4.24"/><path d="m14.83 9.17 4.24-4.24"/><path d="m14.83 14.83 4.24 4.24"/><path d="m9.17 14.83-4.24 4.24"/><circle cx="12" cy="12" r="4"/></svg><?php esc_html_e( 'Support', 'discount-master-for-woocommerce' ); ?></h2>
                    </header>

                    <div class="pwp-form-card-body">
                        <p><?php esc_html_e( 'Need a hand or something\'s not working right? Don\'t stress!', 'discount-master-for-woocommerce' ); ?></p>
                        <p><?php esc_html_e( 'Drop your question in our support forum and our friendly team will jump in to help. We\'ve got your back! 🤝', 'discount-master-for-woocommerce' ); ?></p>

                        <ul class="icons-list">
                            <li>
                                <span class="icon"><svg class="dmfwc-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 7v14"/><path d="M3 18a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1h-6a3 3 0 0 0-3 3 3 3 0 0 0-3-3z"/></svg></span>
                                <a href="https://precisionwp.net/docs/discount-master-for-woocommerce/installing-discount-master-for-woocommerce/" target="_blank">
									<?php esc_html_e( 'Documentation', 'discount-master-for-woocommerce' ); ?>
                                </a>
                            </li>
                            <li>
                                <span class="icon"><svg class="dmfwc-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m4.93 4.93 4.24 4.24"/><path d="m14.83 9.17 4.24-4.24"/><path d="m14.83 14.83 4.24 4.24"/><path d="m9.17 14.83-4.24 4.24"/><circle cx="12" cy="12" r="4"/></svg></span>
                                <a href="https://wordpress.org/support/plugin/discount-master-for-woocommerce/" target="_blank">
									<?php esc_html_e( 'Support Forum', 'discount-master-for-woocommerce' ); ?>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Feature Request Panel -->
            <div class="col-md-4 col-xs-12 animated fadeInUp">
                <div class="pwp-form-card">
                    <header class="pwp-form-card-head">
                        <h2 class="pwp-section-title"><svg class="dmfwc-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/></svg><?php esc_html_e( 'Feature Request', 'discount-master-for-woocommerce' ); ?></h2>
                    </header>

                    <div class="pwp-form-card-body">
                        <p><?php esc_html_e( 'Got an idea to make Discount Master for WooCommerce even better? We\'d love to hear from you! 🚀', 'discount-master-for-woocommerce' ); ?></p>
                        <p><?php esc_html_e( 'Share your feature requests and let us know what tools or improvements would make your WooCommerce experience smoother.', 'discount-master-for-woocommerce' ); ?></p>

                        <a class="pwp-btn pwp-btn-secondary m-t-10" href="https://precisionwp.net/contact/" target="_blank">
							<?php esc_html_e( 'Submit Feedback →', 'discount-master-for-woocommerce' ); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Features & Plans -->
        <div class="row">
            <div class="col-xs-12 animated fadeInUp">
                <div class="pwp-form-card">
                    <header class="pwp-form-card-head">
                        <h2 class="pwp-section-title"><svg class="dmfwc-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/></svg><?php esc_html_e( 'Features & Plans', 'discount-master-for-woocommerce' ); ?></h2>
                    </header>

                    <div class="pwp-form-card-body">
						<?php if( $is_pro_active ) { ?>
                            <div class="pwp-alert pwp-alert-success">
                                ✓ <?php esc_html_e( 'You already have Pro! All features listed below are available to you.', 'discount-master-for-woocommerce' ); ?>
                            </div>
						<?php } else { ?>
                            <div class="pwp-alert pwp-alert-info">
								<span>
									<?php
								printf(
									/* translators: %1$s: opening anchor tag to the Pro product page, %2$s: closing anchor tag. */
									esc_html__( 'You are using the free version. Features marked Pro require %1$sDiscount Master for WooCommerce Pro%2$s.', 'discount-master-for-woocommerce' ),
									'<a href="https://precisionwp.net/product/discount-master-for-woocommerce/" target="_blank">',
									'</a>'
								);
								?>
								</span>
                            </div>
						<?php } ?>

                        <div class="row dmfwc-feature-columns">
							<?php foreach( $feature_tables as $feature_table ) { ?>
                                <div class="col-md-4 col-xs-12">
                                    <h3 class="m-t-0"><?php echo esc_html( $feature_table['title'] ); ?></h3>
                                    <div class="pwp-table-wrap">
                                        <table class="pwp-data-table dmfwc-feature-table">
                                            <thead>
                                            <tr>
                                                <th><?php esc_html_e( 'Feature', 'discount-master-for-woocommerce' ); ?></th>
                                                <th><?php esc_html_e( 'Free', 'discount-master-for-woocommerce' ); ?></th>
                                                <th><?php esc_html_e( 'Pro', 'discount-master-for-woocommerce' ); ?></th>
                                            </tr>
                                            </thead>
                                            <tbody>
											<?php foreach( $feature_table['features'] as $feature ) { ?>
                                                <tr>
                                                    <td><?php echo esc_html( $feature[0] ); ?></td>
													<?php if( true === $feature[1] ) { ?>
                                                        <td class="dmfwc-feature-yes"><strong>✓</strong></td>
                                                        <td class="dmfwc-feature-yes"><strong>✓</strong></td>
													<?php } else { ?>
                                                        <td class="dmfwc-feature-no">-</td>
                                                        <td class="dmfwc-feature-pro"><strong>✓</strong></td>
													<?php } ?>
                                                </tr>
											<?php } ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
							<?php } ?>
                        </div>

						<?php if( !$is_pro_active ) { ?>
                            <div class="dmfwc-dashboard-upgrade">
                                <a href="https://precisionwp.net/product/discount-master-for-woocommerce/" target="_blank" class="pwp-btn pwp-btn-primary"><?php esc_html_e( 'Upgrade to Pro →', 'discount-master-for-woocommerce' ); ?></a>
                            </div>
						<?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-footer.php'; ?>