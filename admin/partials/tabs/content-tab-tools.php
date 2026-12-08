<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.
?>
<div class="dmfwc-tab-content">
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
		<?php
		// Export and import move every rule in and out of the store, so they stay with administrators. Shop managers get the product check.
		$dmfwc_can_move_rules = current_user_can( 'manage_options' );
		?>
		<div class="pwp-settings-layout">
			<nav class="pwp-settings-sidebar">
				<?php if( $dmfwc_can_move_rules ) { ?>
				<button type="button" class="pwp-settings-nav-btn active" data-settings-panel="export">
					<span class="settings-nav-icon"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/></svg></span>
					<?php esc_html_e( 'Export', 'discount-master-for-woocommerce' ); ?>
				</button>
				<button type="button" class="pwp-settings-nav-btn" data-settings-panel="import">
					<span class="settings-nav-icon"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3v12"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 8 5-5 5 5"/></svg></span>
					<?php esc_html_e( 'Import', 'discount-master-for-woocommerce' ); ?>
				</button>
				<?php } ?>
				<button type="button" class="pwp-settings-nav-btn<?php echo $dmfwc_can_move_rules ? '' : ' active'; ?>" data-settings-panel="check">
					<span class="settings-nav-icon"><svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg></span>
					<?php esc_html_e( 'Product check', 'discount-master-for-woocommerce' ); ?>
				</button>
			</nav>

			<div class="pwp-settings-panels">
				<?php if( $dmfwc_can_move_rules ) { ?>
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

							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="dmfwc_export_discounts" />
								<?php wp_nonce_field( DMFWC::$DMFWC_PLUGIN_SLUG . '_export_discounts' ); ?>
								<button type="submit" class="pwp-btn pwp-btn-primary" id="export-discounts">
									<?php esc_html_e( 'Export as CSV', 'discount-master-for-woocommerce' ); ?>
								</button>
							</form>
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
				<?php } ?>
				<div id="settings-panel-check" class="pwp-settings-panel<?php echo $dmfwc_can_move_rules ? '' : ' active'; ?>">
					<section class="pwp-form-card dmfwc-rule-checker" data-check_security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_check_product_rules' ) ); ?>">
						<header class="pwp-form-card-head">
							<svg class="dmfwc-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
							<h3><?php esc_html_e( 'Why is my rule not applying?', 'discount-master-for-woocommerce' ); ?></h3>
						</header>

						<div class="pwp-form-card-body">
							<p class="pwp-field-desc"><?php esc_html_e( 'Pick a product and see which rules pick it up and which condition stopped the others. The product is checked as if it were the only item in the cart.', 'discount-master-for-woocommerce' ); ?></p>

							<div class="pwp-field-group flex flex-column">
								<input type="hidden" class="dmfwc-checker-product" />

								<label class="pwp-field-label">
									<?php esc_html_e( 'Product', 'discount-master-for-woocommerce' ); ?>
									<span class="show-all-results pwp-badge pwp-badge-success"><?php esc_html_e( 'Show all', 'discount-master-for-woocommerce' ); ?></span>
								</label>

								<input type="search" data-callback="search" data-search="products" data-delay="500" data-multiple="false" data-security="<?php echo esc_attr( wp_create_nonce( DMFWC::$DMFWC_PLUGIN_SLUG . '_ajax_get_products' ) ); ?>" />

								<div class="search-results"></div>

								<ul class="selected-values"></ul>
							</div>

							<div class="pwp-field-group">
								<button type="button" class="pwp-btn pwp-btn-primary dmfwc-checker-run">
									<?php esc_html_e( 'Check product', 'discount-master-for-woocommerce' ); ?>
								</button>
							</div>

							<div class="dmfwc-checker-results" aria-live="polite"></div>
						</div>
					</section>
				</div>
			</div>
		</div>
	</div>
</div>
