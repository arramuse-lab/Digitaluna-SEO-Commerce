<?php
/**
 * Plugin Name: Arramuse Companion for Senja Store
 * Plugin URI:  https://github.com/arramuse-lab/SenjaStore-WordPressTheme
 * Description: Companion plugin for the Senja Store WordPress theme by Arramuse Lab. Adds JSON example content upload/import, Technical SEO & Schema.org JSON-LD, Agentic Browsing (/llms.txt, /.well-known/ard.json, WebMCP), and optional WordPress head cleanup.
 * Version:     1.1.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author:      Komara
 * Author URI:  https://arramuse-lab.github.io/SenjaStore-WordPressTheme/
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: arramuse-companion-for-senja-store
 *
 * @package Arramuse_Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ARRAMUSE_SENJA_VERSION', '1.1.0' );
define( 'ARRAMUSE_SENJA_DIR', plugin_dir_path( __FILE__ ) );
define( 'ARRAMUSE_SENJA_URL', plugin_dir_url( __FILE__ ) );

/**
 * Retrieve a Senja Store theme option safely, even if another theme is active.
 *
 * @param string $key     Theme mod key.
 * @param mixed  $default Default fallback value.
 * @return mixed
 */
function arramuse_senja_get_theme_option( $key, $default = '' ) {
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
function arramuse_senja_clean_plain_text( $text ) {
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
function arramuse_senja_module_defaults() {
	return array(
		'seo'          => true,
		'agentic'      => true,
		'head_cleanup' => true,
	);
}

/**
 * Determine whether an optional module is enabled.
 *
 * Modules can be toggled from Appearance > Senja Store Importer, or forced with the
 * `arramuse_senja_module_enabled` filter.
 *
 * @param string $module Module key: seo, agentic, or head_cleanup.
 * @return bool
 */
function arramuse_senja_is_module_enabled( $module ) {
	$defaults = arramuse_senja_module_defaults();
	$saved    = get_option( 'arramuse_senja_modules', array() );
	$modules  = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
	$enabled  = isset( $modules[ $module ] ) ? (bool) $modules[ $module ] : false;

	/**
	 * Filter whether an Arramuse Companion for Senja Store module is enabled.
	 *
	 * @param bool   $enabled Whether the module is enabled.
	 * @param string $module  Module key.
	 */
	return (bool) apply_filters( 'arramuse_senja_module_enabled', $enabled, $module );
}

require_once ARRAMUSE_SENJA_DIR . 'includes/importer.php';

/**
 * Load the enabled optional modules once the active theme is available.
 */
function arramuse_senja_load_modules() {
	if ( arramuse_senja_is_module_enabled( 'seo' ) ) {
		require_once ARRAMUSE_SENJA_DIR . 'includes/seo.php';
	}
	if ( arramuse_senja_is_module_enabled( 'agentic' ) ) {
		require_once ARRAMUSE_SENJA_DIR . 'includes/agentic.php';
	}
	if ( arramuse_senja_is_module_enabled( 'head_cleanup' ) ) {
		require_once ARRAMUSE_SENJA_DIR . 'includes/head-cleanup.php';
	}
}
add_action( 'after_setup_theme', 'arramuse_senja_load_modules', 20 );

/**
 * Flush cached agent manifests when the module settings change.
 */
function arramuse_senja_on_modules_updated() {
	delete_transient( 'arramuse_senja_llms_txt' );
}
add_action( 'update_option_arramuse_senja_modules', 'arramuse_senja_on_modules_updated' );
