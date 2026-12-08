<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Confirmation modal shown when a new discount is saved with the
 * "Activate discount" switch off.
 *
 * Included from admin/partials/tabs/content-tab-add-discount.php only. The Edit
 * screen deliberately does not include it: re-saving a rule that is already
 * inactive is a normal thing to do, and warning every time would be noise.
 *
 * Placement is load-bearing twice over, so keep this as a direct child of the
 * tab's #content and do not fold it back into the form or the grid.
 *
 * It sits outside the <form> because buttons inside a form default to
 * type="submit", and #save-discount-submit is bound by delegation on
 * .dmfwc-admin-page - nesting the modal in the form risks the confirm button
 * re-entering the save handler it was opened by.
 *
 * It sits outside .col-xs-12.animated.fadeInUp because that column keeps a
 * transform animation alive permanently (dmfwc-admin.css sets
 * animation-fill-mode: both on .animated, and the fadeInUp keyframes animate
 * transform). A filling transform animation makes the element a containing block
 * for position: fixed descendants, so inside it this modal anchored to the top of
 * the form instead of the viewport and scrolled off-screen.
 *
 * DMFWCFields.openInactiveModal() / .closeInactiveModal() in dmfwc-admin.js
 * drive the .is-open class; the .pwp-modal component styles live in
 * PrecisionWP.css and the open state in dmfwc-admin.css.
 *
 * @package    DMFWC
 * @subpackage DMFWC/admin/partials
 */
?>
<div id="dmfwc-inactive-modal" class="pwp-modal" role="dialog" aria-modal="true" aria-labelledby="dmfwc-inactive-modal-title" aria-hidden="true">
	<div class="pwp-modal-overlay" data-dmfwc_modal_action="cancel"></div>

	<div class="pwp-modal-content">
		<div class="pwp-modal-header">
			<h2 id="dmfwc-inactive-modal-title">
				<?php esc_html_e( 'Save this discount as inactive?', 'discount-master-for-woocommerce' ); ?>
			</h2>
		</div>

		<div class="pwp-modal-body">
			<p>
				<?php esc_html_e( 'The "Activate discount" switch is off. The discount will be saved, but it will not apply to any cart until you activate it.', 'discount-master-for-woocommerce' ); ?>
			</p>
		</div>

		<div class="pwp-modal-footer">
			<button type="button" class="pwp-btn pwp-btn-secondary pwp-modal-close" data-dmfwc_modal_action="cancel">
				<?php esc_html_e( 'Cancel', 'discount-master-for-woocommerce' ); ?>
			</button>

			<button type="button" class="pwp-btn pwp-btn-secondary" data-dmfwc_modal_action="save">
				<?php esc_html_e( 'Save as inactive', 'discount-master-for-woocommerce' ); ?>
			</button>

			<button type="button" class="pwp-btn pwp-btn-primary" data-dmfwc_modal_action="activate">
				<?php esc_html_e( 'Activate and save', 'discount-master-for-woocommerce' ); ?>
			</button>
		</div>
	</div>
</div>
