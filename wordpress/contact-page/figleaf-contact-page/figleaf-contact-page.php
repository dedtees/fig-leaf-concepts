<?php
/**
 * Plugin Name: Fig Leaf Contact Page (one-time setup)
 * Description: Creates the Contact page from the approved design, using only stock Beaver Builder rows, columns and modules. Run it once from Tools > Fig Leaf Contact Page, then delete this plugin. The page stays.
 * Version:     1.0.0
 * Requires PHP: 7.4
 * Author:      Fig Leaf
 *
 * Two ways to run it:
 *
 *   1. In WordPress: Plugins > Add New > Upload Plugin, activate, then
 *      Tools > Fig Leaf Contact Page > Create the Contact page.
 *   2. With WP-CLI (SSH):  wp eval-file figleaf-contact-page.php
 *      Add "publish" to publish it, "replace" to rebuild an existing Contact
 *      page, or "restore" to put back what was there before:
 *      wp eval-file figleaf-contact-page.php publish replace
 *
 * What it builds (all stock modules: Heading, Text Editor, Button, Photo,
 * Icon, Box and HTML; no shortcodes, no CSS classes, no custom code):
 *   - Title band: breadcrumb, headline, intro, Call and "Send us a message"
 *     buttons, the office photo.
 *   - "Get in touch": a white card on the left that is the CONTACT FORM SLOT,
 *     and the dark contact details card on the right (address, phone, fax,
 *     email, office hours).
 *   - "Find the office": a Google map (HTML module) and a directions line.
 *
 * @package FigLeafContactPage
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'FLCP_Contact_Page' ) ) :

	/**
	 * Builds the Contact page.
	 */
	class FLCP_Contact_Page {

		const MARK   = '_flcp_made_by';
		const BACKUP = '_flcp_backup';
		const SLUG   = 'contact';

		/* ---- The office details, typed once here ------------------------- */

		const PHONE      = '(908) 862-3447';
		const PHONE_TEL  = '+19088623447';
		const FAX        = '(908) 357-2241';
		const EMAIL      = 'quotes@figleafagency.com';
		const STREET     = '1338 State Route 36';
		const TOWN       = 'Hazlet, NJ 07730';
		const DIRECTIONS = 'https://www.google.com/maps/dir/?api=1&destination=1338+State+Route+36%2C+Hazlet%2C+NJ+07730';
		const MAP_EMBED  = 'https://maps.google.com/maps?q=1338%20State%20Route%2036%2C%20Hazlet%2C%20NJ%2007730&t=m&z=15&output=embed&iwloc=near';

		/* ---- The approved colours and fonts ------------------------------ */

		const INK    = '#070d0f';
		const GOLD   = '#e8c27e';
		const GREEN  = '#17402b';
		const LINE   = '#a9c7b4';
		const WHITE  = '#ffffff';
		const SERIF  = 'Gelasio';
		const SANS   = 'Lato';
		const LABEL  = 'Montserrat';

		/** @var string[] Messages for the log. */
		public $log = array();

		/** @var array<string,int> Next position per parent node. */
		private $pos = array();

		/** @var array Node list being built. */
		private $nodes = array();

		/* ================================================================== */
		/* Run                                                                */
		/* ================================================================== */

		/**
		 * Create or rebuild the page.
		 *
		 * @param bool $publish Publish (true) or save as Draft.
		 * @param bool $replace Rebuild an existing Contact page.
		 * @return int|false Page ID.
		 */
		public function run( $publish, $replace ) {
			if ( ! class_exists( 'FLBuilderModel' ) ) {
				$this->log[] = 'Beaver Builder is not active. Nothing was changed.';
				return false;
			}

			$existing = get_page_by_path( self::SLUG, OBJECT, 'page' );
			if ( $existing && ! $replace ) {
				$this->log[] = sprintf(
					'A page at /%s/ already exists ("%s", %s). Nothing was changed. Tick "Rebuild the existing Contact page" to replace its layout; the old one is kept and can be restored.',
					self::SLUG,
					$existing->post_title,
					$existing->post_status
				);
				return false;
			}

			$photo = $this->office_photo();
			$data  = $this->layout( $photo );

			if ( $existing ) {
				$id = (int) $existing->ID;
				if ( ! get_post_meta( $id, self::BACKUP, true ) ) {
					update_post_meta(
						$id,
						self::BACKUP,
						array(
							'content' => $existing->post_content,
							'status'  => $existing->post_status,
							'enabled' => get_post_meta( $id, '_fl_builder_enabled', true ),
							'data'    => get_post_meta( $id, '_fl_builder_data', true ),
							'draft'   => get_post_meta( $id, '_fl_builder_draft', true ),
						)
					);
					$this->log[] = 'Kept a copy of the page\'s old layout (use Restore to put it back).';
				}
				wp_update_post(
					array(
						'ID'           => $id,
						'post_title'   => 'Contact',
						'post_content' => $this->plain_copy(),
						'post_status'  => $publish ? 'publish' : $existing->post_status,
					)
				);
				$this->log[] = 'Rebuilt the existing Contact page (ID ' . $id . ').';
			} else {
				$id = wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_title'   => 'Contact',
						'post_name'    => self::SLUG,
						'post_status'  => $publish ? 'publish' : 'draft',
						'post_content' => $this->plain_copy(),
						'meta_input'   => array( self::MARK => 1 ),
					),
					true
				);
				if ( is_wp_error( $id ) ) {
					$this->log[] = 'Could not create the page: ' . $id->get_error_message();
					return false;
				}
				$this->log[] = 'Created the Contact page (ID ' . $id . ') as ' . ( $publish ? 'Published' : 'Draft' ) . '.';
			}

			update_post_meta( $id, '_fl_builder_enabled', true );
			FLBuilderModel::update_layout_data( $data, 'published', $id );
			FLBuilderModel::update_layout_data( $data, 'draft', $id );
			if ( method_exists( 'FLBuilderModel', 'delete_all_asset_cache' ) ) {
				FLBuilderModel::delete_all_asset_cache( $id );
			}

			// Search title and description from the approved page, for Yoast or
			// Rank Math if either is active (harmless otherwise).
			$title = 'Contact Us | The Fig Leaf Agency, Hazlet NJ';
			$desc  = 'Contact The Fig Leaf Agency in Hazlet, NJ. Call (908) 862-3447, email quotes@figleafagency.com, or visit us at 1338 State Route 36. Office hours, directions and a message form.';
			update_post_meta( $id, '_yoast_wpseo_title', $title );
			update_post_meta( $id, '_yoast_wpseo_metadesc', $desc );
			update_post_meta( $id, 'rank_math_title', $title );
			update_post_meta( $id, 'rank_math_description', $desc );

			$this->log[] = sprintf( '%d rows, columns and modules written. Open it: %s', count( $data ), get_permalink( $id ) );
			return $id;
		}

		/**
		 * Put back the layout that was there before "replace".
		 *
		 * @return bool
		 */
		public function restore() {
			$page   = get_page_by_path( self::SLUG, OBJECT, 'page' );
			$backup = $page ? get_post_meta( $page->ID, self::BACKUP, true ) : null;
			if ( ! $page || ! is_array( $backup ) ) {
				$this->log[] = 'There is no saved copy to restore.';
				return false;
			}
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => $backup['content'],
					'post_status'  => $backup['status'],
				)
			);
			foreach ( array( '_fl_builder_enabled' => 'enabled', '_fl_builder_data' => 'data', '_fl_builder_draft' => 'draft' ) as $meta => $key ) {
				if ( '' === $backup[ $key ] || null === $backup[ $key ] ) {
					delete_post_meta( $page->ID, $meta );
				} else {
					update_post_meta( $page->ID, $meta, $backup[ $key ] );
				}
			}
			delete_post_meta( $page->ID, self::BACKUP );
			if ( method_exists( 'FLBuilderModel', 'delete_all_asset_cache' ) ) {
				FLBuilderModel::delete_all_asset_cache( $page->ID );
			}
			$this->log[] = 'Restored the Contact page\'s previous layout.';
			return true;
		}

		/* ================================================================== */
		/* The layout                                                         */
		/* ================================================================== */

		/**
		 * Build the node list.
		 *
		 * @param array|null $photo Office photo: id, url.
		 * @return array
		 */
		private function layout( $photo ) {
			$this->nodes = array();
			$this->pos   = array();

			// Side padding used by every row (same as the native footer).
			$sides = array(
				'padding_left'             => '64',
				'padding_right'            => '64',
				'padding_left_large'       => '55',
				'padding_right_large'      => '55',
				'padding_left_medium'      => '45',
				'padding_right_medium'     => '45',
				'padding_left_responsive'  => '20',
				'padding_right_responsive' => '20',
			);

			/* ---- 1. Title band ---------------------------------------- */

			$row = $this->row(
				'Contact: title band',
				$sides + array(
					'bg_type'                   => 'color',
					'bg_color'                  => self::INK,
					'text_color'                => self::WHITE,
					'link_color'                => self::GOLD,
					'hover_color'               => self::WHITE,
					'heading_color'             => self::WHITE,
					'padding_top'               => '64',
					'padding_bottom'            => '80',
					'padding_top_medium'        => '48',
					'padding_bottom_medium'     => '56',
					'padding_top_responsive'    => '36',
					'padding_bottom_responsive' => '48',
				)
			);
			$group = $this->group( $row );
			$left  = $this->col(
				$group,
				58,
				array(
					'size_medium'          => '100',
					'size_responsive'      => '100',
					'padding_right'        => '40',
					'padding_right_medium' => '0',
					'content_alignment'    => 'center',
				)
			);

			$this->module(
				$left,
				'rich-text',
				'Breadcrumb',
				array(
					'text'                 => '<p><a href="' . esc_url( home_url( '/' ) ) . '">Home</a>  ·  Contact</p>',
					'color'                => self::GOLD,
					'typography'           => $this->type( self::LABEL, '600', 12.5, 1.65, 1, 'uppercase' ),
					'margin_bottom'        => '24',
				)
			);
			$this->module(
				$left,
				'heading',
				'Headline (the gold half is in a span)',
				array(
					'heading'               => 'Talk to a real person, <span style="color:' . self::GOLD . '">right here in Hazlet.</span>',
					'tag'                   => 'h1',
					'color'                 => self::WHITE,
					'typography'            => $this->type( self::SERIF, '700', 74, 1, -2.5 ),
					'typography_large'      => $this->type( null, null, 62, null, -2 ),
					'typography_medium'     => $this->type( null, null, 52, null, -1.5 ),
					'typography_responsive' => $this->type( null, null, 40, 1.05, -1 ),
					'margin_bottom'         => '20',
				)
			);
			$this->module(
				$left,
				'rich-text',
				'Intro',
				array(
					'text'          => '<p>Call us, stop by the office on Route 36, or send a message below. An agent will get back to you, usually the same business day.</p>',
					'color'         => self::WHITE,
					'typography'    => $this->type( self::SANS, '400', 18.4, 1.6 ),
					'margin_right'  => '60',
					'margin_right_responsive' => '0',
					'margin_bottom' => '28',
				)
			);
			$buttons = $this->module(
				$left,
				'box',
				'Buttons',
				array(
					'layout'         => 'flex',
					'flex_direction' => 'row',
					'flex_wrap'      => 'wrap',
					'gap'            => '26',
				)
			);
			$this->module(
				$buttons,
				'button',
				'Call button',
				$this->pill(
					'Call ' . self::PHONE,
					'tel:' . self::PHONE_TEL,
					'fas fa-phone-alt'
				)
			);
			$this->module(
				$buttons,
				'button',
				'Send us a message (jumps to the form)',
				array(
					'text'             => 'Send us a message',
					'link'             => '#message',
					'icon'             => 'fas fa-arrow-right',
					'icon_position'    => 'before',
					'style'            => 'flat',
					'bg_color'         => 'rgba(0,0,0,0)',
					'bg_hover_color'   => 'rgba(0,0,0,0)',
					'text_color'       => self::WHITE,
					'text_hover_color' => self::GOLD,
					'typography'       => $this->type( self::SANS, '700', 19, 1.2 ),
					'padding_top'      => '14',
					'padding_bottom'   => '14',
					'padding_left'     => '0',
					'padding_right'    => '0',
				)
			);

			$right = $this->col(
				$group,
				42,
				array(
					'size_medium'       => '100',
					'size_responsive'   => '100',
					'padding_left'      => '40',
					'padding_left_medium' => '0',
					'padding_top_medium'  => '40',
					'padding_right'     => '14',
					'content_alignment' => 'center',
				)
			);
			$this->module(
				$right,
				'photo',
				'Office photo',
				array(
					'photo_source' => $photo ? 'library' : 'url',
					'photo'        => $photo ? (string) $photo['id'] : '',
					'photo_src'    => $photo ? $photo['url'] : '',
					'url_title'    => 'The Fig Leaf Agency office on State Route 36 in Hazlet',
					'crop'         => 'square',
					'align'        => 'center',
					'width'        => '470',
					'width_unit'   => 'px',
					'width_responsive' => '100',
					'width_responsive_unit' => '%',
					'border'       => array(
						'style'  => '',
						'color'  => '',
						'width'  => array( 'top' => '', 'right' => '', 'bottom' => '', 'left' => '' ),
						'radius' => array( 'top_left' => '4', 'top_right' => '4', 'bottom_left' => '4', 'bottom_right' => '4' ),
						'shadow' => array( 'color' => self::GOLD, 'horizontal' => '14', 'vertical' => '14', 'blur' => '0', 'spread' => '0' ),
					),
				)
			);

			/* ---- 2. Get in touch: form slot + details card ----------------- */

			$row = $this->row(
				'Contact: get in touch (form + details)',
				$sides + array(
					'id'                        => 'message',
					'bg_type'                   => 'color',
					'bg_color'                  => self::WHITE,
					'padding_top'               => '96',
					'padding_bottom'            => '0',
					'padding_top_medium'        => '64',
					'padding_top_responsive'    => '48',
				)
			);
			$head = $this->col( $this->group( $row ), 100, array() );
			$this->section_title( $head, 'Get in touch' );

			$group = $this->group( $row );

			// Left: the form card. The slot module inside is where the contact
			// form plugin's module or shortcode goes.
			$form = $this->col(
				$group,
				61.5,
				array(
					'node_label'               => 'Contact form card',
					'size_medium'              => '100',
					'size_responsive'          => '100',
					'bg_type'                  => 'color',
					'bg_color'                 => self::WHITE,
					'border'                   => $this->card_border( self::LINE, 1 ),
					'margin_right'             => '32',
					'margin_right_medium'      => '0',
					'margin_bottom_medium'     => '24',
					'padding_top'              => '40',
					'padding_bottom'           => '40',
					'padding_left'             => '40',
					'padding_right'            => '40',
					'padding_top_responsive'   => '24',
					'padding_bottom_responsive' => '24',
					'padding_left_responsive'  => '20',
					'padding_right_responsive' => '20',
				)
			);
			$this->module(
				$form,
				'rich-text',
				'Form intro',
				array(
					'text'          => '<p>A question about a policy, a claim or a new quote? Send us a few details and an agent will get back to you.</p>',
					'color'         => self::INK,
					'typography'    => $this->type( self::SANS, '400', 17.3, 1.6 ),
					'margin_bottom' => '24',
				)
			);
			$this->module(
				$form,
				'rich-text',
				'CONTACT FORM SLOT: replace this module with the form',
				array(
					'text'               => '<p><strong>Contact form goes here.</strong></p><p>Drag your form plugin\'s module (or a Text Editor holding its shortcode) into this card, then delete this placeholder. Only signed-in users see this box.</p>',
					'color'              => self::GREEN,
					'visibility_display' => 'logged_in',
					'typography'         => $this->type( self::SANS, '400', 16, 1.6 ),
					'margin_top'         => '0',
				)
			);

			// Right: the dark details card.
			$card = $this->col(
				$group,
				38.5,
				array(
					'node_label'        => 'Contact details card',
					'size_medium'       => '100',
					'size_responsive'   => '100',
					'bg_type'           => 'color',
					'bg_color'          => self::INK,
					'text_color'        => 'rgba(255,255,255,0.8)',
					'link_color'        => self::WHITE,
					'hover_color'       => self::GOLD,
					'heading_color'     => self::WHITE,
					'border'            => $this->card_border( '', 0 ),
					'padding_top'       => '36',
					'padding_bottom'    => '36',
					'padding_left'      => '36',
					'padding_right'     => '36',
					'padding_top_responsive'    => '24',
					'padding_bottom_responsive' => '24',
					'padding_left_responsive'   => '24',
					'padding_right_responsive'  => '24',
				)
			);
			$this->module(
				$card,
				'heading',
				'Card title',
				array(
					'heading'       => 'The Fig Leaf Agency',
					'tag'           => 'h3',
					'color'         => self::WHITE,
					'typography'    => $this->type( self::SERIF, '700', 23, 1.15 ),
					'margin_bottom' => '14',
				)
			);

			$dim = 'rgba(255,255,255,0.6)';
			$this->detail(
				$card,
				'Office',
				'fas fa-map-marker-alt',
				array(
					array( 'html' => '<p>' . self::STREET . '<br>' . self::TOWN . '</p>' ),
					array( 'html' => '<p><a href="' . esc_url( self::DIRECTIONS ) . '" target="_blank" rel="noopener">Get directions</a></p>', 'size' => 15.2, 'weight' => '700', 'gap' => 6 ),
				),
				true
			);
			$this->detail(
				$card,
				'Phone',
				'fas fa-phone-alt',
				array(
					array( 'html' => '<p><a href="tel:' . self::PHONE_TEL . '">' . self::PHONE . '</a></p>', 'size' => 20.8, 'weight' => '700' ),
					array( 'html' => '<p>Fax ' . self::FAX . '</p>', 'size' => 14.4, 'color' => $dim, 'gap' => 4 ),
				)
			);
			$this->detail(
				$card,
				'Email',
				'far fa-envelope',
				array(
					array( 'html' => '<p><a href="mailto:' . self::EMAIL . '">' . self::EMAIL . '</a></p>', 'weight' => '700' ),
				)
			);
			$this->detail(
				$card,
				'Office hours',
				'far fa-clock',
				array(
					array( 'html' => '<p><strong>Monday to Friday</strong><br>9 AM to 5 PM</p>' ),
					array( 'html' => '<p><strong>Saturday and Sunday</strong><br>Closed</p>', 'gap' => 10 ),
					array( 'html' => '<p>Eastern time</p>', 'size' => 14.4, 'color' => $dim, 'gap' => 8 ),
				)
			);

			/* ---- 3. Find the office: map ----------------------------------- */

			$row = $this->row(
				'Contact: map',
				$sides + array(
					'id'                        => 'map',
					'bg_type'                   => 'color',
					'bg_color'                  => self::WHITE,
					'padding_top'               => '80',
					'padding_bottom'            => '96',
					'padding_top_medium'        => '56',
					'padding_bottom_medium'     => '64',
					'padding_top_responsive'    => '48',
					'padding_bottom_responsive' => '48',
				)
			);
			$col = $this->col( $this->group( $row ), 100, array() );
			$this->section_title( $col, 'Find the office' );
			$this->module(
				$col,
				'html',
				'Google map (no API key needed)',
				array(
					'html' => '<iframe src="' . esc_url( self::MAP_EMBED ) . '" title="Map of The Fig Leaf Agency, 1338 State Route 36, Hazlet, NJ" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen style="display:block;width:100%;aspect-ratio:21/9;min-height:360px;border:0;border-radius:28px;background:#e7ebe8;box-shadow:0 30px 70px -34px rgba(15,36,24,.45),0 0 0 1px rgba(15,36,24,.06)"></iframe>',
					'margin_bottom' => '16',
				)
			);
			$this->module(
				$col,
				'rich-text',
				'Directions line',
				array(
					'text'       => '<p>' . self::STREET . ', ' . self::TOWN . ' · <a href="' . esc_url( self::DIRECTIONS ) . '" target="_blank" rel="noopener"><strong>Get directions</strong></a></p>',
					'color'      => self::INK,
					'typography' => $this->type( self::SANS, '400', 15.7, 1.6 ),
				)
			);

			return $this->nodes;
		}

		/**
		 * One line of the details card: a gold icon in a circle beside a gold
		 * label and the text. Box (row) > Icon + Box (column) > Heading + Text.
		 *
		 * @param string $parent Column ID.
		 * @param string $label  Label.
		 * @param string $icon   Font Awesome class.
		 * @param array  $parts  Text Editor modules: html, and optional size, weight, color, gap.
		 * @param bool   $first  First item (no top rule).
		 */
		private function detail( $parent, $label, $icon, array $parts, $first = false ) {
			$item = $this->module(
				$parent,
				'box',
				'Details: ' . $label,
				array(
					'layout'         => 'flex',
					'flex_direction' => 'row',
					'gap'            => '14',
					'padding_top'    => $first ? '4' : '18',
					'padding_bottom' => '18',
					'border'         => array(
						'style'  => $first ? '' : 'solid',
						'color'  => $first ? '' : 'rgba(255,255,255,0.12)',
						'width'  => array( 'top' => $first ? '' : '1', 'right' => '0', 'bottom' => '0', 'left' => '0' ),
						'radius' => array( 'top_left' => '', 'top_right' => '', 'bottom_left' => '', 'bottom_right' => '' ),
						'shadow' => array( 'color' => '', 'horizontal' => '', 'vertical' => '', 'blur' => '', 'spread' => '' ),
					),
				)
			);
			$this->module(
				$item,
				'icon',
				$label . ' icon',
				array(
					'icon'     => $icon,
					'size'     => '18',
					'color'    => self::GOLD,
					'bg_color' => 'rgba(232,194,126,0.14)',
				)
			);
			$text = $this->module(
				$item,
				'box',
				$label . ' text',
				array(
					'layout'         => 'flex',
					'flex_direction' => 'column',
					'gap'            => '4',
				)
			);
			$this->module(
				$text,
				'heading',
				$label . ' label',
				array(
					'heading'    => $label,
					'tag'        => 'h4',
					'color'      => self::GOLD,
					'typography' => $this->type( self::SERIF, '700', 12, 1.6, 1.4, 'uppercase' ),
				)
			);
			foreach ( $parts as $i => $part ) {
				$size = isset( $part['size'] ) ? $part['size'] : 16.8;
				$this->module(
					$text,
					'rich-text',
					$label . ' text ' . ( $i + 1 ),
					array(
						'text'       => $part['html'],
						'color'      => isset( $part['color'] ) ? $part['color'] : self::WHITE,
						'typography' => $this->type( self::SANS, isset( $part['weight'] ) ? $part['weight'] : '400', $size, 1.5 ),
						'margin_top' => isset( $part['gap'] ) ? (string) $part['gap'] : '0',
					)
				);
			}
		}

		/**
		 * A section heading in the approved green serif.
		 *
		 * @param string $parent Column ID.
		 * @param string $text   Heading.
		 */
		private function section_title( $parent, $text ) {
			$this->module(
				$parent,
				'heading',
				'Section title',
				array(
					'heading'               => $text,
					'tag'                   => 'h2',
					'color'                 => self::GREEN,
					'typography'            => $this->type( self::SERIF, '700', 45, 1.05, -1.1 ),
					'typography_medium'     => $this->type( null, null, 38 ),
					'typography_responsive' => $this->type( null, null, 32 ),
					'margin_bottom'         => '36',
					'margin_bottom_responsive' => '24',
				)
			);
		}

		/**
		 * The gold pill button.
		 *
		 * @param string $text Text.
		 * @param string $link Link.
		 * @param string $icon Font Awesome class.
		 * @return array
		 */
		private function pill( $text, $link, $icon ) {
			return array(
				'text'             => $text,
				'link'             => $link,
				'icon'             => $icon,
				'icon_position'    => 'before',
				'style'            => 'flat',
				'bg_color'         => self::GOLD,
				'bg_hover_color'   => self::WHITE,
				'text_color'       => self::INK,
				'text_hover_color' => self::INK,
				'typography'       => $this->type( self::SERIF, '700', 16, 1.2 ),
				'border'           => $this->card_border( '', 0, 999 ),
				'padding_top'      => '16',
				'padding_bottom'   => '16',
				'padding_left'     => '28',
				'padding_right'    => '28',
			);
		}

		/* ================================================================== */
		/* Node helpers                                                       */
		/* ================================================================== */

		/**
		 * Typography value. Pass null to leave a part at its default.
		 *
		 * @return array
		 */
		private function type( $family, $weight, $size = null, $line = null, $spacing = null, $transform = null ) {
			$t = array();
			if ( $family ) {
				$t['font_family'] = $family;
			}
			if ( $weight ) {
				$t['font_weight'] = $weight;
			}
			if ( null !== $size ) {
				$t['font_size'] = array( 'length' => (string) $size, 'unit' => 'px' );
			}
			if ( null !== $line ) {
				$t['line_height'] = array( 'length' => (string) $line, 'unit' => '' );
			}
			if ( null !== $spacing ) {
				$t['letter_spacing'] = array( 'length' => (string) $spacing, 'unit' => 'px' );
			}
			if ( $transform ) {
				$t['text_transform'] = $transform;
			}
			return $t;
		}

		/**
		 * Border with rounded corners (28 px, as the approved cards).
		 *
		 * @return array
		 */
		private function card_border( $color, $width, $radius = 28 ) {
			$w = $width ? (string) $width : '';
			return array(
				'style'  => $width ? 'solid' : '',
				'color'  => $color,
				'width'  => array( 'top' => $w, 'right' => $w, 'bottom' => $w, 'left' => $w ),
				'radius' => array( 'top_left' => (string) $radius, 'top_right' => (string) $radius, 'bottom_left' => (string) $radius, 'bottom_right' => (string) $radius ),
				'shadow' => array( 'color' => '', 'horizontal' => '', 'vertical' => '', 'blur' => '', 'spread' => '' ),
			);
		}

		private function row( $label, array $settings ) {
			$settings += array(
				'width'         => 'full',
				'content_width' => 'fixed',
				'node_label'    => $label,
			);
			return $this->add( 'row', null, $this->settings( 'row', '', $settings ) );
		}

		private function group( $row ) {
			return $this->add( 'column-group', $row, '' );
		}

		private function col( $group, $size, array $settings ) {
			$settings['size'] = (string) $size;
			return $this->add( 'column', $group, $this->settings( 'column', '', $settings ) );
		}

		private function module( $parent, $type, $label, array $settings ) {
			$settings['node_label'] = $label;
			// Stock modules get Beaver Builder's global module margin; the
			// approved spacing is set per module, so start from zero.
			$settings += array(
				'margin_top'    => '0',
				'margin_right'  => '0',
				'margin_bottom' => '0',
				'margin_left'   => '0',
			);
			$obj                    = $this->settings( 'module', $type, $settings );
			$obj->type              = $type;
			return $this->add( 'module', $parent, $obj );
		}

		/**
		 * Merge over Beaver Builder's own defaults for this type.
		 */
		private function settings( $kind, $type, array $values ) {
			$defaults = null;
			if ( 'row' === $kind ) {
				$defaults = FLBuilderModel::get_row_defaults();
			} elseif ( 'column' === $kind ) {
				$defaults = FLBuilderModel::get_col_defaults();
			} elseif ( isset( FLBuilderModel::$modules[ $type ] ) ) {
				$defaults = FLBuilderModel::get_module_defaults( $type );
			} else {
				$this->log[] = 'Warning: the "' . $type . '" module is not installed; its settings may be incomplete.';
			}
			$obj   = is_object( $defaults ) ? clone $defaults : new stdClass();
			$known = get_object_vars( $obj );
			foreach ( $values as $key => $value ) {
				if ( $known && ! array_key_exists( $key, $known ) && 'size' !== $key ) {
					$this->log[] = 'Note: ' . $kind . ( $type ? ' "' . $type . '"' : '' ) . ' setting "' . $key . '" is unknown to this Beaver Builder version.';
				}
				$obj->$key = $value;
			}
			return $obj;
		}

		private function add( $type, $parent, $settings ) {
			$id  = FLBuilderModel::generate_node_id();
			$key = null === $parent ? '__root' : $parent;
			$this->pos[ $key ] = isset( $this->pos[ $key ] ) ? $this->pos[ $key ] + 1 : 0;

			$node           = new stdClass();
			$node->node     = $id;
			$node->type     = $type;
			$node->parent   = $parent;
			$node->position = $this->pos[ $key ];
			$node->settings = $settings;
			if ( 'module' === $type ) {
				$node->global = false;
			}
			$this->nodes[ $id ] = $node;
			return $id;
		}

		/**
		 * A plain copy for the page content (search, and if Beaver Builder is
		 * ever turned off). Beaver Builder replaces it on the first publish.
		 */
		private function plain_copy() {
			return '<h1>Talk to a real person, right here in Hazlet.</h1>'
				. '<p>Call us, stop by the office on Route 36, or send a message below. An agent will get back to you, usually the same business day.</p>'
				. '<h2>Get in touch</h2><p>' . self::STREET . ', ' . self::TOWN . '<br>Phone ' . self::PHONE . ' · Fax ' . self::FAX . '<br>' . self::EMAIL . '</p>'
				. '<p>Monday to Friday, 9 AM to 5 PM. Saturday and Sunday, closed.</p>';
		}

		/* ================================================================== */
		/* Office photo                                                       */
		/* ================================================================== */

		/**
		 * The office photo from the Media Library, or added from the copy
		 * next to this file.
		 *
		 * @return array|null id, url
		 */
		private function office_photo() {
			global $wpdb;
			$id = (int) $wpdb->get_var(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE '%old-building-figleaf%' ORDER BY post_id DESC LIMIT 1"
			);
			if ( $id && wp_get_attachment_url( $id ) ) {
				$this->log[] = 'Using the office photo already in the Media Library (ID ' . $id . ').';
				return array( 'id' => $id, 'url' => wp_get_attachment_image_url( $id, 'large' ) );
			}

			$file = __DIR__ . '/old-building-figleaf.jpg';
			if ( ! file_exists( $file ) ) {
				$this->log[] = 'The office photo was not found. The Photo module is left empty: pick the photo in Beaver Builder.';
				return null;
			}
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$tmp = wp_tempnam( 'old-building-figleaf.jpg' );
			copy( $file, $tmp );
			$id = media_handle_sideload(
				array( 'name' => 'old-building-figleaf.jpg', 'tmp_name' => $tmp ),
				0,
				'The Fig Leaf Agency office on State Route 36 in Hazlet'
			);
			if ( is_wp_error( $id ) ) {
				$this->log[] = 'Could not add the office photo: ' . $id->get_error_message() . ' The Photo module is left empty.';
				return null;
			}
			update_post_meta( $id, '_wp_attachment_image_alt', 'The Fig Leaf Agency office on State Route 36 in Hazlet' );
			$this->log[] = 'Added the office photo to the Media Library (ID ' . $id . ').';
			return array( 'id' => $id, 'url' => wp_get_attachment_image_url( $id, 'large' ) );
		}

		/* ================================================================== */
		/* Admin screen (Tools > Fig Leaf Contact Page)                       */
		/* ================================================================== */

		public static function admin_menu() {
			add_management_page( 'Fig Leaf Contact Page', 'Fig Leaf Contact Page', 'manage_options', 'flcp', array( __CLASS__, 'screen' ) );
		}

		public static function handle() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Not allowed.' );
			}
			check_admin_referer( 'flcp' );
			$job = new self();
			if ( isset( $_POST['flcp_restore'] ) ) {
				$job->restore();
			} else {
				$job->run( ! empty( $_POST['flcp_publish'] ), ! empty( $_POST['flcp_replace'] ) );
			}
			set_transient( 'flcp_log_' . get_current_user_id(), $job->log, 300 );
			wp_safe_redirect( admin_url( 'tools.php?page=flcp&done=1' ) );
			exit;
		}

		public static function screen() {
			$page   = get_page_by_path( self::SLUG, OBJECT, 'page' );
			$log    = get_transient( 'flcp_log_' . get_current_user_id() );
			$backup = $page && get_post_meta( $page->ID, self::BACKUP, true );
			delete_transient( 'flcp_log_' . get_current_user_id() );
			?>
			<div class="wrap">
				<h1>Fig Leaf Contact Page</h1>
				<p>Builds the Contact page from the approved design with stock Beaver Builder modules only. Run it once, check the page, then deactivate and delete this plugin. The page stays.</p>
				<?php if ( $log ) : ?>
					<div class="notice notice-info"><ul style="list-style:disc;margin-left:20px">
						<?php foreach ( (array) $log as $line ) : ?>
							<li><?php echo esc_html( $line ); ?></li>
						<?php endforeach; ?>
					</ul></div>
				<?php endif; ?>
				<p><strong>Now:</strong>
					<?php
					if ( $page ) {
						printf(
							'a page at /%s/ exists: "%s" (%s). <a href="%s">View</a> · <a href="%s">Edit in Beaver Builder</a>',
							esc_html( self::SLUG ),
							esc_html( $page->post_title ),
							esc_html( $page->post_status ),
							esc_url( get_permalink( $page ) ),
							esc_url( add_query_arg( 'fl_builder', '', get_permalink( $page ) ) )
						);
					} else {
						echo 'there is no Contact page yet.';
					}
					?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'flcp' ); ?>
					<input type="hidden" name="action" value="flcp">
					<p><label><input type="checkbox" name="flcp_publish" value="1"> Publish it (otherwise it is saved as a Draft you can preview)</label></p>
					<?php if ( $page ) : ?>
						<p><label><input type="checkbox" name="flcp_replace" value="1"> Rebuild the existing Contact page (its current layout is kept and can be restored)</label></p>
					<?php endif; ?>
					<p><button class="button button-primary">Create the Contact page</button>
					<?php if ( $backup ) : ?>
						<button class="button" name="flcp_restore" value="1">Restore the previous layout</button>
					<?php endif; ?></p>
				</form>
			</div>
			<?php
		}
	}

