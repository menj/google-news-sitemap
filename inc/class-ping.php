<?php
/**
 * Google News Sitemap — Pinging
 *
 * Notifies Google (sitemap ping) and IndexNow on post publish/update so that
 * crawlers pick up new content as quickly as possible.
 *
 * @package GoogleNewsSitemap
 */

namespace GNS;

use GNS\Ping_Log;
use GNS\Embargo;

/**
 * Manages outbound pings whenever a news post is published or updated.
 */
class Ping {

	/**
	 * Google sitemap ping endpoint.
	 *
	 * @var string
	 */
	const GOOGLE_PING_URL = 'https://www.google.com/ping';

	/**
	 * IndexNow submission endpoint (Bing hosts a shared one; Google reads it too).
	 *
	 * @var string
	 */
	const INDEXNOW_URL = 'https://api.indexnow.org/indexnow';

	/**
	 * Transient key for storing last-ping timestamp per post.
	 *
	 * @var string
	 */
	const TRANSIENT_PREFIX = 'gns_pinged_';

	/**
	 * Minimum seconds between pings for the same post (5 minutes).
	 *
	 * @var int
	 */
	const PING_COOLDOWN = 300;

	/**
	 * Trigger type for the current ping cycle: 'auto' or 'manual'.
	 * Set before calling do_pings() so log entries carry the right value.
	 *
	 * @var string
	 */
	private $current_trigger = 'auto';

	/**
	 */
	public function __construct() {
		// Trigger on post publish (new) and future→publish transitions.
		add_action( 'publish_post',                          array( $this, 'on_publish' ), 10, 2 );
		add_action( 'transition_post_status',                array( $this, 'on_transition' ), 10, 3 );

		// Manual ping button from the meta box AJAX action.
		add_action( 'wp_ajax_gns_manual_ping',               array( $this, 'ajax_manual_ping' ) );
	}

	// -------------------------------------------------------------------------
	// Hooks
	// -------------------------------------------------------------------------

	/**
	 * Fire pings when a post is published for the first time.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 */
	public function on_publish( $post_id, $post ) {
		$this->maybe_ping( $post_id, $post );
	}

