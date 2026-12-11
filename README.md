# Digitaluna SEO Commerce

[![WordPress.org Plugin](https://img.shields.io/badge/WordPress.org-companion--for--senja--store-21759b?style=flat-square&logo=wordpress&logoColor=white)](https://wordpress.org/plugins/companion-for-senja-store/)
[![Release v1.1.1](https://img.shields.io/badge/Version-1.1.1-0052CC?style=flat-square&logo=github&logoColor=white)](https://github.com/arramuse-lab/Digitaluna-SEO-Commerce/releases/tag/v1.1.1)
![WordPress 6.4+ | Tested 7.1](https://img.shields.io/badge/WordPress-6.4%2B%20%7C%20Tested%207.1-21759b?style=flat-square&logo=wordpress&logoColor=white)
![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4?style=flat-square&logo=php&logoColor=white)
![WooCommerce Compatible](https://img.shields.io/badge/WooCommerce-Compatible-96588a?style=flat-square&logo=woocommerce&logoColor=white)
[![License: GPLv2 or later](https://img.shields.io/badge/License-GPLv2%20or%20later-0EA66C?style=flat-square)](LICENSE)

![Schema.org JSON-LD](https://img.shields.io/badge/Schema.org-JSON--LD%20%40graph-ea580c?style=flat-square&logo=json&logoColor=white)
![Agentic Browsing: WebMCP | llms.txt | ARD](https://img.shields.io/badge/Agentic%20Browsing-WebMCP%20%7C%20llms.txt%20%7C%20ARD-0f766e?style=flat-square&logo=googlechrome&logoColor=white)

**Digitaluna SEO Commerce** (formerly *Companion for Senja Store*) is a lightweight, WordPress.org-compliant WordPress & WooCommerce plugin delivering **Technical SEO & Schema.org `@graph` JSON-LD**, **WooCommerce Product SKU Search & Variant Schema**, **Agentic Browsing (`/llms.txt`, `/.well-known/ard.json`, WebMCP)**, **WordPress head & emoji cleanup**, and an optional **JSON starter content importer**.

> **WordPress.org Slug Continuity:** This plugin is published on WordPress.org at [`wordpress.org/plugins/companion-for-senja-store/`](https://wordpress.org/plugins/companion-for-senja-store/). Its source repository was split out of [`arramuse-lab/SenjaStore-WordPressTheme`](https://github.com/arramuse-lab/SenjaStore-WordPressTheme) into this standalone repository while intentionally preserving the `companion-for-senja-store` plugin slug, main file (`companion-for-senja-store.php`), text domain, hooks, and option keys so existing installations update seamlessly.

---

## Features

### 1. Technical SEO & Schema.org `@graph` JSON-LD (`includes/seo.php`)
- Clean plain-text meta descriptions (up to 160 characters) for front page, blog, singular posts/pages, taxonomies, archives, and search views.
- Non-singular canonical URLs (front page, blog index, taxonomies, author, date, and paginated archives) complementing WordPress core singular canonicals.
- Automatic `noindex, follow` via core `wp_robots` on search and 404 pages.
- Open Graph (`og:*`) and Twitter/X Summary Large Image Cards (`twitter:*`).
- Connected Schema.org `@graph` JSON-LD (`OnlineStore`/`Organization`, `WebSite` with `SearchAction`, `BreadcrumbList`, `BlogPosting`, `WebPage`/`AboutPage`/`ContactPage`, `CollectionPage`) emitted via `wp_print_inline_script_tag()`.
- WooCommerce native Product structured data enrichment (`Brand`, `itemCondition`, and `MerchantReturnPolicy`).
- **5-Plugin SEO Auto-Yield:** Automatically yields meta and schema output when Yoast SEO, Rank Math, All in One SEO, SEOPress, or The SEO Framework is active (filterable via `companion_senja_has_seo_plugin`).

### 2. WooCommerce Product SKU Search & Variant Schema (`includes/sku-search.php`)
- Lets shoppers search WooCommerce products and variations directly by SKU (`?s=SKU-CODE`) using native `wc_get_product_id_by_sku()` and `WC_Data_Store` APIs (zero direct SQL queries).
- Enriches WooCommerce Product JSON-LD with `sku`, `mpn`, and `hasVariant` variation SKU offers (`price`, `priceCurrency`, `availability`, `itemCondition`, and `MerchantReturnPolicy`) for Google Rich Results and Merchant Listings.

### 3. Agentic Browsing & WebMCP (`includes/agentic.php`, `assets/js/webmcp.js`)
- Dynamic `/llms.txt` Markdown site & WooCommerce catalog summary (including product SKUs and prices, yielding automatically to any physical `llms.txt` file in `ABSPATH`).
- Dynamic `/.well-known/ard.json` Agentic Resource Discovery (ARD v0.91) manifest and `<link rel="ard">` discovery tag.
- Declarative WebMCP tool annotations (`search_store` on search forms and `submit_comment` on comment forms) plus progressive-enhancement Imperative WebMCP `get_page_summary` tool.

### 4. Optional WordPress Head & Emoji Cleanup (`includes/head-cleanup.php`)
- Removes legacy head clutter (`rsd_link`, `wlwmanifest_link`, `wp_generator`, `wp_shortlink_wp_head`) and WordPress 6.4+ aware emoji scripts/styles (`wp_enqueue_emoji_styles`).

### 5. Per-Module Controls & Starter Content Importer (`includes/importer.php`)
- Manage all optional modules under **Appearance → Digitaluna SEO Commerce** (disabled modules are never loaded).
- Upload custom `.json` starter content, download the bundled template, or import built-in starter pages, blog posts, WooCommerce sample products (with SKUs), and [Senja Store](https://github.com/arramuse-lab/SenjaStore-WordPressTheme) Liquid Glass Customizer presets with idempotent duplicate protection.

---

## Installation

### From WordPress.org (Recommended)
1. Visit [`wordpress.org/plugins/companion-for-senja-store/`](https://wordpress.org/plugins/companion-for-senja-store/) or go to **Plugins → Add New Plugin** in WordPress Admin and search for **Digitaluna SEO Commerce** (slug: `companion-for-senja-store`).
2. Click **Install Now** and then **Activate**.
3. Open **Appearance → Digitaluna SEO Commerce** to configure modules or import starter content.

### From GitHub Release
1. Download `companion-for-senja-store.zip` from the [Latest Release](https://github.com/arramuse-lab/Digitaluna-SEO-Commerce/releases/latest).
2. In WordPress Admin, go to **Plugins → Add New Plugin → Upload Plugin**, select `companion-for-senja-store.zip`, and activate it.

---

## Developer Reference

| Identifier | Value |
| --- | --- |
| WordPress.org Slug | `companion-for-senja-store` |
| Main Plugin File | `companion-for-senja-store.php` |
| Text Domain | `companion-for-senja-store` |
| Version Constant | `COMPANION_SENJA_VERSION` |
| Module Toggle Filter | `companion_senja_module_enabled` (`$enabled`, `$module`) |
| SEO Auto-Yield Filter | `companion_senja_has_seo_plugin` (`$detected`) |
| Stored Options | `companion_senja_modules`, `companion_senja_placeholder_attachment_id` |
| Cached Transient | `companion_senja_llms_txt` |

---

## WordPress.org SVN Deployment (GitHub Actions)

This repository includes automated WordPress.org deployment workflows in [`.github/workflows/`](.github/workflows):

- **`deploy-wporg.yml`** — Runs PHP syntax linting, verifies version parity across the git tag, `readme.txt` (`Stable tag`), and `companion-for-senja-store.php` (`Version`), and deploys to `https://plugins.svn.wordpress.org/companion-for-senja-store/` via `10up/action-wordpress-plugin-deploy` whenever `SVN_USERNAME` and `SVN_PASSWORD` repository secrets are configured. Supports manual `workflow_dispatch` with `dry_run`.
- **`update-wporg-assets.yml`** — Manually syncs `.wordpress-org/` assets and `readme.txt` via `10up/action-wordpress-plugin-asset-update`.

To enable automated WordPress.org deployments, add `SVN_USERNAME` (`arramuse`) and `SVN_PASSWORD` in **Settings → Secrets and variables → Actions**.

---

## Privacy & License

- **Zero External Calls / Zero Telemetry:** This plugin does not contact external APIs, track users, or collect personal data.
- **License:** [GNU General Public License v2 or later](LICENSE) (`GPLv2 or later`).