endif;

/* ---- Entry points ------------------------------------------------------ */

if ( ! function_exists( 'flcp_is_eval_file' ) ) {
	/**
	 * True only when this file is run with "wp eval-file", not when WordPress
	 * loads or activates it as a plugin.
	 *
	 * @return bool
	 */
	function flcp_is_eval_file() {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! did_action( 'init' ) ) {
			return false;
		}
		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) as $frame ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			if ( isset( $frame['class'] ) && false !== stripos( $frame['class'], 'EvalFile' ) ) {
				return true;
			}
		}
		return false;
	}
}

if ( flcp_is_eval_file() ) {
	// Loaded after WordPress started: "wp eval-file figleaf-contact-page.php [publish] [replace] [restore]".
	$flcp_args = isset( $args ) && is_array( $args ) ? array_map( 'strtolower', $args ) : array();
	$flcp_job  = new FLCP_Contact_Page();
	if ( in_array( 'restore', $flcp_args, true ) ) {
		$flcp_job->restore();
	} else {
		$flcp_job->run( in_array( 'publish', $flcp_args, true ), in_array( 'replace', $flcp_args, true ) );
	}
	foreach ( $flcp_job->log as $flcp_line ) {
		if ( class_exists( 'WP_CLI' ) ) {
			WP_CLI::log( $flcp_line );
		} else {
			echo esc_html( $flcp_line ) . "\n";
		}
	}
} elseif ( ! did_action( 'init' ) && ! has_action( 'admin_post_flcp' ) ) {
	// Loaded as a plugin.
	add_action( 'admin_menu', array( 'FLCP_Contact_Page', 'admin_menu' ) );
	add_action( 'admin_post_flcp', array( 'FLCP_Contact_Page', 'handle' ) );
}