	/**
	 * Fire pings when a post transitions to 'publish' from any other status.
	 *
	 * @param string   $new_status New post status.
	 * @param string   $old_status Previous post status.
	 * @param \WP_Post $post       Post object.
	 */
	public function on_transition( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}
		$this->maybe_ping( $post->ID, $post );
	}

	/**
	 * Handle manual ping AJAX request from the post meta box.
	 */
	public function ajax_manual_ping() {
		check_ajax_referer( 'gns_manual_ping', 'nonce' );

		if ( ! current_user_can( 'publish_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'google-news-sitemap' ) ) );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid post ID.', 'google-news-sitemap' ) ) );
		}

		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Post is not published.', 'google-news-sitemap' ) ) );
		}

		// Bypass cooldown for manual pings.
		delete_transient( self::TRANSIENT_PREFIX . $post_id );
		$this->current_trigger = 'manual';
		$results = $this->do_pings( $post_id, $post );
		$this->current_trigger = 'auto';

		wp_send_json_success(
			array(
				'message' => __( 'Ping sent successfully.', 'google-news-sitemap' ),
				'results' => $results,
			)
		);
	}

	// -------------------------------------------------------------------------
	// Ping orchestration
	// -------------------------------------------------------------------------

	/**
	 * Ping if the post type is tracked and the cooldown has elapsed.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 */
	public function maybe_ping( $post_id, $post ) {
		$options    = (array) get_option( 'gns_news_tags', array() );
		$post_types = ! empty( $options['post_type'] ) ? (array) $options['post_type'] : array( 'post' );

		if ( ! in_array( $post->post_type, $post_types, true ) ) {
			return;
		}

		// Respect cooldown to avoid hammering endpoints on bulk operations.
		$transient_key = self::TRANSIENT_PREFIX . $post_id;
		if ( get_transient( $transient_key ) ) {
			return;
		}

		// Suppress ping if an active embargo is in effect.
		if ( Embargo::is_active( $post_id ) ) {
			return;
		}

		set_transient( $transient_key, time(), self::PING_COOLDOWN );

		// Defer until 'shutdown' so we don't slow down the save request.
		add_action(
			'shutdown',
			function () use ( $post_id, $post ) {
				$this->do_pings( $post_id, $post );
			}
		);
	}

	/**
	 * Fire all enabled pings and log results to post meta.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @return array  Results keyed by service.
	 */
	public function do_pings( $post_id, $post ) {
		$ping_opts = (array) get_option( 'gns_ping', array() );
		$results   = array();

		// Google sitemap ping.
		if ( ! empty( $ping_opts['google'] ) ) {
			$results['google'] = $this->ping_google();
			Ping_Log::write( array(
				'post_id'      => $post_id,
				'service'      => 'google',
				'http_code'    => $results['google']['code'],
				'success'      => $results['google']['success'],
				'triggered_by' => $this->current_trigger,
			) );
		}

		// IndexNow.
		if ( ! empty( $ping_opts['indexnow'] ) ) {
			$api_key = ! empty( $ping_opts['indexnow_key'] ) ? trim( $ping_opts['indexnow_key'] ) : '';
			if ( $api_key ) {
				$results['indexnow'] = $this->ping_indexnow( get_permalink( $post_id ), $api_key );
				Ping_Log::write( array(
					'post_id'      => $post_id,
					'service'      => 'indexnow',
					'http_code'    => $results['indexnow']['code'],
					'success'      => $results['indexnow']['success'],
					'triggered_by' => $this->current_trigger,
				) );
			}
		}

		if ( ! empty( $results ) ) {
			// Store last ping time and results on the post for the meta box.
			update_post_meta( $post_id, '_gns_last_ping', gmdate( 'c' ) );
			update_post_meta( $post_id, '_gns_last_ping_results', $results );
		}

		return $results;
	}

	// -------------------------------------------------------------------------
	// Ping methods
	// -------------------------------------------------------------------------

	/**
	 * Ping Google's sitemap submission endpoint.
	 *
	 * @return array{code:int, success:bool, label:string}
	 */
	private function ping_google() {
		$sitemap_url = gns()->sitemap_news->get_sitemap_url();
		$ping_url    = add_query_arg( 'sitemap', rawurlencode( $sitemap_url ), self::GOOGLE_PING_URL );

		$response = wp_remote_get(
			$ping_url,
			array(
				'timeout'    => 5,
				'user-agent' => 'Google News Sitemap WordPress Plugin/' . GNS_VERSION,
				'sslverify'  => true,
			)
		);

		$code    = is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response );
		$success = ( 200 === (int) $code );

		return array(
			'code'    => $code,
			'success' => $success,
			'label'   => 'Google',
		);
	}

	/**
	 * Submit a single URL to the IndexNow API.
	 *
	 * @param string $url     Post permalink.
	 * @param string $api_key IndexNow API key.
	 * @return array{code:int, success:bool, label:string}
	 */
	private function ping_indexnow( $url, $api_key ) {
		$body = wp_json_encode(
			array(
				'host'    => wp_parse_url( home_url(), PHP_URL_HOST ),
				'key'     => $api_key,
				'urlList' => array( $url ),
			)
		);

		$response = wp_remote_post(
			self::INDEXNOW_URL,
			array(
				'timeout'    => 5,
				'user-agent' => 'Google News Sitemap WordPress Plugin/' . GNS_VERSION,
				'headers'    => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'       => $body,
				'sslverify'  => true,
			)
		);

		$code    = is_wp_error( $response ) ? 0 : wp_remote_retrieve_response_code( $response );
		// IndexNow returns 200 or 202 on success.
		$success = in_array( (int) $code, array( 200, 202 ), true );

		return array(
			'code'    => $code,
			'success' => $success,
			'label'   => 'IndexNow',
		);
	}

	// -------------------------------------------------------------------------
	// Utilities
	// -------------------------------------------------------------------------

	/**
	 * Generate a cryptographically random IndexNow API key.
	 *
	 * @return string 32-character hex string.
	 */
	public static function generate_indexnow_key() {
		return bin2hex( random_bytes( 16 ) );
	}
}
