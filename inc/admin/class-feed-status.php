<?php
/**
 * Google News Sitemap — Feed Status
 *
 * Checks whether the live news feed would return zero posts given the current
 * plugin settings, and surfaces a warning on the plugin settings page when it
 * would. Result is cached in a transient for 1 hour so we never run a query
 * on every settings page load. The transient is invalidated whenever any
 * plugin setting is saved.
 *
 * @package GoogleNewsSitemap
 */

namespace GNS\Admin;

/**
 * Empty-feed detection and admin warning.
 */
class Feed_Status {

	/**
	 * Transient key for the cached feed status.
	 */
	const TRANSIENT_KEY = 'gns_feed_status';

	/**
	 * How long to cache the result (seconds).
	 */
	const CACHE_TTL = HOUR_IN_SECONDS;

	/**
	 * Register hooks.
	 */
	public static function init() {
		// Show the warning on the settings page only.
		add_action( 'gns_before_settings_tabs', array( __CLASS__, 'maybe_show_warning' ) );

		// Flush the cached status whenever any plugin setting is saved.
		add_action( 'update_option_gns_news_tags', array( __CLASS__, 'flush_cache' ) );
		add_action( 'update_option_gns_news_hours', array( __CLASS__, 'flush_cache' ) );
		add_action( 'update_option_gns_ping',      array( __CLASS__, 'flush_cache' ) );
		add_action( 'update_option_gns_schema',    array( __CLASS__, 'flush_cache' ) );
	}

	// -------------------------------------------------------------------------
	// Status check
	// -------------------------------------------------------------------------

	/**
	 * Return true if the feed would currently contain zero posts.
	 * Result is cached for CACHE_TTL seconds.
	 *
	 * @return bool
	 */
	public static function is_empty() {
		$cached = get_transient( self::TRANSIENT_KEY );

		if ( false !== $cached ) {
			return (bool) $cached;
		}

		$is_empty = self::run_check();

		// Cache: store '1' for empty, '0' for non-empty.
		set_transient( self::TRANSIENT_KEY, $is_empty ? '1' : '0', self::CACHE_TTL );

		return $is_empty;
	}

	/**
	 * Run the actual WP_Query check. Fetches IDs only with posts_per_page=1
	 * to keep the query as cheap as possible.
	 *
	 * @return bool True if zero posts would appear in the feed.
	 */
	private static function run_check() {
		$options    = (array) get_option( 'gns_news_tags', array() );
		$post_types = ! empty( $options['post_type'] ) ? (array) $options['post_type'] : array( 'post' );
		$post_types = apply_filters( 'gns_news_post_types', $post_types );

		$hours = (int) apply_filters( 'gns_news_hours_old', (int) get_option( 'gns_news_hours', 48 ) );
		$hours = \GNS\sanitize_number( $hours, 1, 168, 0 );

		$args = array(
			'post_type'      => $post_types,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => false, // Need found_posts to detect zero results.
			'date_query'     => array(
				array(
					'after'     => gmdate( 'Y-m-d H:i:s', strtotime( '-' . $hours . ' hours' ) ),
					'inclusive' => true,
					'column'    => 'post_date_gmt',
				),
			),
		);

		// Apply category filter if set.
		if ( ! empty( $options['categories'] ) && is_array( $options['categories'] ) ) {
			$args['cat'] = implode( ',', array_map( 'absint', $options['categories'] ) );
		}

		$args  = apply_filters( 'gns_feed_status_query_args', $args );
		$query = new \WP_Query( $args );

		return 0 === $query->found_posts;
	}

	// -------------------------------------------------------------------------
	// Cache management
	// -------------------------------------------------------------------------

	/**
	 * Delete the cached feed status.
	 * Called whenever plugin settings are updated.
	 */
	public static function flush_cache() {
		delete_transient( self::TRANSIENT_KEY );
	}

	// -------------------------------------------------------------------------
	// Admin notice
	// -------------------------------------------------------------------------

	/**
	 * Render the empty-feed warning banner if the feed is empty.
	 * Hooked to 'gns_before_settings_tabs' which fires inside the settings page
	 * wrapper, so the notice is scoped to the plugin page only.
	 */
	public static function maybe_show_warning() {
		if ( ! self::is_empty() ) {
			return;
		}

		$options    = (array) get_option( 'gns_news_tags', array() );
		$hours      = (int) apply_filters( 'gns_news_hours_old', (int) get_option( 'gns_news_hours', 48 ) );
		$post_types = ! empty( $options['post_type'] ) ? (array) $options['post_type'] : array( 'post' );

		$general_url = admin_url( 'options-general.php?page=gns_news&tab=general' );
		?>
		<div class="gns-feed-warning" role="alert">
			<span class="dashicons dashicons-warning gns-feed-warning__icon" aria-hidden="true"></span>
			<div class="gns-feed-warning__body">
				<strong class="gns-feed-warning__title">
					<?php esc_html_e( 'Feed is empty', 'google-news-sitemap' ); ?>
				</strong>
				<span class="gns-feed-warning__message">
					<?php
					printf(
						/* translators: 1: hour window, 2: post type list, 3: link open, 4: link close */
						esc_html__( 'No published %2$s found within the last %1$d hours. Google Search Console may report this feed as empty. %3$sReview General settings%4$s to adjust the age window or post types.', 'google-news-sitemap' ),
						(int) $hours,
						esc_html( implode( ', ', $post_types ) ),
						'<a href="' . esc_url( $general_url ) . '">',
						'</a>'
					);
					?>
				</span>
			</div>
		</div>
		<?php
	}
}
