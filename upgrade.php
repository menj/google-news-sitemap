<?php
/**
 * Google News Sitemap — Upgrade / Install
 *
 * This file is required directly by Plugin::__construct() on version mismatch
 * and by Admin\Main::activate() during plugin activation. It must not depend
 * on the gns() singleton being available, as it is called before plugins_loaded
 * fires during the activation request.
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

$db_version = get_option( 'gns_version', '0' );

if ( '0' === $db_version ) {
	// Fresh install — write all defaults.
	gns_install();
} else {
	gns_upgrade( $db_version );
}

update_option( 'gns_version', GNS_VERSION );

/**
 * Write default options on first activation.
 *
 * Defaults are defined inline here — not via gns()->defaults() — so this
 * function is safe to call before the plugin singleton is instantiated
 * (e.g. during the activation hook when plugins_loaded has not fired).
 */
function gns_install() {
	// Core sitemap settings.
	add_option( 'gns_news_tags', array(
		'name'       => '',
		'post_type'  => array( 'post' ),
		'categories' => array(),
	) );

	add_option( 'gns_news_hours', 48 );

	// Pinging — Google ping enabled by default; IndexNow off until key is configured.
	add_option( 'gns_ping', array(
		'google'       => 1,
		'indexnow'     => 0,
		'indexnow_key' => '',
	) );

	// Schema — enabled by default with the broadest NewsArticle type.
	add_option( 'gns_schema', array(
		'enabled'  => 1,
		'type'     => 'NewsArticle',
		'logo_url' => '',
	) );

	do_action( 'gns_install' );
}

/**
 * Migrate settings from earlier versions.
 *
 * @param string $db_version Previously stored version string.
 */
function gns_upgrade( $db_version ) {
	// 1.0.0 → 1.1.0: add pinging and schema defaults for existing installs.
	if ( version_compare( $db_version, '1.1.0', '<' ) ) {
		add_option( 'gns_ping', array(
			'google'       => 1,
			'indexnow'     => 0,
			'indexnow_key' => '',
		) );
		add_option( 'gns_schema', array(
			'enabled'  => 1,
			'type'     => 'NewsArticle',
			'logo_url' => '',
		) );
	}

	// 1.1.0 → 1.2.0: create ping log table.
	if ( version_compare( $db_version, '1.2.0', '<' ) ) {
		GNS\Ping_Log::install();
		GNS\Ping_Log::schedule_purge();
	}

	do_action( 'gns_upgrade', $db_version );
}
