<?php
/**
 * Admin: Feed Validator
 *
 * Fetches the live sitemap-news.xml and validates it against
 * Google News Sitemap schema requirements.
 *
 * Runs on demand via AJAX — results are not persisted.
 *
 * @package GoogleNewsSitemap
 */

namespace GNS\Admin;

/**
 * Feed validator: fetches, parses, and validates the live News sitemap.
 */
class Validator {

	// -------------------------------------------------------------------------
	// Boot
	// -------------------------------------------------------------------------

	/**
	 * Register the AJAX handler.
	 */
	public static function init() {
		add_action( 'wp_ajax_gns_run_validator', array( __CLASS__, 'ajax_run' ) );
	}

	// -------------------------------------------------------------------------
	// AJAX entry point
	// -------------------------------------------------------------------------

	/**
	 * Handle the AJAX validation request.
	 * Runs server-side so there are no CORS or auth issues fetching the feed.
	 */
	public static function ajax_run() {
		check_ajax_referer( 'gns_run_validator', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'google-news-sitemap' ) ), 403 );
		}

		$results = self::run();
		wp_send_json_success( $results );
	}

	// -------------------------------------------------------------------------
	// Core validation
	// -------------------------------------------------------------------------

	/**
	 * Fetch the sitemap and run all checks.
	 *
	 * @return array {
	 *   @type string $url          Sitemap URL that was validated.
	 *   @type string $status       Overall status: 'pass', 'warn', 'fail'.
	 *   @type int    $url_count    Number of <url> entries found.
	 *   @type array  $checks       Individual check results.
	 * }
	 */
	public static function run() {
		$sitemap_url = gns()->sitemap_news->get_sitemap_url();

		// ── Fetch ─────────────────────────────────────────────────────────────
		$response = wp_remote_get( $sitemap_url, array(
			'timeout'    => 20,
			'user-agent' => 'GoogleNewsSitemapValidator/' . GNS_VERSION . ' (WordPress/' . get_bloginfo( 'version' ) . ')',
			'sslverify'  => true,
		) );

		$checks = array();

		// Connectivity check.
		if ( is_wp_error( $response ) ) {
			$checks[] = self::check(
				'fetch',
				'fail',
				__( 'Feed not reachable', 'google-news-sitemap' ),
				sprintf(
					/* translators: %s: error message */
					__( 'Could not fetch the sitemap: %s', 'google-news-sitemap' ),
					$response->get_error_message()
				)
			);
			return self::result( $sitemap_url, $checks, 0 );
		}

		$http_code = wp_remote_retrieve_response_code( $response );
		$body      = wp_remote_retrieve_body( $response );

		// HTTP status check.
		if ( 200 !== (int) $http_code ) {
			$checks[] = self::check(
				'http_status',
				'fail',
				__( 'HTTP error', 'google-news-sitemap' ),
				sprintf(
					/* translators: %d: HTTP status code */
					__( 'Sitemap returned HTTP %d. It must be publicly accessible and return HTTP 200.', 'google-news-sitemap' ),
					$http_code
				)
			);
			return self::result( $sitemap_url, $checks, 0 );
		}

		$checks[] = self::check(
			'http_status',
			'pass',
			__( 'Feed accessible', 'google-news-sitemap' ),
			sprintf(
				/* translators: %s: sitemap URL */
				__( 'Sitemap returned HTTP 200 at %s', 'google-news-sitemap' ),
				$sitemap_url
			)
		);

		// ── Parse XML ─────────────────────────────────────────────────────────
		libxml_use_internal_errors( true );
		$dom = new \DOMDocument();
		$dom->loadXML( $body, LIBXML_NOWARNING | LIBXML_NOERROR );
		$xml_errors = libxml_get_errors();
		libxml_clear_errors();

		if ( ! empty( $xml_errors ) ) {
			$messages = array_map( function( $e ) {
				return trim( $e->message );
			}, $xml_errors );
			$checks[] = self::check(
				'xml_parse',
				'fail',
				__( 'XML parse errors', 'google-news-sitemap' ),
				implode( ' | ', array_unique( $messages ) )
			);
			return self::result( $sitemap_url, $checks, 0 );
		}

		$checks[] = self::check(
			'xml_parse',
			'pass',
			__( 'Valid XML', 'google-news-sitemap' ),
			__( 'Feed parses without errors.', 'google-news-sitemap' )
		);

		// ── Namespaces ────────────────────────────────────────────────────────
		$ns_news  = 'http://www.google.com/schemas/sitemap-news/0.9';
		$ns_sm    = 'http://www.sitemaps.org/schemas/sitemap/0.9';

		$root = $dom->documentElement;

		if ( 'urlset' !== $root->localName ) {
			$checks[] = self::check(
				'root_element',
				'fail',
				__( 'Root element incorrect', 'google-news-sitemap' ),
				__( 'Root element must be <urlset>.', 'google-news-sitemap' )
			);
			return self::result( $sitemap_url, $checks, 0 );
		}

		$declared_ns = array();
		if ( $root->hasAttributes() ) {
			foreach ( $root->attributes as $attr ) {
				if ( 'xmlns' === $attr->prefix || 'xmlns' === $attr->nodeName ) {
					$declared_ns[] = $attr->nodeValue;
				}
			}
		}

		if ( ! in_array( $ns_news, $declared_ns, true ) ) {
			$checks[] = self::check(
				'namespace_news',
				'fail',
				__( 'Missing news namespace', 'google-news-sitemap' ),
				__( 'The xmlns:news="http://www.google.com/schemas/sitemap-news/0.9" declaration is required on <urlset>.', 'google-news-sitemap' )
			);
		} else {
			$checks[] = self::check(
				'namespace_news',
				'pass',
				__( 'News namespace declared', 'google-news-sitemap' ),
				__( 'xmlns:news correctly declared on <urlset>.', 'google-news-sitemap' )
			);
		}

		// ── URL count ─────────────────────────────────────────────────────────
		$xpath     = new \DOMXPath( $dom );
		$xpath->registerNamespace( 'sm',   $ns_sm );
		$xpath->registerNamespace( 'news', $ns_news );

		$url_nodes = $xpath->query( '//sm:url' );
		$url_count = $url_nodes ? $url_nodes->length : 0;

		if ( 0 === $url_count ) {
			$checks[] = self::check(
				'url_count',
				'warn',
				__( 'Feed is empty', 'google-news-sitemap' ),
				__( 'No <url> entries found. Either no posts fall within the age window, or all posts are excluded. Google Search Console may report this as an error.', 'google-news-sitemap' )
			);
		} elseif ( $url_count >= 1000 ) {
			$checks[] = self::check(
				'url_count',
				'warn',
				__( 'URL cap reached', 'google-news-sitemap' ),
				sprintf(
					/* translators: %d: URL count */
					__( '%d URLs found — at or above the 1,000 URL limit. Google ignores entries beyond 1,000. Consider narrowing your age window.', 'google-news-sitemap' ),
					$url_count
				)
			);
		} else {
			$checks[] = self::check(
				'url_count',
				'pass',
				__( 'URL count', 'google-news-sitemap' ),
				sprintf(
					/* translators: %d: URL count */
					__( '%d URL(s) found — within the 1,000 URL limit.', 'google-news-sitemap' ),
					$url_count
				)
			);
		}

		// ── Per-entry checks ──────────────────────────────────────────────────
		$missing_news_block  = 0;
		$missing_pub         = 0;
		$missing_pub_name    = 0;
		$missing_pub_date    = 0;
		$future_pub_date     = 0;
		$missing_title       = 0;
		$empty_loc           = 0;
		$total_news_entries  = 0;

		if ( $url_nodes ) {
			foreach ( $url_nodes as $url_node ) {
				$loc_nodes  = $xpath->query( 'sm:loc', $url_node );
				$loc        = $loc_nodes && $loc_nodes->length ? trim( $loc_nodes->item( 0 )->nodeValue ) : '';

				if ( empty( $loc ) ) {
					$empty_loc++;
				}

				$news_nodes = $xpath->query( 'news:news', $url_node );
				if ( ! $news_nodes || 0 === $news_nodes->length ) {
					// Entries without <news:news> are valid (e.g. homepage fallback).
					continue;
				}

				$total_news_entries++;
				$news_node = $news_nodes->item( 0 );

				// <news:publication>.
				$pub_nodes = $xpath->query( 'news:publication', $news_node );
				if ( ! $pub_nodes || 0 === $pub_nodes->length ) {
					$missing_pub++;
				} else {
					$pub_node  = $pub_nodes->item( 0 );
					$name_node = $xpath->query( 'news:name', $pub_node );
					if ( ! $name_node || 0 === $name_node->length || '' === trim( $name_node->item( 0 )->nodeValue ) ) {
						$missing_pub_name++;
					}
				}

				// <news:publication_date>.
				$date_nodes = $xpath->query( 'news:publication_date', $news_node );
				if ( ! $date_nodes || 0 === $date_nodes->length ) {
					$missing_pub_date++;
				} else {
					$date_val = trim( $date_nodes->item( 0 )->nodeValue );
					if ( strtotime( $date_val ) > time() + 60 ) {
						$future_pub_date++;
					}
				}

				// <news:title>.
				$title_nodes = $xpath->query( 'news:title', $news_node );
				if ( ! $title_nodes || 0 === $title_nodes->length || '' === trim( $title_nodes->item( 0 )->nodeValue ) ) {
					$missing_title++;
				}
			}
		}

		// Empty <loc> check.
		if ( $empty_loc > 0 ) {
			$checks[] = self::check(
				'empty_loc',
				'fail',
				__( 'Empty <loc> elements', 'google-news-sitemap' ),
				sprintf(
					/* translators: %d: count */
					_n( '%d <url> entry has an empty <loc>.', '%d <url> entries have empty <loc> elements.', $empty_loc, 'google-news-sitemap' ),
					$empty_loc
				)
			);
		}

		if ( $total_news_entries > 0 ) {
			// Publication block.
			if ( $missing_pub > 0 ) {
				$checks[] = self::check(
					'news_publication',
					'fail',
					__( 'Missing <news:publication>', 'google-news-sitemap' ),
					sprintf(
						/* translators: %1$d: affected count, %2$d: total */
						__( '%1$d of %2$d news entries are missing the required <news:publication> block.', 'google-news-sitemap' ),
						$missing_pub, $total_news_entries
					)
				);
			} else {
				$checks[] = self::check(
					'news_publication',
					'pass',
					__( '<news:publication> present', 'google-news-sitemap' ),
					sprintf(
						/* translators: %d: total news entries */
						__( 'All %d news entries have a <news:publication> block.', 'google-news-sitemap' ),
						$total_news_entries
					)
				);
			}

			// Publication name.
			if ( $missing_pub_name > 0 ) {
				$checks[] = self::check(
					'news_pub_name',
					'fail',
					__( 'Empty <news:name>', 'google-news-sitemap' ),
					sprintf(
						/* translators: %1$d: affected count, %2$d: total */
						__( '%1$d of %2$d news entries have an empty <news:name>. This is a required field.', 'google-news-sitemap' ),
						$missing_pub_name, $total_news_entries
					)
				);
			} else {
				$checks[] = self::check(
					'news_pub_name',
					'pass',
					__( '<news:name> present', 'google-news-sitemap' ),
					__( 'Publication name is set on all news entries.', 'google-news-sitemap' )
				);
			}

			// Publication date.
			if ( $missing_pub_date > 0 ) {
				$checks[] = self::check(
					'news_pub_date',
					'fail',
					__( 'Missing <news:publication_date>', 'google-news-sitemap' ),
					sprintf(
						/* translators: %1$d: affected count, %2$d: total */
						__( '%1$d of %2$d news entries are missing <news:publication_date>.', 'google-news-sitemap' ),
						$missing_pub_date, $total_news_entries
					)
				);
			} else {
				$checks[] = self::check(
					'news_pub_date',
					'pass',
					__( '<news:publication_date> present', 'google-news-sitemap' ),
					__( 'Publication date is set on all news entries.', 'google-news-sitemap' )
				);
			}

			// Future-dated entries.
			if ( $future_pub_date > 0 ) {
				$checks[] = self::check(
					'news_future_date',
					'warn',
					__( 'Future publication dates', 'google-news-sitemap' ),
					sprintf(
						/* translators: %d: count */
						__( '%d news entries have a publication_date in the future. Google requires dates to reflect actual public availability.', 'google-news-sitemap' ),
						$future_pub_date
					)
				);
			}

			// Title.
			if ( $missing_title > 0 ) {
				$checks[] = self::check(
					'news_title',
					'fail',
					__( 'Missing <news:title>', 'google-news-sitemap' ),
					sprintf(
						/* translators: %1$d: affected count, %2$d: total */
						__( '%1$d of %2$d news entries are missing <news:title>.', 'google-news-sitemap' ),
						$missing_title, $total_news_entries
					)
				);
			} else {
				$checks[] = self::check(
					'news_title',
					'pass',
					__( '<news:title> present', 'google-news-sitemap' ),
					__( 'Title is set on all news entries.', 'google-news-sitemap' )
				);
			}
		}

		// ── Publication name vs site title ────────────────────────────────────
		$pub_name_option = '';
		if ( defined( 'GNS_PUBLICATION_NAME' ) && GNS_PUBLICATION_NAME ) {
			$pub_name_option = GNS_PUBLICATION_NAME;
		} else {
			$tags_option     = (array) get_option( 'gns_news_tags', array() );
			$pub_name_option = ! empty( $tags_option['name'] ) ? $tags_option['name'] : get_bloginfo( 'name' );
		}

		if ( empty( trim( $pub_name_option ) ) ) {
			$checks[] = self::check(
				'pub_name_config',
				'warn',
				__( 'Publication name not configured', 'google-news-sitemap' ),
				__( 'No publication name is set and the site title is empty. Google News may fail to identify your publication. Set a name under General settings.', 'google-news-sitemap' )
			);
		} else {
			$checks[] = self::check(
				'pub_name_config',
				'pass',
				__( 'Publication name configured', 'google-news-sitemap' ),
				sprintf(
					/* translators: %s: publication name */
					__( 'Publication name: "%s"', 'google-news-sitemap' ),
					esc_html( $pub_name_option )
				)
			);
		}

		return self::result( $sitemap_url, $checks, $url_count );
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Build a single check result array.
	 *
	 * @param string $id      Machine identifier.
	 * @param string $status  'pass', 'warn', or 'fail'.
	 * @param string $label   Short human label.
	 * @param string $message Detail message.
	 * @return array
	 */
	private static function check( $id, $status, $label, $message ) {
		return compact( 'id', 'status', 'label', 'message' );
	}

	/**
	 * Aggregate checks into a final result object.
	 *
	 * @param string $url       Sitemap URL.
	 * @param array  $checks    Individual check results.
	 * @param int    $url_count Number of <url> entries.
	 * @return array
	 */
	private static function result( $url, $checks, $url_count ) {
		$statuses = wp_list_pluck( $checks, 'status' );
		if ( in_array( 'fail', $statuses, true ) ) {
			$overall = 'fail';
		} elseif ( in_array( 'warn', $statuses, true ) ) {
			$overall = 'warn';
		} else {
			$overall = 'pass';
		}

		return array(
			'url'       => $url,
			'status'    => $overall,
			'url_count' => $url_count,
			'checks'    => $checks,
		);
	}
}
