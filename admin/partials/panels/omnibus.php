<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$omnibus_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_activated', 0 );
?>
<div class="dmfwc-setting" data-panel="omnibus" id="panel-omnibus">
	<div class="dmfwc-setting-head">
		<?php
		$args = [
			'type'          => 'checkbox',
			'id'            => 'omnibus_activated',
			'name'          => 'omnibus_activated',
			'wrapper_class' => 'switch',
			'checked'       => $omnibus_activated,
			'attributes'    => [
				'data-panel_toggle' => 'true',
				'data-panel_target' => 'omnibus',
			],
		];

		DMFWC_Admin::render_field( $args );
		?>

		<div class="dmfwc-setting-info">
			<h2 class="m-0" data-panel_toggle="true" data-panel_target="omnibus"><?php echo esc_html__( 'Lowest price in the last 30 days', 'discount-master-for-woocommerce' ); ?> <?php if ( ! empty( $omnibus_activated ) ) : ?><svg class="dmfwc-icon dmfwc-icon-chevron-up" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m18 15-6-6-6 6"/></svg><?php else : ?><svg class="dmfwc-icon dmfwc-icon-chevron-down" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg><?php endif; ?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'Show the lowest price of the last 30 days next to a reduced price, as EU price reduction rules (Omnibus) require.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body<?php echo ! empty( $omnibus_activated ) ? '' : ' hide'; ?>">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<p><?php echo esc_html__( 'Once on, the plugin starts keeping a short price history for each product. A note appears only when a product has an earlier price to quote, so it fills in over the first days after you switch it on.', 'discount-master-for-woocommerce' ); ?></p>
				<?php
				$args = [
					'type'        => 'text',
					'id'          => 'omnibus_custom_text',
					'name'        => 'omnibus_custom_text',
					'label'       => esc_html__( 'Custom text', 'discount-master-for-woocommerce' ),
					'value'       => get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_omnibus_custom_text' ),
					'description' => esc_html__( 'Default text: Lowest price in the last 30 days:', 'discount-master-for-woocommerce' ),
					'placeholder' => 'Example: Lowest price in the last 30 days:',
				];

				DMFWC_Admin::render_field( $args );

				?>
			</div>
		</div>
	</div>
</div>
<?php