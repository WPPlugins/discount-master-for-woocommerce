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
		/*
		 * The fields are grouped so the screen reads as four short blocks rather than one long
		 * column. Each .dmfwc-form-section is a flex column with its own gap, standing in for the
		 * body's gap that only reaches direct children. Advanced is a native <details>, closed by
		 * default; dmfwc-admin.js counts the fields in it that differ from their defaults and shows
		 * the count on the summary, so a changed setting is never hidden without a trace.
		 */
		?>
		<div class="dmfwc-form-section">
			<h3 class="dmfwc-form-section-title"><?php esc_html_e( 'Basics', 'discount-master-for-woocommerce' ); ?></h3>

			<?php
			$args = [
				'type'        => 'text',
				'name'        => 'post_title',
				'id'          => 'post_title',
				'label'       => __( 'Discount title', 'discount-master-for-woocommerce' ),
				'placeholder' => __( 'Enter discount title', 'discount-master-for-woocommerce' ),
			];

			DMFWC_Admin::render_field( $args );

			/*
			 * A plain textarea rather than wp_editor(). TinyMCE renders its writing area in an
			 * iframe, which the .pwp-app theme classes and --pwp-* tokens cannot reach, so the
			 * field stayed white while the rest of the screen was in dark mode. The allowed
			 * markup is a short list either way (see DMFWC_Admin::get_allowed_description_html(),
			 * which is what wp_kses() enforces on save), so the tag list is spelled out in the
			 * label hint instead of being hidden behind a toolbar.
			 */
			$allowed_tags = array_map(
				static function( string $tag ): string {
					return '<' . $tag . '>';
				},
				array_keys( DMFWC_Admin::get_allowed_description_html() )
			);

			$args = [
				'type'        => 'textarea',
				'name'        => 'post_content',
				'id'          => 'post_content',
				'class'       => 'dmfwc-autogrow',
				'label'       => __( 'Discount description', 'discount-master-for-woocommerce' ),
				'placeholder' => __( 'Shown to customers, e.g. 10% off products on Jewish New Year!', 'discount-master-for-woocommerce' ),
				'attributes'  => [
					'rows' => 2,
				],
				'hint'        => sprintf(
					/* translators: %s: comma-separated list of allowed HTML tags. */
					__( 'Allowed tags: %s', 'discount-master-for-woocommerce' ),
					implode( ', ', $allowed_tags )
				),
				'description' => __( 'Basic HTML is allowed.', 'discount-master-for-woocommerce' ),
			];

			DMFWC_Admin::render_field( $args );
			?>
		</div>

		<div class="dmfwc-form-section">
			<h3 class="dmfwc-form-section-title"><?php esc_html_e( 'Schedule', 'discount-master-for-woocommerce' ); ?></h3>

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
		</div>

		<div class="dmfwc-form-section">
			<h3 class="dmfwc-form-section-title"><?php esc_html_e( 'Limits', 'discount-master-for-woocommerce' ); ?></h3>

			<?php
			/*
			 * One row for every limit. The fields use .col-sm so they share the row evenly however
			 * many there are: the usage limit fills it alone, and add-on fields rendered on the
			 * hook below land beside it. A hooked field must not open a .row of its own.
			 */
			?>
			<div class="row animated fadeInUp">
				<?php
				$args = [
					'type'          => 'text',
					'name'          => 'discount_usage_limit',
					'id'            => 'discount_usage_limit',
					'class'         => 'only-numeric',
					'wrapper_class' => 'col-sm col-xs-12',
					'label'         => __( 'Usage limit', 'discount-master-for-woocommerce' ),
					'placeholder'   => __( 'Unlimited', 'discount-master-for-woocommerce' ),
					'attributes'    => [
						'inputmode' => 'numeric',
					],
					'hint'          => __( 'How many orders can use this discount in total.', 'discount-master-for-woocommerce' ),
					'value'         => '',
				];
				DMFWC_Admin::render_field( $args );

				do_action( 'dmfwc_after_fields_usage_limit' );
				?>
			</div>

			<p class="pwp-field-desc m-0"><?php esc_html_e( 'Leave empty for no limit.', 'discount-master-for-woocommerce' ); ?></p>
		</div>

		<details class="dmfwc-form-section dmfwc-form-advanced">
			<summary class="dmfwc-form-section-title">
				<?php esc_html_e( 'Advanced', 'discount-master-for-woocommerce' ); ?>
				<span class="pwp-badge pwp-badge-primary dmfwc-form-advanced-count" hidden></span>
			</summary>

			<div class="dmfwc-form-section-body">
				<?php
				$args = [
					'type'        => 'select',
					'name'        => 'discount_on_sale_products',
					'id'          => 'discount_on_sale_products',
					'label'       => __( 'Products already on sale', 'discount-master-for-woocommerce' ),
					'description' => __( 'Whether this discount also comes off a sale price. Leave on the global setting unless this rule needs to differ.', 'discount-master-for-woocommerce' ),
					'options'     => DMFWC_Helper::get_on_sale_policy_options(),
					'value'       => '',
				];
				DMFWC_Admin::render_field( $args );

				$stop_processing_description = __( 'When checked, no further discount rules will be evaluated once this rule is applied.', 'discount-master-for-woocommerce' );

				if( DMFWC_Helper::best_discount_wins() ) {
					$stop_processing_description .= ' ' . __( 'Best discount wins is on, so discounts below this one are never compared with it.', 'discount-master-for-woocommerce' );
				}

				$args = [
					'type'        => 'checkbox',
					'name'        => 'discount_stop_processing',
					'id'          => 'discount_stop_processing',
					'label'       => __( 'Stop processing other rules after this one applies', 'discount-master-for-woocommerce' ),
					'description' => $stop_processing_description,
					'value'       => 0,
				];
				DMFWC_Admin::render_field( $args );

				$args = [
					'type'        => 'checkbox',
					'name'        => 'discount_include_subcategories',
					'id'          => 'discount_include_subcategories',
					'label'       => __( 'Include subcategories', 'discount-master-for-woocommerce' ),
					'description' => __( 'When checked, a category picked in this rule\'s conditions or discount targets also covers the products in its subcategories. Off by default: only the categories you pick are used.', 'discount-master-for-woocommerce' ),
					'value'       => 0,
				];
				DMFWC_Admin::render_field( $args );

				$args = [
					'type'        => 'checkbox',
					'name'        => 'discount_block_coupons',
					'id'          => 'discount_block_coupons',
					'label'       => __( 'Block coupon codes while this rule applies', 'discount-master-for-woocommerce' ),
					'description' => __( 'When checked, shoppers cannot add a coupon code while this discount applies, and a coupon already in the cart is removed.', 'discount-master-for-woocommerce' ),
					'value'       => 0,
				];
				DMFWC_Admin::render_field( $args );

				$args = [
					'type'        => 'textarea',
					'name'        => 'discount_notes',
					'id'          => 'discount_notes',
					'class'       => 'dmfwc-autogrow',
					'label'       => __( 'Internal notes', 'discount-master-for-woocommerce' ),
					'placeholder' => __( 'Admin-only notes about this discount rule…', 'discount-master-for-woocommerce' ),
					'attributes'  => [
						'rows' => 2,
					],
					'description' => __( 'Not shown to customers.', 'discount-master-for-woocommerce' ),
				];
				DMFWC_Admin::render_field( $args );
				?>
			</div>
		</details>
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