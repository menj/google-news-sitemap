<?php
/**
 * Plugin Name: Google News Sitemap
 * Plugin URI:  https://github.com/MENJ/google-news-sitemap
 * Description: Generates a standards-compliant Google News XML sitemap and provides per-post inclusion controls.
 * Version:     1.2.2
 * Text Domain: google-news-sitemap
 * Requires at least: 5.5
 * Requires PHP: 7.4
 * Author:      MENJ
 *
 * @package GoogleNewsSitemap
 */

defined( 'WPINC' ) || die;

define( 'GNS_VERSION',  '1.2.2' );
define( 'GNS_DIR',      __DIR__ );
define( 'GNS_BASENAME', plugin_basename( __FILE__ ) );

// Pluggable compatibility shim (esc_xml for pre-5.5).
require_once GNS_DIR . '/inc/functions-pluggable.php';

// Shared functions.
require_once GNS_DIR . '/inc/functions.php';

// Fire up on plugins_loaded.
add_action( 'plugins_loaded', 'gns', 9 );

// Common sitemap preparations (headers, no-cache, etc.).
add_action( 'gns_sitemap_loaded', 'GNS\sitemap_loaded' );

// Admin.
add_action( 'admin_menu',  array( 'GNS\\Admin\\Main', 'add_options_page' ) );
add_action( 'admin_init',  array( 'GNS\\Admin\\Main', 'register_settings' ), 7 );
add_action( 'admin_init',  array( 'GNS\\Admin\\Main', 'init' ), 9 );

register_activation_hook( __FILE__,   array( 'GNS\\Admin\\Main', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'GNS\\Admin\\Main', 'deactivate' ) );

/**
 * Return the singleton plugin object.
 *
 * @return GNS\Plugin
 */
function &gns() {
	global $gns;
	if ( ! isset( $gns ) ) {
		$gns = new GNS\Plugin();
	}
	return $gns;
}

/**
 * Autoloader — maps GNS\Foo\Bar_Baz → inc/foo/class-bar-baz.php
 *
 * @param string $class_name Namespaced class name.
 */
spl_autoload_register(
	function ( $class_name ) {
		if ( 0 !== strpos( $class_name, 'GNS\\' ) ) {
			return;
		}
		$class_name = str_replace( 'GNS', 'inc', $class_name );
		$class_name = strtolower( $class_name );
		$parts      = explode( '\\', $class_name );
		$leaf       = str_replace( '_', '-', array_pop( $parts ) );
		$file       = realpath( GNS_DIR ) . DIRECTORY_SEPARATOR
		              . implode( DIRECTORY_SEPARATOR, $parts ) . DIRECTORY_SEPARATOR
		              . 'class-' . $leaf . '.php';
		if ( file_exists( $file ) ) {
			include_once $file;
		}
	}
);
