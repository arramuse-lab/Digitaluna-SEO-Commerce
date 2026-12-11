<?php
/**
 * Digitaluna SEO Commerce: Dashboard Module Controls & Example Content Importer.
 *
 * Registers Appearance > Digitaluna SEO Commerce with:
 * - Upload Content Example (.json) importer (sanitized & idempotent)
 * - One-click built-in example content import
 * - Downloadable JSON example template
 * - Quick link to Liquid Glass & Color Customizer options
 * - Per-module enable/disable switches
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the Appearance > Digitaluna SEO Commerce admin page.
 */
function companion_senja_add_admin_menu() {
	add_theme_page(
		esc_html__( 'Digitaluna SEO Commerce', 'companion-for-senja-store' ),
		esc_html__( 'Digitaluna SEO Commerce', 'companion-for-senja-store' ),
		'edit_theme_options',
		'companion-for-senja-store',
		'companion_senja_render_admin_page'
	);
}
add_action( 'admin_menu', 'companion_senja_add_admin_menu' );

/**
 * Sanitize the optional module toggles.
 *
 * @param mixed $input Raw submitted value.
 * @return array
 */
function companion_senja_sanitize_modules( $input ) {
	$input     = is_array( $input ) ? $input : array();
	$sanitized = array();
	foreach ( array_keys( companion_senja_module_defaults() ) as $key ) {
		$sanitized[ $key ] = ! empty( $input[ $key ] );
	}
	return $sanitized;
}

/**
 * Register the optional module settings.
 */
