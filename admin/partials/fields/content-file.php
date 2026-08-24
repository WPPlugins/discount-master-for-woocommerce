<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.
?>
<div class="pwp-field-group <?php echo esc_attr( $args['wrapper_class'] ); ?>">
	<label class="pwp-field-label" <?php echo !empty( $args['id'] ) ? 'for="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ) . '"' : ''; ?>>
		<?php echo esc_html( $args['label'] ); ?>
	</label>
	
	<input type="<?php echo esc_attr( $args['type'] ); ?>"
	       class="pwp-field-input"
	       id="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ); ?>"
	       name="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['name'] ); ?>"
		<?php
		if( !empty( $args['attributes'] ) && is_array( $args['attributes'] ) ) {
			foreach( $args['attributes'] as $attr => $value ) {
				if( is_string( $attr ) && is_scalar( $value ) ) {
					echo esc_attr( $attr ) . '="' . esc_attr( $value ) . '" ';
				}
			}
		}
		?>>
	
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