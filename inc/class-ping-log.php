<?php
/**
 * Google News Sitemap — Ping Log
 *
 * Writes every outbound ping to a custom database table and exposes
 * query / admin helpers. Auto-purges entries older than the configured
 * retention window via a daily WP-Cron event.
 *
 * Table: {prefix}gns_ping_log
 * Columns:
 *   id           BIGINT UNSIGNED  Auto-increment primary key.
 *   post_id      BIGINT UNSIGNED  WordPress post ID (0 = unknown).
 *   post_title   VARCHAR(500)     Post title at time of ping.
 *   post_url     VARCHAR(2083)    Post permalink at time of ping.
 *   service      VARCHAR(20)      'google' or 'indexnow'.
 *   http_code    SMALLINT         HTTP response code (0 = network error).
 *   success      TINYINT(1)       1 = success, 0 = failure.
 *   triggered_by VARCHAR(10)      'auto' or 'manual'.
 *   pinged_at    DATETIME         UTC timestamp of ping.
 *
 * @package GoogleNewsSitemap
 */

namespace GNS;

/**
 * Ping log storage and retrieval.
 */
class Ping_Log {

	/**
	 * Database table name (without prefix).
	 */
	const TABLE = 'gns_ping_log';

	/**
	 * Option key storing installed table schema version.
	 */
	const SCHEMA_VERSION_KEY = 'gns_ping_log_schema';

	/**
	 * Current schema version — bump when altering the table structure.
	 */
	const SCHEMA_VERSION = 1;

	/**
	 * WP-Cron hook for the daily purge event.
	 */
	const CRON_HOOK = 'gns_ping_log_purge';

	/**
	 * Default log retention in days.
	 */
	const DEFAULT_RETENTION_DAYS = 30;

