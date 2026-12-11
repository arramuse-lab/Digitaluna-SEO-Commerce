<?php
/**
 * Plugin Name: Digitaluna SEO Commerce
 * Plugin URI:  https://github.com/arramuse-lab/Digitaluna-SEO-Commerce
 * Description: Purpose-built On-Page SEO for WooCommerce & WordPress ecommerce websites: Product & Category SEO metaboxes with live SERP preview and 0-100 score, Google Merchant Listings & ProductGroup variant schema, Shipping & Return policy markup, faceted filter/stock/sitemap crawl controls, automatic image ALT, and native SKU search.
 * Version:     1.2.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author:      Komara
 * Author URI:  https://github.com/arramuse-lab
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: companion-for-senja-store
 * Domain Path: /languages
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COMPANION_SENJA_VERSION', '1.2.0' );
define( 'COMPANION_SENJA_FILE', __FILE__ );
define( 'COMPANION_SENJA_BASENAME', plugin_basename( __FILE__ ) );
define( 'COMPANION_SENJA_DIR', plugin_dir_path( __FILE__ ) );
define( 'COMPANION_SENJA_URL', plugin_dir_url( __FILE__ ) );

/**
 * Retrieve a Senja Store theme option safely as an optional fallback when active.
 *
 * @param string $key     Theme mod key.
 * @param mixed  $default Default fallback value.
 * @return mixed
 */
function companion_senja_get_theme_option( $key, $default = '' ) {
	if ( function_exists( 'senja_store_get_option' ) ) {
		return senja_store_get_option( $key, $default );
	}
	return get_theme_mod( $key, $default );
}

/**
 * Normalize HTML markup and entities into clean plain text for meta tags, JSON-LD, and Markdown.
 *
 * @param string $text Raw string or HTML fragment.
 * @return string
 */
function companion_senja_clean_plain_text( $text ) {
	$text = (string) $text;
	$text = (string) preg_replace( '/<(?:br|\/p|\/div|\/li|\/h[1-6]|\/blockquote|\/tr)\b[^>]*>/i', ' ', $text );
	$text = wp_strip_all_tags( $text );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = (string) preg_replace( '/\s+/u', ' ', $text );
	return trim( $text );
}

/**
 * Default on/off state of each optional module.
 *
 * @return array
 */
function companion_senja_module_defaults() {
	return array(
		'seo'             => true,
		'merchant_schema' => true,
		'crawl_control'   => true,
		'sku_search'      => true,
		'agentic'         => true,
		'head_cleanup'    => false,
	);
}

/**
 * Determine whether an optional module is enabled.
 *
 * Modules can be toggled from SEO Commerce settings, or forced with the
 * `companion_senja_module_enabled` filter.
 *
 * @param string $module Module key: seo, merchant_schema, crawl_control, sku_search, agentic, or head_cleanup.
 * @return bool
 */
function companion_senja_is_module_enabled( $module ) {
	$defaults = companion_senja_module_defaults();
	$saved    = get_option( 'companion_senja_modules', array() );
	$modules  = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	$enabled  = isset( $modules[ $module ] ) ? (bool) $modules[ $module ] : false;

	/**
	 * Filter whether a Digitaluna SEO Commerce module is enabled.
	 *
	 * @param bool   $enabled Whether the module is enabled.
	 * @param string $module  Module key.
	 */
	return (bool) apply_filters( 'companion_senja_module_enabled', $enabled, $module );
}

/**
 * Default ecommerce on-page SEO settings.
 *
 * @return array
 */
function companion_senja_settings_defaults() {
	$base_country = '';
	$currency     = 'USD';
	if ( function_exists( 'WC' ) && WC()->countries ) {
		$base_country = (string) WC()->countries->get_base_country();
	}
	if ( function_exists( 'get_woocommerce_currency' ) ) {
		$currency = (string) get_woocommerce_currency();
	}

	return array(
		// Title & Meta templates.
		'title_separator'          => '|',
		'product_title_template'   => '{title} {sep} {site_name}',
		'product_meta_template'    => '{excerpt}',
		'category_title_template'  => '{title} {page}{sep} {site_name}',
		'category_meta_template'   => '{term_description}',
		'shop_title_template'      => '{title} {page}{sep} {site_name}',
		'shop_meta_template'       => '',
		'post_title_template'      => '{title} {sep} {site_name}',
		'post_meta_template'       => '{excerpt}',

		// Merchant Listings & Product Schema.
		'product_group_schema'     => true,
		'default_brand'            => '',
		'default_item_condition'   => 'NewCondition',
		'enable_return_policy'     => true,
		'return_country'           => $base_country,
		'return_days'              => 30,
		'return_method'            => 'ReturnByMail',
		'return_fees'              => 'FreeReturn',
		'enable_shipping_details'  => false,
		'shipping_country'         => $base_country,
		'shipping_rate'            => '0.00',
		'shipping_currency'        => $currency,
		'handling_min_days'        => 0,
		'handling_max_days'        => 2,
		'transit_min_days'         => 2,
		'transit_max_days'         => 5,

		// Crawl, Faceted Navigation, Stock & Sitemaps.
		'faceted_nav_strategy'     => 'canonical_to_clean',
		'custom_filter_params'     => '',
		'noindex_empty_categories' => true,
		'out_of_stock_behavior'    => 'keep_indexed',
		'noindex_transactional'    => true,
		'noindex_search_404'       => true,
		'align_xml_sitemaps'       => true,

		// Category & Product Image On-Page SEO.
		'render_category_bottom'   => true,
		'auto_image_alt'           => true,
		'image_alt_pattern'        => '{title} - {brand}',
	);
}