function companion_senja_register_settings() {
	register_setting(
		'companion_senja_settings',
		'companion_senja_modules',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'companion_senja_sanitize_modules',
			'default'           => companion_senja_module_defaults(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'companion_senja_register_settings' );

/**
 * Allow users who can access the importer page to save module settings.
 *
 * @return string
 */
function companion_senja_settings_capability() {
	return 'edit_theme_options';
}
add_filter( 'option_page_capability_companion_senja_settings', 'companion_senja_settings_capability' );

/**
 * Sanitize checkbox value.
 *
 * @param mixed $checked Input value.
 * @return bool
 */
function companion_senja_sanitize_checkbox( $checked ) {
	return ! empty( $checked );
}

/**
 * Sanitize a primary hex color (defaults to #0F766E).
 *
 * @param mixed $color Input color.
 * @return string
 */
function companion_senja_sanitize_hex_color( $color ) {
	if ( function_exists( 'senja_store_sanitize_hex_color' ) ) {
		return senja_store_sanitize_hex_color( $color );
	}
	$sanitized = sanitize_hex_color( (string) $color );
	return $sanitized ? $sanitized : '#0F766E';
}

/**
 * Sanitize the Liquid Glass surface tint color (defaults to #FFFFFF).
 *
 * @param mixed $color Input color.
 * @return string
 */
function companion_senja_sanitize_glass_color( $color ) {
	if ( function_exists( 'senja_store_sanitize_glass_color' ) ) {
		return senja_store_sanitize_glass_color( $color );
	}
	$sanitized = sanitize_hex_color( (string) $color );
	return $sanitized ? $sanitized : '#FFFFFF';
}

/**
 * Sanitize the Liquid Glass secondary ambient glow color (defaults to #F59E0B).
 *
 * @param mixed $color Input color.
 * @return string
 */
function companion_senja_sanitize_glass_secondary_color( $color ) {
	if ( function_exists( 'senja_store_sanitize_glass_secondary_color' ) ) {
		return senja_store_sanitize_glass_secondary_color( $color );
	}
	$sanitized = sanitize_hex_color( (string) $color );
	return $sanitized ? $sanitized : '#F59E0B';
}

/**
 * Sanitize Liquid Glass preset key.
 *
 * @param mixed $preset Preset identifier.
 * @return string
 */
function companion_senja_sanitize_glass_preset( $preset ) {
	if ( function_exists( 'senja_store_sanitize_glass_preset' ) ) {
		return senja_store_sanitize_glass_preset( $preset );
	}
	$preset  = sanitize_key( (string) $preset );
	$allowed = array( 'senja', 'ocean', 'rose', 'lavender', 'emerald', 'custom' );
	return in_array( $preset, $allowed, true ) ? $preset : 'senja';
}

/**
 * Sanitize Liquid Glass surface opacity (45 to 95 percent).
 *
 * @param mixed $value Input opacity percentage.
 * @return int
 */
function companion_senja_sanitize_glass_opacity( $value ) {
	if ( function_exists( 'senja_store_sanitize_glass_opacity' ) ) {
		return senja_store_sanitize_glass_opacity( $value );
	}
	return max( 45, min( 95, absint( $value ) ) );
}

/**
 * Sanitize Liquid Glass backdrop blur radius (0 to 28 px).
 *
 * @param mixed $value Input blur radius.
 * @return int
 */
function companion_senja_sanitize_glass_blur( $value ) {
	if ( function_exists( 'senja_store_sanitize_glass_blur' ) ) {
		return senja_store_sanitize_glass_blur( $value );
	}
	return max( 0, min( 28, absint( $value ) ) );
}

/**
 * Read a local file using the WordPress Filesystem API.
 *
 * @param string $path Absolute local file path.
 * @return string|false File contents or false on failure.
 */
function companion_senja_read_local_file( $path ) {
	if ( ! is_string( $path ) || '' === $path || ! file_exists( $path ) || ! is_readable( $path ) ) {
		return false;
	}
	if ( ! function_exists( 'WP_Filesystem' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	global $wp_filesystem;
	if ( ! $wp_filesystem && function_exists( 'WP_Filesystem' ) ) {
		WP_Filesystem();
	}
	if ( is_object( $wp_filesystem ) && method_exists( $wp_filesystem, 'get_contents' ) ) {
		return $wp_filesystem->get_contents( $path );
	}
	return false;
}

/**
 * Import or reuse the Senja Store placeholder image in the Media Library.
 *
 * @return int Attachment ID or 0 on failure.
 */
function companion_senja_get_demo_placeholder_attachment_id() {
	$existing_id = absint( get_option( 'companion_senja_placeholder_attachment_id', 0 ) );
	if ( $existing_id > 0 && function_exists( 'wp_attachment_is_image' ) && wp_attachment_is_image( $existing_id ) ) {
		return $existing_id;
	}

	$source   = get_template_directory() . '/assets/images/placeholder.jpg';
	$contents = companion_senja_read_local_file( $source );
	if ( false === $contents ) {
		return 0;
	}

	$upload = wp_upload_bits( 'senja-store-example-placeholder.jpg', null, $contents );
	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
		return 0;
	}

	$filetype      = wp_check_filetype( basename( $upload['file'] ), null );
	$attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => ! empty( $filetype['type'] ) ? $filetype['type'] : 'image/jpeg',
			'post_title'     => __( 'Senja Store Example Image', 'companion-for-senja-store' ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$upload['file']
	);

	if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
		return 0;
	}

	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}
	$metadata = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );
	if ( is_array( $metadata ) ) {
		wp_update_attachment_metadata( $attachment_id, $metadata );
	}
	update_option( 'companion_senja_placeholder_attachment_id', (int) $attachment_id, false );

	return (int) $attachment_id;
}

/**
 * Sanitize and apply whitelisted Customizer settings from an example content payload.
 *
 * @param array $settings Key/value map of theme_mods.
 * @return int Number of applied theme options.
 */
