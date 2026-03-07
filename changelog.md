# Changelog

All notable changes to Google News Sitemap are documented here.

This project adheres to [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.2.2] — 2026-03-06

### Added

#### Embargoed publish
- New `GNS\Embargo` class (`inc/class-embargo.php`) — per-post sitemap suppression
  until a specified UTC datetime.
- `_gns_embargo_until` post meta key stores the embargo lift datetime as
  `Y-m-d\TH:i` in UTC.
- `Embargo::filter_excluded()` hooked to `gns_news_excluded` — suppresses the post
  from the sitemap feed while the embargo is active, transparently and without
  touching the exclusion checkbox.
- `Embargo::save()` validates the `datetime-local` input (regex + `strtotime`),
  stores it, and schedules a WP-Cron lift event (`gns_embargo_lift`) if the datetime
  is in the future. Past datetimes are stored as-is (immediately lifted, no cron).
- `Embargo::on_embargo_lift()` — WP-Cron callback fires at the exact lift timestamp:
  deletes the embargo meta, bypasses the ping cooldown transient, calls `do_pings()`
  directly on the post.
- `Embargo::on_post_delete()` hooked to `before_delete_post` to clean up any
  scheduled lift cron event when a post is deleted.
- Auto-ping is suppressed in `Ping::maybe_ping()` when `Embargo::is_active()` is
  true — no ping fires while an embargo is in effect.
- `_gns_embargo_until` added to uninstall cleanup.

#### Post meta box
- `datetime-local` input for the embargo datetime, scoped to UTC.
- Clear button (hidden until a value is entered); wipes the input and resets the
  status label client-side without a page reload.
- Live status line with three states: active embargo (red lock + lift datetime),
  lifted (green unlock), or none (muted).
- Manual **Ping now** button is disabled with a tooltip while embargo is active.
- "Pings are suppressed while embargo is active." notice shown below the button.

### Changed

- `Ping::maybe_ping()` — early return added when `Embargo::is_active()` is true.
- `Ping::ajax_manual_ping()` — `$current_trigger` reset to `'auto'` after manual
  ping completes.

### Developer notes

**New class**

| Class | File | Description |
|---|---|---|
| `GNS\Embargo` | `inc/class-embargo.php` | Per-post embargo logic |

**New post meta**

| Key | Description |
|---|---|
| `_gns_embargo_until` | UTC datetime string (`Y-m-d\TH:i`) of embargo lift |

**New cron hook**

`gns_embargo_lift` — single event, args: `[ $post_id ]`. Fires at the embargo
lift timestamp to clear the meta and ping the post.

**New filter hook**

`gns_feed_status_query_args` — modify the `WP_Query` args used by the empty-feed
check.

---

## [1.2.1] — 2026-03-06

### Added

#### Empty feed warning
- New `GNS\Admin\Feed_Status` class (`inc/admin/class-feed-status.php`) — detects
  when the live news feed would return zero posts and surfaces a warning on the
  plugin settings page.
- `Feed_Status::run_check()` — lightweight `WP_Query` (`fields => ids`,
  `posts_per_page => 1`, `date_query`) mirroring the same age window, post types,
  and category filter the live feed uses. Checks `found_posts === 0`.
- `Feed_Status::is_empty()` — wraps `run_check()` with a 1-hour transient
  (`gns_feed_status`). Returns cached result on subsequent loads to avoid running
  a query on every settings page visit.
- `Feed_Status::flush_cache()` — hooked to `update_option_gns_news_tags`,
  `update_option_gns_news_hours`, `update_option_gns_ping`, and
  `update_option_gns_schema` so the cached result is invalidated immediately
  whenever any setting changes.
- `Feed_Status::maybe_show_warning()` — renders an amber left-border warning banner
  inside the plugin settings page only (via `gns_before_settings_tabs` action).
  Shows current age window, post types, and a direct link to General settings.
- `gns_before_settings_tabs` action added to `page-settings.php` above the tab nav.

### Developer notes

**New class**

| Class | File | Description |
|---|---|---|
| `GNS\Admin\Feed_Status` | `inc/admin/class-feed-status.php` | Empty feed detection and warning |

**New action hook**

`gns_before_settings_tabs` — fires inside the plugin settings wrapper immediately
before the tab navigation, scoped to the plugin settings page only.

---

## [1.2.0] — 2026-03-06

### Added

#### Ping log
- New `GNS\Ping_Log` class (`inc/class-ping-log.php`) — writes every outbound ping
  to a custom database table and exposes query and admin helpers.
- Custom table `{prefix}gns_ping_log` with columns: `id`, `post_id`, `post_title`,
  `post_url`, `service`, `http_code`, `success`, `triggered_by`, `pinged_at`.
  Indexes on `post_id`, `service`, `success`, `pinged_at`.
