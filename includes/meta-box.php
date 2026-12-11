<?php
/**
 * Digitaluna SEO Commerce: Product & Content On-Page SEO Metabox, Score Engine,
 * Keyword Cannibalization Index, and Admin List Columns.
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return post types that receive the Ecommerce On-Page SEO metabox and admin column.
 *
 * @return string[]
 */
function companion_senja_get_supported_post_types() {
	$types = array( 'post', 'page' );
	if ( post_type_exists( 'product' ) || class_exists( 'WooCommerce' ) ) {
		array_unshift( $types, 'product' );
	}

	/**
	 * Filter post types supported by the Digitaluna SEO Commerce metabox.
	 *
	 * @param string[] $types Post type slugs.
	 */
	return (array) apply_filters( 'companion_senja_supported_post_types', $types );
}

/**
 * Retrieve the primary category name for a post or product.
 *
 * @param int    $post_id  Post ID.
 * @param string $taxonomy Taxonomy slug (product_cat or category).
 * @return string
 */
function companion_senja_get_primary_category_name( $post_id, $taxonomy = 'product_cat' ) {
	if ( $post_id <= 0 || ! taxonomy_exists( $taxonomy ) ) {
		return '';
	}
	$terms = get_the_terms( $post_id, $taxonomy );
	if ( ! is_array( $terms ) || empty( $terms ) ) {
		return '';
	}
	foreach ( $terms as $term ) {
		if ( isset( $term->slug, $term->name ) && 'uncategorized' !== $term->slug ) {
			return companion_senja_clean_plain_text( $term->name );
		}
	}
	return isset( $terms[0]->name ) ? companion_senja_clean_plain_text( $terms[0]->name ) : '';
}

/**
 * Normalize a focus keyword for consistent comparison and cannibalization checks.
 *
 * @param string $keyword Raw keyword.
 * @return string
 */
function companion_senja_normalize_keyword( $keyword ) {
	$kw = companion_senja_clean_plain_text( (string) $keyword );
	if ( function_exists( 'mb_strtolower' ) ) {
		return mb_strtolower( $kw, 'UTF-8' );
	}
	return strtolower( $kw );
}

/**
 * Update the lightweight focus keyword lookup index (avoids slow meta_query DB scans).
 *
 * @param string $entity_key Key formatted as 'post:{id}' or 'term:{id}'.
 * @param string $keyword    Raw focus keyword (empty string removes the entry).
 */
function companion_senja_update_focus_kw_index( $entity_key, $keyword ) {
	$index = get_option( 'companion_senja_focus_kw_index', array() );
	if ( ! is_array( $index ) ) {
		$index = array();
	}
	$norm = companion_senja_normalize_keyword( $keyword );
	if ( '' === $norm ) {
		unset( $index[ $entity_key ] );
	} else {
		$index[ $entity_key ] = $norm;
	}
	update_option( 'companion_senja_focus_kw_index', $index, false );
}

/**
 * Remove a deleted post from the focus keyword cannibalization index.
 *
 * @param int $post_id Post ID being deleted.
 */
function companion_senja_remove_post_from_kw_index( $post_id ) {
	companion_senja_update_focus_kw_index( 'post:' . absint( $post_id ), '' );
}
add_action( 'delete_post', 'companion_senja_remove_post_from_kw_index' );

/**
 * Find other published posts, products, or product categories targeting the exact same focus keyword.
 *
 * @param string $current_key Current entity key ('post:{id}' or 'term:{id}').
 * @param string $keyword     Focus keyword to test.
 * @return array[] List of arrays with 'title', 'type', and 'edit_url'.
 */
