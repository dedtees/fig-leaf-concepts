<?php
/**
 * Turns a JSON layout spec into Beaver Builder's stored node list.
 *
 * A spec lists rows; each row holds column groups; each column holds
 * modules. Settings are merged over Beaver Builder's own defaults, so a spec
 * only writes what differs, and any setting name the installed Beaver
 * Builder doesn't know is reported as a warning.
 *
 * Tokens in setting values:
 *   {{image:key}}      attachment ID of a build image
 *   {{image_url:key}}  its URL
 *   {{url:/path/}}     an address on this site (home_url)
 *   {{menu:key}}       the slug of a menu the build created
 *   {{asset:path}}     a file in the active (child) theme, e.g. images/icons/car.svg
 *
 * @package FigLeafBuild
 */

defined( 'ABSPATH' ) || exit;

/**
 * Layout builder.
 */
class FLB_Layout {

	/**
	 * Warnings found while building.
	 *
	 * @var string[]
	 */
	public $warnings = array();

	/**
	 * Errors found while building (missing module types).
	 *
	 * @var string[]
	 */
	public $errors = array();

	/**
	 * Images by key: id and url.
	 *
	 * @var array<string, array{id:int, url:string}>
	 */
	private $images;

	/**
	 * Menu slugs by key.
	 *
	 * @var array<string, string>
	 */
	private $menus;

	/**
	 * Next position per parent node.
	 *
	 * @var array<string, int>
	 */
	private $positions = array();

	/**
	 * Plain HTML copy of the layout, for the page content.
	 *
	 * @var string[]
	 */
	private $plain = array();

	/**
	 * Set up with the images and menus the build has made.
	 *
	 * @param array $images Images by key.
	 * @param array $menus  Menu slugs by key.
	 */
	public function __construct( array $images, array $menus = array() ) {
		$this->images = $images;
		$this->menus  = $menus;
	}

	/**
	 * Build the node list for a list of rows.
	 *
	 * @param array $rows Row specs.
	 * @return array Nodes keyed by node ID.
	 */
	public function build( array $rows ) {
		$data = array();
		foreach ( $rows as $row_spec ) {
			$label           = 'row "' . ( isset( $row_spec['label'] ) ? $row_spec['label'] : '?' ) . '"';
			$row_id          = $this->node_id();
			$data[ $row_id ] = $this->node( $row_id, 'row', null, $this->merge( $this->defaults( 'row' ), isset( $row_spec['settings'] ) ? $row_spec['settings'] : array(), $label ) );

			$groups = isset( $row_spec['groups'] ) ? $row_spec['groups'] : array();
			foreach ( $groups as $columns ) {
				$group_id          = $this->node_id();
				$data[ $group_id ] = $this->node( $group_id, 'column-group', $row_id, '' );
				$default_size      = count( $columns ) ? floor( 10000 / count( $columns ) ) / 100 : 100;

				foreach ( $columns as $col_spec ) {
					$col_id               = $this->node_id();
					$col_settings         = isset( $col_spec['settings'] ) ? $col_spec['settings'] : array();
					$col_settings['size'] = isset( $col_spec['size'] ) ? (float) $col_spec['size'] : $default_size;
					$data[ $col_id ]      = $this->node( $col_id, 'column', $group_id, $this->merge( $this->defaults( 'column' ), $col_settings, $label . ' column' ) );

					foreach ( isset( $col_spec['modules'] ) ? $col_spec['modules'] : array() as $mod_spec ) {
						$module = $this->module( $mod_spec, $col_id );
						if ( $module ) {
							$data[ $module->node ] = $module;
						}
					}
				}
			}
		}
		$this->warnings = array_values( array_unique( $this->warnings ) );
		$this->errors   = array_values( array_unique( $this->errors ) );
		return $data;
	}

	/**
	 * The plain HTML copy of everything built so far.
	 *
	 * @return string
	 */
	public function plain_copy() {
		return wp_kses_post( implode( "\n", array_filter( $this->plain ) ) );
	}

