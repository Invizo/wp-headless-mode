<?php
/**
 * Plugin Name:     Advance Headless Mode
 * Description:     Transforms WordPress into a headless CMS. Redirect front-end traffic, enable CORS, preview drafts, and harden security — all from a simple admin UI.
 * Version:         1.0.0
 * Author:          Invizo
 * Author URI:      https://invizo.io
 * License:         GPLv2 or later
 * License URI:     https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:     advance-headless-mode
 * Requires at least: 6.4
 * Requires PHP:      8.1
 *
 * @package AdvanceHeadlessMode
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ADVANCE_HEADLESS_MODE_VERSION', '1.0.0' );
define( 'ADVANCE_HEADLESS_MODE_PATH', plugin_dir_path( __FILE__ ) );
define( 'ADVANCE_HEADLESS_MODE_URL', plugin_dir_url( __FILE__ ) );

/**
 * PSR-4 autoloader.
 *
 * @param string $class_name Fully-qualified class name.
 */
function advance_headless_mode_autoload( $class_name ) {
	$prefix   = 'AdvanceHeadlessMode\\';
	$base_dir = ADVANCE_HEADLESS_MODE_PATH . 'src/';

	if ( 0 !== strpos( $class_name, $prefix ) ) {
		return;
	}

	$relative_class = substr( $class_name, strlen( $prefix ) );
	$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

	if ( file_exists( $file ) ) {
		require $file;
	}
}
spl_autoload_register( 'advance_headless_mode_autoload' );

/**
 * Boot the plugin.
 *
 * @return \AdvanceHeadlessMode\Plugin
 */
function advance_headless_mode() {
	return \AdvanceHeadlessMode\Plugin::instance( __FILE__ );
}
advance_headless_mode();
