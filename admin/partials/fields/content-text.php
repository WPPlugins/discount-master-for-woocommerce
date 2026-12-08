<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pwp-field-group<?php echo !empty( $args['wrapper_class'] ) ? ' ' . esc_attr( $args['wrapper_class'] ) : ''; ?>">
	<label class="pwp-field-label" <?php echo !empty( $args['id'] ) ? 'for="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ) . '"' : ''; ?>>
		<?php
		echo esc_html( $args['label'] );

		if( !empty( $args['hint'] ) ) {
			?>
			<span class="dmfwc-hint" tabindex="0" role="note" aria-label="<?php echo esc_attr( $args['hint'] ); ?>" data-hint="<?php echo esc_attr( $args['hint'] ); ?>">?</span>
			<?php
		}
		
		if( false !== strpos( $args['custom_attributes'], 'required=required' ) ) {
			?>
			<abbr class="required" title="<?php echo esc_html__( 'Required', 'discount-master-for-woocommerce' ); ?>">*</abbr>
			<?php
		}
		?>
	</label>
	
	<input type="text"
	       value="<?php echo isset( $args['value'] ) ? esc_attr( $args['value'] ) : ''; ?>"
		<?php echo !empty( $args['name'] ) ? 'name="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['name'] ) . '" ' : ''; ?>
		<?php echo !empty( $args['id'] ) ? 'id="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ) . '" ' : ''; ?>
		<?php echo !empty( $args['class'] ) ? 'class="' . esc_attr( $args['class'] ) . '" ' : ''; ?>
		<?php echo !empty( $args['placeholder'] ) ? 'placeholder="' . esc_attr( $args['placeholder'] ) . '" ' : ''; ?>
		<?php echo DMFWC_Helper::output_attrs( $args['attributes'] ?? [] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	
	<?php
	if( !empty( $args['description'] ) ) {
		?>
		<div class="pwp-field-desc">
			<?php echo wp_kses_post( $args['description'] ); ?>
		</div>
		<?php
	}
	?>
</div>