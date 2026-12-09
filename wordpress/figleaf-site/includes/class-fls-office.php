<?php
/**
 * Fig Leaf Office settings: contact details, hours, closures and
 * announcements, typed once and used by the header, footer, Contact page and
 * the office status module. Built on the WordPress Settings screen, so it
 * needs no other plugin.
 *
 * Shortcodes for text modules: [figleaf_phone], [figleaf_fax],
 * [figleaf_address], [figleaf_email], [figleaf_year].
 *
 * @package FigLeafSite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Office settings.
 */
class FLS_Office {

	const OPTION = 'fls_office';
	const PAGE   = 'figleaf-office';

	/**
	 * Days in display order.
	 *
	 * @var array<string, string>
	 */
	const DAYS = array(
		'mon' => 'Monday',
		'tue' => 'Tuesday',
		'wed' => 'Wednesday',
		'thu' => 'Thursday',
		'fri' => 'Friday',
		'sat' => 'Saturday',
		'sun' => 'Sunday',
	);

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_config' ), 5 );
		foreach ( array( 'phone', 'fax', 'address', 'email', 'year', 'link', 'translate' ) as $code ) {
			add_shortcode( 'figleaf_' . $code, array( __CLASS__, 'shortcode_' . $code ) );
		}
	}

	/**
	 * Links the agency still has to supply (audit item A2). Until one is set,
	 * [figleaf_link] shows its text with the link's look but no link, so the
	 * page never points visitors at "#".
	 *
	 * @return array<string, string> Key => label in the settings page.
	 */
	public static function link_keys() {
		return array(
			'facebook'      => 'Facebook page',
			'reviews'       => 'All Google reviews ("See all reviews")',
			'review_google' => 'Leave a Google review ("Review us on Google")',
			'documents'     => 'Request Policy Documents',
			'course'        => 'Defensive driving course',
			'personal'      => 'Personal insurance overview',
			'business'      => 'Business insurance overview',
		);
	}

	/**
	 * Defaults, from the approved design's office-config.js. Hours and
	 * holidays are still to be confirmed by the agency.
	 *
	 * @return array
	 */
	public static function defaults() {
		$hours = array();
		foreach ( array_keys( self::DAYS ) as $day ) {
			$open          = in_array( $day, array( 'sat', 'sun' ), true ) ? '' : '09:00';
			$hours[ $day ] = array(
				'open'  => $open,
				'close' => $open ? '17:00' : '',
			);
		}
		return array(
			'phone'              => '(908) 862-3447',
			'fax'                => '(908) 357-2241',
			'address'            => '1338 State Route 36, Hazlet, NJ 07730',
			'map_url'            => '',
			'links'              => array(),
			'email'              => 'quotes@figleafagency.com',
			'timezone'           => 'America/New_York',
			'hours'              => $hours,
			'after_hours_phones' => 0,
			'closed_dates'       => array(
				array(
					'date'   => '2026-12-25',
					'label'  => 'Christmas',
					'phones' => 0,
				),
				array(
					'date'   => '2027-01-01',
					'label'  => 'New Year’s Day',
					'phones' => 0,
				),
				array(
					'date'   => '2027-05-31',
					'label'  => 'Memorial Day',
					'phones' => 0,
				),
				array(
					'date'   => '2027-07-05',
					'label'  => 'Independence Day',
					'phones' => 0,
				),
				array(
					'date'   => '2027-09-06',
					'label'  => 'Labor Day',
					'phones' => 0,
				),
				array(
					'date'   => '2027-11-25',
					'label'  => 'Thanksgiving',
					'phones' => 0,
				),
				array(
					'date'   => '2027-12-24',
					'label'  => 'Christmas',
					'phones' => 0,
				),
			),
			'override_office'    => 'auto',
			'override_phones'    => 'on',
			'override_note'      => '',
			'override_until'     => '',
			'notice_days'        => 7,
			'announcements'      => array(),
		);
	}

	/**
	 * Current settings merged over defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * The phone number as a tel: link target.
	 *
	 * @param string $phone Display number.
	 * @return string
	 */
	public static function tel( $phone ) {
		$digits = preg_replace( '/\D+/', '', (string) $phone );
		if ( 10 === strlen( $digits ) ) {
			$digits = '1' . $digits;
		}
		return $digits ? 'tel:+' . $digits : '';
	}

	/**
	 * Settings > Fig Leaf Office.
	 */
	public static function menu() {
		add_options_page( 'Fig Leaf Office', 'Fig Leaf Office', 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Register the option with its sanitizer.
	 */
	public static function register() {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Clean every field before it is saved.
	 *
	 * @param mixed $input Raw form input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$in  = is_array( $input ) ? $input : array();
		$out = self::defaults();

		foreach ( array( 'phone', 'fax', 'address', 'override_note' ) as $key ) {
			$out[ $key ] = isset( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : '';
		}
		$out['email']   = isset( $in['email'] ) ? sanitize_email( $in['email'] ) : '';
		$out['map_url'] = isset( $in['map_url'] ) ? esc_url_raw( $in['map_url'] ) : '';
		$out['links']   = array();
		foreach ( array_keys( self::link_keys() ) as $key ) {
			$out['links'][ $key ] = isset( $in['links'][ $key ] ) ? esc_url_raw( $in['links'][ $key ] ) : '';
		}
		$out['timezone'] = isset( $in['timezone'] ) && in_array( $in['timezone'], timezone_identifiers_list(), true ) ? $in['timezone'] : 'America/New_York';

		foreach ( array_keys( self::DAYS ) as $day ) {
			$open                 = isset( $in['hours'][ $day ]['open'] ) ? self::time( $in['hours'][ $day ]['open'] ) : '';
			$close                = isset( $in['hours'][ $day ]['close'] ) ? self::time( $in['hours'][ $day ]['close'] ) : '';
			$out['hours'][ $day ] = array(
				'open'  => $open && $close ? $open : '',
				'close' => $open && $close ? $close : '',
			);
		}

		$out['after_hours_phones'] = empty( $in['after_hours_phones'] ) ? 0 : 1;
		$out['override_office']    = isset( $in['override_office'] ) && in_array( $in['override_office'], array( 'auto', 'open', 'closed' ), true ) ? $in['override_office'] : 'auto';
		$out['override_phones']    = isset( $in['override_phones'] ) && 'off' === $in['override_phones'] ? 'off' : 'on';
		$out['override_until']     = isset( $in['override_until'] ) ? self::date( $in['override_until'] ) : '';
		$out['notice_days']        = isset( $in['notice_days'] ) ? max( 0, min( 60, absint( $in['notice_days'] ) ) ) : 7;

		$out['closed_dates'] = array();
		foreach ( isset( $in['closed_dates'] ) && is_array( $in['closed_dates'] ) ? $in['closed_dates'] : array() as $row ) {
			$date = isset( $row['date'] ) ? self::date( $row['date'] ) : '';
			if ( $date ) {
				$out['closed_dates'][] = array(
					'date'   => $date,
					'label'  => isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '',
					'phones' => empty( $row['phones'] ) ? 0 : 1,
				);
			}
		}
		usort(
			$out['closed_dates'],
			function ( $a, $b ) {
				return strcmp( $a['date'], $b['date'] );
			}
		);

		$out['announcements'] = array();
		foreach ( isset( $in['announcements'] ) && is_array( $in['announcements'] ) ? $in['announcements'] : array() as $row ) {
			$title = isset( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '';
			if ( '' === $title ) {
				continue;
			}
			$out['announcements'][] = array(
				'id'        => ! empty( $row['id'] ) ? sanitize_key( $row['id'] ) : 'a' . substr( md5( $title . microtime() ), 0, 8 ),
				'from'      => isset( $row['from'] ) ? self::date( $row['from'] ) : '',
				'until'     => isset( $row['until'] ) ? self::date( $row['until'] ) : '',
				'icon'      => isset( $row['icon'] ) && in_array( $row['icon'], array( 'star', 'info', 'calendar', 'phone' ), true ) ? $row['icon'] : 'info',
				'title'     => $title,
				'text'      => isset( $row['text'] ) ? sanitize_text_field( $row['text'] ) : '',
				'link_text' => isset( $row['link_text'] ) ? sanitize_text_field( $row['link_text'] ) : '',
				'link'      => isset( $row['link'] ) ? esc_url_raw( $row['link'] ) : '',
			);
		}

		return $out;
	}

	/**
	 * Accept HH:MM only.
	 *
	 * @param string $value Input.
	 * @return string
	 */
	private static function time( $value ) {
		return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $value ) ? $value : '';
	}

	/**
	 * Accept YYYY-MM-DD only.
	 *
	 * @param string $value Input.
	 * @return string
	 */
	private static function date( $value ) {
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) ? $value : '';
	}

	/**
	 * The settings screen.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o = self::get();
		$n = self::OPTION;
		?>
		<div class="wrap fls-office-admin">
			<h1>Fig Leaf Office</h1>
			<p>Typed once here, used everywhere: the header, footer, Contact page and the open/closed badge. To preview the badge without waiting, add <code>?office=open</code>, <code>?office=snow</code>, <code>?office=holiday</code> or <code>?office=night</code> to any page's address.</p>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>

				<h2>Contact details</h2>
				<table class="form-table" role="presentation">
					<?php
					self::text_row( 'Phone', $n . '[phone]', $o['phone'] );
					self::text_row( 'Fax', $n . '[fax]', $o['fax'] );
					self::text_row( 'Address', $n . '[address]', $o['address'] );
					self::text_row( 'Map link (Google Maps)', $n . '[map_url]', $o['map_url'], 'url', 'Leave empty until the agency confirms its Google Maps link; the address then shows without a link.' );
					self::text_row( 'Email', $n . '[email]', $o['email'], 'email' );
					?>
				</table>

				<h2>Links</h2>
				<p>Until a link is set, its text shows on the site without a link.</p>
				<table class="form-table" role="presentation">
					<?php
					foreach ( self::link_keys() as $key => $label ) {
						self::text_row( $label, $n . '[links][' . $key . ']', isset( $o['links'][ $key ] ) ? $o['links'][ $key ] : '', 'url' );
					}
					?>
				</table>

				<h2>Office hours</h2>
				<p>Leave a day's times empty when the office is closed all day.</p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="fls-tz">Time zone</label></th>
						<td><input id="fls-tz" class="regular-text" name="<?php echo esc_attr( $n ); ?>[timezone]" value="<?php echo esc_attr( $o['timezone'] ); ?>" /></td>
					</tr>
					<?php foreach ( self::DAYS as $key => $label ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td>
								<label>Opens <input type="time" name="<?php echo esc_attr( $n . '[hours][' . $key . '][open]' ); ?>" value="<?php echo esc_attr( $o['hours'][ $key ]['open'] ); ?>" /></label>
								<label>Closes <input type="time" name="<?php echo esc_attr( $n . '[hours][' . $key . '][close]' ); ?>" value="<?php echo esc_attr( $o['hours'][ $key ]['close'] ); ?>" /></label>
							</td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<th scope="row">After hours</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[after_hours_phones]" value="1" <?php checked( $o['after_hours_phones'], 1 ); ?> /> Phones are answered outside office hours</label></td>
					</tr>
				</table>

				<h2>Closed days</h2>
				<p>Holidays and other days the weekly hours don't cover. Tick "Phones on" if calls are still answered that day.</p>
				<?php
				self::repeater(
					$n . '[closed_dates]',
					$o['closed_dates'],
					array(
						'date'   => array( 'Date', 'date' ),
						'label'  => array( 'Name', 'text' ),
						'phones' => array( 'Phones on', 'checkbox' ),
					)
				);
				?>

				<h2>Closed today (snow day, power cut)</h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Office</th>
						<td>
							<select name="<?php echo esc_attr( $n ); ?>[override_office]">
								<option value="auto" <?php selected( $o['override_office'], 'auto' ); ?>>Use the hours above</option>
								<option value="closed" <?php selected( $o['override_office'], 'closed' ); ?>>Closed</option>
								<option value="open" <?php selected( $o['override_office'], 'open' ); ?>>Open</option>
							</select>
							<select name="<?php echo esc_attr( $n ); ?>[override_phones]">
								<option value="on" <?php selected( $o['override_phones'], 'on' ); ?>>Phones on</option>
								<option value="off" <?php selected( $o['override_phones'], 'off' ); ?>>Phones off</option>
							</select>
						</td>
					</tr>
					<?php
					self::text_row( 'Reason, in a few words', $n . '[override_note]', $o['override_note'] );
					self::text_row( 'Last day it applies', $n . '[override_until]', $o['override_until'], 'date', 'Empty means today only. It switches itself off afterwards.' );
					self::text_row( 'Show holidays this many days ahead', $n . '[notice_days]', (string) $o['notice_days'], 'number' );
					?>
				</table>

				<h2>Announcements</h2>
				<p>Shown under the bell in the header, each between its start and end dates. Changing an item's title shows the red dot again.</p>
				<?php
				self::repeater(
					$n . '[announcements]',
					$o['announcements'],
					array(
						'from'      => array( 'Start', 'date' ),
						'until'     => array( 'End', 'date' ),
						'icon'      => array( 'Icon', array( 'star', 'info', 'calendar', 'phone' ) ),
						'title'     => array( 'Title', 'text' ),
						'text'      => array( 'Text', 'text' ),
						'link_text' => array( 'Link text', 'text' ),
						'link'      => array( 'Link', 'url' ),
						'id'        => array( '', 'hidden' ),
					)
				);
				?>

				<?php submit_button(); ?>
			</form>
		</div>
		<script>
		document.addEventListener( 'click', function ( e ) {
			var add = e.target.closest( '.fls-add-row' );
			var del = e.target.closest( '.fls-del-row' );
			if ( add ) {
				var table = document.getElementById( add.dataset.table );
				var tpl = table.querySelector( 'template' ).innerHTML.replace( /__i__/g, String( Date.now() ) );
				table.querySelector( 'tbody' ).insertAdjacentHTML( 'beforeend', tpl );
			}
			if ( del ) {
				del.closest( 'tr' ).remove();
			}
		} );
		</script>
		<?php
	}

	/**
	 * One labelled text input row.
	 *
	 * @param string $label Label.
	 * @param string $name  Field name.
	 * @param string $value Value.
	 * @param string $type  Input type.
	 * @param string $help  Help text.
	 */
	private static function text_row( $label, $name, $value, $type = 'text', $help = '' ) {
		$id = 'fls-' . md5( $name );
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input id="<?php echo esc_attr( $id ); ?>" class="regular-text" type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" />
				<?php if ( $help ) : ?>
					<p class="description"><?php echo esc_html( $help ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * A table of repeatable rows with Add and Remove buttons.
	 *
	 * @param string $name   Base field name.
	 * @param array  $rows   Current rows.
	 * @param array  $fields key => [label, type] where type is text, date, url, checkbox, hidden or a list of options.
	 */
	private static function repeater( $name, array $rows, array $fields ) {
		$table_id = 'fls-' . md5( $name );
		?>
		<table class="widefat striped" id="<?php echo esc_attr( $table_id ); ?>" style="max-width:1100px">
			<thead>
				<tr>
					<?php foreach ( $fields as $field ) : ?>
						<?php if ( 'hidden' !== $field[1] ) : ?>
							<th><?php echo esc_html( $field[0] ); ?></th>
						<?php endif; ?>
					<?php endforeach; ?>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( array_values( $rows ) as $i => $row ) {
					self::repeater_row( $name, (string) $i, $row, $fields );
				}
				?>
			</tbody>
			<template><?php self::repeater_row( $name, '__i__', array(), $fields ); ?></template>
		</table>
		<p><button type="button" class="button fls-add-row" data-table="<?php echo esc_attr( $table_id ); ?>">Add a row</button></p>
		<?php
	}

	/**
	 * One repeatable row.
	 *
	 * @param string $name   Base field name.
	 * @param string $index  Row index.
	 * @param array  $row    Row values.
	 * @param array  $fields Field definitions.
	 */
	private static function repeater_row( $name, $index, array $row, array $fields ) {
		echo '<tr>';
		foreach ( $fields as $key => $field ) {
			$field_name = $name . '[' . $index . '][' . $key . ']';
			$value      = isset( $row[ $key ] ) ? (string) $row[ $key ] : '';
			if ( 'hidden' === $field[1] ) {
				echo '<input type="hidden" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $value ) . '" />';
				continue;
			}
			echo '<td>';
			if ( is_array( $field[1] ) ) {
				echo '<select name="' . esc_attr( $field_name ) . '">';
				foreach ( $field[1] as $option ) {
					echo '<option value="' . esc_attr( $option ) . '"' . selected( $value, $option, false ) . '>' . esc_html( $option ) . '</option>';
				}
				echo '</select>';
			} elseif ( 'checkbox' === $field[1] ) {
				echo '<input type="checkbox" aria-label="' . esc_attr( $field[0] ) . '" name="' . esc_attr( $field_name ) . '" value="1"' . checked( $value, '1', false ) . ' />';
			} else {
				echo '<input type="' . esc_attr( $field[1] ) . '" aria-label="' . esc_attr( $field[0] ) . '" name="' . esc_attr( $field_name ) . '" value="' . esc_attr( $value ) . '" />';
			}
			echo '</td>';
		}
		echo '<td><button type="button" class="button-link fls-del-row">Remove</button></td></tr>';
	}

	/**
	 * The settings in the shape the office status script reads.
	 *
	 * @return array
	 */
	public static function js_config() {
		$o     = self::get();
		$hours = array();
		foreach ( $o['hours'] as $day => $times ) {
			$hours[ $day ] = $times['open'] && $times['close'] ? array( $times['open'], $times['close'] ) : null;
		}
		$closed = array();
		foreach ( $o['closed_dates'] as $row ) {
			$closed[] = array(
				'date'   => $row['date'],
				'label'  => $row['label'],
				'phones' => (bool) $row['phones'],
			);
		}
		$news = array();
		foreach ( $o['announcements'] as $row ) {
			$news[] = array(
				'id'       => $row['id'] . '-' . substr( md5( $row['title'] ), 0, 6 ),
				'from'     => $row['from'],
				'until'    => $row['until'],
				'icon'     => $row['icon'],
				'title'    => $row['title'],
				'text'     => $row['text'],
				'linkText' => $row['link_text'],
				'link'     => $row['link'],
			);
		}
		return array(
			'phone'             => $o['phone'],
			'phoneLink'         => self::tel( $o['phone'] ),
			'timeZone'          => $o['timezone'],
			'hours'             => $hours,
			'afterHoursPhones'  => (bool) $o['after_hours_phones'],
			'closedDates'       => $closed,
			'override'          => array(
				'office' => $o['override_office'],
				'phones' => $o['override_phones'],
				'note'   => $o['override_note'],
				'until'  => $o['override_until'],
			),
			'holidayNoticeDays' => (int) $o['notice_days'],
			'announcements'     => $news,
			'homeUrl'           => home_url( '/' ),
		);
	}

	/**
	 * Print the settings for the office status module.
	 */
	public static function print_config() {
		if ( is_admin() ) {
			return;
		}
		echo '<script>window.FIG_LEAF_OFFICE = ' . wp_json_encode( self::js_config() ) . ';</script>' . "\n";
	}

	/**
	 * [figleaf_phone] — the office phone as a link.
	 *
	 * @return string
	 */
	public static function shortcode_phone() {
		$o = self::get();
		return '<a class="fls-phone-link" href="' . esc_url( self::tel( $o['phone'] ), array( 'tel' ) ) . '">' . esc_html( $o['phone'] ) . '</a>';
	}

	/**
	 * [figleaf_fax]
	 *
	 * @return string
	 */
	public static function shortcode_fax() {
		$o = self::get();
		return $o['fax'] ? 'Fax ' . esc_html( $o['fax'] ) : '';
	}

	/**
	 * [figleaf_address] — linked to the map only once a map link is set.
	 *
	 * @return string
	 */
	public static function shortcode_address() {
		$o = self::get();
		if ( $o['map_url'] ) {
			return '<a href="' . esc_url( $o['map_url'] ) . '">' . esc_html( $o['address'] ) . '</a>';
		}
		return esc_html( $o['address'] );
	}

	/**
	 * [figleaf_email]
	 *
	 * @return string
	 */
	public static function shortcode_email() {
		$o = self::get();
		return $o['email'] ? '<a href="mailto:' . esc_attr( antispambot( $o['email'] ) ) . '">' . esc_html( antispambot( $o['email'] ) ) . '</a>' : '';
	}

	/**
	 * [figleaf_link to="facebook" class="hs-more"]See all reviews[/figleaf_link]
	 * — a link to one of the agency's links (Settings > Fig Leaf Office >
	 * Links). Until that link is set, the text shows in a span with the same
	 * classes, so it keeps its look but goes nowhere.
	 *
	 * @param array|string $atts    to, class, label (accessible name).
	 * @param string|null  $content Link text.
	 * @return string
	 */
	public static function shortcode_link( $atts, $content = null ) {
		$atts  = shortcode_atts(
			array(
				'to'    => '',
				'class' => '',
				'label' => '',
			),
			$atts,
			'figleaf_link'
		);
		$url   = self::link( $atts['to'] );
		$text  = do_shortcode( (string) $content );
		$class = $atts['class'] ? ' class="' . esc_attr( $atts['class'] ) . '"' : '';
		$label = $atts['label'] ? ' aria-label="' . esc_attr( $atts['label'] ) . '"' : '';
		if ( $url ) {
			return '<a' . $class . $label . ' href="' . esc_url( $url ) . '">' . wp_kses_post( $text ) . '</a>';
		}
		return '<span' . ( $atts['class'] ? ' class="' . esc_attr( $atts['class'] . ' fls-link-pending' ) . '"' : ' class="fls-link-pending"' ) . '>' . wp_kses_post( $text ) . '</span>';
	}

	/**
	 * [figleaf_translate] — the approved "Language" button. Google's
	 * translate widget loads only after a visitor opens it (child theme
	 * js/site.js), so nothing from Google loads before that.
	 *
	 * @return string
	 */
	public static function shortcode_translate() {
		static $count = 0;
		$id           = 'fls-translate-panel' . ( $count++ ? '-' . $count : '' );
		return '<span class="translate"><button class="utility__item translate__toggle" type="button" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '">Language</button>'
			. '<span class="translate__panel" id="' . esc_attr( $id ) . '" hidden><span class="translate__element"></span><span class="translate__loading">Loading languages…</span></span></span>';
	}

	/**
	 * One of the agency's links, or '' when it isn't set yet.
	 *
	 * @param string $key Link key.
	 * @return string
	 */
	public static function link( $key ) {
		$o = self::get();
		return isset( $o['links'][ $key ] ) ? (string) $o['links'][ $key ] : '';
	}

	/**
	 * [figleaf_year] — the current year, for the copyright line.
	 *
	 * @return string
	 */
	public static function shortcode_year() {
		return esc_html( wp_date( 'Y' ) );
	}
}
