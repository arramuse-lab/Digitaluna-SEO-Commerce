<?php
/**
 * Digitaluna SEO Commerce: Admin Settings & Tabbed Ecommerce SEO Configuration.
 *
 * Registers the top-level "SEO Commerce" admin screen using the native WordPress
 * Settings API (zero custom REST endpoints, zero telemetry, scoped Vanilla CSS).
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the SEO Commerce admin menu page.
 */
function companion_senja_add_admin_menu() {
	add_menu_page(
		esc_html__( 'Digitaluna SEO Commerce', 'companion-for-senja-store' ),
		esc_html__( 'SEO Commerce', 'companion-for-senja-store' ),
		'manage_options',
		'companion-for-senja-store',
		'companion_senja_render_admin_page',
		'dashicons-chart-line',
		58
	);
}
add_action( 'admin_menu', 'companion_senja_add_admin_menu' );

/**
 * Enqueue strictly scoped admin CSS and metabox JS only on relevant WP Admin screens.
 *
 * @param string $hook_suffix Current admin page hook suffix.
 */
function companion_senja_enqueue_admin_assets( $hook_suffix ) {
	$is_settings = ( 'toplevel_page_companion-for-senja-store' === $hook_suffix );
	$is_editor   = in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true );
	$is_list     = ( 'edit.php' === $hook_suffix );
	$is_term     = in_array( $hook_suffix, array( 'term.php', 'edit-tags.php' ), true );

	if ( ! $is_settings && ! $is_editor && ! $is_list && ! $is_term ) {
		return;
	}

	if ( $is_term ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ! in_array( $screen->taxonomy, array( 'product_cat', 'product_tag' ), true ) ) {
			return;
		}
	}

	wp_enqueue_style(
		'companion-senja-admin',
		COMPANION_SENJA_URL . 'assets/css/admin.css',
		array(),
		COMPANION_SENJA_VERSION
	);

	if ( $is_editor ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && in_array( $screen->post_type, companion_senja_get_supported_post_types(), true ) ) {
			wp_enqueue_script(
				'companion-senja-metabox',
				COMPANION_SENJA_URL . 'assets/js/admin-metabox.js',
				array(),
				COMPANION_SENJA_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);

			global $post;
			$post_id      = ( $post instanceof WP_Post ) ? (int) $post->ID : 0;
			$is_product   = ( 'product' === $screen->post_type );
			$price_text   = '';
			$stock_status = '';
			$rating_avg   = '';
			$review_count = 0;
			$sku_val      = '';
			$brand_val    = companion_senja_get_product_brand( $post_id );
			$gtin_val     = companion_senja_get_product_gtin( $post_id );
			$primary_cat  = companion_senja_get_primary_category_name( $post_id, $is_product ? 'product_cat' : 'category' );
			$thumb_id     = $post_id > 0 ? (int) get_post_thumbnail_id( $post_id ) : 0;
			$thumb_alt    = $thumb_id > 0 ? trim( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) ) : '';

			if ( $is_product && $post_id > 0 && function_exists( 'wc_get_product' ) ) {
				$wc_product = wc_get_product( $post_id );
				if ( is_object( $wc_product ) ) {
					$price_text   = method_exists( $wc_product, 'get_price_html' ) ? companion_senja_clean_plain_text( $wc_product->get_price_html() ) : '';
					$stock_status = method_exists( $wc_product, 'get_stock_status' ) ? (string) $wc_product->get_stock_status() : '';
					$rating_avg   = method_exists( $wc_product, 'get_average_rating' ) ? (string) $wc_product->get_average_rating() : '';
					$review_count = method_exists( $wc_product, 'get_review_count' ) ? (int) $wc_product->get_review_count() : 0;
					$sku_val      = method_exists( $wc_product, 'get_sku' ) ? trim( (string) $wc_product->get_sku() ) : '';
				}
			}

			$config = array(
				'siteName'        => companion_senja_clean_plain_text( get_bloginfo( 'name' ) ),
				'siteUrl'         => home_url( '/' ),
				'homeHost'        => (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ),
				'permalink'       => $post_id > 0 ? (string) get_permalink( $post_id ) : home_url( '/' ),
				'separator'       => (string) companion_senja_get_setting( 'title_separator', '|' ),
				'defaultTitleTpl' => $is_product
					? (string) companion_senja_get_setting( 'product_title_template', '{title} {sep} {site_name}' )
					: (string) companion_senja_get_setting( 'post_title_template', '{title} {sep} {site_name}' ),
				'isProduct'       => $is_product,
				'price'           => $price_text,
				'stockStatus'     => $stock_status,
				'rating'          => $rating_avg,
				'reviewCount'     => $review_count,
				'sku'             => $sku_val,
				'brand'           => $brand_val,
				'gtin'            => $gtin_val,
				'category'        => $primary_cat,
				'hasThumb'        => ( $thumb_id > 0 ),
				'thumbAlt'        => $thumb_alt,
				'autoImageAlt'    => (bool) companion_senja_get_setting( 'auto_image_alt', true ),
				'minWords'        => $is_product ? 200 : 300,
				'i18n'            => array(
					'inStock'      => __( 'In stock', 'companion-for-senja-store' ),
					'outOfStock'   => __( 'Out of stock', 'companion-for-senja-store' ),
					'backorder'    => __( 'Available on backorder', 'companion-for-senja-store' ),
					'reviews'      => __( 'reviews', 'companion-for-senja-store' ),
					'pass'         => __( 'Good', 'companion-for-senja-store' ),
					'warn'         => __( 'Needs work', 'companion-for-senja-store' ),
					'fail'         => __( 'Missing', 'companion-for-senja-store' ),
					'labelGood'    => __( 'Strong Ecommerce On-Page SEO', 'companion-for-senja-store' ),
					'labelOk'      => __( 'Improvable On-Page SEO', 'companion-for-senja-store' ),
					'labelNeeds'   => __( 'Needs On-Page Optimization', 'companion-for-senja-store' ),
					'chkFocusKw'   => __( 'Focus keyword is set', 'companion-for-senja-store' ),
					'chkKwTitle'   => __( 'Focus keyword appears in SEO title', 'companion-for-senja-store' ),
					'chkTitleLen'  => __( 'SEO title length is optimal (30–60 characters)', 'companion-for-senja-store' ),
					'chkKwMeta'    => __( 'Focus keyword appears in meta description', 'companion-for-senja-store' ),
					'chkMetaLen'   => __( 'Meta description length is optimal (120–155 characters)', 'companion-for-senja-store' ),
					'chkKwSlug'    => __( 'Focus keyword appears in URL slug', 'companion-for-senja-store' ),
					'chkKwIntro'   => __( 'Focus keyword appears in content / intro', 'companion-for-senja-store' ),
					'chkWordCount' => $is_product
						? __( 'Unique product copy depth (200+ words recommended)', 'companion-for-senja-store' )
						: __( 'Editorial content depth (300+ words recommended)', 'companion-for-senja-store' ),
					'chkHeadings'  => __( 'Structured subheadings (H2/H3) used in content', 'companion-for-senja-store' ),
					'chkIntLinks'  => __( 'Internal link to store category/product/guide present', 'companion-for-senja-store' ),
					'chkImageAlt'  => __( 'Featured image present with descriptive ALT text', 'companion-for-senja-store' ),
					'chkCommerce'  => $is_product
						? __( 'Product identifiers configured (SKU, price, brand/GTIN)', 'companion-for-senja-store' )
						: __( 'Focus keyword appears in page H1 title', 'companion-for-senja-store' ),
					'noMetaHint'   => __( 'Write a clear, transactional meta description highlighting key product benefits, pricing, shipping, or return guarantees (120–155 characters).', 'companion-for-senja-store' ),
				),
			);

			wp_add_inline_script(
				'companion-senja-metabox',
				'window.companionSenjaMetabox = ' . wp_json_encode( $config ) . ';',
				'before'
			);
		}
	}
}
add_action( 'admin_enqueue_scripts', 'companion_senja_enqueue_admin_assets' );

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
 * Sanitize ecommerce on-page SEO settings per active tab without overwriting other tabs.
 *
 * @param mixed $input Raw submitted settings array.
 * @return array
 */
