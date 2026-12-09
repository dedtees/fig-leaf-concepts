<?php
/**
 * WP-CLI commands: wp figleaf-test check|import|remove|export.
 *
 * @package FigLeafLayoutTest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build and remove the Fig Leaf layout test from the command line.
 */
class FLT_CLI {

	/**
	 * Validate a spec against the installed Beaver Builder without creating anything.
	 *
	 * ## OPTIONS
	 *
	 * [--spec=<name-or-path>]
	 * : Bundled spec name or a path to a JSON file. Default: home.
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Named args.
	 */
	public function check( $args, $assoc_args ) {
		$this->run( $assoc_args, true );
	}

	/**
	 * Import a spec as a new private page.
	 *
	 * ## OPTIONS
	 *
	 * [--spec=<name-or-path>]
	 * : Bundled spec name or a path to a JSON file. Default: home.
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Named args.
	 */
	public function import( $args, $assoc_args ) {
		$this->run( $assoc_args, false );
	}

	/**
	 * Delete every page and image this plugin created.
	 */
	public function remove() {
		$removed = FLT_Importer::remove_all();
		WP_CLI::success( sprintf( 'Removed %d test page(s) and %d test image(s).', $removed['pages'], $removed['images'] ) );
	}

	/**
	 * Print a page's stored Beaver Builder layout as JSON.
	 *
	 * ## OPTIONS
	 *
	 * <page-id>
	 * : Page ID.
	 *
	 * @param array $args Positional args.
	 */
	public function export( $args ) {
		WP_CLI::line( (string) wp_json_encode( FLT_Importer::export_layout( (int) $args[0] ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Shared check/import runner.
	 *
	 * @param array $assoc_args Named args.
	 * @param bool  $dry_run    Validate only.
	 */
	private function run( $assoc_args, $dry_run ) {
		$name = isset( $assoc_args['spec'] ) ? $assoc_args['spec'] : 'home';
		$path = is_file( $name ) ? $name : FLT_Importer::spec_path( $name );
		$spec = FLT_Importer::load_spec( $path );
		if ( is_wp_error( $spec ) ) {
			WP_CLI::error( $spec->get_error_message() );
		}

		$result = ( new FLT_Importer() )->import( $spec, $dry_run );
		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}

		foreach ( $result['errors'] as $e ) {
			WP_CLI::warning( 'ERROR ' . $e );
		}
		foreach ( $result['warnings'] as $w ) {
			WP_CLI::warning( $w );
		}
		WP_CLI::line( sprintf( '%d rows, %d columns, %d modules.', $result['counts']['rows'], $result['counts']['columns'], $result['counts']['modules'] ) );
		if ( ! $dry_run ) {
			WP_CLI::success( 'Private page ' . $result['page_id'] . ': ' . $result['edit_url'] );
		}
	}
}
