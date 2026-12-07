<?php
/**
 * Editor side: the page style setting, the approved site's stylesheets inside
 * the editor (so pages look like the site while editing), and page starters.
 *
 * @package figleaf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		foreach ( array( '_figleaf_profile' ) as $key ) {
			register_post_meta(
				'page',
				$key,
				array(
					'type'          => 'string',
					'single'        => true,
					'show_in_rest'  => true,
					'default'       => '',
					'auth_callback' => function () {
						return current_user_can( 'edit_pages' );
					},
				)
			);
		}

		register_block_pattern_category( 'figleaf-pages', array( 'label' => __( 'Fig Leaf: page starters', 'figleaf' ) ) );
		if ( version_compare( get_bloginfo( 'version' ), '6.5', '>=' ) ) {
			$starters = array(
				'auto-insurance'      => __( 'Insurance page with quote form', 'figleaf' ),
				'boat-insurance'      => __( 'Insurance page with contact form', 'figleaf' ),
				'about--bryan-tomko'  => __( 'Team member bio', 'figleaf' ),
				'privacy-policy'      => __( 'Plain text page', 'figleaf' ),
			);
			foreach ( $starters as $file => $title ) {
				register_block_pattern(
					'figleaf/' . $file,
					array(
						'title'      => $title,
						'categories' => array( 'figleaf-pages' ),
						'postTypes'  => array( 'page' ),
						'blockTypes' => array( 'core/post-content' ),
						'filePath'   => get_theme_file_path( 'content/' . $file . '.html' ),
					)
				);
			}
		}
	}
);

/**
 * Data the editor scripts need.
 *
 * @return array
 */
function figleaf_editor_data() {
	return array(
		'theme'    => get_theme_file_uri(),
		'home'     => home_url( '/' ),
		'profiles' => figleaf_profile_labels(),
	);
}

add_action(
	'enqueue_block_editor_assets',
	function () {
		$data = 'window.figleafEditor = ' . wp_json_encode( figleaf_editor_data() ) . ';';
		wp_add_inline_script( 'figleaf-el-editor-script', $data, 'before' );
		wp_enqueue_script(
			'figleaf-profile-panel',
			get_theme_file_uri( 'blocks/profile-panel.js' ),
			array( 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-i18n', 'wp-editor' ),
			(string) filemtime( get_theme_file_path( 'blocks/profile-panel.js' ) ),
			true
		);
		wp_add_inline_script( 'figleaf-profile-panel', $data, 'before' );
	}
);

// Inside the editor's page frame: the approved site's stylesheets for this page.
add_action(
	'enqueue_block_assets',
	function () {
		if ( ! is_admin() ) {
			return;
		}
		$profile = figleaf_profiles()[ figleaf_page_profile( figleaf_page_id() ) ] ?? array();
		$head    = figleaf_tokens( figleaf_versioned( (string) ( $profile['head'] ?? '' ) ) );
		if ( preg_match_all( '/<link\b[^>]*rel="stylesheet"[^>]*href="([^"]+)"/', $head, $m ) ) {
			foreach ( $m[1] as $i => $href ) {
				wp_enqueue_style( 'figleaf-site-' . $i, html_entity_decode( $href ), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			}
		}
		$css = '.fl-ed-raw{display:contents}.fl-ed-text{display:inline}'
			. '.edit-post-visual-editor__post-title-wrap,.editor-visual-editor__post-title-wrapper{background:#fff;margin:0!important;padding:20px 24px!important;max-width:none!important}'
			. '.edit-post-visual-editor__post-title-wrap .wp-block-post-title,.editor-visual-editor__post-title-wrapper .wp-block-post-title{color:#070d0f;font:600 28px/1.2 system-ui,sans-serif;margin:0}'
			. '.hs-reveal,.pg-reveal{opacity:1!important;transform:none!important}';
		wp_register_style( 'figleaf-editor', false, array(), FIGLEAF_VERSION );
		wp_enqueue_style( 'figleaf-editor' );
		wp_add_inline_style( 'figleaf-editor', $css );
		$attrs = (array) ( $profile['html'] ?? array() );
		wp_register_script( 'figleaf-editor-frame', false, array(), FIGLEAF_VERSION, false );
		wp_enqueue_script( 'figleaf-editor-frame' );
		$id     = figleaf_page_id();
		$sprite = $id ? get_post_meta( $id, '_figleaf_sprite', true ) : '';
		$sprite = $sprite ? $sprite : (string) file_get_contents( get_theme_file_path( 'site/sprite.html' ) );
		wp_add_inline_script(
			'figleaf-editor-frame',
			'(function(){if(window.self===window.top&&!document.querySelector(".block-editor-iframe__body,.editor-styles-wrapper"))return;'
			. 'Object.entries(' . wp_json_encode( (object) $attrs ) . ').forEach(function(a){document.documentElement.setAttribute(a[0],a[1]);});'
			. 'var s=' . wp_json_encode( $sprite ) . ';function add(){if(document.getElementById("figleaf-sprite"))return;var d=document.createElement("div");d.id="figleaf-sprite";d.hidden=true;d.innerHTML=s;document.body.appendChild(d);}'
			. 'if(document.body)add();else document.addEventListener("DOMContentLoaded",add);})();'
		);
	}
);
