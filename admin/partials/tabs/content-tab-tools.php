<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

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
		<div class="pwp-settings-layout">
			<nav class="pwp-settings-sidebar">
				<button type="button" class="pwp-settings-nav-btn active" data-settings-panel="export">
					<span class="settings-nav-icon"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/></svg></span>
					<?php esc_html_e( 'Export', 'discount-master-for-woocommerce' ); ?>
				</button>
				<button type="button" class="pwp-settings-nav-btn" data-settings-panel="import">
					<span class="settings-nav-icon"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3v12"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 8 5-5 5 5"/></svg></span>
					<?php esc_html_e( 'Import', 'discount-master-for-woocommerce' ); ?>
				</button>
			</nav>

			<div class="pwp-settings-panels">
				<div id="settings-panel-export" class="pwp-settings-panel active">
					<section class="pwp-form-card">
						<header class="pwp-form-card-head">
							<svg class="dmfwc-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/></svg>
							<h3><?php esc_html_e( 'Export discounts', 'discount-master-for-woocommerce' ); ?></h3>
						</header>

						<div class="pwp-form-card-body">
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

							<button class="pwp-btn pwp-btn-primary" id="export-discounts" data-security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_export_discounts' ) ); ?>">
								<?php esc_html_e( 'Export as CSV', 'discount-master-for-woocommerce' ); ?>
							</button>

							<div class="export-results"></div>
						</div>
					</section>
				</div>

				<div id="settings-panel-import" class="pwp-settings-panel">
					<section class="pwp-form-card">
						<header class="pwp-form-card-head">
							<svg class="dmfwc-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3v12"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 8 5-5 5 5"/></svg>
							<h3><?php esc_html_e( 'Import discounts', 'discount-master-for-woocommerce' ); ?></h3>
						</header>

						<div class="pwp-form-card-body">
							<p><?php esc_html_e( 'Select a CSV file to import discounts.', 'discount-master-for-woocommerce' ); ?></p>

							<form id="form-import-discounts" enctype="multipart/form-data">
								<div class="import-settings-wrapper">
									<div class="pwp-field-group pwp-mb-5">
										<label for="dmfwc_import-discounts-file" class="pwp-btn-secondary pwp-file-input-label"><?php esc_html_e( 'Select file', 'discount-master-for-woocommerce' ); ?></label>
										<input type="file" name="dmfwc_import_discounts_file" id="dmfwc_import-discounts-file" accept=".csv" />
										<div class="file-name"></div>
									</div>

									<button class="pwp-btn pwp-btn-primary" id="import-discounts" data-security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_import_discounts' ) ); ?>">
										<?php esc_html_e( 'Import CSV', 'discount-master-for-woocommerce' ); ?>
									</button>
								</div>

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
</div>
<?php include DMFWC::$DMFWC_PLUGIN_DIR_PATH . 'admin/partials/content-dmfwc-footer.php'; ?>
