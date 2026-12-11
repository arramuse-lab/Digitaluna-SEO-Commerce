<?php
/**
 * Digitaluna SEO Commerce: Faceted Navigation Control, Empty Category Noindex,
 * Out-of-Stock Lifecycle & 301 Redirects, WordPress Core XML Sitemap Alignment,
 * and Automatic Product Image ALT Fallback.
 *
 * Grounded in Google Search Central Ecommerce URL Structure & Pagination docs
 * and Search Engine Journal's Ecommerce On-Page SEO Guide.
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determine whether the current archive/shop request includes faceted filter,
 * sort, cart-action, or campaign tracking query parameters.
 *
 * @return bool
 */
function companion_senja_is_faceted_request() {
	if ( is_admin() || empty( $_GET ) || ! is_array( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL parameter inspection for SEO tags.
		return false;
	}

	$is_catalog = ( function_exists( 'is_shop' ) && is_shop() )
		|| is_tax( companion_senja_get_supported_taxonomies() )
		|| is_post_type_archive( 'product' );

	if ( ! $is_catalog ) {
		return false;
	}

	$known_exact = array(
		'orderby',
		'order',
		'min_price',
		'max_price',
		'rating_filter',
		'add-to-cart',
		'added-to-cart',
		'remove_item',
		'product_orderby',
		'product_order',
		'product_count',
		'product_view',
		'fbclid',
		'gclid',
		'yclid',
		'mc_cid',
		'mc_eid',
		'ref',
	);

	$custom_raw = trim( (string) companion_senja_get_setting( 'custom_filter_params', '' ) );
	if ( '' !== $custom_raw ) {
		foreach ( explode( ',', $custom_raw ) as $extra ) {
			$extra = strtolower( trim( $extra ) );
			if ( '' !== $extra ) {
				$known_exact[] = $extra;
			}
		}
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query key detection.
	foreach ( array_keys( $_GET ) as $raw_key ) {
		$key = strtolower( sanitize_key( (string) $raw_key ) );
		if ( '' === $key || 'paged' === $key || 's' === $key || 'post_type' === $key ) {
			continue;
		}
		if ( in_array( $key, $known_exact, true ) ) {
			return true;
		}
		if ( 0 === strpos( $key, 'filter_' ) || 0 === strpos( $key, 'query_type_' ) || 0 === strpos( $key, 'utm_' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Determine whether a non-singular canonical tag should be omitted to avoid sending
 * contradictory `noindex` + cross-page `canonical` directives to Googlebot.
 *
 * @return bool
 */
function companion_senja_should_omit_canonical() {
	if ( companion_senja_is_faceted_request() && 'noindex_follow' === companion_senja_get_setting( 'faceted_nav_strategy', 'canonical_to_clean' ) ) {
		return true;
	}
	return false;
}

/**
 * Keep a lightweight noindex post/term ID index in options so Core XML Sitemap
 * exclusion runs without slow unindexed meta_query SQL queries.
 *
 * @param int $post_id Post ID saved or deleted.
 */
function companion_senja_sync_noindex_post_index( $post_id ) {
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	$index   = get_option( 'companion_senja_noindex_posts', array() );
	$ids     = is_array( $index ) ? array_values( array_unique( array_filter( array_map( 'absint', $index ) ) ) ) : array();
	$post_id = absint( $post_id );
	$ids     = array_values( array_diff( $ids, array( $post_id ) ) );

	if ( ! doing_action( 'delete_post' ) && 'trash' !== get_post_status( $post_id ) && (bool) get_post_meta( $post_id, '_companion_senja_noindex', true ) ) {
		$ids[] = $post_id;
	}

	update_option( 'companion_senja_noindex_posts', $ids, false );
}
add_action( 'save_post', 'companion_senja_sync_noindex_post_index', 30 );
add_action( 'delete_post', 'companion_senja_sync_noindex_post_index', 30 );

/**
 * Sync noindexed product category/tag term IDs in a lightweight option array.
 *
 * @param int $term_id Term ID edited or deleted.
 */
function companion_senja_sync_noindex_term_index( $term_id ) {
	$index   = get_option( 'companion_senja_noindex_terms', array() );
	$ids     = is_array( $index ) ? array_values( array_unique( array_filter( array_map( 'absint', $index ) ) ) ) : array();
	$term_id = absint( $term_id );
	$ids     = array_values( array_diff( $ids, array( $term_id ) ) );

	if ( ! doing_action( 'delete_term' ) && (bool) get_term_meta( $term_id, '_companion_senja_noindex', true ) ) {
		$ids[] = $term_id;
	}

	update_option( 'companion_senja_noindex_terms', $ids, false );
}
add_action( 'created_product_cat', 'companion_senja_sync_noindex_term_index', 20 );
add_action( 'edited_product_cat', 'companion_senja_sync_noindex_term_index', 20 );
add_action( 'created_product_tag', 'companion_senja_sync_noindex_term_index', 20 );
add_action( 'edited_product_tag', 'companion_senja_sync_noindex_term_index', 20 );
add_action( 'delete_term', 'companion_senja_sync_noindex_term_index', 20 );

/**
 * Apply ecommerce crawl & indexation directives via WordPress core's wp_robots filter.
 *
 * @param array $robots Existing robots directives.
 * @return array
 */
function companion_senja_filter_ecommerce_robots( $robots ) {
	$should_noindex  = false;
	$should_nofollow = false;

	// 1. Per-post / per-product explicit overrides.
	if ( is_singular() ) {
		$post_id = (int) get_queried_object_id();
		if ( $post_id > 0 ) {
			if ( (bool) get_post_meta( $post_id, '_companion_senja_noindex', true ) ) {
				$should_noindex = true;
			}
			if ( (bool) get_post_meta( $post_id, '_companion_senja_nofollow', true ) ) {
				$should_nofollow = true;
			}

			// Out-of-stock product policy.
			if ( ! $should_noindex && 'product' === get_post_type( $post_id ) && 'noindex' === companion_senja_get_setting( 'out_of_stock_behavior', 'keep_indexed' ) && function_exists( 'wc_get_product' ) ) {
				$wc_prod = wc_get_product( $post_id );
				if ( is_object( $wc_prod ) && method_exists( $wc_prod, 'get_stock_status' ) && 'outofstock' === $wc_prod->get_stock_status() ) {
					$should_noindex = true;
				}
			}
		}
	}

	// 2. Per-term noindex & empty product category auto-noindex (Google Search Central).
	if ( is_tax( companion_senja_get_supported_taxonomies() ) ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			if ( (bool) get_term_meta( $term->term_id, '_companion_senja_noindex', true ) ) {
				$should_noindex = true;
			} elseif ( companion_senja_get_setting( 'noindex_empty_categories', true ) ) {
				global $wp_query;
				if ( 0 === (int) $term->count || ( $wp_query instanceof WP_Query && 0 === (int) $wp_query->post_count ) ) {
					$should_noindex = true;
				}
			}
		}
	}

	// 3. Faceted navigation / filter & sort URLs when strategy is set to noindex_follow.
	if ( ! $should_noindex && companion_senja_is_faceted_request() && 'noindex_follow' === companion_senja_get_setting( 'faceted_nav_strategy', 'canonical_to_clean' ) ) {
		$should_noindex = true;
	}

	// 4. WooCommerce transactional pages (Cart, Checkout, My Account).
	if ( ! $should_noindex && companion_senja_get_setting( 'noindex_transactional', true ) ) {
		$is_transactional = ( function_exists( 'is_cart' ) && is_cart() )
			|| ( function_exists( 'is_checkout' ) && is_checkout() )
			|| ( function_exists( 'is_account_page' ) && is_account_page() );
		if ( $is_transactional ) {
			$should_noindex = true;
		}
	}

	// 5. Site search results and 404 pages.
	if ( ! $should_noindex && companion_senja_get_setting( 'noindex_search_404', true ) && ( is_search() || is_404() ) ) {
		$should_noindex = true;
	}

	if ( $should_noindex ) {
		$robots['noindex'] = true;
		unset( $robots['index'] );
		if ( ! $should_nofollow && empty( $robots['nofollow'] ) ) {
			$robots['follow'] = true;
		}
	}

	if ( $should_nofollow ) {
		$robots['nofollow'] = true;
		unset( $robots['follow'] );
	}

	return $robots;
}
add_filter( 'wp_robots', 'companion_senja_filter_ecommerce_robots', 20 );

/**
 * Execute safe 301 Permanent Redirects for discontinued/replaced products or posts.
 */
function companion_senja_handle_discontinued_redirect() {
	if ( is_admin() || is_preview() || is_customize_preview() || ! is_singular() ) {
		return;
	}

	$post_id = (int) get_queried_object_id();
	if ( $post_id <= 0 ) {
		return;
	}

	$target = trim( (string) get_post_meta( $post_id, '_companion_senja_redirect_url', true ) );
	if ( '' === $target ) {
		return;
	}

	$current_url = (string) get_permalink( $post_id );
	if ( trailingslashit( $current_url ) === trailingslashit( $target ) ) {
		return;
	}

	wp_safe_redirect( $target, 301 );
	exit;
}
add_action( 'template_redirect', 'companion_senja_handle_discontinued_redirect', 5 );

/**
 * Align WordPress Core XML Sitemaps (posts & products) with indexable store URLs.
 *
 * Excludes noindexed posts, WooCommerce transactional pages (Cart/Checkout/My Account),
 * and out-of-stock products (when out_of_stock_behavior is set to noindex).
 *
 * @param array  $args      WP_Query args for sitemap provider.
 * @param string $post_type Post type slug.
 * @return array
 */
function companion_senja_filter_sitemap_posts_query( $args, $post_type ) {
	if ( ! companion_senja_get_setting( 'align_xml_sitemaps', true ) ) {
		return $args;
	}

	$exclude = isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] ) ? $args['post__not_in'] : array();

	$noindexed = get_option( 'companion_senja_noindex_posts', array() );
	if ( is_array( $noindexed ) && ! empty( $noindexed ) ) {
		$exclude = array_merge( $exclude, array_map( 'absint', $noindexed ) );
	}

	if ( 'page' === $post_type && companion_senja_get_setting( 'noindex_transactional', true ) && function_exists( 'wc_get_page_id' ) ) {
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $wc_page ) {
			$pid = (int) wc_get_page_id( $wc_page );
			if ( $pid > 0 ) {
				$exclude[] = $pid;
			}
		}
	}

	if ( ! empty( $exclude ) ) {
		$args['post__not_in'] = array_values( array_unique( array_filter( array_map( 'absint', $exclude ) ) ) );
	}

	// Exclude out-of-stock products via WooCommerce's indexed product_visibility taxonomy (zero meta_query).
	if ( 'product' === $post_type && 'noindex' === companion_senja_get_setting( 'out_of_stock_behavior', 'keep_indexed' ) && taxonomy_exists( 'product_visibility' ) ) {
		$tax_query   = isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ? $args['tax_query'] : array();
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'outofstock' ),
			'operator' => 'NOT IN',
		);
		$args['tax_query'] = $tax_query;
	}

	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'companion_senja_filter_sitemap_posts_query', 20, 2 );