function companion_senja_find_keyword_conflicts( $current_key, $keyword ) {
	$norm = companion_senja_normalize_keyword( $keyword );
	if ( '' === $norm ) {
		return array();
	}

	$index = get_option( 'companion_senja_focus_kw_index', array() );
	if ( ! is_array( $index ) || empty( $index ) ) {
		return array();
	}

	$conflicts = array();
	foreach ( $index as $entity_key => $stored_kw ) {
		if ( $entity_key === $current_key || $stored_kw !== $norm ) {
			continue;
		}
		if ( 0 === strpos( $entity_key, 'post:' ) ) {
			$other_id = absint( substr( $entity_key, 5 ) );
			$other    = $other_id > 0 ? get_post( $other_id ) : null;
			if ( ! $other instanceof WP_Post || 'publish' !== $other->post_status ) {
				continue;
			}
			$conflicts[] = array(
				'title'    => '' !== $other->post_title ? $other->post_title : __( '(Untitled)', 'companion-for-senja-store' ),
				'type'     => $other->post_type,
				'edit_url' => (string) get_edit_post_link( $other_id, 'raw' ),
			);
		} elseif ( 0 === strpos( $entity_key, 'term:' ) ) {
			$other_tid = absint( substr( $entity_key, 5 ) );
			$term      = $other_tid > 0 ? get_term( $other_tid ) : null;
			if ( ! $term instanceof WP_Term || is_wp_error( $term ) ) {
				continue;
			}
			$conflicts[] = array(
				'title'    => $term->name,
				'type'     => $term->taxonomy,
				'edit_url' => (string) get_edit_term_link( $term->term_id, $term->taxonomy ),
			);
		}
		if ( count( $conflicts ) >= 5 ) {
			break;
		}
	}

	return $conflicts;
}

/**
 * Compute the 0-100 Ecommerce On-Page SEO Score server-side for a post or product.
 *
 * Mirrors the 12-point rubric in assets/js/admin-metabox.js so saved WP Admin list
 * column badges always match live editor analysis.
 *
 * @param int $post_id Post or product ID.
 * @return int Score from 0 to 100.
 */
