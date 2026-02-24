# Changelog

All notable changes to Google News Sitemap are documented here.

This project adheres to [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.1.0] — 2026-02-21

### Added

#### Schema markup
- New `GNS\Schema` class injects a `NewsArticle` JSON-LD block into the `<head>` of
  singular posts belonging to tracked post types (`wp_head` priority 5).
- Six selectable article sub-types via the new **Schema** settings tab:
  `NewsArticle`, `ReportageNewsArticle`, `AnalysisNewsArticle`,
  `ReviewNewsArticle`, `OpinionNewsArticle`, `BackgroundNewsArticle`.
- Publisher logo URL field; falls back to the WordPress site icon when blank.
- Schema description resolved in priority order: Yoast SEO `_yoast_wpseo_metadesc`
  → Rank Math `rank_math_description` → post excerpt → auto-trimmed post content
  (first 160 characters).
- `author` (Person), `publisher` (Organization + ImageObject), `image` (ImageObject
  from featured image), `keywords` (post tags), `inLanguage`, `datePublished`,
  `dateModified` all included in the JSON-LD output.
- Posts with `_gns_news_exclude` set are skipped by the schema injector.
- New filters: `gns_schema_data`, `gns_schema_headline`, `gns_schema_url`.
- New settings views: `views/admin/field-schema-enabled.php`,
  `views/admin/field-schema-type.php`, `views/admin/field-schema-logo.php`.
- New option: `gns_schema` (`enabled`, `type`, `logo_url`).

#### Pinging
- New `GNS\Ping` class handles all outbound pings.
- **Google sitemap ping** — `GET https://www.google.com/ping?sitemap={url}` fired on
  `publish_post` and `publish` transition, deferred to `shutdown` so the post-save
  request is not delayed.
- **IndexNow** — `POST https://api.indexnow.org/indexnow` submitting the post
  permalink as a JSON payload; accepted by Bing, Yandex, and other participating
  engines.
- 5-minute cooldown transient (`gns_pinged_{post_id}`) prevents duplicate pings
  during bulk publish operations.
- Per-post last-ping timestamp stored in `_gns_last_ping` (ISO 8601).
- Per-post last-ping service results stored in `_gns_last_ping_results` (array).
- Manual ping via AJAX action `gns_manual_ping` — bypasses cooldown, requires
  `publish_posts` capability and nonce verification.
- New settings views: `views/admin/field-ping-google.php`,
  `views/admin/field-ping-indexnow.php`.
- New option: `gns_ping` (`google`, `indexnow`, `indexnow_key`).
- Static helper `GNS\Ping::generate_indexnow_key()` — returns a
  cryptographically random 32-character hex string via `random_bytes()`.

#### Admin UI
- **Pinging** and **Schema** tabs added to the settings page (4 tabs total:
  General, Pinging, Schema, Advanced).
- IndexNow key field with **Generate** button (uses `window.crypto.getRandomValues`)
  and **Copy** button (Clipboard API with `execCommand` fallback).
- IndexNow key fields slide in/out when the IndexNow checkbox is toggled.
- Schema article-type selector rendered as a styled radio-card list with
  monospace type names and plain-English descriptions; selected card highlighted
  with accent border.
- Post meta box now shows last-ping timestamp and a **Ping now** button
  when pinging is enabled and the post is published.
- Ping now button fires AJAX and updates the timestamp inline without a page reload.

#### Sitemap feed
- `<news:keywords>` element populated from post tags (improves topical relevance
  signals in the Google News feed).
- `<image:image>` block (with `<image:loc>` and `<image:title>`) added per URL
  using the featured image at `large` size; `xmlns:image` namespace declared on
  `<urlset>`.

#### Upgrade path
- `upgrade.php` migration for `1.0.0 → 1.1.0`: writes `gns_ping` and `gns_schema`
  option defaults for existing installs.
- `defaults()` in `GNS\Plugin` extended with `ping` and `schema` arrays.

### Changed

