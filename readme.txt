=== Senja Store Companion ===
Contributors: komara
Tags: senja-store, woocommerce, starter-content, schema, webmcp
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Companion plugin for Senja Store adding JSON example content import, Schema.org JSON-LD SEO, Agentic Browsing / WebMCP, and head cleanup.

== Description ==

**Senja Store Companion** provides optional site functionality designed to pair with the [Senja Store](https://github.com/arramuse-lab/SenjaStore-WordPressTheme) WordPress theme while keeping the theme itself lightweight and 100% compliant with WordPress.org Theme Directory guidelines.

= Features =

* **Example Content Uploader (`Appearance → Senja Store Importer`)** — Upload a custom `.json` example content file, download the bundled template, or import built-in starter pages, blog posts, WooCommerce sample products, and Liquid Glass Customizer presets with duplicate protection.
* **Technical SEO & Schema.org JSON-LD** — Outputs clean meta descriptions, non-singular canonical URLs, `noindex, follow` on search and 404 views via `wp_robots`, Open Graph & Twitter Card tags, structured Schema.org JSON-LD `@graph` (`Organization`/`OnlineStore`, `WebSite`, `BreadcrumbList`, `BlogPosting`, `WebPage`, `CollectionPage`), and WooCommerce `MerchantReturnPolicy` enrichment. Automatically yields if Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework is active.
* **Agentic Browsing & WebMCP** — Serves dynamic `/llms.txt` and `/.well-known/ard.json` manifests, outputs `<link rel="ard">`, adds Declarative WebMCP attributes to the primary search form and comment form, and registers the progressive-enhancement Imperative WebMCP `get_page_summary` tool.
* **Optional WordPress Head & Emoji Cleanup** — Removes legacy WordPress head links (`rsd_link`, `wlwmanifest_link`, `wp_generator`, `wp_shortlink_wp_head`) and core emoji scripts/styles (including WordPress 6.4+ `wp_enqueue_emoji_styles`) to lower page payload size.

== Installation ==

1. Upload `senja-store-companion.zip` via **Plugins → Add New → Upload Plugin**, or extract the `senja-store-companion` directory into `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Visit **Appearance → Senja Store Importer** to upload or import example content and open the Liquid Glass Customizer options.

== Frequently Asked Questions ==

= Does this plugin conflict with Yoast SEO or Rank Math? =

No. The built-in SEO and Schema.org JSON-LD module automatically detects Yoast SEO, Rank Math, All in One SEO, SEOPress, and The SEO Framework and disables its own meta/schema output to avoid duplicate tags.

= Will importing example content overwrite my existing posts or pages? =

No. The importer checks existing slugs before creating pages, posts, or WooCommerce products and safely skips duplicates.

== Changelog ==

= 1.0.0 =
* Initial release extracted from Senja Store for clean separation between theme presentation and plugin functionality.
* Added Appearance > Senja Store Importer (.json upload, template download, one-click built-in import).
* Added Technical SEO, Open Graph/Twitter Cards, and Schema.org JSON-LD graph with WooCommerce MerchantReturnPolicy enrichment.
* Added Agentic Browsing (/llms.txt, /.well-known/ard.json, Declarative & Imperative WebMCP).
* Added WordPress 6.4+ aware head and emoji cleanup.