	// -------------------------------------------------------------------------
	// Boot
	// -------------------------------------------------------------------------

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'purge_old_entries' ) );
	}

	// -------------------------------------------------------------------------
	// Schema
	// -------------------------------------------------------------------------

	/**
	 * Return the fully-qualified table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Create or upgrade the table.
	 * Safe to call on every activation — dbDelta handles idempotency.
	 */
	public static function install() {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$table           = self::table();

		$sql = "CREATE TABLE {$table} (
			id           BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id      BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			post_title   VARCHAR(500)        NOT NULL DEFAULT '',
			post_url     VARCHAR(2083)       NOT NULL DEFAULT '',
			service      VARCHAR(20)         NOT NULL DEFAULT '',
			http_code    SMALLINT(6)         NOT NULL DEFAULT 0,
			success      TINYINT(1)          NOT NULL DEFAULT 0,
			triggered_by VARCHAR(10)         NOT NULL DEFAULT 'auto',
			pinged_at    DATETIME            NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY          post_id   (post_id),
			KEY          service   (service),
			KEY          success   (success),
			KEY          pinged_at (pinged_at)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::SCHEMA_VERSION_KEY, self::SCHEMA_VERSION );
	}

	/**
	 * Drop the table entirely (called from uninstall.php).
	 */
	public static function uninstall() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( 'DROP TABLE IF EXISTS ' . self::table() );
		delete_option( self::SCHEMA_VERSION_KEY );
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	// -------------------------------------------------------------------------
	// Writing
	// -------------------------------------------------------------------------

	/**
	 * Insert a ping log entry.
	 *
	 * @param array $args {
	 *   @type int    $post_id      Post ID.
	 *   @type string $service      'google' or 'indexnow'.
	 *   @type int    $http_code    HTTP response code.
	 *   @type bool   $success      Whether the ping succeeded.
	 *   @type string $triggered_by 'auto' or 'manual'. Default 'auto'.
	 * }
	 * @return int|false Inserted row ID or false on failure.
	 */
	public static function write( array $args ) {
		global $wpdb;

		$post_id = absint( $args['post_id'] ?? 0 );
		$post    = $post_id ? get_post( $post_id ) : null;

		$data = array(
			'post_id'      => $post_id,
			'post_title'   => $post ? $post->post_title : '',
			'post_url'     => $post_id ? (string) get_permalink( $post_id ) : '',
			'service'      => sanitize_key( $args['service'] ?? '' ),
			'http_code'    => (int) ( $args['http_code'] ?? 0 ),
			'success'      => (int) (bool) ( $args['success'] ?? false ),
			'triggered_by' => in_array( $args['triggered_by'] ?? 'auto', array( 'auto', 'manual' ), true )
				? $args['triggered_by']
				: 'auto',
			'pinged_at'    => current_time( 'mysql', true ), // GMT.
		);

		$formats = array( '%d', '%s', '%s', '%s', '%d', '%d', '%s', '%s' );

		$inserted = $wpdb->insert( self::table(), $data, $formats );

		return $inserted ? $wpdb->insert_id : false;
	}

	// -------------------------------------------------------------------------
	// Reading
	// -------------------------------------------------------------------------

	/**
	 * Query log entries with optional filters and pagination.
	 *
	 * @param array $args {
	 *   @type string $service      Filter by service: 'google', 'indexnow', or '' (all).
	 *   @type string $triggered_by Filter by trigger: 'auto', 'manual', or '' (all).
	 *   @type string $success      Filter by success: '1', '0', or '' (all).
	 *   @type int    $per_page     Rows per page. Default 25.
	 *   @type int    $page         1-based page number. Default 1.
	 * }
	 * @return array {
	 *   @type array $rows      Log entry rows.
	 *   @type int   $total     Total matching rows (for pagination).
	 *   @type int   $per_page  Rows per page used.
	 *   @type int   $page      Current page.
	 *   @type int   $pages     Total pages.
	 * }
	 */
	public static function query( array $args = array() ) {
		global $wpdb;

		$service      = sanitize_key( $args['service'] ?? '' );
		$triggered_by = in_array( $args['triggered_by'] ?? '', array( 'auto', 'manual' ), true )
			? $args['triggered_by']
			: '';
		$success      = isset( $args['success'] ) && in_array( (string) $args['success'], array( '0', '1' ), true )
			? (int) $args['success']
			: null;
		$per_page     = max( 1, min( 100, (int) ( $args['per_page'] ?? 25 ) ) );
		$page         = max( 1, (int) ( $args['page'] ?? 1 ) );
		$offset       = ( $page - 1 ) * $per_page;

		$table  = self::table();
		$where  = array( '1=1' );
		$params = array();

		if ( $service ) {
			$where[]  = 'service = %s';
			$params[] = $service;
		}
		if ( $triggered_by ) {
			$where[]  = 'triggered_by = %s';
			$params[] = $triggered_by;
		}
		if ( null !== $success ) {
			$where[]  = 'success = %d';
			$params[] = $success;
		}

		$where_sql = implode( ' AND ', $where );

		// Total count.
		if ( $params ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE {$where_sql}", $params ) );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		}

		// Rows.
		$limit_params   = array_merge( $params, array( $per_page, $offset ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE {$where_sql} ORDER BY pinged_at DESC, id DESC LIMIT %d OFFSET %d",
				$limit_params
			),
			ARRAY_A
		);

		return array(
			'rows'     => $rows ?: array(),
			'total'    => $total,
			'per_page' => $per_page,
			'page'     => $page,
			'pages'    => $total ? (int) ceil( $total / $per_page ) : 1,
		);
	}

	/**
	 * Return summary counts: total, google, indexnow, success, failure.
	 *
	 * @return array
	 */
	public static function summary() {
		global $wpdb;
		$table = self::table();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			"SELECT service, success, COUNT(*) AS cnt FROM {$table} GROUP BY service, success",
			ARRAY_A
		);

		$out = array(
			'total'          => 0,
			'google_total'   => 0,
			'google_success' => 0,
			'google_fail'    => 0,
			'indexnow_total' => 0,
			'indexnow_success' => 0,
			'indexnow_fail'  => 0,
		);

		foreach ( (array) $rows as $row ) {
			$svc = $row['service'];
			$cnt = (int) $row['cnt'];
			$ok  = (int) $row['success'];

			$out['total'] += $cnt;
			if ( isset( $out[ $svc . '_total' ] ) ) {
				$out[ $svc . '_total' ] += $cnt;
				$out[ $svc . ( $ok ? '_success' : '_fail' ) ] += $cnt;
			}
		}

		return $out;
	}

	// -------------------------------------------------------------------------
	// Maintenance
	// -------------------------------------------------------------------------

	/**
	 * Delete log entries older than the retention window.
	 * Hooked to the daily WP-Cron event.
	 */
	public static function purge_old_entries() {
		global $wpdb;

		$days  = (int) apply_filters( 'gns_ping_log_retention_days', self::DEFAULT_RETENTION_DAYS );
		$days  = max( 1, $days );
		$table = self::table();
		$cutoff = gmdate( 'Y-m-d H:i:s', strtotime( "-{$days} days" ) );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE pinged_at < %s", $cutoff ) );
	}

	/**
	 * Truncate the entire log (used by the admin clear button).
	 *
	 * @return int Number of rows deleted.
	 */
	public static function clear_all() {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->query( "TRUNCATE TABLE {$table}" );
	}

	/**
	 * Schedule the daily purge cron event if not already scheduled.
	 */
	public static function schedule_purge() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time(), 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Unschedule the daily purge cron event.
	 */
	public static function unschedule_purge() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}
}
