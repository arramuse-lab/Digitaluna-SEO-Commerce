<?php
/**
 * Digitaluna SEO Commerce: On-Page Technical SEO, Smart Title/Meta Templates,
 * Clean Canonicals, Open Graph / Twitter Cards, and Connected Schema.org @graph.
 *
 * Automatically yields title, meta, canonical, Open Graph, and core graph output
 * when Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework is active.
 *
 * @package Companion_For_Senja_Store
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detect whether a major SEO plugin is active so this plugin avoids duplicate meta/schema.
 *
 * @return bool
 */
function companion_senja_has_seo_plugin() {
	$detected = (
		defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Frontend', false )
		|| defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath', false )
		|| defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' )
		|| defined( 'SEOPRESS_VERSION' ) || function_exists( 'seopress_init' )
		|| defined( 'THE_SEO_FRAMEWORK_VERSION' ) || function_exists( 'the_seo_framework' )
	);
	return (bool) apply_filters( 'companion_senja_has_seo_plugin', $detected );
}

/**
 * Build the template token array for the current view (product, category, shop, post, or page).
 *
 * @return array
 */
function companion_senja_get_current_template_tokens() {
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	$page  = $paged > 1
		? sprintf(
			/* translators: %d: current archive page number. */
			__( 'Page %d ', 'companion-for-senja-store' ),
			$paged
		)
		: '';

	$tokens = array(
		'title'            => '',
		'brand'            => '',
		'sku'              => '',
		'price'            => '',
		'category'         => '',
		'excerpt'          => '',
		'term_description' => '',
		'page'             => $page,
	);

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$tokens['title'] = get_the_title( $post );
			if ( ! post_password_required( $post ) ) {
				$raw_excerpt       = has_excerpt( $post ) ? get_the_excerpt( $post ) : strip_shortcodes( $post->post_content );
				$tokens['excerpt'] = companion_senja_clean_plain_text( $raw_excerpt );
			}
			$is_product         = ( 'product' === $post->post_type );
			$tokens['category'] = companion_senja_get_primary_category_name( $post->ID, $is_product ? 'product_cat' : 'category' );

			if ( $is_product && function_exists( 'wc_get_product' ) ) {
				$wc_prod = wc_get_product( $post->ID );
				if ( is_object( $wc_prod ) ) {
					$tokens['brand'] = companion_senja_get_product_brand( $wc_prod );
					$tokens['sku']   = method_exists( $wc_prod, 'get_sku' ) ? trim( (string) $wc_prod->get_sku() ) : '';
					$tokens['price'] = method_exists( $wc_prod, 'get_price_html' ) ? companion_senja_clean_plain_text( $wc_prod->get_price_html() ) : '';
				}
			}
		}
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$shop_id            = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		$tokens['title']    = $shop_id > 0 ? get_the_title( $shop_id ) : __( 'Shop', 'companion-for-senja-store' );
		$shop_post          = $shop_id > 0 ? get_post( $shop_id ) : null;
		$tokens['excerpt']  = ( $shop_post instanceof WP_Post ) ? companion_senja_clean_plain_text( has_excerpt( $shop_post ) ? get_the_excerpt( $shop_post ) : strip_shortcodes( $shop_post->post_content ) ) : '';
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$tokens['title']            = $term->name;
			$tokens['term_description'] = companion_senja_clean_plain_text( term_description( $term ) );
		}
	} elseif ( is_archive() ) {
		$tokens['title'] = companion_senja_clean_plain_text( get_the_archive_title() );
	}

	return $tokens;
}

/**
 * Resolve custom SEO title or scalable ecommerce title template for the document <title>.
 *
 * @param string $title Existing pre-filtered title.
 * @return string
 */
