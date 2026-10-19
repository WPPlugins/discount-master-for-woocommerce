<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$best_discount_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_best_discount_activated', 0 );
?>
<div class="dmfwc-setting" data-panel="best-discount" id="panel-best-discount">
	<div class="dmfwc-setting-head">
		<?php
		$args = [
			'type'          => 'checkbox',
			'id'            => 'best_discount_activated',
			'name'          => 'best_discount_activated',
			'wrapper_class' => 'switch',
			'checked'       => $best_discount_activated,
		];

		DMFWC_Admin::render_field( $args );
		?>

		<div class="dmfwc-setting-info">
			<h2 class="m-0"><?php echo esc_html__( 'Best discount wins', 'discount-master-for-woocommerce' ); ?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'When several discounts match the same product, the shopper gets the lowest price instead of the last discount\'s price. When several cart discounts apply, only the biggest one comes off.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>
</div>
