<?php
/**
 * Admin: Google News Sitemap Settings
 *
 * @package GoogleNewsSitemap
 */

namespace GNS\Admin;

/**
 * Manages the settings page, meta box, and settings registration for the Google News sitemap.
 */
class Sitemap_News {

	// -------------------------------------------------------------------------
	// Boot
	// -------------------------------------------------------------------------

	/**
	 * Attach post-editor hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'save_post',      array( __CLASS__, 'save_metadata' ) );
	}

	// -------------------------------------------------------------------------
	// Options page
	// -------------------------------------------------------------------------

	/**
	 * Register the Settings > Google News Sitemap page.
	 */
	public static function add_options_page() {
		$screen_id = add_options_page(
			__( 'Google News Sitemap', 'google-news-sitemap' ),
			__( 'Google News Sitemap', 'google-news-sitemap' ),
			'manage_options',
			'gns_news',
			array( __CLASS__, 'render_settings_page' )
		);

		add_action( 'load-' . $screen_id, array( __CLASS__, 'load' ) );
	}

	/**
	 * Page-load hook: add settings sections/fields for the active tab.
	 */
	public static function load() {
		self::add_settings_for_tab( self::active_tab() );
	}

	/**
	 * Render the full settings page.
	 */
	public static function render_settings_page() {
		$active_tab = self::active_tab();

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		include GNS_DIR . '/views/admin/page-settings.php';
	}

	// -------------------------------------------------------------------------
	// Settings registration
	// -------------------------------------------------------------------------

	/**
	 * Register plugin options with the Settings API.
	 */
	public static function register_settings() {
		register_setting(
			'gns_news_general',
			'gns_news_tags',
			array( 'sanitize_callback' => array( __CLASS__, 'sanitize_news_tags' ) )
		);

		register_setting(
			'gns_news_advanced',
			'gns_news_hours',
			array( 'sanitize_callback' => 'absint' )
		);

		register_setting(
			'gns_news_pinging',
			'gns_ping',
			array( 'sanitize_callback' => array( __CLASS__, 'sanitize_ping' ) )
		);

		register_setting(
			'gns_news_schema',
			'gns_schema',
			array( 'sanitize_callback' => array( __CLASS__, 'sanitize_schema' ) )
		);
	}

	/**
	 * Register settings sections and fields for a given tab.
	 *
	 * @param string $tab Active tab slug.
	 */
	public static function add_settings_for_tab( $tab ) {
		switch ( $tab ) {

			case 'advanced':
				add_settings_section( 'gns_news_advanced_section', '', '__return_null', 'gns_news_advanced' );

				add_settings_field(
					'gns_news_hours',
					'<label for="gns_news_hours">' . __( 'Post age window', 'google-news-sitemap' ) . '</label>',
					function () { include GNS_DIR . '/views/admin/field-hours.php'; },
					'gns_news_advanced',
					'gns_news_advanced_section'
				);
				break;

			case 'pinging':
				add_settings_section( 'gns_news_pinging_section', '', '__return_null', 'gns_news_pinging' );

				add_settings_field(
					'gns_ping_google',
					__( 'Google', 'google-news-sitemap' ),
					function () { include GNS_DIR . '/views/admin/field-ping-google.php'; },
					'gns_news_pinging',
					'gns_news_pinging_section'
				);

				add_settings_field(
					'gns_ping_indexnow',
					__( 'IndexNow', 'google-news-sitemap' ),
					function () { include GNS_DIR . '/views/admin/field-ping-indexnow.php'; },
					'gns_news_pinging',
					'gns_news_pinging_section'
				);
				break;

			case 'schema':
				add_settings_section( 'gns_news_schema_section', '', '__return_null', 'gns_news_schema' );

				add_settings_field(
					'gns_schema_enabled',
					__( 'Structured data', 'google-news-sitemap' ),
					function () { include GNS_DIR . '/views/admin/field-schema-enabled.php'; },
					'gns_news_schema',
					'gns_news_schema_section'
				);

				add_settings_field(
					'gns_schema_type',
					__( 'Article type', 'google-news-sitemap' ),
					function () { include GNS_DIR . '/views/admin/field-schema-type.php'; },
					'gns_news_schema',
					'gns_news_schema_section'
				);

				add_settings_field(
					'gns_schema_logo',
					'<label for="gns_schema_logo_url">' . __( 'Publisher logo URL', 'google-news-sitemap' ) . '</label>',
					function () { include GNS_DIR . '/views/admin/field-schema-logo.php'; },
					'gns_news_schema',
					'gns_news_schema_section'
				);
				break;

			case 'general':
			default:
				add_settings_section( 'gns_news_general_section', '', '__return_null', 'gns_news_general' );

				add_settings_field(
					'gns_news_name',
					'<label for="gns_news_name">' . __( 'Publication name', 'google-news-sitemap' ) . '</label>',
					function () { include GNS_DIR . '/views/admin/field-name.php'; },
					'gns_news_general',
					'gns_news_general_section'
				);

				add_settings_field(
					'gns_news_post_type',
					__( 'Post types', 'google-news-sitemap' ),
					function () { include GNS_DIR . '/views/admin/field-post-type.php'; },
					'gns_news_general',
					'gns_news_general_section'
				);

				// Only show category filter when the post type uses the category taxonomy.
				global $wp_taxonomies;
				$options        = (array) get_option( 'gns_news_tags', array() );
				$news_post_type = ! empty( $options['post_type'] ) ? (array) $options['post_type'] : array( 'post' );
				$cat_types      = isset( $wp_taxonomies['category'] ) ? $wp_taxonomies['category']->object_type : array();

				foreach ( $news_post_type as $pt ) {
					if ( in_array( $pt, $cat_types, true ) ) {
						add_settings_field(
							'gns_news_categories',
							__( 'Categories', 'google-news-sitemap' ),
							function () { include GNS_DIR . '/views/admin/field-categories.php'; },
							'gns_news_general',
							'gns_news_general_section'
						);
						break;
					}
				}
		}
	}

