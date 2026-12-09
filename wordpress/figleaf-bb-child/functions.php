<?php
/**
 * Fig Leaf child theme: loads the brand fonts and styles after the parent
 * theme. It adds styles only; it never removes another theme's or plugin's
 * files, and turns no WordPress feature off.
 *
 * @package FigLeafChild
 */

defined( 'ABSPATH' ) || exit;

define( 'FIGLEAF_CHILD_VERSION', '1.1.1' );

/**
 * Enqueue the brand fonts and styles.
 */
function figleaf_child_enqueue() {
	$dir = get_stylesheet_directory_uri();
	wp_enqueue_style( 'figleaf-fonts', $dir . '/css/fonts.css', array(), FIGLEAF_CHILD_VERSION );
	wp_enqueue_style( 'figleaf-brand', $dir . '/css/brand.css', array( 'figleaf-fonts' ), FIGLEAF_CHILD_VERSION );
}
add_action( 'wp_enqueue_scripts', 'figleaf_child_enqueue', 1000 );

/**
 * Preload the two fonts every page uses first, so text doesn't shift.
 */
function figleaf_child_preload_fonts() {
	$dir = get_stylesheet_directory_uri() . '/fonts/';
	foreach ( array( 'source-sans-3-var.woff2', 'gelasio-var.woff2' ) as $font ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $dir . $font ) );
	}
}
add_action( 'wp_head', 'figleaf_child_preload_fonts', 1 );

/**
 * Brand colours in the editor's colour pickers.
 */
function figleaf_child_setup() {
	add_theme_support(
		'editor-color-palette',
		array(
			array(
				'name'  => 'Ink',
				'slug'  => 'fl-ink',
				'color' => '#070d0f',
			),
			array(
				'name'  => 'Forest',
				'slug'  => 'fl-forest',
				'color' => '#17402b',
			),
			array(
				'name'  => 'Leaf',
				'slug'  => 'fl-leaf',
				'color' => '#3f8a5a',
			),
			array(
				'name'  => 'Sage',
				'slug'  => 'fl-sage',
				'color' => '#a9c7b4',
			),
			array(
				'name'  => 'Gold',
				'slug'  => 'fl-gold',
				'color' => '#e8c27e',
			),
			array(
				'name'  => 'White',
				'slug'  => 'fl-white',
				'color' => '#ffffff',
			),
		)
	);
}
add_action( 'after_setup_theme', 'figleaf_child_setup', 20 );
