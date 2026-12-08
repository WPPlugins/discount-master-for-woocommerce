<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$attribution_model  = DMFWC_Attribution::get_model();
$attribution_window = DMFWC_Attribution::get_window();
?>
<div class="dmfwc-setting" data-panel="attribution" id="panel-attribution">
	<div class="dmfwc-setting-head">
		<div class="dmfwc-setting-info">
			<h2 class="m-0"><?php echo esc_html__( 'Visitor attribution', 'discount-master-for-woocommerce' ); ?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'Controls how the URL conditions decide which visit a shopper should be credited to.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<?php
				$args = [
					'type'        => 'select',
					'id'          => 'attribution_model',
					'name'        => 'attribution_model',
					'label'       => esc_html__( 'Attribution model', 'discount-master-for-woocommerce' ),
					'value'       => $attribution_model,
					'options'     => DMFWC_Attribution::get_model_options(),
					'description' => esc_html__( 'First touch credits the visit that first brought the shopper to the store. Last touch credits the most recent one.', 'discount-master-for-woocommerce' ),
				];

				DMFWC_Admin::render_field( $args );
				?>
			</div>

			<div class="col-xs-12 animated fadeInUp">
				<?php
				$args = [
					'type'        => 'select',
					'id'          => 'attribution_window',
					'name'        => 'attribution_window',
					'label'       => esc_html__( 'Attribution window', 'discount-master-for-woocommerce' ),
					'value'       => $attribution_window,
					'options'     => DMFWC_Attribution::get_window_options(),
					'description' => esc_html__( 'How long a recorded visit stays eligible for a discount. Both settings apply the moment they are saved, without needing a cache purge.', 'discount-master-for-woocommerce' ),
				];

				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</div>
	</div>
</div>
