<?php
/**
 * Admin Bootstrap
 *
 * @package GoogleNewsSitemap
 */

namespace GNS\Admin;

/**
 * Handles plugin-wide admin setup: menus, enqueue, activation hooks.
 */
class Main {

	/**
	 * Boot admin hooks.
	 */
	public static function init() {
		// Feed validator AJAX.
		Validator::init();

		// Ping log AJAX + cron hook.
		Ping_Log_Admin::init();
		\GNS\Ping_Log::init();

		// Empty feed warning.
		Feed_Status::init();

		// Post-save metadata handler.
		Sitemap_News::init();

		// Plugin row links.
		add_filter( 'plugin_action_links_' . GNS_BASENAME, array( __CLASS__, 'add_action_link' ) );
	}

	/**
	 * Register all plugin settings.
	 */
	public static function register_settings() {
		Sitemap_News::register_settings();
	}

	/**
	 * Add the Settings > Google News Sitemap options page.
	 */
	public static function add_options_page() {
		Sitemap_News::add_options_page();
	}

	/**
	 * Enqueue admin stylesheet and script on plugin settings pages and post edit screens.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		$is_settings = false !== strpos( $hook, 'gns' ) || false !== strpos( $hook, 'google-news-sitemap' );
		$is_post_edit = in_array( $hook, array( 'post.php', 'post-new.php' ), true );

		if ( ! $is_settings && ! $is_post_edit ) {
			return;
		}

		wp_enqueue_style(
			'gns-admin',
			plugins_url( 'assets/css/admin.css', GNS_BASENAME ),
			array(),
			GNS_VERSION
		);

		wp_enqueue_script(
			'gns-admin',
			plugins_url( 'assets/js/admin.js', GNS_BASENAME ),
			array( 'jquery' ),
			GNS_VERSION,
			true
		);

		// Pass all translatable strings and config to JS via wp_localize_script.
		wp_localize_script(
			'gns-admin',
			'gnsAdmin',
			array(
				'unsavedChanges'   => __( 'The changes you made will be lost if you navigate away from this page.', 'google-news-sitemap' ),
				'copied'           => __( 'Copied!', 'google-news-sitemap' ),
				'pinging'          => __( 'Pinging…', 'google-news-sitemap' ),
				'pinged'           => __( 'Pinged!', 'google-news-sitemap' ),
				'pingNow'          => __( 'Ping now', 'google-news-sitemap' ),
				'pingFailed'       => __( 'Ping failed. Check your connection.', 'google-news-sitemap' ),
				'lastPinged'       => __( 'Last pinged', 'google-news-sitemap' ),
				'clearLogConfirm'  => __( 'Clear all ping log entries? This cannot be undone.', 'google-news-sitemap' ),
				'clearLogError'    => __( 'Could not clear log. Please try again.', 'google-news-sitemap' ),
				'clearing'         => __( 'Clearing…', 'google-news-sitemap' ),
				'clearLog'         => __( 'Clear log', 'google-news-sitemap' ),
				'validateFeed'     => __( 'Validate feed', 'google-news-sitemap' ),
				'validatorError'   => __( 'Validation failed. Please try again.', 'google-news-sitemap' ),
				'validatorNonce'   => wp_create_nonce( 'gns_run_validator' ),
				'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
				'statusLabels'     => array(
					'pass' => __( 'Pass', 'google-news-sitemap' ),
					'warn' => __( 'Warning', 'google-news-sitemap' ),
					'fail' => __( 'Fail', 'google-news-sitemap' ),
				),
				'summaryLabels'    => array(
					/* translators: %d: URL count */
					'urls'    => __( '%d URL(s) in feed', 'google-news-sitemap' ),
					'passing' => __( 'All checks passed', 'google-news-sitemap' ),
					'warn'    => __( 'Passed with warnings', 'google-news-sitemap' ),
					'fail'    => __( 'Validation failed', 'google-news-sitemap' ),
				),
			)
		);
	}

	/**
	 * Add a Settings link in the plugin row.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public static function add_action_link( $links ) {
		$url             = admin_url( 'options-general.php?page=gns_news' );
		$links['gns']    = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'google-news-sitemap' ) . '</a>';
		return $links;
	}

	/**
	 * Plugin activation: write option defaults, register rewrites, and flush.
	 *
	 * plugins_loaded does not fire during the activation request, so the
	 * upgrade runner inside Plugin::__construct() never executes at this point.
	 * We bootstrap the minimum needed — functions and upgrade — explicitly so
	 * that gns_ping, gns_schema, and all other options are guaranteed to exist
	 * from the very first request after activation.
	 */
	public static function activate() {
		require_once GNS_DIR . '/inc/functions.php';

		// Run install / migration so all options are written immediately.
		require_once GNS_DIR . '/upgrade.php';

		// Create / upgrade the ping log table.
		\GNS\Ping_Log::install();
		\GNS\Ping_Log::schedule_purge();

		// Register the sitemap rewrite rule.
		global $wp_rewrite;
		if ( $wp_rewrite && $wp_rewrite->using_permalinks() ) {
			add_rewrite_rule( '^sitemap-news\\.xml$', 'index.php?feed=sitemap-news', 'top' );
		}

		flush_rewrite_rules( false );
	}

	/**
	 * Plugin deactivation: clean up rewrites and cached metadata.
	 */
	public static function deactivate() {
		delete_metadata( 'post', 0, '_gns_news_exclude', '', true );
		\GNS\Ping_Log::unschedule_purge();
		gns()->unregister_rewrites();
		flush_rewrite_rules( false );
	}
}

// Hook asset enqueue here so it runs after init is established.
add_action( 'admin_enqueue_scripts', array( 'GNS\\Admin\\Main', 'enqueue_assets' ) );
