=== Google News Sitemap ===
Contributors: MENJ
Tags: google news, sitemap, xml sitemap, news seo, structured data, schema, indexnow, json-ld
Requires at least: 5.5
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A focused Google News XML sitemap with NewsArticle JSON-LD schema markup, Google and IndexNow pinging, and per-post inclusion controls.

== Description ==

Google News Sitemap generates a standards-compliant Google News XML sitemap and provides everything a newsroom needs to maximise its presence in Google News and the Top Stories carousel — without the bloat of a general-purpose SEO plugin.

**What it does:**

* Generates a `/sitemap-news.xml` feed conforming to the [Google News Sitemap schema](https://support.google.com/news/publisher-center/answer/9606710).
* Injects `NewsArticle` JSON-LD structured data (or a sub-type of your choice) into singular post pages so Google can surface your content in Top Stories.
* Pings Google and IndexNow the moment a post is published so crawlers pick it up within seconds.
* Lets editors exclude individual posts from the sitemap directly from the post edit screen.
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

**Developer-friendly:**

* Clean `GNS\` namespace, PSR-4-style autoloader.
* All colours defined as CSS custom properties — easily overridden.
* Extensive action and filter hooks throughout (`gns_news_request`, `gns_news_excluded`, `gns_schema_data`, `gns_sitemap_news_url`, and more).
* `GNS_PUBLICATION_NAME` constant for programmatic publication name override.
* Polylang and WPML compatible.
* Nginx Helper cache-purge integration.

== Installation ==

1. Upload the `google-news-sitemap` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** screen.
3. Go to **Settings → Google News Sitemap** to configure.
4. Submit your sitemap URL (`https://yourdomain.com/sitemap-news.xml`) to [Google Search Console](https://search.google.com/search-console).

**Requirements:**

* Pretty permalinks must be enabled (Settings → Permalinks — any structure other than Plain).
* Your site must be approved as a Google News publisher for the sitemap to be crawled by the News bot.

== Frequently Asked Questions ==

= Where is my sitemap? =

At `https://yourdomain.com/sitemap-news.xml`. A "View sitemap" link is shown at the top of the settings page. The sitemap URL is also appended to your `robots.txt` automatically.

= Why are some posts missing from the sitemap? =

Google News only accepts posts published within the last 48 hours by default. You can extend this window up to 168 hours (7 days) under **Settings → Google News Sitemap → Advanced**. Posts can also be excluded individually using the **Google News** meta box on the post edit screen.

= How do I set up IndexNow? =

1. Go to **Settings → Google News Sitemap → Pinging** and enable IndexNow.
2. Click **Generate** to create a random API key, or paste your own.
3. Save Changes.
4. Create a plain text file named `{your-key}.txt` at the root of your site containing only your key. Most hosts let you upload this via FTP or the File Manager.

= Can I use a different article type for Schema? =

Yes. Go to **Settings → Google News Sitemap → Schema** and choose from `NewsArticle`, `ReportageNewsArticle`, `AnalysisNewsArticle`, `ReviewNewsArticle`, `OpinionNewsArticle`, or `BackgroundNewsArticle`. All are valid Google-supported sub-types.

= Will this conflict with Yoast SEO or Rank Math? =

The plugin does not output duplicate sitemaps — it disables WordPress core sitemaps and leaves third-party sitemap implementations to those plugins. If you want this plugin to handle your Google News sitemap specifically, disable Google News sitemap output in your SEO plugin. The schema output reads Yoast and Rank Math description meta when present.

= Can I override the publication name in code? =

Yes. Define `GNS_PUBLICATION_NAME` in `wp-config.php`:

`define( 'GNS_PUBLICATION_NAME', 'My Publication' );`

This disables the publication name field in the admin.

= The sitemap shows in my browser but Google Search Console reports errors. =

Common causes: (1) your site is not yet approved as a Google News publisher; (2) the post-age window excludes all current posts; (3) a caching plugin is serving a stale XML response — the plugin sets `DONOTCACHEPAGE` and `Cache-Control: no-store` but some caches ignore these. Try adding `/sitemap-news.xml` to your cache exclusion list.

== Screenshots ==

1. Settings page — General tab (publication name, post types, category filter).
2. Settings page — Pinging tab (Google ping and IndexNow with key generator).
3. Settings page — Schema tab (article type selector and publisher logo).
4. Settings page — Advanced tab (post age window).
5. Post edit screen — Google News meta box with exclusion checkbox and manual ping button.
6. Browser preview of the XML sitemap (XSL stylesheet applied).

== Changelog ==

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
* **Improved:** Publication date now uses `post_modified_gmt` when newer than `post_date_gmt` so corrections are surfaced faster.
* **Improved:** Sitemap XML now properly indented for readability and debugging.
* **Improved:** Admin JS enqueued on post edit screens as well as the settings page.
* **Improved:** All new UI strings passed via `wp_localize_script` — no PHP in JS.
* **Improved:** CSS extended with schema type radio-card list, IndexNow key row, monospace input style, and ping feedback badges.
* **Improved:** Uninstall routine cleans up `_gns_last_ping` and `_gns_last_ping_results` post meta.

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

== Future Updates ==

The following features are planned for upcoming releases, focused exclusively on Google News SEO optimisation:

* **`<news:keywords>` sources** — Choose to populate the keywords tag from post tags, categories, or a dedicated Keywords taxonomy, rather than post tags alone.
* **Keywords taxonomy** — A native Keywords taxonomy for managing news keywords independently of tags and categories.
* **`<news:stock_tickers>`** — Stock tickers element in the sitemap feed for financial news publishers, managed via a dedicated Stock Tickers taxonomy.
* **`<news:access>`** — Mark paywalled or registration-gated articles with `Subscription` or `Registration` so Google labels them correctly in News results.
* **Ping log** — A site-wide log of every ping to Google and IndexNow, recording the exact timestamp, target service, HTTP response code, and post URL, viewable from the settings page.
* **`Last-Modified` HTTP header** — Serve a `Last-Modified` header on the sitemap response so Google's crawler can skip re-fetching an unchanged feed.
* **Empty feed warning** — Admin notice when the feed contains zero posts, helping catch misconfiguration before Google Search Console reports it.
* **Per-post publication name override** — Allow the `<news:name>` value to be set individually per post, for multilingual or multi-brand setups.

== Upgrade Notice ==

= 1.1.0 =
Adds NewsArticle JSON-LD schema markup, Google and IndexNow pinging, `<news:keywords>` from post tags, and `<image:image>` for featured images. Google ping and JSON-LD schema are enabled by default on upgrade — review Settings → Google News Sitemap → Schema and Pinging after updating.
