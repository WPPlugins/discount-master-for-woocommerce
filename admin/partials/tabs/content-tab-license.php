<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

/*
 * The free plugin's License tab: the Pro promotion. With Pro active, its dmfwc_menu_pages filter
 * replaces this page with the real license screen.
 */
$pro_url      = 'https://precisionwp.net/product/discount-master-for-woocommerce/';
$pro_features = [
	[ __( 'Product tiered pricing', 'discount-master-for-woocommerce' ), __( 'Cheaper per item the more a customer buys, counted across variations or everything the rule targets.', 'discount-master-for-woocommerce' ), __( 'Actions', 'discount-master-for-woocommerce' ) ],
	[ __( 'Buy X get Y deals', 'discount-master-for-woocommerce' ), __( 'Tiered Buy X get Y deals, with the reward free or a percentage or fixed amount off, including deals across two different products.', 'discount-master-for-woocommerce' ), __( 'Actions', 'discount-master-for-woocommerce' ) ],
	[ __( 'Free gifts', 'discount-master-for-woocommerce' ), __( 'Give a free gift with an order, and let the shopper pick which one.', 'discount-master-for-woocommerce' ), __( 'Actions', 'discount-master-for-woocommerce' ) ],
	[ __( 'Percentage or fixed off shipping', 'discount-master-for-woocommerce' ), __( 'Take a percentage or a fixed amount off the shipping cost.', 'discount-master-for-woocommerce' ), __( 'Actions', 'discount-master-for-woocommerce' ) ],
	[ __( 'Automatic coupons', 'discount-master-for-woocommerce' ), __( 'Apply a coupon for the customer when the rule matches.', 'discount-master-for-woocommerce' ), __( 'Actions', 'discount-master-for-woocommerce' ) ],
	[ __( 'Customer conditions', 'discount-master-for-woocommerce' ), __( 'Target specific users, user roles, emails and user meta, first purchase, total orders and total spent.', 'discount-master-for-woocommerce' ), __( 'Conditions', 'discount-master-for-woocommerce' ) ],
	[ __( 'Product conditions', 'discount-master-for-woocommerce' ), __( 'Match on product attributes, taxonomies and custom fields, and on products a customer bought or reviewed.', 'discount-master-for-woocommerce' ), __( 'Conditions', 'discount-master-for-woocommerce' ) ],
	[ __( 'Checkout conditions', 'discount-master-for-woocommerce' ), __( 'Match on coupons applied, payment gateway, shipping method and shipping zone.', 'discount-master-for-woocommerce' ), __( 'Conditions', 'discount-master-for-woocommerce' ) ],
	[ __( 'Day and time schedules', 'discount-master-for-woocommerce' ), __( 'Run a rule on chosen weekdays or hours, such as a weekend or happy hour sale.', 'discount-master-for-woocommerce' ), __( 'Conditions', 'discount-master-for-woocommerce' ) ],
	[ __( 'More usage limits', 'discount-master-for-woocommerce' ), __( 'Limit how often one customer can use a rule, and how many times a day.', 'discount-master-for-woocommerce' ), __( 'Limits', 'discount-master-for-woocommerce' ) ],
	[ __( 'Sale badges and tooltips', 'discount-master-for-woocommerce' ), __( 'Show sales flash badges and tooltips on discounted products.', 'discount-master-for-woocommerce' ), __( 'Display', 'discount-master-for-woocommerce' ) ],
	[ __( 'Progress bar and offer text', 'discount-master-for-woocommerce' ), __( 'On top of the cart and checkout message, show a progress bar toward the next discount and offer text on the product page.', 'discount-master-for-woocommerce' ), __( 'Display', 'discount-master-for-woocommerce' ) ],
];
?>
<div class="dmfwc-tab-content">
	<div class="container-fluid">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<div class="pwp-form-card">
					<header class="pwp-form-card-head">
						<h2 class="pwp-section-title"><svg class="dmfwc-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z"/></svg><?php esc_html_e( 'Upgrade to Discount Master Pro', 'discount-master-for-woocommerce' ); ?></h2>
					</header>

					<div class="pwp-form-card-body">
						<p class="description dmfwc-promo-intro"><?php esc_html_e( 'Discount Master Pro adds more ways to discount and to choose who gets a discount, on the same rules screen you use today. Once Pro is active, your license key, license status and updates are managed in this tab.', 'discount-master-for-woocommerce' ); ?></p>

						<div class="pwp-table-wrap dmfwc-promo-table">
							<table class="pwp-data-table">
								<thead>
									<tr>
										<th scope="col"><?php esc_html_e( 'Pro feature', 'discount-master-for-woocommerce' ); ?></th>
										<th scope="col"><?php esc_html_e( 'What it adds', 'discount-master-for-woocommerce' ); ?></th>
										<th scope="col"><?php esc_html_e( 'Area', 'discount-master-for-woocommerce' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $pro_features as $pro_feature ) { ?>
										<tr>
											<td data-label="<?php echo esc_attr__( 'Pro feature', 'discount-master-for-woocommerce' ); ?>"><strong><?php echo esc_html( $pro_feature[0] ); ?></strong></td>
											<td data-label="<?php echo esc_attr__( 'What it adds', 'discount-master-for-woocommerce' ); ?>"><?php echo esc_html( $pro_feature[1] ); ?></td>
											<td data-label="<?php echo esc_attr__( 'Area', 'discount-master-for-woocommerce' ); ?>"><?php echo esc_html( $pro_feature[2] ); ?></td>
										</tr>
									<?php } ?>
								</tbody>
							</table>
						</div>

						<p class="dmfwc-promo-cta">
							<a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener noreferrer" class="pwp-btn pwp-btn-primary"><?php esc_html_e( 'See Discount Master Pro on precisionwp.net', 'discount-master-for-woocommerce' ); ?></a>
						</p>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
