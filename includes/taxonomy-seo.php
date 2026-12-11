<?php
/**
 * Digitaluna SEO Commerce: Product Category & Tag On-Page SEO Fields
 * and Bottom Category Buying Guide Renderer.
 *
 * Implements SEJ & Ahrefs category page best practices:
 * - Custom SEO Title, Meta Description, Focus Keyword, Canonical, and Noindex per term
 * - Keyword cannibalization tracking across categories and products
 * - Optional Bottom Category SEO Description rendered after the WooCommerce product
 *   grid (page 1 only so paginated pages do not duplicate buying-guide copy)
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return ecommerce taxonomies enhanced with On-Page SEO fields.
 *
 * @return string[]
 */
function companion_senja_get_supported_taxonomies() {
	$taxonomies = array( 'product_cat', 'product_tag' );
	return (array) apply_filters( 'companion_senja_supported_taxonomies', $taxonomies );
}

/**
 * Render On-Page SEO fields on the Add New Product Category/Tag form.
 */
function companion_senja_render_term_add_fields() {
	wp_nonce_field( 'companion_senja_save_term_seo', 'companion_senja_term_seo_nonce' );
	?>
	<div class="form-field csc-term-fields">
		<label for="csc-term-focus-kw"><?php esc_html_e( 'SEO Focus Keyword', 'companion-for-senja-store' ); ?></label>
		<input type="text" name="companion_senja_term_focus_kw" id="csc-term-focus-kw" value="">
		<p class="description"><?php esc_html_e( 'Primary category keyword (checked for cannibalization against products and other categories).', 'companion-for-senja-store' ); ?></p>
	</div>
	<div class="form-field csc-term-fields">
		<label for="csc-term-title"><?php esc_html_e( 'SEO Title', 'companion-for-senja-store' ); ?></label>
		<input type="text" name="companion_senja_term_title" id="csc-term-title" value="">
		<p class="description"><?php esc_html_e( 'Custom title tag (30–60 chars). Supports {title}, {page}, {sep}, {site_name}.', 'companion-for-senja-store' ); ?></p>
	</div>
	<div class="form-field csc-term-fields">
		<label for="csc-term-desc"><?php esc_html_e( 'SEO Meta Description', 'companion-for-senja-store' ); ?></label>
		<textarea name="companion_senja_term_description" id="csc-term-desc" rows="3"></textarea>
		<p class="description"><?php esc_html_e( 'Compelling category snippet (120–155 chars) highlighting product range, brands, and shipping/returns.', 'companion-for-senja-store' ); ?></p>
	</div>
	<?php
}

/**
 * Render On-Page SEO fields on the Edit Product Category/Tag screen.
 *
 * @param WP_Term $term Term object being edited.
 */
function companion_senja_render_term_edit_fields( $term ) {
	$term_id   = (int) $term->term_id;
	$focus_kw  = (string) get_term_meta( $term_id, '_companion_senja_focus_kw', true );
	$seo_title = (string) get_term_meta( $term_id, '_companion_senja_title', true );
	$seo_desc  = (string) get_term_meta( $term_id, '_companion_senja_description', true );
	$canonical = (string) get_term_meta( $term_id, '_companion_senja_canonical', true );
	$noindex   = (bool) get_term_meta( $term_id, '_companion_senja_noindex', true );
	$bottom    = (string) get_term_meta( $term_id, '_companion_senja_bottom_content', true );
	$conflicts = companion_senja_find_keyword_conflicts( 'term:' . $term_id, $focus_kw );

	wp_nonce_field( 'companion_senja_save_term_seo', 'companion_senja_term_seo_nonce' );
	?>
	<tr class="form-field">
		<th scope="row" colspan="2">
			<h2 style="margin:8px 0 0;"><?php esc_html_e( 'Digitaluna SEO Commerce — Category On-Page SEO', 'companion-for-senja-store' ); ?></h2>
			<?php if ( ! empty( $conflicts ) ) : ?>
				<div class="csc-cannibal-box" style="margin-top:10px;font-weight:400;">
					<strong><?php esc_html_e( 'Keyword Cannibalization Warning:', 'companion-for-senja-store' ); ?></strong>
					<?php esc_html_e( 'Another published page, product, or category targets this exact focus keyword:', 'companion-for-senja-store' ); ?>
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
		</th>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="csc-term-focus-kw"><?php esc_html_e( 'Focus Keyword', 'companion-for-senja-store' ); ?></label></th>
		<td>
			<input type="text" name="companion_senja_term_focus_kw" id="csc-term-focus-kw" value="<?php echo esc_attr( $focus_kw ); ?>" class="regular-text">
			<p class="description"><?php esc_html_e( 'Map broader commercial keywords to category pages and specific SKU/model terms to product pages.', 'companion-for-senja-store' ); ?></p>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="csc-term-title"><?php esc_html_e( 'SEO Title', 'companion-for-senja-store' ); ?></label></th>
		<td>
			<input type="text" name="companion_senja_term_title" id="csc-term-title" value="<?php echo esc_attr( $seo_title ); ?>" class="large-text">
			<p class="description"><?php esc_html_e( 'Optimal length: 30–60 characters. Leave blank to use the global Product Category Title Template.', 'companion-for-senja-store' ); ?></p>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="csc-term-desc"><?php esc_html_e( 'Meta Description', 'companion-for-senja-store' ); ?></label></th>
		<td>
			<textarea name="companion_senja_term_description" id="csc-term-desc" rows="3" class="large-text"><?php echo esc_textarea( $seo_desc ); ?></textarea>
			<p class="description"><?php esc_html_e( 'Optimal length: 120–155 characters. Summarize product selection, benefits, shipping, and returns.', 'companion-for-senja-store' ); ?></p>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="csc-term-bottom"><?php esc_html_e( 'Bottom SEO Description (Below Product Grid)', 'companion-for-senja-store' ); ?></label></th>
		<td>
			<?php
			wp_editor(
				$bottom,
				'companion_senja_term_bottom_content',
				array(
					'textarea_name' => 'companion_senja_term_bottom_content',
					'textarea_rows' => 6,
					'media_buttons' => false,
					'teeny'         => true,
				)
			);
			?>
			<p class="description"><?php esc_html_e( 'Keep the standard top description concise (30–80 words) so products stay above the fold, and place detailed buying guides, H2 subheadings, and internal links here (rendered on page 1 only).', 'companion-for-senja-store' ); ?></p>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="csc-term-canonical"><?php esc_html_e( 'Custom Canonical URL', 'companion-for-senja-store' ); ?></label></th>
		<td>
			<input type="url" name="companion_senja_term_canonical" id="csc-term-canonical" value="<?php echo esc_attr( $canonical ); ?>" class="large-text">
			<p class="description"><?php esc_html_e( 'Leave blank to use the clean self-referencing category URL.', 'companion-for-senja-store' ); ?></p>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><?php esc_html_e( 'Robots Indexation', 'companion-for-senja-store' ); ?></th>
		<td>
			<label>
				<input type="checkbox" name="companion_senja_term_noindex" value="1" <?php checked( $noindex ); ?>>
				<?php esc_html_e( 'Set noindex, follow on this archive and exclude from Core XML Sitemaps', 'companion-for-senja-store' ); ?>
			</label>
		</td>
	</tr>
	<?php
}