function companion_senja_import_customizer_settings( $settings ) {
	if ( ! is_array( $settings ) ) {
		return 0;
	}

	$sanitizers = array(
		'senja_hero_show'            => 'companion_senja_sanitize_checkbox',
		'senja_hero_title'           => 'sanitize_text_field',
		'senja_hero_subtitle'        => 'sanitize_textarea_field',
		'senja_hero_button_text'     => 'sanitize_text_field',
		'senja_hero_button_url'      => 'esc_url_raw',
		'senja_primary_color'        => 'companion_senja_sanitize_hex_color',
		'senja_glass_preset'         => 'companion_senja_sanitize_glass_preset',
		'senja_glass_tint_color'     => 'companion_senja_sanitize_glass_color',
		'senja_glass_glow_primary'   => 'companion_senja_sanitize_hex_color',
		'senja_glass_glow_secondary' => 'companion_senja_sanitize_glass_secondary_color',
		'senja_glass_opacity'        => 'companion_senja_sanitize_glass_opacity',
		'senja_glass_blur'           => 'companion_senja_sanitize_glass_blur',
		'senja_announcement_text'    => 'sanitize_text_field',
		'senja_show_categories'      => 'companion_senja_sanitize_checkbox',
		'senja_show_products'        => 'companion_senja_sanitize_checkbox',
		'senja_show_product_sku'     => 'companion_senja_sanitize_checkbox',
		'senja_show_promos'          => 'companion_senja_sanitize_checkbox',
		'senja_show_trust'           => 'companion_senja_sanitize_checkbox',
		'senja_show_blog'            => 'companion_senja_sanitize_checkbox',
	);

	$applied = 0;
	foreach ( $settings as $key => $value ) {
		if ( ! isset( $sanitizers[ $key ] ) || ! is_callable( $sanitizers[ $key ] ) ) {
			continue;
		}
		set_theme_mod( $key, call_user_func( $sanitizers[ $key ], $value ) );
		++$applied;
	}

	return $applied;
}

/**
 * Find an existing post/page/product by slug so repeated imports stay idempotent.
 *
 * @param string $slug      Post slug.
 * @param string $post_type Post type.
 * @return int Existing post ID or 0.
 */