- **Publication date logic**: feed now emits `post_modified_gmt` (W3C format) when
  it is newer than `post_date_gmt`, so corrections and updates are surfaced to
  Google faster.
- **Feed XML indentation**: `<url>`, `<news:news>`, `<image:image>` blocks now
  properly indented for readability and easier debugging.
- `GNS\Admin\Main::enqueue_assets()` now also enqueues assets on `post.php` and
  `post-new.php` so the meta box ping button and JS are available on edit screens.
- `wp_localize_script` data extended with `copied`, `pinging`, `pinged`, `pingNow`,
  `pingFailed`, `lastPinged` strings.
- `GNS\Admin\Sitemap_News::active_tab()` changed from `private` to `public static`
  to allow external access.
- `gns_news_advanced` settings group now registers `gns_news_hours` with
  `absint` sanitization (previously registered a dummy empty-string option).

### Fixed

- `<news:publication_date>` previously always used `post_date_gmt`; now correctly
  reflects the most recent publication or modification date.

### Removed

- Dummy `register_setting( 'gns_news_advanced', '' )` placeholder — replaced with
  proper `gns_news_hours` registration.

### Developer notes

**New classes**

| Class | File | Description |
|---|---|---|
| `GNS\Ping` | `inc/class-ping.php` | Google + IndexNow pinging |
| `GNS\Schema` | `inc/class-schema.php` | JSON-LD structured data injection |

**New options**

| Option | Type | Default |
|---|---|---|
| `gns_ping` | array | `{google:1, indexnow:0, indexnow_key:''}` |
| `gns_schema` | array | `{enabled:1, type:'NewsArticle', logo_url:''}` |

**New post meta**

| Key | Description |
|---|---|
| `_gns_last_ping` | ISO 8601 datetime of last successful ping |
| `_gns_last_ping_results` | Serialised array of per-service ping results |

**New hooks**

| Hook | Type | Description |
|---|---|---|
| `gns_schema_data` | filter | Modify the complete JSON-LD data array before output |
| `gns_schema_headline` | filter | Modify the schema headline string |
| `gns_schema_url` | filter | Modify the schema URL string |

**New AJAX action**

`wp_ajax_gns_manual_ping` — fires a ping for a specific post; requires
`publish_posts` capability and `gns_manual_ping` nonce.

**New CSS classes**

`.gns-type-list`, `.gns-type-option`, `.gns-type-option--selected`,
`.gns-type-name`, `.gns-type-desc`, `.gns-key-row`, `.gns-mono`,
`.gns-sub-label`, `.gns-indexnow-key`, `.gns-ping-status`, `.gns-ping-last`,
`.gns-ping-none`, `.gns-ping-ok`, `.gns-ping-err`, `.gns-ping-feedback`,
`.gns-manual-ping-btn`, `.gns-meta-divider`

---

## [1.0.0] — 2026-02-21

### Added

- Initial release.
- `GNS\Plugin` — core singleton; boots sitemap, disables WordPress core XML sitemaps.
- `GNS\Sitemap_News` — feed request interception, query modifiers, robots.txt injection,
  Nginx Helper integration, language string parser, Polylang + WPML compatibility.
- `GNS\Admin\Main` — admin bootstrap, asset enqueuing (`wp_enqueue_style` /
  `wp_enqueue_script`), plugin row links, activation/deactivation hooks.
- `GNS\Admin\Sitemap_News` — settings page, meta box, settings registration and
  sanitization, tabbed settings UI (General, Advanced).
- Google News XML sitemap at `/sitemap-news.xml` (`^sitemap-news\.xml$` rewrite rule).
- `<news:news>` block with `<news:publication>`, `<news:publication_date>`,
  `<news:title>`.
- XSL stylesheet (`assets/sitemap-news.xsl`) for human-readable browser preview with
  slate design palette.
