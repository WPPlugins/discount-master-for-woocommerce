<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}

if( !current_user_can( 'manage_woocommerce' ) ) {
	return;
}
?>
<div class="dmfwc-tab-content">
	<?php


	if( !is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
		?>
		<div class="container-fluid pwp-mb-5">
			<div class="row">
				<div class="col-xs-12 animated fadeInUp">
					<div class="pwp-alert pwp-alert-fail">
						<?php esc_html_e( 'WooCommerce is not active. Please activate WooCommerce in order to use Discounts Master for Woocommerce.', 'discount-master-for-woocommerce' ); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
	?>

	<div class="container-fluid">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<form id="edit-discount" class="tabs-content"
				      data-tabs="discount-steps"
				      data-post_id="<?php echo esc_attr( absint( wp_unslash( $_GET['post_id'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>"
				      data-activate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_activate_discounts' ) ); ?>"
				      data-deactivate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_deactivate_discounts' ) ); ?>"
				      data-populate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_populate_discount_fields' ) ); ?>">
					<div class="tabs pwp-settings-layout">
						<nav class="pwp-settings-sidebar" data-tabs="discount-steps" aria-label="<?php esc_attr_e( 'Discount steps', 'discount-master-for-woocommerce' ); ?>">
							<button type="button" class="pwp-settings-nav-btn active" data-step="1" data-tab="general">
								<span class="dmfwc-step-num" aria-hidden="true">1</span>
								<?php esc_html_e( 'General', 'discount-master-for-woocommerce' ); ?>
							</button>

							<button type="button" class="pwp-settings-nav-btn" data-step="2" data-tab="actions">
								<span class="dmfwc-step-num" aria-hidden="true">2</span>
								<?php esc_html_e( 'Actions', 'discount-master-for-woocommerce' ); ?>
							</button>

							<button type="button" class="pwp-settings-nav-btn" data-step="3" data-tab="conditions">
								<span class="dmfwc-step-num" aria-hidden="true">3</span>
								<?php esc_html_e( 'Conditions', 'discount-master-for-woocommerce' ); ?>
							</button>

							<button type="button" class="pwp-settings-nav-btn" data-step="4" data-tab="display">
								<span class="dmfwc-step-num" aria-hidden="true">4</span>
								<?php esc_html_e( 'Display', 'discount-master-for-woocommerce' ); ?>
							</button>
						</nav>

						<div class="pwp-settings-panels">
							<div class="pwp-tab-content active" data-tab="general">
								<?php include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-general.php' ) ?>
							</div>

							<div class="pwp-tab-content" data-tab="actions">
								<?php include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-actions.php' ) ?>
							</div>

							<div class="pwp-tab-content" data-tab="conditions">
								<?php include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-conditions.php' ) ?>
							</div>

							<div class="pwp-tab-content" data-tab="display">
								<?php include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-display.php' ) ?>
							</div>

							<div class="pwp-field-group pwp-mt-5">
								<?php wp_nonce_field( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_save_discount_nonce', 'save-discount-security' ); ?>
								<button type="submit" id="save-discount-submit" class="pwp-btn pwp-btn-primary" disabled="disabled">
									<?php esc_html_e( 'Save changes', 'discount-master-for-woocommerce' ); ?>
								</button>

								<div class="errors"></div>
							</div>
						</div>
					</div>

				</form>
			</div>
		</div>
	</div>
</div>