<?php
/**
 * Tools > Fig Leaf Layout Test: check, import, inspect and remove.
 *
 * @package FigLeafLayoutTest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen.
 */
class FLT_Admin {

	const SLUG = 'figleaf-layout-test';

	/**
	 * Hook the screen and its form handlers.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_flt_import', array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_post_flt_remove', array( __CLASS__, 'handle_remove' ) );
		add_action( 'admin_post_flt_export', array( __CLASS__, 'handle_export' ) );
	}

	/**
	 * Add the Tools menu item.
	 */
	public static function menu() {
		add_management_page( 'Fig Leaf Layout Test', 'Fig Leaf Layout Test', 'manage_options', self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Render the screen.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$builder = FLT_Importer::check_builder();
		$last    = get_option( 'flt_last_import' );
		$spec    = FLT_Importer::load_spec( FLT_Importer::spec_path( 'home' ) );

		// Dry-run check so the screen shows setting-name problems before anything is created.
		$check = null;
		if ( ! is_wp_error( $builder ) && ! is_wp_error( $spec ) ) {
			$check = ( new FLT_Importer() )->import( $spec, true );
		}
		?>
		<div class="wrap">
			<h1>Fig Leaf Layout Test</h1>
			<p>Builds the Fig Leaf homepage as a <strong>private</strong> Beaver Builder page from <code>specs/home.json</code>. Visitors and search engines can't see private pages. Nothing else on the site is changed.</p>

			<?php self::notice(); ?>

			<h2>1. Check</h2>
			<?php if ( is_wp_error( $builder ) ) : ?>
				<p><strong><?php echo esc_html( $builder->get_error_message() ); ?></strong></p>
			<?php elseif ( is_wp_error( $spec ) ) : ?>
				<p><strong><?php echo esc_html( $spec->get_error_message() ); ?></strong></p>
			<?php else : ?>
				<p>
					Beaver Builder <?php echo esc_html( defined( 'FL_BUILDER_VERSION' ) ? FL_BUILDER_VERSION : '(version unknown)' ); ?>,
					Beaver Themer <?php echo esc_html( class_exists( 'FLThemeBuilderLoader' ) ? 'active' : 'not active' ); ?>.
					The spec has <?php echo (int) $check['counts']['rows']; ?> rows, <?php echo (int) $check['counts']['columns']; ?> columns and <?php echo (int) $check['counts']['modules']; ?> modules.
				</p>
				<?php self::issues( $check ); ?>
			<?php endif; ?>

			<h2>2. Import</h2>
			<p>Copies the homepage images into the Media Library (tagged as test images) and creates the private page <em>Fig Leaf homepage test</em>. Running it again makes a second page and reuses the images.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="flt_import" />
				<?php wp_nonce_field( 'flt_import' ); ?>
				<?php submit_button( 'Import homepage test', 'primary', 'submit', false, is_wp_error( $builder ) ? array( 'disabled' => 'disabled' ) : null ); ?>
			</form>

			<?php if ( $last && ! empty( $last['page_id'] ) && get_post( $last['page_id'] ) ) : ?>
				<?php $url = get_permalink( $last['page_id'] ); ?>
				<p>
					Last import: <a href="<?php echo esc_url( $url ); ?>">view the page</a> ·
					<a href="<?php echo esc_url( add_query_arg( 'fl_builder', '', $url ) ); ?>">open it in Beaver Builder</a>
				</p>
				<?php self::issues( $last ); ?>
			<?php endif; ?>

			<h2>3. Inspect a hand-built page</h2>
			<p>Downloads the stored Beaver Builder layout of any page as JSON, so the spec can be checked against how this version of Beaver Builder stores a row built by hand.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="flt_export" />
				<?php wp_nonce_field( 'flt_export' ); ?>
				<label>Page ID <input type="number" name="page_id" min="1" required /></label>
				<?php submit_button( 'Download layout JSON', 'secondary', 'submit', false ); ?>
			</form>

			<h2>4. Remove</h2>
			<p>Deletes every page and image this plugin created, and nothing else. Then deactivate and delete the plugin from the Plugins screen.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="flt_remove" />
				<?php wp_nonce_field( 'flt_remove' ); ?>
				<?php submit_button( 'Remove test content', 'delete', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * List warnings and errors from a check or import.
	 *
	 * @param array $report Report with warnings and errors arrays.
	 */
	private static function issues( array $report ) {
		$errors   = isset( $report['errors'] ) ? $report['errors'] : array();
		$warnings = isset( $report['warnings'] ) ? $report['warnings'] : array();
		if ( ! $errors && ! $warnings ) {
			echo '<p>No problems found: every setting name in the spec matches this Beaver Builder version.</p>';
			return;
		}
		echo '<ul style="list-style:disc;margin-left:2em">';
		foreach ( $errors as $e ) {
			echo '<li><strong>' . esc_html( $e ) . '</strong></li>';
		}
		foreach ( $warnings as $w ) {
			echo '<li>' . esc_html( $w ) . '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Show the result of the last action.
	 */
	private static function notice() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
		if ( isset( $_GET['flt_done'] ) ) {
			$done = sanitize_key( wp_unslash( $_GET['flt_done'] ) );
			$msg  = isset( $_GET['flt_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['flt_msg'] ) ) : '';
			echo '<div class="notice notice-' . ( 'error' === $done ? 'error' : 'success' ) . '"><p>' . esc_html( $msg ) . '</p></div>';
		}
		// phpcs:enable
	}

	/**
	 * Redirect back to the screen with a message.
	 *
	 * @param string $status success or error.
	 * @param string $msg    Message.
	 */
	private static function back( $status, $msg ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => self::SLUG,
					'flt_done' => $status,
					'flt_msg'  => rawurlencode( $msg ),
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Run the import.
	 */
	public static function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'flt_import' );

		$spec = FLT_Importer::load_spec( FLT_Importer::spec_path( 'home' ) );
		if ( is_wp_error( $spec ) ) {
			self::back( 'error', $spec->get_error_message() );
		}
		$result = ( new FLT_Importer() )->import( $spec );
		if ( is_wp_error( $result ) ) {
			self::back( 'error', $result->get_error_message() );
		}
		self::back(
			'success',
			sprintf(
				'Created private page %d with %d rows and %d modules. %d warnings, %d errors.',
				$result['page_id'],
				$result['counts']['rows'],
				$result['counts']['modules'],
				count( $result['warnings'] ),
				count( $result['errors'] )
			)
		);
	}

	/**
	 * Remove everything the plugin created.
	 */
	public static function handle_remove() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'flt_remove' );
		$removed = FLT_Importer::remove_all();
		self::back( 'success', sprintf( 'Removed %d test page(s) and %d test image(s).', $removed['pages'], $removed['images'] ) );
	}

	/**
	 * Download a page's stored layout as JSON.
	 */
	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'flt_export' );
		$page_id = isset( $_POST['page_id'] ) ? absint( $_POST['page_id'] ) : 0;
		$data    = FLT_Importer::export_layout( $page_id );
		if ( ! $data ) {
			self::back( 'error', 'That page has no Beaver Builder layout.' );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=layout-' . $page_id . '.json' );
		echo wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}
}
