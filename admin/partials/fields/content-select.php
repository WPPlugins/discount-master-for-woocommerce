<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

$values = isset( $args['value'] ) ? ( is_array( $args['value'] ) ? $args['value'] : [ $args['value'] ] ) : [];

if( !empty( $args['options'] ) ) {
	?>
	<div class="pwp-field-group<?php echo !empty( $args['wrapper_class'] ) ? ' ' . esc_attr( $args['wrapper_class'] ) : ''; ?>">
		<label class="pwp-field-label" <?php echo !empty( $args['id'] ) ? 'for="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['id'] ) . '"' : ''; ?>>
			<?php echo esc_html( $args['label'] ); ?>
			<?php
			if( false !== strpos( $args['custom_attributes'], 'required=required' ) ) {
				?>
				<abbr class="required" title="<?php echo esc_html__( 'Required', 'discount-master-for-woocommerce' ); ?>">*</abbr>
				<?php
			}
			?>
		</label>
		
		<select <?php

		echo !empty( $args['name'] ) ? 'name="' . esc_attr( DMFWC::$DMFWC_PLUGIN_SLUG . '_' . $args['name'] ) . '" ' : '';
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
			<?php
			foreach( $args['options'] as $key => $options_values ) {
				if( isset( $options_values['label'] ) ) {
					?>
					<optgroup label="<?php echo esc_attr( $options_values['label'] ); ?>">
						<?php
						foreach( $options_values['options'] as $_option_key => $_option_value ) {
							?>
							<option value="<?php echo esc_attr( $_option_key ); ?>" <?php selected( in_array( $_option_key, $values ) ); ?><?php echo !empty( $_option_value['disabled'] ) ? ' disabled' : ''; ?>>
								<?php
								echo esc_html( $_option_value['name'] ?? '' );
								echo !empty( $_option_value['disabled'] ) ? ' (PRO)' : '';
								?>
							</option>
							<?php
						}
						?>
					</optgroup>
					<?php
				}
				else {
					?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( in_array( $key, $values ) ); ?>>
						<?php echo esc_html( $options_values ); ?>
					</option>
					<?php
				}
			}
			?>
		</select>
		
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
	<?php
}