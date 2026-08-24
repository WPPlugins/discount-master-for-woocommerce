<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$on_sale_products = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_on_sale_products', 'include' );
?>
<div class="dmfwc-setting" data-panel="on-sale-products" id="panel-on-sale-products">
	<div class="dmfwc-setting-head">
		<div class="dmfwc-setting-info">
			<h2 class="m-0"><?php echo esc_html__( 'Products already on sale', 'discount-master-for-woocommerce' ); ?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'What happens by default when a discount rule reaches a product WooCommerce already has on sale.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body height-100 max-height-500 allow-overflow-y">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<?php
				$args = [
					'type'        => 'select',
					'id'          => 'on_sale_products',
					'name'        => 'on_sale_products',
					'label'       => esc_html__( 'Default for all discounts', 'discount-master-for-woocommerce' ),
					'value'       => $on_sale_products,
					'options'     => DMFWC_Helper::get_global_on_sale_policy_options(),
					'description' => esc_html__( 'Included means the discount comes off the sale price, so a 10% rule turns a 32.00 product on sale at 26.00 into 23.40. Excluded leaves the sale price alone. Any individual discount can override this from its General tab.', 'discount-master-for-woocommerce' ),
				];

				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</div>
	</div>
</div>