function companion_senja_filter_document_title( $title ) {
	if ( companion_senja_has_seo_plugin() || '' !== $title ) {
		return $title;
	}

	$tokens = companion_senja_get_current_template_tokens();

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$custom = trim( (string) get_post_meta( $post->ID, '_companion_senja_title', true ) );
			if ( '' !== $custom ) {
				return companion_senja_render_template( $custom, $tokens );
			}
			$tpl_key = ( 'product' === $post->post_type ) ? 'product_title_template' : 'post_title_template';
			$tpl     = trim( (string) companion_senja_get_setting( $tpl_key, '' ) );
			if ( '' !== $tpl && ! is_front_page() ) {
				return companion_senja_render_template( $tpl, $tokens );
			}
		}
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$shop_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		$custom  = $shop_id > 0 ? trim( (string) get_post_meta( $shop_id, '_companion_senja_title', true ) ) : '';
		if ( '' !== $custom ) {
			return companion_senja_render_template( $custom, $tokens );
		}
		$tpl = trim( (string) companion_senja_get_setting( 'shop_title_template', '' ) );
		if ( '' !== $tpl ) {
			return companion_senja_render_template( $tpl, $tokens );
		}
	} elseif ( is_tax( companion_senja_get_supported_taxonomies() ) ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$custom = trim( (string) get_term_meta( $term->term_id, '_companion_senja_title', true ) );
			if ( '' !== $custom ) {
				return companion_senja_render_template( $custom, $tokens );
			}
			$tpl = trim( (string) companion_senja_get_setting( 'category_title_template', '' ) );
			if ( '' !== $tpl ) {
				return companion_senja_render_template( $tpl, $tokens );
			}
		}
	}

	return $title;
}
add_filter( 'pre_get_document_title', 'companion_senja_filter_document_title', 20 );

/**
 * Build a concise, plain-text meta description (up to 160 characters) for the current view.
 *
 * @return string
 */
function companion_senja_get_meta_description() {
	$description = '';
	$tokens      = companion_senja_get_current_template_tokens();

	if ( is_front_page() ) {
		$front_id = (int) get_option( 'page_on_front' );
		if ( $front_id > 0 ) {
			$custom = trim( (string) get_post_meta( $front_id, '_companion_senja_description', true ) );
			if ( '' !== $custom ) {
				$description = companion_senja_render_template( $custom, $tokens );
			}
		}
		if ( '' === $description ) {
			$hero_sub    = (string) companion_senja_get_theme_option( 'senja_hero_subtitle', '' );
			$description = '' !== $hero_sub ? $hero_sub : get_bloginfo( 'description', 'display' );
		}
		if ( '' === $description ) {
			$description = __( 'Shop quality products online with transparent pricing, fast shipping, and easy returns.', 'companion-for-senja-store' );
		}
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$shop_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		$custom  = $shop_id > 0 ? trim( (string) get_post_meta( $shop_id, '_companion_senja_description', true ) ) : '';
		if ( '' !== $custom ) {
			$description = companion_senja_render_template( $custom, $tokens );
		} else {
			$shop_tpl    = trim( (string) companion_senja_get_setting( 'shop_meta_template', '' ) );
			$description = '' !== $shop_tpl ? companion_senja_render_template( $shop_tpl, $tokens ) : $tokens['excerpt'];
		}
		if ( '' === $description ) {
			$description = get_bloginfo( 'description', 'display' );
		}
	} elseif ( is_home() ) {
		$posts_page_id = (int) get_option( 'page_for_posts' );
		$posts_page    = $posts_page_id > 0 ? get_post( $posts_page_id ) : null;
		if ( $posts_page instanceof WP_Post && ! post_password_required( $posts_page ) ) {
			$custom = trim( (string) get_post_meta( $posts_page_id, '_companion_senja_description', true ) );
			if ( '' !== $custom ) {
				$description = companion_senja_render_template( $custom, $tokens );
			} elseif ( has_excerpt( $posts_page ) ) {
				$description = get_the_excerpt( $posts_page );
			} else {
				$description = get_bloginfo( 'description', 'display' );
			}
		} else {
			$description = get_bloginfo( 'description', 'display' );
		}
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			if ( post_password_required( $post ) ) {
				return '';
			}
			$custom = trim( (string) get_post_meta( $post->ID, '_companion_senja_description', true ) );
			if ( '' !== $custom ) {
				$description = companion_senja_render_template( $custom, $tokens );
			} else {
				$tpl_key = ( 'product' === $post->post_type ) ? 'product_meta_template' : 'post_meta_template';
				$tpl     = trim( (string) companion_senja_get_setting( $tpl_key, '' ) );
				if ( '' !== $tpl ) {
					$description = companion_senja_render_template( $tpl, $tokens );
				}
				if ( '' === $description ) {
					$description = has_excerpt( $post ) ? get_the_excerpt( $post ) : strip_shortcodes( $post->post_content );
				}
			}
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$custom = trim( (string) get_term_meta( $term->term_id, '_companion_senja_description', true ) );
			if ( '' !== $custom ) {
				$description = companion_senja_render_template( $custom, $tokens );
			} elseif ( is_tax( companion_senja_get_supported_taxonomies() ) ) {
				$cat_tpl = trim( (string) companion_senja_get_setting( 'category_meta_template', '' ) );
				if ( '' !== $cat_tpl ) {
					$description = companion_senja_render_template( $cat_tpl, $tokens );
				}
			}
		}
		if ( '' === $description ) {
			$term_desc   = term_description();
			$description = $term_desc ? $term_desc : sprintf(
				/* translators: 1: archive term name, 2: site name. */
				__( 'Browse %1$s at %2$s.', 'companion-for-senja-store' ),
				single_term_title( '', false ),
				get_bloginfo( 'name' )
			);
		}
	} elseif ( is_search() ) {
		$description = sprintf(
			/* translators: 1: search query, 2: site name. */
			__( 'Search results for "%1$s" on %2$s.', 'companion-for-senja-store' ),
			get_search_query( false ),
			get_bloginfo( 'name' )
		);
	} elseif ( is_archive() ) {
		$description = get_the_archive_title() . ' - ' . get_bloginfo( 'name' );
	} else {
		$description = get_bloginfo( 'description', 'display' );
	}

	$description = companion_senja_clean_plain_text( $description );
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $description, 'UTF-8' ) > 160 ) {
		$description = rtrim( mb_substr( $description, 0, 157, 'UTF-8' ) ) . '...';
	} elseif ( strlen( $description ) > 160 ) {
		$description = rtrim( substr( $description, 0, 157 ) ) . '...';
	}

	return $description;
}

