<?php
/**
 * Appearance > Fig Leaf Setup: creates the site's pages, menu and logo in one click.
 *
 * Nothing runs on its own. Pages whose address already exists are left alone,
 * so it is safe to run on a site that already has content.
 *
 * @package figleaf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The pages the theme creates, in menu order: slug => [title, pattern].
 *
 * @return array<string, array{0: string, 1: string}>
 */
function figleaf_setup_pages() {
	$pages = array(
		'home'                          => array( 'Home', 'page-home' ),
		'auto-insurance'                => array( 'Auto Insurance', 'page-auto-insurance' ),
		'homeowners-insurance'          => array( 'Homeowners Insurance', 'page-homeowners-insurance' ),
		'boat-insurance'                => array( 'Boat Insurance', 'page-boat-insurance' ),
		'personal-umbrella-insurance'   => array( 'Personal Umbrella Insurance', 'page-personal-umbrella-insurance' ),
		'renters-insurance'             => array( 'Renters Insurance', 'page-renters-insurance' ),
		'condo-insurance'               => array( 'Condo Owners Insurance', 'page-condo-insurance' ),
		'health-insurance'              => array( 'Health Insurance', 'page-health-insurance' ),
		'life-insurance'                => array( 'Life Insurance', 'page-life-insurance' ),
		'pet-insurance'                 => array( 'Pet Insurance', 'page-pet-insurance' ),
		'commercial-auto-insurance'     => array( 'Commercial Auto Insurance', 'page-commercial-auto-insurance' ),
		'workers-comp-insurance'        => array( 'Workers Comp Insurance', 'page-workers-comp-insurance' ),
		'general-liability-insurance'   => array( 'General Liability Insurance', 'page-general-liability-insurance' ),
		'commercial-umbrella-insurance' => array( 'Commercial Umbrella', 'page-commercial-umbrella-insurance' ),
		'employee-benefits'             => array( 'Employee Benefits', 'page-employee-benefits' ),
		'contractors-policies'          => array( 'Contractors Policies', 'page-contractors-policies' ),
		'carriers'                      => array( 'Carriers', 'page-carriers' ),
		'about'                         => array( 'About', 'page-about' ),
		'contact'                       => array( 'Contact', 'page-contact' ),
		'get-a-quote'                   => array( 'Get a Quote', 'page-get-a-quote' ),
	);
	return apply_filters( 'figleaf_setup_pages', $pages );
}

/**
 * The block markup of one of the theme's patterns.
 *
 * @param string $name Pattern name without the figleaf/ prefix.
 * @return string
 */
function figleaf_pattern_content( $name ) {
	$registry = WP_Block_Patterns_Registry::get_instance();
	$pattern  = $registry->get_registered( 'figleaf/' . $name );
	if ( $pattern && ! empty( $pattern['content'] ) ) {
		return $pattern['content'];
	}
	$file = get_theme_file_path( 'patterns/' . $name . '.php' );
	if ( ! file_exists( $file ) ) {
		return '';
	}
	ob_start();
	include $file;
	return ob_get_clean();
}

/**
 * Copy a theme photo into the Media Library once, and return its attachment ID.
 *
 * @param string $relative Path inside assets/images.
 * @return int 0 on failure.
 */
