<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$cross_subtotal_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_cross_subtotal_activated', 0 );
?>
<div class="dmfwc-setting" data-panel="cross-subtotal" id="panel-cross-subtotal">
	<div class="dmfwc-setting-head">
		<?php
		$args = [
			'type'          => 'checkbox',
			'id'            => 'cross_subtotal_activated',
			'name'          => 'cross_subtotal_activated',
			'wrapper_class' => 'switch',
			'checked'       => $cross_subtotal_activated,
		];

		DMFWC_Admin::render_field( $args );
		?>

		<div class="dmfwc-setting-info">
			<h2 class="m-0"><?php echo esc_html__( 'Cross price subtotal', 'discount-master-for-woocommerce' ); ?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'Show the original subtotal with a strikethrough when a discount applies.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>
</div>