/**
 * Retrieve all merged plugin settings.
 *
 * @return array
 */
function companion_senja_get_settings() {
	$defaults = companion_senja_settings_defaults();
	$saved    = get_option( 'companion_senja_settings_data', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/**
 * Retrieve a single setting value cleanly.
 *
 * @param string $key     Setting key.
 * @param mixed  $default Optional fallback if key does not exist.
 * @return mixed
 */
function companion_senja_get_setting( $key, $default = null ) {
	$settings = companion_senja_get_settings();
	if ( array_key_exists( $key, $settings ) ) {
		return $settings[ $key ];
	}
	return $default;
}

/**
 * Resolve the brand name for a WooCommerce product.
 *
 * Priority: Per-product custom brand meta -> product_brand taxonomy ->
 * global default brand setting -> site name.
 *
 * @param WC_Product|int|null $product Product object or post ID.
 * @return string
 */
function companion_senja_get_product_brand( $product = null ) {
	$product_id = 0;
	if ( is_object( $product ) && method_exists( $product, 'get_id' ) ) {
		$product_id = (int) $product->get_id();
		if ( method_exists( $product, 'get_parent_id' ) && (int) $product->get_parent_id() > 0 ) {
			$product_id = (int) $product->get_parent_id();
		}
	} elseif ( is_numeric( $product ) ) {
		$product_id = absint( $product );
	}

	if ( $product_id > 0 ) {
		$custom_brand = trim( (string) get_post_meta( $product_id, '_companion_senja_brand', true ) );
		if ( '' !== $custom_brand ) {
			return companion_senja_clean_plain_text( $custom_brand );
		}

		foreach ( array( 'product_brand', 'pa_brand', 'pwb-brand' ) as $brand_tax ) {
			if ( taxonomy_exists( $brand_tax ) ) {
				$terms = get_the_terms( $product_id, $brand_tax );
				if ( is_array( $terms ) && ! empty( $terms ) && isset( $terms[0]->name ) ) {
					$term_name = companion_senja_clean_plain_text( $terms[0]->name );
					if ( '' !== $term_name ) {
						return $term_name;
					}
				}
			}
		}
	}

	$default_brand = trim( (string) companion_senja_get_setting( 'default_brand', '' ) );
	if ( '' !== $default_brand ) {
		return companion_senja_clean_plain_text( $default_brand );
	}

	return companion_senja_clean_plain_text( get_bloginfo( 'name' ) );
}

/**
 * Resolve a product's GTIN/EAN/UPC/ISBN identifier (custom meta or WooCommerce Global Unique ID).
 *
 * @param WC_Product|int|null $product Product object or post ID.
 * @return string
 */
function companion_senja_get_product_gtin( $product = null ) {
	$product_id = 0;
	if ( is_object( $product ) && method_exists( $product, 'get_id' ) ) {
		$product_id = (int) $product->get_id();
	} elseif ( is_numeric( $product ) ) {
		$product_id = absint( $product );
	}

	if ( $product_id > 0 ) {
		$custom_gtin = trim( (string) get_post_meta( $product_id, '_companion_senja_gtin', true ) );
		if ( '' !== $custom_gtin ) {
			return $custom_gtin;
		}
	}

	if ( is_object( $product ) && method_exists( $product, 'get_global_unique_id' ) ) {
		$wc_gtin = trim( (string) $product->get_global_unique_id() );
		if ( '' !== $wc_gtin ) {
			return $wc_gtin;
		}
	}

	if ( $product_id > 0 ) {
		$wc_meta_gtin = trim( (string) get_post_meta( $product_id, '_global_unique_id', true ) );
		if ( '' !== $wc_meta_gtin ) {
			return $wc_meta_gtin;
		}
	}

	return '';
}

/**
 * Determine the exact Schema.org GTIN property name from a numeric identifier length.
 *
 * @param string $gtin Raw GTIN/EAN/UPC/ISBN value.
 * @return string Schema.org property name (gtin8, gtin12, gtin13, gtin14, or gtin).
 */
function companion_senja_get_gtin_schema_key( $gtin ) {
	$digits = preg_replace( '/[^0-9]/', '', (string) $gtin );
	$len    = strlen( (string) $digits );
	if ( 8 === $len ) {
		return 'gtin8';
	}
	if ( 12 === $len ) {
		return 'gtin12';
	}
	if ( 13 === $len ) {
		return 'gtin13';
	}
	if ( 14 === $len ) {
		return 'gtin14';
	}
	return 'gtin';
}

/**
 * Format smart template tokens into a clean single-line string for SEO titles,
 * meta descriptions, or product image ALT text.
 *
 * @param string $template Template containing {token} placeholders.
 * @param array  $tokens   Associative map of token names (without braces) to values.
 * @return string
 */
function companion_senja_render_template( $template, $tokens = array() ) {
	$template = (string) $template;
	if ( '' === trim( $template ) ) {
		return '';
	}

	$sep = trim( (string) companion_senja_get_setting( 'title_separator', '|' ) );
	if ( '' === $sep ) {
		$sep = '|';
	}

	$defaults = array(
		'site_name' => companion_senja_clean_plain_text( get_bloginfo( 'name' ) ),
		'tagline'   => companion_senja_clean_plain_text( get_bloginfo( 'description', 'display' ) ),
		'sep'       => $sep,
		'separator' => $sep,
		'year'      => gmdate( 'Y' ),
		'page'      => '',
	);
	$merged   = array_merge( $defaults, $tokens );

	$replacements = array();
	foreach ( $merged as $key => $val ) {
		$replacements[ '{' . $key . '}' ] = companion_senja_clean_plain_text( (string) $val );
	}

	$output = strtr( $template, $replacements );
	// Remove any unresolved placeholders cleanly.
	$output = (string) preg_replace( '/\{[a-z0-9_]+\}/i', '', $output );
	// Collapse repeated whitespace and dangling/duplicate separators.
	$output = (string) preg_replace( '/\s+/u', ' ', $output );
	$quoted = preg_quote( $sep, '/' );
	$output = (string) preg_replace( '/(?:\s*' . $quoted . '\s*){2,}/u', ' ' . $sep . ' ', $output );
	$output = (string) preg_replace( '/^\s*' . $quoted . '\s*|\s*' . $quoted . '\s*$/u', '', $output );

	return trim( $output );
}

/**
 * Add a direct Settings link on the Plugins list screen.
 *
 * @param array $links Existing plugin action links.
 * @return array
 */
function companion_senja_plugin_action_links( $links ) {
	$settings_url = admin_url( 'admin.php?page=companion-for-senja-store' );
	$custom       = array(
		'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'companion-for-senja-store' ) . '</a>',
	);
	return array_merge( $custom, $links );
}
add_filter( 'plugin_action_links_' . COMPANION_SENJA_BASENAME, 'companion_senja_plugin_action_links' );

require_once COMPANION_SENJA_DIR . 'includes/settings.php';
require_once COMPANION_SENJA_DIR . 'includes/meta-box.php';
require_once COMPANION_SENJA_DIR . 'includes/taxonomy-seo.php';

/**
 * Load the enabled optional modules once the active theme is available.
 */
function companion_senja_load_modules() {
	if ( companion_senja_is_module_enabled( 'seo' ) ) {
		require_once COMPANION_SENJA_DIR . 'includes/seo.php';
	}
	if ( companion_senja_is_module_enabled( 'merchant_schema' ) ) {
		require_once COMPANION_SENJA_DIR . 'includes/merchant-schema.php';
	}
	if ( companion_senja_is_module_enabled( 'crawl_control' ) ) {
		require_once COMPANION_SENJA_DIR . 'includes/crawl-control.php';
	}
	if ( companion_senja_is_module_enabled( 'sku_search' ) ) {
		require_once COMPANION_SENJA_DIR . 'includes/sku-search.php';
	}
	if ( companion_senja_is_module_enabled( 'agentic' ) ) {
		require_once COMPANION_SENJA_DIR . 'includes/agentic.php';
	}
	if ( companion_senja_is_module_enabled( 'head_cleanup' ) ) {
		require_once COMPANION_SENJA_DIR . 'includes/head-cleanup.php';
	}
}
add_action( 'after_setup_theme', 'companion_senja_load_modules', 20 );

/**
 * Flush cached agent manifests when plugin settings change.
 */
function companion_senja_on_modules_updated() {
	delete_transient( 'companion_senja_llms_txt' );
}
add_action( 'update_option_companion_senja_modules', 'companion_senja_on_modules_updated' );
add_action( 'update_option_companion_senja_settings_data', 'companion_senja_on_modules_updated' );
