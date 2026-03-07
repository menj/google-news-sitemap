<?php
/**
 * Google News Sitemap — Admin: Ping Log
 *
 * Handles the Ping Log settings tab and the AJAX clear-log action.
 *
 * @package GoogleNewsSitemap
 */

namespace GNS\Admin;

use GNS\Ping_Log;

/**
 * Admin controller for the ping log tab.
 */
class Ping_Log_Admin {

	/**
	 * Register AJAX handlers.
	 */
	public static function init() {
		add_action( 'wp_ajax_gns_clear_ping_log', array( __CLASS__, 'ajax_clear' ) );
	}

	/**
	 * Handle the clear-log AJAX request.
	 */
	public static function ajax_clear() {
		check_ajax_referer( 'gns_clear_ping_log', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'google-news-sitemap' ) ), 403 );
		}

		$deleted = Ping_Log::clear_all();

		wp_send_json_success( array(
			'message' => sprintf(
				/* translators: %d: number of entries deleted */
				_n( '%d entry cleared.', '%d entries cleared.', $deleted, 'google-news-sitemap' ),
				$deleted
			),
		) );
	}

	/**
	 * Build filter query args from the current request, sanitised.
	 *
	 * @return array
	 */
	public static function current_filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		return array(
			'service'      => isset( $_GET['gns_service'] )
				? sanitize_key( $_GET['gns_service'] )
				: '',
			'triggered_by' => isset( $_GET['gns_trigger'] )
				? sanitize_key( $_GET['gns_trigger'] )
				: '',
			'success'      => isset( $_GET['gns_success'] ) && in_array( $_GET['gns_success'], array( '0', '1' ), true )
				? (string) $_GET['gns_success']
				: '',
			'per_page'     => 25,
			'page'         => isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1,
		);
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
	}
}
