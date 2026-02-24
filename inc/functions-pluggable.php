<?php
/**
 * Pluggable Functions
 *
 * @package GoogleNewsSitemap
 */

if ( ! function_exists( 'esc_xml' ) ) :
	/**
	 * Minimal XML escaping shim for WordPress < 5.5.
	 *
	 * @param string $text Raw text.
	 * @return string Escaped text safe for XML output.
	 */
	function esc_xml( $text ) {
		$text = ent2ncr( $text );
		$text = wp_strip_all_tags( $text );
		return esc_html( $text );
	}
endif;

/**
 * Is the current request a Google News sitemap feed?
 *
 * @return bool
 */
if ( ! function_exists( 'is_google_news_sitemap' ) ) {
	function is_google_news_sitemap() {
		return isset( $GLOBALS['gns'] ) && $GLOBALS['gns']->is_news;
	}
}