function companion_senja_calculate_onpage_score( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post ) {
		return 0;
	}

	$is_product = ( 'product' === $post->post_type );
	$focus_kw   = companion_senja_normalize_keyword( (string) get_post_meta( $post_id, '_companion_senja_focus_kw', true ) );
	$raw_title  = trim( (string) get_post_meta( $post_id, '_companion_senja_title', true ) );
	$raw_desc   = trim( (string) get_post_meta( $post_id, '_companion_senja_description', true ) );

	$sku_val   = '';
	$price_val = '';
	if ( $is_product && function_exists( 'wc_get_product' ) ) {
		$wc_prod = wc_get_product( $post_id );
		if ( is_object( $wc_prod ) ) {
			$sku_val   = method_exists( $wc_prod, 'get_sku' ) ? trim( (string) $wc_prod->get_sku() ) : '';
			$price_val = method_exists( $wc_prod, 'get_price' ) ? trim( (string) $wc_prod->get_price() ) : '';
		}
	}

	$brand_val   = companion_senja_get_product_brand( $post_id );
	$gtin_val    = companion_senja_get_product_gtin( $post_id );
	$primary_cat = companion_senja_get_primary_category_name( $post_id, $is_product ? 'product_cat' : 'category' );

	$tokens = array(
		'title'    => $post->post_title,
		'brand'    => $brand_val,
		'sku'      => $sku_val,
		'price'    => $price_val,
		'category' => $primary_cat,
		'excerpt'  => '' !== $post->post_excerpt ? $post->post_excerpt : $post->post_content,
	);

	$default_title_tpl = $is_product
		? (string) companion_senja_get_setting( 'product_title_template', '{title} {sep} {site_name}' )
		: (string) companion_senja_get_setting( 'post_title_template', '{title} {sep} {site_name}' );

	$seo_title = '' !== $raw_title
		? companion_senja_render_template( $raw_title, $tokens )
		: companion_senja_render_template( $default_title_tpl, $tokens );

	$seo_desc = '' !== $raw_desc
		? companion_senja_render_template( $raw_desc, $tokens )
		: companion_senja_clean_plain_text( '' !== $post->post_excerpt ? $post->post_excerpt : wp_trim_words( strip_shortcodes( $post->post_content ), 26, '' ) );

	$title_len = function_exists( 'mb_strlen' ) ? mb_strlen( $seo_title, 'UTF-8' ) : strlen( $seo_title );
	$desc_len  = function_exists( 'mb_strlen' ) ? mb_strlen( $seo_desc, 'UTF-8' ) : strlen( $seo_desc );

	$lower_title   = companion_senja_normalize_keyword( $seo_title );
	$lower_desc    = companion_senja_normalize_keyword( $seo_desc );
	$lower_h1      = companion_senja_normalize_keyword( $post->post_title );
	$slug_clean    = str_replace( array( '-', '_' ), ' ', strtolower( (string) $post->post_name ) );
	$combined_html = $post->post_content . ' ' . $post->post_excerpt;
	$plain_body    = companion_senja_clean_plain_text( strip_shortcodes( $combined_html ) );
	$lower_body    = companion_senja_normalize_keyword( $plain_body );
	$words         = '' !== $plain_body ? preg_split( '/\s+/u', $plain_body, -1, PREG_SPLIT_NO_EMPTY ) : array();
	$word_count    = is_array( $words ) ? count( $words ) : 0;
	$min_words     = $is_product ? 200 : 300;

	$score = 0;

	// 1. Focus keyword set (8 pts).
	if ( '' !== $focus_kw ) {
		$score += 8;
	}

	// 2. Focus keyword in SEO title (10 pts).
	if ( '' !== $focus_kw && false !== strpos( $lower_title, $focus_kw ) ) {
		$score += 10;
	}

	// 3. SEO title length 30-60 chars (10 pts; partial 5 pts).
	if ( $title_len >= 30 && $title_len <= 60 ) {
		$score += 10;
	} elseif ( $title_len > 0 ) {
		$score += 5;
	}

	// 4. Focus keyword in meta description (8 pts).
	if ( '' !== $focus_kw && false !== strpos( $lower_desc, $focus_kw ) ) {
		$score += 8;
	}

	// 5. Meta description length 120-155 chars (10 pts; partial 5 pts).
	if ( $desc_len >= 120 && $desc_len <= 155 ) {
		$score += 10;
	} elseif ( $desc_len >= 60 && $desc_len <= 170 ) {
		$score += 5;
	}

	// 6. Focus keyword in URL slug (8 pts).
	$kw_slug = str_replace( array( '-', '_' ), ' ', $focus_kw );
	if ( '' !== $kw_slug && false !== strpos( $slug_clean, $kw_slug ) ) {
		$score += 8;
	}

	// 7. Focus keyword in body / intro (8 pts).
	if ( '' !== $focus_kw && false !== strpos( $lower_body, $focus_kw ) ) {
		$score += 8;
	}

	// 8. Unique copy depth (10 pts; partial 5 pts).
	if ( $word_count >= $min_words ) {
		$score += 10;
	} elseif ( $word_count >= 80 ) {
		$score += 5;
	}

	// 9. Structured subheadings H2/H3 (6 pts).
	if ( preg_match( '/<h[23]\b/i', $post->post_content ) ) {
		$score += 6;
	}

	// 10. Internal links present (6 pts).
	$home_host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	if ( preg_match( '/<a\b[^>]+href=(["\'])([^"\']+)\1/i', $combined_html, $link_matches ) ) {
		$href = $link_matches[2];
		if ( 0 === strpos( $href, '/' ) || ( '' !== $home_host && false !== stripos( $href, $home_host ) ) ) {
			$score += 6;
		}
	}

	// 11. Featured image + ALT text coverage (8 pts; partial 4 pts).
	$thumb_id = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb_id > 0 ) {
		$alt_text = trim( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) );
		if ( '' !== $alt_text || ( $is_product && companion_senja_get_setting( 'auto_image_alt', true ) ) ) {
			$score += 8;
		} else {
			$score += 4;
		}
	}

	// 12. Ecommerce identifiers or H1 keyword check (8 pts).
	if ( $is_product ) {
		$commerce_pts = 0;
		if ( '' !== $sku_val ) {
			$commerce_pts += 3;
		}
		if ( '' !== $price_val ) {
			$commerce_pts += 3;
		}
		if ( '' !== $gtin_val || '' !== trim( (string) get_post_meta( $post_id, '_companion_senja_brand', true ) ) ) {
			$commerce_pts += 2;
		}
		$score += $commerce_pts;
	} elseif ( '' !== $focus_kw && false !== strpos( $lower_h1, $focus_kw ) ) {
		$score += 8;
	}

	return max( 0, min( 100, (int) $score ) );
}

