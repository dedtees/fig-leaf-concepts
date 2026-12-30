<?php
/**
 * Plugin Name: Fig Leaf SEO for Yoast
 * Description: Fills Yoast SEO with the approved Fig Leaf titles, descriptions, focus keywords, share cards and photo alt text (Tools > Fig Leaf SEO), and adds the agency, service and team schema to Yoast's own schema.
 * Version:     1.0.0
 * Author:      The Fig Leaf Agency
 * Requires PHP: 7.4
 * Requires Plugins: wordpress-seo
 * License:     GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

final class Figleaf_Yoast_SEO {

	const VERSION = '1.0.0';
	const SLUG    = 'figleaf-yoast-seo';
	const BACKUP  = '_figleaf_yoast_backup';
	const OG_META = '_figleaf_og_file';

	/** Yoast post meta written for each page: our field => Yoast meta key. */
	const FIELDS = array(
		'title'          => '_yoast_wpseo_title',
		'description'    => '_yoast_wpseo_metadesc',
		'focus_keyword'  => '_yoast_wpseo_focuskw',
		'og_title'       => '_yoast_wpseo_opengraph-title',
		'og_description' => '_yoast_wpseo_opengraph-description',
		'tw_title'       => '_yoast_wpseo_twitter-title',
		'tw_description' => '_yoast_wpseo_twitter-description',
		'page_type'      => '_yoast_wpseo_schema_page_type',
	);

	private static $data = null;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_' . self::SLUG, array( __CLASS__, 'handle' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );

		// Schema on top of Yoast's graph. Only runs when Yoast prints schema.
		add_filter( 'wpseo_schema_organization', array( __CLASS__, 'schema_organization' ), 20, 2 );
		add_filter( 'wpseo_schema_graph', array( __CLASS__, 'schema_graph' ), 20, 2 );
	}

	public static function data() {
		if ( null === self::$data ) {
			$json       = file_get_contents( __DIR__ . '/data/seo.json' );
			self::$data = json_decode( (string) $json, true );
			if ( ! is_array( self::$data ) ) {
				self::$data = array( 'agency' => array(), 'pages' => array(), 'alt' => array() );
			}
		}
		return self::$data;
	}

	private static function yoast_active() {
		return defined( 'WPSEO_VERSION' );
	}

	/** The page at a path like /about/burke/, or null. */
	public static function page_for( $path ) {
		$path = trim( $path, '/' );
		if ( '' === $path ) {
			$front = (int) get_option( 'page_on_front' );
			return ( 'page' === get_option( 'show_on_front' ) && $front ) ? get_post( $front ) : null;
		}
		$page = get_page_by_path( $path, OBJECT, 'page' );
		return ( $page && 'trash' !== $page->post_status ) ? $page : null;
	}

	/** Our entry for a post ID, or null. */
	private static function entry_for_id( $id ) {
		static $map = null;
		if ( null === $map ) {
			$map = array();
			foreach ( self::data()['pages'] as $p ) {
				$page = self::page_for( $p['path'] );
				if ( $page ) {
					$map[ $page->ID ] = $p;
				}
			}
		}
		return isset( $map[ $id ] ) ? $map[ $id ] : null;
	}

	/* ---------------------------------------------------------------- Admin */

	public static function menu() {
		add_management_page( 'Fig Leaf SEO', 'Fig Leaf SEO', 'manage_options', self::SLUG, array( __CLASS__, 'page' ) );
	}

	public static function notice() {
		if ( ! self::yoast_active() && current_user_can( 'manage_options' ) ) {
			echo '<div class="notice notice-warning"><p><strong>Fig Leaf SEO for Yoast</strong> needs the Yoast SEO plugin. Install and activate Yoast SEO, then open Tools &gt; Fig Leaf SEO.</p></div>';
		}
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$d = self::data();
		echo '<div class="wrap"><h1>Fig Leaf SEO for Yoast</h1>';

		if ( isset( $_GET['done'] ) ) {
			$r = get_transient( self::SLUG . '_result' );
			if ( is_array( $r ) ) {
				echo '<div class="notice notice-success"><p>';
				echo esc_html( $r['msg'] );
				echo '</p></div>';
			}
		}
		if ( ! self::yoast_active() ) {
			echo '<div class="notice notice-error"><p>Yoast SEO is not active. Activate it first.</p></div></div>';
			return;
		}

		echo '<p>Fills each page’s Yoast fields with the approved search title, description, focus keyword and share card, uploads the share images, and fixes the alt text of the photos listed below. ';
		echo 'Fields you already filled in yourself are left alone unless you tick “Replace”. Every value it replaces is saved first, so <em>Undo</em> puts it back.</p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( self::SLUG );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::SLUG ) . '">';
		echo '<p><label><input type="checkbox" name="overwrite" value="1"> Replace fields that already have a value</label></p>';
		echo '<p><button class="button button-primary" name="do" value="import">Fill in Yoast for all pages</button> ';
		echo '<button class="button" name="do" value="undo" onclick="return confirm(\'Put back the values from before the last fill-in?\')">Undo</button></p>';
		echo '</form>';

		echo '<h2>Pages</h2><table class="widefat striped"><thead><tr><th>Page</th><th>Found on this site</th><th>Yoast search title now</th><th>Share image</th></tr></thead><tbody>';
		foreach ( $d['pages'] as $p ) {
			$page = self::page_for( $p['path'] );
			echo '<tr><td><code>' . esc_html( $p['path'] ) . '</code><br>' . esc_html( $p['name'] ) . '</td>';
			if ( $page ) {
				$t   = get_post_meta( $page->ID, '_yoast_wpseo_title', true );
				$img = get_post_meta( $page->ID, '_yoast_wpseo_opengraph-image', true );
				echo '<td><a href="' . esc_url( get_edit_post_link( $page->ID ) ) . '">Yes (' . esc_html( get_post_status( $page ) ) . ')</a></td>';
				echo '<td>' . ( $t === $p['title'] ? '✅ ' : ( $t ? '✏️ ' : '— ' ) ) . esc_html( $t ? $t : 'not set' ) . '</td>';
				echo '<td>' . ( $img ? '✅' : '—' ) . '</td>';
			} else {
				echo '<td colspan="3">⚠️ No page at this address yet. Run the fill-in again after it is published.</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';

		echo '<h2>Photo alt text</h2><p>Photos in the Media Library whose file name starts with one of these get this alt text, if their alt text is empty or just the file name.</p>';
		echo '<table class="widefat striped"><thead><tr><th>File name</th><th>Alt text</th></tr></thead><tbody>';
		foreach ( $d['alt'] as $stem => $alt ) {
			echo '<tr><td><code>' . esc_html( $stem ) . '</code></td><td>' . esc_html( $alt ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( self::SLUG );
		$do  = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';
		$msg = 'undo' === $do ? self::undo() : self::import( ! empty( $_POST['overwrite'] ) );
		set_transient( self::SLUG . '_result', array( 'msg' => $msg ), 300 );
		wp_safe_redirect( admin_url( 'tools.php?page=' . self::SLUG . '&done=1' ) );
		exit;
	}

	/* ---------------------------------------------------------------- Import */

	/** Uploads a bundled share image once; returns attachment ID or 0. */
	private static function og_attachment( $file ) {
		$found = get_posts( array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => self::OG_META,
			'meta_value'  => $file,
			'numberposts' => 1,
			'fields'      => 'ids',
		) );
		if ( $found ) {
			return (int) $found[0];
		}
		$src = __DIR__ . '/og/' . basename( $file );
		if ( ! file_exists( $src ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tmp = wp_tempnam( $file );
		copy( $src, $tmp );
		$id = media_handle_sideload( array( 'name' => basename( $file ), 'tmp_name' => $tmp ), 0 );
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp );
			return 0;
		}
		update_post_meta( $id, self::OG_META, $file );
		return (int) $id;
	}

	private static function set_meta( $id, $key, $value, $overwrite, &$backup, &$changed ) {
		$old = get_post_meta( $id, $key, true );
		if ( (string) $old === (string) $value ) {
			return;
		}
		if ( '' !== (string) $old && ! $overwrite ) {
			return;
		}
		if ( ! array_key_exists( $key, $backup ) ) {
			$backup[ $key ] = $old;
		}
		update_post_meta( $id, $key, wp_slash( $value ) );
		$changed++;
	}

	public static function import( $overwrite ) {
		$d       = self::data();
		$done    = 0;
		$missing = array();
		$fields  = 0;

		foreach ( $d['pages'] as $p ) {
			$page = self::page_for( $p['path'] );
			if ( ! $page ) {
				$missing[] = $p['path'];
				continue;
			}
			$id     = $page->ID;
			$backup = get_post_meta( $id, self::BACKUP, true );
			$backup = is_array( $backup ) ? $backup : array();

			$values = array(
				'title'          => $p['title'],
				'description'    => $p['description'],
				'focus_keyword'  => $p['focus_keyword'],
				'og_title'       => $p['og_title'],
				'og_description' => $p['og_description'],
				'tw_title'       => $p['og_title'],
				'tw_description' => $p['og_description'],
				'page_type'      => isset( $p['page_type'] ) ? $p['page_type'] : '',
			);
			foreach ( self::FIELDS as $field => $key ) {
				if ( '' !== $values[ $field ] ) {
					self::set_meta( $id, $key, $values[ $field ], $overwrite, $backup, $fields );
				}
			}
			if ( ! empty( $p['og_image'] ) ) {
				$att = self::og_attachment( $p['og_image'] );
				if ( $att ) {
					$url = wp_get_attachment_url( $att );
					foreach ( array( 'opengraph', 'twitter' ) as $net ) {
						$before = $fields;
						self::set_meta( $id, '_yoast_wpseo_' . $net . '-image', $url, $overwrite, $backup, $fields );
						if ( $fields > $before ) {
							self::set_meta( $id, '_yoast_wpseo_' . $net . '-image-id', (string) $att, true, $backup, $fields );
						}
					}
				}
			}
			update_post_meta( $id, self::BACKUP, $backup );
			$done++;
		}

		$alts = self::import_alt( $overwrite );
		$org  = self::import_site_settings();

		$msg = sprintf( 'Filled in %d pages (%d Yoast fields changed). Fixed alt text on %d photos.', $done, $fields, $alts );
		if ( $org ) {
			$msg .= ' ' . $org;
		}
		if ( $missing ) {
			$msg .= ' Not on this site yet: ' . implode( ', ', $missing ) . '.';
		}
		return $msg;
	}

	private static function import_alt( $overwrite ) {
		$alt = self::data()['alt'];
		$n   = 0;
		$ids = get_posts( array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'post_mime_type' => 'image',
			'numberposts' => -1,
			'fields'      => 'ids',
		) );
		foreach ( $ids as $id ) {
			$file = (string) get_post_meta( $id, '_wp_attached_file', true );
			$stem = strtolower( pathinfo( $file, PATHINFO_FILENAME ) );
			// file-1, file-scaled, file-1-scaled all count as "file".
			$base = preg_replace( '/(-scaled)?(-\d+)?(-scaled)?$/', '', $stem );
			if ( ! isset( $alt[ $stem ] ) && ! isset( $alt[ $base ] ) ) {
				continue;
			}
			$want = isset( $alt[ $stem ] ) ? $alt[ $stem ] : $alt[ $base ];
			$old  = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			$looks_like_file = ( '' === $old || preg_match( '/^[a-z0-9_-]+$/i', $old ) || strtolower( $old ) === strtolower( get_the_title( $id ) ) );
			if ( $old === $want || ( ! $looks_like_file && ! $overwrite ) ) {
				continue;
			}
			$backup = get_post_meta( $id, self::BACKUP, true );
			$backup = is_array( $backup ) ? $backup : array();
			if ( ! array_key_exists( '_wp_attachment_image_alt', $backup ) ) {
				$backup['_wp_attachment_image_alt'] = $old;
				update_post_meta( $id, self::BACKUP, $backup );
			}
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $want ) );
			$n++;
		}
		return $n;
	}

	/** Fills Yoast's site-wide Organization settings if they are still empty. */
	private static function import_site_settings() {
		if ( ! class_exists( 'WPSEO_Options' ) ) {
			return '';
		}
		$a    = self::data()['agency'];
		$done = array();
		if ( '' === (string) WPSEO_Options::get( 'company_name' ) ) {
			WPSEO_Options::set( 'company_or_person', 'company' );
			WPSEO_Options::set( 'company_name', $a['name'] );
			$done[] = 'organization name';
		}
		if ( '' === (string) WPSEO_Options::get( 'company_alternate_name', '' ) && ! empty( $a['alternateName'] ) ) {
			WPSEO_Options::set( 'company_alternate_name', $a['alternateName'] );
		}
		if ( '' === (string) WPSEO_Options::get( 'company_logo' ) ) {
			$logo = self::og_attachment( 'figleaf-logo-full.png' );
			if ( $logo ) {
				WPSEO_Options::set( 'company_logo', wp_get_attachment_url( $logo ) );
				WPSEO_Options::set( 'company_logo_id', $logo );
				$done[] = 'logo';
			}
		}
		if ( '' === (string) WPSEO_Options::get( 'facebook_site' ) && ! empty( $a['sameAs'][0] ) ) {
			WPSEO_Options::set( 'facebook_site', $a['sameAs'][0] );
			$done[] = 'Facebook page';
		}
		if ( '' === (string) WPSEO_Options::get( 'og_default_image' ) ) {
			$img = self::og_attachment( 'fig-leaf-og-office.jpg' );
			if ( $img ) {
				WPSEO_Options::set( 'og_default_image', wp_get_attachment_url( $img ) );
				WPSEO_Options::set( 'og_default_image_id', $img );
				$done[] = 'default share image';
			}
		}
		return $done ? 'Set Yoast’s ' . implode( ', ', $done ) . '.' : '';
	}

	public static function undo() {
		$ids = get_posts( array(
			'post_type'   => 'any',
			'post_status' => 'any',
			'meta_key'    => self::BACKUP,
			'numberposts' => -1,
			'fields'      => 'ids',
		) );
		$n = 0;
		foreach ( $ids as $id ) {
			$backup = get_post_meta( $id, self::BACKUP, true );
			if ( is_array( $backup ) ) {
				foreach ( $backup as $key => $old ) {
					if ( '' === (string) $old ) {
						delete_post_meta( $id, $key );
					} else {
						update_post_meta( $id, $key, wp_slash( $old ) );
					}
					$n++;
				}
			}
			delete_post_meta( $id, self::BACKUP );
		}
		return sprintf( 'Put back %d earlier values on %d pages and photos. Share images stay in the Media Library.', $n, count( $ids ) );
	}

	/* ---------------------------------------------------------------- Schema */

	/** Yoast's Organization becomes an InsuranceAgency with address, phone and hours. */
	public static function schema_organization( $data, $context = null ) {
		$a = self::data()['agency'];
		if ( empty( $a ) || ! is_array( $data ) ) {
			return $data;
		}
		$data['@type']     = array( 'Organization', 'InsuranceAgency' );
		$data['telephone'] = $a['telephone'];
		$data['email']     = $a['email'];
		if ( ! empty( $a['faxNumber'] ) ) {
			$data['faxNumber'] = $a['faxNumber'];
		}
		if ( empty( $data['description'] ) ) {
			$data['description'] = $a['description'];
		}
		$data['address'] = array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => $a['streetAddress'],
			'addressLocality' => $a['addressLocality'],
			'addressRegion'   => $a['addressRegion'],
			'postalCode'      => $a['postalCode'],
			'addressCountry'  => 'US',
		);
		$data['openingHoursSpecification'] = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => $a['days'],
			'opens'     => $a['opens'],
			'closes'    => $a['closes'],
		);
		$data['areaServed'] = array( '@type' => 'State', 'name' => 'New Jersey' );
		$data['priceRange'] = '$$';
		$data['url']        = home_url( '/' );
		if ( empty( $data['image'] ) && ! empty( $data['logo'] ) ) {
			$data['image'] = array( '@id' => $data['logo']['@id'] ?? '' );
		}
		return $data;
	}

	/** Adds a Service on insurance pages and a Person on team bios. */
	public static function schema_graph( $graph, $context ) {
		if ( ! is_array( $graph ) || ! is_singular() ) {
			return $graph;
		}
		$p = self::entry_for_id( get_queried_object_id() );
		if ( ! $p ) {
			return $graph;
		}
		$org_id  = home_url( '/' ) . '#organization';
		$page_id = isset( $context->canonical ) && $context->canonical ? $context->canonical : get_permalink();

		if ( ! empty( $p['service'] ) ) {
			$graph[] = array(
				'@type'       => 'Service',
				'@id'         => $page_id . '#service',
				'name'        => $p['service'],
				'serviceType' => $p['service'],
				'description' => $p['description'],
				'url'         => $page_id,
				'provider'    => array( '@id' => $org_id ),
				'areaServed'  => array( '@type' => 'State', 'name' => 'New Jersey' ),
			);
		}
		if ( ! empty( $p['person'] ) ) {
			$person = array(
				'@type'    => 'Person',
				'@id'      => $page_id . '#person',
				'name'     => $p['person']['name'],
				'jobTitle' => $p['person']['jobTitle'],
				'url'      => $page_id,
				'worksFor' => array( '@id' => $org_id ),
			);
			$thumb = get_the_post_thumbnail_url( get_queried_object_id(), 'large' );
			if ( $thumb ) {
				$person['image'] = $thumb;
			}
			$graph[] = $person;
			foreach ( $graph as &$piece ) {
				if ( isset( $piece['@type'] ) && in_array( 'ProfilePage', (array) $piece['@type'], true ) ) {
					$piece['mainEntity'] = array( '@id' => $page_id . '#person' );
				}
			}
			unset( $piece );
		}
		return $graph;
	}
}

Figleaf_Yoast_SEO::init();
