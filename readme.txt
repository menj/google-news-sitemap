=== Google News Sitemap ===
Contributors: MENJ
Tags: google news, sitemap, xml sitemap, news seo, structured data, schema, indexnow, json-ld
Requires at least: 5.5
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A focused Google News XML sitemap with NewsArticle JSON-LD schema markup, Google and IndexNow pinging, and per-post inclusion controls.

== Description ==

Google News Sitemap generates a standards-compliant Google News XML sitemap and provides everything a newsroom needs to maximise its presence in Google News and the Top Stories carousel — without the bloat of a general-purpose SEO plugin.

**What it does:**

* Generates a `/sitemap-news.xml` feed conforming to the [Google News Sitemap schema](https://support.google.com/news/publisher-center/answer/9606710).
* Injects `NewsArticle` JSON-LD structured data (or a sub-type of your choice) into singular post pages so Google can surface your content in Top Stories.
* Pings Google and IndexNow the moment a post is published so crawlers pick it up within seconds.
* Logs every outbound ping with HTTP response codes, trigger type, and timestamps — viewable from the Ping Log tab.
* Validates the live feed against Google News schema requirements on demand from the Validator tab.
* Lets editors exclude individual posts from the sitemap, or set an embargo datetime to suppress a post until a specific UTC time.
* Warns you on the settings page when the feed is empty before Google Search Console reports it.
* Appends the sitemap URL to `robots.txt` automatically.

**Sitemap features:**

* Includes `<news:publication>`, `<news:publication_date>`, `<news:title>`, and `<news:keywords>` (populated from post tags).
* Includes `<image:image>` blocks for featured images to improve visual surfacing in Google News.
* Uses `post_modified_gmt` when newer than `post_date_gmt` so corrections and updates are crawled faster.
* Caps the feed at 1,000 URLs (Google News maximum).
* Configurable post-age window (default 48 hours; up to 7 days).
* Category filtering — include only posts from selected categories.
* Multi-post-type support.
* Disables WordPress core XML sitemaps to avoid conflicts.
* XSL stylesheet for human-readable browser preview.
* `X-Robots-Tag: noindex, follow` and `Cache-Control: no-store` headers served automatically.

**Schema markup:**

* Injects a `<script type="application/ld+json">` block on singular posts.
* Selectable article sub-type: `NewsArticle`, `ReportageNewsArticle`, `AnalysisNewsArticle`, `ReviewNewsArticle`, `OpinionNewsArticle`, or `BackgroundNewsArticle`.
* Automatically populates `headline`, `url`, `datePublished`, `dateModified`, `author`, `publisher`, `image`, `description`, and `keywords`.
* Reads description from Yoast SEO or Rank Math meta fields when present, falling back to excerpt then auto-trimmed content.
* Publisher logo field with site-icon fallback suggestion.

**Pinging:**

* Google sitemap ping (`google.com/ping`) fired at `shutdown` — never slows the post-save request.
* IndexNow submission to `api.indexnow.org` (read by Bing, Yandex, and other participating engines).
* Built-in key generator (cryptographically random, 32-character hex) and one-click copy.
* 5-minute cooldown prevents hammering during bulk publish operations.
* Manual "Ping now" button in the post meta box with live AJAX feedback.
* Last-ping timestamp displayed per post.
* Full ping log with per-service stats, filter controls, and 30-day auto-purge.

**Editorial workflow:**

* Per-post exclusion checkbox in the Google News meta box on the post edit screen.
* Embargo field: suppress a post from the sitemap and pings until a specified UTC datetime. WP-Cron automatically lifts the embargo and fires pings at the exact lift time.
* Manual Ping now button disabled with tooltip while an embargo is active.

**Diagnostics:**

* Feed Validator tab: on-demand server-side validation of the live sitemap against 11 Google News schema requirements, with pass/warn/fail results per check.
* Empty feed warning: amber banner on the settings page when no posts fall within the configured age window, with a direct link to the relevant setting.
* Ping log: paginated table of every outbound ping with HTTP response code, service, trigger type (auto/manual), and UTC timestamp.

**Developer-friendly:**

* Clean `GNS\` namespace, PSR-4-style autoloader.
* All colours defined as CSS custom properties — easily overridden.
* Extensive action and filter hooks throughout (`gns_news_request`, `gns_news_excluded`, `gns_schema_data`, `gns_sitemap_news_url`, and more).
* `GNS_PUBLICATION_NAME` constant for programmatic publication name override.
* Polylang and WPML compatible.
* Nginx Helper cache-purge integration.

== Installation ==

1. Upload the `google-news-sitemap` folder to `/wp-content/plugins/`, or install directly from the WordPress Plugins screen by searching for "Google News Sitemap".
2. Activate the plugin through the **Plugins** screen.
3. Go to **Settings → Google News Sitemap → General** and enter your publication name exactly as it is registered in Google News Publisher Center.
4. Select the post types and categories you want included in the feed.
5. Go to the **Pinging** tab and enable Google ping. If you use IndexNow, enable it, generate or paste your API key, and save.
6. Go to the **Validator** tab and click **Validate feed** to confirm your sitemap is well-formed before submitting to Google.
7. Submit your sitemap URL (`https://yourdomain.com/sitemap-news.xml`) to [Google Search Console](https://search.google.com/search-console).

**Requirements:**

* WordPress 5.5 or higher.
* PHP 7.4 or higher.
* Pretty permalinks must be enabled (**Settings → Permalinks** — any structure other than Plain).
* Your site must be registered and approved as a Google News publisher in [Google News Publisher Center](https://publishercenter.google.com) for the sitemap to be crawled by the News bot.

**IndexNow key file (required for IndexNow):**

After saving your IndexNow API key, create a plain text file named `{your-key}.txt` at the root of your domain containing only the key on a single line. For example, if your key is `abc123`, the file at `https://yourdomain.com/abc123.txt` must contain only `abc123`. Most hosts allow this via FTP or the File Manager in cPanel.

== Frequently Asked Questions ==

= Where is my sitemap? =

At `https://yourdomain.com/sitemap-news.xml`. A "View sitemap" link is shown at the top of the settings page. The sitemap URL is also injected into your `robots.txt` automatically as a `Sitemap:` directive.

= Why are some posts missing from the sitemap? =

The feed only includes posts published within the configured age window, which defaults to 48 hours. You can extend this up to 168 hours (7 days) under **Settings → Google News Sitemap → Advanced**. Other reasons a post may be absent: it has been manually excluded via the **Google News** meta box on the post edit screen, it belongs to a post type or category not selected in General settings, or an active embargo is suppressing it until its lift datetime.

= What is the Embargo field in the post meta box? =

The Embargo field lets you suppress a post from the sitemap and prevent pings from firing until a specified UTC date and time. This is useful for coordinated news releases or content that must not be publicly discoverable before a set time. Once the embargo lifts, the post enters the feed on the next sitemap request and pings are fired automatically via WP-Cron. If the datetime you set is in the past when you save, the embargo is treated as already lifted.

= How do I validate my feed? =

Go to **Settings → Google News Sitemap → Validator** and click **Validate feed**. The validator fetches your live sitemap server-side and runs 11 checks against Google News schema requirements, reporting each as pass, warning, or fail. Run this after initial setup and after any major settings change.

= What does the empty feed warning mean? =

An amber banner appears on the settings page when your sitemap would currently contain zero posts — meaning no published posts fall within the configured age window. This is a common misconfiguration that Google Search Console will eventually surface as an error. Click the link in the banner to review your General settings and adjust the age window or post type selection.

= How do I read the Ping Log? =

Go to **Settings → Google News Sitemap → Ping Log**. The stats strip at the top shows aggregate counts for Google and IndexNow pings. The table below lists every outbound ping with the post title, service, HTTP response code, success or failure status, whether it was triggered automatically or manually, and the UTC timestamp. Use the filter dropdowns to narrow by service, trigger type, or result. Log entries are auto-purged after 30 days.

= My pings are showing as failed in the Ping Log. What should I check? =

An HTTP code of `0` means the request did not reach the endpoint — check that your server can make outbound HTTPS requests. A `4xx` code from Google usually means the sitemap URL is not publicly accessible. A `4xx` from IndexNow often means your API key file is missing or does not match the key saved in settings. A `5xx` from either service is a temporary server-side issue — the next publish event will retry automatically.

= How do I set up IndexNow? =

1. Go to **Settings → Google News Sitemap → Pinging** and enable IndexNow.
2. Click **Generate** to create a cryptographically random API key, or paste your own 32-character hex key.
3. Click **Save Changes**.
4. Create a plain text file named `{your-key}.txt` at the root of your site containing only your key on a single line. Upload it via FTP or your host's File Manager.
5. Verify by visiting `https://yourdomain.com/{your-key}.txt` in a browser — it should display only the key.

= Can I use a different article type for Schema? =

Yes. Go to **Settings → Google News Sitemap → Schema** and select from `NewsArticle`, `ReportageNewsArticle`, `AnalysisNewsArticle`, `ReviewNewsArticle`, `OpinionNewsArticle`, or `BackgroundNewsArticle`. All are valid schema.org sub-types supported by Google. The distinction is semantic — choose the type that most accurately describes the majority of your content.

= Will this conflict with Yoast SEO or Rank Math? =

The plugin does not output duplicate sitemaps. It disables WordPress core XML sitemaps and leaves general sitemap output to your SEO plugin. If your SEO plugin has a dedicated Google News sitemap feature, disable that feature and let this plugin handle it. The schema output reads Yoast SEO (`_yoast_wpseo_metadesc`) and Rank Math (`rank_math_description`) meta fields for the article description when present.

= Can I override the publication name in code? =

Yes. Define `GNS_PUBLICATION_NAME` in `wp-config.php`:

`define( 'GNS_PUBLICATION_NAME', 'My Publication' );`

This takes priority over the admin field and disables the field in the settings UI. The name must match exactly what is registered in Google News Publisher Center — a mismatch can silently prevent your content from appearing in News results.

= The sitemap shows in my browser but Google Search Console reports errors. =

Common causes: (1) your site is not yet approved as a Google News publisher in Publisher Center; (2) the post-age window excludes all current posts — check the empty feed warning on the settings page; (3) your publication name does not match the name registered in Publisher Center; (4) a caching plugin is serving a stale XML response — the plugin sets `DONOTCACHEPAGE` and `Cache-Control: no-store`, but some caches ignore these; add `/sitemap-news.xml` to your cache exclusion list. Use the **Validator** tab to rule out structural XML issues before investigating further.

= Does this plugin work with multisite? =

The plugin operates per-site. On a WordPress multisite network, activate it on each site individually and configure the publication name, post types, and pinging settings per site. Network-wide sitemap aggregation is not currently supported.

= How do I exclude a specific post from the sitemap? =

Open the post in the editor, find the **Google News** meta box in the sidebar (or below the editor), and tick **Exclude from Google News Sitemap**. Save or update the post. The post will be removed from the feed on the next sitemap request.

== Screenshots ==

1. Settings page — General tab (publication name, post types, category filter).
2. Settings page — Pinging tab (Google ping and IndexNow with key generator).
3. Settings page — Schema tab (article type selector and publisher logo).
4. Settings page — Advanced tab (post age window).
5. Settings page — Ping Log tab (stats strip, filter controls, paginated table).
6. Settings page — Validator tab (on-demand feed validation with check results).
7. Post edit screen — Google News meta box with exclusion checkbox, embargo field, and manual ping button.
8. Browser preview of the XML sitemap (XSL stylesheet applied).

== Changelog ==

= 1.2.2 =
* **New:** Embargoed publish — per-post `datetime-local` field in the meta box suppresses a post from the sitemap and pings until a specified UTC datetime.
* **New:** Embargo is enforced via the `gns_news_excluded` filter — transparent, no checkbox interaction required.
* **New:** WP-Cron lift event (`gns_embargo_lift`) fires at the exact embargo datetime to clear the meta and immediately ping the post.
* **New:** Manual Ping Now button disabled with tooltip while embargo is active.
* **New:** Live status indicator in meta box: active (red lock + lift time), lifted (green unlock), or none.
* **Fixed:** Auto-pings now correctly suppressed while embargo is active.

= 1.2.1 =
* **New:** Empty feed warning — amber banner on the settings page when no posts fall within the configured age window.
* **New:** Warning is scoped to the plugin settings page only (not a global WP admin notice).
* **New:** Warning result cached for 1 hour; cache invalidated automatically when any plugin setting is saved.
* **New:** Warning links directly to General settings to assist with misconfiguration resolution.

= 1.2.0 =
* **New:** Ping Log — every outbound ping to Google and IndexNow is now recorded in a custom database table (`gns_ping_log`).
* **New:** Ping Log tab in settings with stats strip, filter controls (service, trigger, result), and paginated table.
* **New:** Log entries record: post title, post URL, service, HTTP response code, success/failure, trigger type (auto/manual), UTC timestamp.
* **New:** Automatic log purge via daily WP-Cron; default retention 30 days (filterable via `gns_ping_log_retention_days`).
* **New:** Clear log button with confirmation dialog.
* **New:** Feed Validator tab — on-demand server-side validation of the live sitemap against Google News schema requirements (11 checks).
* **New:** Validator checks: HTTP accessibility, XML validity, namespace declarations, URL count, empty `<loc>`, publication block, publication name, publication date, future dates, title, and publication name configuration.
* **Improved:** Ping log entries distinguish between automatic and manual pings via `triggered_by` column.
* **Improved:** `--gns-teal` and `--gns-teal-light` CSS tokens added for IndexNow branding consistency.

= 1.1.0 =
* **New:** NewsArticle JSON-LD structured data injected into singular post pages (Schema tab).
* **New:** Six selectable article sub-types: `NewsArticle`, `ReportageNewsArticle`, `AnalysisNewsArticle`, `ReviewNewsArticle`, `OpinionNewsArticle`, `BackgroundNewsArticle`.
* **New:** Publisher logo field in Schema settings; falls back to site icon when blank.
* **New:** Schema description reads Yoast SEO and Rank Math meta fields when present.
* **New:** Google sitemap ping on post publish (Pinging tab).
* **New:** IndexNow submission on post publish with built-in key generator and copy-to-clipboard.
* **New:** Manual "Ping now" button in post meta box with live AJAX feedback and last-ping timestamp.
* **New:** `<news:keywords>` populated from post tags in the sitemap feed.
* **New:** `<image:image>` block added for featured images (`image:` namespace declared).
* **New:** Card-based settings layout, toggle switches for all boolean settings, tab icons, responsive admin UI.
* **Fixed:** Plugin activation now immediately writes all option defaults to the database.
* **Improved:** Publication date uses `post_modified_gmt` when newer for faster correction surfacing.
* **Improved:** All CSS design tokens scoped to `.gns-root` — zero global WP admin colour overrides.

= 1.0.0 =
* Initial release.
* Google News XML sitemap at `/sitemap-news.xml` with `<news:news>` tags.
* Configurable publication name, post types, and category filter.
* Per-post exclusion meta box.
* Configurable post-age window (1–168 hours, default 48).
* XSL stylesheet for browser preview.
* `robots.txt` injection.
* Polylang and WPML compatibility.
* Nginx Helper cache-purge integration.
* `GNS_PUBLICATION_NAME` constant support.
* `X-Robots-Tag: noindex, follow` and no-cache headers.
* WordPress core XML sitemaps disabled automatically.

== Upgrade Notice ==

= 1.2.2 =
Adds per-post embargo: suppress a post from the sitemap and pings until a specified UTC datetime, with automatic lift via WP-Cron.

= 1.2.1 =
Adds an empty feed warning on the settings page when no posts fall within the configured age window. No database changes.

= 1.2.0 =
Adds a persistent ping log (new database table `gns_ping_log`), automatic daily log purge, and an on-demand feed validator. The ping log table is created automatically on upgrade — no manual steps required.

= 1.1.0 =
Adds NewsArticle JSON-LD schema, Google and IndexNow pinging, `<news:keywords>`, `<image:image>` for featured images, a fully card-based admin UI with toggle switches, and a fix ensuring pinging works immediately after activation without requiring a settings page visit.
