# Upgrading — Google News Sitemap

Future feature planning, rationale, and implementation notes.
Decisions informed by ChatGPT analysis (2026-03-06) against Google News
Publisher Center documentation and schema.org specifications.

Current stable version: **1.2.2**

---

## Roadmap

Features are listed in priority order as recommended by ChatGPT's analysis
of a mid-sized independent newsroom publishing 20–50 articles per day.
Features already shipped are marked ✅.

| Priority | Feature | Category | SEO Value | Complexity |
|---|---|---|---|---|
| ✅ | Feed validator | Diagnostics | Very high | Moderate |
| ✅ | Ping log | Diagnostics | High operational | Moderate |
| ✅ | Empty feed warning | Diagnostics | High safety | Low |
| ✅ | Embargoed publish | Editorial | High editorial control | Moderate |
| 5 | Per-post schema type override | Editorial | Moderate semantic | Low |
| 6 | Per-post keywords override | Editorial | Low–moderate | Low |
| 7 | Per-post schema suppression | Editorial | Moderate practical | Low |
| 8 | Publication name consistency check | Diagnostics | High | Low |
| 9 | News window visualiser | Diagnostics | Medium | Low |
| 10 | Author schema validator | Diagnostics | Medium | Low |
| 11 | `<news:keywords>` sources | Feed | Low–moderate | Low |
| 12 | Keywords taxonomy | Feed | Low–moderate | Moderate |
| 13 | `<news:stock_tickers>` | Feed | Niche | Moderate |
| 14 | `<news:access>` | Feed | High (paywalled publishers) | Moderate |
| 15 | `Last-Modified` HTTP header | Crawl | High operational | Low |
| 16 | Per-post publication name override | Feed | Moderate | Low |
| 17 | Minimal GSC sitemap submission | Diagnostics | Moderate | High |
| 18 | GSC URL inspection status | Diagnostics | Moderate visibility | Very high |

---

## Upcoming: Next batch (v1.3.x)

### 5 — Per-post schema type override

**What:** Dropdown in the post meta box allowing the editor to override
the site-wide JSON-LD article `@type` for individual posts. For example,
a site defaulting to `NewsArticle` can mark specific posts as
`OpinionNewsArticle` or `AnalysisNewsArticle` without changing the global
setting.

**ChatGPT findings:**
- Google supports NewsArticle sub-types but no clear evidence of ranking
  advantage in practice; distinction is semantic.
- Risk of editors assigning types arbitrarily. Recommend restricting via
  role capability or limiting to `editor` and above.

**Implementation notes:**
- New post meta key: `_gns_schema_type`
- Dropdown added to the meta box, only shown when schema is enabled globally.
- `GNS\Schema` must check `_gns_schema_type` per post before falling back
  to the global option.
- Valid values: the same six types already defined in `gns_schema[type]`.
- No new settings page work required.

**Estimated version:** 1.3.0

---

### 6 — Per-post keywords override

**What:** A free-text field in the meta box allowing editors to set custom
`<news:keywords>` for a specific post, overriding the auto-generated value
from post tags. Keywords entered here are used in both the sitemap feed and
the JSON-LD structured data.

**ChatGPT findings:**
- `<news:keywords>` still documented but likely secondary to on-page content
  signals. Not deprecated but low impact.
- Custom value should **replace** (not append) auto-generated tag keywords
  to avoid duplication and keyword stuffing.

**Implementation notes:**
- New post meta key: `_gns_keywords`
- Simple `<input type="text">` in the meta box.
- `views/feed-sitemap-news.php` must check `_gns_keywords` before falling
  back to post tag terms.
- `GNS\Schema` must also prefer `_gns_keywords` in its `keywords` property.

**Estimated version:** 1.3.0

---

### 7 — Per-post schema suppression

**What:** A toggle in the meta box (separate from the sitemap exclusion
toggle) that suppresses JSON-LD output for a specific post without removing
it from the sitemap feed. Useful for wire copy or syndicated content where
the publisher does not want to assert authorship via structured data.

**ChatGPT findings:**
- No significant SEO risk. Structured data is not mandatory for News
  indexing if sitemap and HTML are valid.
