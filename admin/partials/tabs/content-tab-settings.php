<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}

include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-header.php' );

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
		<form id="dmfwc-settings-form" data-save_settings_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_save_settings' ) ); ?>">
			<div class="pwp-settings-layout">
				<nav class="pwp-settings-sidebar">
					<button type="button" class="pwp-settings-nav-btn active" data-settings-panel="display">
						<span class="settings-nav-icon"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></span>
						<?php esc_html_e( 'Display', 'discount-master-for-woocommerce' ); ?>
					</button>
					<button type="button" class="pwp-settings-nav-btn" data-settings-panel="pricing">
						<span class="settings-nav-icon"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/><path d="M7 7h.01"/></svg></span>
						<?php esc_html_e( 'Pricing', 'discount-master-for-woocommerce' ); ?>
					</button>
					<button type="button" class="pwp-settings-nav-btn" data-settings-panel="performance">
						<span class="settings-nav-icon"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></span>
						<?php esc_html_e( 'Performance', 'discount-master-for-woocommerce' ); ?>
					</button>
					<button type="button" class="pwp-settings-nav-btn" data-settings-panel="attribution">
						<span class="settings-nav-icon"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10Z"/></svg></span>
						<?php esc_html_e( 'Attribution', 'discount-master-for-woocommerce' ); ?>
					</button>
					<button type="button" class="pwp-settings-nav-btn" data-settings-panel="advanced">
						<span class="settings-nav-icon"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z"/></svg></span>
						<?php esc_html_e( 'Advanced', 'discount-master-for-woocommerce' ); ?>
					</button>
				</nav>

				<div class="pwp-settings-panels">
					<div id="settings-panel-display" class="pwp-settings-panel active">
						<section class="pwp-form-card">
							<header class="pwp-form-card-head">
								<svg class="dmfwc-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
								<h3><?php esc_html_e( 'Display settings', 'discount-master-for-woocommerce' ); ?></h3>
							</header>
							<div class="dmfwc-settings-list">
								<?php do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_settings_tab_content_display' ); ?>
							</div>
						</section>
					</div>

					<div id="settings-panel-pricing" class="pwp-settings-panel">
						<section class="pwp-form-card">
							<header class="pwp-form-card-head">
								<svg class="dmfwc-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/><path d="M7 7h.01"/></svg>
								<h3><?php esc_html_e( 'Pricing settings', 'discount-master-for-woocommerce' ); ?></h3>
							</header>
							<div class="dmfwc-settings-list">
								<?php do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_settings_tab_content_pricing' ); ?>
							</div>
						</section>
					</div>

					<div id="settings-panel-performance" class="pwp-settings-panel">
						<section class="pwp-form-card">
							<header class="pwp-form-card-head">
								<svg class="dmfwc-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
								<h3><?php esc_html_e( 'Performance settings', 'discount-master-for-woocommerce' ); ?></h3>
							</header>
							<div class="dmfwc-settings-list">
								<?php do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_settings_tab_content_performance' ); ?>
							</div>
						</section>
					</div>

					<div id="settings-panel-attribution" class="pwp-settings-panel">
						<section class="pwp-form-card">
							<header class="pwp-form-card-head">
								<svg class="dmfwc-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10Z"/></svg>
								<h3><?php esc_html_e( 'Attribution settings', 'discount-master-for-woocommerce' ); ?></h3>
							</header>
							<div class="dmfwc-settings-list">
								<?php do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_settings_tab_content_attribution' ); ?>
							</div>
						</section>
					</div>

					<div id="settings-panel-advanced" class="pwp-settings-panel">
						<section class="pwp-form-card">
							<header class="pwp-form-card-head">
								<svg class="dmfwc-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z"/></svg>
								<h3><?php esc_html_e( 'Advanced settings', 'discount-master-for-woocommerce' ); ?></h3>
							</header>
							<div class="dmfwc-settings-list">
								<?php do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_settings_tab_content_advanced' ); ?>
							</div>
						</section>
					</div>
				</div>
			</div>

			<div class="pwp-section-head pwp-mt-5">
				<div class="pwp-field-group flex">
					<button type="submit" class="pwp-btn pwp-btn-primary" id="dmfwc-settings-submit"><?php esc_html_e( 'Save changes', 'discount-master-for-woocommerce' ); ?></button>
					<div class="errors"></div>
				</div>
			</div>
		</form>
	</div>
</div>
<?php include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-footer.php'; ?>
