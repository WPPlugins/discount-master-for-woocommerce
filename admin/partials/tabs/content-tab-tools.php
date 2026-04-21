<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

include( DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-header.php' );
?>
<div id="content">
	<header class="page-header m-b-30">
		<div class="row bottom-xs">
			<div class="col-xs-12 animated fadeInUp">
				<h1><?php esc_html_e( 'Tools', 'discount-master-for-woocommerce' ); ?></h1>
				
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
		<div class="row">
			<div class="col-sm-6 col-xs-12 animated fadeInUp">
				<section class="panel">
					<header class="panel-header">
						<div class="row">
							<div class="col-sm-6 col-xs-12 animated fadeInUp">
								<h2 class="m-0"><?php esc_html_e( 'Export discounts', 'discount-master-for-woocommerce' ); ?></h2>
							</div>
						</div>
					</header>
					
					<div class="panel-content">
						<p>
							<?php
							$args = [
								'post_status'            => 'any',
								'fields'                 => 'ids',
								'no_found_rows'          => true,
								'update_post_meta_cache' => false,
								'update_post_term_cache' => false,
							];
							
							$discounts = DMFWC_Helper::get_discounts( $args );
							$count     = count( $discounts );
							/* translators: %d is the number of discounts */
							$pattern = _n( 'You have %d discount.', 'You have %d discounts.', $count, 'discount-master-for-woocommerce' );
							
							printf( wp_kses_post( $pattern ), wp_kses_post( $count ) );
							?>
						</p>
						
						<button class="btn btn-primary" id="export-discounts" data-security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_export_discounts' ) ); ?>">
							<?php esc_html_e( 'Export as CSV', 'discount-master-for-woocommerce' ); ?>
							<span class="loader"></span>
						</button>
						
						<div class="export-results"></div>
					</div>
				</section>
			</div>
			
			<div class="col-sm-6 col-xs-12 animated fadeInUp">
				<section class="panel">
					<header class="panel-header">
						<div class="row">
							<div class="col-sm-6 col-xs-12 animated fadeInUp">
								<h2 class="m-0"><?php esc_html_e( 'Import discounts', 'discount-master-for-woocommerce' ); ?></h2>
							</div>
						</div>
					</header>
					
					<div class="panel-content">
						<form id="form-import-discounts" enctype="multipart/form-data">
							<div class="row">
								<div class="col-xs-12">
									<?php
									$args = [
										'type'        => 'file',
										'id'          => 'import-discounts-file',
										'name'        => 'import_discounts_file',
										'class'       => 'form-control',
										'label'       => __( 'Select file', 'discount-master-for-woocommerce' ),
										'attributes'  => [
											'accept' => '.csv',
										],
										'description' => __( 'Select a CSV file to import discounts.', 'discount-master-for-woocommerce' ),
									];
									
									DMFWC_Admin::render_field( $args );
									?>
								</div>
							</div>
							
							<button class="btn btn-primary m-t-10" id="import-discounts" data-security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_import_discounts' ) ); ?>">
								<?php esc_html_e( 'Import CSV', 'discount-master-for-woocommerce' ); ?>
								<span class="loader"></span>
							</button>
							
							<div class="row">
								<div class="col-xs-12">
									<div class="import-results"></div>
								</div>
							</div>
						</form>
					</div>
				</section>
			</div>
		</div>
	</div>
</div>