- Useful for syndicated or wire content.

**Implementation notes:**
- New post meta key: `_gns_suppress_schema`
- Toggle switch in the meta box.
- `GNS\Schema` must check `_gns_suppress_schema` before outputting JSON-LD.

**Estimated version:** 1.3.0

---

### 8 — Publication name consistency check

**What:** Validate that `<news:name>` in the sitemap matches what has been
registered in Google News Publisher Center. A mismatch can silently break
News indexing without any GSC error.

**ChatGPT finding:** Ranked high priority. Mismatch between sitemap
publication name and Publisher Center registration is a silent indexing
failure mode.

**Implementation notes:**
- Add to the feed validator checks in `GNS\Admin\Validator`.
- Retrieve the configured publication name from `gns_news_tags[name]` or
  `GNS_PUBLICATION_NAME`.
- Surface as a new `warn` check if the name is empty (cannot validate
  against Publisher Center directly, but can warn).
- Document that the name must match exactly what is in Publisher Center.

**Estimated version:** 1.3.0 (add to existing Validator tab)

---

### 9 — News window visualiser

**What:** A small stat inside the settings page (or the Ping Log stats
strip) showing how many posts currently fall within the configured age
window. Provides a live preview of feed health without opening the feed.

**ChatGPT finding:** Medium priority. Helps editors anticipate empty-feed
scenarios before they occur.

**Implementation notes:**
- Reuse `GNS\Admin\Feed_Status::run_check()` logic but return the count
  rather than a boolean.
- Add to the stats strip on the Ping Log tab or as a card on the General
  tab.
- Cache with a short transient (5–10 minutes).

**Estimated version:** 1.3.0

---

### 10 — Author schema validator

**What:** Validate `author.name`, `author.url`, and `sameAs` links in the
JSON-LD output for E-E-A-T alignment. Google increasingly weighs author
entity clarity as a trust signal for News content.

**ChatGPT finding:** Medium priority for E-E-A-T.

**Implementation notes:**
- Add checks to `GNS\Admin\Validator` or create a separate Author tab check.
- Check that `author.name` is non-empty.
- Check that `author.url` resolves to a valid URL (can be the WP author
  archive or an external profile).
- Warn if `sameAs` links are absent (optional but recommended).

**Estimated version:** 1.3.x

---

## Later: v1.4.x

### `<news:keywords>` sources

Allow editors to choose the source for `<news:keywords>`: post tags,
categories, or a dedicated Keywords custom taxonomy. Currently hardcoded
to post tags.

**Implementation notes:**
- New option in `gns_news_tags`: `keywords_source` — `'tags'`, `'categories'`,
  or `'taxonomy'`.
- New settings field on General tab.
- `views/feed-sitemap-news.php` resolves keywords based on the setting.

---

### `<news:access>`

Per-post `<news:access>` element (`Subscription` / `Registration`) for
paywalled or registration-gated content. Google uses this to correctly
label the article in News results.

**ChatGPT findings:**
- Google requires that content must not be publicly accessible before
  the `access` type justifies it.
- Pairs with embargo: embargoed posts should not carry `<news:access>` until live.

**Implementation notes:**
- New post meta key: `_gns_access`
- Dropdown in meta box: None / Subscription / Registration.
- `views/feed-sitemap-news.php` emits `<news:access>` when set.

---

### `Last-Modified` HTTP header

Serve a `Last-Modified` response header on the sitemap feed using the
most recent `post_modified_gmt` in the current result set.

**Implementation notes:**
- Hook into `gns_sitemap_loaded` or add a filter to `nocache_headers`.
- Query the max `post_modified_gmt` from the current feed result set.
- Format as RFC 7231: `Last-Modified: Thu, 06 Mar 2026 12:00:00 GMT`.

---

## Deferred: Not recommended

### Breaking news flag

**ChatGPT verdict:** Not recommended. Feed position does not affect crawl
priority. No schema property exists for breaking news. High risk of editor
misuse causing ping spam and potential throttling.

**Status:** Dropped from roadmap.

---

