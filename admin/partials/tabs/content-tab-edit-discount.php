<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}

if( !current_user_can( 'edit_posts' ) ) {
	return;
}
?>
<div id="content">
	<header class="page-header m-b-30">
		<div class="row bottom-xs">
			<div class="col-xs-12 animated fadeInUp">
				<h1><?php esc_html_e( 'Edit Discount', 'discount-master-for-woocommerce' ); ?></h1>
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
	
	<div class="container-fluid m-b-10">
		<div class="row">
			<nav class="tabs-steps" data-tabs="discount-steps">
				<ul>
					<li class="active" data-step="1" data-tab="general">
						<?php esc_html_e( 'General', 'discount-master-for-woocommerce' ); ?>
					</li>
					
					<li data-step="2" data-tab="actions">
						<?php esc_html_e( 'Actions', 'discount-master-for-woocommerce' ); ?>
					</li>
					
					<li data-step="3" data-tab="conditions">
						<?php esc_html_e( 'Conditions', 'discount-master-for-woocommerce' ); ?>
					</li>
					
					<li data-step="4" data-tab="display">
						<?php esc_html_e( 'Display', 'discount-master-for-woocommerce' ); ?>
					</li>
				</ul>
			</nav>
		</div>
	</div>
	
	<div class="container-fluid">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<form id="edit-discount" class="tabs-content"
				      data-tabs="discount-steps"
				      data-post_id="<?php echo esc_attr( absint( wp_unslash( $_GET['post_id'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>"
				      data-activate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_activate_discounts' ) ); ?>"
				      data-deactivate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_deactivate_discounts' ) ); ?>"
				      data-populate_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_populate_discount_fields' ) ); ?>">
					<div class="tabs">
						<div class="tab-content active" data-tab="general">
							<?php include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-general.php' ) ?>
						</div>
						
						<div class="tab-content" data-tab="actions">
							<?php include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-actions.php' ) ?>
						</div>
						
						<div class="tab-content" data-tab="conditions">
							<?php include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-conditions.php' ) ?>
						</div>
						
						<div class="tab-content" data-tab="display">
							<?php include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/tabs/content-tab-display.php' ) ?>
						</div>
						
						<div class="form-group m-t-20">
							<?php wp_nonce_field( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_save_discount_nonce', 'save-discount-security' ); ?>
							<button type="submit" id="save-discount-submit" class="btn btn-primary" disabled="disabled">
								<?php esc_html_e( 'Save changes', 'discount-master-for-woocommerce' ); ?>
								
								<span class="loader"></span>
							</button>
							
							<div class="errors"></div>
						</div>
					</div>
					
					<span class="loader"></span>
				</form>
			</div>
		</div>
	</div>
</div>