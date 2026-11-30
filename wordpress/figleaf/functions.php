<?php
/**
 * Fig Leaf Agency theme.
 *
 * @package figleaf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FIGLEAF_VERSION', wp_get_theme( get_template() )->get( 'Version' ) );

/**
 * Version string for a theme file: theme version plus the file's modified time.
 *
 * @param string $file Path inside the theme.
 * @return string
 */
function figleaf_asset_version( $file ) {
	$path = get_theme_file_path( $file );
	return FIGLEAF_VERSION . ( file_exists( $path ) ? '.' . filemtime( $path ) : '' );
}

require get_template_directory() . '/inc/form.php';
require get_template_directory() . '/inc/setup.php';

/**
 * Theme supports and editor styles.
 */
function figleaf_setup() {
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/figleaf.css' );
	add_theme_support( 'custom-logo' );
}
add_action( 'after_setup_theme', 'figleaf_setup' );

/**
 * Front-end styles and the small script for the homepage cards, carrier filter and video.
 */
function figleaf_assets() {
	// The file's own modified time goes in the version, so a theme update
	// always reaches visitors instead of an old cached copy.
	wp_enqueue_style( 'figleaf', get_theme_file_uri( 'assets/css/figleaf.css' ), array(), figleaf_asset_version( 'assets/css/figleaf.css' ) );
	wp_enqueue_script( 'figleaf', get_theme_file_uri( 'assets/js/figleaf.js' ), array(), figleaf_asset_version( 'assets/js/figleaf.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'figleaf_assets' );

/**
 * Block styles editors can pick from the Styles panel.
 */
function figleaf_block_styles() {
	register_block_style( 'core/paragraph', array( 'name' => 'eyebrow', 'label' => __( 'Eyebrow label', 'figleaf' ) ) );
	register_block_style( 'core/paragraph', array( 'name' => 'more-link', 'label' => __( 'Arrow link', 'figleaf' ) ) );
	register_block_style( 'core/button', array( 'name' => 'dark', 'label' => __( 'Dark green', 'figleaf' ) ) );
	register_block_style( 'core/group', array( 'name' => 'card', 'label' => __( 'Card', 'figleaf' ) ) );
	register_block_style( 'core/image', array( 'name' => 'tilted', 'label' => __( 'Tilted, gold edge', 'figleaf' ) ) );
	register_block_style( 'core/image', array( 'name' => 'gold-offset', 'label' => __( 'Gold offset', 'figleaf' ) ) );
}
add_action( 'init', 'figleaf_block_styles' );

/**
 * Pattern categories, so the page layouts and sections are easy to find in the inserter.
 */
function figleaf_pattern_categories() {
	register_block_pattern_category( 'figleaf-pages', array( 'label' => __( 'Fig Leaf: full pages', 'figleaf' ) ) );
	register_block_pattern_category( 'figleaf-sections', array( 'label' => __( 'Fig Leaf: sections', 'figleaf' ) ) );
}
add_action( 'init', 'figleaf_pattern_categories', 9 );

/**
 * [figleaf_year] prints the current year (used in the footer).
 */
add_shortcode(
	'figleaf_year',
	function () {
		return esc_html( wp_date( 'Y' ) );
	}
);

/**
 * Shortcodes don't run inside template parts on every WordPress version, so swap the year in directly.
 */
add_filter(
	'render_block_core/paragraph',
	function ( $content ) {
		return false === strpos( $content, '[figleaf_year]' ) ? $content : str_replace( '[figleaf_year]', esc_html( wp_date( 'Y' ) ), $content );
	}
);

/**
 * Show the theme's logo until one is chosen under Site Logo.
 *
 * @param string $content Rendered block.
 * @return string
 */
function figleaf_default_logo( $content ) {
	if ( '' !== trim( $content ) ) {
		return $content;
	}
	return sprintf(
		'<div class="wp-block-site-logo fl-logo"><a href="%1$s" class="custom-logo-link" rel="home"><img src="%2$s" alt="%3$s" width="230" class="custom-logo"></a></div>',
		esc_url( home_url( '/' ) ),
		esc_url( get_theme_file_uri( 'assets/images/figleaf-logo-full.png' ) ),
		esc_attr__( 'The Fig Leaf Agency', 'figleaf' )
	);
}
add_filter( 'render_block_core/site-logo', 'figleaf_default_logo' );
