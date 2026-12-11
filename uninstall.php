<?php
/**
 * Digitaluna SEO Commerce uninstall routine.
 *
 * Removes plugin-owned options, transients, post meta, and term meta cleanly
 * using native WordPress APIs (zero direct SQL queries).
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$companion_senja_options = array(
	'companion_senja_modules',
	'companion_senja_settings_data',
	'companion_senja_focus_kw_index',
	'companion_senja_noindex_posts',
	'companion_senja_noindex_terms',
	'companion_senja_placeholder_attachment_id',
);

foreach ( $companion_senja_options as $companion_senja_option ) {
	delete_option( $companion_senja_option );
}

delete_transient( 'companion_senja_llms_txt' );

$companion_senja_post_meta_keys = array(
	'_companion_senja_focus_kw',
	'_companion_senja_title',
	'_companion_senja_description',
	'_companion_senja_canonical',
	'_companion_senja_noindex',
	'_companion_senja_nofollow',
	'_companion_senja_redirect_url',
	'_companion_senja_brand',
	'_companion_senja_gtin',
	'_companion_senja_mpn',
	'_companion_senja_condition',
	'_companion_senja_seo_score',
);

foreach ( $companion_senja_post_meta_keys as $companion_senja_meta_key ) {
	delete_post_meta_by_key( $companion_senja_meta_key );
}

$companion_senja_term_meta_keys = array(
	'_companion_senja_focus_kw',
	'_companion_senja_title',
	'_companion_senja_description',
	'_companion_senja_canonical',
	'_companion_senja_noindex',
	'_companion_senja_bottom_content',
);

foreach ( $companion_senja_term_meta_keys as $companion_senja_term_key ) {
	delete_metadata( 'term', 0, $companion_senja_term_key, '', true );
}