function figleaf_import_image( $relative ) {
	$map = get_option( 'figleaf_media_map', array() );
	if ( ! empty( $map[ $relative ] ) && get_post( $map[ $relative ] ) ) {
		return (int) $map[ $relative ];
	}
	$path = get_theme_file_path( 'assets/images/' . $relative );
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$upload = wp_upload_bits( 'figleaf-' . str_replace( '/', '-', $relative ), null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$type = wp_check_filetype( $upload['file'] );
	$id   = wp_insert_attachment(
		array(
			'post_mime_type' => $type['type'],
			'post_title'     => ucwords( str_replace( array( '-', '_', '600' ), ' ', pathinfo( $relative, PATHINFO_FILENAME ) ) ),
			'post_status'    => 'inherit',
			'post_name'      => 'figleaf-' . sanitize_title( str_replace( '/', '-', pathinfo( $relative, PATHINFO_DIRNAME ) . '-' . pathinfo( $relative, PATHINFO_FILENAME ) ) ),
		),
		$upload['file']
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	$map[ $relative ] = $id;
	update_option( 'figleaf_media_map', $map, false );
	return (int) $id;
}

/**
 * Swap the theme's photo URLs in page content for Media Library copies, so they
 * can be replaced from the editor and survive a theme update.
 *
 * @param string $content Block markup.
 * @return string
 */
function figleaf_localize_images( $content ) {
	$base = get_theme_file_uri( 'assets/images/' );
	if ( ! preg_match_all( '#' . preg_quote( $base, '#' ) . '([A-Za-z0-9_/.-]+\.(?:jpg|jpeg|png))#', $content, $matches ) ) {
		return $content;
	}
	foreach ( array_unique( $matches[1] ) as $relative ) {
		$id = figleaf_import_image( $relative );
		if ( $id ) {
			$content = str_replace( $base . $relative, wp_get_attachment_url( $id ), $content );
		}
	}
	return $content;
}

/**
 * Build the main menu (a Navigation post the header uses).
 *
 * @param array<string, int> $ids Page IDs by slug.
 * @return int|WP_Error
 */
function figleaf_create_menu( $ids ) {
	$link = function ( $label, $slug ) use ( $ids ) {
		if ( empty( $ids[ $slug ] ) ) {
			return '';
		}
		return sprintf(
			'<!-- wp:navigation-link {"label":"%s","type":"page","id":%d,"url":"%s","kind":"post-type"} /-->',
			esc_attr( $label ),
			$ids[ $slug ],
			esc_url( get_permalink( $ids[ $slug ] ) )
		);
	};
	$submenu = function ( $label, $url, $children ) {
		return sprintf(
			'<!-- wp:navigation-submenu {"label":"%s","url":"%s","kind":"custom"} -->%s<!-- /wp:navigation-submenu -->',
			esc_attr( $label ),
			esc_url( $url ),
			implode( '', $children )
		);
	};

	$personal = array();
	foreach ( array( 'auto-insurance', 'homeowners-insurance', 'boat-insurance', 'personal-umbrella-insurance', 'renters-insurance', 'condo-insurance', 'health-insurance', 'life-insurance', 'pet-insurance' ) as $slug ) {
		$personal[] = $link( figleaf_setup_pages()[ $slug ][0], $slug );
	}
	$business = array();
	foreach ( array( 'commercial-auto-insurance', 'workers-comp-insurance', 'general-liability-insurance', 'commercial-umbrella-insurance', 'employee-benefits', 'contractors-policies' ) as $slug ) {
		$business[] = $link( figleaf_setup_pages()[ $slug ][0], $slug );
	}
	$about_url = ! empty( $ids['about'] ) ? get_permalink( $ids['about'] ) : home_url( '/about/' );

	$content = implode(
		'',
		array(
			$submenu( 'Personal Insurance', home_url( '/#coverage' ), $personal ),
			$submenu( 'Business Insurance', home_url( '/#services' ), $business ),
			$link( 'Carriers', 'carriers' ),
			$submenu( 'About', $about_url, array( sprintf( '<!-- wp:navigation-link {"label":"Meet the Team","url":"%s","kind":"custom"} /-->', esc_url( $about_url . '#team' ) ) ) ),
			$link( 'Contact', 'contact' ),
		)
	);

	return wp_insert_post(
		array(
			'post_type'    => 'wp_navigation',
			'post_title'   => 'Main menu',
			'post_status'  => 'publish',
			'post_content' => $content,
		),
		true
	);
}

/**
 * Run the setup. Returns a list of lines describing what happened.
 *
 * @param bool $set_front Make Home the front page.
 * @return string[]
 */
function figleaf_run_setup( $set_front = true ) {
	$report = array();

	if ( '' === get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		flush_rewrite_rules();
		$report[] = 'Turned on plain page addresses (Settings > Permalinks: Post name).';
	}

	$ids = array();
	foreach ( figleaf_setup_pages() as $slug => $page ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing && 'page' !== $existing->post_type ) {
			$existing = null;
		}
		if ( $existing ) {
			$ids[ $slug ] = $existing->ID;
			$report[]     = sprintf( 'Left “%s” alone: a page at /%s/ already exists.', $page[0], $slug );
			continue;
		}
		$content = figleaf_localize_images( figleaf_pattern_content( $page[1] ) );
		$id      = wp_insert_post(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => $page[0],
				'post_name'     => $slug,
				'post_content'  => wp_slash( $content ),
				'page_template' => 'page-full',
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$report[] = sprintf( 'Could not create “%s”: %s', $page[0], $id->get_error_message() );
			continue;
		}
		$ids[ $slug ] = $id;
		$report[]     = sprintf( 'Created “%s”.', $page[0] );
	}

	if ( $set_front && ! empty( $ids['home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
		$report[] = 'Set “Home” as the homepage.';
	}

	$menu = get_posts(
		array(
			'post_type'   => 'wp_navigation',
			'title'       => 'Main menu',
			'post_status' => 'publish',
			'numberposts' => 1,
		)
	);
	if ( $menu ) {
		$report[] = 'Kept the existing “Main menu”.';
	} else {
		$menu_id  = figleaf_create_menu( $ids );
		$report[] = is_wp_error( $menu_id ) ? 'Could not create the menu.' : 'Created the “Main menu” navigation.';
	}

	if ( ! get_option( 'site_logo' ) ) {
		$logo = figleaf_import_image( 'figleaf-logo-full.png' );
		if ( $logo ) {
			update_option( 'site_logo', $logo );
			$report[] = 'Added the Fig Leaf logo to the Media Library and set it as the site logo.';
		}
	}
	if ( ! get_option( 'site_icon' ) ) {
		$report[] = 'Tip: add a browser tab icon under Settings > General > Site Icon.';
	}

	update_option( 'figleaf_setup_done', time() );
	return $report;
}

/**
 * Admin page.
 */
function figleaf_setup_menu() {
	add_theme_page( __( 'Fig Leaf Setup', 'figleaf' ), __( 'Fig Leaf Setup', 'figleaf' ), 'manage_options', 'figleaf-setup', 'figleaf_setup_screen' );
}
add_action( 'admin_menu', 'figleaf_setup_menu' );

/**
 * Render the setup screen and handle its two buttons.
 */
function figleaf_setup_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$report = array();
	if ( isset( $_POST['figleaf_email'] ) && check_admin_referer( 'figleaf_setup' ) ) {
		$email = sanitize_email( wp_unslash( $_POST['figleaf_email'] ) );
		if ( is_email( $email ) ) {
			update_option( 'figleaf_form_email', $email );
			$report[] = 'Saved: form messages go to ' . $email . '.';
		}
		if ( ! empty( $_POST['figleaf_run'] ) ) {
			$report = array_merge( $report, figleaf_run_setup( ! empty( $_POST['figleaf_front'] ) ) );
		}
	}
	$done = get_option( 'figleaf_setup_done' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Fig Leaf Setup', 'figleaf' ); ?></h1>
		<?php if ( $report ) : ?>
			<div class="notice notice-success"><ul style="list-style:disc;padding-left:20px">
				<?php foreach ( $report as $line ) : ?>
					<li><?php echo esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul></div>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'figleaf_setup' ); ?>
			<h2><?php esc_html_e( '1. Where quote and contact form messages go', 'figleaf' ); ?></h2>
			<p><input type="email" class="regular-text" name="figleaf_email" value="<?php echo esc_attr( figleaf_form_recipient() ); ?>"></p>
			<h2><?php esc_html_e( '2. Create the pages and menu', 'figleaf' ); ?></h2>
			<p><?php esc_html_e( 'Creates Home, the 15 insurance pages, Carriers, About, Contact and Get a Quote, copies the photos into the Media Library, builds the main menu and sets the logo. A page whose address already exists is skipped, never overwritten.', 'figleaf' ); ?></p>
			<p><label><input type="checkbox" name="figleaf_run" value="1" <?php checked( ! $done ); ?>> <?php esc_html_e( 'Create the pages and menu', 'figleaf' ); ?></label></p>
			<p><label><input type="checkbox" name="figleaf_front" value="1" checked> <?php esc_html_e( 'Use the new Home page as the homepage', 'figleaf' ); ?></label></p>
			<?php submit_button( __( 'Save and run', 'figleaf' ) ); ?>
		</form>
		<?php if ( $done ) : ?>
			<p><?php esc_html_e( 'Setup has run. Edit pages under Pages, and the header, footer and menu under Appearance > Editor.', 'figleaf' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * A reminder after the theme is switched on.
 */
function figleaf_setup_notice() {
	if ( get_option( 'figleaf_setup_done' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && 'appearance_page_figleaf-setup' === $screen->id ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p>%s <a class="button button-primary" href="%s">%s</a></p></div>',
		esc_html__( 'The Fig Leaf theme is active. One more step creates the pages, menu and logo.', 'figleaf' ),
		esc_url( admin_url( 'themes.php?page=figleaf-setup' ) ),
		esc_html__( 'Open Fig Leaf Setup', 'figleaf' )
	);
}
add_action( 'admin_notices', 'figleaf_setup_notice' );
