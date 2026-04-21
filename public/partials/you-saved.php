<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$dmfwc_you_saved_custom_text = get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_custom_text', '' );

if ( empty( $dmfwc_you_saved_custom_text ) ) {
	$dmfwc_you_saved_custom_text = __( 'You saved', 'discount-master-for-woocommerce' );
}

// Apply filter to the numeric amount before formatting, not to the HTML string.
$dmfwc_you_saved = apply_filters( 'dmfwc_you_saved_custom_text', (float) $dmfwc_you_saved );

if ( get_option( DMFWC::$DMFWC_PLUGIN_SLUG . '_you_saved_round', false ) ) {
	$dmfwc_you_saved_html = wc_price( round( $dmfwc_you_saved ) );
} else {
	$dmfwc_you_saved_html = wc_price( $dmfwc_you_saved );
}
?>
	<tr class="dmfwc-you-saved">
		<th><?php echo esc_html( $dmfwc_you_saved_custom_text ); ?></th>
		<td data-title="<?php echo esc_attr( $dmfwc_you_saved_custom_text ); ?>"><?php echo wp_kses_post( $dmfwc_you_saved_html ); ?></td>
	</tr>
<?php
