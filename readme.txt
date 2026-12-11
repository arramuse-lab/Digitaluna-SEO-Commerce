=== Digitaluna SEO Commerce ===
Contributors: arramuse
Tags: woocommerce, seo, schema, llms.txt, webmcp
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Technical SEO, Schema.org JSON-LD, WooCommerce SKU search & variant schema, llms.txt/WebMCP agent support, head cleanup, and starter content.

== Description ==

**Digitaluna SEO Commerce** (formerly *Companion for Senja Store*) is a lightweight Technical SEO, WooCommerce Product SKU Search & Variant Schema, Agentic Browsing (`/llms.txt`, `/.well-known/ard.json`, WebMCP), and starter content plugin developed by Arramuse Lab.

The Technical SEO, Product SKU Search, Agentic Browsing, and head cleanup modules work with any WordPress or WooCommerce theme, and every module can be switched on or off individually. It also includes an optional JSON starter content importer built to pair seamlessly with the [Senja Store](https://github.com/arramuse-lab/SenjaStore-WordPressTheme) theme.

Source code and issue tracker: [GitHub — arramuse-lab/Digitaluna-SEO-Commerce](https://github.com/arramuse-lab/Digitaluna-SEO-Commerce).

= Features =

* **Technical SEO & Schema.org JSON-LD** — Outputs clean meta descriptions, non-singular canonical URLs, `noindex, follow` on search and 404 views via `wp_robots`, Open Graph & Twitter Card tags, structured Schema.org JSON-LD `@graph` (`Organization`/`OnlineStore`, `WebSite`, `BreadcrumbList`, `BlogPosting`, `WebPage`, `CollectionPage`), and WooCommerce `MerchantReturnPolicy` enrichment. Automatically yields if Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework is active.
* **WooCommerce Product SKU Search & Variant Schema** — Lets shoppers search WooCommerce products and variations directly by SKU using native WooCommerce data stores, and enriches Product JSON-LD with `sku`, `mpn`, and `hasVariant` variation offers for Google Rich Results.
* **Agentic Browsing & WebMCP** — Serves dynamic `/llms.txt` (including product SKUs and prices, yielding to physical files) and `/.well-known/ard.json` manifests, outputs `<link rel="ard">`, adds Declarative WebMCP attributes to the primary search form and comment form, and registers the progressive-enhancement Imperative WebMCP `get_page_summary` tool.
* **Optional WordPress Head & Emoji Cleanup** — Removes legacy WordPress head links (`rsd_link`, `wlwmanifest_link`, `wp_generator`, `wp_shortlink_wp_head`) and core emoji scripts/styles (including WordPress 6.4+ `wp_enqueue_emoji_styles`) to lower page payload size.
* **Example Content Uploader (`Appearance → Digitaluna SEO Commerce`)** — Upload a custom `.json` example content file, download the bundled template, or import built-in starter pages, blog posts, WooCommerce sample products (with SKUs), and Senja Store Customizer presets with duplicate protection.
* **Per-Module Switches** — Enable or disable Technical SEO, Product SKU Search & Variant Schema, Agentic Browsing, and head cleanup from `Appearance → Digitaluna SEO Commerce`, or programmatically with the `companion_senja_module_enabled` filter.

= Privacy =

This plugin does not contact any external service, does not track users, and does not store personal data. The `/llms.txt` and `/.well-known/ard.json` files only list content that is already public on your site (published pages, posts, products, and product categories).

== Installation ==

1. Install **Digitaluna SEO Commerce** directly from the WordPress.org Plugin Directory (`companion-for-senja-store`), or upload `companion-for-senja-store.zip` via **Plugins → Add New Plugin → Upload Plugin**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Visit **Appearance → Digitaluna SEO Commerce** to toggle optional modules, import starter content, and open Customizer options.

== Frequently Asked Questions ==

= Does this plugin require the Senja Store theme? =

No. All modules work with any WordPress or WooCommerce theme. The bundled example content and Customizer presets are tailored for Senja Store, so those presets look best when Senja Store is active.

= Why is the WordPress.org slug still companion-for-senja-store? =

WordPress.org plugin slugs remain permanent after initial approval. Keeping the `companion-for-senja-store` slug, main filename, text domain, and option keys ensures existing users upgrade smoothly to Digitaluna SEO Commerce without losing settings.

= Does this plugin conflict with Yoast SEO or Rank Math? =

No. The built-in SEO and Schema.org JSON-LD module automatically detects Yoast SEO, Rank Math, All in One SEO, SEOPress, and The SEO Framework and disables its own meta/schema output to avoid duplicate tags. You can also switch the module off entirely.

= Will importing example content overwrite my existing posts or pages? =

No. The importer checks existing slugs before creating pages, posts, or WooCommerce products and safely skips duplicates.

= What happens when I delete the plugin? =

Plugin settings and cached data are removed. Content you imported (pages, posts, products, media) and theme Customizer settings are kept.

== Changelog ==

= 1.1.1 =
* Rebranded display name to **Digitaluna SEO Commerce** and moved source code to its dedicated repository (`arramuse-lab/Digitaluna-SEO-Commerce`), while keeping the WordPress.org slug (`companion-for-senja-store`), main plugin file, text domain, and option keys unchanged for seamless upgrades.
* Added dedicated WooCommerce Product SKU Search & Variant Schema module (`includes/sku-search.php`) with its own on/off switch under `Appearance → Digitaluna SEO Commerce`.
* Enriched WooCommerce Product JSON-LD with `sku`, `mpn`, and `hasVariant` variation SKU offers (`price`, `priceCurrency`, `availability`, `MerchantReturnPolicy`).
* Upgraded 5-plugin SEO Auto-Yield detection (Yoast SEO, Rank Math, AIOSEO, SEOPress, The SEO Framework) and added the `companion_senja_has_seo_plugin` filter.
* Updated `/llms.txt` to yield to physical `llms.txt` files and list WooCommerce product SKUs & prices.
* Added `sku` import support in `includes/importer.php` and `assets/demo/content-example.json`, plus `languages/companion-for-senja-store.pot`.

= 1.1.0 =
* Renamed to Companion for Senja Store (new slug and text domain: companion-for-senja-store).
* Added per-module on/off switches for SEO, Agentic Browsing, and head cleanup (Appearance > Senja Store Importer) plus the `companion_senja_module_enabled` filter.
* Added uninstall routine that removes plugin settings and cached data.
* Fixed: /llms.txt now uses a plain-text ellipsis instead of an HTML entity.
* Fixed: Open Graph placeholder image fallback is only used when the Senja Store theme is active.
* Removed obsolete emoji DNS prefetch filter (no longer added by WordPress core).

= 1.0.0 =
* Initial release extracted from Senja Store for clean separation between theme presentation and plugin functionality.
* Added Appearance > Senja Store Importer (.json upload, template download, one-click built-in import).
* Added Technical SEO, Open Graph/Twitter Cards, and Schema.org JSON-LD graph with WooCommerce MerchantReturnPolicy enrichment.
* Added Agentic Browsing (/llms.txt, /.well-known/ard.json, Declarative & Imperative WebMCP).
* Added WordPress 6.4+ aware head and emoji cleanup.

== Upgrade Notice ==

= 1.1.1 =
Rebranded to Digitaluna SEO Commerce (slug remains companion-for-senja-store for seamless updates); adds WooCommerce Product SKU Search & Variant Schema (`sku`, `mpn`, `hasVariant`) and physical `llms.txt` yielding.

= 1.1.0 =
Adds module on/off switches and an uninstall routine. All modules stay enabled by default.