/**
 * Save Product Category / Tag SEO metadata.
 *
 * @param int $term_id Term ID.
 */
function companion_senja_save_term_seo( $term_id ) {
	if ( ! isset( $_POST['companion_senja_term_seo_nonce'] ) ) {
		return;
	}
	$nonce = sanitize_text_field( wp_unslash( $_POST['companion_senja_term_seo_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'companion_senja_save_term_seo' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_categories' ) && ! current_user_can( 'manage_product_terms' ) ) {
		return;
	}

	$focus_kw  = isset( $_POST['companion_senja_term_focus_kw'] ) ? sanitize_text_field( wp_unslash( $_POST['companion_senja_term_focus_kw'] ) ) : '';
	$seo_title = isset( $_POST['companion_senja_term_title'] ) ? sanitize_text_field( wp_unslash( $_POST['companion_senja_term_title'] ) ) : '';
	$seo_desc  = isset( $_POST['companion_senja_term_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['companion_senja_term_description'] ) ) : '';
	$canonical = isset( $_POST['companion_senja_term_canonical'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['companion_senja_term_canonical'] ) ) ) : '';
	$noindex   = ! empty( $_POST['companion_senja_term_noindex'] ) ? '1' : '';
	$bottom    = isset( $_POST['companion_senja_term_bottom_content'] ) ? wp_kses_post( wp_unslash( $_POST['companion_senja_term_bottom_content'] ) ) : '';

	$fields = array(
		'_companion_senja_focus_kw'       => $focus_kw,
		'_companion_senja_title'          => $seo_title,
		'_companion_senja_description'    => $seo_desc,
		'_companion_senja_canonical'      => $canonical,
		'_companion_senja_noindex'        => $noindex,
		'_companion_senja_bottom_content' => $bottom,
	);

	foreach ( $fields as $meta_key => $meta_val ) {
		if ( '' === $meta_val ) {
			delete_term_meta( $term_id, $meta_key );
		} else {
			update_term_meta( $term_id, $meta_key, $meta_val );
		}
	}

	companion_senja_update_focus_kw_index( 'term:' . absint( $term_id ), $focus_kw );
}

/**
 * Remove deleted term from keyword cannibalization index.
 *
 * @param int $term_id Term ID.
 */
function companion_senja_delete_term_from_kw_index( $term_id ) {
	companion_senja_update_focus_kw_index( 'term:' . absint( $term_id ), '' );
}
add_action( 'delete_term', 'companion_senja_delete_term_from_kw_index' );

/**
 * Register taxonomy hooks for product categories and product tags.
 */
function companion_senja_register_taxonomy_hooks() {
	foreach ( companion_senja_get_supported_taxonomies() as $taxonomy ) {
		add_action( "{$taxonomy}_add_form_fields", 'companion_senja_render_term_add_fields' );
		add_action( "{$taxonomy}_edit_form_fields", 'companion_senja_render_term_edit_fields', 10, 1 );
		add_action( "created_{$taxonomy}", 'companion_senja_save_term_seo', 10, 1 );
		add_action( "edited_{$taxonomy}", 'companion_senja_save_term_seo', 10, 1 );
	}
}
add_action( 'init', 'companion_senja_register_taxonomy_hooks', 20 );

/**
 * Render the Bottom Category SEO Description below the WooCommerce product grid
 * on page 1 of product category and product tag archives.
 */
function companion_senja_render_category_bottom_description() {
	if ( ! companion_senja_get_setting( 'render_category_bottom', true ) ) {
		return;
	}
	if ( is_paged() || ! is_tax( companion_senja_get_supported_taxonomies() ) ) {
		return;
	}

	$term = get_queried_object();
	if ( ! $term instanceof WP_Term ) {
		return;
	}

	$bottom = trim( (string) get_term_meta( $term->term_id, '_companion_senja_bottom_content', true ) );
	if ( '' === $bottom ) {
		return;
	}

	echo '<section class="companion-senja-category-seo-copy" aria-label="' . esc_attr( $term->name ) . '">';
	echo wp_kses_post( wpautop( do_shortcode( $bottom ) ) );
	echo '</section>';
}
add_action( 'woocommerce_after_shop_loop', 'companion_senja_render_category_bottom_description', 20 );
