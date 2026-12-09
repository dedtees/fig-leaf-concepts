<?php
/**
 * Turns a JSON page spec into a Beaver Builder layout on a new private page.
 *
 * The spec lists rows; each row holds one or more column groups; each column
 * holds modules with their settings. Settings are merged over Beaver Builder's
 * own defaults for that row, column or module, so only the values that differ
 * need to be written in the spec. Any setting name the installed Beaver
 * Builder doesn't recognise is reported back as a warning, which is how the
 * spec is checked against the version on the site.
 *
 * @package FigLeafLayoutTest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Spec importer.
 */
class FLT_Importer {

	/**
	 * Warnings collected during an import (unknown setting names, skipped images).
	 *
	 * @var string[]
	 */
	private $warnings = array();

	/**
	 * Errors collected during an import (missing module types).
	 *
	 * @var string[]
	 */
	private $errors = array();

	/**
	 * Attachment IDs and URLs keyed by the spec's image key.
	 *
	 * @var array<string, array{id:int, url:string}>
	 */
	private $images = array();

	/**
	 * Running node position counters keyed by parent node ID.
	 *
	 * @var array<string, int>
	 */
	private $positions = array();

	/**
	 * Path of a bundled spec file.
	 *
	 * @param string $name Spec name without extension.
	 * @return string
	 */
	public static function spec_path( $name ) {
		return FLT_DIR . 'specs/' . sanitize_file_name( $name ) . '.json';
	}

	/**
	 * Read and decode a spec file.
	 *
	 * @param string $path Absolute path to a JSON spec.
	 * @return array|WP_Error
	 */
	public static function load_spec( $path ) {
		if ( ! is_readable( $path ) ) {
			return new WP_Error( 'flt_spec_missing', 'Spec file not found: ' . $path );
		}
		$spec = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		if ( ! is_array( $spec ) || empty( $spec['rows'] ) ) {
			return new WP_Error( 'flt_spec_invalid', 'Spec is not valid JSON or has no rows.' );
		}
		return $spec;
	}

	/**
	 * Check that Beaver Builder is active and has the functions this needs.
	 *
	 * @return true|WP_Error
	 */
	public static function check_builder() {
		if ( ! class_exists( 'FLBuilderModel' ) ) {
			return new WP_Error( 'flt_no_builder', 'Beaver Builder is not active on this site.' );
		}
		return true;
	}

