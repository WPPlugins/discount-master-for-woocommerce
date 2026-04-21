<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-header.php';

// Detect if pro version is active
$is_pro_active = is_plugin_active( 'discount-master-for-woocommerce-pro/dmfwc-pro.php' );
?>
<div id="content">
    <header class="page-header m-b-30">
        <div class="row bottom-xs">
            <div class="col-xs-12 animated fadeInUp">
                <h1 class="m-0"><?php esc_html_e( 'Dashboard', 'discount-master-for-woocommerce' ); ?></h1>
            </div>
        </div>
		<?php
		if( !is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
			?>
            <div class="row">
                <div class="col-xs-12 m-t-10 animated fadeInUp">
                    <div class="alert alert-danger animated fadeInUp">
						<?php esc_html_e( 'WooCommerce is not active. Please activate WooCommerce in order to use Discounts Master for Woocommerce.', 'discount-master-for-woocommerce' ); ?>
                    </div>
                </div>
            </div>
			<?php
		}
		?>
    </header>

    <div class="container-fluid">
        <!-- Welcome Panel -->
        <div class="row">
            <div class="col-md-12 col-xs-12 animated fadeInUp m-b-20">
                <div class="panel">
                    <div class="panel-content">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                            <div>
                                <h2 style="margin: 0 0 10px 0;"><?php esc_html_e( 'Welcome to Discount Master for WooCommerce 👋', 'discount-master-for-woocommerce' ); ?></h2>
                                <p style="margin: 0; font-size: 14px; color: #666;"><?php esc_html_e( 'The smart, flexible discount engine for your WooCommerce store.', 'discount-master-for-woocommerce' ); ?></p>
                            </div>
							<?php if( $is_pro_active ) { ?>
                                <div style="background-color: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px; padding: 8px 12px; white-space: nowrap;">
                                    <span style="color: #155724;">⭐ <?php esc_html_e( "You're running the Pro version", 'discount-master-for-woocommerce' ); ?></span>
                                </div>
							<?php } ?>
                        </div>
                        <p style="margin: 15px 0 0 0; color: #555;"><?php esc_html_e( 'Create powerful, targeted discounts to boost conversions, clear inventory, and maximize your profits. From simple percentage discounts to advanced coupon logic, you control every deal.', 'discount-master-for-woocommerce' ); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Row -->
        <div class="row">
            <!-- Left Column: Free vs Pro -->
            <div class="col-md-8 col-xs-12 animated fadeInUp">
                <div class="panel">
                    <header class="panel-header">
                        <h2 class="m-0"><?php esc_html_e( 'Features & Plans', 'discount-master-for-woocommerce' ); ?></h2>
                    </header>

                    <div class="panel-content">
						<?php if( $is_pro_active ) { ?>
                            <div style="background-color: #e8f5e9; border-left: 4px solid #4caf50; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
                                <strong style="color: #2e7d32;">✓ <?php esc_html_e( 'You already have Pro! All features listed below are available to you.', 'discount-master-for-woocommerce' ); ?></strong>
                            </div>
						<?php } ?>

                        <!-- Discount Types Table -->
                        <div style="margin-bottom: 30px;">
                            <h3 style="margin: 0 0 15px 0; font-size: 16px;"><?php esc_html_e( 'Discount Types', 'discount-master-for-woocommerce' ); ?></h3>
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead>
                                <tr style="border-bottom: 2px solid #e0e0e0;">
                                    <th style="text-align: left; padding: 10px; font-weight: 600;"><?php esc_html_e( 'Feature', 'discount-master-for-woocommerce' ); ?></th>
                                    <th style="text-align: center; padding: 10px; font-weight: 600; width: 100px;"><?php esc_html_e( 'Free', 'discount-master-for-woocommerce' ); ?></th>
                                    <th style="text-align: center; padding: 10px; font-weight: 600; width: 100px;"><?php esc_html_e( 'Pro', 'discount-master-for-woocommerce' ); ?></th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Percentage Discounts', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Fixed Amount Discounts', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Buy One Get One (BOGO)', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Free Shipping', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Category-Wide Discounts', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Product-Specific Discounts', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Cart Subtotal Discounts', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Shipping Percentage / Fixed', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Auto-Apply Coupons', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Free Gifts', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Product Tiered Pricing', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Targeting & Conditions Table -->
                        <div style="margin-bottom: 30px;">
                            <h3 style="margin: 0 0 15px 0; font-size: 16px;"><?php esc_html_e( 'Targeting & Conditions', 'discount-master-for-woocommerce' ); ?></h3>
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead>
                                <tr style="border-bottom: 2px solid #e0e0e0;">
                                    <th style="text-align: left; padding: 10px; font-weight: 600;"><?php esc_html_e( 'Feature', 'discount-master-for-woocommerce' ); ?></th>
                                    <th style="text-align: center; padding: 10px; font-weight: 600; width: 100px;"><?php esc_html_e( 'Free', 'discount-master-for-woocommerce' ); ?></th>
                                    <th style="text-align: center; padding: 10px; font-weight: 600; width: 100px;"><?php esc_html_e( 'Pro', 'discount-master-for-woocommerce' ); ?></th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Product / Category', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Cart Total / Quantity', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #4caf50;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'User Roles', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Specific Users / Email', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'First Purchase', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Customer Order History', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Coupon Applied / Not Applied', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Payment & Shipping Methods', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Product Attributes / Meta', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Extra Features Table -->
                        <div style="margin-bottom: 20px;">
                            <h3 style="margin: 0 0 15px 0; font-size: 16px;"><?php esc_html_e( 'Extra Features', 'discount-master-for-woocommerce' ); ?></h3>
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead>
                                <tr style="border-bottom: 2px solid #e0e0e0;">
                                    <th style="text-align: left; padding: 10px; font-weight: 600;"><?php esc_html_e( 'Feature', 'discount-master-for-woocommerce' ); ?></th>
                                    <th style="text-align: center; padding: 10px; font-weight: 600; width: 100px;"><?php esc_html_e( 'Free', 'discount-master-for-woocommerce' ); ?></th>
                                    <th style="text-align: center; padding: 10px; font-weight: 600; width: 100px;"><?php esc_html_e( 'Pro', 'discount-master-for-woocommerce' ); ?></th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Custom Sales Flash Badge', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Discount Tooltips', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Product Feed Integration (Soon)', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Automatic Plugin Updates', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 12px 10px;"><?php esc_html_e( 'Priority Support', 'discount-master-for-woocommerce' ); ?></td>
                                    <td style="text-align: center; padding: 12px 10px; color: #ccc;">—</td>
                                    <td style="text-align: center; padding: 12px 10px; color: #e07331;"><strong>✓</strong></td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
						
						<?php if( !$is_pro_active ) { ?>
                            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e0e0e0;">
                                <a href="https://precisionwp.net/product/dmfwc-pro" target="_blank" class="btn btn-primary"><?php esc_html_e( 'Upgrade to Pro →', 'discount-master-for-woocommerce' ); ?></a>
                            </div>
						<?php } ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Support & Feature Request -->
            <div class="col-md-4 col-xs-12 animated fadeInUp">
                <!-- Support Panel -->
                <div class="panel m-b-20">
                    <header class="panel-header">
                        <h2 class="m-0"><?php esc_html_e( 'Support 🙌', 'discount-master-for-woocommerce' ); ?></h2>
                    </header>

                    <div class="panel-content">
                        <p><?php esc_html_e( 'Need a hand or something\'s not working right? Don\'t stress!', 'discount-master-for-woocommerce' ); ?></p>
                        <p><?php esc_html_e( 'Drop your question in our support forum and our friendly team will jump in to help. We\'ve got your back! 🤝', 'discount-master-for-woocommerce' ); ?></p>

                        <ul class="icons-list">
                            <li>
                                <span class="dashicons icon">📚</span>
                                <a href="https://precisionwp.net/documentation/dmfwc-pro/" target="_blank">
									<?php esc_html_e( 'Documentation', 'discount-master-for-woocommerce' ); ?>
                                </a>
                            </li>
                            <li>
                                <span class="dashicons icon">🔄</span>
                                <a href="https://precisionwp.net/documentation/dmfwc-pro/changelog" target="_blank">
									<?php esc_html_e( 'Changelog', 'discount-master-for-woocommerce' ); ?>
                                </a>
                            </li>
                            <li>
                                <span class="dashicons icon">🆘</span>
                                <a href="https://precisionwp.net/product/dmfwc-pro/#support" target="_blank">
									<?php esc_html_e( 'Support Forum', 'discount-master-for-woocommerce' ); ?>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Feature Request Panel -->
                <div class="panel">
                    <header class="panel-header">
                        <h2 class="m-0"><?php esc_html_e( 'Feature Request 💡', 'discount-master-for-woocommerce' ); ?></h2>
                    </header>

                    <div class="panel-content">
                        <p><?php esc_html_e( 'Got an idea to make Discount Master for WooCommerce even better? We\'d love to hear from you! 🚀', 'discount-master-for-woocommerce' ); ?></p>
                        <p><?php esc_html_e( 'Share your feature requests and let us know what tools or improvements would make your WooCommerce experience smoother.', 'discount-master-for-woocommerce' ); ?></p>

                        <button class="btn btn-secondary m-t-10">
                            <a href="https://precisionwp.net/contact/" target="_blank">
								<?php esc_html_e( 'Submit Feedback →', 'discount-master-for-woocommerce' ); ?>
                            </a>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>