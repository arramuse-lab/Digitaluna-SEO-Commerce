<?php
/**
 * Companion for Senja Store: WooCommerce Product SKU Search & Variant Schema.
 *
 * - Enables searching WooCommerce products and variations directly by SKU
 *   using native WooCommerce data stores (zero direct SQL queries)
 * - Enriches WooCommerce Product JSON-LD with sku, mpn, and hasVariant
 *   variation offers for Google Rich Results and Merchant Listings
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enrich WooCommerce Product structured data with SKU/MPN and variable product
 * hasVariant variation offers.
 *
 * @param array      $markup  Existing WooCommerce product schema.
 * @param WC_Product $product Product object.
 * @return array
 */
function companion_senja_enrich_wc_product_sku_schema( $markup, $product ) {
	if ( ! is_array( $markup ) || ! is_object( $product ) ) {
		return $markup;
	}

	$sku = method_exists( $product, 'get_sku' ) ? trim( (string) $product->get_sku() ) : '';
	if ( '' !== $sku ) {
		if ( empty( $markup['sku'] ) ) {
			$markup['sku'] = $sku;
		}
		if ( empty( $markup['mpn'] ) ) {
			$markup['mpn'] = $sku;
		}
	}

	if ( ! method_exists( $product, 'is_type' ) || ! $product->is_type( 'variable' ) || ! method_exists( $product, 'get_children' ) || ! function_exists( 'wc_get_product' ) ) {
		return $markup;
	}

	$is_virtual    = method_exists( $product, 'is_virtual' ) && $product->is_virtual();
	$country       = ( function_exists( 'WC' ) && WC()->countries ) ? (string) WC()->countries->get_base_country() : '';
	$return_policy = ( ! $is_virtual && '' !== $country && companion_senja_get_theme_option( 'senja_show_trust', true ) )
		? array(
			'@type'                => 'MerchantReturnPolicy',
			'applicableCountry'    => $country,
			'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
			'merchantReturnDays'   => 30,
			'returnMethod'         => 'https://schema.org/ReturnByMail',
			'returnFees'           => 'https://schema.org/FreeReturn',
		)
		: null;

	$currency    = function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : 'USD';
	$parent_link = method_exists( $product, 'get_id' ) ? (string) get_permalink( $product->get_id() ) : '';
	$parent_name = method_exists( $product, 'get_name' ) ? companion_senja_clean_plain_text( $product->get_name() ) : '';
	$variants    = array();

	foreach ( array_slice( (array) $product->get_children(), 0, 12 ) as $variation_id ) {
		$variation = wc_get_product( $variation_id );
		if ( ! $variation || ! is_object( $variation ) ) {
			continue;
		}
		$v_sku = method_exists( $variation, 'get_sku' ) ? trim( (string) $variation->get_sku() ) : '';
		if ( '' === $v_sku ) {
			continue;
		}
		$v_price = method_exists( $variation, 'get_price' ) ? (string) $variation->get_price() : '';
		$v_stock = method_exists( $variation, 'is_in_stock' ) && $variation->is_in_stock()
			? 'https://schema.org/InStock'
			: 'https://schema.org/OutOfStock';
		$v_url   = '' !== $parent_link ? add_query_arg( 'sku', rawurlencode( $v_sku ), $parent_link ) : '';

		$v_offer = array(
			'@type'         => 'Offer',
			'priceCurrency' => $currency,
			'availability'  => $v_stock,
			'itemCondition' => 'https://schema.org/NewCondition',
		);
		if ( '' !== $v_price ) {
			$v_offer['price'] = $v_price;
		}
		if ( '' !== $v_url ) {
			$v_offer['url'] = $v_url;
		}
		if ( null !== $return_policy ) {
			$v_offer['hasMerchantReturnPolicy'] = $return_policy;
		}

		$v_item = array(
			'@type'  => 'Product',
			'name'   => method_exists( $variation, 'get_name' ) ? companion_senja_clean_plain_text( $variation->get_name() ) : $parent_name,
			'sku'    => $v_sku,
			'mpn'    => $v_sku,
			'offers' => $v_offer,
		);
		if ( '' !== $v_url ) {
			$v_item['url'] = $v_url;
		}
		$variants[] = $v_item;
	}

	if ( ! empty( $variants ) && empty( $markup['hasVariant'] ) ) {
		$markup['hasVariant'] = $variants;
	}

	return $markup;
}
add_filter( 'woocommerce_structured_data_product', 'companion_senja_enrich_wc_product_sku_schema', 15, 2 );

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
