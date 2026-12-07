<?php
/**
 * Serves each page the way the approved site does: the same stylesheets and
 * scripts in the same order, the same <html> attributes, and nothing extra
 * from WordPress that would change how it looks.
 *
 * Which set of stylesheets and scripts a page gets is its "page style"
 * (profiles.json), chosen in the editor's sidebar under "Fig Leaf page style".
 *
 * @package figleaf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The page styles, from profiles.json.
 *
 * @return array
 */
function figleaf_profiles() {
	static $profiles = null;
	if ( null === $profiles ) {
		$profiles = json_decode( (string) file_get_contents( get_theme_file_path( 'profiles.json' ) ), true );
		$profiles = is_array( $profiles ) ? $profiles : array();
	}
	return $profiles;
}

/**
 * Names shown in the editor for each page style.
 *
 * @return array<string, string>
 */
function figleaf_profile_labels() {
	return array(
		'home'                 => __( 'Homepage', 'figleaf' ),
		'auto-insurance'       => __( 'Insurance page with quote form (like Auto, Condo, Renters)', 'figleaf' ),
		'homeowners-insurance' => __( 'Insurance page (Homeowners)', 'figleaf' ),
		'boat-insurance'       => __( 'Insurance page with contact form (like Boat, Life, Business)', 'figleaf' ),
		'carriers'             => __( 'Carriers', 'figleaf' ),
		'bryan-tomko'          => __( 'About and team bios', 'figleaf' ),
		'testimonials'         => __( 'Testimonials', 'figleaf' ),
		'contact'              => __( 'Contact', 'figleaf' ),
		'crq-form'             => __( 'Quote form', 'figleaf' ),
		'privacy-policy'       => __( 'Plain page (Privacy, Terms)', 'figleaf' ),
	);
}

/**
 * The page being shown (or edited), if it's a page.
 *
 * @return int
 */
