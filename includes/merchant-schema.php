<?php
/**
 * Digitaluna SEO Commerce: Google Merchant Listings & Product Variants Schema.
 *
 * Implements Google Search Central Merchant Listings & ProductGroup specifications:
 * - ProductGroup with productGroupID, variesBy, and hasVariant for variable products
 * - Brand, SKU, MPN, and GTIN/EAN/UPC/ISBN (gtin8/gtin12/gtin13/gtin14/gtin)
 * - Strikethrough sale priceSpecification (StrikethroughPrice) & priceValidUntil
 * - Configurable MerchantReturnPolicy and OfferShippingDetails on physical offers
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build the Schema.org MerchantReturnPolicy array from plugin settings.
 *
 * @return array|null
 */
function companion_senja_build_return_policy_schema() {
	if ( ! companion_senja_get_setting( 'enable_return_policy', true ) ) {
		return null;
	}

	$country = strtoupper( trim( (string) companion_senja_get_setting( 'return_country', '' ) ) );
	if ( '' === $country && function_exists( 'WC' ) && WC()->countries ) {
		$country = strtoupper( trim( (string) WC()->countries->get_base_country() ) );
	}
	if ( 2 !== strlen( $country ) ) {
		return null;
	}

	$days   = max( 1, min( 365, absint( companion_senja_get_setting( 'return_days', 30 ) ) ) );
	$method = (string) companion_senja_get_setting( 'return_method', 'ReturnByMail' );
	$fees   = (string) companion_senja_get_setting( 'return_fees', 'FreeReturn' );

	return array(
		'@type'                => 'MerchantReturnPolicy',
		'applicableCountry'    => $country,
		'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
		'merchantReturnDays'   => $days,
		'returnMethod'         => 'https://schema.org/' . $method,
		'returnFees'           => 'https://schema.org/' . $fees,
	);
}

/**
 * Build the Schema.org OfferShippingDetails array from plugin settings.
 *
 * @return array|null
 */
function companion_senja_build_shipping_details_schema() {
	if ( ! companion_senja_get_setting( 'enable_shipping_details', false ) ) {
		return null;
	}

	$country = strtoupper( trim( (string) companion_senja_get_setting( 'shipping_country', '' ) ) );
	if ( '' === $country && function_exists( 'WC' ) && WC()->countries ) {
		$country = strtoupper( trim( (string) WC()->countries->get_base_country() ) );
	}
	if ( 2 !== strlen( $country ) ) {
		return null;
	}

	$currency = strtoupper( trim( (string) companion_senja_get_setting( 'shipping_currency', '' ) ) );
	if ( 3 !== strlen( $currency ) ) {
		$currency = function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : 'USD';
	}

	$rate         = (string) companion_senja_get_setting( 'shipping_rate', '0.00' );
	$handling_min = absint( companion_senja_get_setting( 'handling_min_days', 0 ) );
	$handling_max = max( $handling_min, absint( companion_senja_get_setting( 'handling_max_days', 2 ) ) );
	$transit_min  = absint( companion_senja_get_setting( 'transit_min_days', 2 ) );
	$transit_max  = max( $transit_min, absint( companion_senja_get_setting( 'transit_max_days', 5 ) ) );

	return array(
		'@type'               => 'OfferShippingDetails',
		'shippingRate'        => array(
			'@type'    => 'MonetaryAmount',
			'value'    => $rate,
			'currency' => $currency,
		),
		'shippingDestination' => array(
			'@type'          => 'DefinedRegion',
			'addressCountry' => $country,
		),
		'deliveryTime'        => array(
			'@type'        => 'ShippingDeliveryTime',
			'handlingTime' => array(
				'@type'    => 'QuantitativeValue',
				'minValue' => $handling_min,
				'maxValue' => $handling_max,
				'unitCode' => 'DAY',
			),
			'transitTime'  => array(
				'@type'    => 'QuantitativeValue',
				'minValue' => $transit_min,
				'maxValue' => $transit_max,
				'unitCode' => 'DAY',
			),
		),
	);
}

/**
 * Resolve the Schema.org itemCondition URI for a WooCommerce product.
 *
 * @param WC_Product $product Product object.
 * @return string
 */
