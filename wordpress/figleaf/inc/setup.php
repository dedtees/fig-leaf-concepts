<?php
/**
 * Appearance > Fig Leaf Setup: creates the site's pages from the approved
 * design in one click (content/*.html, listed in content/manifest.json).
 *
 * Nothing runs on its own. Pages that already exist are only replaced when
 * the box for that is ticked, and their earlier content stays in Revisions.
 *
 * @package figleaf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The pages the theme creates, parents first.
 *
 * @return array
 */
function figleaf_manifest() {
	$list = json_decode( (string) file_get_contents( get_theme_file_path( 'content/manifest.json' ) ), true );
	$list = is_array( $list ) ? $list : array();
	usort(
		$list,
		function ( $a, $b ) {
			return substr_count( $a['path'], '/' ) - substr_count( $b['path'], '/' );
		}
	);
	return $list;
}

/**
 * Create or update every page.
 *
 * @param bool $replace   Replace pages that already exist.
 * @param bool $set_front Make Home the homepage.
 * @return array{created: int, updated: int, skipped: int}
 */
function figleaf_run_setup( $replace = true, $set_front = true ) {
	$counts = array(
		'created' => 0,
		'updated' => 0,
		'skipped' => 0,
	);
	$ids    = array();
	kses_remove_filters(); // the pages are the theme's own markup
	foreach ( figleaf_manifest() as $p ) {
		$content = (string) file_get_contents( get_theme_file_path( 'content/' . $p['file'] ) );
		$parts   = explode( '/', $p['path'] );
		$slug    = array_pop( $parts );
		$parent  = $parts ? ( $ids[ implode( '/', $parts ) ] ?? 0 ) : 0;
		$found   = get_page_by_path( $p['path'], OBJECT, 'page' );
		if ( ! $found && 'home' === $p['path'] && get_option( 'page_on_front' ) ) {
			$front = get_post( (int) get_option( 'page_on_front' ) );
			$found = ( $front && 'page' === $front->post_type ) ? $front : null;
		}
		$data = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $p['title'],
			'post_name'    => $slug,
			'post_parent'  => $parent,
			'post_content' => wp_slash( $content ),
		);
		if ( $found ) {
			$ids[ $p['path'] ] = $found->ID;
			if ( ! $replace ) {
				++$counts['skipped'];
				continue;
			}
			// a template from an older version of the theme would make the update fail
			delete_post_meta( $found->ID, '_wp_page_template' );
			$data['ID']         = $found->ID;
			$data['post_title'] = $found->post_title;
			$id                 = wp_update_post( $data, true );
			++$counts['updated'];
		} else {
			$id = wp_insert_post( $data, true );
			++$counts['created'];
		}
		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}
		$ids[ $p['path'] ] = $id;
		update_post_meta( $id, '_wp_page_template', 'default' );
		update_post_meta( $id, '_figleaf_profile', $p['profile'] );
		update_post_meta( $id, '_figleaf_title', wp_slash( $p['doc_title'] ) );
		update_post_meta( $id, '_figleaf_head', wp_slash( $p['head'] ) );
		update_post_meta( $id, '_figleaf_cta', wp_slash( $p['cta'] ) );
		update_post_meta( $id, '_figleaf_fla', wp_slash( $p['fla'] ) );
		update_post_meta( $id, '_figleaf_sprite', wp_slash( $p['sprite'] ) );
		update_post_meta( $id, '_figleaf_fla_html', wp_slash( $p['fla_html'] ) );
		update_post_meta( $id, '_figleaf_current', wp_slash( wp_json_encode( $p['current'] ) ) );
	}
	kses_init_filters();

	if ( $set_front && ! empty( $ids['home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
	}
	if ( '' === get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	flush_rewrite_rules( false );
	update_option( 'figleaf_setup_done', FIGLEAF_VERSION );
	return $counts;
}

add_action(
	'admin_menu',
	function () {
		add_theme_page( __( 'Fig Leaf Setup', 'figleaf' ), __( 'Fig Leaf Setup', 'figleaf' ), 'manage_options', 'figleaf-setup', 'figleaf_setup_screen' );
	}
);

/**
 * The setup screen.
 */
function figleaf_setup_screen() {
	$result = null;
	if ( isset( $_POST['figleaf_email'] ) && check_admin_referer( 'figleaf_setup' ) ) {
		$email = sanitize_email( wp_unslash( $_POST['figleaf_email'] ) );
		if ( is_email( $email ) ) {
			update_option( 'figleaf_form_email', $email );
		}
		if ( ! empty( $_POST['figleaf_run'] ) ) {
			$result = figleaf_run_setup( ! empty( $_POST['figleaf_replace'] ), ! empty( $_POST['figleaf_front'] ) );
		}
	}
	$done = get_option( 'figleaf_setup_done' );
	$up   = FIGLEAF_VERSION !== $done;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Fig Leaf Setup', 'figleaf' ); ?></h1>
		<?php if ( $result ) : ?>
			<div class="notice notice-success"><p>
				<?php
				printf(
					/* translators: 1: created, 2: replaced, 3: left alone */
					esc_html__( 'Done. %1$d pages created, %2$d replaced with the approved design, %3$d left as they were.', 'figleaf' ),
					(int) $result['created'],
					(int) $result['updated'],
					(int) $result['skipped']
				);
				?>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View the site', 'figleaf' ); ?></a>
			</p></div>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'figleaf_setup' ); ?>
			<h2><?php esc_html_e( '1. Where contact and quote form messages go', 'figleaf' ); ?></h2>
			<p><input type="email" class="regular-text" name="figleaf_email" value="<?php echo esc_attr( figleaf_form_recipient() ); ?>"></p>
			<h2><?php esc_html_e( '2. Create the pages', 'figleaf' ); ?></h2>
			<p><?php esc_html_e( 'Creates Home, the 15 insurance pages, Carriers, About with the team bios and testimonials, Contact, the quote pages, Privacy Policy and Terms, exactly as approved.', 'figleaf' ); ?></p>
			<p><label><input type="checkbox" name="figleaf_run" value="1" <?php checked( $up ); ?>> <?php esc_html_e( 'Create the pages', 'figleaf' ); ?></label></p>
			<p><label><input type="checkbox" name="figleaf_replace" value="1" checked> <?php esc_html_e( 'Replace pages that already exist with the approved design (their current content stays in Revisions)', 'figleaf' ); ?></label></p>
			<p><label><input type="checkbox" name="figleaf_front" value="1" checked> <?php esc_html_e( 'Use Home as the homepage', 'figleaf' ); ?></label></p>
			<?php submit_button( __( 'Save and run', 'figleaf' ) ); ?>
		</form>
		<?php if ( $done ) : ?>
			<p><?php esc_html_e( 'Edit pages under Pages, and the header and footer under Appearance > Editor > Patterns.', 'figleaf' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) || FIGLEAF_VERSION === get_option( 'figleaf_setup_done' ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && 'appearance_page_figleaf-setup' === $screen->id ) {
			return;
		}
		printf(
			'<div class="notice notice-info"><p>%s <a class="button button-primary" href="%s">%s</a></p></div>',
			esc_html__( 'The Fig Leaf theme is active. One more step puts the approved pages in place.', 'figleaf' ),
			esc_url( admin_url( 'themes.php?page=figleaf-setup' ) ),
			esc_html__( 'Open Fig Leaf Setup', 'figleaf' )
		);
	}
);
