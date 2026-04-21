<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$checked = $args['checked'] ?? get_post_meta( get_the_ID(), DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['name'], true );
?>
<div class="form-group<?php echo ( false === strpos( $args['wrapper_class'], 'switch' ) ) ? ' checkbox-field' : ''; ?> <?php echo esc_attr( $args['wrapper_class'] ); ?>">
	<?php
	if( false !== strpos( $args['wrapper_class'], 'switch' ) ) {
		?>
		<label class="switch-label<?php echo !empty( $args['label_class'] ) ? ' ' . esc_attr( $args['label_class'] ) : ''; ?>">
			<?php echo wp_kses_post( $args['label'] ); ?>
		</label>
		<?php
	}
	?>
	<input type="hidden" name="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['name'] ); ?>" value="<?php echo intval( $checked ); ?>">
	
	<input type="checkbox"
	       id="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ); ?>"
	       value="<?php echo esc_attr( $checked ); ?>"
		<?php checked( $checked ); ?>
		<?php
		if( !empty( $args['attributes'] ) && is_array( $args['attributes'] ) ) {
			foreach( $args['attributes'] as $attr => $value ) {
				if( is_string( $attr ) && is_scalar( $value ) ) {
					echo esc_attr( $attr ) . '="' . esc_attr( $value ) . '" ';
				}
			}
		}
		?>>
	
	
	<label <?php echo !empty( $args['id'] ) ? 'for="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ) . '"' : ''; ?>>
		<?php
		if( false === strpos( $args['wrapper_class'], 'switch' ) ) {
			echo wp_kses_post( $args['label'] );
		}
		?>
	</label>
	<?php
	if( !empty( $args['description'] ) ) {
		?>
		<div class="description">
			<?php echo wp_kses_post( $args['description'] ); ?>
		</div>
		<?php
	}
	?>
</div>