function companion_senja_get_product_condition_uri( $product ) {
	$product_id = method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;
	if ( method_exists( $product, 'get_parent_id' ) && (int) $product->get_parent_id() > 0 ) {
		$product_id = (int) $product->get_parent_id();
	}

	$allowed   = array( 'NewCondition', 'RefurbishedCondition', 'UsedCondition', 'DamagedCondition' );
	$condition = $product_id > 0 ? trim( (string) get_post_meta( $product_id, '_companion_senja_condition', true ) ) : '';
	if ( ! in_array( $condition, $allowed, true ) ) {
		$condition = (string) companion_senja_get_setting( 'default_item_condition', 'NewCondition' );
	}
	if ( ! in_array( $condition, $allowed, true ) ) {
		$condition = 'NewCondition';
	}

	return 'https://schema.org/' . $condition;
}

/**
 * Map a WooCommerce variation attribute slug to a Google-recognized ProductGroup variesBy property.
 *
 * @param string $attr_key Attribute key (e.g., pa_color, attribute_pa_size, material).
 * @return array{schema_uri: string, prop: string}|null
 */
function companion_senja_map_variant_attribute( $attr_key ) {
	$slug = strtolower( (string) $attr_key );
	$slug = preg_replace( '/^(?:attribute_)?(?:pa_)?/', '', $slug );
	$slug = trim( (string) $slug );

	$map = array(
		'color'   => array(
			'schema_uri' => 'https://schema.org/color',
			'prop'       => 'color',
		),
		'colour'  => array(
			'schema_uri' => 'https://schema.org/color',
			'prop'       => 'color',
		),
		'warna'   => array(
			'schema_uri' => 'https://schema.org/color',
			'prop'       => 'color',
		),
		'size'    => array(
			'schema_uri' => 'https://schema.org/size',
			'prop'       => 'size',
		),
		'ukuran'  => array(
			'schema_uri' => 'https://schema.org/size',
			'prop'       => 'size',
		),
		'material' => array(
			'schema_uri' => 'https://schema.org/material',
			'prop'       => 'material',
		),
		'bahan'   => array(
			'schema_uri' => 'https://schema.org/material',
			'prop'       => 'material',
		),
		'pattern' => array(
			'schema_uri' => 'https://schema.org/pattern',
			'prop'       => 'pattern',
		),
		'motif'   => array(
			'schema_uri' => 'https://schema.org/pattern',
			'prop'       => 'pattern',
		),
	);

	return isset( $map[ $slug ] ) ? $map[ $slug ] : null;
}

/**
 * Enrich a single Offer schema array with itemCondition, sale priceSpecification
 * (StrikethroughPrice), priceValidUntil, shippingDetails, and hasMerchantReturnPolicy.
 *
 * @param array      $offer            Offer schema array.
 * @param WC_Product $product          Product or variation object.
 * @param array|null $return_policy    MerchantReturnPolicy schema or null.
 * @param array|null $shipping_details OfferShippingDetails schema or null.
 * @return array
 */
