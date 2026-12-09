<?php
/**
 * The reproducible build: turns the specs in build/specs into the site's
 * images, menus, Themer header and footer, saved rows and homepage.
 *
 * Safety rules (the old theme's Setup screen overwrote pages; this must not):
 * - It only ever changes things it created itself, which it marks with
 *   the _fls_build_key meta. Nothing else on the site is touched.
 * - Before replacing something it created, it checks a fingerprint taken
 *   when it wrote it. If an editor has changed it since, it is left alone
 *   unless "Replace even if edited" is ticked for that run.
 * - Every run is logged on the build screen.
 *
 * @package FigLeafBuild
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build steps.
 */
class FLB_Build {

	const KEY   = '_fls_build_key';
	const PRINT = '_fls_build_print';
	const STATE = 'fls_build_state';

	/** Post meta: earlier versions of a layout, newest first (max 3). */
	const BACKUP = '_flb_backups';

	/**
	 * Steps in the order they run.
	 *
	 * @return array<string, string> step => description
	 */
	public static function steps() {
		return array(
			'images' => 'Copy the logo, badges and homepage photos into the Media Library',
			'site'   => 'Site icon, Beaver Builder row width (1240 px) and menu breakpoint (1000 px)',
			'menus'  => 'Main menu and the three footer menus',
			'header' => 'Site-wide header (Beaver Themer)',
			'footer' => 'Site-wide footer (Beaver Themer)',
			'rows'   => 'Saved rows for the row library',
			'home'   => 'Homepage, set as the site\'s front page',
		);
	}

	/**
	 * Log lines for the current run.
	 *
	 * @var string[]
	 */
	private $log = array();

	/**
	 * Warnings for the current run.
	 *
	 * @var string[]
	 */
	private $warnings = array();

	/**
	 * Replace items even if an editor changed them.
	 *
	 * @var bool
	 */
	private $force = false;

	/**
	 * Validate only: build every layout and report, but save nothing.
	 *
	 * @var bool
	 */
	private $dry_run = false;

	/**
	 * Whether the images step ran (and reported missing images) this run.
	 *
	 * @var bool
	 */
	private $images_ran = false;

	/**
	 * Problems that stop the run before anything is written.
	 *
	 * @var string[]
	 */
	private $blocking = array();

	/**
	 * Set up a run.
	 *
	 * @param bool $force   Replace edited items.
	 * @param bool $dry_run Validate only.
	 */
	public function __construct( $force = false, $dry_run = false ) {
		$this->force   = (bool) $force;
		$this->dry_run = (bool) $dry_run;
	}

	/**
	 * What the site needs before the build can run.
	 *
	 * @return string[] Problems; empty when ready.
	 */
	public static function requirements() {
		$problems = array();
		if ( ! class_exists( 'FLBuilderModel' ) ) {
			$problems[] = 'Beaver Builder is not active.';
		}
		if ( ! class_exists( 'FLS_Office' ) ) {
			$problems[] = 'The Fig Leaf Site plugin is not active. The pages the build makes use its modules and shortcodes.';
		}
		if ( ! post_type_exists( 'fl-theme-layout' ) ) {
			$problems[] = 'Beaver Themer is not active (needed for the header and footer).';
		}
		if ( 'figleaf-bb-child' !== get_stylesheet() ) {
			$problems[] = 'The Fig Leaf child theme is not the active theme (Appearance > Themes). The build still runs, but pages won\'t look right.';
		}
		foreach ( self::themer_conflicts() as $layout ) {
			if ( $layout['site_wide'] ) {
				$problems[] = 'Another ' . $layout['type'] . ' layout, "' . $layout['title'] . '" (ID ' . $layout['id'] . '), is published for the entire site. Beaver Themer may show it instead of the Fig Leaf ' . $layout['type'] . '. Use "Set other headers and footers to Draft" below.';
			}
		}
		return $problems;
	}