/**
 * Register the Digitaluna SEO Commerce metabox on products, posts, and pages.
 */
function companion_senja_register_metabox() {
	foreach ( companion_senja_get_supported_post_types() as $post_type ) {
		add_meta_box(
			'companion_senja_seo_metabox',
			esc_html__( 'Digitaluna SEO Commerce — On-Page SEO', 'companion-for-senja-store' ),
			'companion_senja_render_metabox',
			$post_type,
			'normal',
			'high'
		);
	}
}
add_action( 'add_meta_boxes', 'companion_senja_register_metabox' );

/**
 * Render the Ecommerce On-Page SEO metabox.
 *
 * @param WP_Post $post Current post object.
 */
function companion_senja_render_metabox( $post ) {
	wp_nonce_field( 'companion_senja_save_metabox', 'companion_senja_metabox_nonce' );

	$post_id     = (int) $post->ID;
	$is_product  = ( 'product' === $post->post_type );
	$focus_kw    = (string) get_post_meta( $post_id, '_companion_senja_focus_kw', true );
	$seo_title   = (string) get_post_meta( $post_id, '_companion_senja_title', true );
	$seo_desc    = (string) get_post_meta( $post_id, '_companion_senja_description', true );
	$canonical   = (string) get_post_meta( $post_id, '_companion_senja_canonical', true );
	$noindex     = (bool) get_post_meta( $post_id, '_companion_senja_noindex', true );
	$nofollow    = (bool) get_post_meta( $post_id, '_companion_senja_nofollow', true );
	$redirect    = (string) get_post_meta( $post_id, '_companion_senja_redirect_url', true );
	$brand       = (string) get_post_meta( $post_id, '_companion_senja_brand', true );
	$gtin        = (string) get_post_meta( $post_id, '_companion_senja_gtin', true );
	$mpn         = (string) get_post_meta( $post_id, '_companion_senja_mpn', true );
	$condition   = (string) get_post_meta( $post_id, '_companion_senja_condition', true );
	$saved_score = companion_senja_calculate_onpage_score( $post_id );
	$conflicts   = companion_senja_find_keyword_conflicts( 'post:' . $post_id, $focus_kw );
	$wc_gtin     = $is_product ? trim( (string) get_post_meta( $post_id, '_global_unique_id', true ) ) : '';

	$pill_class = 'csc-score-pill--low';
	if ( $saved_score >= 80 ) {
		$pill_class = 'csc-score-pill--good';
	} elseif ( $saved_score >= 55 ) {
		$pill_class = 'csc-score-pill--ok';
	}
	?>
	<div class="csc-metabox" id="csc-metabox-root">
		<div class="csc-mb-score-bar">
			<div class="csc-mb-score-left">
				<span class="csc-score-pill <?php echo esc_attr( $pill_class ); ?>" id="csc-score-pill"><?php echo esc_html( $saved_score . '/100' ); ?></span>
				<div>
					<strong id="csc-score-label"><?php esc_html_e( 'Ecommerce On-Page SEO Score', 'companion-for-senja-store' ); ?></strong>
					<div class="description" id="csc-score-meta">
						<?php
						if ( $is_product ) {
							esc_html_e( 'Evaluates keyword placement, title/meta length, unique copy depth, headings, internal links, image ALT, and product identifiers.', 'companion-for-senja-store' );
						} else {
							esc_html_e( 'Evaluates keyword placement, title/meta length, editorial depth, headings, internal links, and featured image ALT.', 'companion-for-senja-store' );
						}
						?>
					</div>
				</div>
			</div>
		</div>

		<?php if ( ! empty( $conflicts ) ) : ?>
			<div class="csc-cannibal-box">
				<strong><?php esc_html_e( 'Keyword Cannibalization Warning:', 'companion-for-senja-store' ); ?></strong>
				<?php esc_html_e( 'Another published page or product category already targets this exact focus keyword. Differentiate search intent so your pages do not compete against each other in Google:', 'companion-for-senja-store' ); ?>
				<ul>
					<?php foreach ( $conflicts as $conflict ) : ?>
						<li>
							<?php if ( '' !== $conflict['edit_url'] ) : ?>
								<a href="<?php echo esc_url( $conflict['edit_url'] ); ?>"><?php echo esc_html( $conflict['title'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $conflict['title'] ); ?>
							<?php endif; ?>
							<code><?php echo esc_html( $conflict['type'] ); ?></code>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<div class="csc-mb-tabs" role="tablist">
			<button type="button" class="csc-mb-tab-btn is-active" data-csc-tab="snippet" role="tab" aria-selected="true"><?php esc_html_e( 'Snippet & Score', 'companion-for-senja-store' ); ?></button>
			<?php if ( $is_product ) : ?>
				<button type="button" class="csc-mb-tab-btn" data-csc-tab="identifiers" role="tab" aria-selected="false"><?php esc_html_e( 'Product Identifiers', 'companion-for-senja-store' ); ?></button>
			<?php endif; ?>
			<button type="button" class="csc-mb-tab-btn" data-csc-tab="advanced" role="tab" aria-selected="false"><?php esc_html_e( 'Indexation & Redirect', 'companion-for-senja-store' ); ?></button>
		</div>

		<div class="csc-mb-pane is-active" data-csc-pane="snippet">
			<div class="csc-serp-card" id="csc-serp-card">
				<div class="csc-serp-header">
					<span><?php esc_html_e( 'Live Google SERP Preview', 'companion-for-senja-store' ); ?></span>
					<span class="csc-serp-toggle">
						<button type="button" class="is-active" data-csc-view="desktop"><?php esc_html_e( 'Desktop', 'companion-for-senja-store' ); ?></button>
						<button type="button" data-csc-view="mobile"><?php esc_html_e( 'Mobile', 'companion-for-senja-store' ); ?></button>
					</span>
				</div>
				<div class="csc-serp-url" id="csc-serp-url"><?php echo esc_html( (string) get_permalink( $post_id ) ); ?></div>
				<div class="csc-serp-title" id="csc-serp-title"><?php echo esc_html( $post->post_title ); ?></div>
				<?php if ( $is_product ) : ?>
					<div class="csc-serp-rich" id="csc-serp-rich"></div>
				<?php endif; ?>
				<p class="csc-serp-desc" id="csc-serp-desc"></p>
			</div>

			<div class="csc-field">
				<div class="csc-field-label">
					<label for="csc-focus-kw"><?php esc_html_e( 'Focus Keyword (Primary Commercial Query)', 'companion-for-senja-store' ); ?></label>
				</div>
				<input type="text" id="csc-focus-kw" name="companion_senja_focus_kw" value="<?php echo esc_attr( $focus_kw ); ?>" placeholder="<?php esc_attr_e( 'e.g., amber cedarwood soy candle', 'companion-for-senja-store' ); ?>">
			</div>

			<div class="csc-field">
				<div class="csc-field-label">
					<label for="csc-seo-title"><?php esc_html_e( 'SEO Title', 'companion-for-senja-store' ); ?></label>
					<span class="csc-counter" id="csc-title-counter">0 / 60</span>
				</div>
				<input type="text" id="csc-seo-title" name="companion_senja_title" value="<?php echo esc_attr( $seo_title ); ?>" placeholder="<?php esc_attr_e( 'Leave blank to use global template (supports {title}, {brand}, {sku}, {price}, {category}, {sep}, {site_name})', 'companion-for-senja-store' ); ?>">
			</div>

			<div class="csc-field">
				<div class="csc-field-label">
					<label for="csc-seo-desc"><?php esc_html_e( 'Meta Description', 'companion-for-senja-store' ); ?></label>
					<span class="csc-counter" id="csc-desc-counter">0 / 155</span>
				</div>
				<textarea id="csc-seo-desc" name="companion_senja_description" rows="3" placeholder="<?php esc_attr_e( 'Summarize key product features, price/shipping benefits, and a clear call to action (120–155 characters).', 'companion-for-senja-store' ); ?>"><?php echo esc_textarea( $seo_desc ); ?></textarea>
			</div>

			<h4><?php esc_html_e( 'On-Page Ecommerce SEO Checklist', 'companion-for-senja-store' ); ?></h4>
			<ul class="csc-checklist" id="csc-checklist"></ul>
		</div>

		<?php if ( $is_product ) : ?>
			<div class="csc-mb-pane" data-csc-pane="identifiers">
				<p class="description" style="margin-top:0;margin-bottom:14px;">
					<?php esc_html_e( 'Merchant Listings identifiers used in Schema.org Product / ProductGroup JSON-LD for Google Shopping and Product Rich Results.', 'companion-for-senja-store' ); ?>
				</p>
				<div class="csc-grid-2">
					<div class="csc-field">
						<div class="csc-field-label"><label for="csc-brand"><?php esc_html_e( 'Product Brand', 'companion-for-senja-store' ); ?></label></div>
						<input type="text" id="csc-brand" name="companion_senja_brand" value="<?php echo esc_attr( $brand ); ?>" placeholder="<?php echo esc_attr( companion_senja_get_product_brand( $post_id ) ); ?>">
						<p class="description"><?php esc_html_e( 'Overrides product_brand taxonomy and default store brand.', 'companion-for-senja-store' ); ?></p>
					</div>
					<div class="csc-field">
						<div class="csc-field-label"><label for="csc-gtin"><?php esc_html_e( 'GTIN / EAN / UPC / ISBN', 'companion-for-senja-store' ); ?></label></div>
						<input type="text" id="csc-gtin" name="companion_senja_gtin" value="<?php echo esc_attr( $gtin ); ?>" placeholder="<?php echo esc_attr( '' !== $wc_gtin ? $wc_gtin : '8991234567890' ); ?>">
						<p class="description"><?php esc_html_e( 'Auto-mapped to gtin8, gtin12, gtin13, or gtin14 by length. Falls back to WooCommerce Global Unique ID if blank.', 'companion-for-senja-store' ); ?></p>
					</div>
					<div class="csc-field">
						<div class="csc-field-label"><label for="csc-mpn"><?php esc_html_e( 'MPN (Manufacturer Part Number)', 'companion-for-senja-store' ); ?></label></div>
						<input type="text" id="csc-mpn" name="companion_senja_mpn" value="<?php echo esc_attr( $mpn ); ?>" placeholder="<?php esc_attr_e( 'Falls back to product SKU if blank', 'companion-for-senja-store' ); ?>">
					</div>
					<div class="csc-field">
						<div class="csc-field-label"><label for="csc-condition"><?php esc_html_e( 'Item Condition', 'companion-for-senja-store' ); ?></label></div>
						<select id="csc-condition" name="companion_senja_condition">
							<option value="" <?php selected( $condition, '' ); ?>><?php esc_html_e( 'Use global default', 'companion-for-senja-store' ); ?></option>
							<option value="NewCondition" <?php selected( $condition, 'NewCondition' ); ?>><?php esc_html_e( 'New (NewCondition)', 'companion-for-senja-store' ); ?></option>
							<option value="RefurbishedCondition" <?php selected( $condition, 'RefurbishedCondition' ); ?>><?php esc_html_e( 'Refurbished (RefurbishedCondition)', 'companion-for-senja-store' ); ?></option>
							<option value="UsedCondition" <?php selected( $condition, 'UsedCondition' ); ?>><?php esc_html_e( 'Used (UsedCondition)', 'companion-for-senja-store' ); ?></option>
							<option value="DamagedCondition" <?php selected( $condition, 'DamagedCondition' ); ?>><?php esc_html_e( 'Damaged (DamagedCondition)', 'companion-for-senja-store' ); ?></option>
						</select>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<div class="csc-mb-pane" data-csc-pane="advanced">
			<div class="csc-field">
				<div class="csc-field-label"><label for="csc-canonical"><?php esc_html_e( 'Custom Canonical URL', 'companion-for-senja-store' ); ?></label></div>
				<input type="url" id="csc-canonical" name="companion_senja_canonical" value="<?php echo esc_attr( $canonical ); ?>" placeholder="<?php echo esc_attr( (string) get_permalink( $post_id ) ); ?>">
				<p class="description"><?php esc_html_e( 'Leave blank to use the self-referencing permalink (recommended by Google Search Central).', 'companion-for-senja-store' ); ?></p>
			</div>

			<div class="csc-field">
				<div class="csc-field-label"><?php esc_html_e( 'Search Engine Indexation', 'companion-for-senja-store' ); ?></div>
				<label style="display:inline-block;margin-right:18px;">
					<input type="checkbox" name="companion_senja_noindex" value="1" <?php checked( $noindex ); ?>>
					<?php esc_html_e( 'Noindex (hide from Google Search & Core XML Sitemaps)', 'companion-for-senja-store' ); ?>
				</label>
				<label style="display:inline-block;">
					<input type="checkbox" name="companion_senja_nofollow" value="1" <?php checked( $nofollow ); ?>>
					<?php esc_html_e( 'Nofollow links on this page', 'companion-for-senja-store' ); ?>
				</label>
			</div>

			<div class="csc-field">
				<div class="csc-field-label"><label for="csc-redirect"><?php esc_html_e( 'Discontinued / Replacement 301 Redirect URL (Same-Site)', 'companion-for-senja-store' ); ?></label></div>
				<input type="url" id="csc-redirect" name="companion_senja_redirect_url" value="<?php echo esc_attr( $redirect ); ?>" placeholder="<?php echo esc_attr( home_url( '/product-category/replacement/' ) ); ?>">
				<p class="description"><?php esc_html_e( 'For permanently discontinued products: enter a same-site category or replacement product URL to send a 301 Permanent Redirect and preserve backlink equity.', 'companion-for-senja-store' ); ?></p>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Save Ecommerce On-Page SEO metabox fields safely.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post object.
 */
function companion_senja_save_metabox( $post_id, $post ) {
	if ( ! isset( $_POST['companion_senja_metabox_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['companion_senja_metabox_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'companion_senja_save_metabox' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ! $post instanceof WP_Post ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$focus_kw  = isset( $_POST['companion_senja_focus_kw'] ) ? sanitize_text_field( wp_unslash( $_POST['companion_senja_focus_kw'] ) ) : '';
	$seo_title = isset( $_POST['companion_senja_title'] ) ? sanitize_text_field( wp_unslash( $_POST['companion_senja_title'] ) ) : '';
	$seo_desc  = isset( $_POST['companion_senja_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['companion_senja_description'] ) ) : '';
	$canonical = isset( $_POST['companion_senja_canonical'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['companion_senja_canonical'] ) ) ) : '';
	$noindex   = ! empty( $_POST['companion_senja_noindex'] ) ? '1' : '';
	$nofollow  = ! empty( $_POST['companion_senja_nofollow'] ) ? '1' : '';
	$redirect  = isset( $_POST['companion_senja_redirect_url'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['companion_senja_redirect_url'] ) ) ) : '';

	// Enforce same-site redirect URL for safety.
	if ( '' !== $redirect ) {
		$site_host   = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
		$target_host = strtolower( (string) wp_parse_url( $redirect, PHP_URL_HOST ) );
		if ( '' !== $target_host && $target_host !== $site_host ) {
			$redirect = '';
		}
	}

	$text_meta = array(
		'_companion_senja_focus_kw'     => $focus_kw,
		'_companion_senja_title'        => $seo_title,
		'_companion_senja_description'  => $seo_desc,
		'_companion_senja_canonical'    => $canonical,
		'_companion_senja_noindex'      => $noindex,
		'_companion_senja_nofollow'     => $nofollow,
		'_companion_senja_redirect_url' => $redirect,
	);

	if ( 'product' === $post->post_type ) {
		$allowed_conditions = array( '', 'NewCondition', 'RefurbishedCondition', 'UsedCondition', 'DamagedCondition' );
		$brand              = isset( $_POST['companion_senja_brand'] ) ? sanitize_text_field( wp_unslash( $_POST['companion_senja_brand'] ) ) : '';
		$gtin               = isset( $_POST['companion_senja_gtin'] ) ? preg_replace( '/[^A-Za-z0-9\-]/', '', sanitize_text_field( wp_unslash( $_POST['companion_senja_gtin'] ) ) ) : '';
		$mpn                = isset( $_POST['companion_senja_mpn'] ) ? sanitize_text_field( wp_unslash( $_POST['companion_senja_mpn'] ) ) : '';
		$condition          = isset( $_POST['companion_senja_condition'] ) ? sanitize_text_field( wp_unslash( $_POST['companion_senja_condition'] ) ) : '';
		if ( ! in_array( $condition, $allowed_conditions, true ) ) {
			$condition = '';
		}

		$text_meta['_companion_senja_brand']     = $brand;
		$text_meta['_companion_senja_gtin']      = $gtin;
		$text_meta['_companion_senja_mpn']       = $mpn;
		$text_meta['_companion_senja_condition'] = $condition;
	}

	foreach ( $text_meta as $meta_key => $meta_val ) {
		if ( '' === $meta_val ) {
			delete_post_meta( $post_id, $meta_key );
		} else {
			update_post_meta( $post_id, $meta_key, $meta_val );
		}
	}

	companion_senja_update_focus_kw_index( 'post:' . $post_id, $focus_kw );

	// Persist server-side On-Page SEO Score for fast WP Admin list table badges.
	$score = companion_senja_calculate_onpage_score( $post_id );
	update_post_meta( $post_id, '_companion_senja_seo_score', $score );
}
add_action( 'save_post', 'companion_senja_save_metabox', 20, 2 );

/**
 * Add an On-Page SEO column to Products, Posts, and Pages list tables.
 *
 * @param array $columns Existing list table columns.
 * @return array
 */
function companion_senja_add_admin_column( $columns ) {
	$columns['companion_senja_seo'] = esc_html__( 'SEO Score', 'companion-for-senja-store' );
	return $columns;
}

/**
 * Render the On-Page SEO Score badge and Focus Keyword inside admin list tables.
 *
 * @param string $column  Column slug.
 * @param int    $post_id Current post ID.
 */
function companion_senja_render_admin_column( $column, $post_id ) {
	if ( 'companion_senja_seo' !== $column ) {
		return;
	}

	$stored = get_post_meta( $post_id, '_companion_senja_seo_score', true );
	$score  = '' !== $stored ? absint( $stored ) : companion_senja_calculate_onpage_score( $post_id );
	$kw     = trim( (string) get_post_meta( $post_id, '_companion_senja_focus_kw', true ) );
	$noidx  = (bool) get_post_meta( $post_id, '_companion_senja_noindex', true );

	$cls = 'csc-col-badge--low';
	if ( $score >= 80 ) {
		$cls = 'csc-col-badge--good';
	} elseif ( $score >= 55 ) {
		$cls = 'csc-col-badge--ok';
	}

	echo '<span class="csc-col-badge ' . esc_attr( $cls ) . '">' . esc_html( $score . '/100' ) . '</span>';
	if ( $noidx ) {
		echo '<span class="csc-col-badge csc-col-badge--noindex">' . esc_html__( 'noindex', 'companion-for-senja-store' ) . '</span>';
	}
	if ( '' !== $kw ) {
		echo '<span class="csc-col-kw">' . esc_html( $kw ) . '</span>';
	}
}

/**
 * Hook admin list columns once post types are registered.
 */
function companion_senja_register_admin_columns() {
	foreach ( companion_senja_get_supported_post_types() as $post_type ) {
		add_filter( "manage_{$post_type}_posts_columns", 'companion_senja_add_admin_column' );
		add_action( "manage_{$post_type}_posts_custom_column", 'companion_senja_render_admin_column', 10, 2 );
	}
}
add_action( 'admin_init', 'companion_senja_register_admin_columns' );