	/**
	 * Import a spec as a new private page.
	 *
	 * @param array $spec    Decoded spec.
	 * @param bool  $dry_run When true, validate settings and report, but create nothing.
	 * @return array{page_id:int, view_url:string, edit_url:string, warnings:string[], errors:string[], counts:array}|WP_Error
	 */
	public function import( array $spec, $dry_run = false ) {
		$ok = self::check_builder();
		if ( is_wp_error( $ok ) ) {
			return $ok;
		}

		if ( ! $dry_run ) {
			$this->import_images( isset( $spec['images'] ) ? $spec['images'] : array() );
		} else {
			foreach ( array_keys( isset( $spec['images'] ) ? $spec['images'] : array() ) as $key ) {
				$this->images[ $key ] = array(
					'id'  => 0,
					'url' => '',
				);
			}
		}

		$data   = array();
		$counts = array(
			'rows'    => 0,
			'columns' => 0,
			'modules' => 0,
		);
		$plain  = array();

		foreach ( $spec['rows'] as $row_spec ) {
			$row_id          = $this->node_id();
			$data[ $row_id ] = $this->make_node(
				$row_id,
				'row',
				null,
				$this->merge_settings( $this->row_defaults(), isset( $row_spec['settings'] ) ? $row_spec['settings'] : array(), 'row "' . ( isset( $row_spec['label'] ) ? $row_spec['label'] : $row_id ) . '"' )
			);
			++$counts['rows'];

			$groups = isset( $row_spec['groups'] ) ? $row_spec['groups'] : array( isset( $row_spec['columns'] ) ? $row_spec['columns'] : array() );
			foreach ( $groups as $columns ) {
				$group_id          = $this->node_id();
				$data[ $group_id ] = $this->make_node( $group_id, 'column-group', $row_id, '' );

				$default_size = count( $columns ) ? round( 100 / count( $columns ), 2 ) : 100;
				foreach ( $columns as $col_spec ) {
					$col_id               = $this->node_id();
					$col_settings         = isset( $col_spec['settings'] ) ? $col_spec['settings'] : array();
					$col_settings['size'] = isset( $col_spec['size'] ) ? (float) $col_spec['size'] : $default_size;
					$data[ $col_id ]      = $this->make_node(
						$col_id,
						'column',
						$group_id,
						$this->merge_settings( $this->col_defaults(), $col_settings, 'column' )
					);
					++$counts['columns'];

					foreach ( isset( $col_spec['modules'] ) ? $col_spec['modules'] : array() as $mod_spec ) {
						$module = $this->make_module( $mod_spec, $col_id );
						if ( $module ) {
							$data[ $module->node ] = $module;
							$plain[]               = $this->plain_copy( $mod_spec );
							++$counts['modules'];
						}
					}
				}
			}
		}

		$this->warnings = array_values( array_unique( $this->warnings ) );
		$this->errors   = array_values( array_unique( $this->errors ) );

		$result = array(
			'page_id'  => 0,
			'view_url' => '',
			'edit_url' => '',
			'warnings' => $this->warnings,
			'errors'   => $this->errors,
			'counts'   => $counts,
		);

		if ( $dry_run ) {
			return $result;
		}

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'private',
				'post_title'   => isset( $spec['title'] ) ? sanitize_text_field( $spec['title'] ) : 'Fig Leaf layout test',
				'post_name'    => isset( $spec['slug'] ) ? sanitize_title( $spec['slug'] ) : '',
				'post_content' => wp_kses_post( implode( "\n", array_filter( $plain ) ) ),
				'meta_input'   => array(
					FLT_MARKER => 1,
				),
			),
			true
		);
		if ( is_wp_error( $page_id ) ) {
			return $page_id;
		}

		$this->save_layout( $page_id, $data );

		$view_url           = get_permalink( $page_id );
		$result['page_id']  = $page_id;
		$result['view_url'] = $view_url;
		$result['edit_url'] = add_query_arg( 'fl_builder', '', $view_url );
		$result['warnings'] = $this->warnings;
		$result['errors']   = $this->errors;

		update_option(
			'flt_last_import',
			array(
				'page_id'  => $page_id,
				'time'     => time(),
				'warnings' => $this->warnings,
				'errors'   => $this->errors,
				'counts'   => $counts,
			),
			false
		);

		return $result;
	}

	/**
	 * Write the layout to the page the way Beaver Builder stores it.
	 *
	 * @param int   $page_id Page ID.
	 * @param array $data    Node list keyed by node ID.
	 */
	private function save_layout( $page_id, array $data ) {
		update_post_meta( $page_id, '_fl_builder_enabled', true );

		if ( method_exists( 'FLBuilderModel', 'update_layout_data' ) ) {
			FLBuilderModel::update_layout_data( $data, 'published', $page_id );
			FLBuilderModel::update_layout_data( $data, 'draft', $page_id );
		} else {
			update_post_meta( $page_id, '_fl_builder_data', $data );
			update_post_meta( $page_id, '_fl_builder_draft', $data );
			$this->warnings[] = 'FLBuilderModel::update_layout_data was not found; layout meta written directly.';
		}

		if ( method_exists( 'FLBuilderModel', 'delete_asset_cache_for_all_posts' ) ) {
			FLBuilderModel::delete_asset_cache_for_all_posts();
		}
	}

	/**
	 * Build one module node.
	 *
	 * @param array  $mod_spec  Module spec: type, settings, optional label.
	 * @param string $parent_id Column node ID.
	 * @return object|null
	 */
	private function make_module( array $mod_spec, $parent_id ) {
		$type  = isset( $mod_spec['type'] ) ? $mod_spec['type'] : '';
		$label = 'module "' . $type . '"' . ( isset( $mod_spec['label'] ) ? ' (' . $mod_spec['label'] . ')' : '' );

		$defaults = method_exists( 'FLBuilderModel', 'get_module_defaults' ) ? FLBuilderModel::get_module_defaults( $type ) : null;
		if ( ! $defaults && isset( FLBuilderModel::$modules ) && ! isset( FLBuilderModel::$modules[ $type ] ) ) {
			$this->errors[] = $label . ' skipped: that module type is not installed on this site.';
			return null;
		}
		if ( ! $defaults ) {
			$defaults = new stdClass();
		}

		$settings       = $this->merge_settings( $defaults, isset( $mod_spec['settings'] ) ? $mod_spec['settings'] : array(), $label );
		$settings->type = $type;

		$id   = $this->node_id();
		$node = $this->make_node( $id, 'module', $parent_id, $settings );

		$node->global = false;
		return $node;
	}

	/**
	 * Create a node object in Beaver Builder's shape.
	 *
	 * @param string        $id       Node ID.
	 * @param string        $type     row, column-group, column or module.
	 * @param string|null   $parent_id Parent node ID.
	 * @param object|string $settings Settings object ('' for column groups).
	 * @return object
	 */
	private function make_node( $id, $type, $parent_id, $settings ) {
		$key = null === $parent_id ? '__root' : $parent_id;
		if ( ! isset( $this->positions[ $key ] ) ) {
			$this->positions[ $key ] = 0;
		}

		$node           = new stdClass();
		$node->node     = $id;
		$node->type     = $type;
		$node->parent   = $parent_id;
		$node->position = $this->positions[ $key ]++;
		$node->settings = $settings;
		return $node;
	}

	/**
	 * Merge spec settings over defaults, resolving image tokens and reporting
	 * any setting name the defaults don't contain.
	 *
	 * @param object|array $defaults Defaults from Beaver Builder.
	 * @param array        $values   Values from the spec.
	 * @param string       $label    What these settings belong to, for warnings.
	 * @return object
	 */
	private function merge_settings( $defaults, array $values, $label ) {
		$settings = is_object( $defaults ) ? clone $defaults : (object) $defaults;
		$known    = get_object_vars( $settings );

		foreach ( $values as $key => $value ) {
			// Photo fields store the image URL in "<key>_src"; Beaver Builder adds those at save time, so they may be absent from defaults.
			$is_src = '_src' === substr( $key, -4 ) && array_key_exists( substr( $key, 0, -4 ), $known );
			if ( $known && ! array_key_exists( $key, $known ) && ! $is_src && 'size' !== $key ) {
				$this->warnings[] = $label . ': setting "' . $key . '" is not a setting this Beaver Builder version knows.';
			}
			$settings->$key = $this->resolve( $value );
		}
		return $settings;
	}

	/**
	 * Resolve {{image:key}} and {{image_url:key}} tokens; turn nested
	 * associative arrays (repeating form items) into objects.
	 *
	 * @param mixed $value Spec value.
	 * @return mixed
	 */
	private function resolve( $value ) {
		if ( is_string( $value ) && preg_match( '/^\{\{(image|image_url):([a-z0-9_-]+)\}\}$/i', $value, $m ) ) {
			$image = isset( $this->images[ $m[2] ] ) ? $this->images[ $m[2] ] : null;
			if ( ! $image ) {
				$this->warnings[] = 'Image "' . $m[2] . '" is used but was not imported.';
				return '';
			}
			return 'image' === $m[1] ? (string) $image['id'] : $image['url'];
		}
		if ( is_array( $value ) ) {
			$resolved = array_map( array( $this, 'resolve' ), $value );
			$is_assoc = array_keys( $value ) !== range( 0, count( $value ) - 1 );
			return $is_assoc ? (object) $resolved : $resolved;
		}
		return $value;
	}

	/**
	 * Import every image the spec lists into the Media Library, marked as
	 * test content. Images already imported by an earlier run are reused.
	 *
	 * @param array $images Map of key => {file|url, alt}.
	 */
	private function import_images( array $images ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		foreach ( $images as $key => $image ) {
			$existing = get_posts(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'inherit',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-off admin import.
						array(
							'key'   => '_flt_source',
							'value' => $key,
						),
					),
				)
			);
			if ( $existing ) {
				$this->images[ $key ] = array(
					'id'  => (int) $existing[0],
					'url' => (string) wp_get_attachment_url( $existing[0] ),
				);
				continue;
			}

			if ( ! empty( $image['file'] ) ) {
				$source = FLT_DIR . 'images/' . basename( $image['file'] );
				$tmp    = wp_tempnam( basename( $source ) );
				if ( ! is_readable( $source ) || ! copy( $source, $tmp ) ) {
					$this->warnings[] = 'Image "' . $key . '": bundled file missing.';
					continue;
				}
				$name = basename( $source );
			} elseif ( ! empty( $image['url'] ) ) {
				$tmp = download_url( esc_url_raw( $image['url'] ), 30 );
				if ( is_wp_error( $tmp ) ) {
					$this->warnings[] = 'Image "' . $key . '": download failed (' . $tmp->get_error_message() . ').';
					continue;
				}
				$name = basename( wp_parse_url( $image['url'], PHP_URL_PATH ) );
			} else {
				continue;
			}

			$id = media_handle_sideload(
				array(
					'name'     => $name,
					'tmp_name' => $tmp,
				),
				0
			);
			if ( is_wp_error( $id ) ) {
				wp_delete_file( $tmp );
				$this->warnings[] = 'Image "' . $key . '": ' . $id->get_error_message();
				continue;
			}

			update_post_meta( $id, FLT_MARKER, 1 );
			update_post_meta( $id, '_flt_source', $key );
			if ( ! empty( $image['alt'] ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $image['alt'] ) );
			}

			$this->images[ $key ] = array(
				'id'  => (int) $id,
				'url' => (string) wp_get_attachment_url( $id ),
			);
		}
	}

	/**
	 * A plain-HTML stand-in for one module, written to the page content so the
	 * page still reads correctly if Beaver Builder is off. Beaver Builder
	 * replaces it with its own copy the first time the page is published in
	 * the editor.
	 *
	 * @param array $mod_spec Module spec.
	 * @return string
	 */
	private function plain_copy( array $mod_spec ) {
		$s = isset( $mod_spec['settings'] ) ? $mod_spec['settings'] : array();
		switch ( isset( $mod_spec['type'] ) ? $mod_spec['type'] : '' ) {
			case 'heading':
				$tag = isset( $s['tag'] ) && preg_match( '/^h[1-6]$/', $s['tag'] ) ? $s['tag'] : 'h2';
				return '<' . $tag . '>' . esc_html( isset( $s['heading'] ) ? $s['heading'] : '' ) . '</' . $tag . '>';
			case 'rich-text':
				return isset( $s['text'] ) ? $s['text'] : '';
			case 'button':
				return isset( $s['link'] ) ? '<p><a href="' . esc_url( $s['link'] ) . '">' . esc_html( isset( $s['text'] ) ? $s['text'] : '' ) . '</a></p>' : '';
			case 'photo':
				$src = isset( $s['photo_src'] ) ? $this->resolve( $s['photo_src'] ) : '';
				return $src ? '<p><img src="' . esc_url( $src ) . '" alt="" /></p>' : '';
			case 'figleaf-hero-rotator':
				$out = '<h1>' . esc_html( isset( $s['lead'] ) ? $s['lead'] : '' ) . '</h1>';
				foreach ( isset( $s['items'] ) ? $s['items'] : array() as $item ) {
					$out .= '<h3>' . esc_html( isset( $item['card_title'] ) ? $item['card_title'] : '' ) . '</h3><p>' . esc_html( isset( $item['card_text'] ) ? $item['card_text'] : '' ) . '</p>';
				}
				return $out;
		}
		return '';
	}

	/**
	 * Row defaults from Beaver Builder, if available.
	 *
	 * @return object
	 */
	private function row_defaults() {
		return method_exists( 'FLBuilderModel', 'get_row_defaults' ) ? FLBuilderModel::get_row_defaults() : new stdClass();
	}

	/**
	 * Column defaults from Beaver Builder, if available.
	 *
	 * @return object
	 */
	private function col_defaults() {
		return method_exists( 'FLBuilderModel', 'get_col_defaults' ) ? FLBuilderModel::get_col_defaults() : new stdClass();
	}

	/**
	 * A new node ID in Beaver Builder's format.
	 *
	 * @return string
	 */
	private function node_id() {
		if ( method_exists( 'FLBuilderModel', 'generate_node_id' ) ) {
			return FLBuilderModel::generate_node_id();
		}
		return substr( md5( uniqid( '', true ) ), 0, 13 );
	}

	/**
	 * Delete the test page(s) and only the images this plugin imported.
	 *
	 * @return array{pages:int, images:int}
	 */
	public static function remove_all() {
		$removed = array(
			'pages'  => 0,
			'images' => 0,
		);

		$marked = get_posts(
			array(
				'post_type'      => array( 'page', 'attachment' ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => FLT_MARKER, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off admin cleanup.
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-off admin cleanup.
			)
		);

		foreach ( $marked as $id ) {
			$type = get_post_type( $id );
			if ( 'attachment' === $type ) {
				if ( wp_delete_attachment( $id, true ) ) {
					++$removed['images'];
				}
			} elseif ( 'page' === $type && wp_delete_post( $id, true ) ) {
				++$removed['pages'];
			}
		}

		delete_option( 'flt_last_import' );
		return $removed;
	}

	/**
	 * Return a page's stored Beaver Builder layout, for checking the format a
	 * hand-built page uses on this site.
	 *
	 * @param int $page_id Page ID.
	 * @return mixed
	 */
	public static function export_layout( $page_id ) {
		return get_post_meta( (int) $page_id, '_fl_builder_data', true );
	}
}