	/**
	 * Run one or more steps.
	 *
	 * @param string[] $steps Step names; empty for all.
	 * @return array{log:string[], warnings:string[]}
	 */
	public function run( array $steps = array() ) {
		$all   = array_keys( self::steps() );
		$steps = $steps ? array_values( array_intersect( $all, $steps ) ) : $all;

		// Strict validation: rehearse the whole run first and write nothing
		// if any layout is broken (unknown module, unresolved placeholder).
		if ( ! $this->dry_run ) {
			$rehearsal = new self( $this->force, true );
			$rehearsal->images_ran = in_array( 'images', $steps, true );
			$rehearsal->run( $steps );
			if ( $rehearsal->blocking ) {
				$result = array(
					'log'      => array( 'Stopped before writing anything: the check found problems that would break a page. Nothing was changed.' ),
					'warnings' => array_values( array_unique( $rehearsal->blocking ) ),
				);
				update_option( 'fls_build_last_run', $result + array( 'time' => time() ), false );
				return $result;
			}
		}

		// Later steps need the images and menus; load what exists.
		$images = $this->find_images();
		$menus  = $this->find_menus();

		foreach ( $steps as $step ) {
			$this->log[] = '— ' . self::steps()[ $step ];
			switch ( $step ) {
				case 'images':
					$images           = $this->step_images();
					$this->images_ran = true;
					break;
				case 'site':
					$this->step_site( $images );
					break;
				case 'menus':
					$menus = $this->step_menus();
					break;
				case 'header':
				case 'footer':
					$this->step_themer( $step, $images, $menus );
					break;
				case 'rows':
					$this->step_rows( $images, $menus );
					break;
				case 'home':
					$this->step_home( $images, $menus );
					break;
			}
			if ( ! $this->dry_run ) {
				$state          = get_option( self::STATE, array() );
				$state[ $step ] = array(
					'time' => time(),
					'user' => get_current_user_id(),
				);
				update_option( self::STATE, $state, false );
			}
		}

		$result = array(
			'log'      => $this->log,
			'warnings' => array_values( array_unique( array_merge( $this->blocking, $this->warnings ) ) ),
		);
		if ( ! $this->dry_run ) {
			update_option( 'fls_build_last_run', $result + array( 'time' => time() ), false );
		}
		return $result;
	}

	/**
	 * Read a spec file from build/specs.
	 *
	 * @param string $name File name without .json.
	 * @return array
	 */
	public static function spec( $name ) {
		$path = FLB_DIR . 'build/specs/' . sanitize_file_name( $name ) . '.json';
		$json = is_readable( $path ) ? json_decode( (string) file_get_contents( $path ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		return is_array( $json ) ? $json : array();
	}

	/* ---- Images ------------------------------------------------------------ */

	/**
	 * Images the build has already imported.
	 *
	 * @return array<string, array{id:int, url:string}>
	 */
	public static function images_by_key() {
		return ( new self( false, true ) )->find_images();
	}

	/**
	 * Images the build imported, by key.
	 *
	 * @return array
	 */
	private function find_images() {
		$found = array();
		$ids   = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin build only.
			)
		);
		foreach ( $ids as $id ) {
			$key                        = (string) get_post_meta( $id, self::KEY, true );
			$found[ substr( $key, 6 ) ] = array(
				'id'  => (int) $id,
				'url' => (string) wp_get_attachment_url( $id ),
			);
		}
		return $found;
	}

