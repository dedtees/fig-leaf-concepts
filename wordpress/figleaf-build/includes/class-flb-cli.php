<?php
/**
 * WP-CLI: wp figleaf build|check|status|remove|export.
 *
 * @package FigLeafBuild
 */

defined( 'ABSPATH' ) || exit;

/**
 * Run the Fig Leaf build from the command line.
 */
class FLB_CLI {

	/**
	 * Run build steps.
	 *
	 * ## OPTIONS
	 *
	 * [<step>...]
	 * : images, site, menus, header, footer, rows, home. Default: all, in that order.
	 *
	 * [--force]
	 * : Replace items even if an editor has changed them since the build made them.
	 *
	 * @param array $args       Steps.
	 * @param array $assoc_args Flags.
	 */
	public function build( $args, $assoc_args ) {
		$this->report( ( new FLB_Build( ! empty( $assoc_args['force'] ) ) )->run( $args ) );
	}

	/**
	 * Build every layout without saving anything, and list problems.
	 *
	 * @param array $args Steps.
	 */
	public function check( $args ) {
		foreach ( FLB_Build::requirements() as $problem ) {
			WP_CLI::warning( $problem );
		}
		$this->report( ( new FLB_Build( false, true ) )->run( $args ) );
	}

	/**
	 * Show what the build has made and whether editors have changed it.
	 */
	public function status() {
		foreach ( FLB_Build::status() as $row ) {
			WP_CLI::line( sprintf( '%-8s %s %s', $row['label'], $row['id'] ? '#' . $row['id'] : 'not built', $row['edited'] ? '(edited since build)' : '' ) );
		}
	}

	/**
	 * Delete everything the build created.
	 *
	 * [--yes]
	 * : Skip the confirmation.
	 *
	 * @param array $args       Unused.
	 * @param array $assoc_args Flags.
	 */
	public function remove( $args, $assoc_args ) {
		WP_CLI::confirm( 'Delete every page, layout, menu and image the Fig Leaf build created?', $assoc_args );
		WP_CLI::success( FLB_Build::remove_all() );
	}

	/**
	 * Print a post's stored Beaver Builder layout and Themer settings as JSON.
	 *
	 * <post-id>
	 * : Post ID.
	 *
	 * @param array $args Post ID.
	 */
	public function export( $args ) {
		WP_CLI::line( (string) wp_json_encode( FLB_Admin::export_data( (int) $args[0] ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * Set other site-wide Themer headers and footers to Draft, or publish them again.
	 *
	 * [--restore]
	 * : Publish again the layouts set to Draft.
	 *
	 * @param array $args       Unused.
	 * @param array $assoc_args Flags.
	 */
	public function others( $args, $assoc_args ) {
		if ( ! empty( $assoc_args['restore'] ) ) {
			WP_CLI::success( FLB_Build::restore_parked() );
			return;
		}
		foreach ( FLB_Build::themer_conflicts() as $layout ) {
			WP_CLI::line( sprintf( '%d  %s  %s  %s', $layout['id'], $layout['type'], $layout['site_wide'] ? 'Entire Site' : implode( ',', $layout['locations'] ), $layout['title'] ) );
		}
		WP_CLI::confirm( 'Set these to Draft?', $assoc_args );
		WP_CLI::success( FLB_Build::park_conflicts() );
	}

	/**
	 * Print a run's log.
	 *
	 * @param array $result Run result.
	 */
	private function report( array $result ) {
		foreach ( $result['log'] as $line ) {
			WP_CLI::line( $line );
		}
		foreach ( $result['warnings'] as $warning ) {
			WP_CLI::warning( $warning );
		}
		WP_CLI::success( 'Done.' );
	}

	/**
	 * Put back the previous version of a layout the build replaced.
	 *
	 * ## OPTIONS
	 *
	 * <post_id>
	 * : The page or Themer layout ID.
	 *
	 * @param array $args Positional arguments.
	 */
	public function restore( $args ) {
		WP_CLI::success( FLB_Build::restore_backup( (int) $args[0] ) );
	}
}
