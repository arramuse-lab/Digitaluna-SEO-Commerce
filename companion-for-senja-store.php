<?php
/**
 * Plugin Name: Companion for Senja Store
 * Plugin URI:  https://github.com/arramuse-lab/SenjaStore-WordPressTheme
 * Description: Companion plugin for the Senja Store WordPress theme by Arramuse Lab. Adds JSON example content upload/import, Technical SEO & Schema.org JSON-LD, Agentic Browsing (/llms.txt, /.well-known/ard.json, WebMCP), and optional WordPress head cleanup.
 * Version:     1.2.3
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author:      Komara
 * Author URI:  https://arramuse-lab.github.io/SenjaStore-WordPressTheme/
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: companion-for-senja-store
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COMPANION_SENJA_VERSION', '1.2.3' );
define( 'COMPANION_SENJA_DIR', plugin_dir_path( __FILE__ ) );
define( 'COMPANION_SENJA_URL', plugin_dir_url( __FILE__ ) );

/**
 * Retrieve a Senja Store theme option safely, even if another theme is active.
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
		'seo'          => true,
		'sku_search'   => true,
		'agentic'      => true,
		'head_cleanup' => true,
	);
}

/**
 * Determine whether an optional module is enabled.
 *
 * Modules can be toggled from Appearance > Senja Store Importer, or forced with the
 * `companion_senja_module_enabled` filter.
 *
 * @param string $module Module key: seo, sku_search, agentic, or head_cleanup.
 * @return bool
 */
function companion_senja_is_module_enabled( $module ) {
	$defaults = companion_senja_module_defaults();
	$saved    = get_option( 'companion_senja_modules', array() );
	$modules  = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	$enabled  = isset( $modules[ $module ] ) ? (bool) $modules[ $module ] : false;

	/**
	 * Filter whether a Companion for Senja Store module is enabled.
	 *
	 * @param bool   $enabled Whether the module is enabled.
	 * @param string $module  Module key.
	 */
	return (bool) apply_filters( 'companion_senja_module_enabled', $enabled, $module );
}

require_once COMPANION_SENJA_DIR . 'includes/importer.php';

/**
 * Load the enabled optional modules once the active theme is available.
 */
function companion_senja_load_modules() {
	if ( companion_senja_is_module_enabled( 'seo' ) ) {
		require_once COMPANION_SENJA_DIR . 'includes/seo.php';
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
 * Flush cached agent manifests when the module settings change.
 */
function companion_senja_on_modules_updated() {
	delete_transient( 'companion_senja_llms_txt' );
}
add_action( 'update_option_companion_senja_modules', 'companion_senja_on_modules_updated' );