/**
 * Align WordPress Core XML Sitemaps (taxonomies) by excluding noindexed terms
 * and empty product categories/tags.
 *
 * @param array  $args     get_terms() query args.
 * @param string $taxonomy Taxonomy slug.
 * @return array
 */
function companion_senja_filter_sitemap_taxonomies_query( $args, $taxonomy ) {
	if ( ! companion_senja_get_setting( 'align_xml_sitemaps', true ) ) {
		return $args;
	}
	if ( ! in_array( $taxonomy, companion_senja_get_supported_taxonomies(), true ) ) {
		return $args;
	}

	if ( companion_senja_get_setting( 'noindex_empty_categories', true ) ) {
		$args['hide_empty'] = true;
	}

	$noindexed_terms = get_option( 'companion_senja_noindex_terms', array() );
	if ( is_array( $noindexed_terms ) && ! empty( $noindexed_terms ) ) {
		$existing        = isset( $args['exclude'] ) && is_array( $args['exclude'] ) ? $args['exclude'] : array();
		$args['exclude'] = array_values( array_unique( array_merge( $existing, array_map( 'absint', $noindexed_terms ) ) ) );
	}

	return $args;
}
add_filter( 'wp_sitemaps_taxonomies_query_args', 'companion_senja_filter_sitemap_taxonomies_query', 20, 2 );