/**
 * Apply per-post custom canonical URL on singular views via WordPress core's filter.
 *
 * @param string  $canonical_url Default core canonical URL.
 * @param WP_Post $post          Current post object.
 * @return string
 */
function companion_senja_filter_singular_canonical( $canonical_url, $post ) {
	if ( companion_senja_has_seo_plugin() || ! $post instanceof WP_Post ) {
		return $canonical_url;
	}
	$custom = trim( (string) get_post_meta( $post->ID, '_companion_senja_canonical', true ) );
	if ( '' !== $custom ) {
		return $custom;
	}
	return $canonical_url;
}
add_filter( 'get_canonical_url', 'companion_senja_filter_singular_canonical', 20, 2 );

/**
 * Determine the clean canonical URL for the current request (including non-singular,
 * paginated, shop, and filtered/faceted category views).
 *
 * @return string
 */
function companion_senja_get_current_canonical_url() {
	if ( is_singular() ) {
		return (string) wp_get_canonical_url();
	}

	if ( is_front_page() ) {
		$url = home_url( '/' );
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$shop_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
		$custom  = $shop_id > 0 ? trim( (string) get_post_meta( $shop_id, '_companion_senja_canonical', true ) ) : '';
		if ( '' !== $custom ) {
			return $custom;
		}
		$url = $shop_id > 0 ? (string) get_permalink( $shop_id ) : (string) get_post_type_archive_link( 'product' );
	} elseif ( is_home() ) {
		$posts_page = (int) get_option( 'page_for_posts' );
		$url        = $posts_page ? (string) get_permalink( $posts_page ) : home_url( '/' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$custom = trim( (string) get_term_meta( $term->term_id, '_companion_senja_canonical', true ) );
			if ( '' !== $custom ) {
				return $custom;
			}
			$link = get_term_link( $term );
			$url  = is_wp_error( $link ) ? '' : (string) $link;
		} else {
			$url = '';
		}
	} elseif ( is_author() ) {
		$url = get_author_posts_url( (int) get_queried_object_id() );
	} elseif ( is_post_type_archive() ) {
		$post_type = get_query_var( 'post_type' );
		if ( is_array( $post_type ) ) {
			$post_type = reset( $post_type );
		}
		$url = is_string( $post_type ) && '' !== $post_type ? (string) get_post_type_archive_link( $post_type ) : '';
	} elseif ( is_year() || is_month() || is_day() ) {
		$m        = preg_replace( '/[^0-9]/', '', (string) get_query_var( 'm' ) );
		$year     = (int) get_query_var( 'year' );
		$monthnum = (int) get_query_var( 'monthnum' );
		$day      = (int) get_query_var( 'day' );
		if ( ! $year && strlen( $m ) >= 4 ) {
			$year = (int) substr( $m, 0, 4 );
		}
		if ( ! $monthnum && strlen( $m ) >= 6 ) {
			$monthnum = (int) substr( $m, 4, 2 );
		}
		if ( ! $day && strlen( $m ) >= 8 ) {
			$day = (int) substr( $m, 6, 2 );
		}
		if ( is_day() && $year && $monthnum && $day ) {
			$url = get_day_link( $year, $monthnum, $day );
		} elseif ( is_month() && $year && $monthnum ) {
			$url = get_month_link( $year, $monthnum );
		} elseif ( $year ) {
			$url = get_year_link( $year );
		} else {
			$url = '';
		}
	} else {
		$url = '';
	}

	if ( '' === $url ) {
		return '';
	}

	// On clean paginated listings (not faceted/filtered), emit self-referencing paginated canonical.
	$is_faceted = function_exists( 'companion_senja_is_faceted_request' ) && companion_senja_is_faceted_request();
	$paged      = max( 1, (int) get_query_var( 'paged' ) );
	if ( $paged > 1 && ! is_front_page() && ! $is_faceted ) {
		if ( get_option( 'permalink_structure' ) && false === strpos( $url, '?' ) ) {
			$url = user_trailingslashit( trailingslashit( $url ) . 'page/' . $paged );
		} else {
			$url = add_query_arg( 'paged', $paged, $url );
		}
	}

	return (string) $url;
}

