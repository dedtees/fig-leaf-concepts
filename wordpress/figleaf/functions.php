<?php
/**
 * Fig Leaf Agency theme.
 *
 * The pages are the approved static site's HTML, kept element for element in
 * figleaf/el blocks (inc/el.php), with the site's own CSS and scripts
 * (site/assets, chosen per page in inc/site.php). Appearance > Fig Leaf Setup
 * (inc/setup.php) creates the pages.
 *
 * @package figleaf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FIGLEAF_VERSION', wp_get_theme( get_template() )->get( 'Version' ) );

require get_theme_file_path( 'inc/el.php' );
require get_theme_file_path( 'inc/site.php' );
require get_theme_file_path( 'inc/editor.php' );
require get_theme_file_path( 'inc/setup.php' );

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		remove_theme_support( 'core-block-patterns' );
	}
);
