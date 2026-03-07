<?php
/**
 * Plugin Core Class
 *
 * @package GoogleNewsSitemap
 */

namespace GNS;

/**
 * Plugin class — bootstraps the sitemap and holds shared state.
 */
class Plugin {

	/**
	 * News sitemap server object.
	 *
	 * @var Sitemap_News|null
	 */
	public $sitemap_news = null;

	/**
	 * Ping manager.
	 *
	 * @var Ping|null
	 */
	public $ping = null;

	/**
	 * Schema injector.
	 *
	 * @var Schema|null
	 */
	public $schema = null;

	/**
	 * True once the news sitemap request has been detected.
	 *
	 * @var bool
	 */
	public $is_news = false;

	/**
	 * True once the request filter has run.
	 *
	 * @var bool
	 */
	public $request_filtered_news = false;

	/**
	 * Cached permalink flag.
	 *
	 * @var bool|null
	 */
	protected $using_permalinks = null;

	/**
	 * Cached plugin defaults.
	 *
	 * @var array
	 */
	private $defaults = array();

	/**
	 * Constructor — boot the news sitemap server.
	 */
	public function __construct() {
		// Run upgrade / install if version changed.
		$db_version = get_option( 'gns_version', '0' );
		if ( ! version_compare( GNS_VERSION, $db_version, '=' ) ) {
			require_once GNS_DIR . '/upgrade.php';
		}

		$this->sitemap_news = new Sitemap_News();
		$this->ping         = new Ping();
		$this->schema       = new Schema();

		// Embargo: per-post sitemap suppression until a specified datetime.
		Embargo::init();
		add_action( 'before_delete_post', array( 'GNS\\Embargo', 'on_post_delete' ) );

		// Disable core XML sitemaps — we are the only sitemap provider.
		add_filter( 'wp_sitemaps_enabled', '__return_false' );

		// Register rewrites once WordPress is initialised.
		add_action( 'init', array( $this, 'register_rewrites' ) );

		// Inject generator comment into XML output.
		add_action( 'gns_generator', array( $this, 'generator' ) );
	}

	/**
	 * Plugin default settings.
	 *
	 * @return array
	 */
	public function defaults() {
		if ( empty( $this->defaults ) ) {
			$this->defaults = array(
				'news_tags' => array(
					'name'       => '',
					'post_type'  => array( 'post' ),
					'categories' => array(),
				),
				'news_hours' => 48,
				'ping'      => array(
					'google'       => 1,
					'indexnow'     => 0,
					'indexnow_key' => '',
				),
				'schema'    => array(
					'enabled'  => 1,
					'type'     => 'NewsArticle',
					'logo_url' => '',
				),
			);
		}
		return $this->defaults;
	}

	/**
	 * Whether pretty permalinks are active.
	 *
	 * @return bool
	 */
	public function using_permalinks() {
		if ( null === $this->using_permalinks ) {
			global $wp_rewrite;
			$index_php              = 0 === strpos( get_option( 'permalink_structure' ), '/index.php' ) ? 'index.php' : '';
			$this->using_permalinks = $wp_rewrite->using_permalinks() && ! $index_php;
		}
		return $this->using_permalinks;
	}

	/**
	 * Register the sitemap rewrite rule.
	 */
	public function register_rewrites() {
		if ( $this->using_permalinks() ) {
			add_rewrite_rule( '^sitemap-news\\.xml$', 'index.php?feed=sitemap-news', 'top' );
		}
	}

	/**
	 * Remove the sitemap rewrite rule.
	 */
	public function unregister_rewrites() {
		global $wp_rewrite;
		if ( $this->using_permalinks() ) {
			unset( $wp_rewrite->extra_rules_top['^sitemap-news\\.xml$'] );
		}
	}

	/**
	 * Output XML generator comments.
	 */
	public function generator() {
		echo '<!-- generated-on="' . esc_xml( gmdate( 'c' ) ) . '" -->' . PHP_EOL;
		echo '<!-- generator="Google News Sitemap for WordPress" -->' . PHP_EOL;
		echo '<!-- generator-version="' . esc_xml( GNS_VERSION ) . '" -->' . PHP_EOL;
	}
}