	/**
	 * Import every image in build/specs/images.json that isn't there yet.
	 *
	 * @return array Images by key.
	 */
	private function step_images() {
		$existing = $this->find_images();
		if ( $this->dry_run ) {
			$this->log[] = count( self::spec( 'images' ) ) . ' images listed, ' . count( $existing ) . ' already imported.';
			$images      = $existing;
			foreach ( array_keys( self::spec( 'images' ) ) as $key ) {
				if ( ! isset( $images[ $key ] ) ) {
					$images[ $key ] = array(
						'id'  => 0,
						'url' => 'about:blank',
					);
				}
			}
			return $images;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$added = 0;
		foreach ( self::spec( 'images' ) as $key => $image ) {
			if ( isset( $existing[ $key ] ) ) {
				self::fill_caption( $existing[ $key ]['id'], $image );
				continue;
			}
			if ( ! empty( $image['file'] ) ) {
				$source = FLB_DIR . 'build/images/' . basename( $image['file'] );
				$tmp    = wp_tempnam( basename( $source ) );
				if ( ! is_readable( $source ) || ! copy( $source, $tmp ) ) {
					$this->warnings[] = 'Image "' . $key . '": the bundled file is missing.';
					continue;
				}
				$name = basename( $source );
			} elseif ( ! empty( $image['url'] ) ) {
				$tmp = download_url( esc_url_raw( $image['url'] ), 30 );
				if ( is_wp_error( $tmp ) ) {
					$this->warnings[] = 'Image "' . $key . '": download failed (' . $tmp->get_error_message() . ').';
					continue;
				}
				$name = basename( (string) wp_parse_url( $image['url'], PHP_URL_PATH ) );
			} else {
				continue;
			}

			$id = media_handle_sideload(
				array(
					'name'     => $name,
					'tmp_name' => $tmp,
				),
				0,
				isset( $image['title'] ) ? $image['title'] : null
			);
			if ( is_wp_error( $id ) ) {
				wp_delete_file( $tmp );
				$this->warnings[] = 'Image "' . $key . '": ' . $id->get_error_message();
				continue;
			}
			update_post_meta( $id, self::KEY, 'image:' . $key );
			if ( ! empty( $image['alt'] ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $image['alt'] ) );
			}
			self::fill_caption( (int) $id, $image );
			$existing[ $key ] = array(
				'id'  => (int) $id,
				'url' => (string) wp_get_attachment_url( $id ),
			);
			++$added;
		}
		$this->log[] = $added . ' images added, ' . ( count( $existing ) - $added ) . ' already there.';
		return $existing;
	}

	/**
	 * Give an image the caption its spec asks for (the Photo module shows the
	 * media library caption), unless an editor has already written one.
	 *
	 * @param int   $id    Attachment ID.
	 * @param array $image Image spec.
	 */
	private static function fill_caption( $id, array $image ) {
		if ( empty( $image['caption'] ) || ! $id ) {
			return;
		}
		$post = get_post( $id );
		if ( $post && '' === trim( (string) $post->post_excerpt ) ) {
			wp_update_post(
				array(
					'ID'           => $id,
					'post_excerpt' => sanitize_text_field( $image['caption'] ),
				)
			);
		}
	}

	/* ---- Site settings ------------------------------------------------------ */

	/**
	 * Site icon and Beaver Builder's default row width.
	 *
	 * @param array $images Images by key.
	 */
	private function step_site( array $images ) {
		if ( $this->dry_run ) {
			$this->log[] = 'Would set the site icon, a 1240 px row width and a 1000 px medium breakpoint.';
			return;
		}
		if ( ! empty( $images['site-icon'] ) ) {
			$current = (int) get_option( 'site_icon' );
			if ( ! $current || $current === $images['site-icon']['id'] || $this->force ) {
				update_option( 'site_icon', $images['site-icon']['id'] );
				$this->log[] = 'Site icon set.';
			} else {
				$this->log[] = 'Site icon left alone: one was already chosen.';
			}
		}

		if ( method_exists( 'FLBuilderModel', 'get_global_settings' ) && method_exists( 'FLBuilderModel', 'save_global_settings' ) ) {
			$settings = (array) FLBuilderModel::get_global_settings();
			if ( array_key_exists( 'row_width', $settings ) ) {
				$settings['row_width'] = '1240';
				$this->log[]           = 'Beaver Builder row width set to 1240 px.';
				// The approved header switches to the menu button at 1000 px. Beaver Builder's
				// menu script uses the "medium" breakpoint, so move it from its 992 px default
				// to 1000 px. A value someone already changed is left alone.
				if ( ! isset( $settings['medium_breakpoint'] ) || 992 === (int) $settings['medium_breakpoint'] || $this->force ) {
					$settings['medium_breakpoint'] = '1000';
					$this->log[]                   = 'Beaver Builder medium breakpoint set to 1000 px (the approved menu switch).';
				} elseif ( 1000 !== (int) $settings['medium_breakpoint'] ) {
					$this->log[] = 'Beaver Builder medium breakpoint left at ' . (int) $settings['medium_breakpoint'] . ' px: it had been changed.';
				}
				FLBuilderModel::save_global_settings( $settings );
				return;
			}
		}
		$this->warnings[] = 'Row width not set automatically: set it under Settings > Beaver Builder > or in the builder\'s Global Settings (Rows > Max Width 1240).';
	}