	// -------------------------------------------------------------------------
	// Meta box
	// -------------------------------------------------------------------------

	/**
	 * Register the "Google News" meta box on applicable post edit screens.
	 */
	public static function add_meta_box() {
		$options        = get_option( 'gns_news_tags' );
		$news_post_types = ! empty( $options['post_type'] ) && is_array( $options['post_type'] )
			? $options['post_type']
			: array( 'post' );

		foreach ( $news_post_types as $post_type ) {
			add_meta_box(
				'gns_news_section',
				__( 'Google News', 'google-news-sitemap' ),
				array( __CLASS__, 'render_meta_box' ),
				$post_type,
				'side'
			);
		}
	}

	/**
	 * Render the meta box HTML.
	 *
	 * @param \WP_Post $post Current post object.
	 */
	public static function render_meta_box( $post ) {
		$post_id     = $post->ID;
		$post_status = $post->post_status;
		include GNS_DIR . '/views/admin/field-meta-box.php';
	}

	/**
	 * Save per-post exclusion meta on post save.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save_metadata( $post_id ) {
		if (
			! isset( $_POST['_gns_news_nonce'] ) ||
			! wp_verify_nonce( wp_unslash( sanitize_key( $_POST['_gns_news_nonce'] ) ), GNS_BASENAME ) ||
			! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		if ( empty( $_POST['gns_news_exclude'] ) ) {
			delete_post_meta( $post_id, '_gns_news_exclude' );
		} else {
			update_post_meta( $post_id, '_gns_news_exclude', '1' );
		}

		// Embargo datetime.
		$embargo_val = isset( $_POST['gns_embargo_until'] ) ? wp_unslash( $_POST['gns_embargo_until'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		\GNS\Embargo::save( $post_id, $embargo_val );
	}

	// -------------------------------------------------------------------------
	// Sanitization
	// -------------------------------------------------------------------------

	/**
	 * Sanitize the gns_news_tags option.
	 *
	 * @param array $save Raw submitted values.
	 * @return array Sanitized values.
	 */
	public static function sanitize_news_tags( $save ) {
		$sanitized = is_array( $save ) ? $save : array();

		if ( empty( $sanitized['post_type'] ) || ! is_array( $sanitized['post_type'] ) ) {
			$sanitized['post_type'] = array( 'post' );
			add_settings_error(
				'gns_news_tags',
				'gns_news_post_type_error',
				__( 'At least one post type must be selected. Defaulting to Posts.', 'google-news-sitemap' ),
				'error'
			);
		}

		if ( ! empty( $sanitized['categories'] ) ) {
			global $wp_taxonomies;
			$cat_types = isset( $wp_taxonomies['category'] ) ? $wp_taxonomies['category']->object_type : array();
			foreach ( $sanitized['post_type'] as $pt ) {
				if ( ! in_array( $pt, $cat_types, true ) ) {
					unset( $sanitized['categories'] );
					break;
				}
			}
		}

		if ( isset( $sanitized['name'] ) ) {
			$sanitized['name'] = sanitize_text_field( $sanitized['name'] );
		}

		return $sanitized;
	}

	/**
	 * Sanitize the gns_ping option.
	 *
	 * @param array $save Raw submitted values.
	 * @return array Sanitized values.
	 */
	public static function sanitize_ping( $save ) {
		$sanitized = array();

		$sanitized['google']       = ! empty( $save['google'] ) ? 1 : 0;
		$sanitized['indexnow']     = ! empty( $save['indexnow'] ) ? 1 : 0;
		$sanitized['indexnow_key'] = isset( $save['indexnow_key'] )
			? sanitize_text_field( $save['indexnow_key'] )
			: '';

		// Validate IndexNow key: alphanumeric, 8–128 chars.
		if ( $sanitized['indexnow_key'] && ! preg_match( '/^[a-zA-Z0-9\-]{8,128}$/', $sanitized['indexnow_key'] ) ) {
			$sanitized['indexnow_key'] = '';
			add_settings_error(
				'gns_ping',
				'gns_indexnow_key_invalid',
				__( 'IndexNow API key must be 8–128 alphanumeric characters. The key was not saved.', 'google-news-sitemap' ),
				'error'
			);
		}

		return $sanitized;
	}

	/**
	 * Sanitize the gns_schema option.
	 *
	 * @param array $save Raw submitted values.
	 * @return array Sanitized values.
	 */
	public static function sanitize_schema( $save ) {
		$sanitized = array();

		$sanitized['enabled'] = ! empty( $save['enabled'] ) ? 1 : 0;

		$allowed_types        = \GNS\Schema::TYPES;
		$sanitized['type']    = ( isset( $save['type'] ) && in_array( $save['type'], $allowed_types, true ) )
			? $save['type']
			: 'NewsArticle';

		$sanitized['logo_url'] = isset( $save['logo_url'] ) ? esc_url_raw( $save['logo_url'] ) : '';

		return $sanitized;
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Return the currently active settings tab slug.
	 *
	 * @return string
	 */
	public static function active_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
		return in_array( $tab, array( 'general', 'advanced', 'pinging', 'schema', 'validator', 'ping-log' ), true ) ? $tab : 'general';
	}
}
