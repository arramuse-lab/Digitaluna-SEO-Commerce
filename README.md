<p align="center">
  <img src=".wordpress-org/banner-1544x500.png" alt="Digitaluna SEO Commerce — On-Page SEO Built for High-Converting Ecommerce Stores" width="100%">
</p>

<h1 align="center">Digitaluna SEO Commerce - Maximize SEO On-Page &amp; Off-Page Online Store</h1>

<p align="center">
  <strong>Maximize On-Page &amp; Off-Page SEO for High-Converting WooCommerce &amp; WordPress Online Stores</strong><br>
  Product &amp; Category SEO, live Google SERP preview, 0–100 score, Google Merchant Listings &amp; <code>ProductGroup</code> variant schema, faceted crawl control, XML sitemap alignment, automatic image ALT, and native WooCommerce SKU search — zero bloat.
</p>

<p align="center">
  <a href="https://wordpress.org/plugins/companion-for-senja-store/"><img src="https://img.shields.io/badge/WordPress.org-companion--for--senja--store-21759b?style=flat-square&logo=wordpress&logoColor=white" alt="WordPress.org Plugin"></a>
  <a href="https://github.com/arramuse-lab/Digitaluna-SEO-Commerce/releases/tag/v1.2.0"><img src="https://img.shields.io/badge/Version-1.2.0-0052CC?style=flat-square&logo=github&logoColor=white" alt="Version 1.2.0"></a>
  <img src="https://img.shields.io/badge/WordPress-6.4%2B%20%7C%20Tested%207.1-21759b?style=flat-square&logo=wordpress&logoColor=white" alt="WordPress 6.4+ | Tested 7.1">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777bb4?style=flat-square&logo=php&logoColor=white" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/WooCommerce-Compatible-96588a?style=flat-square&logo=woocommerce&logoColor=white" alt="WooCommerce Compatible">
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-GPLv2%20or%20later-0EA66C?style=flat-square" alt="License GPLv2 or later"></a>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Schema.org-ProductGroup%20%7C%20Merchant%20Listings-ea580c?style=flat-square&logo=json&logoColor=white" alt="Google Merchant Listings & ProductGroup">
  <img src="https://img.shields.io/badge/Agentic%20Commerce-WebMCP%20%7C%20llms.txt%20%7C%20ARD-0f766e?style=flat-square&logo=googlechrome&logoColor=white" alt="Agentic Commerce">
</p>