function companion_senja_find_post_by_slug( $slug, $post_type ) {
	if ( '' === $slug ) {
		return 0;
	}
	$found = get_posts(
		array(
			'name'           => $slug,
			'post_type'      => $post_type,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	return ! empty( $found ) ? (int) $found[0] : 0;
}

/**
 * Import pages, posts, WooCommerce products, and Customizer options from decoded JSON data.
 *
 * @param array $data    Decoded JSON payload.
 * @param array $options Flags: import_pages, import_posts, import_products, import_customizer.
 * @return array|WP_Error Summary counts on success, or WP_Error on invalid data.
 */
function companion_senja_import_example_payload( $data, $options = array() ) {
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'companion_senja_invalid_payload', __( 'The example content file must contain a valid JSON object.', 'companion-for-senja-store' ) );
	}

	$defaults = array(
		'import_pages'      => true,
		'import_posts'      => true,
		'import_products'   => true,
		'import_customizer' => true,
	);
	$opts     = wp_parse_args( $options, $defaults );

	$summary = array(
		'pages_created'      => 0,
		'pages_skipped'      => 0,
		'posts_created'      => 0,
		'posts_skipped'      => 0,
		'products_created'   => 0,
		'products_skipped'   => 0,
		'customizer_applied' => 0,
	);

	$thumb_id = 0;
	if ( ( ! empty( $opts['import_posts'] ) && ! empty( $data['posts'] ) ) || ( ! empty( $opts['import_products'] ) && ! empty( $data['products'] ) && class_exists( 'WooCommerce' ) ) ) {
		$thumb_id = companion_senja_get_demo_placeholder_attachment_id();
	}

	// Import pages.
	if ( ! empty( $opts['import_pages'] ) && ! empty( $data['pages'] ) && is_array( $data['pages'] ) ) {
		foreach ( $data['pages'] as $item ) {
			if ( ! is_array( $item ) || empty( $item['title'] ) ) {
				continue;
			}
			$title = sanitize_text_field( (string) $item['title'] );
			$slug  = ! empty( $item['slug'] ) ? sanitize_title( (string) $item['slug'] ) : sanitize_title( $title );
			if ( companion_senja_find_post_by_slug( $slug, 'page' ) > 0 ) {
				++$summary['pages_skipped'];
				continue;
			}
			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_name'    => $slug,
					'post_content' => isset( $item['content'] ) ? wp_kses_post( (string) $item['content'] ) : '',
					'post_excerpt' => isset( $item['excerpt'] ) ? sanitize_textarea_field( (string) $item['excerpt'] ) : '',
				),
				true
			);
			if ( ! is_wp_error( $page_id ) && $page_id > 0 ) {
				++$summary['pages_created'];
			}
		}
	}

	// Import blog posts.
	if ( ! empty( $opts['import_posts'] ) && ! empty( $data['posts'] ) && is_array( $data['posts'] ) ) {
		foreach ( $data['posts'] as $item ) {
			if ( ! is_array( $item ) || empty( $item['title'] ) ) {
				continue;
			}
			$title = sanitize_text_field( (string) $item['title'] );
			$slug  = ! empty( $item['slug'] ) ? sanitize_title( (string) $item['slug'] ) : sanitize_title( $title );
			if ( companion_senja_find_post_by_slug( $slug, 'post' ) > 0 ) {
				++$summary['posts_skipped'];
				continue;
			}
			$cat_ids = array();
			if ( ! empty( $item['categories'] ) && is_array( $item['categories'] ) ) {
				foreach ( $item['categories'] as $cat_name ) {
					$cat_name = sanitize_text_field( (string) $cat_name );
					if ( '' === $cat_name ) {
						continue;
					}
					$term = term_exists( $cat_name, 'category' );
					if ( ! $term ) {
						$term = wp_insert_term( $cat_name, 'category' );
					}
					if ( ! is_wp_error( $term ) && isset( $term['term_id'] ) ) {
						$cat_ids[] = (int) $term['term_id'];
					}
				}
			}
			$post_id = wp_insert_post(
				array(
					'post_type'     => 'post',
					'post_status'   => 'publish',
					'post_title'    => $title,
					'post_name'     => $slug,
					'post_content'  => isset( $item['content'] ) ? wp_kses_post( (string) $item['content'] ) : '',
					'post_excerpt'  => isset( $item['excerpt'] ) ? sanitize_textarea_field( (string) $item['excerpt'] ) : '',
					'post_category' => $cat_ids,
				),
				true
			);
			if ( ! is_wp_error( $post_id ) && $post_id > 0 ) {
				if ( $thumb_id > 0 ) {
					set_post_thumbnail( $post_id, $thumb_id );
				}
				++$summary['posts_created'];
			}
		}
	}

	// Import WooCommerce sample products (when WooCommerce is active).
	if ( ! empty( $opts['import_products'] ) && ! empty( $data['products'] ) && is_array( $data['products'] ) && class_exists( 'WC_Product_Simple' ) ) {
		foreach ( $data['products'] as $item ) {
			if ( ! is_array( $item ) || empty( $item['title'] ) ) {
				continue;
			}
			$title = sanitize_text_field( (string) $item['title'] );
			$slug  = ! empty( $item['slug'] ) ? sanitize_title( (string) $item['slug'] ) : sanitize_title( $title );
			if ( companion_senja_find_post_by_slug( $slug, 'product' ) > 0 ) {
				++$summary['products_skipped'];
				continue;
			}

			$product = new WC_Product_Simple();
			$product->set_name( $title );
			$product->set_slug( $slug );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			if ( ! empty( $item['sku'] ) && method_exists( $product, 'set_sku' ) ) {
				try {
					$product->set_sku( sanitize_text_field( (string) $item['sku'] ) );
				} catch ( Exception $e ) {
					// Skip duplicate SKU gracefully so import continues cleanly.
				}
			}
			if ( isset( $item['regular_price'] ) && '' !== (string) $item['regular_price'] ) {
				$reg_price = function_exists( 'wc_format_decimal' ) ? wc_format_decimal( (string) $item['regular_price'] ) : (string) (float) $item['regular_price'];
				$product->set_regular_price( $reg_price );
			}
			if ( isset( $item['sale_price'] ) && '' !== (string) $item['sale_price'] ) {
				$sale_price = function_exists( 'wc_format_decimal' ) ? wc_format_decimal( (string) $item['sale_price'] ) : (string) (float) $item['sale_price'];
				$product->set_sale_price( $sale_price );
			}
			if ( ! empty( $item['featured'] ) ) {
				$product->set_featured( true );
			}
			if ( isset( $item['short_description'] ) ) {
				$product->set_short_description( wp_kses_post( (string) $item['short_description'] ) );
			}
			if ( isset( $item['description'] ) ) {
				$product->set_description( wp_kses_post( (string) $item['description'] ) );
			}
			if ( $thumb_id > 0 ) {
				$product->set_image_id( $thumb_id );
			}

			$term_ids = array();
			if ( ! empty( $item['categories'] ) && is_array( $item['categories'] ) ) {
				foreach ( $item['categories'] as $cat_name ) {
					$cat_name = sanitize_text_field( (string) $cat_name );
					if ( '' === $cat_name ) {
						continue;
					}
					$term = term_exists( $cat_name, 'product_cat' );
					if ( ! $term ) {
						$term = wp_insert_term( $cat_name, 'product_cat' );
					}
					if ( ! is_wp_error( $term ) && isset( $term['term_id'] ) ) {
						$term_ids[] = (int) $term['term_id'];
					}
				}
			}
			if ( ! empty( $term_ids ) ) {
				$product->set_category_ids( $term_ids );
			}

			$product_id = $product->save();
			if ( $product_id > 0 ) {
				++$summary['products_created'];
			}
		}
	}

	// Apply whitelisted Customizer & Liquid Glass options.
	if ( ! empty( $opts['import_customizer'] ) && ! empty( $data['customizer'] ) && is_array( $data['customizer'] ) ) {
		$summary['customizer_applied'] = companion_senja_import_customizer_settings( $data['customizer'] );
	}

	if ( function_exists( 'companion_senja_flush_llms_cache' ) ) {
		companion_senja_flush_llms_cache();
	}

	return $summary;
}