function companion_senja_enrich_offer_schema( $offer, $product, $return_policy, $shipping_details ) {
	if ( ! is_array( $offer ) ) {
		return $offer;
	}

	if ( empty( $offer['itemCondition'] ) ) {
		$offer['itemCondition'] = companion_senja_get_product_condition_uri( $product );
	}

	$currency = ! empty( $offer['priceCurrency'] )
		? (string) $offer['priceCurrency']
		: ( function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : 'USD' );

	// Add ISO 8601 sale expiration date when scheduled.
	if ( empty( $offer['priceValidUntil'] ) && method_exists( $product, 'get_date_on_sale_to' ) ) {
		$sale_to = $product->get_date_on_sale_to();
		if ( is_object( $sale_to ) && method_exists( $sale_to, 'date' ) ) {
			$offer['priceValidUntil'] = $sale_to->date( 'c' );
		}
	}

	// Add StrikethroughPrice UnitPriceSpecification when product is actively on sale.
	if ( method_exists( $product, 'is_on_sale' ) && $product->is_on_sale() && method_exists( $product, 'get_regular_price' ) && method_exists( $product, 'get_sale_price' ) ) {
		$reg_price  = (float) $product->get_regular_price();
		$sale_price = (float) $product->get_sale_price();
		if ( $reg_price > 0 && $sale_price > 0 && $reg_price > $sale_price ) {
			$offer['priceSpecification'] = array(
				array(
					'@type'         => 'UnitPriceSpecification',
					'price'         => (string) $product->get_sale_price(),
					'priceCurrency' => $currency,
				),
				array(
					'@type'         => 'UnitPriceSpecification',
					'priceType'     => 'https://schema.org/StrikethroughPrice',
					'price'         => (string) $product->get_regular_price(),
					'priceCurrency' => $currency,
				),
			);
		}
	}

	$is_virtual = method_exists( $product, 'is_virtual' ) && $product->is_virtual();
	if ( ! $is_virtual ) {
		if ( null !== $return_policy && empty( $offer['hasMerchantReturnPolicy'] ) ) {
			$offer['hasMerchantReturnPolicy'] = $return_policy;
		}
		if ( null !== $shipping_details && empty( $offer['shippingDetails'] ) ) {
			$offer['shippingDetails'] = $shipping_details;
		}
	}

	return $offer;
}

/**
 * Enrich WooCommerce Product structured data with full Merchant Listings properties
 * and ProductGroup variant markup for variable products.
 *
 * @param array      $markup  Existing WooCommerce product schema.
 * @param WC_Product $product Product object.
 * @return array
 */
