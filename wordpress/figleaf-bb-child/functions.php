<?php
/**
 * Fig Leaf child theme: loads the brand fonts, the approved site styles and
 * the small front-end script after the parent theme. It adds files only; it
 * never removes another theme's or plugin's files, and turns no WordPress
 * feature off.
 *
 * Where things live:
 * - css/site.css  header, utility bar, menus, footer, floating actions
 * - css/home.css  homepage sections (classes set on Beaver Builder rows,
 *                 columns and modules under Advanced > Class)
 * - css/hero.css, js/hero.js  the homepage hero (photo panels, rotating word)
 * - js/site.js    animated icons, parallax, photo fade, video, reveal,
 *                 translate panel, floating actions (no jQuery)
 *
 * @package FigLeafChild
 */

defined( 'ABSPATH' ) || exit;

define( 'FIGLEAF_CHILD_VERSION', '2.0.4' );

/**
 * Enqueue the brand fonts, the approved styles and the front-end script.
 */
function figleaf_child_enqueue() {
	$dir = get_stylesheet_directory_uri();
	wp_enqueue_style( 'figleaf-fonts', $dir . '/css/fonts.css', array(), FIGLEAF_CHILD_VERSION );
	wp_enqueue_style( 'figleaf-site', $dir . '/css/site.css', array( 'figleaf-fonts' ), FIGLEAF_CHILD_VERSION );
	wp_enqueue_style( 'figleaf-home', $dir . '/css/home.css', array( 'figleaf-site' ), FIGLEAF_CHILD_VERSION );
	// The homepage hero (an HTML module holding the approved hero markup).
	wp_enqueue_style( 'figleaf-hero', $dir . '/css/hero.css', array( 'figleaf-home' ), FIGLEAF_CHILD_VERSION );
	wp_enqueue_script(
		'figleaf-hero',
		$dir . '/js/hero.js',
		array(),
		FIGLEAF_CHILD_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_enqueue_script(
		'figleaf-site',
		$dir . '/js/site.js',
		array(),
		FIGLEAF_CHILD_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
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
 * Mark the page as able to run scripts before it is drawn, so controls that
 * need JavaScript (the language button) only show when they will work.
 */
function figleaf_child_js_flag() {
	wp_print_inline_script_tag( "document.documentElement.classList.add('fls-js');" );
}
add_action( 'wp_head', 'figleaf_child_js_flag', 0 );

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
