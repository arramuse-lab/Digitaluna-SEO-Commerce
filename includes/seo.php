<?php
/**
 * Companion for Senja Store: Technical SEO, Open Graph, and Schema.org JSON-LD.
 *
 * Outputs clean JSON-LD matched to page intent (Organization / OnlineStore,
 * WebSite with SearchAction, BlogPosting, WebPage / AboutPage / ContactPage,
 * CollectionPage, BreadcrumbList, and WooCommerce Merchant Listing enhancements)
 * and automatically yields when a dedicated SEO plugin is active.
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
 * Build a concise, plain-text meta description (up to 160 characters) for the current view.
 *
 * @return string
 */
function companion_senja_get_meta_description() {
	$description = '';

	if ( is_front_page() ) {
		$hero_sub    = (string) companion_senja_get_theme_option( 'senja_hero_subtitle', '' );
		$description = '' !== $hero_sub ? $hero_sub : get_bloginfo( 'description', 'display' );
		if ( '' === $description ) {
			$description = __( 'Shop quality products for your home, style and daily life with fast delivery and easy returns.', 'companion-for-senja-store' );
		}
	} elseif ( is_home() ) {
		$posts_page_id = (int) get_option( 'page_for_posts' );
		$posts_page    = $posts_page_id > 0 ? get_post( $posts_page_id ) : null;
		if ( $posts_page instanceof WP_Post && ! post_password_required( $posts_page ) && has_excerpt( $posts_page ) ) {
			$description = get_the_excerpt( $posts_page );
		} else {
			$description = get_bloginfo( 'description', 'display' );
		}
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			if ( post_password_required( $post ) ) {
				return '';
			}
			if ( has_excerpt( $post ) ) {
				$description = get_the_excerpt( $post );
			} else {
				$description = strip_shortcodes( $post->post_content );
			}
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term_desc   = term_description();
		$description = $term_desc ? $term_desc : sprintf(
			/* translators: 1: archive term name, 2: site name. */
			__( 'Browse %1$s at %2$s.', 'companion-for-senja-store' ),
			single_term_title( '', false ),
			get_bloginfo( 'name' )
		);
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
	if ( function_exists( 'mb_strlen' ) && mb_strlen( $description ) > 160 ) {
		$description = rtrim( mb_substr( $description, 0, 157 ) ) . '...';
	} elseif ( strlen( $description ) > 160 ) {
		$description = rtrim( substr( $description, 0, 157 ) ) . '...';
	}

	return $description;
}

/**
 * Determine the canonical URL for the current request (including non-singular views).
 *
 * @return string
 */
function companion_senja_get_current_canonical_url() {
	if ( is_singular() ) {
		return (string) wp_get_canonical_url();
	}

	if ( is_front_page() ) {
		$url = home_url( '/' );
	} elseif ( is_home() ) {
		$posts_page = (int) get_option( 'page_for_posts' );
		$url        = $posts_page ? (string) get_permalink( $posts_page ) : home_url( '/' );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		$link = $term ? get_term_link( $term ) : '';
		$url  = is_wp_error( $link ) ? '' : (string) $link;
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

	$paged = max( 1, (int) get_query_var( 'paged' ) );
	if ( $paged > 1 && ! is_front_page() ) {
		if ( get_option( 'permalink_structure' ) && false === strpos( $url, '?' ) ) {
			$url = user_trailingslashit( trailingslashit( $url ) . 'page/' . $paged );
		} else {
			$url = add_query_arg( 'paged', $paged, $url );
		}
	}

	return (string) $url;
}

/**
 * Add noindex, follow to WordPress core's single robots meta tag on search and 404 views.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function companion_senja_filter_robots( $robots ) {
	if ( companion_senja_has_seo_plugin() ) {
		return $robots;
	}
	if ( is_search() || is_404() ) {
		$robots['noindex'] = true;
		if ( empty( $robots['nofollow'] ) ) {
			$robots['follow'] = true;
		}
	}
	return $robots;
}
add_filter( 'wp_robots', 'companion_senja_filter_robots' );

/**
 * Output meta description, non-singular canonical URL, and Open Graph / Twitter tags.
 */
function companion_senja_output_seo_meta() {
	if ( companion_senja_has_seo_plugin() ) {
		return;
	}

	$description = companion_senja_get_meta_description();
	if ( '' !== $description ) {
		echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
	}

	// WordPress core prints rel="canonical" on singular pages; cover archives and front page too.
	$canonical = companion_senja_get_current_canonical_url();
	if ( ! is_singular() && '' !== $canonical ) {
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
	}

	// Open Graph and Twitter Card tags.
	$og_type = is_singular( 'post' ) ? 'article' : 'website';
	if ( function_exists( 'is_product' ) && is_product() ) {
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
	} elseif ( has_custom_logo() ) {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		$img     = $logo_id ? wp_get_attachment_image_src( $logo_id, 'full' ) : false;
		if ( $img ) {
			$image_url    = $img[0];
			$image_width  = (int) $img[1];
			$image_height = (int) $img[2];
		}
	} elseif ( function_exists( 'senja_store_get_option' ) && file_exists( get_template_directory() . '/assets/images/placeholder.jpg' ) ) {
		$image_url    = get_template_directory_uri() . '/assets/images/placeholder.jpg';
		$image_width  = 800;
		$image_height = 600;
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
 * Delegates to the Senja Store theme's breadcrumb builder when available so
 * structured data stays in lockstep with visible breadcrumbs.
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
 * Output Schema.org JSON-LD graph matched precisely to the current page type.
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

	// BreadcrumbList matching visible breadcrumbs (skip on WooCommerce views which output their own).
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

	// Page-specific primary entity (avoid duplicating WooCommerce's native Product schema).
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
			$graph[] = array(
				'@type'       => 'CollectionPage',
				'@id'         => $archive_url . '#collection',
				'url'         => $archive_url,
				'name'        => companion_senja_clean_plain_text( get_the_archive_title() ),
				'description' => companion_senja_get_meta_description(),
				'inLanguage'  => get_bloginfo( 'language' ),
				'isPartOf'    => array( '@id' => $site_id ),
			);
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

/**
 * Enrich WooCommerce native Product Merchant Listing schema with return policy
 * and itemCondition matching visible storefront trust bar details.
 *
 * @param array      $markup  Existing WooCommerce product schema.
 * @param WC_Product $product Product object.
 * @return array
 */
function companion_senja_enrich_wc_product_schema( $markup, $product ) {
	if ( empty( $markup['brand'] ) ) {
		$markup['brand'] = array(
			'@type' => 'Brand',
			'name'  => companion_senja_clean_plain_text( get_bloginfo( 'name' ) ),
		);
	}

	$is_virtual = ( is_object( $product ) && method_exists( $product, 'is_virtual' ) && $product->is_virtual() );

	if ( ! $is_virtual && ! empty( $markup['offers'] ) && is_array( $markup['offers'] ) ) {
		$country       = ( function_exists( 'WC' ) && WC()->countries ) ? (string) WC()->countries->get_base_country() : '';
		$return_policy = ( '' !== $country && companion_senja_get_theme_option( 'senja_show_trust', true ) )
			? array(
				'@type'                => 'MerchantReturnPolicy',
				'applicableCountry'    => $country,
				'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
				'merchantReturnDays'   => 30,
				'returnMethod'         => 'https://schema.org/ReturnByMail',
				'returnFees'           => 'https://schema.org/FreeReturn',
			)
			: null;

		$apply_offer_enrichment = function ( &$offer ) use ( $return_policy ) {
			if ( is_array( $offer ) && isset( $offer['@type'] ) ) {
				if ( empty( $offer['itemCondition'] ) ) {
					$offer['itemCondition'] = 'https://schema.org/NewCondition';
				}
				if ( null !== $return_policy && empty( $offer['hasMerchantReturnPolicy'] ) ) {
					$offer['hasMerchantReturnPolicy'] = $return_policy;
				}
			}
		};

		if ( isset( $markup['offers']['@type'] ) ) {
			$apply_offer_enrichment( $markup['offers'] );
		} else {
			foreach ( $markup['offers'] as $idx => $offer ) {
				$apply_offer_enrichment( $markup['offers'][ $idx ] );
			}
		}
	}

	return $markup;
}
add_filter( 'woocommerce_structured_data_product', 'companion_senja_enrich_wc_product_schema', 10, 2 );