- Table created via `dbDelta()` on activation and on the `1.1.0 → 1.2.0` upgrade
  path. Dropped on uninstall.
- `Ping_Log::write()` called from `Ping::do_pings()` after each service result —
  stores the service, HTTP code, success flag, trigger type, and UTC timestamp.
- `Ping_Log::query()` — paginated query with optional filters: service, trigger,
  success/failure. Returns rows, total count, page, pages.
- `Ping_Log::summary()` — aggregate counts: total, Google total/success/fail,
  IndexNow total/success/fail.
- `Ping_Log::purge_old_entries()` — hooked to daily WP-Cron event
  `gns_ping_log_purge`; deletes entries older than 30 days (filterable via
  `gns_ping_log_retention_days`).
- `Ping_Log::clear_all()` — `TRUNCATE` the entire log; called from admin clear AJAX.
- New `GNS\Admin\Ping_Log_Admin` class (`inc/admin/class-ping-log-admin.php`) —
  AJAX clear handler (`gns_clear_ping_log`) and filter normalisation.
- New **Ping Log** settings tab (between Advanced and Validator).

#### Admin UI — Ping Log tab
- Stats strip: Total pings, Google pings, IndexNow pings, Successful, Failed.
- Filter dropdowns: service, trigger (auto / manual), result (success / fail).
- Paginated table (25 rows/page) with columns: Post, Service, HTTP code, Result,
  Trigger, Time (UTC).
- Service badge (blue for Google, teal for IndexNow).
- Result icon (green checkmark / red dismiss).
- Trigger pill (grey for auto, amber for manual).
- **Clear log** button with browser confirm dialog.
- Empty-state message when no entries match the current filter.

#### Pinging
- `Ping::$current_trigger` instance property — set to `'auto'` by default, `'manual'`
  during `ajax_manual_ping()`, so log entries carry the correct trigger value.

### Changed

- `Ping::do_pings()` — calls `Ping_Log::write()` after each service result.
- `Admin\Main::activate()` — calls `Ping_Log::install()` and
  `Ping_Log::schedule_purge()` on activation.
- `Admin\Main::deactivate()` — calls `Ping_Log::unschedule_purge()`.
- `uninstall.php` — drops `{prefix}gns_ping_log` table, deletes
  `gns_ping_log_schema` option, clears `gns_ping_log_purge` cron hook.
- CSS: `--gns-teal` and `--gns-teal-light` tokens added to `.gns-root`.

#### Feed validator
- New **Validator** settings tab added in v1.1.0 build cycle; documented here for
  completeness.
- New `GNS\Admin\Validator` class (`inc/admin/class-validator.php`) — server-side
  feed validation via `wp_remote_get()` and `DOMDocument`.

**Checks performed:**
  1. Feed reachable (network error → immediate fail).
  2. HTTP 200 status.
  3. Valid XML (no parse errors).
  4. `xmlns:news` namespace declared on `<urlset>`.
  5. URL count: warns at ≥ 1,000, warns if zero.
  6. Empty `<loc>` elements.
  7. `<news:publication>` present on every news entry.
  8. `<news:name>` non-empty on every entry.
  9. `<news:publication_date>` present and not future-dated.
  10. `<news:title>` present and non-empty.
  11. Publication name configured in settings.

### Developer notes

**New classes**

| Class | File | Description |
|---|---|---|
| `GNS\Ping_Log` | `inc/class-ping-log.php` | Ping log storage and retrieval |
| `GNS\Admin\Ping_Log_Admin` | `inc/admin/class-ping-log-admin.php` | Ping log admin controller |
| `GNS\Admin\Validator` | `inc/admin/class-validator.php` | Feed validator |

**New database table**

`{prefix}gns_ping_log` — custom table, schema version stored in
`gns_ping_log_schema` option.

**New option**

`gns_ping_log_schema` — integer, stores the installed table schema version.

**New filter hook**

`gns_ping_log_retention_days` — override the auto-purge retention window
(default: 30 days).

**New AJAX actions**

| Action | Capability | Description |
|---|---|---|
| `gns_run_validator` | `manage_options` | Run the feed validator |
| `gns_clear_ping_log` | `manage_options` | Truncate the ping log table |

**New cron hook**

`gns_ping_log_purge` — daily recurring event; purges entries older than the
retention window.

---

## [1.1.0] — 2026-02-27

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

### Admin UI — design system overhaul

- Settings page rebuilt from `do_settings_sections()` / WP `<table>` markup to a
  fully card-based layout. Each logical group of settings now lives in a `.gns-card`
  with a labelled header, body, and `.gns-field` rows using CSS grid
  (`200px label / 1fr control`).