	/* ---- Menus --------------------------------------------------------------- */

	/**
	 * Menus the build created, by key.
	 *
	 * @return array<string, string> key => slug
	 */
	private function find_menus() {
		$found = array();
		foreach ( wp_get_nav_menus() as $menu ) {
			$key = (string) get_term_meta( $menu->term_id, self::KEY, true );
			if ( 0 === strpos( $key, 'menu:' ) ) {
				$found[ substr( $key, 5 ) ] = $menu->slug;
			}
		}
		return $found;
	}

	/**
	 * A fingerprint of a menu's items.
	 *
	 * @param int $menu_id Menu term ID.
	 * @return string
	 */
	private static function menu_print( $menu_id ) {
		$items = wp_get_nav_menu_items( $menu_id );
		$parts = array();
		foreach ( $items ? $items : array() as $item ) {
			$parts[] = $item->title . '|' . $item->url . '|' . $item->menu_item_parent . '|' . $item->menu_order;
		}
		return md5( implode( "\n", $parts ) );
	}

	/**
	 * Create or refresh the menus in build/specs/menus.json.
	 *
	 * @return array<string, string> key => slug
	 */
	private function step_menus() {
		$found = $this->find_menus();
		foreach ( self::spec( 'menus' ) as $key => $menu ) {
			$existing = isset( $found[ $key ] ) ? wp_get_nav_menu_object( $found[ $key ] ) : false;

			if ( $this->dry_run ) {
				$this->log[]   = 'Menu "' . $menu['name'] . '": ' . ( $existing ? 'would refresh' : 'would create' ) . '.';
				$found[ $key ] = $existing ? $existing->slug : sanitize_title( $menu['name'] );
				continue;
			}

			if ( $existing ) {
				$stored = (string) get_term_meta( $existing->term_id, self::PRINT, true );
				if ( ! $this->force && self::menu_print( $existing->term_id ) !== $stored ) {
					$this->log[] = 'Menu "' . $existing->name . '" was edited since the build made it: left alone.';
					continue;
				}
				foreach ( (array) wp_get_nav_menu_items( $existing->term_id ) as $item ) {
					wp_delete_post( $item->ID, true );
				}
				$menu_id = $existing->term_id;
			} else {
				$menu_id = wp_create_nav_menu( $menu['name'] );
				if ( is_wp_error( $menu_id ) ) {
					$this->warnings[] = 'Menu "' . $menu['name'] . '": ' . $menu_id->get_error_message();
					continue;
				}
				update_term_meta( $menu_id, self::KEY, 'menu:' . $key );
			}

			$this->add_menu_items( $menu_id, $menu['items'], 0 );
			update_term_meta( $menu_id, self::PRINT, self::menu_print( $menu_id ) );
			$found[ $key ] = get_term( $menu_id )->slug;
			$this->log[]   = 'Menu "' . $menu['name'] . '" ' . ( $existing ? 'refreshed' : 'created' ) . '.';
		}
		return $found;
	}

