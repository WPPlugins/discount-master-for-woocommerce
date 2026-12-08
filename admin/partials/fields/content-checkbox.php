<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

/**
 * Checkbox / switch field.
 *
 * Two shapes, selected by whether the caller's wrapper_class contains 'switch':
 *
 *   switch   - .pwp-switch wrapping the input and a .pwp-switch-track span
 *   checkbox - .pwp-checkbox-label wrapping the input and its text
 *
 * In both shapes the hidden input sits inside the same <label> as the checkbox.
 * That is load-bearing, not cosmetic: DMFWCFields.Events.checkboxChanged() in
 * dmfwc-admin.js resolves the hidden input with el.siblings( 'input[type="hidden"]' ),
 * so the two must stay siblings or the value silently stops persisting.
 *
 * The 'switch' token stays on the wrapper as a layout hook (dmfwc-admin.css sizes
 * .dmfwc-setting-head .switch and the header toggle from it); .pwp-switch has to
 * go on the inner control instead, because PrecisionWP.css drives the track from
 * '.pwp-switch input:checked ~ .pwp-switch-track' - a sibling combinator that
 * only resolves when the input and the track share a parent.
 *
 * @package    DMFWC
 * @subpackage DMFWC/admin/partials/fields
 */

$checked   = $args['checked'] ?? get_post_meta( get_the_ID(), DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['name'], true );
$is_switch = ( false !== strpos( $args['wrapper_class'], 'switch' ) );

$field_name = DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['name'];
$field_id   = DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'];

$wrapper_classes = [ 'pwp-field-group' ];

if( !$is_switch ) {
	$wrapper_classes[] = 'checkbox-field';
}

if( !empty( $args['wrapper_class'] ) ) {
	$wrapper_classes[] = $args['wrapper_class'];
}

/**
 * Emits the caller-supplied extra attributes.
 *
 * @return void
 */
$dmfwc_render_attributes = static function() use ( $args ) {
	if( empty( $args['attributes'] ) || !is_array( $args['attributes'] ) ) {
		return;
	}

	foreach( $args['attributes'] as $attr => $value ) {
		if( is_string( $attr ) && is_scalar( $value ) ) {
			echo esc_attr( $attr ) . '="' . esc_attr( $value ) . '" ';
		}
	}
};
?>
<div class="<?php echo esc_attr( implode( ' ', $wrapper_classes ) ); ?>">
	<?php
	if( $is_switch ) {
		?>
		<label class="pwp-switch">
			<input type="hidden" name="<?php echo esc_attr( $field_name ); ?>" value="<?php echo intval( $checked ); ?>" />
			<input type="checkbox"
				   id="<?php echo esc_attr( $field_id ); ?>"
				   value="<?php echo esc_attr( $checked ); ?>"
				<?php checked( $checked ); ?>
				<?php $dmfwc_render_attributes(); ?> />
			<span class="pwp-switch-track" aria-hidden="true"></span>
		</label>

		<label for="<?php echo esc_attr( $field_id ); ?>" class="pwp-switch-label<?php echo !empty( $args['label_class'] ) ? ' ' . esc_attr( $args['label_class'] ) : ''; ?>">
			<?php echo wp_kses_post( $args['label'] ); ?>
		</label>
		<?php
	} else {
		?>
		<label class="pwp-checkbox-label">
			<input type="hidden" name="<?php echo esc_attr( $field_name ); ?>" value="<?php echo intval( $checked ); ?>" />
			<input type="checkbox"
				   id="<?php echo esc_attr( $field_id ); ?>"
				   value="<?php echo esc_attr( $checked ); ?>"
				<?php checked( $checked ); ?>
				<?php $dmfwc_render_attributes(); ?> />
			<span><?php echo wp_kses_post( $args['label'] ); ?></span>
		</label>
		<?php
	}

	if( !empty( $args['description'] ) ) {
		?>
		<div class="pwp-field-desc">
			<?php echo wp_kses_post( $args['description'] ); ?>
		</div>
		<?php
	}
	?>
</div>
