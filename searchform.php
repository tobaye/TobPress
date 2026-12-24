<?php
/**
 * Search form (also used via get_search_form() in the header bar,
 * the mobile menu, search results and the 404 page).
 *
 * @package TobPress
 */

// Unique id per instance: the form can appear several times on one
// page (header bar, mobile drawer, search/404 templates).
$tobpress_search_id = wp_unique_id( 'tb-search-field-' );
?>
<form role="search" method="get" class="tb-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $tobpress_search_id ); ?>"><?php esc_html_e( '搜索：', 'tobpress' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $tobpress_search_id ); ?>" class="tb-search-field" placeholder="<?php esc_attr_e( '搜索文章…', 'tobpress' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" name="s">
	<button type="submit" class="tb-search-submit"><?php esc_html_e( '搜索', 'tobpress' ); ?></button>
</form>
