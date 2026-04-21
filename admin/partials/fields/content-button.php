<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="form-group <?php echo esc_attr( $args['wrapper_class'] ); ?>">
	<button
		<?php echo !empty( $args['name'] ) ? ' name="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['name'] ) . '"' : ''; ?>
		<?php echo !empty( $args['id'] ) ? ' id="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '-' . $args['id'] ) . '"' : ''; ?>
		<?php echo !empty( $args['class'] ) ? ' class="' . esc_attr( $args['class'] ) . '"' : ''; ?>
		<?php echo !empty( $args['placeholder'] ) ? ' placeholder="' . esc_attr( $args['placeholder'] ) . '"' : ''; ?>
		<?php echo !empty( $args['attributes'] ) ? http_build_query( $args['attributes'], '', ' ' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php echo wp_kses_post( $args['label'] ); ?>
		<span class="loader"></span>
	</button>
</div>