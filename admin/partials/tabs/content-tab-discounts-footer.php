<?php
if( !defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial, included within function/method scope.

/*
 * Renders the table footer - active-discounts count + pagination nav - shared by the initial
 * server render (content-tab-discounts-content.php) and the list_discounts AJAX handler
 * (DMFWC_Admin::list_discounts()). Expects $discount_stats, $total_pages, $paged, $list_url
 * and $pagination_args in scope.
 */
?>
<p class="pwp-table-count">
	<?php
	/*
	 * The site-wide total, not the number of rows on this page. It is the same figure the
	 * "Active Now" card above reports, and the same one the bulk-action AJAX sends back, so
	 * paging or searching never looks like it changed how many discounts are running.
	 */
	// translators: %d is the number of active discounts
	$pattern = _n( 'You have <span class="active-discounts-count">%d</span> active discount', 'You have <span class="active-discounts-count">%d</span> active discounts', $discount_stats['active'], 'discount-master-for-woocommerce' );

	printf( wp_kses_post( $pattern ), (int) $discount_stats['active'] );
	?>
</p>

<div class="discount-actions-result"></div>

<?php
if( 1 < $total_pages ) {
	/*
	 * type => array is not a formatting preference. paginate_links() returns on that
	 * branch before it reaches the paginate_links_output filter, which DMFWC registers
	 * globally and which hands back empty wrappers unless the caller passed a `data`
	 * argument - right for the product-search AJAX it was written for, fatal here.
	 */
	$page_links = paginate_links( [
		'base'      => $list_url . '%_%',
		'format'    => '&paged=%#%',
		'total'     => $total_pages,
		'current'   => $paged,
		'end_size'  => 1,
		'mid_size'  => 1,
		'prev_text' => '&lsaquo;',
		'next_text' => '&rsaquo;',
		'add_args'  => $pagination_args,
		'type'      => 'array',
	] );

	if( !empty( $page_links ) ) {
		?>
        <nav class="pwp-pagination" aria-label="<?php esc_attr_e( 'Discounts list navigation', 'discount-master-for-woocommerce' ); ?>">
			<?php
			/*
			 * An explicit allow-list, not wp_kses_post(): the global attribute list
			 * kses builds does not include aria-current, so wp_kses_post() would
			 * quietly strip the one attribute that tells a screen reader which page
			 * it is on.
			 */
			echo wp_kses( DMFWC_Admin::add_pagination_btn_classes( implode( '', $page_links ) ), [
				'a'    => [ 'class' => [], 'href' => [] ],
				'span' => [ 'class' => [], 'aria-current' => [] ],
			] );
			?>
        </nav>
		<?php
	}
}