function companion_senja_sanitize_settings_data( $input ) {
	$existing = companion_senja_get_settings();
	if ( ! is_array( $input ) ) {
		return $existing;
	}

	$tab = isset( $input['_active_tab'] ) ? sanitize_key( (string) $input['_active_tab'] ) : 'all';

	if ( 'templates' === $tab || 'all' === $tab ) {
		$allowed_seps = array( '|', '-', '–', '—', '•', '»', '/' );
		$sep          = isset( $input['title_separator'] ) ? sanitize_text_field( (string) $input['title_separator'] ) : '|';
		$existing['title_separator']         = in_array( $sep, $allowed_seps, true ) ? $sep : '|';
		$existing['product_title_template']  = isset( $input['product_title_template'] ) ? sanitize_text_field( (string) $input['product_title_template'] ) : $existing['product_title_template'];
		$existing['product_meta_template']   = isset( $input['product_meta_template'] ) ? sanitize_textarea_field( (string) $input['product_meta_template'] ) : $existing['product_meta_template'];
		$existing['category_title_template'] = isset( $input['category_title_template'] ) ? sanitize_text_field( (string) $input['category_title_template'] ) : $existing['category_title_template'];
		$existing['category_meta_template']  = isset( $input['category_meta_template'] ) ? sanitize_textarea_field( (string) $input['category_meta_template'] ) : $existing['category_meta_template'];
		$existing['shop_title_template']     = isset( $input['shop_title_template'] ) ? sanitize_text_field( (string) $input['shop_title_template'] ) : $existing['shop_title_template'];
		$existing['shop_meta_template']      = isset( $input['shop_meta_template'] ) ? sanitize_textarea_field( (string) $input['shop_meta_template'] ) : $existing['shop_meta_template'];
		$existing['post_title_template']     = isset( $input['post_title_template'] ) ? sanitize_text_field( (string) $input['post_title_template'] ) : $existing['post_title_template'];
		$existing['post_meta_template']      = isset( $input['post_meta_template'] ) ? sanitize_textarea_field( (string) $input['post_meta_template'] ) : $existing['post_meta_template'];
	}

	if ( 'merchant' === $tab || 'all' === $tab ) {
		$allowed_conditions = array( 'NewCondition', 'RefurbishedCondition', 'UsedCondition', 'DamagedCondition' );
		$allowed_methods    = array( 'ReturnByMail', 'ReturnInStore', 'ReturnAtKiosk' );
		$allowed_fees       = array( 'FreeReturn', 'ReturnShippingFees', 'ReturnFeesCustomerResponsibility' );

		$existing['product_group_schema'] = ! empty( $input['product_group_schema'] );
		$existing['default_brand']        = isset( $input['default_brand'] ) ? sanitize_text_field( (string) $input['default_brand'] ) : '';

		$condition                          = isset( $input['default_item_condition'] ) ? sanitize_text_field( (string) $input['default_item_condition'] ) : 'NewCondition';
		$existing['default_item_condition'] = in_array( $condition, $allowed_conditions, true ) ? $condition : 'NewCondition';

		$existing['enable_return_policy'] = ! empty( $input['enable_return_policy'] );
		$ret_country                      = isset( $input['return_country'] ) ? strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $input['return_country'] ) ) : '';
		$existing['return_country']       = substr( $ret_country, 0, 2 );
		$existing['return_days']          = isset( $input['return_days'] ) ? max( 1, min( 365, absint( $input['return_days'] ) ) ) : 30;

		$ret_method                = isset( $input['return_method'] ) ? sanitize_text_field( (string) $input['return_method'] ) : 'ReturnByMail';
		$existing['return_method'] = in_array( $ret_method, $allowed_methods, true ) ? $ret_method : 'ReturnByMail';

		$ret_fees                = isset( $input['return_fees'] ) ? sanitize_text_field( (string) $input['return_fees'] ) : 'FreeReturn';
		$existing['return_fees'] = in_array( $ret_fees, $allowed_fees, true ) ? $ret_fees : 'FreeReturn';

		$existing['enable_shipping_details'] = ! empty( $input['enable_shipping_details'] );
		$ship_country                        = isset( $input['shipping_country'] ) ? strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $input['shipping_country'] ) ) : '';
		$existing['shipping_country']        = substr( $ship_country, 0, 2 );

		$raw_rate                  = isset( $input['shipping_rate'] ) ? (string) $input['shipping_rate'] : '0.00';
		$num_rate                  = max( 0.0, (float) preg_replace( '/[^0-9.]/', '', $raw_rate ) );
		$existing['shipping_rate'] = number_format( $num_rate, 2, '.', '' );

		$ship_curr                     = isset( $input['shipping_currency'] ) ? strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $input['shipping_currency'] ) ) : 'USD';
		$existing['shipping_currency'] = 3 === strlen( $ship_curr ) ? $ship_curr : 'USD';

		$h_min                         = isset( $input['handling_min_days'] ) ? min( 60, absint( $input['handling_min_days'] ) ) : 0;
		$h_max                         = isset( $input['handling_max_days'] ) ? min( 60, absint( $input['handling_max_days'] ) ) : 2;
		$existing['handling_min_days'] = $h_min;
		$existing['handling_max_days'] = max( $h_min, $h_max );

		$t_min                        = isset( $input['transit_min_days'] ) ? min( 90, absint( $input['transit_min_days'] ) ) : 2;
		$t_max                        = isset( $input['transit_max_days'] ) ? min( 90, absint( $input['transit_max_days'] ) ) : 5;
		$existing['transit_min_days'] = $t_min;
		$existing['transit_max_days'] = max( $t_min, $t_max );
	}

	if ( 'crawl' === $tab || 'all' === $tab ) {
		$faceted                          = isset( $input['faceted_nav_strategy'] ) ? sanitize_key( (string) $input['faceted_nav_strategy'] ) : 'canonical_to_clean';
		$existing['faceted_nav_strategy'] = in_array( $faceted, array( 'canonical_to_clean', 'noindex_follow', 'none' ), true ) ? $faceted : 'canonical_to_clean';

		$raw_params                       = isset( $input['custom_filter_params'] ) ? (string) $input['custom_filter_params'] : '';
		$clean_params                     = array_filter(
			array_map(
				static function ( $item ) {
					return preg_replace( '/[^a-zA-Z0-9_\-]/', '', trim( $item ) );
				},
				explode( ',', $raw_params )
			)
		);
		$existing['custom_filter_params'] = implode( ', ', array_unique( $clean_params ) );

		$existing['noindex_empty_categories'] = ! empty( $input['noindex_empty_categories'] );

		$oos                               = isset( $input['out_of_stock_behavior'] ) ? sanitize_key( (string) $input['out_of_stock_behavior'] ) : 'keep_indexed';
		$existing['out_of_stock_behavior'] = in_array( $oos, array( 'keep_indexed', 'noindex' ), true ) ? $oos : 'keep_indexed';

		$existing['noindex_transactional']  = ! empty( $input['noindex_transactional'] );
		$existing['noindex_search_404']     = ! empty( $input['noindex_search_404'] );
		$existing['align_xml_sitemaps']     = ! empty( $input['align_xml_sitemaps'] );
		$existing['render_category_bottom'] = ! empty( $input['render_category_bottom'] );
		$existing['auto_image_alt']         = ! empty( $input['auto_image_alt'] );
		$existing['image_alt_pattern']      = isset( $input['image_alt_pattern'] ) && '' !== trim( (string) $input['image_alt_pattern'] )
			? sanitize_text_field( (string) $input['image_alt_pattern'] )
			: '{title} - {brand}';
	}

	return $existing;
}

