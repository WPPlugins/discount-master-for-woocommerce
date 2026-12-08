<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.
?>
<div class="pwp-field-group <?php echo esc_attr( $args['wrapper_class'] ); ?>">
	<?php
	if( !empty( $args['name'] ) ) {
		?>
		<input type="hidden" name="<?php echo esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['name'] ); ?>">
		<?php
	}
	?>
	<label class="pwp-field-label" <?php echo !empty( $args['id'] ) ? 'for="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ) . '"' : ''; ?>>
		<?php
		echo esc_html( $args['label'] );
		
		if( false !== strpos( $args['custom_attributes'], 'required=required' ) ) {
			?>
			<abbr class="required" title="<?php echo esc_html__( 'Required', 'discount-master-for-woocommerce' ); ?>">*</abbr>
			<?php
		}
		
		echo !empty( $args['show_all_results'] ) ? '<span class="show-all-results pwp-badge pwp-badge-success">' . esc_html__( 'Show all', 'discount-master-for-woocommerce' ) . '</span>' : '';
		echo !empty( $args['select_all_results'] ) ? '<span class="select-all-results pwp-badge pwp-badge-success">' . esc_html__( 'Select all', 'discount-master-for-woocommerce' ) . ' ' . esc_html( $args['label'] ) . '</span>' : '';
		?>
	</label>
	
	<input type="search" <?php
	echo !empty( $args['id'] ) ? 'id="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ) . '" ' : '';
	echo !empty( $args['class'] ) ? 'class="' . esc_attr( $args['class'] ) . '" ' : '';
	echo !empty( $args['placeholder'] ) ? 'placeholder="' . esc_attr( $args['placeholder'] ) . '" ' : '';
	if( !empty( $args['attributes'] ) && is_array( $args['attributes'] ) ) {
		foreach( $args['attributes'] as $attr => $value ) {
			if( is_string( $attr ) && is_scalar( $value ) ) {
				echo esc_attr( $attr ) . '="' . esc_attr( $value ) . '" ';
			}
		}
	}
	?>>
	
	<div class="search-results"></div>
	
	<ul class="selected-values">
		<?php echo wp_kses_post( $args['values'] ?? '' ); ?>
	</ul>
	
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