**Digitaluna SEO Commerce** is a purpose-built **On-Page SEO plugin specifically for WooCommerce and WordPress ecommerce websites**. Designed around [Search Engine Journal's Ecommerce On-Page SEO Guide](https://www.searchenginejournal.com/ecommerce-guide/on-page-seo/), [Google Search Central's Ecommerce SEO & Merchant Listings documentation](https://developers.google.com/search/docs/specialty/ecommerce), and modern ecommerce SEO standards, it delivers high-impact product, category, structured data, and crawl-budget optimizations with zero SPA bloat, zero telemetry, and zero caching conflicts.

> **WordPress.org Slug Continuity:** Published on WordPress.org at [`wordpress.org/plugins/companion-for-senja-store/`](https://wordpress.org/plugins/companion-for-senja-store/). The `companion-for-senja-store` plugin slug, main file (`companion-for-senja-store.php`), text domain, and hook prefixes are intentionally preserved so existing WordPress.org installations upgrade seamlessly.

---

## Architecture & Ecommerce On-Page SEO Pillars

| Pillar | Reference Standard | Implementation in Digitaluna SEO Commerce |
| --- | --- | --- |
| **Product & Content On-Page Optimization** | SEJ Ecommerce On-Page Guide (Keywords, Titles, Meta, H-tags, Copy Depth, Reviews, Internal Links) | [`includes/meta-box.php`](includes/meta-box.php), [`assets/js/admin-metabox.js`](assets/js/admin-metabox.js) — Live Desktop & Mobile SERP preview (with price, stock & stars), real-time 12-point **0–100 Ecommerce SEO Score**, cross-product/category **Keyword Cannibalization warnings**, smart tag templates, and WP Admin `SEO Score` columns |
| **Category Page SEO** | SEJ Category Pages + Ahrefs Ecommerce Category SEO | [`includes/taxonomy-seo.php`](includes/taxonomy-seo.php), [`includes/seo.php`](includes/seo.php) — Custom Title, Meta, Focus Keyword, Canonical, `noindex`, **Bottom Category SEO Description** (rendered below the product grid on page 1 only), and `CollectionPage` + `ItemList` JSON-LD |
| **Google Merchant Listings & Variants** | Google Search Central Product Variants (`ProductGroup`) & Merchant Listings | [`includes/merchant-schema.php`](includes/merchant-schema.php) — `ProductGroup` (`productGroupID`, `variesBy`, `hasVariant`), Brand, SKU, MPN, auto-typed `gtin8`/`gtin12`/`gtin13`/`gtin14` (synced with WooCommerce Global Unique ID), `itemCondition`, `StrikethroughPrice` sale `priceSpecification` & `priceValidUntil`, `OfferShippingDetails`, and store + offer `MerchantReturnPolicy` |
| **Crawl Budget, Faceted Nav & Product Lifecycle** | Google Search Central Ecommerce URL Structure & Pagination + SEJ Unavailable Products / Sitemap Alignment | [`includes/crawl-control.php`](includes/crawl-control.php) — Clean canonicalization OR `noindex, follow` for filter/sort/tracking URLs (no mixed `noindex` + cross-page `canonical` signals), empty category auto-`noindex`, out-of-stock lifecycle controls, same-site 301 discontinued product redirects, Cart/Checkout/My Account `noindex`, and WordPress Core XML Sitemap (`/wp-sitemap.xml`) alignment |
| **Product Image SEO** | SEJ Ecommerce Image Optimization | [`includes/crawl-control.php`](includes/crawl-control.php) — Non-destructive automatic ALT fallback (`{title} - {brand}`, `{sku}`, `{category}`) for WooCommerce product images with empty `alt` attributes |
| **Site Search (SKU Discovery)** | SEJ Ecommerce Site Search | [`includes/sku-search.php`](includes/sku-search.php) — Native WooCommerce Data Store SKU search for simple & variable products (`?s=SKU-CODE`, zero direct SQL) |
| **Agentic Commerce & Clean Head** | llmstxt.org v2 / ARD v0.91 / WebMCP | [`includes/agentic.php`](includes/agentic.php), [`includes/head-cleanup.php`](includes/head-cleanup.php) — Dynamic `/llms.txt` catalog index (with SKUs & prices, yielding to physical files), `/.well-known/ard.json`, WebMCP tools, and optional WP 6.4+ head cleanup |

---

## Core Feature Breakdown

### 1. Product & Content On-Page SEO Metabox
- **Live Google Desktop & Mobile SERP Preview** showing breadcrumb URL, resolved title, product price, stock availability, star rating, and meta description.
- **12-Point Ecommerce On-Page SEO Score (0–100)** evaluated both live in Vanilla JS (works in Classic/WooCommerce Product Editor and Gutenberg Block Editor) and server-side in PHP for the `SEO Score` list table column:
  1. Focus keyword defined
  2. Focus keyword in SEO Title
  3. Optimal SEO Title length (`30–60` characters)
  4. Focus keyword in Meta Description
  5. Optimal Meta Description length (`120–155` characters)
  6. Focus keyword in URL slug
  7. Focus keyword in product intro/body copy
  8. Unique copy depth (`200+` words for products, `300+` for editorial posts)
  9. Structured subheadings (`H2`/`H3`)
  10. Internal link present
  11. Featured image & ALT text coverage
  12. Product identifiers (SKU, price, brand/GTIN) or H1 keyword alignment
- **Keyword Cannibalization Protection:** Uses a lightweight O(1) option index (`companion_senja_focus_kw_index`, zero slow `meta_query` queries) to flag whenever a product, post, or product category targets the same Focus Keyword.
- **Per-Product Merchant Identifiers:** Brand override, GTIN/EAN/UPC/ISBN (auto-synced with WooCommerce `_global_unique_id`), MPN, and `itemCondition`.
- **Indexation & Discontinued Lifecycle:** Custom Canonical URL, `noindex` / `nofollow` overrides, and **same-site 301 Permanent Redirect** for discontinued products.

### 2. Product Category & Tag On-Page SEO (`product_cat`, `product_tag`)
- Custom Focus Keyword (tracked in the cannibalization index), SEO Title, Meta Description, Custom Canonical URL, and `noindex` switch.
- **Bottom Category SEO Description:** Rich editor field displayed below the WooCommerce product grid via `woocommerce_after_shop_loop` on **page 1 only** (`! is_paged()`), keeping products above the fold while avoiding duplicate category copy across paginated pages.

### 3. Google Merchant Listings & `ProductGroup` Variant Schema
- Transforms WooCommerce variable products into Google-compliant **`ProductGroup`** JSON-LD (`productGroupID`, `variesBy` auto-mapped from color/size/material/pattern attributes, and `hasVariant` child `Product` + `Offer` entries with unique `?sku=` / variation URLs).
- Enriches physical product offers with configurable **`OfferShippingDetails`** (rate, currency, country, handling/transit days), **`MerchantReturnPolicy`** (also nested under `OnlineStore`/`Organization`), **`StrikethroughPrice`** sale `UnitPriceSpecification`, and ISO 8601 `priceValidUntil`.
- Outputs **`CollectionPage` + `ItemList`** on shop and product category archives without ever emitting `Product` or `AggregateRating` directly on category listings (per Google Search Central guidelines).
- **5-Plugin SEO Auto-Yield:** Automatically pauses title/meta/canonical/OG/base `@graph` output when Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework is active.

### 4. Crawl Budget, Faceted Navigation, Stock & Core XML Sitemap Controls
- **Faceted Navigation Strategy:** Detects WooCommerce filter, sort, cart-action, and campaign tracking parameters (`orderby`, `filter_*`, `query_type_*`, `min_price`, `max_price`, `rating_filter`, `add-to-cart`, `utm_*`, `fbclid`, `gclid`, plus custom plugin params) and lets you pick either:
  - `canonical_to_clean` (Recommended): keeps `index, follow` and canonicalizes to the clean category/shop URL.
  - `noindex_follow`: emits `noindex, follow` and omits cross-page canonical to prevent conflicting signals.
- **Empty Categories (`0` products):** Automatic `noindex, follow` and exclusion from Core XML Sitemaps.
- **Out-of-Stock Products:** Choose between keeping indexed (`OutOfStock` schema + optional per-product 301 redirect) or automatic `noindex, follow` + XML Sitemap exclusion (using WooCommerce's indexed `product_visibility` taxonomy — zero slow `meta_query`).
- **Transactional Pages:** Automatic `noindex, follow` and XML Sitemap exclusion for Cart, Checkout, and My Account pages.
- **Automatic Product Image ALT Fallback:** Fills blank `alt` attributes on product images via `wp_get_attachment_image_attributes` without overwriting manually authored ALT text.

---

## Installation

![Digitaluna SEO Commerce — Visual Installation Walkthrough](.wordpress-org/screenshot-10.png)

### Minimum Requirements
- **WordPress:** 6.4 or higher (tested up to 7.1)
- **PHP:** 7.4 or higher (tested up to PHP 8.3)
- **WooCommerce (Recommended):** 7.0 or higher (core SEO & Agentic modules also run standalone)
- **Permalinks:** Pretty Permalinks enabled (**Settings → Permalinks → Post name**)

### Method 1: Install from WordPress.org Plugin Directory (Recommended)
1. Log in to WordPress Admin and navigate to **Plugins → Add New Plugin**.
2. Search for **Digitaluna SEO Commerce** (or `companion-for-senja-store`).
3. Click **Install Now**, then **Activate**.
4. Click **Settings** under the plugin name, or open **SEO Commerce** in the WordPress Admin sidebar.

### Method 2: Upload Plugin ZIP via WordPress Admin
1. Download [`companion-for-senja-store.zip`](https://github.com/arramuse-lab/Digitaluna-SEO-Commerce/raw/releases/v1.2.0/companion-for-senja-store.zip) from the [v1.2.0 Release](https://github.com/arramuse-lab/Digitaluna-SEO-Commerce/releases/tag/v1.2.0) (or WordPress.org).
2. In WordPress Admin, go to **Plugins → Add New Plugin → Upload Plugin**.
3. Click **Choose File**, select `companion-for-senja-store.zip`, click **Install Now**, and then **Activate Plugin**.

### Method 3: Install via FTP / SFTP or WP-CLI
- **FTP / SFTP:** Extract `companion-for-senja-store.zip`, upload the `companion-for-senja-store/` directory to `/wp-content/plugins/`, and activate under **Plugins → Installed Plugins**.
- **WP-CLI:**
  ```bash
  wp plugin install companion-for-senja-store --activate
  ```

### Post-Installation Setup Checklist
1. **Verify Clean Ecommerce Permalinks:** Open **Settings → Permalinks**, select **Post name** (and confirm WooCommerce Product permalinks use a clean base such as `/product/`), then click **Save Changes** to flush rewrite rules for clean canonical URLs and `/llms.txt` / `/.well-known/ard.json`.
2. **Titles & Meta Templates:** Open **SEO Commerce → Titles & Meta** to pick your title separator and review smart-tag templates (`{title}`, `{brand}`, `{sku}`, `{price}`, `{category}`).
3. **Google Merchant Listings Schema:** Open **SEO Commerce → Merchant Schema** to confirm **ProductGroup** variants are enabled, set your default Brand, configure **MerchantReturnPolicy**, and optionally enable **OfferShippingDetails**.
4. **Crawl, Facets, Stock & Sitemaps:** Open **SEO Commerce → Crawl, Facets & Stock** to choose clean canonicalization or `noindex, follow` for filter/sort URLs, keep empty categories & Cart/Checkout/My Account `noindex`, align Core XML Sitemaps, and enable Product Image Auto-ALT.
5. **Optimize Products & Categories:** Edit top Products and Product Categories to set Focus Keywords, review the live SERP preview and **0–100 On-Page Score**, fill Brand/GTIN/MPN identifiers, and add Bottom Category SEO Copy.

---

## Screenshots

| Titles & Meta Templates | Product On-Page SEO Metabox & SERP Preview |
| --- | --- |
| ![Titles & Meta Templates](.wordpress-org/screenshot-1.png) | ![Product On-Page SEO Metabox](.wordpress-org/screenshot-2.png) |

| Google Merchant & ProductGroup Schema | Crawl, Facets, Stock, Sitemap & Auto-ALT |
| --- | --- |
| ![Merchant Schema Settings](.wordpress-org/screenshot-3.png) | ![Crawl, Facets & Stock Settings](.wordpress-org/screenshot-4.png) |

| Product Category SEO & Bottom Buying Guide | Active Modules & Live Discovery Endpoints |
| --- | --- |
| ![Product Category On-Page SEO](.wordpress-org/screenshot-5.png) | ![Active Modules & Endpoints](.wordpress-org/screenshot-6.png) |

| Product Identifiers, 301 Redirect & Mobile SERP | Products Catalog — Live SEO Score Column |
| --- | --- |
| ![Product Identifiers & 301 Redirect](.wordpress-org/screenshot-7.png) | ![WooCommerce Products SEO Score Column](.wordpress-org/screenshot-8.png) |

| Live Storefront, Native SKU Search & Rich Results | Installation Walkthrough |
| --- | --- |
| ![Live Storefront & Rich Results](.wordpress-org/screenshot-9.png) | ![Installation Walkthrough](.wordpress-org/screenshot-10.png) |

---

## Developer Hooks & Identifiers

| Identifier | Purpose |
| --- | --- |
| WordPress.org Slug / Text Domain | `companion-for-senja-store` |
| Version Constant | `COMPANION_SENJA_VERSION` (`1.2.0`) |
| `companion_senja_module_enabled` | Filter module active state (`$enabled`, `$module`) |
| `companion_senja_has_seo_plugin` | Filter external SEO plugin Auto-Yield detection (`$detected`) |
| `companion_senja_supported_post_types` | Filter post types receiving the On-Page SEO metabox & score column |
| `companion_senja_supported_taxonomies` | Filter taxonomies receiving Category On-Page SEO fields |
| Options | `companion_senja_modules`, `companion_senja_settings_data`, `companion_senja_focus_kw_index`, `companion_senja_noindex_posts`, `companion_senja_noindex_terms` |

---

## Authoritative References

- [Search Engine Journal — A Guide to On-Page SEO for Ecommerce Websites](https://www.searchenginejournal.com/ecommerce-guide/on-page-seo/)
- [Google Search Central — SEO Best Practices for Ecommerce Sites](https://developers.google.com/search/docs/specialty/ecommerce)
- [Google Search Central — Ecommerce URL Structure Best Practices](https://developers.google.com/search/docs/specialty/ecommerce/designing-a-url-structure-for-ecommerce-sites)
- [Google Search Central — Pagination & Incremental Page Loading](https://developers.google.com/search/docs/specialty/ecommerce/pagination-and-incremental-page-loading)
- [Google Search Central — Product Variant Structured Data (`ProductGroup`)](https://developers.google.com/search/docs/appearance/structured-data/product-variants)
- [Google Search Central — Merchant Listing Structured Data](https://developers.google.com/search/docs/appearance/structured-data/merchant-listing)
- [Ahrefs — 11 Ways to Improve E-commerce Category Pages for SEO](https://ahrefs.com/blog/seo-ecommerce-category-pages/)

---

## WordPress.org SVN Deployment (GitHub Actions)

Workflows in [`.github/workflows/`](.github/workflows):
- **`deploy-wporg.yml`**: Runs PHP lint + version parity verification across tag, `readme.txt`, and `companion-for-senja-store.php`, then deploys to `https://plugins.svn.wordpress.org/companion-for-senja-store/` once `SVN_USERNAME` (`arramuse`) and `SVN_PASSWORD` secrets are configured.
- **`update-wporg-assets.yml`**: Manually syncs `.wordpress-org/` assets and `readme.txt`.

## License

[GNU General Public License v2 or later](LICENSE) (`GPLv2 or later`).