	/**
	 * Save a node list as a post's published and draft layout.
	 *
	 * @param int   $post_id Post ID.
	 * @param array $data    Nodes.
	 */
	public static function save( $post_id, array $data ) {
		update_post_meta( $post_id, '_fl_builder_enabled', true );
		if ( method_exists( 'FLBuilderModel', 'update_layout_data' ) ) {
			FLBuilderModel::update_layout_data( $data, 'published', $post_id );
			FLBuilderModel::update_layout_data( $data, 'draft', $post_id );
		} else {
			update_post_meta( $post_id, '_fl_builder_data', $data );
			update_post_meta( $post_id, '_fl_builder_draft', $data );
		}
		if ( method_exists( 'FLBuilderModel', 'delete_asset_cache_for_all_posts' ) ) {
			FLBuilderModel::delete_asset_cache_for_all_posts();
		}
	}

	/**
	 * Whether Beaver Builder holds unpublished changes for a post: its
	 * draft layout differs from the published one.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function has_unpublished_draft( $post_id ) {
		$draft = get_post_meta( $post_id, '_fl_builder_draft', true );
		$live  = get_post_meta( $post_id, '_fl_builder_data', true );
		return $draft && md5( maybe_serialize( $draft ) ) !== md5( maybe_serialize( $live ) );
	}

	/**
	 * A fingerprint of a post's stored layout, to tell whether an editor
	 * has changed it since the build wrote it.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function fingerprint( $post_id ) {
		$data = get_post_meta( $post_id, '_fl_builder_data', true );
		return md5( maybe_serialize( $data ) );
	}

	/**
	 * Build one module node.
	 *
	 * @param array  $spec      Module spec.
	 * @param string $parent_id Column node ID.
	 * @return object|null
	 */
	private function module( array $spec, $parent_id ) {
		$type  = isset( $spec['type'] ) ? $spec['type'] : '';
		$label = 'module "' . $type . '"' . ( isset( $spec['label'] ) ? ' (' . $spec['label'] . ')' : '' );

		if ( isset( FLBuilderModel::$modules ) && is_array( FLBuilderModel::$modules ) && FLBuilderModel::$modules && ! isset( FLBuilderModel::$modules[ $type ] ) ) {
			$this->errors[] = $label . ' skipped: that module type is not installed on this site.';
			return null;
		}

		$settings       = $this->merge( $this->defaults( 'module', $type ), isset( $spec['settings'] ) ? $spec['settings'] : array(), $label );
		$settings->type = $type;
		$this->plain[]  = $this->plain_module( $type, $settings );

		$id           = $this->node_id();
		$node         = $this->node( $id, 'module', $parent_id, $settings );
		$node->global = false;
		return $node;
	}

	/**
	 * Defaults for a row, column or module type.
	 *
	 * @param string $kind row, column or module.
	 * @param string $type Module type.
	 * @return object
	 */
	private function defaults( $kind, $type = '' ) {
		$defaults = null;
		if ( 'row' === $kind && method_exists( 'FLBuilderModel', 'get_row_defaults' ) ) {
			$defaults = FLBuilderModel::get_row_defaults();
		} elseif ( 'column' === $kind && method_exists( 'FLBuilderModel', 'get_col_defaults' ) ) {
			$defaults = FLBuilderModel::get_col_defaults();
		} elseif ( 'module' === $kind && method_exists( 'FLBuilderModel', 'get_module_defaults' ) ) {
			$defaults = FLBuilderModel::get_module_defaults( $type );
		}
		return is_object( $defaults ) ? clone $defaults : new stdClass();
	}

	/**
	 * Merge spec values over defaults, resolving tokens and reporting
	 * setting names the defaults don't have.
	 *
	 * @param object $settings Defaults (a copy).
	 * @param array  $values   Spec values.
	 * @param string $label    For warnings.
	 * @return object
	 */
	private function merge( $settings, array $values, $label ) {
		$known = get_object_vars( $settings );
		foreach ( $values as $key => $value ) {
			$is_src = '_src' === substr( $key, -4 ) && array_key_exists( substr( $key, 0, -4 ), $known );
			if ( $known && ! array_key_exists( $key, $known ) && ! $is_src && 'size' !== $key ) {
				$this->warnings[] = $label . ': setting "' . $key . '" is not a setting this Beaver Builder version knows.';
			}
			$settings->$key = $this->resolve( $value );
		}
		return $settings;
	}