### GSC API integration (sitemap submission + URL inspection)

**ChatGPT verdict:**
- OAuth 2.0 flow is complex inside WP admin. Significant maintenance burden.
- URL Inspection API limited to one request per URL per day — caching
  required, rate limiting in multi-editor environments is complex.
- Phase 2 only. Not worth OAuth burden until core features are mature.

**Status:** Deferred to post-v2.0. Evaluate when plugin has a stable user base.

---

## Architecture notes

### Version numbering

- `MAJOR.MINOR.PATCH` — Semantic Versioning.
- `PATCH` bumps for bug fixes and small additions with no DB schema changes.
- `MINOR` bumps for new features or any DB schema change.
- `MAJOR` reserved for breaking API or schema changes.

### Database schema versioning

Table schema version stored in `gns_ping_log_schema` option (integer).
Current schema version: `1`.
Bump when altering `gns_ping_log` column definitions or adding tables.

### CSS tokens

All design tokens on `.gns-root`. Adding new semantic colours:
follow the pattern `--gns-{name}` and `--gns-{name}-light`. Current
named tokens: `accent`, `text`, `text-strong`, `text-muted`, `surface`,
`border`, `radius`, `focus-ring`, `success`, `danger`, `warning`, `teal`.

### Autoloader

`GNS\Foo\Bar_Baz` → `inc/foo/class-bar-baz.php`. No composer required.
Admin-only classes live under `GNS\Admin\` → `inc/admin/class-*.php`.

### Hooks reference

| Hook | Type | Since | Description |
|---|---|---|---|
| `gns_install` | action | 1.0.0 | Fires after fresh install defaults are written |
| `gns_upgrade` | action | 1.0.0 | Fires after upgrade migration; arg: `$db_version` |
| `gns_sitemap_loaded` | action | 1.0.0 | Fires on sitemap feed request |
| `gns_generator` | action | 1.0.0 | Inject into XML output (generator comment) |
| `gns_urlset` | action | 1.0.0 | Inside `<urlset>` opening tag |
| `gns_news_tags_inner` | action | 1.0.0 | Inside `<news:news>` block per URL |
| `gns_news_tags_after` | action | 1.0.0 | After `</news:news>` per URL |
| `gns_news_url_after` | action | 1.0.0 | After `</url>` per URL |
| `gns_before_settings_tabs` | action | 1.2.1 | Before tab nav in settings page |
| `gns_embargo_lift` | action | 1.2.2 | WP-Cron: fires at embargo lift time; arg: `$post_id` |
| `gns_ping_log_purge` | action | 1.2.0 | WP-Cron daily: purges old ping log entries |
| `gns_news_request` | filter | 1.0.0 | Modify sitemap WP_Query request vars |
| `gns_news_post_types` | filter | 1.0.0 | Override tracked post types array |
| `gns_news_hours_old` | filter | 1.0.0 | Override post age window (hours) |
| `gns_news_entry_url` | filter | 1.0.0 | Modify per-entry URL |
| `gns_news_excluded` | filter | 1.0.0 | Override per-post exclusion; args: `$excluded`, `$post_id` |
| `gns_news_publication_name` | filter | 1.0.0 | Modify publication name; args: `$name`, `$post_id`, `$post_type` |
| `gns_news_language` | filter | 1.0.0 | Modify language code; args: `$lang`, `$post_id`, `$post_type` |
| `gns_news_title` | filter | 1.0.0 | Modify news title string |
| `gns_sitemap_news_url` | filter | 1.0.0 | Override sitemap URL |
| `gns_stylesheet_url` | filter | 1.0.0 | Override XSL stylesheet URL |
| `gns_schema_data` | filter | 1.1.0 | Modify full JSON-LD data array |
| `gns_schema_headline` | filter | 1.1.0 | Modify schema headline string |
| `gns_schema_url` | filter | 1.1.0 | Modify schema URL string |
| `gns_ping_log_retention_days` | filter | 1.2.0 | Override log retention window (days) |
| `gns_feed_status_query_args` | filter | 1.2.1 | Modify empty-feed check WP_Query args |
