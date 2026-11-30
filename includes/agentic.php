<?php
/**
 * Senja Store Companion: Chrome Lighthouse Agentic Browsing & WebMCP.
 *
 * Implements:
 * - Dynamic /llms.txt Markdown site summary (llmstxt.org v2 specification)
 * - Dynamic /.well-known/ard.json Agentic Resource Discovery manifest (ARD v0.91)
 * - <link rel="ard"> discovery tag
 * - Declarative WebMCP attributes on the primary search form and comment form
 * - Progressive-enhancement Imperative WebMCP get_page_summary browser tool
 *
 * @package Senja_Store_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Output ARD manifest discovery link in the document head.
 */
function senja_companion_ard_head_link() {
	echo '<link rel="ard" href="' . esc_url( home_url( '/.well-known/ard.json' ) ) . '">' . "\n";
}
add_action( 'wp_head', 'senja_companion_ard_head_link', 4 );

/**
 * Enqueue the progressive-enhancement Imperative WebMCP script.
 */
function senja_companion_enqueue_webmcp_script() {
	wp_enqueue_script(
		'senja-companion-webmcp',
		SENJA_COMPANION_URL . 'assets/js/webmcp.js',
		array(),
		SENJA_COMPANION_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'senja_companion_enqueue_webmcp_script' );

/**
 * Escape Markdown link label brackets so titles cannot break Markdown links.
 *
 * @param string $label Link label.
 * @return string
 */
function senja_companion_escape_md_label( $label ) {
	return str_replace( array( '[', ']' ), array( '\[', '\]' ), senja_companion_clean_plain_text( $label ) );
}

/**
 * Resolve a request URI relative to the WordPress home URL path prefix.
 *
 * @param string $request_uri Raw request URI.
 * @return string|null Relative path starting with '/', or null if outside home prefix.
 */
function senja_companion_resolve_relative_path( $request_uri ) {
	$path        = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
	$home_path   = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$home_prefix = rtrim( $home_path, '/' );

	if ( '' !== $home_prefix ) {
		if ( $path !== $home_prefix && 0 !== strpos( $path, $home_prefix . '/' ) ) {
			return null;
		}
		$rel_path = substr( $path, strlen( $home_prefix ) );
	} else {
		$rel_path = $path;
	}

	return '/' . ltrim( (string) $rel_path, '/' );
}

/**
 * Serve dynamic /llms.txt and /.well-known/ard.json endpoints cleanly.
 */
function senja_companion_serve_agentic_endpoints() {
	if ( is_admin() || ! isset( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
	$rel_path    = senja_companion_resolve_relative_path( $request_uri );
	if ( null === $rel_path ) {
		return;
	}

	if ( '/llms.txt' === $rel_path ) {
		senja_companion_output_llms_txt();
		exit;
	}

	if ( '/.well-known/ard.json' === $rel_path ) {
		senja_companion_output_ard_json();
		exit;
	}
}
add_action( 'parse_request', 'senja_companion_serve_agentic_endpoints', 1 );

/**
 * Render a spec-compliant /llms.txt Markdown summary for AI agents.
 */
function senja_companion_output_llms_txt() {
	$cached = get_transient( 'senja_companion_llms_txt' );
	if ( false === $cached ) {
		$site_name = senja_companion_clean_plain_text( get_bloginfo( 'name' ) );
		$site_desc = senja_companion_clean_plain_text( get_bloginfo( 'description', 'display' ) );
		if ( '' === $site_desc ) {
			$site_desc = __( 'Clean WooCommerce storefront and editorial site powered by Senja Store.', 'senja-store-companion' );
		}

		$lines   = array();
		$lines[] = '# ' . $site_name;
		$lines[] = '';
		$lines[] = '> ' . $site_desc;
		$lines[] = '';
		$lines[] = '## Key Pages';
		$lines[] = '';
		$lines[] = '- [Home](' . home_url( '/' ) . '): Storefront homepage with featured products, promotions, trust guarantees, and recent articles.';

		$pages = get_pages(
			array(
				'sort_column' => 'menu_order,post_title',
				'number'      => 10,
			)
		);
		foreach ( $pages as $page ) {
			if ( ! empty( $page->post_password ) ) {
				continue;
			}
			$excerpt = has_excerpt( $page )
				? senja_companion_clean_plain_text( get_the_excerpt( $page ) )
				: wp_trim_words( senja_companion_clean_plain_text( strip_shortcodes( $page->post_content ) ), 18 );
			$suffix  = '' !== $excerpt ? ': ' . $excerpt : '';
			$lines[] = '- [' . senja_companion_escape_md_label( $page->post_title ) . '](' . get_permalink( $page ) . ')' . $suffix;
		}

		if ( class_exists( 'WooCommerce' ) ) {
			$lines[] = '';
			$lines[] = '## Storefront';
			$lines[] = '';
			if ( function_exists( 'wc_get_page_permalink' ) ) {
				$shop_url = wc_get_page_permalink( 'shop' );
				if ( $shop_url ) {
					$lines[] = '- [Shop Catalog](' . $shop_url . '): Browse all available products.';
				}
				$cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '';
				if ( $cart_url ) {
					$lines[] = '- [Shopping Cart](' . $cart_url . '): Review cart items and proceed to checkout.';
				}
			}
			$cats = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => false,
					'number'     => 10,
				)
			);
			if ( ! is_wp_error( $cats ) && ! empty( $cats ) ) {
				foreach ( $cats as $cat ) {
					$link = get_term_link( $cat );
					if ( ! is_wp_error( $link ) ) {
						$cat_name = senja_companion_clean_plain_text( $cat->name );
						$lines[]  = '- [Category: ' . senja_companion_escape_md_label( $cat_name ) . '](' . $link . '): Products in the ' . $cat_name . ' category.';
					}
				}
			}
		}

		$recent_posts = get_posts(
			array(
				'numberposts'  => 10,
				'post_status'  => 'publish',
				'post_type'    => 'post',
				'has_password' => false,
			)
		);
		if ( ! empty( $recent_posts ) ) {
			$lines[] = '';
			$lines[] = '## Latest Articles';
			$lines[] = '';
			foreach ( $recent_posts as $post ) {
				$summary = has_excerpt( $post )
					? senja_companion_clean_plain_text( get_the_excerpt( $post ) )
					: wp_trim_words( senja_companion_clean_plain_text( strip_shortcodes( $post->post_content ) ), 20 );
				$suffix  = '' !== $summary ? ': ' . $summary : '';
				$lines[] = '- [' . senja_companion_escape_md_label( $post->post_title ) . '](' . get_permalink( $post ) . ')' . $suffix;
			}
		}

		$lines[] = '';
		$lines[] = '## Search and Agent Tools';
		$lines[] = '';
		$lines[] = '- Search URL: ' . home_url( '/?s={query}' );
		$lines[] = '- Declarative WebMCP Tools: `search_store` (search products and articles), `submit_comment` (comment on single posts).';
		$lines[] = '- ARD Manifest: ' . home_url( '/.well-known/ard.json' );
		$lines[] = '';

		$cached = implode( "\n", $lines );
		set_transient( 'senja_companion_llms_txt', $cached, HOUR_IN_SECONDS );
	}

	status_header( 200 );
	header( 'Content-Type: text/markdown; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'X-Robots-Tag: noindex' );
	echo $cached; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Render an ARD v0.91 compliant /.well-known/ard.json manifest.
 */
function senja_companion_output_ard_json() {
	$host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
	if ( '' === $host || false === strpos( $host, '.' ) ) {
		$host = 'localhost.localdomain';
	}

	$site_name = senja_companion_clean_plain_text( get_bloginfo( 'name' ) );
	$site_desc = senja_companion_clean_plain_text( get_bloginfo( 'description', 'display' ) );
	if ( '' === $site_desc ) {
		$site_desc = __( 'Online storefront and editorial site built with Senja Store.', 'senja-store-companion' );
	}

	$manifest = array(
		'entries' => array(
			array(
				'identifier'            => 'urn:air:' . $host . ':store:webmcp-tools',
				'displayName'           => $site_name . ' WebMCP Storefront Tools',
				'description'           => $site_desc . ' Exposes declarative and imperative WebMCP browser tools for product search, page summaries, and comments.',
				'type'                  => 'application/agent-card+json',
				'data'                  => array(
					'name'      => $site_name,
					'url'       => home_url( '/' ),
					'llmsTxt'   => home_url( '/llms.txt' ),
					'searchUrl' => home_url( '/?s={query}' ),
					'tools'     => array( 'search_store', 'get_page_summary', 'submit_comment' ),
				),
				'representativeQueries' => array(
					'Search products in ' . $site_name,
					'Browse featured products and categories on ' . $site_name,
					'Read latest articles and product guides from ' . $site_name,
				),
			),
		),
	);

	status_header( 200 );
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'Access-Control-Allow-Origin: *' );
	echo wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Invalidate cached /llms.txt whenever content, taxonomy, or site settings change.
 */
function senja_companion_flush_llms_cache() {
	delete_transient( 'senja_companion_llms_txt' );
}
add_action( 'save_post', 'senja_companion_flush_llms_cache' );
add_action( 'deleted_post', 'senja_companion_flush_llms_cache' );
add_action( 'trashed_post', 'senja_companion_flush_llms_cache' );
add_action( 'untrashed_post', 'senja_companion_flush_llms_cache' );
add_action( 'customize_save_after', 'senja_companion_flush_llms_cache' );
add_action( 'update_option_blogname', 'senja_companion_flush_llms_cache' );
add_action( 'update_option_blogdescription', 'senja_companion_flush_llms_cache' );
add_action( 'created_product_cat', 'senja_companion_flush_llms_cache' );
add_action( 'edited_product_cat', 'senja_companion_flush_llms_cache' );
add_action( 'delete_product_cat', 'senja_companion_flush_llms_cache' );

/**
 * Annotate the first rendered search form on a page with Declarative WebMCP attributes.
 *
 * Ensures toolname="search_store" is emitted at most once per document to avoid
 * duplicate WebMCP tool registrations when multiple search forms appear on a page.
 *
 * @param string $form Rendered search form HTML.
 * @return string
 */
function senja_companion_webmcp_search_form( $form ) {
	static $rendered_count = 0;

	if ( ! is_string( $form ) || '' === $form ) {
		return $form;
	}
	if ( $rendered_count > 0 || false !== stripos( $form, 'toolname=' ) ) {
		++$rendered_count;
		return $form;
	}

	++$rendered_count;

	$form_attrs = sprintf(
		' toolname="search_store" tooldescription="%s" toolautosubmit',
		esc_attr__( 'Search products and articles across the store by keyword', 'senja-store-companion' )
	);
	$updated    = preg_replace_callback(
		'/(<form\b[^>]*)(>)/i',
		function ( $matches ) use ( $form_attrs ) {
			return $matches[1] . $form_attrs . $matches[2];
		},
		$form,
		1
	);
	if ( is_string( $updated ) ) {
		$form = $updated;
	}

	$input_attrs = sprintf(
		' toolparamtitle="query" toolparamdescription="%s"',
		esc_attr__( 'Keyword or product name to search for', 'senja-store-companion' )
	);
	$updated     = preg_replace_callback(
		'/(<input\b[^>]*\bname=(["\'])s\2[^>]*)(\/?>)/i',
		function ( $matches ) use ( $input_attrs ) {
			if ( false !== stripos( $matches[1], 'toolparamtitle=' ) ) {
				return $matches[0];
			}
			return $matches[1] . $input_attrs . $matches[3];
		},
		$form,
		1
	);
	if ( is_string( $updated ) ) {
		$form = $updated;
	}

	return $form;
}
add_filter( 'get_search_form', 'senja_companion_webmcp_search_form', 20 );

/**
 * Add Declarative WebMCP toolparamdescription metadata to WordPress comment form inputs.
 *
 * @param array $defaults Default comment form arguments.
 * @return array
 */
function senja_companion_webmcp_comment_form_defaults( $defaults ) {
	if ( isset( $defaults['comment_field'] ) ) {
		$defaults['comment_field'] = str_replace(
			'<textarea ',
			'<textarea toolparamdescription="' . esc_attr__( 'The text of your comment on this post', 'senja-store-companion' ) . '" ',
			$defaults['comment_field']
		);
	}
	if ( ! empty( $defaults['fields'] ) && is_array( $defaults['fields'] ) ) {
		if ( isset( $defaults['fields']['author'] ) ) {
			$defaults['fields']['author'] = str_replace(
				'<input ',
				'<input toolparamdescription="' . esc_attr__( 'Your display name for the comment', 'senja-store-companion' ) . '" ',
				$defaults['fields']['author']
			);
		}
		if ( isset( $defaults['fields']['email'] ) ) {
			$defaults['fields']['email'] = str_replace(
				'<input ',
				'<input toolparamdescription="' . esc_attr__( 'Your email address (not published)', 'senja-store-companion' ) . '" ',
				$defaults['fields']['email']
			);
		}
	}
	return $defaults;
}
add_filter( 'comment_form_defaults', 'senja_companion_webmcp_comment_form_defaults' );

/**
 * Track whether the plugin started an output buffer for the comment form.
 *
 * @param bool|null $state Optional new state.
 * @return bool
 */
function senja_companion_comment_form_buffer_state( $state = null ) {
	static $buffering = false;
	if ( null !== $state ) {
		$buffering = (bool) $state;
	}
	return $buffering;
}

/**
 * Annotate the WordPress comment <form> with Declarative WebMCP attributes
 * without toolautosubmit so a human always confirms before posting.
 */
function senja_companion_comment_form_webmcp_start() {
	if ( ob_start() ) {
		senja_companion_comment_form_buffer_state( true );
	}
}

/**
 * Inject toolname and tooldescription on the buffered comment form and flush it.
 */
function senja_companion_comment_form_webmcp_end() {
	if ( ! senja_companion_comment_form_buffer_state() ) {
		return;
	}
	senja_companion_comment_form_buffer_state( false );

	$html = ob_get_clean();
	if ( false === $html ) {
		return;
	}
	$attrs    = sprintf(
		' toolname="submit_comment" tooldescription="%s"',
		esc_attr__( 'Submit a reader comment on the current article (requires user confirmation)', 'senja-store-companion' )
	);
	$replaced = preg_replace_callback(
		'/(<form\b[^>]*id="commentform"[^>]*)(>)/i',
		function ( $matches ) use ( $attrs ) {
			return $matches[1] . $attrs . $matches[2];
		},
		$html,
		1
	);
	if ( is_string( $replaced ) ) {
		$html = $replaced;
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'comment_form_before', 'senja_companion_comment_form_webmcp_start', 1 );
add_action( 'comment_form_after', 'senja_companion_comment_form_webmcp_end', 99 );
