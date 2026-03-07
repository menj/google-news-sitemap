<?php
/**
 * Google News Sitemap — Embargo
 *
 * Per-post publish embargo: suppress a post from the sitemap feed and ping
 * queue until a specified UTC datetime, then fire pings automatically when
 * the embargo lifts.
 *
 * Meta key: _gns_embargo_until
 * Value:    ISO-8601 datetime string in UTC, e.g. "2026-03-10T14:00"
 *           Empty string or missing = no embargo.
 *
 * Cron hook: gns_embargo_lift_{post_id}
 * Fires once at the embargo lift time to ping the post.
 *
 * @package GoogleNewsSitemap
 */

namespace GNS;

/**
 * Embargo management.
 */
class Embargo {

	/**
	 * Post meta key storing the embargo datetime (UTC, Y-m-d\TH:i).
	 */
	const META_KEY = '_gns_embargo_until';

	/**
	 * WP-Cron hook prefix. Full hook: gns_embargo_lift_{post_id}.
	 */
	const CRON_HOOK = 'gns_embargo_lift';

	// -------------------------------------------------------------------------
	// Boot
	// -------------------------------------------------------------------------

	/**
	 * Register hooks.
	 */
	public static function init() {
		// Suppress embargoed posts from the sitemap feed.
		add_filter( 'gns_news_excluded', array( __CLASS__, 'filter_excluded' ), 10, 2 );

		// Dynamic cron hook: gns_embargo_lift_{post_id}.
		add_action( 'gns_embargo_lift', array( __CLASS__, 'on_embargo_lift' ) );
	}

	// -------------------------------------------------------------------------
	// Feed exclusion
	// -------------------------------------------------------------------------

	/**
	 * Return true if the post is under active embargo.
	 * Hooked to gns_news_excluded — runs during feed generation.
	 *
	 * @param bool|string $excluded Current exclusion value.
	 * @param int         $post_id  Post ID.
	 * @return bool|string
	 */
	public static function filter_excluded( $excluded, $post_id ) {
		// Already excluded for another reason — respect it.
		if ( $excluded ) {
			return $excluded;
		}

		return self::is_active( $post_id ) ? '1' : $excluded;
	}

	// -------------------------------------------------------------------------
	// Status checks
	// -------------------------------------------------------------------------

	/**
	 * Return true if the post has an active (future) embargo.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_active( $post_id ) {
		$until = get_post_meta( $post_id, self::META_KEY, true );
		if ( ! $until ) {
			return false;
		}
		$ts = strtotime( $until . ':00 UTC' );
		return $ts && $ts > time();
	}

	/**
	 * Return the embargo datetime string for a post, or empty string.
	 *
	 * @param int $post_id Post ID.
	 * @return string Y-m-d\TH:i or empty.
	 */
	public static function get( $post_id ) {
		return (string) get_post_meta( $post_id, self::META_KEY, true );
	}

	// -------------------------------------------------------------------------
	// Save / clear
	// -------------------------------------------------------------------------

	/**
	 * Save (or clear) the embargo meta for a post.
	 * Call from save_metadata() after nonce verification.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $value   Raw datetime-local value from the form, or empty to clear.
	 */
	public static function save( $post_id, $value ) {
		$value = sanitize_text_field( trim( $value ) );

		if ( '' === $value ) {
			self::clear( $post_id );
			return;
		}

		// Validate: must match Y-m-d\TH:i pattern and be a parseable datetime.
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value ) ) {
			self::clear( $post_id );
			return;
		}

		$ts = strtotime( $value . ':00 UTC' );
		if ( ! $ts ) {
			self::clear( $post_id );
			return;
		}

		// Store the validated value.
		update_post_meta( $post_id, self::META_KEY, $value );

		if ( $ts > time() ) {
			// Embargo is in the future — schedule the lift ping.
			self::schedule_lift( $post_id, $ts );
		} else {
			// Embargo datetime is in the past — treat as immediately lifted.
			// No ping scheduling; post enters feed on next request naturally.
			self::unschedule_lift( $post_id );
		}
	}

	/**
	 * Remove the embargo meta and cancel any scheduled lift event.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function clear( $post_id ) {
		delete_post_meta( $post_id, self::META_KEY );
		self::unschedule_lift( $post_id );
	}

	// -------------------------------------------------------------------------
	// Cron: lift ping
	// -------------------------------------------------------------------------

	/**
	 * Schedule a one-time cron event to ping the post when embargo lifts.
	 * Replaces any existing scheduled event for this post.
	 *
	 * @param int $post_id Post ID.
	 * @param int $ts      Unix timestamp for the lift time.
	 */
	public static function schedule_lift( $post_id, $ts ) {
		self::unschedule_lift( $post_id );
		wp_schedule_single_event( $ts, self::CRON_HOOK, array( $post_id ) );
	}

	/**
	 * Remove any scheduled lift event for a post.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function unschedule_lift( $post_id ) {
		$timestamp = wp_next_scheduled( self::CRON_HOOK, array( $post_id ) );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK, array( $post_id ) );
		}
	}

	/**
	 * Fire pings when the embargo lifts.
	 * Called by WP-Cron at the lift timestamp.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function on_embargo_lift( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return;
		}

		// Clear the embargo meta so the post enters the feed.
		delete_post_meta( $post_id, self::META_KEY );

		// Fire pings via the singleton Ping instance.
		if ( isset( gns()->ping ) && gns()->ping instanceof Ping ) {
			// Bypass cooldown — this is the expected lift ping.
			delete_transient( Ping::TRANSIENT_PREFIX . $post_id );
			gns()->ping->do_pings( $post_id, $post );
		}
	}

	// -------------------------------------------------------------------------
	// Cleanup
	// -------------------------------------------------------------------------

	/**
	 * Clear all scheduled embargo lift events for a post being deleted.
	 * Hook to 'before_delete_post'.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function on_post_delete( $post_id ) {
		self::unschedule_lift( $post_id );
	}
}
