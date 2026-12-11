<?php
/**
 * Digitaluna SEO Commerce: Native WooCommerce Product & Variation SKU Search.
 *
 * Enables front-end WordPress search (?s=SKU-CODE) to match WooCommerce simple
 * and variable products directly by SKU using native WooCommerce Data Stores
 * (zero direct SQL queries).
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve WooCommerce parent product IDs matching a SKU search term via core WooCommerce APIs.
 *
 * @param string $term Raw search term.
 * @return int[] Unique parent product IDs.
 */
function companion_senja_find_product_ids_by_sku( $term ) {
	$term = trim( sanitize_text_field( (string) $term ) );
	if ( '' === $term || ! class_exists( 'WooCommerce' ) ) {
		return array();
	}

	$matched_ids = array();
	if ( function_exists( 'wc_get_product_id_by_sku' ) ) {
		$exact_id = absint( wc_get_product_id_by_sku( $term ) );
		if ( $exact_id > 0 ) {
			$matched_ids[] = $exact_id;
		}
	}

	if ( class_exists( 'WC_Data_Store' ) ) {
		try {
			$data_store = WC_Data_Store::load( 'product' );
			if ( is_object( $data_store ) && method_exists( $data_store, 'search_products' ) ) {
				$found = (array) $data_store->search_products( $term, '', true, false, 12 );
				foreach ( $found as $pid ) {
					$pid = absint( $pid );
					if ( $pid > 0 ) {
						$matched_ids[] = $pid;
					}
				}
			}
		} catch ( Exception $e ) {
			// Fall back cleanly if WooCommerce data store is unavailable.
		}
	}

	$parent_ids = array();
	foreach ( array_unique( $matched_ids ) as $pid ) {
		$parent       = function_exists( 'wp_get_post_parent_id' ) ? absint( wp_get_post_parent_id( $pid ) ) : 0;
		$parent_ids[] = $parent > 0 ? $parent : $pid;
	}

	return array_values( array_unique( array_filter( $parent_ids ) ) );
}

/**
 * Allow front-end WordPress search (?s=SNJ-CND-200) to match WooCommerce product
 * and variation SKUs directly.
 *
 * @param WP_Query $query Main query object.
 */
function companion_senja_search_products_by_sku( $query ) {
	if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	$search_term = trim( (string) $query->get( 's' ) );
	if ( '' === $search_term ) {
		return;
	}

	if ( function_exists( 'wc_get_product_id_by_sku' ) && absint( wc_get_product_id_by_sku( $search_term ) ) > 0 ) {
		$sku_ids = companion_senja_find_product_ids_by_sku( $search_term );
		if ( ! empty( $sku_ids ) ) {
			$query->set( 'post__in', $sku_ids );
			$query->set( 'post_type', 'product' );
			$query->set( 's', '' );
		}
	}
}
add_action( 'pre_get_posts', 'companion_senja_search_products_by_sku', 20 );
