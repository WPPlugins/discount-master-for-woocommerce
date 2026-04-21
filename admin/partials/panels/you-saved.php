<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$you_saved_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_activated', 0 );
?>
	<div class="row">
		<div class="col-md-6 col-xs-12 animated fadeInUp" id="panel-you-saved">
			<section class="panel" data-panel="you-saved">
				<header class="panel-header">
					<div class="row bottom-xs end-xs">
						<div class="col-xs-9 start-xs animated fadeInUp">
							<h2 class="m-0" data-panel_toggle="true" data-panel_target="you-saved"><?php echo esc_html__( 'You saved', 'discount-master-for-woocommerce' ); ?> <span class="dashicons dashicons-arrow-down"></span></h2>
						</div>
						
						<div class="col-xs-3 bottom-xs animated fadeInUp">
							<?php
							$args = [
								'type'          => 'checkbox',
								'id'            => 'you_saved_activated',
								'name'          => 'you_saved_activated',
								'wrapper_class' => 'switch',
								'checked'       => $you_saved_activated,
								'attributes'    => [
									'data-panel_toggle' => 'true',
									'data-panel_target' => 'you-saved',
								],
							];
							
							DMFWC_Admin::render_field( $args );
							?>
						</div>
					</div>
				</header>
				
				<div class="panel-content hide height-100 max-height-500 allow-overflow-y">
					<div class="row">
						<div class="col-xs-12 animated fadeInUp">
							<p class="m-b-20"><?php echo esc_html__( 'Show a "You saved" text in cart and checkout pages.', 'discount-master-for-woocommerce' ); ?></p>
							<?php
							$args = [
								'type'        => 'text',
								'id'          => 'you_saved_custom_text',
								'name'        => 'you_saved_custom_text',
								'label'       => esc_html__( 'Custom text', 'discount-master-for-woocommerce' ),
								'value'       => get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_custom_text' ),
								'description' => esc_html__( 'Default text: You saved', 'discount-master-for-woocommerce' ),
								'placeholder' => 'Example: Nice! You saved',
							];
							
							DMFWC_Admin::render_field( $args );
							
							$args = [
								'type'          => 'checkbox',
								'id'            => 'you_saved_round',
								'name'          => 'you_saved_round',
								'wrapper_class' => 'form-group switch',
								'label'         => esc_html__( 'Round', 'discount-master-for-woocommerce' ),
								'checked'       => get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_round' ),
								'description'   => 'Rounded up to the next highest integer',
							];
							
							DMFWC_Admin::render_field( $args );
							?>
						</div>
					</div>
				</div>
				
				<div class="panel-footer hide">
					<div class="row">
						<div class="col-xs-12">
							<div class="form-group flex">
								<button type="submit" class="btn btn-primary" id="dmfwc-settings-submit">
									<?php echo esc_html__( 'Save changes', 'discount-master-for-woocommerce' ); ?>
									
									<span class="loader"></span>
								</button>
								
								<div class="errors"></div>
							</div>
						</div>
					</div>
				</div>
			</section>
		</div>
	</div>
<?php