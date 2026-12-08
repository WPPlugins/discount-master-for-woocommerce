<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$fee_tax_suffix_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_fee_tax_suffix_activated', 0 );
?>
<div class="dmfwc-setting" data-panel="fee-tax-suffix" id="panel-fee-tax-suffix">
	<div class="dmfwc-setting-head">
		<?php
		$args = [
			'type'          => 'checkbox',
			'id'            => 'fee_tax_suffix_activated',
			'name'          => 'fee_tax_suffix_activated',
			'wrapper_class' => 'switch',
			'checked'       => $fee_tax_suffix_activated,
			'attributes'    => [
				'data-panel_toggle' => 'true',
				'data-panel_target' => 'fee-tax-suffix',
			],
		];

		DMFWC_Admin::render_field( $args );
		?>

		<div class="dmfwc-setting-info">
			<h2 class="m-0" data-panel_toggle="true" data-panel_target="fee-tax-suffix"><?php echo esc_html__( 'Discount row tax suffix', 'discount-master-for-woocommerce' ); ?> <?php
			if( !empty( $fee_tax_suffix_activated ) ) {
				?><svg class="dmfwc-icon dmfwc-icon-chevron-up" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m18 15-6-6-6 6" /></svg><?php
			} else {
				?><svg class="dmfwc-icon dmfwc-icon-chevron-down" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" /></svg><?php
			}
			?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'State the discount amount in both tax units, so a rule set to 10 off the cart total does not read as 8.47.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body<?php echo empty( $fee_tax_suffix_activated ) ? ' hide' : ''; ?>">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<p><?php echo esc_html__( 'Adds a small note beside every discount row in the cart and checkout totals.', 'discount-master-for-woocommerce' ); ?></p>
				<?php
				$args = [
					'type'        => 'text',
					'id'          => 'fee_tax_suffix_custom_text',
					'name'        => 'fee_tax_suffix_custom_text',
					'label'       => esc_html__( 'Custom text', 'discount-master-for-woocommerce' ),
					'value'       => get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_fee_tax_suffix_custom_text' ),
					'description' => esc_html__( 'Leave empty to state whichever amount the row is not already showing. Must contain {price_including_tax} or {price_excluding_tax}, which is replaced with the amount.', 'discount-master-for-woocommerce' ),
					'placeholder' => 'Example: ({price_including_tax} incl. VAT)',
				];

				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</div>
	</div>
</div>
<?php
