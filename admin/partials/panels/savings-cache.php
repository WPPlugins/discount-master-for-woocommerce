<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$savings_cache_duration = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_savings_cache_duration', HOUR_IN_SECONDS );
?>
<div class="dmfwc-setting" data-panel="savings-cache" id="panel-savings-cache">
	<div class="dmfwc-setting-head">
		<div class="dmfwc-setting-info">
			<h2 class="m-0"><?php echo esc_html__( 'Dashboard data refresh', 'discount-master-for-woocommerce' ); ?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'How often the Customer Savings and Discounted Orders cards recalculate.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body height-100 max-height-500 allow-overflow-y">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<?php
				$args = [
					'type'        => 'select',
					'id'          => 'savings_cache_duration',
					'name'        => 'savings_cache_duration',
					'label'       => esc_html__( 'Refresh interval', 'discount-master-for-woocommerce' ),
					'value'       => $savings_cache_duration,
					'options'     => DMFWC_Helper::get_savings_cache_duration_options(),
					'description' => esc_html__( 'Lower values keep the numbers fresher but query the orders table more often.', 'discount-master-for-woocommerce' ),
				];

				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</div>
	</div>
</div>
