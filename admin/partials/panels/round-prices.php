<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$round_prices = (string) get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_round_prices', '' );
?>
<div class="dmfwc-setting" data-panel="round-prices" id="panel-round-prices">
	<div class="dmfwc-setting-head">
		<div class="dmfwc-setting-info">
			<h2 class="m-0"><?php echo esc_html__( 'Round discounted prices', 'discount-master-for-woocommerce' ); ?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'Gives discounted products a clean price, for example 13.33 becomes 13.00 or 12.99.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<?php
				$args = [
					'type'        => 'select',
					'id'          => 'round_prices',
					'name'        => 'round_prices',
					'label'       => esc_html__( 'Round discounted prices', 'discount-master-for-woocommerce' ),
					'value'       => $round_prices,
					'options'     => DMFWC_Helper::get_round_prices_options(),
					'description' => esc_html__( 'Applies to percentage, fixed amount, set price and quantity tier discounts on products. The price never goes below the rule\'s minimum price, past its maximum discount or up to the original price; when it would, the exact price is kept. Buy X get Y and bundle prices are not rounded.', 'discount-master-for-woocommerce' ),
				];

				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</div>
	</div>
</div>