	/**
	 * Add menu items, with children.
	 *
	 * @param int   $menu_id   Menu term ID.
	 * @param array $items     Items: title, path (or label: true), class, children.
	 * @param int   $parent_id Parent item ID.
	 */
	private function add_menu_items( $menu_id, array $items, $parent_id ) {
		foreach ( $items as $item ) {
			$is_label = ! empty( $item['label'] );
			$item_id  = wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'     => $item['title'],
					'menu-item-url'       => $is_label ? '' : ( 0 === strpos( $item['path'], '#' ) ? $item['path'] : home_url( $item['path'] ) ),
					'menu-item-type'      => 'custom',
					'menu-item-status'    => 'publish',
					'menu-item-parent-id' => $parent_id,
					'menu-item-classes'   => trim( ( $is_label ? 'fls-menu-label ' : '' ) . ( isset( $item['class'] ) ? sanitize_html_class( $item['class'] ) : '' ) ),
				)
			);
			if ( ! is_wp_error( $item_id ) && ! empty( $item['children'] ) ) {
				$this->add_menu_items( $menu_id, $item['children'], $item_id );
			}
		}
	}

	/* ---- Layout posts ---------------------------------------------------------- */

	/**
	 * Find the post the build made for a key.
	 *
	 * @param string $key       Build key.
	 * @param string $post_type Post type.
	 * @return int Post ID or 0.
	 */
	private static function find_post( $key, $post_type ) {
		$ids = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin build only.
				'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- admin build only.
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Create or refresh a post with a Beaver Builder layout.
	 *
	 * @param string $key   Build key.
	 * @param array  $post  wp_insert_post fields (post_type, post_title, post_name, post_status).
	 * @param array  $rows  Row specs.
	 * @param array  $images Images by key.
	 * @param array  $menus  Menus by key.
	 * @param array  $meta  Extra meta to set.
	 * @param array  $terms Taxonomy => term slugs.
	 * @return int Post ID, or 0 when left alone or on error.
	 */
	private function upsert_layout( $key, array $post, array $rows, array $images, array $menus, array $meta = array(), array $terms = array() ) {
		$layout = new FLB_Layout( $images, $menus );
		$data   = $layout->build( $rows );
		foreach ( $layout->errors as $e ) {
			$this->blocking[] = $post['post_title'] . ': ' . $e;
		}
		// A placeholder left in the data would show as text on the page.
		// Images are checked separately: the images step may still fetch them.
		if ( preg_match_all( '/\{\{(?!image)[a-z_]+:[^}]*\}\}/', maybe_serialize( $data ), $m ) ) {
			foreach ( array_unique( $m[0] ) as $token ) {
				$this->blocking[] = $post['post_title'] . ': placeholder ' . $token . ' could not be filled in.';
			}
		}
		$missing_images = array_filter(
			$layout->warnings,
			function ( $w ) {
				return false !== strpos( $w, 'was not imported' );
			}
		);
		foreach ( $layout->warnings as $w ) {
			// A missing image is already reported once by the images step.
			if ( ! $this->images_ran || false === strpos( $w, 'was not imported' ) ) {
				$this->warnings[] = $post['post_title'] . ': ' . $w;
			}
		}

		$existing = self::find_post( $key, $post['post_type'] );
		if ( $this->dry_run ) {
			$this->log[] = '"' . $post['post_title'] . '": ' . count( $data ) . ' nodes; would ' . ( $existing ? 'refresh' : 'create' ) . ' it.';
			return 0;
		}

		if ( $existing && ! $this->force && (string) get_post_meta( $existing, self::PRINT, true ) !== FLB_Layout::fingerprint( $existing ) ) {
			$this->log[] = '"' . $post['post_title'] . '" was edited since the build made it: left alone.';
			return 0;
		}
		// Draft protection: someone has unpublished changes open in Beaver
		// Builder. Never overwrite those, even with "Replace even if edited".
		if ( $existing && FLB_Layout::has_unpublished_draft( $existing ) ) {
			$this->warnings[] = '"' . $post['post_title'] . '" has unpublished changes in Beaver Builder: left alone. Publish or discard them, then run again.';
			return 0;
		}
		if ( $missing_images ) {
			$this->warnings[] = '"' . $post['post_title'] . '" not written: ' . count( $missing_images ) . ' of its images are missing. Run the Images step, then this one again.';
			return 0;
		}
		if ( $existing ) {
			self::backup( $existing );
		}

		$post['post_content'] = $layout->plain_copy();
		if ( $existing ) {
			$post['ID'] = $existing;
			$id         = wp_update_post( $post, true );
		} else {
			$id = wp_insert_post( $post, true );
		}
		if ( is_wp_error( $id ) ) {
			$this->warnings[] = $post['post_title'] . ': ' . $id->get_error_message();
			return 0;
		}

		update_post_meta( $id, self::KEY, $key );
		foreach ( $meta as $meta_key => $value ) {
			update_post_meta( $id, $meta_key, $value );
		}
		foreach ( $terms as $taxonomy => $slugs ) {
			wp_set_object_terms( $id, $slugs, $taxonomy );
		}
		FLB_Layout::save( $id, $data );
		update_post_meta( $id, self::PRINT, FLB_Layout::fingerprint( $id ) );

		$this->log[] = '"' . $post['post_title'] . '" ' . ( $existing ? 'refreshed' : 'created' ) . ' (' . count( $data ) . ' nodes).';
		return (int) $id;
	}

	/**
	 * Themer header or footer, shown on every page.
	 *
	 * @param string $which  header or footer.
	 * @param array  $images Images by key.
	 * @param array  $menus  Menus by key.
	 */
	private function step_themer( $which, array $images, array $menus ) {
		if ( ! post_type_exists( 'fl-theme-layout' ) && ! $this->dry_run ) {
			$this->warnings[] = 'Beaver Themer is not active, so the ' . $which . ' was not built.';
			return;
		}
		$spec = self::spec( $which );
		$meta = array(
			'_fl_theme_layout_type'        => $which,
			'_fl_theme_builder_locations'  => array( 'general:site' ),
			'_fl_theme_builder_exclusions' => array(),
		);
		if ( 'header' === $which ) {
			$meta['_fl_theme_layout_settings'] = array(
				'sticky'     => '0',
				'shrink'     => '0',
				'overlay'    => '0',
				'overlay_bg' => 'transparent',
			);
		}
		$this->upsert_layout(
			$which,
			array(
				'post_type'   => 'fl-theme-layout',
				'post_title'  => $spec['title'],
				'post_status' => 'publish',
			),
			$spec['rows'],
			$images,
			$menus,
			$meta
		);
		if ( ! $this->dry_run ) {
			foreach ( self::themer_conflicts() as $layout ) {
				if ( $layout['type'] === $which ) {
					$this->warnings[] = 'Another ' . $which . ', "' . $layout['title'] . '", is still published' . ( $layout['site_wide'] ? ' for the entire site' : '' ) . '. If the Fig Leaf ' . $which . ' doesn\'t show, set it to Draft (section 1).';
				}
			}
			self::clear_caches();
		}
	}

	/**
	 * Each homepage row marked save_as becomes a saved row in the library.
	 *
	 * @param array $images Images by key.
	 * @param array $menus  Menus by key.
	 */
	private function step_rows( array $images, array $menus ) {
		if ( ! taxonomy_exists( 'fl-builder-template-type' ) && ! $this->dry_run ) {
			$this->warnings[] = 'Beaver Builder\'s saved-row library was not found, so no rows were saved.';
			return;
		}
		foreach ( self::spec( 'home' )['rows'] as $row ) {
			if ( empty( $row['save_as'] ) ) {
				continue;
			}
			$this->upsert_layout(
				'row:' . sanitize_key( $row['label'] ),
				array(
					'post_type'   => 'fl-builder-template',
					'post_title'  => 'Fig Leaf – ' . $row['save_as'],
					'post_status' => 'publish',
				),
				array( $row ),
				$images,
				$menus,
				array(
					'_fl_builder_template_id'     => substr( md5( 'fls-row-' . $row['label'] ), 0, 13 ),
					'_fl_builder_template_global' => false,
				),
				array( 'fl-builder-template-type' => array( 'row' ) )
			);
		}
	}

	/**
	 * The homepage, set as the front page.
	 *
	 * @param array $images Images by key.
	 * @param array $menus  Menus by key.
	 */
	private function step_home( array $images, array $menus ) {
		$spec = self::spec( 'home' );
		$id   = $this->upsert_layout(
			'home',
			array(
				'post_type'   => 'page',
				'post_title'  => $spec['title'],
				'post_name'   => $spec['slug'],
				'post_status' => 'publish',
			),
			$spec['rows'],
			$images,
			$menus
		);
		$id   = $id ? $id : self::find_post( 'home', 'page' );
		if ( $id && ! $this->dry_run ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
			$this->log[] = 'Set as the front page (Settings > Reading).';
		}
	}

	/* ---- Other site-wide headers and footers ----------------------------------- */

	const PARKED = 'fls_parked_layouts';

	/**
	 * Published Themer headers and footers the build did not make. If one of
	 * them is set to show on the whole site, it competes with the Fig Leaf
	 * header or footer and Beaver Themer may show it instead.
	 *
	 * @return array<int, array{id:int, title:string, type:string, locations:string[], site_wide:bool}>
	 */
	public static function themer_conflicts() {
		if ( ! post_type_exists( 'fl-theme-layout' ) ) {
			return array();
		}
		$out = array();
		$ids = get_posts(
			array(
				'post_type'      => 'fl-theme-layout',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$type = (string) get_post_meta( $id, '_fl_theme_layout_type', true );
			if ( ! in_array( $type, array( 'header', 'footer' ), true ) || get_post_meta( $id, self::KEY, true ) ) {
				continue;
			}
			$locations = (array) get_post_meta( $id, '_fl_theme_builder_locations', true );
			$out[]     = array(
				'id'        => (int) $id,
				'title'     => (string) get_the_title( $id ),
				'type'      => $type,
				'locations' => array_values( array_filter( array_map( 'strval', $locations ) ) ),
				'site_wide' => in_array( 'general:site', $locations, true ),
			);
		}
		return $out;
	}

	/**
	 * Set the other headers and footers to Draft, remembering them so that
	 * restore_parked() (and Remove) can publish them again.
	 *
	 * @return string Message.
	 */
	public static function park_conflicts() {
		$parked = (array) get_option( self::PARKED, array() );
		$names  = array();
		foreach ( self::themer_conflicts() as $layout ) {
			$result = wp_update_post(
				array(
					'ID'          => $layout['id'],
					'post_status' => 'draft',
				),
				true
			);
			if ( ! is_wp_error( $result ) ) {
				$parked[] = $layout['id'];
				$names[]  = '"' . $layout['title'] . '"';
			}
		}
		update_option( self::PARKED, array_values( array_unique( array_map( 'intval', $parked ) ) ), false );
		self::clear_caches();
		return $names ? 'Set to Draft: ' . implode( ', ', $names ) . '. "Restore" publishes them again.' : 'There were no other published headers or footers.';
	}

	/**
	 * Publish again the layouts park_conflicts() set to Draft.
	 *
	 * @return string Message.
	 */
	public static function restore_parked() {
		$count = 0;
		foreach ( (array) get_option( self::PARKED, array() ) as $id ) {
			if ( 'draft' === get_post_status( $id ) && ! is_wp_error(
				wp_update_post(
					array(
						'ID'          => (int) $id,
						'post_status' => 'publish',
					),
					true
				)
			) ) {
				++$count;
			}
		}
		delete_option( self::PARKED );
		self::clear_caches();
		return sprintf( 'Published %d header and footer layouts again.', $count );
	}

	/**
	 * Clear Beaver Builder's and SiteGround's caches so changes show at once.
	 */
	public static function clear_caches() {
		if ( method_exists( 'FLBuilderModel', 'delete_asset_cache_for_all_posts' ) ) {
			FLBuilderModel::delete_asset_cache_for_all_posts();
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
	}

	/* ---- Backups ---------------------------------------------------------------- */

	/**
	 * Keep the current layout of a build-made post before it is replaced.
	 *
	 * @param int $post_id Post ID.
	 */
	private static function backup( $post_id ) {
		$data = get_post_meta( $post_id, '_fl_builder_data', true );
		if ( ! $data ) {
			return;
		}
		$backups = (array) get_post_meta( $post_id, self::BACKUP, true );
		array_unshift(
			$backups,
			array(
				'time'    => time(),
				'user'    => get_current_user_id(),
				'data'    => $data,
				'content' => (string) get_post_field( 'post_content', $post_id ),
			)
		);
		update_post_meta( $post_id, self::BACKUP, array_slice( array_filter( $backups ), 0, 3 ) );
	}

	/**
	 * When the newest backup of a post was taken, or 0.
	 *
	 * @param int $post_id Post ID.
	 * @return int
	 */
	public static function backup_time( $post_id ) {
		$backups = (array) get_post_meta( $post_id, self::BACKUP, true );
		return isset( $backups[0]['time'] ) ? (int) $backups[0]['time'] : 0;
	}

	/**
	 * Put back the layout as it was before the build last replaced it.
	 * The layout being replaced is kept as a backup in turn, so a restore
	 * can itself be undone.
	 *
	 * @param int $post_id Post ID.
	 * @return string Message.
	 */
	public static function restore_backup( $post_id ) {
		$post_id = (int) $post_id;
		if ( ! get_post_meta( $post_id, self::KEY, true ) ) {
			return 'Nothing restored: that item was not made by the build.';
		}
		$backups = (array) get_post_meta( $post_id, self::BACKUP, true );
		if ( empty( $backups[0]['data'] ) ) {
			return 'Nothing restored: there is no earlier version.';
		}
		$restore = array_shift( $backups );
		$current = get_post_meta( $post_id, '_fl_builder_data', true );
		if ( $current ) {
			array_unshift(
				$backups,
				array(
					'time'    => time(),
					'user'    => get_current_user_id(),
					'data'    => $current,
					'content' => (string) get_post_field( 'post_content', $post_id ),
				)
			);
		}
		wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => $restore['content'],
			)
		);
		FLB_Layout::save( $post_id, $restore['data'] );
		update_post_meta( $post_id, self::BACKUP, array_slice( $backups, 0, 3 ) );
		update_post_meta( $post_id, self::PRINT, FLB_Layout::fingerprint( $post_id ) );
		return '"' . get_the_title( $post_id ) . '" restored to its version from ' . wp_date( 'j M Y, g:i a', (int) $restore['time'] ) . '.';
	}

	/* ---- Status and removal ------------------------------------------------------ */

	/**
	 * What the build has made, for the status table.
	 *
	 * @return array<string, array{label:string, id:int, edited:bool, url:string}>
	 */
	public static function status() {
		$out = array();
		foreach ( array(
			'header' => 'fl-theme-layout',
			'footer' => 'fl-theme-layout',
			'home'   => 'page',
		) as $key => $type ) {
			$id          = self::find_post( $key, $type );
			$out[ $key ] = array(
				'label'  => ucfirst( $key ),
				'id'     => $id,
				'edited' => $id && (string) get_post_meta( $id, self::PRINT, true ) !== FLB_Layout::fingerprint( $id ),
				'url'    => $id ? (string) get_permalink( $id ) : '',
				'backup' => $id ? self::backup_time( $id ) : 0,
				'where'  => $id && 'fl-theme-layout' === $type ? implode( ', ', array_map( 'strval', (array) get_post_meta( $id, '_fl_theme_builder_locations', true ) ) ) : '',
			);
		}
		return $out;
	}

	/**
	 * Delete everything the build created: posts, menus and images.
	 *
	 * @return string
	 */
	public static function remove_all() {
		$counts = array(
			'posts'  => 0,
			'images' => 0,
			'menus'  => 0,
		);
		$ids    = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin build only.
			)
		);
		$ids    = array_merge(
			$ids,
			get_posts(
				array(
					'post_type'      => array( 'attachment', 'fl-theme-layout', 'fl-builder-template' ),
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_key'       => self::KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin build only.
				)
			)
		);
		$front  = (int) get_option( 'page_on_front' );
		foreach ( array_unique( $ids ) as $id ) {
			if ( $id === $front ) {
				update_option( 'show_on_front', 'posts' );
				update_option( 'page_on_front', 0 );
			}
			if ( 'attachment' === get_post_type( $id ) ) {
				if ( wp_delete_attachment( $id, true ) ) {
					++$counts['images'];
				}
			} elseif ( wp_delete_post( $id, true ) ) {
				++$counts['posts'];
			}
		}
		foreach ( wp_get_nav_menus() as $menu ) {
			if ( get_term_meta( $menu->term_id, self::KEY, true ) && wp_delete_nav_menu( $menu->term_id ) ) {
				++$counts['menus'];
			}
		}
		$restored = get_option( self::PARKED ) ? ' ' . self::restore_parked() : '';
		delete_option( self::STATE );
		delete_option( 'fls_build_last_run' );
		return sprintf( 'Removed %d layouts and pages, %d images and %d menus.', $counts['posts'], $counts['images'], $counts['menus'] ) . $restored;
	}
}
