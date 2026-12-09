<?php
/**
 * Plugin Name:       Fig Leaf Build
 * Description:       Developer tool, not needed by the live site: builds the Fig Leaf header, footer, menus, saved rows and homepage from the specs in build/, and can remove exactly what it made. Install it to build or rebuild, then deactivate and delete it. Pages it made keep working without it.
 * Version:           2.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  figleaf-site
 * Author:            The Fig Leaf Agency
 * License:           GPL-2.0-or-later
 * Text Domain:       figleaf-build
 *
 * @package FigLeafBuild
 */

defined( 'ABSPATH' ) || exit;

define( 'FLB_VERSION', '2.1.0' );
define( 'FLB_DIR', plugin_dir_path( __FILE__ ) );

/*
 * Fig Leaf Site 2.0.x still carried the build tool. Running both would
 * show two copies of it, so this one waits until Fig Leaf Site is 2.1 or
 * later.
 */
if ( class_exists( 'FLS_Build' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>Fig Leaf Build needs Fig Leaf Site 2.1 or later. Update Fig Leaf Site first.</p></div>';
		}
	);
	return;
}

require_once FLB_DIR . 'includes/class-flb-layout.php';
require_once FLB_DIR . 'includes/class-flb-build.php';

if ( is_admin() ) {
	require_once FLB_DIR . 'includes/class-flb-admin.php';
	FLB_Admin::init();
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once FLB_DIR . 'includes/class-flb-cli.php';
	WP_CLI::add_command( 'figleaf', 'FLB_CLI' );
}
