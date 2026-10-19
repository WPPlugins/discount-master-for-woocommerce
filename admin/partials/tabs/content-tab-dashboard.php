<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

require_once DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-header.php';

$is_pro_active  = is_plugin_active( 'discount-master-for-woocommerce-pro/dmfwc-pro.php' );
$discount_stats = DMFWC_Helper::get_discount_stats();
$savings_stats  = DMFWC_Helper::get_savings_stats();
$notices        = DMFWC_Helper::get_dashboard_notices( $discount_stats );
$top_discounts  = DMFWC_Helper::get_top_discounts();
$add_url        = admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts&tab=add-discount' );
$pro_url        = 'https://precisionwp.net/product/discount-master-for-woocommerce/';

// The action lines carry wc_price() output, whose <bdi> wp_kses_post() would strip.
$action_allowed_html        = wp_kses_allowed_html( 'post' );
$action_allowed_html['bdi'] = [];

$status_badges = [
	'active'    => [ 'label' => __( 'Active', 'discount-master-for-woocommerce' ), 'class' => 'pwp-badge-primary' ],
	'scheduled' => [ 'label' => __( 'Scheduled', 'discount-master-for-woocommerce' ), 'class' => 'pwp-badge-info' ],
	'expired'   => [ 'label' => __( 'Expired', 'discount-master-for-woocommerce' ), 'class' => 'pwp-badge-info' ],
	'inactive'  => [ 'label' => __( 'Inactive', 'discount-master-for-woocommerce' ), 'class' => 'pwp-badge-danger' ],
];

