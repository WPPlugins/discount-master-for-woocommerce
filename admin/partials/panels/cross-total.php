<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$cross_total_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_cross_total_activated', 0 );
?>
<div class="row">
	<div class="col-md-6 col-xs-12 animated fadeInUp" id="panel-cross-total">
		<section class="panel" data-panel="cross-total">
			<header class="panel-header">
				<div class="row bottom-xs end-xs">
					<div class="col-xs-9 start-xs animated fadeInUp">
						<h2 class="m-0"><?php echo esc_html__( 'Cross price total', 'discount-master-for-woocommerce' ); ?></h2>
					</div>
					
					<div class="col-xs-3 bottom-xs animated fadeInUp">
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
					</div>
				</div>
			</header>
		</section>
	</div>
</div>