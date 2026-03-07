<?php
/**
 * Google News Sitemap — Uninstall
 *
 * @package GoogleNewsSitemap
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

if ( is_multisite() && ( ! wp_is_large_network() || ( defined( 'GNS_MULTISITE_UNINSTALL' ) && GNS_MULTISITE_UNINSTALL ) ) ) {
	$blogs = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
	foreach ( $blogs as $blog_id ) {
		switch_to_blog( $blog_id );
		gns_do_uninstall();
		restore_current_blog();
	}
} else {
	gns_do_uninstall();
}

/**
 * Remove all plugin data from a single site.
 */
function gns_do_uninstall() {
	// Remove per-post meta.
	delete_metadata( 'post', 0, '_gns_news_exclude', '', true );
	delete_metadata( 'post', 0, '_gns_last_ping', '', true );
	delete_metadata( 'post', 0, '_gns_last_ping_results', '', true );
	delete_metadata( 'post', 0, '_gns_embargo_until', '', true );

	// Remove plugin options.
	delete_option( 'gns_version' );
	delete_option( 'gns_news_tags' );
	delete_option( 'gns_news_hours' );
	delete_option( 'gns_ping' );
	delete_option( 'gns_schema' );

	// Drop ping log table and remove its schema version option.
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'gns_ping_log' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	delete_option( 'gns_ping_log_schema' );

	// Remove scheduled events.
	wp_clear_scheduled_hook( 'gns_keep_alive' );
	wp_clear_scheduled_hook( 'gns_ping_log_purge' );

	// Restore WordPress core sitemaps.
	flush_rewrite_rules( false );
}