$pro_highlights = [
	__( 'Product tiered discount', 'discount-master-for-woocommerce' ),
	__( 'Buy X get Y at % off (mix and match)', 'discount-master-for-woocommerce' ),
	__( 'Give free gift(s)', 'discount-master-for-woocommerce' ),
	__( 'Percentage / fixed amount off shipping cost', 'discount-master-for-woocommerce' ),
	__( 'Specific users and user roles', 'discount-master-for-woocommerce' ),
];
?>
<div id="content">
	<div class="container-fluid">
		<?php if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) { ?>
			<div class="row">
				<div class="col-xs-12 pwp-mb-5 animated fadeInUp">
					<div class="pwp-alert pwp-alert-fail animated fadeInUp">
						<?php esc_html_e( 'WooCommerce is not active. Please activate WooCommerce in order to use Discounts Master for Woocommerce.', 'discount-master-for-woocommerce' ); ?>
					</div>
				</div>
			</div>
		<?php } ?>

		<!-- Overview Cards -->
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<div class="pwp-overview-grid">

					<!-- Active Now -->
					<div class="pwp-overview-card">
						<div class="pwp-card-label">
							<svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/></svg>
							<?php esc_html_e( 'Active Now', 'discount-master-for-woocommerce' ); ?>
						</div>
						<div class="pwp-card-value"><?php echo esc_html( number_format_i18n( $discount_stats['active'] ) ); ?></div>
						<div class="pwp-card-sub">
							<?php
							printf(
								/* translators: 1: total number of discounts. 2: number of deactivated discounts. */
								esc_html__( 'of %1$s total · %2$s inactive', 'discount-master-for-woocommerce' ),
								esc_html( number_format_i18n( $discount_stats['total'] ) ),
								esc_html( number_format_i18n( $discount_stats['inactive'] ) )
							);
							?>
						</div>
						<?php if ( $discount_stats['active'] > 0 ) { ?>
							<div class="pwp-card-status-ok"><?php esc_html_e( 'Running', 'discount-master-for-woocommerce' ); ?></div>
						<?php } else { ?>
							<div class="pwp-card-status-err"><?php esc_html_e( 'Nothing running', 'discount-master-for-woocommerce' ); ?></div>
						<?php } ?>
					</div>

					<!-- Customer Savings -->
					<div class="pwp-overview-card">
						<div class="pwp-card-label">
							<svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
							<?php esc_html_e( 'Customer Savings', 'discount-master-for-woocommerce' ); ?>
						</div>
						<?php if ( $savings_stats['available'] ) { ?>
							<div class="pwp-card-value"><?php echo wp_kses_post( wc_price( $savings_stats['saved_30d'] ) ); ?></div>
							<div class="pwp-card-sub">
								<?php
								printf(
									/* translators: %s: total amount saved across every paid order. */
									esc_html__( 'Last 30 days · %s all time', 'discount-master-for-woocommerce' ),
									wp_kses_post( wc_price( $savings_stats['saved_total'] ) )
								);
								?>
							</div>
						<?php } else { ?>
							<div class="pwp-card-value">&mdash;</div>
							<div class="pwp-card-sub"><?php esc_html_e( 'Requires WooCommerce to be active', 'discount-master-for-woocommerce' ); ?></div>
						<?php } ?>
					</div>

					<!-- Discounted Orders -->
					<div class="pwp-overview-card">
						<div class="pwp-card-label">
							<svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
							<?php esc_html_e( 'Discounted Orders', 'discount-master-for-woocommerce' ); ?>
						</div>
						<?php if ( $savings_stats['available'] ) { ?>
							<div class="pwp-card-value"><?php echo esc_html( number_format_i18n( $savings_stats['orders_30d'] ) ); ?></div>
							<div class="pwp-card-sub">
								<?php
								$orders_share = 0;

								if ( $savings_stats['orders_all'] > 0 ) {
									$orders_share = round( ( $savings_stats['orders_30d'] / $savings_stats['orders_all'] ) * 100 );
								}

								printf(
									/* translators: 1: percentage of orders that carried a discount. 2: total paid orders in the period. */
									esc_html( _n( 'Last 30 days · %1$s%% of %2$s order', 'Last 30 days · %1$s%% of %2$s orders', (int) $savings_stats['orders_all'], 'discount-master-for-woocommerce' ) ),
									esc_html( number_format_i18n( $orders_share ) ),
									esc_html( number_format_i18n( $savings_stats['orders_all'] ) )
								);
								?>
							</div>
						<?php } else { ?>
							<div class="pwp-card-value">&mdash;</div>
							<div class="pwp-card-sub"><?php esc_html_e( 'Requires WooCommerce to be active', 'discount-master-for-woocommerce' ); ?></div>
						<?php } ?>
					</div>

					<!-- Next Change -->
					<div class="pwp-overview-card">
						<div class="pwp-card-label">
							<svg class="dmfwc-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 7.5V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.5"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h5"/><circle cx="16" cy="16" r="6"/><path d="M16 14v2l1 1"/></svg>
							<?php esc_html_e( 'Next Change', 'discount-master-for-woocommerce' ); ?>
						</div>
						<?php if ( null !== $discount_stats['next_ts'] ) { ?>
							<div class="pwp-card-value dmfwc-card-date">
								<?php echo esc_html( date_i18n( get_option( 'date_format' ), $discount_stats['next_ts'] ) ); ?><br />
								<?php echo esc_html( date_i18n( get_option( 'time_format' ), $discount_stats['next_ts'] ) ); ?>
							</div>
							<div class="pwp-card-sub">
								<?php
								if ( 'start' === $discount_stats['next_type'] ) {
									printf(
										/* translators: %s: discount title. */
										esc_html__( '“%s” starts', 'discount-master-for-woocommerce' ),
										esc_html( $discount_stats['next_title'] )
									);
								} else {
									printf(
										/* translators: %s: discount title. */
										esc_html__( '“%s” expires', 'discount-master-for-woocommerce' ),
										esc_html( $discount_stats['next_title'] )
									);
								}
								?>
							</div>
						<?php } else { ?>
							<div class="pwp-card-value dmfwc-card-date"><?php esc_html_e( 'None scheduled', 'discount-master-for-woocommerce' ); ?></div>
						<?php } ?>
						<div class="pwp-card-sub">
							<?php
							printf(
								/* translators: 1: number of discounts waiting to start. 2: number of discounts past their end date. */
								esc_html__( 'Scheduled: %1$s · Expired: %2$s', 'discount-master-for-woocommerce' ),
								esc_html( number_format_i18n( $discount_stats['scheduled'] ) ),
								esc_html( number_format_i18n( $discount_stats['expired'] ) )
							);
							?>
						</div>
					</div>

				</div>
			</div>
		</div>

		<?php if ( ! empty( $notices ) ) { ?>
			<!-- Needs attention -->
			<div class="row">
				<div class="col-xs-12 pwp-mb-5 animated fadeInUp dmfwc-dashboard-notices">
					<?php
					foreach ( $notices as $notice ) {
						$notice_class = 'pwp-alert-info';

						if ( 'warn' === ( $notice['level'] ?? '' ) ) {
							$notice_class = 'pwp-alert-warn';
						}
						?>
						<div class="pwp-alert <?php echo esc_attr( $notice_class ); ?>">
							<span>
								<?php echo esc_html( $notice['message'] ?? '' ); ?>
								<?php if ( ! empty( $notice['url'] ) && ! empty( $notice['link'] ) ) { ?>
									<a href="<?php echo esc_url( $notice['url'] ); ?>"><?php echo esc_html( $notice['link'] ); ?></a>
								<?php } ?>
							</span>
						</div>
					<?php } ?>
				</div>
			</div>
		<?php } ?>

		<div class="row pwp-mb-5 dmfwc-dashboard-row">
			<div class="col-md-8 col-xs-12 animated fadeInUp">
				<?php if ( 0 === (int) $discount_stats['total'] ) { ?>
					<!-- First run -->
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
							<a class="pwp-btn pwp-btn-primary" href="<?php echo esc_url( $add_url ); ?>"><?php esc_html_e( 'Add a discount', 'discount-master-for-woocommerce' ); ?></a>
						</div>
					</div>
				<?php } else { ?>
					<!-- Most used discounts -->
					<div class="pwp-form-card">
						<header class="pwp-form-card-head">
							<div class="row middle-xs end-xs">
								<div class="col-xs-6 start-xs">
									<h1 class="pwp-section-title"><svg class="dmfwc-icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg><?php esc_html_e( 'Most used discounts', 'discount-master-for-woocommerce' ); ?></h1>
								</div>
								<div class="col-xs-6 bottom-xs">
									<a class="pwp-btn pwp-btn-primary" href="<?php echo esc_url( $add_url ); ?>"><?php esc_html_e( 'Add a discount', 'discount-master-for-woocommerce' ); ?></a>
								</div>
							</div>
						</header>

						<div class="pwp-form-card-body">
							<?php if ( empty( $top_discounts ) ) { ?>
								<p class="pwp-t-desc"><?php esc_html_e( 'No order has used a discount yet.', 'discount-master-for-woocommerce' ); ?></p>
							<?php } else { ?>
								<div class="pwp-table-wrap">
									<table class="pwp-data-table">
										<thead>
											<tr>
												<th scope="col"><?php esc_html_e( 'Title', 'discount-master-for-woocommerce' ); ?></th>
												<th scope="col"><?php esc_html_e( 'Discount action', 'discount-master-for-woocommerce' ); ?></th>
												<th scope="col"><?php esc_html_e( 'Status', 'discount-master-for-woocommerce' ); ?></th>
												<th scope="col"><?php esc_html_e( 'Orders', 'discount-master-for-woocommerce' ); ?></th>
											</tr>
										</thead>
										<tbody>
											<?php
											foreach ( $top_discounts as $top_discount ) {
												$badge = $status_badges[ $top_discount['status'] ] ?? $status_badges['inactive'];
												?>
												<tr>
													<td data-label="<?php echo esc_attr__( 'Title', 'discount-master-for-woocommerce' ); ?>">
														<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . DMFWC::$DMFWC_PLUGIN_SLUG . '-discounts&tab=edit-discount&post_id=' . $top_discount['id'] ) ); ?>"><?php echo esc_html( $top_discount['title'] ); ?></a>
													</td>
													<td data-label="<?php echo esc_attr__( 'Discount action', 'discount-master-for-woocommerce' ); ?>">
														<?php echo wp_kses( implode( '<br />', DMFWC_Helper::get_discount_action_lines( get_post_meta( $top_discount['id'] ) ) ), $action_allowed_html ); ?>
													</td>
													<td data-label="<?php echo esc_attr__( 'Status', 'discount-master-for-woocommerce' ); ?>">
														<span class="pwp-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span>
													</td>
													<td data-label="<?php echo esc_attr__( 'Orders', 'discount-master-for-woocommerce' ); ?>"><?php echo esc_html( number_format_i18n( $top_discount['count'] ) ); ?></td>
												</tr>
											<?php } ?>
										</tbody>
									</table>
								</div>
							<?php } ?>
						</div>
					</div>
				<?php } ?>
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
								<a href="https://precisionwp.net/docs/discount-master-for-woocommerce/installing-discount-master-for-woocommerce/" target="_blank" rel="noopener"><?php esc_html_e( 'Documentation', 'discount-master-for-woocommerce' ); ?></a>
							</li>
							<li>
								<span class="icon"><svg class="dmfwc-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m4.93 4.93 4.24 4.24"/><path d="m14.83 9.17 4.24-4.24"/><path d="m14.83 14.83 4.24 4.24"/><path d="m9.17 14.83-4.24 4.24"/><circle cx="12" cy="12" r="4"/></svg></span>
								<a href="https://wordpress.org/support/plugin/discount-master-for-woocommerce/" target="_blank" rel="noopener"><?php esc_html_e( 'Support Forum', 'discount-master-for-woocommerce' ); ?></a>
							</li>
							<li>
								<span class="icon"><svg class="dmfwc-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/></svg></span>
								<a href="https://precisionwp.net/contact/" target="_blank" rel="noopener"><?php esc_html_e( 'Feature Request', 'discount-master-for-woocommerce' ); ?></a>
							</li>
						</ul>
					</div>
				</div>
			</div>
		</div>

		<?php if ( ! $is_pro_active ) { ?>
			<!-- Upgrade -->
			<div class="row">
				<div class="col-xs-12 animated fadeInUp">
					<div class="pwp-form-card">
						<header class="pwp-form-card-head">
							<h2 class="pwp-section-title"><svg class="dmfwc-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/></svg><?php esc_html_e( 'Features & Plans', 'discount-master-for-woocommerce' ); ?></h2>
						</header>

						<div class="pwp-form-card-body">
							<p><?php esc_html_e( 'Pro adds more ways to discount and to choose who gets a discount, including:', 'discount-master-for-woocommerce' ); ?></p>

							<ul class="dmfwc-pro-highlights">
								<?php foreach ( $pro_highlights as $pro_highlight ) { ?>
									<li><?php echo esc_html( $pro_highlight ); ?></li>
								<?php } ?>
							</ul>

							<div class="dmfwc-dashboard-upgrade">
								<a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener" class="pwp-btn pwp-btn-primary"><?php esc_html_e( 'Upgrade to Pro →', 'discount-master-for-woocommerce' ); ?></a>
							</div>
						</div>
					</div>
				</div>
			</div>
		<?php } ?>
	</div>
</div>
<?php include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-footer.php'; ?>
