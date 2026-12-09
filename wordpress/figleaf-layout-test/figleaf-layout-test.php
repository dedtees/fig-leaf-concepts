<?php
/**
 * Plugin Name:       Fig Leaf Layout Test
 * Description:       Proof of method: builds the Fig Leaf homepage as a private Beaver Builder page from a JSON spec, using stock modules plus one custom hero module. Everything it adds can be removed from Tools > Fig Leaf Layout Test.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Fig Leaf Insurance Agency
 * License:           GPL-2.0-or-later
 * Text Domain:       figleaf-layout-test
 *
 * @package FigLeafLayoutTest
 */

defined( 'ABSPATH' ) || exit;

define( 'FLT_VERSION', '0.1.0' );
define( 'FLT_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLT_URL', plugin_dir_url( __FILE__ ) );

/*
 * Meta key that marks everything this plugin creates (the test page and the
 * imported images). "Remove test content" deletes only posts carrying it.
 */
define( 'FLT_MARKER', '_flt_test' );

require_once FLT_DIR . 'includes/class-flt-importer.php';
require_once FLT_DIR . 'includes/class-flt-admin.php';

/**
 * Register the custom hero module once Beaver Builder has loaded.
 */
function flt_register_modules() {
	if ( class_exists( 'FLBuilder' ) && class_exists( 'FLBuilderModule' ) ) {
		require_once FLT_DIR . 'modules/figleaf-hero-rotator/figleaf-hero-rotator.php';
	}
}
add_action( 'init', 'flt_register_modules' );

if ( is_admin() ) {
	FLT_Admin::init();
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once FLT_DIR . 'includes/class-flt-cli.php';
	WP_CLI::add_command( 'figleaf-test', 'FLT_CLI' );
}
