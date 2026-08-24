<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$cross_total_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_cross_total_activated', 0 );
?>
<div class="dmfwc-setting" data-panel="cross-total" id="panel-cross-total">
	<div class="dmfwc-setting-head">
		<?php
		$args = [
			'type'          => 'checkbox',
			'id'            => 'cross_total_activated',
			'name'          => 'cross_total_activated',
			'wrapper_class' => 'switch',
			'checked'       => $cross_total_activated,
		];

		DMFWC_Admin::render_field( $args );
		?>

		<div class="dmfwc-setting-info">
			<h2 class="m-0"><?php echo esc_html__( 'Cross price total', 'discount-master-for-woocommerce' ); ?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'Show the original order total with a strikethrough when a discount applies.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>
</div>