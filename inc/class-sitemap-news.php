<?php
/**
 * Google News Sitemap Server
 *
 * @package GoogleNewsSitemap
 */

namespace GNS;

/**
 * Handles the live Google News sitemap feed request.
 */
class Sitemap_News {

	/**
	 * Feed / URL slug.
	 *
	 * @var string
	 */
	private $slug = 'sitemap-news';

	/**
	 * Constructor — attach WordPress hooks.
	 */
	public function __construct() {
		// Intercept the feed request.
		add_filter( 'request', array( $this, 'filter_request' ), 0 );

		// No-cache headers for news feeds (Google requires fresh content).
		add_filter( 'nocache_headers', array( $this, 'nocache_headers' ) );

		// Language string parser.
		add_filter( 'gns_news_language', array( $this, 'parse_language_string' ), 99 );

		// Inject sitemap URL into robots.txt.
		add_filter( 'robots_txt', array( $this, 'robots_txt' ), 9 );

		// Nginx Helper purge support.
		add_filter( 'rt_nginx_helper_purge_urls', array( $this, 'nginx_helper_purge_urls' ) );

		// Polylang compatibility.
		if ( $this->plugin_active( 'polylang/polylang.php' ) || $this->plugin_active( 'polylang-pro/polylang.php' ) ) {
			add_filter( 'gns_news_request',          array( 'GNS\\Compat\\Polylang', 'filter_request' ) );
			add_filter( 'gns_news_publication_name', array( 'GNS\\Compat\\Polylang', 'news_name' ), 10, 2 );
			add_filter( 'gns_news_language',         array( 'GNS\\Compat\\Polylang', 'post_language_filter' ), 10, 2 );
		}

		// WPML compatibility.
		if ( $this->plugin_active( 'sitepress-multilingual-cms/sitepress.php' ) ) {
			add_filter( 'gns_sitemap_news_url', array( 'GNS\\Compat\\WPML', 'convert_url' ) );
			add_filter( 'robots_txt', array( 'GNS\\Compat\\WPML', 'sitemap_news_robots' ), 9 );
		}
	}

	// -------------------------------------------------------------------------
	// Request handling
	// -------------------------------------------------------------------------

	/**
	 * Detect and handle a news sitemap feed request.
	 *
	 * @param array $request WordPress query vars.
	 * @return array Modified query vars.
	 */
	public function filter_request( $request ) {
		// Run only once.
		if ( gns()->request_filtered_news ) {
			return $request;
		}
		gns()->request_filtered_news = true;

		if ( empty( $request['feed'] ) || 'sitemap-news' !== $request['feed'] ) {
			return $request;
		}

		// It is a news sitemap request.
		do_action( 'gns_sitemap_loaded' );

		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		defined( 'DONOTCACHEDB' )   || define( 'DONOTCACHEDB',   true );

		add_action( 'do_feed_sitemap-news', array( $this, 'load_template' ), 10, 2 );

		$request['post_status']   = 'publish';
		$request['no_found_rows'] = true;

		$request = apply_filters( 'gns_news_request', $request );

		$request['cache_results'] = false;

		// Post types.
		$options              = (array) get_option( 'gns_news_tags' );
		$post_types           = ! empty( $options['post_type'] ) ? (array) $options['post_type'] : array( 'post' );
		$post_types           = apply_filters( 'gns_news_post_types', $post_types );
		$request['post_type'] = $post_types;

		// Category filter.
		if ( ! empty( $options['categories'] ) && is_array( $options['categories'] ) ) {
			$request['cat'] = implode( ',', $options['categories'] );
		}

		add_filter( 'post_limits', array( $this, 'post_limits' ) );
		add_filter( 'posts_where', array( $this, 'posts_where' ) );

		return $request;
	}

	/**
	 * Load the news sitemap feed template.
	 */
	public function load_template() {
		$template = 'sitemap-news.php';

		if ( ! locate_template( $template, true ) ) {
			$file = GNS_DIR . '/views/feed-' . $template;
			if ( file_exists( $file ) ) {
				load_template( $file );
			}
		}
	}

	// -------------------------------------------------------------------------
	// Query modifiers
	// -------------------------------------------------------------------------

	/**
	 * Cap result set at 1 000 posts (Google News limit).
	 *
	 * @return string SQL LIMIT clause.
	 */
	public function post_limits() {
		return 'LIMIT 0, 1000';
	}

	/**
	 * Restrict posts to the last N hours (default 48).
	 *
	 * @param string $where Existing SQL WHERE clause.
	 * @return string Modified WHERE clause.
	 */
	public function posts_where( $where = '' ) {
		$hours  = (int) apply_filters( 'gns_news_hours_old', 48 );
		$hours  = \GNS\sanitize_number( $hours, 1, 168, 0 );
		$where .= " AND post_date_gmt > '" . gmdate( 'Y-m-d H:i:s', strtotime( '-' . $hours . ' hours' ) ) . "'";
		return $where;
	}

	// -------------------------------------------------------------------------
	// URL helpers
	// -------------------------------------------------------------------------

	/**
	 * Public URL for the news sitemap.
	 *
	 * @return string
	 */
	public function get_sitemap_url() {
		$basename    = gns()->using_permalinks() ? 'sitemap-news.xml' : '?feed=sitemap-news';
		$sitemap_url = apply_filters( 'gns_sitemap_news_url', home_url( $basename ) );
		return esc_url( $sitemap_url );
	}

	// -------------------------------------------------------------------------
	// Filters / hooks
	// -------------------------------------------------------------------------

	/**
	 * Append Cache-Control: no-store to nocache headers.
	 *
	 * @param array $headers Existing headers.
	 * @return array
	 */
	public function nocache_headers( $headers ) {
		$headers['Cache-Control'] .= ', no-store';
		return $headers;
	}

	/**
	 * Parse a locale string into a two-letter ISO 639-1 code.
	 *
	 * @param string $lang Raw language string.
	 * @return string
	 */
	public function parse_language_string( $lang ) {
		$lang = strtolower( wp_strip_all_tags( convert_chars( $lang ) ) );
		$lang = str_replace( '_', '-', $lang );

		if ( strpos( $lang, '-' ) !== false ) {
			if ( 0 === strpos( $lang, 'zh' ) ) {
				$lang = ( strpos( $lang, 'hk' ) || strpos( $lang, 'tw' ) || strpos( $lang, 'hant' ) )
					? 'zh-tw' : 'zh-cn';
			} else {
				$parts = explode( '-', $lang );
				$lang  = $parts[0];
			}
		}

		return substr( $lang, 0, 2 );
	}

	/**
	 * Append the sitemap URL to robots.txt.
	 *
	 * @param string $output Existing robots.txt content.
	 * @return string
	 */
	public function robots_txt( $output ) {
		return $output . PHP_EOL . 'Sitemap: ' . $this->get_sitemap_url() . PHP_EOL;
	}

	/**
	 * Register the sitemap URL with Nginx Helper for cache purging.
	 *
	 * @param array $urls Existing purge URLs.
	 * @return array
	 */
	public function nginx_helper_purge_urls( $urls = array() ) {
		$urls[] = '/sitemap-news.xml';
		return $urls;
	}

	// -------------------------------------------------------------------------
	// Utilities
	// -------------------------------------------------------------------------

	/**
	 * Check whether a plugin is active.
	 *
	 * @param string $plugin Plugin file path relative to plugins dir.
	 * @return bool
	 */
	private function plugin_active( $plugin ) {
		return in_array( $plugin, (array) get_option( 'active_plugins', array() ), true );
	}
}
