<?php
/**
 * Plugin Name:       Fig Leaf Site
 * Description:       The Fig Leaf Agency's live-site features: office settings (hours, closures, announcements, contact details, quote page) with shortcodes, and the office status and hero rotator Beaver Builder modules. The build tool is a separate plugin, Fig Leaf Build, used only while building.
 * Version:           2.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            The Fig Leaf Agency
 * License:           GPL-2.0-or-later
 * Text Domain:       figleaf-site
 *
 * @package FigLeafSite
 */

defined( 'ABSPATH' ) || exit;

define( 'FLS_VERSION', '2.1.0' );
define( 'FLS_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLS_URL', plugin_dir_url( __FILE__ ) );

require_once FLS_DIR . 'includes/class-fls-office.php';

FLS_Office::init();

if ( is_admin() ) {
	require_once FLS_DIR . 'includes/class-fls-health.php';
	FLS_Health::init();
}

/**
 * Register the custom Beaver Builder modules once Beaver Builder has loaded.
 */
function fls_register_modules() {
	if ( ! class_exists( 'FLBuilder' ) || ! class_exists( 'FLBuilderModule' ) ) {
		return;
	}
	require_once FLS_DIR . 'modules/figleaf-hero-rotator/figleaf-hero-rotator.php';
	require_once FLS_DIR . 'modules/figleaf-office-status/figleaf-office-status.php';
}
add_action( 'init', 'fls_register_modules' );

/**
 * Menu items with the class "fls-menu-label" are headings for a dropdown
 * (Personal Insurance, Business Insurance), not links: drop their address so
 * the menu has no "#" links, and make them keyboard buttons.
 *
 * @param array   $atts Link attributes.
 * @param WP_Post $item Menu item.
 * @return array
 */
function fls_menu_label_atts( $atts, $item ) {
	if ( is_array( $item->classes ) && in_array( 'fls-menu-label', $item->classes, true ) ) {
		unset( $atts['href'] );
		// A heading that opens its list: reachable and operable by keyboard.
		$atts['role']          = 'button';
		$atts['tabindex']      = '0';
		$atts['aria-expanded'] = 'false';
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'fls_menu_label_atts', 10, 2 );
