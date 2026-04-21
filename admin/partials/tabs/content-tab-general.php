<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.
?>
<section class="panel">
	<header class="panel-header">
		<div class="row animated fadeInUp">
			<div class="col-xs-4">
				<h2><?php esc_html_e( 'General', 'discount-master-for-woocommerce' ); ?></h2>
			</div>
			
			<div class="col-xs-8 row reverse middle-xs">
				<?php
				$args = [
					'type'          => 'checkbox',
					'id'            => 'discount_activated',
					'name'          => 'discount_activated',
					'wrapper_class' => 'form-group switch middle-xs',
					'label'         => __( 'Activate discount', 'discount-master-for-woocommerce' ),
					'label_class'   => 'inline',
					'value'         => 0,
				];
				
				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</div>
	</header>
	
	<article class="panel-content">
		<div class="row m-t-20 animated fadeInUp">
			
			<div class="col-xs-12">
				<?php
				$args = [
					'type'        => 'text',
					'name'        => 'post_title',
					'label'       => __( 'Discount title', 'discount-master-for-woocommerce' ),
					'placeholder' => __( 'Enter discount title', 'discount-master-for-woocommerce' ),
				];
				
				DMFWC_Admin::render_field( $args );
				?>
				<div class="form-group">
					<label for="post-description"><?php esc_html_e( 'Discount description', 'discount-master-for-woocommerce' ); ?></label>
					<?php
					$settings = [
						'textarea_name' => DMFWC::$DMFWC_PLUGIN_SLUG . '_post_content',
						'textarea_rows' => 5,
						'media_buttons' => false,
						'teeny'         => true,
						'quicktags'     => false,
					];
					
					wp_editor( '', DMFWC::$DMFWC_PLUGIN_SLUG . '_post_content', $settings );
					
					?>
				</div>
				
				<div class="row animated fadeInUp">
					<?php
					$args = [
						'type'          => 'text',
						'name'          => 'discount_start_date',
						'class'         => 'flatpickr',
						'wrapper_class' => 'col-sm-6 col-xs-12',
						'label'         => __( 'Discount start date', 'discount-master-for-woocommerce' ),
						'placeholder'   => __( 'Select start date', 'discount-master-for-woocommerce' ),
					];
					DMFWC_Admin::render_field( $args );

					$args = [
						'type'          => 'text',
						'name'          => 'discount_end_date',
						'class'         => 'flatpickr',
						'wrapper_class' => 'col-sm-6 col-xs-12',
						'label'         => __( 'Discount end date', 'discount-master-for-woocommerce' ),
						'placeholder'   => __( 'Select end date', 'discount-master-for-woocommerce' ),
					];
					DMFWC_Admin::render_field( $args );
					?>
				</div>

				<div class="row animated fadeInUp m-t-10">
					<?php
					$args = [
						'type'          => 'textarea',
						'name'          => 'discount_notes',
						'wrapper_class' => 'col-xs-12',
						'label'         => __( 'Internal notes', 'discount-master-for-woocommerce' ),
						'placeholder'   => __( 'Admin-only notes about this discount rule…', 'discount-master-for-woocommerce' ),
						'description'   => __( 'Not shown to customers.', 'discount-master-for-woocommerce' ),
					];
					DMFWC_Admin::render_field( $args );
					?>
				</div>

				<div class="row animated fadeInUp m-t-10">
					<?php
					$args = [
						'type'          => 'checkbox',
						'name'          => 'discount_stop_processing',
						'id'            => 'discount_stop_processing',
						'wrapper_class' => 'col-xs-12 form-group',
						'label'         => __( 'Stop processing other rules after this one applies', 'discount-master-for-woocommerce' ),
						'description'   => __( 'When checked, no further discount rules will be evaluated once this rule is applied.', 'discount-master-for-woocommerce' ),
						'value'         => 0,
					];
					DMFWC_Admin::render_field( $args );
					?>
				</div>
			</div>
		</div>
	</article>
	
	<footer class="panel-footer">
		<div class="row animated fadeInUp">
			<div class="col-xs-12 end-xs">
				<div class="form-group">
					<button class="btn btn-primary btn-next">
						<?php esc_html_e( 'Next', 'discount-master-for-woocommerce' ); ?>
					</button>
				</div>
			</div>
		</div>
	</footer>
</section>