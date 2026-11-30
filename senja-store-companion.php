<?php
/**
 * Plugin Name: Senja Store Companion
 * Plugin URI:  https://github.com/arramuse-lab/SenjaStore-WordPressTheme
 * Description: Companion plugin for the Senja Store WordPress theme. Adds JSON example content upload/import, Technical SEO & Schema.org JSON-LD, Chrome Lighthouse Agentic Browsing (/llms.txt, /.well-known/ard.json, WebMCP), and optional WordPress head cleanup.
 * Version:     1.0.0
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Author:      Komara
 * Author URI:  https://arramuse-lab.github.io/SenjaStore-WordPressTheme/
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: senja-store-companion
 *
 * @package Senja_Store_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SENJA_COMPANION_VERSION', '1.0.0' );
define( 'SENJA_COMPANION_DIR', plugin_dir_path( __FILE__ ) );
define( 'SENJA_COMPANION_URL', plugin_dir_url( __FILE__ ) );

/**
 * Retrieve a Senja Store theme option safely, even if another theme is active.
 *
 * @param string $key     Theme mod key.
 * @param mixed  $default Default fallback value.
 * @return mixed
 */
function senja_companion_get_theme_option( $key, $default = '' ) {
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
function senja_companion_clean_plain_text( $text ) {
	$text = (string) $text;
	$text = (string) preg_replace( '/<(?:br|\/p|\/div|\/li|\/h[1-6]|\/blockquote|\/tr)\b[^>]*>/i', ' ', $text );
	$text = wp_strip_all_tags( $text );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = (string) preg_replace( '/\s+/u', ' ', $text );
	return trim( $text );
}

require_once SENJA_COMPANION_DIR . 'includes/importer.php';
require_once SENJA_COMPANION_DIR . 'includes/seo.php';
require_once SENJA_COMPANION_DIR . 'includes/agentic.php';
require_once SENJA_COMPANION_DIR . 'includes/head-cleanup.php';
