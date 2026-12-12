=== Digitaluna SEO Commerce - Maximize SEO On-Page & Off-Page Online Store ===
Contributors: arramuse
Tags: woocommerce, ecommerce seo, on-page seo, product schema, sku search
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Maximize On-Page & Off-Page SEO for WooCommerce: Product/Category SEO, SERP preview, 0-100 score, ProductGroup Merchant schema, facets & SKU search.

== Description ==

**Digitaluna SEO Commerce - Maximize SEO On-Page & Off-Page Online Store** (WordPress.org slug: `companion-for-senja-store`) is a purpose-built, lightweight **On-Page & Off-Page SEO plugin for WooCommerce and WordPress ecommerce websites**, engineered around Google Search Central Ecommerce documentation and Search Engine Journal's Ecommerce SEO principles.

It works seamlessly with any WooCommerce or WordPress theme, uses zero React/SPA overhead, zero external API calls, and zero telemetry, and lets you switch every module on or off independently under **SEO Commerce**.

Source code and issue tracker: [GitHub — arramuse-lab/Digitaluna-SEO-Commerce](https://github.com/arramuse-lab/Digitaluna-SEO-Commerce).

= Core Ecommerce On-Page SEO Features =

* **Product & Content On-Page SEO Metabox** — Set a Focus Keyword, custom SEO Title, and Meta Description with smart tags (`{title}`, `{brand}`, `{sku}`, `{price}`, `{category}`, `{sep}`, `{site_name}`), preview live **Desktop & Mobile Google SERP snippets** (including price, stock status, and review stars), and track a real-time **0–100 Ecommerce On-Page SEO Score** across 12 actionable checks (keyword placement, title/meta character counts, unique copy depth, H2/H3 subheadings, internal links, image ALT coverage, and product identifiers). Includes automatic **Keyword Cannibalization warnings** across products, posts, and categories, plus an **SEO Score** column in `Products → All Products`.
* **Product Category & Tag SEO (`product_cat`, `product_tag`)** — Custom SEO Title, Meta Description, Focus Keyword, Canonical URL, `noindex` toggle, and an optional **Bottom Category SEO Description** rendered below the WooCommerce product grid on page 1 only (keeping products above the fold while adding unique buying-guide copy without duplicating text on paginated pages).
* **Google Merchant Listings & `ProductGroup` Variant Schema** — Enriches WooCommerce structured data with Google's `ProductGroup` schema (`productGroupID`, `variesBy` mapped to `color`, `size`, `material`, `pattern`, and `hasVariant` child offers), Brand, SKU, MPN, auto-typed GTIN/EAN/UPC/ISBN (`gtin8`/`gtin12`/`gtin13`/`gtin14` synced with WooCommerce Global Unique ID), `itemCondition`, strikethrough sale `priceSpecification` (`StrikethroughPrice`) & `priceValidUntil`, configurable `OfferShippingDetails`, and store + offer `MerchantReturnPolicy`.
* **Connected Ecommerce Schema.org `@graph` & Open Graph** — Outputs `OnlineStore`/`Organization` (with store return policy), `WebSite` (`SearchAction`), `BreadcrumbList`, `CollectionPage` + `ItemList` on shop/category archives (without placing `Product`/`AggregateRating` on category pages), `BlogPosting`, `WebPage`/`AboutPage`/`ContactPage`, and Open Graph `product:price:amount` / `product:availability` tags. Automatically yields title/meta/graph output if Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework is active.
* **Faceted Navigation, Empty Category, Out-of-Stock & XML Sitemap Controls** — Detect WooCommerce filter/sort/tracking URLs (`orderby`, `filter_*`, `query_type_*`, `min_price`, `max_price`, `rating_filter`, `utm_*`, plus custom filter parameters) and choose between clean canonicalization or `noindex, follow` (never emitting contradictory `noindex` + cross-page `canonical` signals). Automatically `noindex` empty categories (0 products), WooCommerce Cart/Checkout/My Account pages, and optionally out-of-stock products, add safe same-site 301 redirects for discontinued products, and align WordPress Core XML Sitemaps (`/wp-sitemap.xml`) with indexable URLs only.
* **Automatic Product Image ALT Fallback** — Populates missing `alt` attributes on WooCommerce product images using configurable patterns (`{title} - {brand}`, `{sku}`, `{category}`) without ever overwriting manually written ALT text.
* **Native WooCommerce Product & Variation SKU Search** — Lets shoppers search products and variations directly by SKU using native WooCommerce Data Stores (zero direct SQL queries).
* **Optional Agentic Commerce & Head Cleanup** — Dynamic `/llms.txt` catalog index (with product SKUs & prices, yielding to physical files), `/.well-known/ard.json`, WebMCP storefront tools, and optional WordPress 6.4+ head/emoji cleanup.

= Privacy =

This plugin does not contact any external service, does not track users, and does not collect personal data. The `/llms.txt` and `/.well-known/ard.json` endpoints only list public catalog content that is already published on your website.

== Installation ==

*Tip: See **Screenshot 10** in the Screenshots section for a visual step-by-step installation walkthrough inside the WordPress Admin dashboard.*

= Minimum Requirements =

* **WordPress:** 6.4 or higher (tested up to 7.1)
* **PHP:** 7.4 or higher (tested up to PHP 8.3)
* **WooCommerce (Recommended):** 7.0 or higher for Product metabox identifiers, `ProductGroup` / Merchant Listings schema, Category bottom copy, faceted filter controls, and SKU search (core SEO & Agentic modules also run standalone without WooCommerce)
* **Permalinks:** Pretty Permalinks enabled (**Settings -> Permalinks -> Post name**)

= Method 1: Automatic Installation from WordPress Admin (Recommended) =

1. Log in to your WordPress Admin dashboard and navigate to **Plugins -> Add New Plugin**.
2. Type **Digitaluna SEO Commerce** (or `companion-for-senja-store`) into the **Search plugins...** box.
3. Locate **Digitaluna SEO Commerce** by Komara and click **Install Now**.
4. Once installation completes, click **Activate**.
5. Click **Settings** under the plugin name (or open **SEO Commerce** in the WordPress Admin sidebar).

= Method 2: Manual Upload via WordPress Admin (ZIP File) =

1. Download `companion-for-senja-store.zip` from WordPress.org or the [GitHub Releases](https://github.com/arramuse-lab/Digitaluna-SEO-Commerce/releases/latest) page.
2. In your WordPress Admin dashboard, go to **Plugins -> Add New Plugin** and click **Upload Plugin** at the top of the screen.
3. Click **Choose File**, select `companion-for-senja-store.zip`, and click **Install Now**.
4. When the upload finishes, click **Activate Plugin**.

= Method 3: Manual Installation via FTP / SFTP or WP-CLI =

* **Via FTP / SFTP:** Extract `companion-for-senja-store.zip` locally, upload the entire `companion-for-senja-store` directory to `/wp-content/plugins/` on your server, then go to **Plugins -> Installed Plugins** and click **Activate**.
* **Via WP-CLI:** Run `wp plugin install companion-for-senja-store --activate` from your WordPress root directory.

= Recommended Post-Installation Checklist =

1. **Verify Clean Ecommerce Permalinks:** Navigate to **Settings -> Permalinks**, select **Post name** (and verify WooCommerce Product permalinks use a clean structure such as `/product/`), then click **Save Changes** to flush rewrite rules for clean canonicals and `/llms.txt`.
2. **Titles & Meta Templates:** Open **SEO Commerce -> Titles & Meta** to choose your title separator and review smart-tag templates (`{title}`, `{brand}`, `{sku}`, `{price}`, `{category}`).
3. **Google Merchant Listings Schema:** Open **SEO Commerce -> Merchant Schema** to confirm **ProductGroup** variants are enabled, set your default Brand, configure **MerchantReturnPolicy** (ISO-2 country, return days, method, fees), and optionally enable **OfferShippingDetails**.
4. **Crawl, Facets, Stock & Sitemaps:** Open **SEO Commerce -> Crawl, Facets & Stock** to select clean canonicalization or `noindex, follow` for filter/sort URLs, verify empty category auto-`noindex`, Cart/Checkout/My Account `noindex`, Core XML Sitemap alignment, and Automatic Product Image ALT.
5. **Optimize Key Products & Categories:** Edit your top WooCommerce Products and Product Categories to set Focus Keywords, inspect the live Google SERP preview & **0–100 On-Page Score**, add GTIN/MPN/Brand identifiers, and write a Bottom Category SEO Description.

== Frequently Asked Questions ==

= Does this plugin work with any WooCommerce or WordPress theme? =

Yes. Digitaluna SEO Commerce is completely theme-agnostic and works with Storefront, Astra, Kadence, Blocksy, GeneratePress, Senja Store, and any classic or block WordPress/WooCommerce theme.

= Why is the WordPress.org slug still companion-for-senja-store? =

WordPress.org plugin slugs remain permanent after initial approval. Keeping the `companion-for-senja-store` slug, main filename, text domain, and filter prefixes ensures existing users upgrade smoothly to Digitaluna SEO Commerce without losing compatibility.

= Does it conflict with Yoast SEO, Rank Math, or other SEO plugins? =

No. Digitaluna SEO Commerce automatically detects Yoast SEO, Rank Math, All in One SEO, SEOPress, and The SEO Framework and yields its own title, meta, canonical, Open Graph, and base graph output to prevent duplicate tags while keeping WooCommerce-specific helpers modular and toggleable.

= Why does the plugin separate canonicalization and noindex for faceted filter URLs? =

Google Search Central advises against sending mixed signals (`noindex` plus a cross-page `canonical` tag) on the same filtered URL. Digitaluna SEO Commerce lets you choose either clean canonicalization back to the unfiltered category URL OR `noindex, follow` (with cross-page canonical omitted).

= What happens when I delete the plugin? =

All plugin options, cached transients, and plugin-owned SEO post/term metadata are removed cleanly via native WordPress APIs. Your products, categories, orders, and theme settings remain untouched.

== Screenshots ==

1. SEO Commerce — Titles & Meta Templates Dashboard: configure title separator and scalable smart-tag templates for Products, Categories, Shop archive, and Blog content.
2. Product On-Page SEO Metabox — live Desktop and Mobile Google SERP preview (with rating stars, price, and stock status), real-time 0-100 Ecommerce SEO Score, 12-point checklist, and Keyword Cannibalization guard.
3. Google Merchant Listings & ProductGroup Variant Schema — configure ProductGroup variable product markup, default Brand, Item Condition, MerchantReturnPolicy, and OfferShippingDetails.
4. Crawl, Faceted Navigation, Out-of-Stock, XML Sitemap & Image Auto-ALT Controls — prevent crawl-budget waste on filter/sort URLs, auto-noindex empty categories and Cart/Checkout, align Core XML Sitemaps, and fill missing product image ALT text.
5. Product Category On-Page SEO & Bottom Buying Guide Editor — custom Focus Keyword, SEO Title, Meta Description, Canonical, noindex, and page-1 Bottom SEO Description rendered below the WooCommerce product grid.
6. SEO Commerce — Active Modules & Live Discovery Endpoints: toggle all 6 On-Page & Off-Page modules independently with 5-plugin Auto-Yield protection and live /wp-sitemap.xml, /llms.txt, and /.well-known/ard.json discovery links.
7. Product Identifiers (Brand, GTIN/EAN/UPC/ISBN, MPN, Item Condition) & Indexation / Same-Site 301 Redirect Controls — paired with verified Product Image Auto-ALT and Mobile Google SERP preview.
8. WooCommerce Products Catalog — live server-side 0-100 SEO Score column, Focus Keyword labels, noindex/301 discontinued status tags, and product photo thumbnails at a glance.
9. Live WooCommerce Storefront & Google Merchant Rich Results — product catalog photography, instant Native SKU Search (zero direct SQL), page-1 Bottom Category SEO Buying Guide below the product grid, and ProductGroup & Open Graph discovery signals.
10. Installation Walkthrough — step-by-step guide to installing via WordPress.org Plugin Directory, ZIP upload, or WP-CLI, activating the plugin, and completing initial ecommerce SEO setup.

== Changelog ==

= 1.2.0 =
* Refocused Digitaluna SEO Commerce exclusively on **Ecommerce On-Page SEO** (removed legacy Senja Store theme demo importer; now 100% theme-agnostic).
* Added dedicated tabbed **SEO Commerce** admin screen (`Titles & Meta`, `Merchant Schema`, `Crawl, Facets & Stock`, `Modules`) powered by the native WordPress Settings API.
* Added Product, Post & Page **On-Page SEO Metabox** with Focus Keyword, custom SEO Title & Meta Description (smart tag support), live Desktop/Mobile Google SERP preview (with price, stock & rating stars), real-time 0–100 Ecommerce SEO analyzer, cross-product/category Keyword Cannibalization warnings, Product Identifiers (Brand, GTIN/EAN/UPC/ISBN, MPN, Item Condition), Canonical/Robots overrides, same-site 301 Discontinued Redirects, and WP Admin `SEO Score` columns.
* Added Product Category & Tag (`product_cat`, `product_tag`) On-Page SEO fields plus page-1 **Bottom Category SEO Description** rendered after the WooCommerce product grid.
* Added dedicated **Google Merchant Listings & Product Variants (`ProductGroup`)** schema module (`includes/merchant-schema.php`) with `productGroupID`, `variesBy`, `hasVariant`, `gtin8`/`gtin12`/`gtin13`/`gtin14`, strikethrough sale `priceSpecification` (`StrikethroughPrice`), `priceValidUntil`, configurable `OfferShippingDetails`, and store/offer `MerchantReturnPolicy`, plus category `CollectionPage` + `ItemList` JSON-LD and Product Open Graph tags.
* Added **Crawl, Facets, Stock, Sitemap & Image ALT** module (`includes/crawl-control.php`): faceted filter/sort parameter handling, empty product category auto-`noindex`, out-of-stock lifecycle policy, Cart/Checkout/My Account `noindex`, WordPress Core XML Sitemap alignment, and non-destructive Product Image Auto-ALT fallback.

= 1.1.1 =
* Rebranded display name to **Digitaluna SEO Commerce** and moved source code to its dedicated repository (`arramuse-lab/Digitaluna-SEO-Commerce`), while keeping the WordPress.org slug (`companion-for-senja-store`), main plugin file, text domain, and option keys unchanged for seamless upgrades.
* Added dedicated WooCommerce Product SKU Search & Variant Schema module (`includes/sku-search.php`).
* Upgraded 5-plugin SEO Auto-Yield detection and added the `companion_senja_has_seo_plugin` filter.
* Updated `/llms.txt` to yield to physical `llms.txt` files and list WooCommerce product SKUs & prices.

= 1.1.0 =
* Renamed to Companion for Senja Store (`companion-for-senja-store`), added per-module switches and uninstall cleanup.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.2.0 =
Major Ecommerce On-Page SEO upgrade: adds Product & Category SEO metaboxes with live SERP preview and 0-100 score, Google ProductGroup/Merchant Listings Shipping & Return schema, Faceted Navigation/Stock/XML Sitemap controls, and Product Image Auto-ALT. Legacy Senja Store demo importer removed.

= 1.1.1 =
Rebranded to Digitaluna SEO Commerce (slug remains companion-for-senja-store for seamless updates).