function figleaf_page_id() {
	if ( is_admin() ) {
		return isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	return is_singular() ? (int) get_queried_object_id() : 0;
}

/**
 * The page style for a page: its saved choice, or a guess from its content.
 *
 * @param int $id Post ID.
 * @return string
 */
function figleaf_page_profile( $id ) {
	$profiles = figleaf_profiles();
	$name     = $id ? get_post_meta( $id, '_figleaf_profile', true ) : '';
	if ( $name && isset( $profiles[ $name ] ) ) {
		return $name;
	}
	if ( $id && (int) get_option( 'page_on_front' ) === $id ) {
		return 'home';
	}
	$content = $id ? (string) get_post_field( 'post_content', $id ) : '';
	if ( false !== strpos( $content, 'pg--service' ) ) {
		return false !== strpos( $content, 'data-contact-form' ) ? 'boat-insurance' : 'auto-insurance';
	}
	return 'privacy-policy';
}

/* ------------------------------------------------------------------ */
/* Keep WordPress's own front-end styling out of the way               */
/* ------------------------------------------------------------------ */

add_action(
	'after_setup_theme',
	function () {
		if ( is_admin() ) {
			return;
		}
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
		remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles' );
		remove_action( 'wp_footer', 'the_block_template_skip_link' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
		remove_action( 'wp_head', 'wp_print_auto_sizes_contain_css_fix', 1 );
		remove_filter( 'the_content', 'wp_filter_content_tags', 12 );
		remove_filter( 'the_content', 'capital_P_dangit', 11 );
	}
);
add_filter( 'run_wptexturize', '__return_false' );
add_filter( 'option_use_smilies', '__return_false' );
add_filter( 'wp_lazy_loading_enabled', '__return_false' );
add_filter( 'wp_img_tag_add_loading_optimization_attrs', '__return_false' );
add_filter( 'wp_img_tag_add_decoding_attr', '__return_false' );
add_filter( 'wp_img_tag_add_width_and_height_attr', '__return_false' );
add_filter( 'wp_img_tag_add_srcset_and_sizes_attr', '__return_false' );
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );
add_filter( 'wp_iframe_tag_add_loading_attr', '__return_false' );
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

// Only the admin bar's own styles (when signed in) stay; the design brings its own.
add_action(
	'wp_print_styles',
	function () {
		if ( is_admin() ) {
			return;
		}
		$keep = array( 'admin-bar', 'dashicons' );
		wp_styles()->queue = array_values(
			array_filter(
				wp_styles()->queue,
				function ( $h ) use ( $keep ) {
					return in_array( $h, $keep, true );
				}
			)
		);
	},
	0
);
add_action(
	'wp_print_footer_scripts',
	function () {
		$keep = array( 'admin-bar', 'dashicons' );
		wp_styles()->queue = array_values( array_intersect( wp_styles()->queue, $keep ) );
	},
	0
);

/* ------------------------------------------------------------------ */
/* <html>, <head>, <body> and the end of the page                       */
/* ------------------------------------------------------------------ */

add_filter(
	'language_attributes',
	function ( $out ) {
		if ( is_admin() ) {
			return $out;
		}
		$p = figleaf_profiles()[ figleaf_page_profile( figleaf_page_id() ) ] ?? array();
		foreach ( (array) ( $p['html'] ?? array() ) as $k => $v ) {
			$out .= ' ' . esc_attr( $k ) . '="' . esc_attr( (string) $v ) . '"';
		}
		return $out;
	}
);

add_filter(
	'body_class',
	function ( $classes ) {
		return is_admin_bar_showing() ? array( 'admin-bar' ) : array();
	},
	999
);

add_filter(
	'pre_get_document_title',
	function ( $title ) {
		$id = figleaf_page_id();
		$t  = $id ? get_post_meta( $id, '_figleaf_title', true ) : '';
		return $t ? wp_strip_all_tags( html_entity_decode( $t, ENT_QUOTES, 'UTF-8' ) ) : $title;
	}
);
add_filter( 'document_title_separator', function () { return '|'; } );

/**
 * A stylesheet or script address with the file's modified time, so an updated
 * theme is never hidden behind a cached copy (SiteGround and browsers cache hard).
 *
 * @param string $html Profile HTML.
 * @return string
 */
function figleaf_versioned( $html ) {
	return preg_replace_callback(
		'/\{\{asset:([^}?#]*)\}\}/',
		function ( $m ) {
			$path = get_theme_file_path( 'site/' . $m[1] );
			$url  = get_theme_file_uri( 'site/' . $m[1] );
			return file_exists( $path ) && preg_match( '/\.(css|js)$/', $m[1] ) ? $url . '?ver=' . filemtime( $path ) : $url;
		},
		$html
	);
}

add_action(
	'wp_head',
	function () {
		$id = figleaf_page_id();
		$p  = figleaf_profiles()[ figleaf_page_profile( $id ) ] ?? array();
		echo "\n" . figleaf_tokens( figleaf_versioned( (string) ( $p['head'] ?? '' ) ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own markup.
		$own = $id ? get_post_meta( $id, '_figleaf_head', true ) : '';
		// The page's search and share tags and schema. If an SEO plugin (Yoast, Rank Math, AIOSEO) is
		// running it prints its own, so ours stand aside rather than doubling every tag.
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
			$own = '';
		}
		if ( $own ) {
			echo figleaf_tokens( $own ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	},
	2
);

add_action(
	'wp_footer',
	function () {
		$p = figleaf_profiles()[ figleaf_page_profile( figleaf_page_id() ) ] ?? array();
		echo "\n" . figleaf_tokens( figleaf_versioned( (string) ( $p['foot'] ?? '' ) ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	},
	5
);

// Our own page shell, the same as WordPress's but without its extra wrapper <div>.
add_filter(
	'template_include',
	function ( $template ) {
		if ( 'template-canvas.php' === basename( $template ) ) {
			return get_theme_file_path( 'canvas.php' );
		}
		return $template;
	},
	100
);

/**
 * Strip the outer tag WordPress adds around a block's output.
 *
 * @param string $html Block output.
 * @return string
 */
function figleaf_unwrap( $html ) {
	$start = strpos( $html, '>' );
	$end   = strrpos( $html, '</' );
	if ( false === $start || false === $end || $end < $start ) {
		return $html;
	}
	return substr( $html, $start + 1, $end - $start - 1 );
}

add_filter(
	'render_block',
	function ( $html, $b ) {
		$name = isset( $b['blockName'] ) ? $b['blockName'] : '';
		if ( is_admin() ) {
			return $html;
		}
		if ( 'core/template-part' === $name ) {
			return figleaf_page_marks( figleaf_unwrap( $html ), isset( $b['attrs']['slug'] ) ? $b['attrs']['slug'] : '' );
		}
		if ( 'core/post-content' === $name ) {
			return figleaf_unwrap( $html );
		}
		return $html;
	},
	10,
	2
);

/* ------------------------------------------------------------------ */
/* Per-page details in the header, footer and forms                     */
/* ------------------------------------------------------------------ */

/**
 * Normalise an address for comparing.
 *
 * @param string $url Address.
 * @return string
 */
function figleaf_url_key( $url ) {
	$path = wp_parse_url( $url, PHP_URL_PATH );
	$frag = wp_parse_url( $url, PHP_URL_FRAGMENT );
	return trailingslashit( (string) $path ) . ( $frag ? '#' . $frag : '' );
}

/**
 * The header and footer as the approved site shows them on this page: menu
 * links to this page marked as current, and the "Get a Quote" buttons pointing
 * at the page's own quote form where it has one.
 *
 * @param string $html Header or footer HTML.
 * @param string $part Template part slug (header or footer).
 * @return string
 */
function figleaf_page_marks( $html, $part ) {
	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $html;
	}
	$id      = figleaf_page_id();
	$current = $id ? get_post_meta( $id, '_figleaf_current', true ) : '';
	$list    = '' === $current ? ( $id ? array( get_permalink( $id ) ) : array() ) : (array) json_decode( $current, true );
	// each entry is "part|address|n": the n-th link to that address in that part (0 = first)
	$marks = array();
	foreach ( $list as $u ) {
		$bits = explode( '|', (string) $u );
		if ( 3 === count( $bits ) && $bits[0] !== $part ) {
			continue;
		}
		$addr                                        = 3 === count( $bits ) ? $bits[1] : $bits[0];
		$marks[ figleaf_url_key( figleaf_tokens( $addr ) ) ][] = 3 === count( $bits ) ? (int) $bits[2] : -1;
	}
	$seen = array();
	$swap    = array(
		'site-header__cta' => $id ? get_post_meta( $id, '_figleaf_cta', true ) : '',
		'fla__quote'       => $id ? get_post_meta( $id, '_figleaf_fla', true ) : '',
	);
	$p = new WP_HTML_Tag_Processor( $html );
	while ( $p->next_tag( 'a' ) ) {
		foreach ( $swap as $class => $href ) {
			if ( $href && $p->has_class( $class ) ) {
				$p->set_attribute( 'href', figleaf_tokens( $href ) );
			}
		}
		$href = (string) $p->get_attribute( 'href' );
		if ( '' === $href || '#' === $href[0] ) {
			continue;
		}
		$key          = figleaf_url_key( $href );
		$n            = isset( $seen[ $key ] ) ? $seen[ $key ] : 0;
		$seen[ $key ] = $n + 1;
		if ( isset( $marks[ $key ] ) && ( in_array( $n, $marks[ $key ], true ) || in_array( -1, $marks[ $key ], true ) ) && ! $p->has_class( 'site-header__brand' ) ) {
			$p->set_attribute( 'aria-current', 'page' );
		}
	}
	$html = $p->get_updated_html();
	// pages like the quote form show only the back-to-top button
	$own = ( $id && 'footer' === $part ) ? get_post_meta( $id, '_figleaf_fla_html', true ) : '';
	$at  = $own ? strpos( $html, '<div class="fla ' ) : false;
	if ( false !== $at ) {
		$html = substr( $html, 0, $at ) . figleaf_tokens( $own ) . "\n";
	}
	return $html;
}

add_filter(
	'figleaf_el_attrs',
	function ( $attrs, $tag ) {
		if ( ! is_admin() && 'form' === $tag && array_key_exists( 'data-contact-form', $attrs ) ) {
			$attrs['data-endpoint'] = rest_url( 'figleaf/v1/contact' );
			$attrs['data-mailto']   = figleaf_form_recipient();
		}
		return $attrs;
	},
	10,
	2
);

/* ------------------------------------------------------------------ */
/* Contact and quote forms send through WordPress                       */
/* ------------------------------------------------------------------ */

/**
 * Where form messages go.
 *
 * @return string
 */
function figleaf_form_recipient() {
	$email = get_option( 'figleaf_form_email', 'quotes@figleafagency.com' );
	return is_email( $email ) ? $email : get_option( 'admin_email' );
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'figleaf/v1',
			'/contact',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'figleaf_contact_send',
			)
		);
	}
);

/**
 * Email a form submission to the agency.
 *
 * @param WP_REST_Request $req Request.
 * @return WP_REST_Response
 */
function figleaf_contact_send( $req ) {
	$f = function ( $k ) use ( $req ) {
		return sanitize_text_field( (string) $req->get_param( $k ) );
	};
	if ( '' !== $f( 'company_website' ) ) {
		return new WP_REST_Response( array( 'ok' => true ), 200 ); // spam trap
	}
	$name  = $f( 'name' );
	$email = sanitize_email( $f( 'email' ) );
	$type  = $f( 'insurance_type' );
	if ( '' === $name || ! is_email( $email ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 400 );
	}
	$page  = esc_url_raw( (string) $req->get_param( 'page' ) );
	$lines = array( 'Name: ' . $name, 'Email: ' . $email, 'Phone: ' . $f( 'phone' ) );
	if ( $type ) {
		$lines[] = 'About: ' . $type;
	}
	if ( $f( 'boat_year' ) . $f( 'boat_make' ) . $f( 'boat_model' ) ) {
		$lines[] = 'Boat: ' . trim( $f( 'boat_year' ) . ' ' . $f( 'boat_make' ) . ' ' . $f( 'boat_model' ) );
	}
	$lines[] = '';
	$lines[] = sanitize_textarea_field( (string) $req->get_param( 'message' ) );
	$lines[] = '';
	$lines[] = 'Sent from ' . $page;
	$contact = false !== strpos( $page, '/contact' );
	$subject = $contact ? 'Message from the website' . ( $type ? ': ' . $type : '' ) : sprintf( '%s quote request: %s', $type ? $type : 'Insurance', $name );
	$sent    = wp_mail( figleaf_form_recipient(), $subject, implode( "\n", $lines ), array( 'Reply-To: ' . $name . ' <' . $email . '>' ) );
	return new WP_REST_Response( array( 'ok' => (bool) $sent ), $sent ? 200 : 500 );
}