function companion_senja_enrich_merchant_product_schema( $markup, $product ) {
	if ( ! is_array( $markup ) || ! is_object( $product ) ) {
		return $markup;
	}

	$product_id       = method_exists( $product, 'get_id' ) ? (int) $product->get_id() : 0;
	$return_policy    = companion_senja_build_return_policy_schema();
	$shipping_details = companion_senja_build_shipping_details_schema();

	// Brand.
	if ( empty( $markup['brand'] ) ) {
		$brand_name = companion_senja_get_product_brand( $product );
		if ( '' !== $brand_name ) {
			$markup['brand'] = array(
				'@type' => 'Brand',
				'name'  => $brand_name,
			);
		}
	}

	// SKU, MPN, and GTIN/EAN/UPC/ISBN.
	$sku = method_exists( $product, 'get_sku' ) ? trim( (string) $product->get_sku() ) : '';
	if ( '' !== $sku && empty( $markup['sku'] ) ) {
		$markup['sku'] = $sku;
	}

	$custom_mpn = $product_id > 0 ? trim( (string) get_post_meta( $product_id, '_companion_senja_mpn', true ) ) : '';
	$mpn_val    = '' !== $custom_mpn ? $custom_mpn : $sku;
	if ( '' !== $mpn_val && empty( $markup['mpn'] ) ) {
		$markup['mpn'] = $mpn_val;
	}

	$gtin = companion_senja_get_product_gtin( $product );
	if ( '' !== $gtin ) {
		$gtin_key = companion_senja_get_gtin_schema_key( $gtin );
		if ( empty( $markup[ $gtin_key ] ) ) {
			$markup[ $gtin_key ] = $gtin;
		}
	}

	// Variable Products: build Google ProductGroup + hasVariant markup when enabled.
	$is_variable = method_exists( $product, 'is_type' ) && $product->is_type( 'variable' ) && method_exists( $product, 'get_children' ) && function_exists( 'wc_get_product' );
	if ( $is_variable && companion_senja_get_setting( 'product_group_schema', true ) ) {
		$currency      = function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : 'USD';
		$parent_link   = $product_id > 0 ? (string) get_permalink( $product_id ) : '';
		$parent_name   = method_exists( $product, 'get_name' ) ? companion_senja_clean_plain_text( $product->get_name() ) : '';
		$variants      = array();
		$varies_by_set = array();

		foreach ( array_slice( (array) $product->get_children(), 0, 24 ) as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation || ! is_object( $variation ) ) {
				continue;
			}
			$v_price = method_exists( $variation, 'get_price' ) ? (string) $variation->get_price() : '';
			$v_sku   = method_exists( $variation, 'get_sku' ) ? trim( (string) $variation->get_sku() ) : '';
			if ( '' === $v_price && '' === $v_sku ) {
				continue;
			}

			$v_stock = method_exists( $variation, 'is_in_stock' ) && $variation->is_in_stock()
				? 'https://schema.org/InStock'
				: 'https://schema.org/OutOfStock';

			$v_url = $parent_link;
			if ( '' !== $parent_link ) {
				if ( '' !== $v_sku ) {
					$v_url = add_query_arg( 'sku', rawurlencode( $v_sku ), $parent_link );
				} else {
					$v_url = add_query_arg( 'variation_id', absint( $variation_id ), $parent_link );
				}
			}

			$v_offer = array(
				'@type'         => 'Offer',
				'priceCurrency' => $currency,
				'availability'  => $v_stock,
			);
			if ( '' !== $v_price ) {
				$v_offer['price'] = $v_price;
			}
			if ( '' !== $v_url ) {
				$v_offer['url'] = $v_url;
			}
			$v_offer = companion_senja_enrich_offer_schema( $v_offer, $variation, $return_policy, $shipping_details );

			$v_item = array(
				'@type'  => 'Product',
				'name'   => method_exists( $variation, 'get_name' ) ? companion_senja_clean_plain_text( $variation->get_name() ) : $parent_name,
				'offers' => $v_offer,
			);
			if ( '' !== $v_sku ) {
				$v_item['sku'] = $v_sku;
				$v_item['mpn'] = $v_sku;
			}
			$v_gtin = companion_senja_get_product_gtin( $variation );
			if ( '' !== $v_gtin ) {
				$v_item[ companion_senja_get_gtin_schema_key( $v_gtin ) ] = $v_gtin;
			}
			if ( '' !== $v_url ) {
				$v_item['url'] = $v_url;
			}
			if ( method_exists( $variation, 'get_image_id' ) ) {
				$v_img_id = absint( $variation->get_image_id() );
				if ( $v_img_id > 0 ) {
					$v_img = wp_get_attachment_image_url( $v_img_id, 'full' );
					if ( $v_img ) {
						$v_item['image'] = $v_img;
					}
				}
			}

			// Map WooCommerce variation attributes (color, size, material, pattern) to Schema.org properties.
			if ( method_exists( $variation, 'get_variation_attributes' ) ) {
				$v_attrs = (array) $variation->get_variation_attributes();
				foreach ( $v_attrs as $attr_key => $attr_val ) {
					$attr_val = companion_senja_clean_plain_text( (string) $attr_val );
					if ( '' === $attr_val ) {
						continue;
					}
					$mapped = companion_senja_map_variant_attribute( $attr_key );
					if ( null !== $mapped ) {
						$v_item[ $mapped['prop'] ]                = $attr_val;
						$varies_by_set[ $mapped['schema_uri'] ]   = true;
					}
				}
			}

			$variants[] = $v_item;
		}

		if ( ! empty( $variants ) ) {
			$markup['@type']          = 'ProductGroup';
			$markup['productGroupID'] = '' !== $sku ? $sku : 'wc-product-' . $product_id;
			if ( ! empty( $varies_by_set ) ) {
				$markup['variesBy'] = array_keys( $varies_by_set );
			}
			$markup['hasVariant'] = $variants;
			// Per Google ProductGroup specification, individual offers belong on each variant Product.
			unset( $markup['offers'] );
			return $markup;
		}
	}

	// Simple, external, grouped, or fallback variable product offers enrichment.
	if ( ! empty( $markup['offers'] ) && is_array( $markup['offers'] ) ) {
		if ( isset( $markup['offers']['@type'] ) ) {
			$markup['offers'] = companion_senja_enrich_offer_schema( $markup['offers'], $product, $return_policy, $shipping_details );
		} else {
			foreach ( $markup['offers'] as $idx => $offer ) {
				$markup['offers'][ $idx ] = companion_senja_enrich_offer_schema( $offer, $product, $return_policy, $shipping_details );
			}
		}
	}

	return $markup;
}
add_filter( 'woocommerce_structured_data_product', 'companion_senja_enrich_merchant_product_schema', 15, 2 );
