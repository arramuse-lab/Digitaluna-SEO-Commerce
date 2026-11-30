<?php
/**
 * Senja Store Companion: Optional WordPress head & emoji cleanup.
 *
 * Removes legacy head links and core emoji assets to reduce Total Blocking Time
 * and document payload size.
 *
 * @package Senja_Store_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Remove legacy WordPress head clutter and emoji scripts/styles (including WP 6.4+ hooks).
 */
function senja_companion_cleanup_wp_head() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
}
add_action( 'init', 'senja_companion_cleanup_wp_head' );

/**
 * Remove emoji DNS prefetch entry added by core (handles string and array hint formats).
 *
 * @param array  $urls          URLs to print for resource hints.
 * @param string $relation_type Relation type.
 * @return array
 */
function senja_companion_disable_emoji_dns_prefetch( $urls, $relation_type ) {
	if ( 'dns-prefetch' !== $relation_type ) {
		return $urls;
	}
	return array_filter(
		$urls,
		function ( $url ) {
			$href = is_array( $url ) ? ( isset( $url['href'] ) ? (string) $url['href'] : '' ) : (string) $url;
			return '' === $href || false === strpos( $href, 's.w.org/images/core/emoji' );
		}
	);
}
add_filter( 'wp_resource_hints', 'senja_companion_disable_emoji_dns_prefetch', 10, 2 );
