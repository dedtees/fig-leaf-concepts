<?php
/**
 * Plugin Name:       Fig Leaf Site
 * Description:       The Fig Leaf Agency's site features: office settings (hours, closures, announcements, contact details) with shortcodes, the office status and hero rotator Beaver Builder modules, and the reproducible build tool under Tools > Fig Leaf Build.
 * Version:           1.2.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            The Fig Leaf Agency
 * License:           GPL-2.0-or-later
 * Text Domain:       figleaf-site
 *
 * @package FigLeafSite
 */

defined( 'ABSPATH' ) || exit;

define( 'FLS_VERSION', '1.2.1' );
define( 'FLS_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLS_URL', plugin_dir_url( __FILE__ ) );

require_once FLS_DIR . 'includes/class-fls-office.php';
require_once FLS_DIR . 'includes/class-fls-layout.php';
require_once FLS_DIR . 'includes/class-fls-build.php';
require_once FLS_DIR . 'includes/class-fls-admin.php';

FLS_Office::init();

/**
 * Register the custom Beaver Builder modules once Beaver Builder has loaded.
 * If the old Fig Leaf Layout Test plugin is still active, its copy of the
 * hero module is used and this one is skipped.
 */
function fls_register_modules() {
	if ( ! class_exists( 'FLBuilder' ) || ! class_exists( 'FLBuilderModule' ) ) {
		return;
	}
	if ( ! class_exists( 'FLT_Hero_Rotator_Module' ) ) {
		require_once FLS_DIR . 'modules/figleaf-hero-rotator/figleaf-hero-rotator.php';
	}
	require_once FLS_DIR . 'modules/figleaf-office-status/figleaf-office-status.php';
}
add_action( 'init', 'fls_register_modules' );

/**
 * Menu items with the class "fls-menu-label" are headings for a dropdown
 * (Personal Insurance, Business Insurance), not links: drop their address so
 * the menu has no "#" links.
 *
 * @param array   $atts Link attributes.
 * @param WP_Post $item Menu item.
 * @return array
 */
function fls_menu_label_atts( $atts, $item ) {
	if ( is_array( $item->classes ) && in_array( 'fls-menu-label', $item->classes, true ) ) {
		unset( $atts['href'] );
		$atts['role'] = 'presentation';
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'fls_menu_label_atts', 10, 2 );

if ( is_admin() ) {
	FLS_Admin::init();
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once FLS_DIR . 'includes/class-fls-cli.php';
	WP_CLI::add_command( 'figleaf', 'FLS_CLI' );
}