	/**
	 * Resolve tokens; nested associative arrays become objects.
	 *
	 * @param mixed $value Spec value.
	 * @return mixed
	 */
	public function resolve( $value ) {
		if ( is_string( $value ) && false !== strpos( $value, '{{' ) ) {
			if ( preg_match( '/^\{\{(image|image_url):([a-z0-9_-]+)\}\}$/i', $value, $m ) ) {
				if ( empty( $this->images[ $m[2] ] ) ) {
					$this->warnings[] = 'Image "' . $m[2] . '" is used but was not imported.';
					return '';
				}
				return 'image' === $m[1] ? (string) $this->images[ $m[2] ]['id'] : $this->images[ $m[2] ]['url'];
			}
			if ( preg_match( '/^\{\{menu:([a-z0-9_-]+)\}\}$/i', $value, $m ) ) {
				if ( empty( $this->menus[ $m[1] ] ) ) {
					$this->warnings[] = 'Menu "' . $m[1] . '" is used but was not built.';
					return '';
				}
				return $this->menus[ $m[1] ];
			}
			$value = preg_replace_callback(
				'/\{\{asset:([^}]*)\}\}/',
				function ( $m ) {
					return get_stylesheet_directory_uri() . '/' . ltrim( $m[1], '/' );
				},
				$value
			);
			return preg_replace_callback(
				'/\{\{url:([^}]*)\}\}/',
				function ( $m ) {
					return home_url( $m[1] );
				},
				$value
			);
		}
		if ( is_array( $value ) ) {
			$resolved = array_map( array( $this, 'resolve' ), $value );
			$is_assoc = array() !== $value && array_keys( $value ) !== range( 0, count( $value ) - 1 );
			return $is_assoc ? (object) $resolved : $resolved;
		}
		return $value;
	}

	/**
	 * Create a node in Beaver Builder's shape.
	 *
	 * @param string        $id        Node ID.
	 * @param string        $type      row, column-group, column or module.
	 * @param string|null   $parent_id Parent node ID.
	 * @param object|string $settings  Settings ('' for column groups).
	 * @return object
	 */
	private function node( $id, $type, $parent_id, $settings ) {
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
	 * A new node ID.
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
	 * Plain HTML for one module, for the page content. Beaver Builder
	 * replaces it with its own copy the first time the page is published.
	 *
	 * @param string $type     Module type.
	 * @param object $settings Resolved settings.
	 * @return string
	 */
	private function plain_module( $type, $settings ) {
		switch ( $type ) {
			case 'heading':
				$tag = isset( $settings->tag ) && preg_match( '/^h[1-6]$/', $settings->tag ) ? $settings->tag : 'h2';
				return '<' . $tag . '>' . esc_html( isset( $settings->heading ) ? $settings->heading : '' ) . '</' . $tag . '>';
			case 'rich-text':
				return isset( $settings->text ) ? $settings->text : '';
			case 'button':
				return ! empty( $settings->link ) ? '<p><a href="' . esc_url( $settings->link ) . '">' . esc_html( isset( $settings->text ) ? $settings->text : '' ) . '</a></p>' : '';
			case 'photo':
				return ! empty( $settings->photo_src ) ? '<p><img src="' . esc_url( $settings->photo_src ) . '" alt="" /></p>' : '';
			case 'numbers':
				return '<p>' . esc_html( ( isset( $settings->number ) ? $settings->number : '' ) . ( isset( $settings->number_suffix ) ? $settings->number_suffix : '' ) . ' ' . ( isset( $settings->after_number_text ) ? $settings->after_number_text : '' ) ) . '</p>';
			case 'figleaf-hero-rotator':
				$out = '<h1>' . esc_html( isset( $settings->lead ) ? $settings->lead : '' ) . '</h1>';
				foreach ( isset( $settings->items ) && is_array( $settings->items ) ? $settings->items : array() as $item ) {
					$item = (object) $item;
					$out .= '<h3>' . esc_html( isset( $item->card_title ) ? $item->card_title : '' ) . '</h3><p>' . esc_html( isset( $item->card_text ) ? $item->card_text : '' ) . '</p>';
				}
				return $out;
		}
		return '';
	}
}
