<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}

include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-header.php' );

?>
<div id="content">
	<header class="page-header m-b-30">
		<div class="row bottom-xs">
			<div class="col-xs-12 animated fadeInUp">
				<h1 class="m-0"><?php esc_html_e( 'Settings', 'discount-master-for-woocommerce' ); ?></h1>
				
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
			</div>
		</div>
	</header>
	
	<div class="container-fluid">
		<form id="dmfwc-settings-form" data-save_settings_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_save_settings' ) ); ?>">
			<?php do_action( DMFWC::$DMFWC_PLUGIN_SLUG . '_settings_tab_content' ); ?>
		</form>
	</div>
</div>