- Per-post exclusion meta box with `_gns_news_exclude` post meta.
- Configurable post-age window (`gns_news_hours`, 1–168 hours, default 48).
- Configurable post types and category filter.
- Publication name field with `GNS_PUBLICATION_NAME` constant override.
- `robots.txt` injection (`Sitemap:` directive).
- `X-Robots-Tag: noindex, follow` and `Cache-Control: no-store` headers.
- `DONOTCACHEPAGE` / `DONOTCACHEDB` constants set on sitemap requests.
- Unsaved-changes `beforeunload` guard in admin JS.
- `esc_xml` shim for WordPress < 5.5 (`inc/functions-pluggable.php`).
- Polylang: `gns_news_request`, `gns_news_publication_name`, `gns_news_language`
  filters.
- WPML: `gns_sitemap_news_url` and additional `robots.txt` entries.
- Nginx Helper: `rt_nginx_helper_purge_urls` integration.
- `upgrade.php` install/migration runner; `uninstall.php` full teardown.
- CSS design system: slate palette (`--gns-slate-50` through `--gns-slate-900`),
  deep-blue accent, CSS custom properties for all colours, radii, shadows,
  transitions. Tabbed navigation, form table, inputs, category checklist, meta box
  all styled without inline styles.
- Assets properly separated: `assets/css/admin.css`, `assets/js/admin.js`.
- All JS strings supplied via `wp_localize_script` — no PHP embedded in JS.

**Options**

| Option | Type | Default |
|---|---|---|
| `gns_version` | string | current version |
| `gns_news_tags` | array | `{name:'', post_type:['post'], categories:[]}` |
| `gns_news_hours` | int | `48` |

**Post meta**

| Key | Description |
|---|---|
| `_gns_news_exclude` | `'1'` if post is excluded from the sitemap |

**Action hooks**

`gns_install`, `gns_upgrade`, `gns_sitemap_loaded`, `gns_generator`,
`gns_urlset`, `gns_news_tags_inner`, `gns_news_tags_after`, `gns_news_url_after`

**Filter hooks**

`gns_news_request`, `gns_news_post_types`, `gns_news_hours_old`,
`gns_news_entry_url`, `gns_news_excluded`, `gns_news_publication_name`,
`gns_news_language`, `gns_news_title`, `gns_sitemap_news_url`,
`gns_stylesheet_url`

---

[1.1.0]: https://github.com/MENJ/google-news-sitemap/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/MENJ/google-news-sitemap/releases/tag/v1.0.0

---

## [Unreleased] — Future Updates

Planned features focused exclusively on Google News SEO optimisation:

### Feed completeness
- **`<news:keywords>` sources** — Selectable keyword source: post tags, categories,
  or a dedicated Keywords custom taxonomy, rather than post tags alone.
- **Keywords taxonomy** — Native `gns_keyword` taxonomy for managing news keywords
  independently of tags and categories; terms map directly to `<news:keywords>`.
- **`<news:stock_tickers>`** — Stock tickers element for financial news publishers,
  managed via a dedicated `gns_stock_ticker` taxonomy; terms emit as a
  comma-separated `<news:stock_tickers>` value per URL.
- **`<news:access>`** — Per-post `<news:access>` element supporting `Subscription`
  and `Registration` values so Google correctly labels paywalled content in News
  results.

### Crawl signalling
- **`Last-Modified` HTTP header** — Serve a `Last-Modified` response header on the
  sitemap feed so Google's crawler can skip re-fetching an unchanged document,
  reducing unnecessary crawl budget usage.
- **Per-post publication name override** — Meta field to set `<news:name>` per post,
  for multilingual or multi-brand sites where the publication name varies by article.

### Diagnostics and operations
- **Site-wide ping log** — Persistent log table (`gns_ping_log` option or custom
  table) recording every outbound ping: timestamp, service (Google / IndexNow),
  HTTP response code, and post URL. Viewable from a dedicated Ping Log tab in the
  settings page.
- **Empty feed admin warning** — Notice displayed on the settings page when the
  sitemap feed contains zero posts (all posts fall outside the configured age
  window), surfacing misconfiguration before Google Search Console reports it.

[Unreleased]: https://github.com/MENJ/google-news-sitemap/compare/v1.1.0...HEAD