- All boolean settings (Google ping, IndexNow, Schema enable) converted from plain
  checkboxes to animated toggle switches (CSS track + thumb, no JavaScript required
  for the visual state).
- Tab navigation extended with Dashicons icons alongside each tab label.
- Settings page footer simplified to a single centred credit line:
  "Developed by [MENJ](https://github.com/menj)". WordPress.org and GitHub repo
  links removed from footer.
- Footer credit link styled with accent colour and semi-bold weight to match the
  plugin design system.

#### CSS — scoped token system
- All design tokens moved from `:root` to `.gns-root` only — zero global WP admin
  colour overrides.
- Token cascade: plugin slate palette → `--wp-admin-theme-color` → safe universals.
- Every CSS rule now scoped to `.gns-root` or `#gns_news_section` (meta box).
  No naked tag selectors, no `!important`.
- New utility classes: `.gns-card`, `.gns-card__header`, `.gns-card__body`,
  `.gns-card__title`, `.gns-card__desc`, `.gns-field`, `.gns-field__label`,
  `.gns-field__control`, `.gns-header`, `.gns-header__icon`, `.gns-header__text`,
  `.gns-header__title`, `.gns-header__desc`, `.gns-header__actions`,
  `.gns-toggle`, `.gns-toggle__track`, `.gns-toggle__thumb`, `.gns-toggle__label`,
  `.gns-toggle__sublabel`, `.gns-check-label`, `.gns-save-row`,
  `.gns-footer`, `.gns-footer__credit`.
- Removed `.gns-wrap`, `.gns-checkbox-label`, `.gns-footer__links`,
  `.gns-footer__sep` — replaced by the above.
- `@media (max-width: 782px)` block added: field rows stack to single column,
  header actions go full-width, tab nav scrolls horizontally without a visible
  scrollbar, card padding reduced.

#### Activation fix
- `Admin\Main::activate()` now `require_once`s `functions.php` and `upgrade.php`
  directly so all options (`gns_ping`, `gns_schema`, `gns_news_tags`,
  `gns_news_hours`) are written to the database on first activation.
- Previously, `plugins_loaded` does not fire during the activation request, so
  `Plugin::__construct()` — and therefore the upgrade runner — never executed,
  leaving `gns_ping` and `gns_schema` unset until the user visited the settings page.
- `upgrade.php` / `gns_install()` rewritten to be standalone-safe: defaults are
  inlined directly rather than sourced via `gns()->defaults()`, so the function is
  callable before the plugin singleton is instantiated.
- Removed orphaned `add_action( 'init', 'flush_rewrite_rules', 11 )` from
  `upgrade.php`; flushing is now handled exclusively by `activate()`.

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

[1.2.2]: https://github.com/MENJ/google-news-sitemap/compare/v1.2.1...v1.2.2
[1.2.1]: https://github.com/MENJ/google-news-sitemap/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/MENJ/google-news-sitemap/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/MENJ/google-news-sitemap/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/MENJ/google-news-sitemap/releases/tag/v1.0.0

---

## [Unreleased] — Future Updates

Planned features focused exclusively on Google News SEO optimisation.
See `upgrading.md` for full planning detail, rationale, and priority rankings.

### Feed completeness
- **`<news:keywords>` sources** — Selectable keyword source: post tags, categories,
  or a dedicated Keywords custom taxonomy.
- **Keywords taxonomy** — Native `gns_keyword` taxonomy for managing news keywords
  independently of post tags.
- **`<news:stock_tickers>`** — Stock tickers element for financial news publishers
  via a dedicated `gns_stock_ticker` taxonomy.
- **`<news:access>`** — Per-post `<news:access>` element (`Subscription` /
  `Registration`) for paywalled content.

### Crawl signalling
- **`Last-Modified` HTTP header** — Serve a `Last-Modified` header on the sitemap
  feed to reduce unnecessary crawl budget usage.
- **Per-post publication name override** — Meta field to set `<news:name>` per post
  for multilingual or multi-brand sites.

### Editorial workflow
- **Per-post schema type override** — Dropdown in the post meta box to override
  the site-wide JSON-LD `@type` per post.
- **Per-post keywords override** — Free-text field to set custom `<news:keywords>`
  per post, overriding auto-generated tag values.
- **Per-post schema suppression** — Toggle to suppress JSON-LD output for a specific
  post without removing it from the sitemap.

### Diagnostics
- **Publication name consistency check** — Warn when `<news:name>` does not match
  the Google News Publisher Center configuration.
- **News window visualiser** — Dashboard widget showing how many posts currently
  fall within the active age window.
- **Author schema validator** — Validate `author.name`, `author.url`, and `sameAs`
  links for E-E-A-T alignment.

[Unreleased]: https://github.com/MENJ/google-news-sitemap/compare/v1.2.2...HEAD
