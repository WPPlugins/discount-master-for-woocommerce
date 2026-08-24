<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="pwp-field-group<?php echo !empty( $args['wrapper_class'] ) ? ' ' . esc_attr( $args['wrapper_class'] ) : ''; ?>">
	<label class="pwp-field-label" <?php echo !empty( $args['id'] ) ? 'for="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ) . '"' : ''; ?>>
		<?php echo esc_html( $args['label'] ); ?>
	</label>
	
	<input type="<?php echo esc_attr( $args['type'] ); ?>" class="pwp-field-input" id="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ); ?>" name="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['name'] ); ?>" <?php echo !empty( $args['attributes'] ) ? http_build_query( $args['attributes'], '', ' ' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> value="<?php echo esc_attr( $args['value'] ); ?>">
	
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