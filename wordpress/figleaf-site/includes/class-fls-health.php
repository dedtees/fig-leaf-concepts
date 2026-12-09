<?php
/**
 * Fig Leaf checks in Tools > Site Health.
 *
 * They warn when something the design relies on has changed: the menu
 * breakpoint, the header and footer menus, the homepage section classes,
 * the office phone, or a Beaver Builder, WordPress or PHP version newer than
 * the one the site was last tested on. Nothing here changes the site.
 *
 * @package FigLeafSite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site Health tests.
 */
class FLS_Health {

	/**
	 * The versions the site was last checked on (docs/bb-compatibility.md).
	 * Update these after running that checklist on staging.
	 */
	const TESTED = array(
		'Beaver Builder' => '2.12',
		'Beaver Themer'  => '1.6',
		'WordPress'      => '7.0',
		'PHP'            => '8.4',
	);

	/**
	 * Homepage row classes the theme's CSS styles, with the section's name.
	 */
	const HOME_ROWS = array(
		'fls-hero-row'     => 'Hero',
		'hs-coverage'      => 'Coverage',
		'hs-bundle'        => 'Bundle',
		'hs-about-section' => 'About',
		'hs-services'      => 'Services',
		'hs-reviews'       => 'Reviews',
		'hs-carriers'      => 'Carriers',
	);

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'site_status_tests', array( __CLASS__, 'tests' ) );
	}

	/**
	 * Register the tests.
	 *
	 * @param array $tests Site Health tests.
	 * @return array
	 */
	public static function tests( $tests ) {
		foreach ( array(
			'versions'   => 'Fig Leaf: tested versions',
			'breakpoint' => 'Fig Leaf: menu breakpoint',
			'menus'      => 'Fig Leaf: header and footer menus',
			'home'       => 'Fig Leaf: homepage sections',
			'office'     => 'Fig Leaf: office settings',
		) as $key => $label ) {
			$tests['direct'][ 'figleaf_' . $key ] = array(
				'label' => $label,
				'test'  => array( __CLASS__, 'test_' . $key ),
			);
		}
		return $tests;
	}

	/**
	 * One Site Health result.
	 *
	 * @param string $test        Test key.
	 * @param bool   $ok          Passed.
	 * @param string $good        Label when it passed.
	 * @param string $bad         Label when it failed.
	 * @param string $description Explanation (HTML allowed).
	 * @return array
	 */
	private static function result( $test, $ok, $good, $bad, $description ) {
		return array(
			'label'       => $ok ? $good : $bad,
			'status'      => $ok ? 'good' : 'recommended',
			'badge'       => array(
				'label' => 'Fig Leaf',
				'color' => $ok ? 'green' : 'orange',
			),
			'description' => wpautop( $description ),
			'actions'     => '',
			'test'        => 'figleaf_' . $test,
		);
	}

	/**
	 * Major.minor of a version string.
	 *
	 * @param string $version Version.
	 * @return string
	 */
	private static function minor( $version ) {
		$parts = explode( '.', (string) $version );
		return (int) $parts[0] . '.' . ( isset( $parts[1] ) ? (int) $parts[1] : 0 );
	}

	/**
	 * The versions running now.
	 *
	 * @return array<string, string>
	 */
	public static function running() {
		global $wp_version;
		return array(
			'Beaver Builder' => defined( 'FL_BUILDER_VERSION' ) ? FL_BUILDER_VERSION : '',
			'Beaver Themer'  => defined( 'FL_THEME_BUILDER_VERSION' ) ? FL_THEME_BUILDER_VERSION : '',
			'WordPress'      => (string) $wp_version,
			'PHP'            => PHP_VERSION,
		);
	}

	/**
	 * Running versions newer than the tested ones.
	 *
	 * @return array<string, string> name => "running (tested x)"
	 */
	public static function untested() {
		$out = array();
		foreach ( self::running() as $name => $version ) {
			if ( '' !== $version && version_compare( self::minor( $version ), self::TESTED[ $name ], '>' ) ) {
				$out[ $name ] = $version . ' (last tested ' . self::TESTED[ $name ] . ')';
			}
		}
		return $out;
	}

	/**
	 * Versions test.
	 *
	 * @return array
	 */
	public static function test_versions() {
		$new  = self::untested();
		$list = '';
		foreach ( $new as $name => $text ) {
			$list .= '<li>' . esc_html( $name . ' ' . $text ) . '</li>';
		}
		return self::result(
			'versions',
			! $new,
			'Fig Leaf has been tested on these versions',
			'Fig Leaf has not been tested on these newer versions yet',
			$new
				? 'Run the Beaver Builder compatibility checklist on staging, then update FLS_Health::TESTED in the Fig Leaf Site plugin.</p><ul>' . $list . '</ul><p>'
				: 'Beaver Builder, Beaver Themer, WordPress and PHP are no newer than the versions last checked.'
		);
	}

	/**
	 * Breakpoint test.
	 *
	 * @return array
	 */
	public static function test_breakpoint() {
		$value = null;
		if ( class_exists( 'FLBuilderModel' ) ) {
			$settings = FLBuilderModel::get_global_settings();
			$value    = isset( $settings->medium_breakpoint ) ? (int) $settings->medium_breakpoint : null;
		}
		return self::result(
			'breakpoint',
			1000 === $value,
			'The menu switches to the phone layout at 1000 px',
			'The Beaver Builder medium breakpoint is not 1000 px',
			null === $value
				? 'Beaver Builder is not active, so the breakpoint could not be read.'
				: 'The header is designed to switch to the phone menu at 1000 px. It is now ' . (int) $value . ' px. Set it in the builder under Tools > Global Settings > Breakpoints > Medium.'
		);
	}

	/**
	 * Published Beaver Themer layouts of a type.
	 *
	 * @param string $type header or footer.
	 * @return int[]
	 */
	private static function themer( $type ) {
		return get_posts(
			array(
				'post_type'      => 'fl-theme-layout',
				'post_status'    => 'publish',
				'meta_key'       => '_fl_theme_layout_type', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $type, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'fields'         => 'ids',
				'posts_per_page' => 5,
			)
		);
	}

	/**
	 * A layout's published Beaver Builder nodes.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	private static function nodes( $post_id ) {
		$data = get_post_meta( $post_id, '_fl_builder_data', true );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Menus test.
	 *
	 * @return array
	 */
	public static function test_menus() {
		$problems = array();
		foreach ( array( 'header', 'footer' ) as $type ) {
			$ids = self::themer( $type );
			if ( ! $ids ) {
				$problems[] = 'No published ' . $type . ' layout was found in Beaver Themer.';
				continue;
			}
			foreach ( $ids as $id ) {
				foreach ( self::nodes( $id ) as $node ) {
					if ( ! is_object( $node ) || 'module' !== $node->type || ! isset( $node->settings->type ) || 'menu' !== $node->settings->type ) {
						continue;
					}
					$slug = isset( $node->settings->menu ) ? (string) $node->settings->menu : '';
					$menu = $slug ? wp_get_nav_menu_object( $slug ) : false;
					if ( ! $menu ) {
						$problems[] = 'A menu in "' . get_the_title( $id ) . '" points to a menu that no longer exists' . ( $slug ? ' ("' . $slug . '")' : '' ) . '.';
					} elseif ( ! wp_get_nav_menu_items( $menu->term_id ) ) {
						$problems[] = 'The menu "' . $menu->name . '" used in "' . get_the_title( $id ) . '" is empty.';
					}
				}
			}
		}
		$list = '';
		foreach ( $problems as $p ) {
			$list .= '<li>' . esc_html( $p ) . '</li>';
		}
		return self::result(
			'menus',
			! $problems,
			'The header and footer menus are in place',
			'A header or footer menu is missing',
			$problems
				? 'Choose the menu again in the Menu module, or rebuild it under Appearance > Menus.</p><ul>' . $list . '</ul><p>'
				: 'Every Menu module in the published header and footer points to a menu that has items.'
		);
	}

	/**
	 * Homepage test.
	 *
	 * @return array
	 */
	public static function test_home() {
		$front   = (int) get_option( 'page_on_front' );
		$classes = '';
		foreach ( $front ? self::nodes( $front ) : array() as $node ) {
			if ( is_object( $node ) && 'row' === $node->type && ! empty( $node->settings->class ) ) {
				$classes .= ' ' . $node->settings->class . ' ';
			}
		}
		$missing = array();
		foreach ( self::HOME_ROWS as $class => $name ) {
			if ( ! preg_match( '/\s' . preg_quote( $class, '/' ) . '\s/', $classes ) ) {
				$missing[] = $name . ' (' . $class . ')';
			}
		}
		return self::result(
			'home',
			$front && ! $missing,
			'The homepage sections carry their design classes',
			'A homepage section has lost its design class',
			! $front
				? 'No static front page is set (Settings > Reading).'
				: ( $missing
					? 'The theme styles each homepage section by the CSS class on its row (Row settings > Advanced > Class). These are missing, so those sections will look unstyled: ' . esc_html( implode( ', ', $missing ) ) . '. Restore the class, or use Restore in Tools > Fig Leaf Build on staging.'
					: 'Every homepage section row still has the class the theme styles it by.' )
		);
	}

	/**
	 * Office settings test.
	 *
	 * @return array
	 */
	public static function test_office() {
		$saved = get_option( FLS_Office::OPTION, false );
		$o     = FLS_Office::get();
		$ok    = false !== $saved && '' !== trim( (string) $o['phone'] ) && '' !== trim( (string) $o['quote_url'] );
		return self::result(
			'office',
			$ok,
			'The office settings are saved',
			'The office settings have not been saved yet',
			$ok
				? 'The phone number and quote page come from Settings > Fig Leaf Office.'
				: 'Open Settings > Fig Leaf Office, check the phone number, quote page and holidays, and save. Until then the built-in defaults are used.'
		);
	}
}