/**
 * Output meta description, clean non-singular canonical URL, and Open Graph / Twitter tags.
 */
function companion_senja_output_seo_meta() {
	if ( companion_senja_has_seo_plugin() ) {
		return;
	}

	$description = companion_senja_get_meta_description();
	if ( '' !== $description ) {
		echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	}

	// Emit clean canonical on non-singular views unless omitted to avoid noindex+canonical conflict.
	$omit_canonical = function_exists( 'companion_senja_should_omit_canonical' ) && companion_senja_should_omit_canonical();
	$canonical      = companion_senja_get_current_canonical_url();
	if ( ! is_singular() && ! $omit_canonical && '' !== $canonical ) {
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
	}

	// Open Graph and Twitter Card tags.
	$is_wc_product = function_exists( 'is_product' ) && is_product();
	$og_type       = is_singular( 'post' ) ? 'article' : 'website';
	if ( $is_wc_product ) {
		$og_type = 'product';
	}
	$og_title  = companion_senja_clean_plain_text( wp_get_document_title() );
	$og_url    = '' !== $canonical ? $canonical : home_url( '/' );
	$site_name = companion_senja_clean_plain_text( get_bloginfo( 'name' ) );

	echo '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $og_title ) . '">' . "\n";
	if ( '' !== $description ) {
		echo '<meta property="og:description" content="' . esc_attr( $description ) . '">' . "\n";
	}
	echo '<meta property="og:url" content="' . esc_url( $og_url ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";

	// Product-specific Open Graph price & stock tags for rich ecommerce social previews.
	if ( $is_wc_product && function_exists( 'wc_get_product' ) ) {
		$wc_prod = wc_get_product( get_queried_object_id() );
		if ( is_object( $wc_prod ) ) {
			$price = method_exists( $wc_prod, 'get_price' ) ? (string) $wc_prod->get_price() : '';
			if ( '' !== $price ) {
				$currency = function_exists( 'get_woocommerce_currency' ) ? (string) get_woocommerce_currency() : 'USD';
				echo '<meta property="product:price:amount" content="' . esc_attr( $price ) . '">' . "\n";
				echo '<meta property="product:price:currency" content="' . esc_attr( $currency ) . '">' . "\n";
			}
			$in_stock = method_exists( $wc_prod, 'is_in_stock' ) && $wc_prod->is_in_stock();
			echo '<meta property="product:availability" content="' . esc_attr( $in_stock ? 'instock' : 'oos' ) . '">' . "\n";
		}
	}

	$image_url    = '';
	$image_width  = 0;
	$image_height = 0;
	if ( is_singular() && ! post_password_required() && has_post_thumbnail() ) {
		$img = wp_get_attachment_image_src( get_post_thumbnail_id(), 'large' );
		if ( $img ) {
			$image_url    = $img[0];
			$image_width  = (int) $img[1];
			$image_height = (int) $img[2];
		}
	} elseif ( is_tax( 'product_cat' ) ) {
		$term     = get_queried_object();
		$thumb_id = ( $term instanceof WP_Term ) ? absint( get_term_meta( $term->term_id, 'thumbnail_id', true ) ) : 0;
		$img      = $thumb_id > 0 ? wp_get_attachment_image_src( $thumb_id, 'large' ) : false;
		if ( $img ) {
			$image_url    = $img[0];
			$image_width  = (int) $img[1];
			$image_height = (int) $img[2];
		}
	}
	if ( '' === $image_url && has_custom_logo() ) {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		$img     = $logo_id ? wp_get_attachment_image_src( $logo_id, 'full' ) : false;
		if ( $img ) {
			$image_url    = $img[0];
			$image_width  = (int) $img[1];
			$image_height = (int) $img[2];
		}
	}

	if ( '' !== $image_url ) {
		echo '<meta property="og:image" content="' . esc_url( $image_url ) . '">' . "\n";
		if ( $image_width > 0 && $image_height > 0 ) {
			echo '<meta property="og:image:width" content="' . esc_attr( (string) $image_width ) . '">' . "\n";
			echo '<meta property="og:image:height" content="' . esc_attr( (string) $image_height ) . '">' . "\n";
		}
	}

	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $og_title ) . '">' . "\n";
	if ( '' !== $description ) {
		echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '">' . "\n";
	}
	if ( '' !== $image_url ) {
		echo '<meta name="twitter:image" content="' . esc_url( $image_url ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'companion_senja_output_seo_meta', 5 );

/**
 * Retrieve cleaned breadcrumb items for BreadcrumbList JSON-LD.
 *
 * @return array List of arrays with 'name' and 'url' keys.
 */
function companion_senja_get_breadcrumb_items() {
	if ( function_exists( 'senja_store_get_breadcrumb_items' ) ) {
		$items   = senja_store_get_breadcrumb_items();
		$cleaned = array();
		foreach ( $items as $item ) {
			$url = ! empty( $item['url'] ) ? (string) $item['url'] : '';
			if ( '' === $url && is_archive() && ! is_search() ) {
				$url = companion_senja_get_current_canonical_url();
			}
			$cleaned[] = array(
				'name' => companion_senja_clean_plain_text( isset( $item['name'] ) ? $item['name'] : '' ),
				'url'  => $url,
			);
		}
		return $cleaned;
	}

	if ( is_front_page() || is_404() ) {
		return array();
	}

	$items = array(
		array(
			'name' => __( 'Home', 'companion-for-senja-store' ),
			'url'  => home_url( '/' ),
		),
	);

	if ( is_home() ) {
		$posts_page = (int) get_option( 'page_for_posts' );
		$blog_title = $posts_page > 0 ? companion_senja_clean_plain_text( get_the_title( $posts_page ) ) : '';
		$items[]    = array(
			'name' => '' !== $blog_title ? $blog_title : __( 'Blog', 'companion-for-senja-store' ),
			'url'  => $posts_page > 0 ? (string) get_permalink( $posts_page ) : home_url( '/' ),
		);
	} elseif ( is_singular( 'post' ) ) {
		$post_id    = (int) get_queried_object_id();
		$posts_page = (int) get_option( 'page_for_posts' );
		if ( $posts_page > 0 ) {
			$items[] = array(
				'name' => companion_senja_clean_plain_text( get_the_title( $posts_page ) ),
				'url'  => (string) get_permalink( $posts_page ),
			);
		}
		$cats = get_the_category( $post_id );
		if ( ! empty( $cats ) ) {
			$cat_link = get_category_link( $cats[0]->term_id );
			if ( ! is_wp_error( $cat_link ) ) {
				$items[] = array(
					'name' => companion_senja_clean_plain_text( $cats[0]->name ),
					'url'  => (string) $cat_link,
				);
			}
		}
		$items[] = array(
			'name' => companion_senja_clean_plain_text( get_the_title( $post_id ) ),
			'url'  => (string) get_permalink( $post_id ),
		);
	} elseif ( is_page() ) {
		$page_id   = (int) get_queried_object_id();
		$ancestors = array_reverse( get_post_ancestors( $page_id ) );
		foreach ( $ancestors as $ancestor_id ) {
			$items[] = array(
				'name' => companion_senja_clean_plain_text( get_the_title( $ancestor_id ) ),
				'url'  => (string) get_permalink( $ancestor_id ),
			);
		}
		$items[] = array(
			'name' => companion_senja_clean_plain_text( get_the_title( $page_id ) ),
			'url'  => (string) get_permalink( $page_id ),
		);
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$link    = get_term_link( $term );
			$items[] = array(
				'name' => companion_senja_clean_plain_text( $term->name ),
				'url'  => is_wp_error( $link ) ? '' : (string) $link,
			);
		}
	} elseif ( is_search() ) {
		$items[] = array(
			'name' => sprintf(
				/* translators: %s: search query. */
				__( 'Search: %s', 'companion-for-senja-store' ),
				companion_senja_clean_plain_text( get_search_query( false ) )
			),
			'url'  => '',
		);
	} elseif ( is_archive() ) {
		$items[] = array(
			'name' => companion_senja_clean_plain_text( get_the_archive_title() ),
			'url'  => companion_senja_get_current_canonical_url(),
		);
	}

	return $items;
}

/**
 * Build an ItemList JSON-LD entity from the currently queried WooCommerce archive products.
 *
 * Uses ListItem with URL and name only (never places Product + AggregateRating directly
 * on category pages, complying with Google Search Central technical guidelines).
 *
 * @return array|null
 */
function companion_senja_build_archive_item_list() {
	global $wp_query;
	if ( ! $wp_query instanceof WP_Query || empty( $wp_query->posts ) ) {
		return null;
	}

	$elements = array();
	$position = 1;
	foreach ( array_slice( $wp_query->posts, 0, 24 ) as $item_post ) {
		if ( ! $item_post instanceof WP_Post || 'product' !== $item_post->post_type ) {
			continue;
		}
		$elements[] = array(
			'@type'    => 'ListItem',
			'position' => $position,
			'name'     => companion_senja_clean_plain_text( get_the_title( $item_post ) ),
			'url'      => (string) get_permalink( $item_post ),
		);
		++$position;
	}

	if ( empty( $elements ) ) {
		return null;
	}

	return array(
		'@type'           => 'ItemList',
		'numberOfItems'   => count( $elements ),
		'itemListElement' => $elements,
	);
}

/**
 * Output Schema.org JSON-LD @graph matched precisely to the current ecommerce or editorial page.
 */
function companion_senja_output_json_ld() {
	if ( companion_senja_has_seo_plugin() ) {
		return;
	}

	$home_url  = trailingslashit( home_url( '/' ) );
	$site_name = companion_senja_clean_plain_text( get_bloginfo( 'name' ) );
	$site_desc = companion_senja_clean_plain_text( get_bloginfo( 'description', 'display' ) );
	$org_id    = $home_url . '#organization';
	$site_id   = $home_url . '#website';

	$org_schema = array(
		'@type' => class_exists( 'WooCommerce' ) ? 'OnlineStore' : 'Organization',
		'@id'   => $org_id,
		'name'  => $site_name,
		'url'   => $home_url,
	);
	if ( '' !== $site_desc ) {
		$org_schema['description'] = $site_desc;
	}
	if ( has_custom_logo() ) {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		$logo    = $logo_id ? wp_get_attachment_image_src( $logo_id, 'full' ) : false;
		if ( $logo ) {
			$org_schema['logo'] = array(
				'@type'  => 'ImageObject',
				'url'    => $logo[0],
				'width'  => (int) $logo[1],
				'height' => (int) $logo[2],
			);
		}
	}

	// Nest store-level MerchantReturnPolicy under OnlineStore/Organization per Google Search Central.
	if ( function_exists( 'companion_senja_build_return_policy_schema' ) ) {
		$store_return_policy = companion_senja_build_return_policy_schema();
		if ( is_array( $store_return_policy ) ) {
			$org_schema['hasMerchantReturnPolicy'] = $store_return_policy;
		}
	}

	$website_schema = array(
		'@type'           => 'WebSite',
		'@id'             => $site_id,
		'url'             => $home_url,
		'name'            => $site_name,
		'inLanguage'      => get_bloginfo( 'language' ),
		'publisher'       => array( '@id' => $org_id ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => array(
				'@type'       => 'EntryPoint',
				'urlTemplate' => $home_url . '?s={search_term_string}',
			),
			'query-input' => 'required name=search_term_string',
		),
	);

	$graph = array( $org_schema, $website_schema );

	// BreadcrumbList matching visible breadcrumbs (skip on WooCommerce views which emit their own).
	$is_wc_view  = function_exists( 'is_woocommerce' ) && is_woocommerce();
	$breadcrumbs = ( ! $is_wc_view && ! is_404() ) ? companion_senja_get_breadcrumb_items() : array();
	if ( count( $breadcrumbs ) >= 2 ) {
		$list_elements = array();
		foreach ( $breadcrumbs as $pos => $crumb ) {
			$entry = array(
				'@type'    => 'ListItem',
				'position' => $pos + 1,
				'name'     => $crumb['name'],
			);
			if ( ! empty( $crumb['url'] ) ) {
				$entry['item'] = $crumb['url'];
			}
			$list_elements[] = $entry;
		}
		$breadcrumb_schema = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $list_elements,
		);
		$canonical_base    = companion_senja_get_current_canonical_url();
		if ( '' === $canonical_base && is_search() ) {
			$canonical_base = get_search_link();
		}
		if ( '' !== $canonical_base ) {
			$breadcrumb_schema['@id'] = $canonical_base . '#breadcrumb';
		}
		$graph[] = $breadcrumb_schema;
	}

	// Page-specific primary entity (WooCommerce handles single Product / ProductGroup schema separately).
	if ( is_singular( 'post' ) ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$permalink  = (string) get_permalink( $post );
			$is_private = post_password_required( $post );
			$article    = array(
				'@type'            => 'BlogPosting',
				'@id'              => $permalink . '#article',
				'mainEntityOfPage' => array(
					'@type' => 'WebPage',
					'@id'   => $permalink,
				),
				'headline'         => companion_senja_clean_plain_text( get_the_title( $post ) ),
				'datePublished'    => get_the_date( DATE_W3C, $post ),
				'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
				'inLanguage'       => get_bloginfo( 'language' ),
				'publisher'        => array( '@id' => $org_id ),
			);
			$meta_desc  = companion_senja_get_meta_description();
			if ( '' !== $meta_desc ) {
				$article['description'] = $meta_desc;
			}
			if ( ! $is_private ) {
				$plain_body = companion_senja_clean_plain_text( strip_shortcodes( $post->post_content ) );
				$words      = '' !== $plain_body ? preg_split( '/\s+/u', $plain_body, -1, PREG_SPLIT_NO_EMPTY ) : array();
				if ( is_array( $words ) && count( $words ) > 0 ) {
					$article['wordCount'] = count( $words );
				}
			}
			$author_id   = (int) $post->post_author;
			$author_name = $author_id > 0 ? companion_senja_clean_plain_text( (string) get_the_author_meta( 'display_name', $author_id ) ) : '';
			if ( $author_id > 0 && '' !== $author_name ) {
				$article['author'] = array(
					'@type' => 'Person',
					'name'  => $author_name,
					'url'   => get_author_posts_url( $author_id ),
				);
			}
			$cats = get_the_category( $post->ID );
			if ( ! empty( $cats ) ) {
				$article['articleSection'] = array_map( 'companion_senja_clean_plain_text', wp_list_pluck( $cats, 'name' ) );
			}
			if ( ! $is_private && has_post_thumbnail( $post ) ) {
				$img = wp_get_attachment_image_src( get_post_thumbnail_id( $post ), 'large' );
				if ( $img ) {
					$article['image'] = array(
						'@type'  => 'ImageObject',
						'url'    => $img[0],
						'width'  => (int) $img[1],
						'height' => (int) $img[2],
					);
				}
			}
			$graph[] = $article;
		}
	} elseif ( is_page() && ! is_front_page() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$slug      = $post->post_name;
			$page_type = 'WebPage';
			if ( false !== stripos( $slug, 'about' ) ) {
				$page_type = 'AboutPage';
			} elseif ( false !== stripos( $slug, 'contact' ) ) {
				$page_type = 'ContactPage';
			}
			$page_url    = (string) get_permalink( $post );
			$page_schema = array(
				'@type'      => $page_type,
				'@id'        => $page_url . '#webpage',
				'url'        => $page_url,
				'name'       => companion_senja_clean_plain_text( get_the_title( $post ) ),
				'inLanguage' => get_bloginfo( 'language' ),
				'isPartOf'   => array( '@id' => $site_id ),
			);
			$meta_desc   = companion_senja_get_meta_description();
			if ( '' !== $meta_desc ) {
				$page_schema['description'] = $meta_desc;
			}
			$graph[] = $page_schema;
		}
	} elseif ( is_home() && ! is_front_page() ) {
		$blog_url   = companion_senja_get_current_canonical_url();
		$posts_page = (int) get_option( 'page_for_posts' );
		$blog_name  = $posts_page > 0 ? companion_senja_clean_plain_text( get_the_title( $posts_page ) ) : __( 'Blog', 'companion-for-senja-store' );
		if ( '' !== $blog_url ) {
			$graph[] = array(
				'@type'       => 'CollectionPage',
				'@id'         => $blog_url . '#collection',
				'url'         => $blog_url,
				'name'        => '' !== $blog_name ? $blog_name : __( 'Blog', 'companion-for-senja-store' ),
				'description' => companion_senja_get_meta_description(),
				'inLanguage'  => get_bloginfo( 'language' ),
				'isPartOf'    => array( '@id' => $site_id ),
			);
		}
	} elseif ( is_archive() ) {
		$archive_url = companion_senja_get_current_canonical_url();
		if ( '' !== $archive_url ) {
			$collection = array(
				'@type'       => 'CollectionPage',
				'@id'         => $archive_url . '#collection',
				'url'         => $archive_url,
				'name'        => companion_senja_clean_plain_text( get_the_archive_title() ),
				'description' => companion_senja_get_meta_description(),
				'inLanguage'  => get_bloginfo( 'language' ),
				'isPartOf'    => array( '@id' => $site_id ),
			);
			if ( ( function_exists( 'is_shop' ) && is_shop() ) || is_tax( companion_senja_get_supported_taxonomies() ) ) {
				$item_list = companion_senja_build_archive_item_list();
				if ( is_array( $item_list ) ) {
					$collection['mainEntity'] = $item_list;
				}
			}
			$graph[] = $collection;
		}
	}

	$payload = array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);

	$json = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
	if ( $json ) {
		wp_print_inline_script_tag(
			$json,
			array(
				'type' => 'application/ld+json',
			)
		);
	}
}
add_action( 'wp_head', 'companion_senja_output_json_ld', 6 );
