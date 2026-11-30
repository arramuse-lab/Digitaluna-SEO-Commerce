<?php
/**
 * Arramuse Companion for Senja Store uninstall routine.
 *
 * Removes plugin-owned options and transients. Imported example content, media,
 * and Senja Store theme_mods are user/theme data and are intentionally kept.
 *
 * @package Arramuse_Companion_For_Senja_Store
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'arramuse_senja_modules' );
delete_option( 'arramuse_senja_placeholder_attachment_id' );
delete_transient( 'arramuse_senja_llms_txt' );
