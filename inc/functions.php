<?php
/**
 * Shared Helper Functions
 *
 * @package GoogleNewsSitemap
 */

namespace GNS;

/**
 * Common preparations when the sitemap feed is loaded.
 * Hooked into gns_sitemap_loaded action.
 */
function sitemap_loaded() {
	add_filter( 'wp_headers', __NAMESPACE__ . '\\headers' );

	gns()->is_news = true;

	setlocale( LC_NUMERIC, 'C' );

	add_filter( 'split_the_query', '__return_false' );
	remove_action( 'template_redirect', 'redirect_canonical' );

	// Suppress public errors that could break XML output.
	@ini_set( 'display_errors', 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.PHP.IniSet.display_errors_Disallowed

	// Remove CDN / rewrite filters that corrupt URLs inside XML.
	remove_all_filters( 'plugins_url' );
	remove_all_filters( 'wp_get_attachment_url' );
	remove_all_filters( 'image_downsize' );
	remove_all_actions( 'widgets_init' );
	remove_all_actions( 'wp_footer' );
}

/**
 * HTTP response headers for XML sitemap feeds.
 *
 * @param array $headers Existing headers.
 * @return array Modified headers.
 */
function headers( $headers ) {
	$headers['Status']       = '200';
	$headers['X-Robots-Tag'] = 'noindex, follow';
	$headers['Content-Type'] = 'application/xml; charset=' . get_bloginfo( 'charset' );

	return array_merge( $headers, wp_get_nocache_headers() );
}

/**
 * Retrieve a plugin default setting.
 *
 * @param string|false $key Setting key, or false for all defaults.
 * @return mixed
 */
function get_default_settings( $key = false ) {
	$defaults = gns()->defaults();

	if ( $key ) {
		return isset( $defaults[ $key ] ) ? $defaults[ $key ] : null;
	}

	return $defaults;
}

/**
 * Sanitise and clamp a numeric value.
 *
 * @param mixed    $number   Input value.
 * @param int|float $min     Minimum.
 * @param int|float $max     Maximum.
 * @param int       $decimals Number of decimal places (0 = integer).
 * @return int|float
 */
function sanitize_number( $number, $min = 1, $max = 168, $decimals = 0 ) {
	if ( ! is_numeric( $number ) ) {
		return $number;
	}
	setlocale( LC_NUMERIC, 'C' );
	$number = $decimals ? floatval( str_replace( ',', '.', $number ) ) : intval( $number );
	$number = min( max( $min, $number ), $max );
	return number_format( $number, $decimals, '.', '' );
}

/**
 * Resolve the URL to the XSL stylesheet for the news sitemap.
 * Falls back to the plugin's own stylesheet if no theme override is found.
 *
 * @param string $sitemap Sitemap slug (e.g. 'news').
 * @return string|false Stylesheet URL or false if not found.
 */
function get_stylesheet_url( $sitemap = 'news' ) {
	$file = 'assets/sitemap-' . $sitemap . '.xsl';

	if ( file_exists( get_stylesheet_directory() . '/' . $file ) ) {
		$url = get_stylesheet_directory_uri() . '/' . $file;
	} elseif ( file_exists( get_template_directory() . '/' . $file ) ) {
		$url = get_template_directory_uri() . '/' . $file;
	} elseif ( file_exists( GNS_DIR . '/' . $file ) ) {
		$url = plugins_url( $file, GNS_BASENAME );
	} else {
		$url = false;
	}

	return apply_filters( 'gns_stylesheet_url', $url );
}