/**
 * Handle downloading the bundled content-example.json template cleanly from WP Admin.
 */
function companion_senja_handle_download_example() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to download example content.', 'companion-for-senja-store' ) );
	}
	check_admin_referer( 'companion_senja_download_example' );

	$file     = COMPANION_SENJA_DIR . 'assets/demo/content-example.json';
	$contents = companion_senja_read_local_file( $file );
	if ( false === $contents ) {
		wp_die( esc_html__( 'Unable to read example content template file.', 'companion-for-senja-store' ) );
	}

	$decoded = json_decode( $contents, true );
	if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
		wp_die( esc_html__( 'Example content template file is invalid.', 'companion-for-senja-store' ) );
	}

	$json = wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	if ( false === $json ) {
		wp_die( esc_html__( 'Unable to encode example content template file.', 'companion-for-senja-store' ) );
	}

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="senja-store-content-example.json"' );
	header( 'Content-Length: ' . strlen( $json ) );
	echo wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	exit;
}
add_action( 'admin_post_companion_senja_download_example', 'companion_senja_handle_download_example' );

/**
 * Process POST submissions on the Appearance > Digitaluna SEO Commerce page.
 *
 * @return array|WP_Error|null Result summary, error, or null if not submitted.
 */
function companion_senja_process_admin_import_request() {
	if ( ! isset( $_POST['companion_senja_import_nonce'] ) ) {
		return null;
	}
	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'publish_posts' ) ) {
		return new WP_Error( 'companion_senja_forbidden', __( 'You do not have permission to import example content.', 'companion-for-senja-store' ) );
	}
	check_admin_referer( 'companion_senja_import_example', 'companion_senja_import_nonce' );

	$action  = isset( $_POST['companion_senja_import_action'] ) ? sanitize_key( wp_unslash( $_POST['companion_senja_import_action'] ) ) : '';
	$options = array(
		'import_pages'      => ! empty( $_POST['companion_senja_import_pages'] ),
		'import_posts'      => ! empty( $_POST['companion_senja_import_posts'] ),
		'import_products'   => ! empty( $_POST['companion_senja_import_products'] ),
		'import_customizer' => ! empty( $_POST['companion_senja_import_customizer'] ),
	);

	if ( 'builtin' === $action ) {
		$path = COMPANION_SENJA_DIR . 'assets/demo/content-example.json';
		$raw  = companion_senja_read_local_file( $path );
		if ( false === $raw ) {
			return new WP_Error( 'companion_senja_missing_builtin', __( 'Built-in example content file is missing.', 'companion-for-senja-store' ) );
		}
	} elseif ( 'upload' === $action ) {
		if ( empty( $_FILES['companion_senja_example_file'] ) || ! is_array( $_FILES['companion_senja_example_file'] ) ) {
			return new WP_Error( 'companion_senja_no_file', __( 'Please choose a .json content example file to upload.', 'companion-for-senja-store' ) );
		}
		$upload_error = isset( $_FILES['companion_senja_example_file']['error'] ) ? absint( $_FILES['companion_senja_example_file']['error'] ) : UPLOAD_ERR_NO_FILE;
		if ( UPLOAD_ERR_OK !== $upload_error ) {
			return new WP_Error( 'companion_senja_upload_error', __( 'File upload failed. Please select a valid .json file and try again.', 'companion-for-senja-store' ) );
		}
		$max_bytes = defined( 'MB_IN_BYTES' ) ? 2 * MB_IN_BYTES : 2097152;
		$file_size = isset( $_FILES['companion_senja_example_file']['size'] ) ? absint( $_FILES['companion_senja_example_file']['size'] ) : 0;
		if ( $file_size <= 0 || $file_size > $max_bytes ) {
			return new WP_Error( 'companion_senja_file_size', __( 'Uploaded file must be between 1 byte and 2 MB.', 'companion-for-senja-store' ) );
		}
		$file_name = isset( $_FILES['companion_senja_example_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['companion_senja_example_file']['name'] ) ) : '';
		$ext       = strtolower( (string) pathinfo( $file_name, PATHINFO_EXTENSION ) );
		if ( 'json' !== $ext ) {
			return new WP_Error( 'companion_senja_file_type', __( 'Only .json example content files are supported.', 'companion-for-senja-store' ) );
		}
		$tmp_name = isset( $_FILES['companion_senja_example_file']['tmp_name'] ) ? sanitize_text_field( wp_unslash( $_FILES['companion_senja_example_file']['tmp_name'] ) ) : '';
		if ( '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			return new WP_Error( 'companion_senja_invalid_tmp', __( 'Uploaded file could not be verified.', 'companion-for-senja-store' ) );
		}
		$raw = companion_senja_read_local_file( $tmp_name );
	} else {
		return new WP_Error( 'companion_senja_unknown_action', __( 'Unknown import action.', 'companion-for-senja-store' ) );
	}

	if ( false === $raw || '' === trim( $raw ) ) {
		return new WP_Error( 'companion_senja_empty_file', __( 'The content example file is empty.', 'companion-for-senja-store' ) );
	}

	$decoded = json_decode( $raw, true );
	if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
		return new WP_Error( 'companion_senja_bad_json', __( 'Invalid JSON format. Please check the file syntax and try again.', 'companion-for-senja-store' ) );
	}

	return companion_senja_import_example_payload( $decoded, $options );
}

