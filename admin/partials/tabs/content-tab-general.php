<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.
?>
<section class="pwp-form-card">
	<header class="pwp-form-card-head">
		<div class="row animated fadeInUp">
			<div class="col-xs-4">
				<h2 class="m-0"><?php esc_html_e( 'General', 'discount-master-for-woocommerce' ); ?></h2>
			</div>
			
			<div class="col-xs-8 row reverse middle-xs">
				<?php
				$args = [
					'type'          => 'checkbox',
					'id'            => 'discount_activated',
					'name'          => 'discount_activated',
					'wrapper_class' => 'switch middle-xs',
					'label'         => __( 'Activate discount', 'discount-master-for-woocommerce' ),
					'label_class'   => 'inline',
					'value'         => 0,
				];
				
				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</div>
	</header>
	
	<?php
	/*
	 * No .row > .col-xs-12 wrapper around the whole body. .pwp-form-card-body is
	 * a 20px-gap flex column, and that gap only reaches its direct children - so
	 * wrapping everything in one column handed the gap a single child and left
	 * the fields inside it stacked flush against each other. The fields sit
	 * directly in the body instead, and the gap owns the vertical rhythm; the
	 * .m-t-* helpers are gone for the same reason (they beat the
	 * `.pwp-form-card-body > * { margin-block: 0 }` reset on ID specificity and
	 * stacked on top of the gap - which is how the body's 22px padding read as
	 * 42px at the top).
	 */
	?>
	<article class="pwp-form-card-body">
		<?php
		$args = [
			'type'        => 'text',
			'name'        => 'post_title',
			'id'          => 'post_title',
			'label'       => __( 'Discount title', 'discount-master-for-woocommerce' ),
			'placeholder' => __( 'Enter discount title', 'discount-master-for-woocommerce' ),
		];

		DMFWC_Admin::render_field( $args );
		?>
		<?php
		/*
		 * A plain textarea rather than wp_editor(). TinyMCE renders its writing area in an
		 * iframe, which the .pwp-app theme classes and --pwp-* tokens cannot reach, so the
		 * field stayed white while the rest of the screen was in dark mode. The allowed
		 * markup is a short list either way (see DMFWC_Admin::get_allowed_description_html(),
		 * which is what wp_kses() enforces on save), so the tag list is spelled out in the
		 * field description instead of being hidden behind a toolbar.
		 */
		$allowed_tags = array_map(
			static function( string $tag ): string {
				return '<code>&lt;' . $tag . '&gt;</code>';
			},
			array_keys( DMFWC_Admin::get_allowed_description_html() )
		);

		$args = [
			'type'        => 'textarea',
			'name'        => 'post_content',
			'id'          => 'post_content',
			'label'       => __( 'Discount description', 'discount-master-for-woocommerce' ),
			'placeholder' => __( 'Shown to customers, e.g. 10% off products on Jewish New Year!', 'discount-master-for-woocommerce' ),
			'description' => sprintf(
				/* translators: %s: comma-separated list of allowed HTML tags, each wrapped in <code>. */
				__( 'Basic HTML is allowed for styling: %s.', 'discount-master-for-woocommerce' ),
				implode( ', ', $allowed_tags )
			),
		];

		DMFWC_Admin::render_field( $args );
		?>

		<div class="row animated fadeInUp">
			<?php
			$args = [
				'type'          => 'text',
				'name'          => 'discount_start_date',
				'id'            => 'discount_start_date',
				'class'         => 'flatpickr',
				'wrapper_class' => 'col-sm-6 col-xs-12',
				'label'         => __( 'Discount start date', 'discount-master-for-woocommerce' ),
				'placeholder'   => __( 'Select start date', 'discount-master-for-woocommerce' ),
			];
			DMFWC_Admin::render_field( $args );

			$args = [
				'type'          => 'text',
				'name'          => 'discount_end_date',
				'id'            => 'discount_end_date',
				'class'         => 'flatpickr',
				'wrapper_class' => 'col-sm-6 col-xs-12',
				'label'         => __( 'Discount end date', 'discount-master-for-woocommerce' ),
				'placeholder'   => __( 'Select end date', 'discount-master-for-woocommerce' ),
			];
			DMFWC_Admin::render_field( $args );
			?>
		</div>

		<div class="row animated fadeInUp">
			<?php
			$args = [
				'type'          => 'textarea',
				'name'          => 'discount_notes',
				'id'            => 'discount_notes',
				'wrapper_class' => 'col-xs-12',
				'label'         => __( 'Internal notes', 'discount-master-for-woocommerce' ),
				'placeholder'   => __( 'Admin-only notes about this discount rule…', 'discount-master-for-woocommerce' ),
				'description'   => __( 'Not shown to customers.', 'discount-master-for-woocommerce' ),
			];
			DMFWC_Admin::render_field( $args );
			?>
		</div>

		<div class="row animated fadeInUp">
			<?php
			$args = [
				'type'          => 'select',
				'name'          => 'discount_on_sale_products',
				'id'            => 'discount_on_sale_products',
				'wrapper_class' => 'col-xs-12',
				'label'         => __( 'Products already on sale', 'discount-master-for-woocommerce' ),
				'description'   => __( 'Included means this discount comes off the sale price, so a 10% rule turns a 32.00 product on sale at 26.00 into 23.40. Excluded leaves the sale price alone. Leave on the global setting unless this rule needs to differ.', 'discount-master-for-woocommerce' ),
				'options'       => DMFWC_Helper::get_on_sale_policy_options(),
				'value'         => '',
			];
			DMFWC_Admin::render_field( $args );
			?>
		</div>

		<div class="row animated fadeInUp">
			<?php
			$args = [
				'type'          => 'checkbox',
				'name'          => 'discount_stop_processing',
				'id'            => 'discount_stop_processing',
				'wrapper_class' => 'col-xs-12',
				'label'         => __( 'Stop processing other rules after this one applies', 'discount-master-for-woocommerce' ),
				'description'   => __( 'When checked, no further discount rules will be evaluated once this rule is applied.', 'discount-master-for-woocommerce' ),
				'value'         => 0,
			];
			DMFWC_Admin::render_field( $args );
			?>
		</div>
	</article>
	
	<footer class="pwp-form-card-foot">
		<div class="row animated fadeInUp">
			<div class="col-xs-12 end-xs">
				<div class="pwp-field-group">
					<button class="pwp-btn pwp-btn-secondary btn-next">
						<?php esc_html_e( 'Next', 'discount-master-for-woocommerce' ); ?>
					</button>
				</div>
			</div>
		</div>
	</footer>
</section>