/**
 * Populate missing ALT text on WooCommerce product images without ever overwriting
 * manually written ALT attributes.
 *
 * @param array        $attr       Image HTML attributes.
 * @param WP_Post      $attachment Image attachment post object.
 * @param string|int[] $size       Requested image size.
 * @return array
 */
function companion_senja_auto_product_image_alt( $attr, $attachment, $size ) {
	unset( $size );
	if ( is_admin() || ! companion_senja_get_setting( 'auto_image_alt', true ) ) {
		return $attr;
	}

	$current_alt = isset( $attr['alt'] ) ? trim( (string) $attr['alt'] ) : '';
	if ( '' !== $current_alt ) {
		return $attr;
	}

	$product_id = 0;
	if ( $attachment instanceof WP_Post && $attachment->post_parent > 0 && 'product' === get_post_type( $attachment->post_parent ) ) {
		$product_id = (int) $attachment->post_parent;
	} elseif ( 'product' === get_post_type() ) {
		$product_id = (int) get_the_ID();
	}

	if ( $product_id <= 0 ) {
		return $attr;
	}

	$sku = '';
	if ( function_exists( 'wc_get_product' ) ) {
		$wc_prod = wc_get_product( $product_id );
		if ( is_object( $wc_prod ) && method_exists( $wc_prod, 'get_sku' ) ) {
			$sku = trim( (string) $wc_prod->get_sku() );
		}
	}

	$pattern   = (string) companion_senja_get_setting( 'image_alt_pattern', '{title} - {brand}' );
	$generated = companion_senja_render_template(
		$pattern,
		array(
			'title'    => get_the_title( $product_id ),
			'brand'    => companion_senja_get_product_brand( $product_id ),
			'sku'      => $sku,
			'category' => companion_senja_get_primary_category_name( $product_id, 'product_cat' ),
		)
	);

	if ( '' !== $generated ) {
		$attr['alt'] = $generated;
	}

	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'companion_senja_auto_product_image_alt', 20, 3 );