/**
 * Render the Appearance > Digitaluna SEO Commerce dashboard page.
 */
function companion_senja_render_admin_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$result        = companion_senja_process_admin_import_request();
	$download_url  = wp_nonce_url( admin_url( 'admin-post.php?action=companion_senja_download_example' ), 'companion_senja_download_example' );
	$customize_url = add_query_arg(
		array( 'autofocus[section]' => 'senja_colours_section' ),
		admin_url( 'customize.php' )
	);
	$has_wc        = class_exists( 'WooCommerce' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Digitaluna SEO Commerce — SEO Modules & Starter Content', 'companion-for-senja-store' ); ?></h1>
		<?php settings_errors(); ?>
		<p><?php esc_html_e( 'Manage Technical SEO, WooCommerce Product SKU search, Agentic Browsing, and head cleanup modules, or import starter pages, articles, WooCommerce products, and Senja Store Liquid Glass presets in one click.', 'companion-for-senja-store' ); ?></p>

		<?php if ( is_wp_error( $result ) ) : ?>
			<div class="notice notice-error is-dismissible">
				<p><?php echo esc_html( $result->get_error_message() ); ?></p>
			</div>
		<?php elseif ( is_array( $result ) ) : ?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php
					printf(
						/* translators: 1: pages created, 2: posts created, 3: products created, 4: customizer options applied. */
						esc_html__( 'Import completed: %1$d page(s), %2$d post(s), %3$d product(s) created, and %4$d Customizer option(s) applied.', 'companion-for-senja-store' ),
						absint( $result['pages_created'] ),
						absint( $result['posts_created'] ),
						absint( $result['products_created'] ),
						absint( $result['customizer_applied'] )
					);
					$total_skipped = absint( $result['pages_skipped'] ) + absint( $result['posts_skipped'] ) + absint( $result['products_skipped'] );
					if ( $total_skipped > 0 ) {
						echo ' ';
						printf(
							/* translators: %d: number of skipped duplicate items. */
							esc_html__( '(%d existing item(s) skipped to avoid duplicates.)', 'companion-for-senja-store' ),
							absint( $total_skipped )
						);
					}
					?>
				</p>
			</div>
		<?php endif; ?>

		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;margin-top:20px;max-width:1040px;">
			<div class="card" style="max-width:none;margin:0;padding:20px;">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Upload Content Example (.json)', 'companion-for-senja-store' ); ?></h2>
				<p><?php esc_html_e( 'Upload your own Senja Store content example JSON file to populate pages, posts, WooCommerce products, and Liquid Glass theme options.', 'companion-for-senja-store' ); ?></p>
				<form method="post" enctype="multipart/form-data">
					<?php wp_nonce_field( 'companion_senja_import_example', 'companion_senja_import_nonce' ); ?>
					<input type="hidden" name="companion_senja_import_action" value="upload">

					<p>
						<label for="companion-senja-example-file"><strong><?php esc_html_e( 'Example Content File (.json)', 'companion-for-senja-store' ); ?></strong></label><br>
						<input id="companion-senja-example-file" type="file" name="companion_senja_example_file" accept=".json,application/json" required style="margin-top:6px;">
					</p>

					<fieldset style="margin:12px 0;">
						<legend class="screen-reader-text"><?php esc_html_e( 'Content types to import', 'companion-for-senja-store' ); ?></legend>
						<label style="display:block;margin-bottom:6px;"><input type="checkbox" name="companion_senja_import_pages" value="1" checked> <?php esc_html_e( 'Import Pages', 'companion-for-senja-store' ); ?></label>
						<label style="display:block;margin-bottom:6px;"><input type="checkbox" name="companion_senja_import_posts" value="1" checked> <?php esc_html_e( 'Import Blog Posts', 'companion-for-senja-store' ); ?></label>
						<label style="display:block;margin-bottom:6px;"><input type="checkbox" name="companion_senja_import_products" value="1" <?php checked( $has_wc ); ?> <?php disabled( ! $has_wc ); ?>> <?php esc_html_e( 'Import WooCommerce Products', 'companion-for-senja-store' ); ?><?php if ( ! $has_wc ) : ?> <em>(<?php esc_html_e( 'requires WooCommerce', 'companion-for-senja-store' ); ?>)</em><?php endif; ?></label>
						<label style="display:block;margin-bottom:6px;"><input type="checkbox" name="companion_senja_import_customizer" value="1" checked> <?php esc_html_e( 'Apply Hero & Liquid Glass Options', 'companion-for-senja-store' ); ?></label>
					</fieldset>

					<p style="margin-bottom:0;">
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Upload & Import Content Example', 'companion-for-senja-store' ); ?></button>
						<a href="<?php echo esc_url( $download_url ); ?>" class="button button-secondary" style="margin-left:6px;"><?php esc_html_e( 'Download Template (.json)', 'companion-for-senja-store' ); ?></a>
					</p>
				</form>
			</div>

			<div class="card" style="max-width:none;margin:0;padding:20px;">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Quick Starter Content & Liquid Glass', 'companion-for-senja-store' ); ?></h2>
				<p><?php esc_html_e( 'Want to preview the theme right away? Import the built-in Senja Store example content without uploading a file. Existing items with matching slugs are safely skipped.', 'companion-for-senja-store' ); ?></p>
				<form method="post" style="margin-bottom:18px;">
					<?php wp_nonce_field( 'companion_senja_import_example', 'companion_senja_import_nonce' ); ?>
					<input type="hidden" name="companion_senja_import_action" value="builtin">
					<input type="hidden" name="companion_senja_import_pages" value="1">
					<input type="hidden" name="companion_senja_import_posts" value="1">
					<?php if ( $has_wc ) : ?>
						<input type="hidden" name="companion_senja_import_products" value="1">
					<?php endif; ?>
					<input type="hidden" name="companion_senja_import_customizer" value="1">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Import Built-in Example Content', 'companion-for-senja-store' ); ?></button>
				</form>

				<hr>
				<h3><?php esc_html_e( 'Liquid Glass Color Options', 'companion-for-senja-store' ); ?></h3>
				<p><?php esc_html_e( 'Customize the Liquid Glass palette preset, frosted surface tint, ambient glow colors, opacity, and blur directly in the live Customizer.', 'companion-for-senja-store' ); ?></p>
				<p style="margin-bottom:0;">
					<a href="<?php echo esc_url( $customize_url ); ?>" class="button button-secondary"><?php esc_html_e( 'Open Liquid Glass Colors in Customizer', 'companion-for-senja-store' ); ?></a>
				</p>
			</div>

			<div class="card" style="max-width:none;margin:0;padding:20px;">
				<h2 style="margin-top:0;"><?php esc_html_e( 'Optional Modules', 'companion-for-senja-store' ); ?></h2>
				<p><?php esc_html_e( 'Turn individual features on or off. Disabled modules are not loaded at all.', 'companion-for-senja-store' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
					<?php settings_fields( 'companion_senja_settings' ); ?>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Optional modules', 'companion-for-senja-store' ); ?></legend>
						<label style="display:block;margin-bottom:6px;"><input type="checkbox" name="companion_senja_modules[seo]" value="1" <?php checked( companion_senja_is_module_enabled( 'seo' ) ); ?>> <?php esc_html_e( 'Technical SEO, Open Graph & Schema.org JSON-LD', 'companion-for-senja-store' ); ?></label>
						<label style="display:block;margin-bottom:6px;"><input type="checkbox" name="companion_senja_modules[sku_search]" value="1" <?php checked( companion_senja_is_module_enabled( 'sku_search' ) ); ?>> <?php esc_html_e( 'WooCommerce Product SKU Search & Variant Schema', 'companion-for-senja-store' ); ?></label>
						<label style="display:block;margin-bottom:6px;"><input type="checkbox" name="companion_senja_modules[agentic]" value="1" <?php checked( companion_senja_is_module_enabled( 'agentic' ) ); ?>> <?php esc_html_e( 'Agentic Browsing (/llms.txt, /.well-known/ard.json, WebMCP)', 'companion-for-senja-store' ); ?></label>
						<label style="display:block;margin-bottom:6px;"><input type="checkbox" name="companion_senja_modules[head_cleanup]" value="1" <?php checked( companion_senja_is_module_enabled( 'head_cleanup' ) ); ?>> <?php esc_html_e( 'WordPress head & emoji cleanup', 'companion-for-senja-store' ); ?></label>
					</fieldset>
					<?php submit_button( __( 'Save Modules', 'companion-for-senja-store' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
		</div>
	</div>
	<?php
}
