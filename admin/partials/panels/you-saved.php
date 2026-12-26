<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$you_saved_activated = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_activated', 0 );
?>
<div class="dmfwc-setting" data-panel="you-saved" id="panel-you-saved">
	<div class="dmfwc-setting-head">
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

		<div class="dmfwc-setting-info">
			<h2 class="m-0" data-panel_toggle="true" data-panel_target="you-saved"><?php echo esc_html__( 'You saved', 'discount-master-for-woocommerce' ); ?> <?php if ( ! empty( $you_saved_activated ) ) : ?><svg class="dmfwc-icon dmfwc-icon-chevron-up" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m18 15-6-6-6 6"/></svg><?php else : ?><svg class="dmfwc-icon dmfwc-icon-chevron-down" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg><?php endif; ?></h2>
			<p class="dmfwc-setting-desc"><?php echo esc_html__( 'Show customers how much they saved in the cart and at checkout.', 'discount-master-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="pwp-form-card-body<?php echo ! empty( $you_saved_activated ) ? '' : ' hide'; ?>">
		<div class="row">
			<div class="col-xs-12 animated fadeInUp">
				<p><?php echo esc_html__( 'Show a "You saved" text in cart and checkout pages, on the thank-you page, in My Account orders and in emails.', 'discount-master-for-woocommerce' ); ?></p>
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
					'wrapper_class' => 'switch',
					'label'         => esc_html__( 'Round', 'discount-master-for-woocommerce' ),
					'checked'       => get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_round' ),
					'description'   => esc_html__( 'Rounded up to the next highest integer', 'discount-master-for-woocommerce' ),
				];

				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</div>
	</div>
</div>
<?php