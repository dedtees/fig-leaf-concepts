<?php
/**
 * Tools > Fig Leaf Build: check, run steps, see status, inspect and remove.
 *
 * @package FigLeafSite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build screen.
 */
class FLS_Admin {

	const SLUG = 'figleaf-build';

	/**
	 * Hook the screen and its handlers.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_fls_build', array( __CLASS__, 'handle_build' ) );
		add_action( 'admin_post_fls_remove', array( __CLASS__, 'handle_remove' ) );
		add_action( 'admin_post_fls_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_fls_park', array( __CLASS__, 'handle_park' ) );
	}

	/**
	 * Tools menu item.
	 */
	public static function menu() {
		add_management_page( 'Fig Leaf Build', 'Fig Leaf Build', 'manage_options', self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Render the screen.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$problems = FLS_Build::requirements();
		$state    = get_option( FLS_Build::STATE, array() );
		$last     = get_option( 'fls_build_last_run' );
		$check    = ( new FLS_Build( false, true ) )->run();
		?>
		<div class="wrap">
			<h1>Fig Leaf Build</h1>
			<p>Builds the site's shared parts and pages from the specs in this plugin, the same way every time. It only changes things it created itself. Anything an editor has changed since is left alone unless you tick <em>Replace even if edited</em>.</p>

			<?php if ( isset( $_GET['fls_msg'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only. ?>
				<div class="notice notice-success"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['fls_msg'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only. ?></p></div>
			<?php endif; ?>

			<h2>1. Check</h2>
			<p>
				Beaver Builder <?php echo esc_html( defined( 'FL_BUILDER_VERSION' ) ? FL_BUILDER_VERSION : 'not active' ); ?> ·
				Beaver Themer <?php echo esc_html( defined( 'FL_THEME_BUILDER_VERSION' ) ? FL_THEME_BUILDER_VERSION : ( post_type_exists( 'fl-theme-layout' ) ? 'active' : 'not active' ) ); ?> ·
				Theme: <?php echo esc_html( wp_get_theme()->get( 'Name' ) ); ?>
			</p>
			<?php self::list_items( $problems, true ); ?>
			<?php self::render_conflicts(); ?>
			<?php if ( $check['warnings'] ) : ?>
				<p>Dry run of every step found these:</p>
				<?php self::list_items( $check['warnings'], false ); ?>
			<?php else : ?>
				<p>Dry run of every step: <strong>no problems found.</strong> Every setting name in the specs matches this Beaver Builder version.</p>
			<?php endif; ?>

			<h2>2. Build</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fls_build" />
				<?php wp_nonce_field( 'fls_build' ); ?>
				<table class="widefat striped" style="max-width:900px">
					<thead><tr><th style="width:2em"></th><th>Step</th><th>Last run</th></tr></thead>
					<tbody>
					<?php foreach ( FLS_Build::steps() as $step => $label ) : ?>
						<tr>
							<td><input type="checkbox" name="steps[]" value="<?php echo esc_attr( $step ); ?>" checked aria-label="<?php echo esc_attr( $label ); ?>" /></td>
							<td><?php echo esc_html( $label ); ?></td>
							<td><?php echo isset( $state[ $step ]['time'] ) ? esc_html( wp_date( 'j M Y, g:i a', $state[ $step ]['time'] ) ) : 'Never'; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p><label><input type="checkbox" name="force" value="1" /> Replace even if edited (overwrites editors' changes to the items the build made)</label></p>
				<?php submit_button( 'Run the ticked steps', 'primary', 'submit', false ); ?>
			</form>

			<?php if ( $last ) : ?>
				<h3>Last run, <?php echo esc_html( wp_date( 'j M Y, g:i a', $last['time'] ) ); ?></h3>
				<?php self::list_items( $last['log'], false ); ?>
				<?php if ( $last['warnings'] ) : ?>
					<p><strong>Warnings</strong></p>
					<?php self::list_items( $last['warnings'], true ); ?>
				<?php endif; ?>
			<?php endif; ?>

			<h2>3. What the build made</h2>
			<table class="widefat striped" style="max-width:900px">
				<tbody>
				<?php foreach ( FLS_Build::status() as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row['label'] ); ?></td>
						<td>
							<?php if ( $row['id'] ) : ?>
								<a href="<?php echo esc_url( add_query_arg( 'fl_builder', '', $row['url'] ) ); ?>">Open in Beaver Builder</a>
								<?php echo $row['edited'] ? ' · edited since the build made it' : ''; ?>
								<?php echo $row['where'] ? ' · shows on: ' . esc_html( 'general:site' === $row['where'] ? 'Entire Site' : $row['where'] ) : ''; ?>
							<?php else : ?>
								Not built yet
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<h2>4. Inspect a layout</h2>
			<p>Downloads any page's or Themer layout's stored Beaver Builder data as JSON, to compare a hand-built layout with what the build writes.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fls_export" />
				<?php wp_nonce_field( 'fls_export' ); ?>
				<label>Post ID <input type="number" name="post_id" min="1" required /></label>
				<?php submit_button( 'Download JSON', 'secondary', 'submit', false ); ?>
			</form>

			<h2>5. Remove everything the build made</h2>
			<p>Deletes the build's pages, header, footer, saved rows, menus and images. Nothing else.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="fls_remove" />
				<?php wp_nonce_field( 'fls_remove' ); ?>
				<label><input type="checkbox" name="confirm" value="1" required /> I understand this deletes them, including any edits made to them</label>
				<?php submit_button( 'Remove', 'delete', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Other Themer headers and footers, with the switch to set them aside.
	 */
	private static function render_conflicts() {
		$conflicts = FLS_Build::themer_conflicts();
		$parked    = (array) get_option( FLS_Build::PARKED, array() );
		if ( ! $conflicts && ! $parked ) {
			return;
		}
		?>
		<h3>Other headers and footers</h3>
		<?php if ( $conflicts ) : ?>
			<p>These Beaver Themer layouts weren't made by the build and are published. Only one header and one footer can show on a page, so set these aside for the Fig Leaf ones to show.</p>
			<table class="widefat striped" style="max-width:900px">
				<thead><tr><th>Layout</th><th>Type</th><th>Shows on</th></tr></thead>
				<tbody>
				<?php foreach ( $conflicts as $layout ) : ?>
					<tr>
						<td><a href="<?php echo esc_url( (string) get_edit_post_link( $layout['id'] ) ); ?>"><?php echo esc_html( $layout['title'] ); ?></a> (ID <?php echo (int) $layout['id']; ?>)</td>
						<td><?php echo esc_html( ucfirst( $layout['type'] ) ); ?></td>
						<td><?php echo esc_html( $layout['site_wide'] ? 'Entire Site' : ( $layout['locations'] ? implode( ', ', $layout['locations'] ) : 'Nowhere set' ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:8px">
			<input type="hidden" name="action" value="fls_park" />
			<?php wp_nonce_field( 'fls_park' ); ?>
			<?php if ( $conflicts ) : ?>
				<button class="button button-primary" name="do" value="park">Set other headers and footers to Draft</button>
			<?php endif; ?>
			<?php if ( $parked ) : ?>
				<button class="button" name="do" value="restore">Restore the <?php echo count( $parked ); ?> layouts set to Draft</button>
			<?php endif; ?>
		</form>
		<p class="description">Nothing is deleted. Draft layouts stay under Appearance &gt; Themer Layouts, and Restore (or Remove in section 5) publishes them again.</p>
		<?php
	}

	/**
	 * Set other headers and footers to Draft, or restore them.
	 */
	public static function handle_park() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'fls_park' );
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		self::back( 'restore' === $do ? FLS_Build::restore_parked() : FLS_Build::park_conflicts() );
	}

	/**
	 * Print a list.
	 *
	 * @param string[] $items Lines.
	 * @param bool     $bold  Bold them.
	 */
	private static function list_items( array $items, $bold ) {
		if ( ! $items ) {
			return;
		}
		echo '<ul style="list-style:disc;margin-left:2em">';
		foreach ( $items as $item ) {
			echo '<li>' . ( $bold ? '<strong>' : '' ) . esc_html( $item ) . ( $bold ? '</strong>' : '' ) . '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Back to the screen with a message.
	 *
	 * @param string $msg Message.
	 */
	private static function back( $msg ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::SLUG,
					'fls_msg' => rawurlencode( $msg ),
				),
				admin_url( 'tools.php' )
			)
		);
		exit;
	}

	/**
	 * Run the ticked steps.
	 */
	public static function handle_build() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'fls_build' );
		$steps  = isset( $_POST['steps'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['steps'] ) ) : array();
		$force  = ! empty( $_POST['force'] );
		$result = ( new FLS_Build( $force ) )->run( $steps );
		self::back( sprintf( 'Build finished: %d steps, %d warnings. Details below.', count( $steps ), count( $result['warnings'] ) ) );
	}

	/**
	 * Remove everything the build made.
	 */
	public static function handle_remove() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'fls_remove' );
		if ( empty( $_POST['confirm'] ) ) {
			self::back( 'Nothing removed: the confirmation box was not ticked.' );
		}
		self::back( FLS_Build::remove_all() );
	}

	/**
	 * A post's layout data and Beaver Builder / Themer meta.
	 *
	 * @param int $post_id Post ID.
	 * @return array
	 */
	public static function export_data( $post_id ) {
		$meta = array();
		foreach ( get_post_meta( $post_id ) as $key => $values ) {
			if ( 0 === strpos( $key, '_fl_' ) ) {
				$meta[ $key ] = maybe_unserialize( $values[0] );
			}
		}
		return array(
			'post_type' => get_post_type( $post_id ),
			'terms'     => wp_get_object_terms( $post_id, get_object_taxonomies( (string) get_post_type( $post_id ) ), array( 'fields' => 'slugs' ) ),
			'meta'      => $meta,
		);
	}

	/**
	 * Download a layout as JSON.
	 */
	public static function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'fls_export' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! get_post( $post_id ) ) {
			self::back( 'No post with that ID.' );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=layout-' . $post_id . '.json' );
		echo wp_json_encode( self::export_data( $post_id ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}
}