/**
 * Register settings groups via native WordPress Settings API.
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

	register_setting(
		'companion_senja_settings_general',
		'companion_senja_settings_data',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'companion_senja_sanitize_settings_data',
			'default'           => companion_senja_settings_defaults(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'companion_senja_register_settings' );

/**
 * Render the tabbed SEO Commerce settings page.
 */
function companion_senja_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation tab selection.
	$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'templates';
	$tabs       = array(
		'templates' => __( 'Titles & Meta', 'companion-for-senja-store' ),
		'merchant'  => __( 'Merchant Schema', 'companion-for-senja-store' ),
		'crawl'     => __( 'Crawl, Facets & Stock', 'companion-for-senja-store' ),
		'modules'   => __( 'Modules', 'companion-for-senja-store' ),
	);
	if ( ! isset( $tabs[ $active_tab ] ) ) {
		$active_tab = 'templates';
	}

	$settings      = companion_senja_get_settings();
	$has_wc        = class_exists( 'WooCommerce' );
	$has_other_seo = function_exists( 'companion_senja_has_seo_plugin' ) && companion_senja_has_seo_plugin();
	?>
	<div class="wrap csc-wrap">
		<div class="csc-header">
			<div>
				<h1><?php esc_html_e( 'Digitaluna SEO Commerce', 'companion-for-senja-store' ); ?></h1>
				<p class="csc-subtitle"><?php esc_html_e( 'Focused On-Page SEO for WooCommerce & WordPress ecommerce stores — Product & Category metadata, Google Merchant Listings & ProductGroup variants, faceted navigation & stock controls, and native SKU search.', 'companion-for-senja-store' ); ?></p>
			</div>
			<div class="csc-badges">
				<span class="csc-badge csc-badge--ver"><?php echo esc_html( 'v' . COMPANION_SENJA_VERSION ); ?></span>
				<?php if ( $has_wc ) : ?>
					<span class="csc-badge csc-badge--ok"><?php esc_html_e( 'WooCommerce Active', 'companion-for-senja-store' ); ?></span>
				<?php else : ?>
					<span class="csc-badge csc-badge--muted"><?php esc_html_e( 'WooCommerce Not Active', 'companion-for-senja-store' ); ?></span>
				<?php endif; ?>
				<?php if ( $has_other_seo ) : ?>
					<span class="csc-badge csc-badge--warn"><?php esc_html_e( 'Auto-Yield Active (External SEO Plugin)', 'companion-for-senja-store' ); ?></span>
				<?php endif; ?>
			</div>
		</div>

		<?php settings_errors(); ?>

		<?php if ( $has_other_seo ) : ?>
			<div class="notice notice-info inline csc-notice">
				<p><?php esc_html_e( 'Another major SEO plugin (Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework) is active. Core title/meta/graph output is automatically yielded to prevent duplicate tags, while WooCommerce Merchant Schema, SKU Search, Faceted Crawl Controls, and Image ALT continue working cleanly.', 'companion-for-senja-store' ); ?></p>
			</div>
		<?php endif; ?>

		<nav class="nav-tab-wrapper csc-tabs" aria-label="<?php esc_attr_e( 'SEO Commerce sections', 'companion-for-senja-store' ); ?>">
			<?php foreach ( $tabs as $tab_slug => $tab_label ) : ?>
				<?php
				$tab_url = add_query_arg(
					array(
						'page' => 'companion-for-senja-store',
						'tab'  => $tab_slug,
					),
					admin_url( 'admin.php' )
				);
				$cls     = ( $active_tab === $tab_slug ) ? 'nav-tab nav-tab-active' : 'nav-tab';
				?>
				<a href="<?php echo esc_url( $tab_url ); ?>" class="<?php echo esc_attr( $cls ); ?>"><?php echo esc_html( $tab_label ); ?></a>
			<?php endforeach; ?>
		</nav>

		<div class="csc-panel">
			<?php if ( 'templates' === $active_tab ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
					<?php settings_fields( 'companion_senja_settings_general' ); ?>
					<input type="hidden" name="companion_senja_settings_data[_active_tab]" value="templates">

					<h2><?php esc_html_e( 'Title & Meta Description Templates', 'companion-for-senja-store' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Define scalable on-page title and meta description patterns for product pages, category pages, your main shop archive, and blog content. Per-product and per-category overrides always take priority.', 'companion-for-senja-store' ); ?></p>

					<div class="csc-token-bar">
						<strong><?php esc_html_e( 'Available Smart Tags:', 'companion-for-senja-store' ); ?></strong>
						<code>{title}</code> <code>{brand}</code> <code>{sku}</code> <code>{price}</code> <code>{category}</code> <code>{excerpt}</code> <code>{term_description}</code> <code>{page}</code> <code>{sep}</code> <code>{site_name}</code> <code>{year}</code>
					</div>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="csc-title-sep"><?php esc_html_e( 'Title Separator', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<select id="csc-title-sep" name="companion_senja_settings_data[title_separator]">
									<?php foreach ( array( '|', '-', '–', '—', '•', '»', '/' ) as $sep_opt ) : ?>
										<option value="<?php echo esc_attr( $sep_opt ); ?>" <?php selected( $settings['title_separator'], $sep_opt ); ?>><?php echo esc_html( $sep_opt ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-prod-title"><?php esc_html_e( 'Product Page Title Template', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<input id="csc-prod-title" type="text" class="regular-text" name="companion_senja_settings_data[product_title_template]" value="<?php echo esc_attr( $settings['product_title_template'] ); ?>">
								<p class="description"><?php esc_html_e( 'Recommended: include product keyword/name and brand or store name within 50–60 characters (e.g., {title} {sep} {brand} {sep} {site_name}).', 'companion-for-senja-store' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-prod-meta"><?php esc_html_e( 'Product Meta Description Template', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<textarea id="csc-prod-meta" class="large-text" rows="2" name="companion_senja_settings_data[product_meta_template]"><?php echo esc_textarea( $settings['product_meta_template'] ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Highlight benefits, price ({price}), SKU ({sku}), and shipping/return details within 120–155 characters.', 'companion-for-senja-store' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-cat-title"><?php esc_html_e( 'Product Category Title Template', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<input id="csc-cat-title" type="text" class="regular-text" name="companion_senja_settings_data[category_title_template]" value="<?php echo esc_attr( $settings['category_title_template'] ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-cat-meta"><?php esc_html_e( 'Product Category Meta Description', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<textarea id="csc-cat-meta" class="large-text" rows="2" name="companion_senja_settings_data[category_meta_template]"><?php echo esc_textarea( $settings['category_meta_template'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-shop-title"><?php esc_html_e( 'Shop Archive Title Template', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<input id="csc-shop-title" type="text" class="regular-text" name="companion_senja_settings_data[shop_title_template]" value="<?php echo esc_attr( $settings['shop_title_template'] ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-shop-meta"><?php esc_html_e( 'Shop Archive Meta Description', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<textarea id="csc-shop-meta" class="large-text" rows="2" name="companion_senja_settings_data[shop_meta_template]"><?php echo esc_textarea( $settings['shop_meta_template'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-post-title"><?php esc_html_e( 'Blog Post & Page Title Template', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<input id="csc-post-title" type="text" class="regular-text" name="companion_senja_settings_data[post_title_template]" value="<?php echo esc_attr( $settings['post_title_template'] ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-post-meta"><?php esc_html_e( 'Blog Post & Page Meta Description', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<textarea id="csc-post-meta" class="large-text" rows="2" name="companion_senja_settings_data[post_meta_template]"><?php echo esc_textarea( $settings['post_meta_template'] ); ?></textarea>
							</td>
						</tr>
					</table>

					<?php submit_button( __( 'Save Title & Meta Templates', 'companion-for-senja-store' ) ); ?>
				</form>

			<?php elseif ( 'merchant' === $active_tab ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
					<?php settings_fields( 'companion_senja_settings_general' ); ?>
					<input type="hidden" name="companion_senja_settings_data[_active_tab]" value="merchant">

					<h2><?php esc_html_e( 'Google Merchant Listings & Product Variants Schema', 'companion-for-senja-store' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Enrich WooCommerce Product structured data with Google Merchant Listings properties: ProductGroup variants (variesBy, productGroupID, hasVariant), brand, GTIN/MPN, strikethrough sale pricing, OfferShippingDetails, and MerchantReturnPolicy.', 'companion-for-senja-store' ); ?></p>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Variable Products Schema', 'companion-for-senja-store' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="companion_senja_settings_data[product_group_schema]" value="1" <?php checked( ! empty( $settings['product_group_schema'] ) ); ?>>
									<?php esc_html_e( 'Emit Google-recommended ProductGroup markup with variesBy, productGroupID, and hasVariant offers for WooCommerce variable products', 'companion-for-senja-store' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-default-brand"><?php esc_html_e( 'Default Store Brand', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<input id="csc-default-brand" type="text" class="regular-text" name="companion_senja_settings_data[default_brand]" value="<?php echo esc_attr( $settings['default_brand'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
								<p class="description"><?php esc_html_e( 'Used when a product does not specify a custom Brand or product_brand taxonomy term. Falls back to the site name if empty.', 'companion-for-senja-store' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-default-cond"><?php esc_html_e( 'Default Item Condition', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<select id="csc-default-cond" name="companion_senja_settings_data[default_item_condition]">
									<option value="NewCondition" <?php selected( $settings['default_item_condition'], 'NewCondition' ); ?>><?php esc_html_e( 'New (NewCondition)', 'companion-for-senja-store' ); ?></option>
									<option value="RefurbishedCondition" <?php selected( $settings['default_item_condition'], 'RefurbishedCondition' ); ?>><?php esc_html_e( 'Refurbished (RefurbishedCondition)', 'companion-for-senja-store' ); ?></option>
									<option value="UsedCondition" <?php selected( $settings['default_item_condition'], 'UsedCondition' ); ?>><?php esc_html_e( 'Used (UsedCondition)', 'companion-for-senja-store' ); ?></option>
									<option value="DamagedCondition" <?php selected( $settings['default_item_condition'], 'DamagedCondition' ); ?>><?php esc_html_e( 'Damaged (DamagedCondition)', 'companion-for-senja-store' ); ?></option>
								</select>
							</td>
						</tr>
					</table>

					<hr>
					<h3><?php esc_html_e( 'Merchant Return Policy (MerchantReturnPolicy)', 'companion-for-senja-store' ); ?></h3>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Return Policy Schema', 'companion-for-senja-store' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="companion_senja_settings_data[enable_return_policy]" value="1" <?php checked( ! empty( $settings['enable_return_policy'] ) ); ?>>
									<?php esc_html_e( 'Output hasMerchantReturnPolicy on Organization/OnlineStore and physical product offers', 'companion-for-senja-store' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-ret-country"><?php esc_html_e( 'Applicable Country (ISO-2)', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<input id="csc-ret-country" type="text" class="small-text" maxlength="2" name="companion_senja_settings_data[return_country]" value="<?php echo esc_attr( $settings['return_country'] ); ?>" placeholder="US">
								<p class="description"><?php esc_html_e( 'Two-letter ISO 3166-1 alpha-2 country code (e.g. US, ID, GB, SG). Leave empty to auto-detect from WooCommerce base country.', 'companion-for-senja-store' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-ret-days"><?php esc_html_e( 'Return Window (Days)', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<input id="csc-ret-days" type="number" class="small-text" min="1" max="365" name="companion_senja_settings_data[return_days]" value="<?php echo esc_attr( (string) $settings['return_days'] ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-ret-method"><?php esc_html_e( 'Return Method', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<select id="csc-ret-method" name="companion_senja_settings_data[return_method]">
									<option value="ReturnByMail" <?php selected( $settings['return_method'], 'ReturnByMail' ); ?>><?php esc_html_e( 'Return by mail', 'companion-for-senja-store' ); ?></option>
									<option value="ReturnInStore" <?php selected( $settings['return_method'], 'ReturnInStore' ); ?>><?php esc_html_e( 'Return in store', 'companion-for-senja-store' ); ?></option>
									<option value="ReturnAtKiosk" <?php selected( $settings['return_method'], 'ReturnAtKiosk' ); ?>><?php esc_html_e( 'Return at kiosk', 'companion-for-senja-store' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-ret-fees"><?php esc_html_e( 'Return Fees', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<select id="csc-ret-fees" name="companion_senja_settings_data[return_fees]">
									<option value="FreeReturn" <?php selected( $settings['return_fees'], 'FreeReturn' ); ?>><?php esc_html_e( 'Free return', 'companion-for-senja-store' ); ?></option>
									<option value="ReturnShippingFees" <?php selected( $settings['return_fees'], 'ReturnShippingFees' ); ?>><?php esc_html_e( 'Return shipping fees apply', 'companion-for-senja-store' ); ?></option>
									<option value="ReturnFeesCustomerResponsibility" <?php selected( $settings['return_fees'], 'ReturnFeesCustomerResponsibility' ); ?>><?php esc_html_e( 'Customer responsibility', 'companion-for-senja-store' ); ?></option>
								</select>
							</td>
						</tr>
					</table>

					<hr>
					<h3><?php esc_html_e( 'Offer Shipping Details (OfferShippingDetails)', 'companion-for-senja-store' ); ?></h3>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Shipping Details Schema', 'companion-for-senja-store' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="companion_senja_settings_data[enable_shipping_details]" value="1" <?php checked( ! empty( $settings['enable_shipping_details'] ) ); ?>>
									<?php esc_html_e( 'Output shippingDetails (rate, destination country, handling time, and transit time) on physical product offers', 'companion-for-senja-store' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-ship-country"><?php esc_html_e( 'Shipping Destination (ISO-2)', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<input id="csc-ship-country" type="text" class="small-text" maxlength="2" name="companion_senja_settings_data[shipping_country]" value="<?php echo esc_attr( $settings['shipping_country'] ); ?>" placeholder="US">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-ship-rate"><?php esc_html_e( 'Flat Shipping Rate & Currency', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<input id="csc-ship-rate" type="text" class="small-text" name="companion_senja_settings_data[shipping_rate]" value="<?php echo esc_attr( $settings['shipping_rate'] ); ?>" placeholder="0.00">
								<input type="text" class="small-text" maxlength="3" aria-label="<?php esc_attr_e( 'Shipping currency ISO-3', 'companion-for-senja-store' ); ?>" name="companion_senja_settings_data[shipping_currency]" value="<?php echo esc_attr( $settings['shipping_currency'] ); ?>" placeholder="USD">
								<p class="description"><?php esc_html_e( 'Use 0.00 for free shipping. Currency follows ISO 4217 (e.g. USD, IDR, EUR).', 'companion-for-senja-store' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Handling Time (Days)', 'companion-for-senja-store' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Min:', 'companion-for-senja-store' ); ?> <input type="number" class="small-text" min="0" max="60" name="companion_senja_settings_data[handling_min_days]" value="<?php echo esc_attr( (string) $settings['handling_min_days'] ); ?>"></label>
								&nbsp;
								<label><?php esc_html_e( 'Max:', 'companion-for-senja-store' ); ?> <input type="number" class="small-text" min="0" max="60" name="companion_senja_settings_data[handling_max_days]" value="<?php echo esc_attr( (string) $settings['handling_max_days'] ); ?>"></label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Transit Time (Days)', 'companion-for-senja-store' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Min:', 'companion-for-senja-store' ); ?> <input type="number" class="small-text" min="0" max="90" name="companion_senja_settings_data[transit_min_days]" value="<?php echo esc_attr( (string) $settings['transit_min_days'] ); ?>"></label>
								&nbsp;
								<label><?php esc_html_e( 'Max:', 'companion-for-senja-store' ); ?> <input type="number" class="small-text" min="0" max="90" name="companion_senja_settings_data[transit_max_days]" value="<?php echo esc_attr( (string) $settings['transit_max_days'] ); ?>"></label>
							</td>
						</tr>
					</table>

					<?php submit_button( __( 'Save Merchant Schema Settings', 'companion-for-senja-store' ) ); ?>
				</form>

			<?php elseif ( 'crawl' === $active_tab ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
					<?php settings_fields( 'companion_senja_settings_general' ); ?>
					<input type="hidden" name="companion_senja_settings_data[_active_tab]" value="crawl">

					<h2><?php esc_html_e( 'Faceted Navigation, Out-of-Stock, Sitemap & On-Page Media Controls', 'companion-for-senja-store' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Prevent crawl-budget waste on filtered/sorted catalog URLs, handle empty categories and unavailable products cleanly, align WordPress Core XML Sitemaps with indexable URLs, and protect image ALT coverage.', 'companion-for-senja-store' ); ?></p>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="csc-faceted"><?php esc_html_e( 'Faceted Filter & Sort URLs', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<select id="csc-faceted" name="companion_senja_settings_data[faceted_nav_strategy]">
									<option value="canonical_to_clean" <?php selected( $settings['faceted_nav_strategy'], 'canonical_to_clean' ); ?>><?php esc_html_e( 'Canonicalize to clean category/shop URL (Recommended — avoids mixed noindex + canonical signals)', 'companion-for-senja-store' ); ?></option>
									<option value="noindex_follow" <?php selected( $settings['faceted_nav_strategy'], 'noindex_follow' ); ?>><?php esc_html_e( 'Noindex, follow filtered & sorted URLs (drops thin facet combinations from Google index)', 'companion-for-senja-store' ); ?></option>
									<option value="none" <?php selected( $settings['faceted_nav_strategy'], 'none' ); ?>><?php esc_html_e( 'Do not modify filtered URLs', 'companion-for-senja-store' ); ?></option>
								</select>
								<p class="description"><?php esc_html_e( 'Automatically detects WooCommerce sort/filter/tracking parameters: orderby, filter_*, query_type_*, min_price, max_price, rating_filter, add-to-cart, utm_*, fbclid, gclid.', 'companion-for-senja-store' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-custom-params"><?php esc_html_e( 'Additional Filter Parameters', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<input id="csc-custom-params" type="text" class="regular-text" name="companion_senja_settings_data[custom_filter_params]" value="<?php echo esc_attr( $settings['custom_filter_params'] ); ?>" placeholder="color, size, sort_by">
								<p class="description"><?php esc_html_e( 'Comma-separated list of custom query parameter names used by third-party filter plugins.', 'companion-for-senja-store' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Empty Product Categories', 'companion-for-senja-store' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="companion_senja_settings_data[noindex_empty_categories]" value="1" <?php checked( ! empty( $settings['noindex_empty_categories'] ) ); ?>>
									<?php esc_html_e( 'Automatically set noindex, follow on product categories and tags with 0 products (Google Search Central best practice)', 'companion-for-senja-store' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csc-oos"><?php esc_html_e( 'Out-of-Stock Products', 'companion-for-senja-store' ); ?></label></th>
							<td>
								<select id="csc-oos" name="companion_senja_settings_data[out_of_stock_behavior]">
									<option value="keep_indexed" <?php selected( $settings['out_of_stock_behavior'], 'keep_indexed' ); ?>><?php esc_html_e( 'Keep indexed with OutOfStock schema (preserves rankings; use per-product 301 redirect if discontinued)', 'companion-for-senja-store' ); ?></option>
									<option value="noindex" <?php selected( $settings['out_of_stock_behavior'], 'noindex' ); ?>><?php esc_html_e( 'Automatically set noindex, follow and exclude from XML Sitemaps', 'companion-for-senja-store' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Utility & Transactional Pages', 'companion-for-senja-store' ); ?></th>
							<td>
								<fieldset>
									<label style="display:block;margin-bottom:6px;">
										<input type="checkbox" name="companion_senja_settings_data[noindex_transactional]" value="1" <?php checked( ! empty( $settings['noindex_transactional'] ) ); ?>>
										<?php esc_html_e( 'Set noindex, follow on WooCommerce Cart, Checkout, and My Account pages', 'companion-for-senja-store' ); ?>
									</label>
									<label style="display:block;margin-bottom:6px;">
										<input type="checkbox" name="companion_senja_settings_data[noindex_search_404]" value="1" <?php checked( ! empty( $settings['noindex_search_404'] ) ); ?>>
										<?php esc_html_e( 'Set noindex, follow on site search results and 404 pages', 'companion-for-senja-store' ); ?>
									</label>
									<label style="display:block;">
										<input type="checkbox" name="companion_senja_settings_data[align_xml_sitemaps]" value="1" <?php checked( ! empty( $settings['align_xml_sitemaps'] ) ); ?>>
										<?php esc_html_e( 'Exclude noindexed pages, transactional pages, empty categories, and noindexed out-of-stock products from WordPress Core XML Sitemaps', 'companion-for-senja-store' ); ?>
									</label>
								</fieldset>
							</td>
						</tr>
					</table>

					<hr>
					<h3><?php esc_html_e( 'Category Copy & Product Image ALT', 'companion-for-senja-store' ); ?></h3>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Bottom Category SEO Content', 'companion-for-senja-store' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="companion_senja_settings_data[render_category_bottom]" value="1" <?php checked( ! empty( $settings['render_category_bottom'] ) ); ?>>
									<?php esc_html_e( 'Render the optional Bottom SEO Description below the WooCommerce product grid on category & tag pages', 'companion-for-senja-store' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Automatic Product Image ALT', 'companion-for-senja-store' ); ?></th>
							<td>
								<label style="display:block;margin-bottom:8px;">
									<input type="checkbox" name="companion_senja_settings_data[auto_image_alt]" value="1" <?php checked( ! empty( $settings['auto_image_alt'] ) ); ?>>
									<?php esc_html_e( 'Automatically populate empty ALT attributes on WooCommerce product images (never overwrites manually set ALT text)', 'companion-for-senja-store' ); ?>
								</label>
								<input type="text" class="regular-text" name="companion_senja_settings_data[image_alt_pattern]" value="<?php echo esc_attr( $settings['image_alt_pattern'] ); ?>" aria-label="<?php esc_attr_e( 'Image ALT fallback pattern', 'companion-for-senja-store' ); ?>">
								<p class="description"><?php esc_html_e( 'Tokens: {title}, {brand}, {sku}, {category}, {site_name}.', 'companion-for-senja-store' ); ?></p>
							</td>
						</tr>
					</table>

					<?php submit_button( __( 'Save Crawl & On-Page Controls', 'companion-for-senja-store' ) ); ?>
				</form>

			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
					<?php settings_fields( 'companion_senja_settings' ); ?>

					<h2><?php esc_html_e( 'Active Modules', 'companion-for-senja-store' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Disabled modules are never loaded at runtime. You can also control modules via the companion_senja_module_enabled filter.', 'companion-for-senja-store' ); ?></p>

					<div class="csc-module-grid">
						<label class="csc-module-card">
							<input type="checkbox" name="companion_senja_modules[seo]" value="1" <?php checked( companion_senja_is_module_enabled( 'seo' ) ); ?>>
							<span>
								<strong><?php esc_html_e( 'On-Page Technical SEO & Schema.org @graph', 'companion-for-senja-store' ); ?></strong>
								<small><?php esc_html_e( 'Smart title/meta templates, clean canonicals, Open Graph/Twitter Cards, OnlineStore, WebSite, BreadcrumbList, CollectionPage + ItemList, and 5-plugin Auto-Yield.', 'companion-for-senja-store' ); ?></small>
							</span>
						</label>

						<label class="csc-module-card">
							<input type="checkbox" name="companion_senja_modules[merchant_schema]" value="1" <?php checked( companion_senja_is_module_enabled( 'merchant_schema' ) ); ?>>
							<span>
								<strong><?php esc_html_e( 'Google Merchant Listings & ProductGroup Variants', 'companion-for-senja-store' ); ?></strong>
								<small><?php esc_html_e( 'ProductGroup/variesBy/hasVariant markup for variable products, Brand/GTIN/MPN, strikethrough sale prices, OfferShippingDetails, and MerchantReturnPolicy.', 'companion-for-senja-store' ); ?></small>
							</span>
						</label>

						<label class="csc-module-card">
							<input type="checkbox" name="companion_senja_modules[crawl_control]" value="1" <?php checked( companion_senja_is_module_enabled( 'crawl_control' ) ); ?>>
							<span>
								<strong><?php esc_html_e( 'Faceted Navigation, Stock, Sitemap & Image ALT', 'companion-for-senja-store' ); ?></strong>
								<small><?php esc_html_e( 'Filter/sort URL hygiene, empty category noindex, out-of-stock lifecycle & 301 redirects, Core XML Sitemap alignment, and missing product image ALT fallback.', 'companion-for-senja-store' ); ?></small>
							</span>
						</label>

						<label class="csc-module-card">
							<input type="checkbox" name="companion_senja_modules[sku_search]" value="1" <?php checked( companion_senja_is_module_enabled( 'sku_search' ) ); ?>>
							<span>
								<strong><?php esc_html_e( 'Native WooCommerce Product SKU Search', 'companion-for-senja-store' ); ?></strong>
								<small><?php esc_html_e( 'Lets shoppers search simple and variable products directly by SKU using native WooCommerce Data Stores (zero direct SQL).', 'companion-for-senja-store' ); ?></small>
							</span>
						</label>

						<label class="csc-module-card">
							<input type="checkbox" name="companion_senja_modules[agentic]" value="1" <?php checked( companion_senja_is_module_enabled( 'agentic' ) ); ?>>
							<span>
								<strong><?php esc_html_e( 'Agentic Commerce (/llms.txt, ARD & WebMCP)', 'companion-for-senja-store' ); ?></strong>
								<small><?php esc_html_e( 'Serves dynamic /llms.txt catalog index with product SKUs & prices (yielding to physical files), /.well-known/ard.json, and WebMCP storefront tools.', 'companion-for-senja-store' ); ?></small>
							</span>
						</label>

						<label class="csc-module-card">
							<input type="checkbox" name="companion_senja_modules[head_cleanup]" value="1" <?php checked( companion_senja_is_module_enabled( 'head_cleanup' ) ); ?>>
							<span>
								<strong><?php esc_html_e( 'WordPress Head & Emoji Cleanup', 'companion-for-senja-store' ); ?></strong>
								<small><?php esc_html_e( 'Removes legacy RSD/WLW/generator/shortlink tags and core emoji assets to reduce document payload size.', 'companion-for-senja-store' ); ?></small>
							</span>
						</label>
					</div>

					<p class="csc-endpoints">
						<strong><?php esc_html_e( 'Live Discovery Endpoints:', 'companion-for-senja-store' ); ?></strong>
						<a href="<?php echo esc_url( home_url( '/wp-sitemap.xml' ) ); ?>" target="_blank" rel="noopener noreferrer">/wp-sitemap.xml</a>
						<?php if ( companion_senja_is_module_enabled( 'agentic' ) ) : ?>
							&middot;
							<a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank" rel="noopener noreferrer">/llms.txt</a>
							&middot;
							<a href="<?php echo esc_url( home_url( '/.well-known/ard.json' ) ); ?>" target="_blank" rel="noopener noreferrer">/.well-known/ard.json</a>
						<?php endif; ?>
					</p>

					<?php submit_button( __( 'Save Active Modules', 'companion-for-senja-store' ) ); ?>
				</form>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
