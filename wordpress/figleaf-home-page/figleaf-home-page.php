<?php
/**
 * Plugin Name: Fig Leaf Home Page (one-time setup)
 * Description: Rebuilds the homepage from the approved design, using only stock Beaver Builder rows, columns and modules. Run it once from Tools > Fig Leaf Home Page, then delete this plugin. The page stays.
 * Version:     1.1.0
 * Requires PHP: 7.4
 * Author:      Fig Leaf
 *
 * Two ways to run it:
 *
 *   1. In WordPress: Plugins > Add New > Upload Plugin, activate, then
 *      Tools > Fig Leaf Home Page > Build the homepage.
 *   2. With WP-CLI (SSH):  wp eval-file figleaf-home-page.php
 *      Add "publish" to publish it, "replace" to rebuild the existing
 *      homepage, or "restore" to put back what was there before:
 *      wp eval-file figleaf-home-page.php publish replace
 *
 * What it builds (all stock modules: Heading, Text Editor, Button, Photo,
 * Icon, Number Counter and Box; no shortcodes, no CSS classes, no custom
 * code, nothing from the Fig Leaf Site plugin or the child theme):
 *   1. Hero: "We cover your car, home, business and boat", quote button,
 *      call link, and four photo tiles (auto, home, business, boat).
 *   2. Stats card (Number Counters) and "Every policy you need" with four
 *      coverage lines (auto, home, boat, umbrella).
 *   3. "Bundle your home and car" card.
 *   4. About: the two photos and "A better way to buy insurance".
 *   5. "Beyond home and auto": four photo cards.
 *   6. Reviews: score, video card and two Google review cards.
 *   7. "We shop the carriers": the 24 carrier logos in a 6 x 4 grid.
 *
 * @package FigLeafHomePage
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'FLHP_Home_Page' ) ) :

	/**
	 * Builds the homepage.
	 */
	class FLHP_Home_Page {

		const MARK   = '_flhp_made_by';
		const BACKUP = '_flhp_backup';
		const SLUG   = 'home';

		/* ---- Office details and links, typed once here ------------------ */

		const PHONE     = '(908) 862-3447';
		const PHONE_TEL = '+19088623447';
		const QUOTE_URL = '/crq-form/';

		// These had no real address on the approved site yet. Change any of
		// them here before running, or edit the link in Beaver Builder later.
		const PERSONAL_URL      = '/auto-insurance/';
		const BUSINESS_URL      = '/commercial-auto-insurance/';
		const COURSE_URL        = '';   // Empty: "Start the course" shows as plain text.
		const REVIEWS_URL       = '/about/testimonials/#reviews';
		const REVIEW_GOOGLE_URL = '/about/testimonials/#reviews';
		const VIDEO_URL         = 'https://youtu.be/tWZyvQFi9bw';

		// Where images missing from the Media Library are fetched from
		// (read only). Bundled photos in images/ are used first.
		const IMAGE_SOURCE = 'https://figleafagency.com/wp-content/uploads/';

		/* ---- The approved colours and fonts ------------------------------ */

		const INK   = '#070d0f';
		const GOLD  = '#e8c27e';
		const GREEN = '#17402b';
		const LINE  = '#a9c7b4';
		const WHITE = '#ffffff';
		const SERIF = 'Gelasio';
		const SANS  = 'Lato';
		const LABEL = 'Montserrat';

		/** @var string[] Messages for the log. */
		public $log = array();

		/** @var array<string,int> Next position per parent node. */
		private $pos = array();

		/** @var array Node list being built. */
		private $nodes = array();

		/** @var array<string,array|null> Images found, by file name. */
		private $images = array();

		/** @var string[] Images that could not be found or added. */
		private $missing = array();

		/** @var bool False after the first failed download, so a blocked host costs one timeout, not 26. */
		private $remote_ok = true;

		/* ================================================================== */
		/* Which page                                                         */
		/* ================================================================== */

		/**
		 * The page WordPress shows as the homepage, or the page at /home/.
		 *
		 * @return WP_Post|null
		 */
		public static function target() {
			if ( 'page' === get_option( 'show_on_front' ) ) {
				$front = (int) get_option( 'page_on_front' );
				$post  = $front ? get_post( $front ) : null;
				if ( $post && 'page' === $post->post_type && 'trash' !== $post->post_status ) {
					return $post;
				}
			}
			$page = get_page_by_path( self::SLUG, OBJECT, 'page' );
			return $page ? $page : null;
		}

		/* ================================================================== */
		/* Run                                                                */
		/* ================================================================== */

		/**
		 * Create or rebuild the homepage.
		 *
		 * @param bool $publish Publish (true) or keep as Draft / current status.
		 * @param bool $replace Rebuild the existing homepage.
		 * @param bool   $front   Make it the site's homepage (Settings > Reading).
		 * @param string $look    "styled" (approved look, styled by the Fig Leaf
		 *                        child theme) or "plain" (stock look, no theme).
		 * @return int|false Page ID.
		 */
		public function run( $publish, $replace, $front = false, $look = 'styled' ) {
			if ( ! class_exists( 'FLBuilderModel' ) ) {
				$this->log[] = 'Beaver Builder is not active. Nothing was changed.';
				return false;
			}

			$existing = self::target();
			if ( $existing && ! $replace ) {
				$this->log[] = sprintf(
					'The homepage already exists ("%s", ID %d, %s). Nothing was changed. Tick "Rebuild the existing homepage" to replace its layout; the old one is kept and can be restored.',
					$existing->post_title,
					$existing->ID,
					$existing->post_status
				);
				return false;
			}

			$data = 'plain' === $look ? $this->layout() : $this->layout_styled();
			if ( ! $data ) {
				return false;
			}
			$this->log[] = 'plain' === $look
				? 'Built the plain look (stock Beaver Builder styling; no theme needed).'
				: 'Built the approved look. It is styled by the Fig Leaf child theme (2.0.4 or later); with the theme off, the same modules show in a plain style.';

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
					$this->log[] = 'Kept a copy of the homepage\'s old layout (use Restore to put it back).';
				} else {
					$this->log[] = 'A copy of the original layout was already kept from an earlier run; it is unchanged.';
				}
				wp_update_post(
					array(
						'ID'           => $id,
						'post_content' => $this->plain_copy(),
						'post_status'  => $publish ? 'publish' : $existing->post_status,
					)
				);
				$this->log[] = 'Rebuilt the homepage "' . $existing->post_title . '" (ID ' . $id . ').';
			} else {
				$id = wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_title'   => 'Home',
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
				$this->log[] = 'Created the page "Home" (ID ' . $id . ') as ' . ( $publish ? 'Published' : 'Draft' ) . '.';
			}

			// Full-width template where the theme has one (Beaver Builder
			// Theme and most themes ignore this if they don't).
			update_post_meta( $id, '_fl_builder_enabled', true );
			FLBuilderModel::update_layout_data( $data, 'published', $id );
			FLBuilderModel::update_layout_data( $data, 'draft', $id );
			if ( method_exists( 'FLBuilderModel', 'delete_all_asset_cache' ) ) {
				FLBuilderModel::delete_all_asset_cache( $id );
			}

			if ( $front && 'publish' === get_post_status( $id ) ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $id );
				$this->log[] = 'Set it as the site\'s homepage (Settings > Reading).';
			} elseif ( $front ) {
				$this->log[] = 'Not set as the homepage, because it is still a Draft. Tick "Publish it" too.';
			}

			$title = 'The Fig Leaf Agency | Independent Insurance Agency in Hazlet, NJ';
			$desc  = 'Car, home, business and boat insurance from an independent agency in Hazlet, NJ. We compare dozens of carriers and walk you through every line. Call (908) 862-3447.';
			if ( ! get_post_meta( $id, '_yoast_wpseo_title', true ) ) {
				update_post_meta( $id, '_yoast_wpseo_title', $title );
				update_post_meta( $id, '_yoast_wpseo_metadesc', $desc );
			}
			if ( ! get_post_meta( $id, 'rank_math_title', true ) ) {
				update_post_meta( $id, 'rank_math_title', $title );
				update_post_meta( $id, 'rank_math_description', $desc );
			}

			$this->log[] = sprintf( '%d rows, columns and modules written. Open it: %s', count( $data ), get_permalink( $id ) );
			return $id;
		}

		/**
		 * Put back the layout that was there before "replace".
		 *
		 * @return bool
		 */
		public function restore() {
			$page   = self::target();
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
			$this->log[] = 'Restored the homepage\'s previous layout.';
			return true;
		}

		/* ================================================================== */
		/* The layout                                                         */
		/* ================================================================== */

		/**
		 * Side padding used by every row (same as the native header, footer
		 * and Contact page).
		 *
		 * @return array
		 */
		private function sides() {
			return array(
				'padding_left'             => '64',
				'padding_right'            => '64',
				'padding_left_large'       => '55',
				'padding_right_large'      => '55',
				'padding_left_medium'      => '45',
				'padding_right_medium'     => '45',
				'padding_left_responsive'  => '20',
				'padding_right_responsive' => '20',
			);
		}

		/**
		 * Top and bottom padding of a section (112 px on the approved page).
		 *
		 * @param int $top    Top.
		 * @param int $bottom Bottom.
		 * @return array
		 */
		private function vpad( $top = 112, $bottom = 112 ) {
			$m = function ( $v ) {
				return (string) (int) round( $v * 0.64 );
			};
			$r = function ( $v ) {
				return (string) (int) round( $v * 0.5 );
			};
			return array(
				'padding_top'               => (string) $top,
				'padding_bottom'            => (string) $bottom,
				'padding_top_medium'        => $m( $top ),
				'padding_bottom_medium'     => $m( $bottom ),
				'padding_top_responsive'    => $r( $top ),
				'padding_bottom_responsive' => $r( $bottom ),
			);
		}

		/**
		 * Build the node list.
		 *
		 * @return array
		 */
		private function layout() {
			$this->nodes = array();
			$this->pos   = array();

			$this->hero();
			$this->coverage();
			$this->bundle();
			$this->about();
			$this->services();
			$this->reviews();
			$this->carriers();

			if ( $this->missing ) {
				$this->log[] = 'Not in the Media Library, so these Photo modules are empty (upload the image, then pick it in Beaver Builder): ' . implode( ', ', $this->missing ) . '.';
			}
			return $this->nodes;
		}

		/* ================================================================== */
		/* The approved look (styled by the child theme)                      */
		/* ================================================================== */

		/** @var array|null The approved layout, from layout-styled.json. */
		private $spec = null;

		/**
		 * The approved homepage, made of the same stock modules as the
		 * approved build, each carrying the approved design's class names
		 * (Advanced > Class) so the Fig Leaf child theme styles them. The
		 * hero is an HTML module with the approved hero's markup; the child
		 * theme's hero.css and hero.js make it move.
		 *
		 * @return array|false
		 */
		private function layout_styled() {
			$file = __DIR__ . '/layout-styled.json';
			$spec = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions
			if ( ! is_array( $spec ) || empty( $spec['rows'] ) ) {
				$this->log[] = 'layout-styled.json is missing or damaged. Nothing was changed.';
				return false;
			}
			$this->spec  = $spec;
			$this->nodes = array();
			$this->pos   = array();

			// 1. Hero.
			$row = $this->add(
				'row',
				null,
				$this->settings(
					'row',
					'',
					array(
						'width'         => 'full',
						'content_width' => 'full',
						'class'         => 'fls-hero-row',
						'node_label'    => 'Home 1: hero (edit the words in the HTML module)',
					)
				)
			);
			$col = $this->col( $this->group( $row ), 100, array() );
			$this->module(
				$col,
				'html',
				'Hero: words, links and photos',
				array( 'html' => $this->hero_html( $spec['hero'] ) )
			);

			// 2 to 7. The sections, as in the approved build.
			foreach ( $spec['rows'] as $n => $r ) {
				$settings = $this->resolve( isset( $r['settings'] ) ? $r['settings'] : array() );
				$settings['node_label'] = 'Home ' . ( $n + 2 ) . ': ' . ( isset( $r['label'] ) ? $r['label'] : '' );
				$row = $this->add( 'row', null, $this->settings( 'row', '', $settings ) );
				foreach ( isset( $r['groups'] ) ? $r['groups'] : array() as $columns ) {
					$group = $this->group( $row );
					$size  = count( $columns ) ? floor( 10000 / count( $columns ) ) / 100 : 100;
					foreach ( $columns as $c ) {
						$cs = $this->resolve( isset( $c['settings'] ) ? $c['settings'] : array() );
						$id = $this->col( $group, isset( $c['size'] ) ? (float) $c['size'] : $size, $cs );
						foreach ( isset( $c['modules'] ) ? $c['modules'] : array() as $m ) {
							$ms    = $this->resolve( isset( $m['settings'] ) ? $m['settings'] : array() );
							$label = isset( $m['label'] ) ? $m['label'] : ( isset( $ms['heading'] ) ? $ms['heading'] : ( isset( $ms['class'] ) ? $ms['class'] : $m['type'] ) );
							$this->module( $id, $m['type'], wp_strip_all_tags( (string) $label ), $ms );
						}
					}
				}
			}

			if ( $this->missing ) {
				$this->log[] = 'Not in the Media Library, so these Photo modules are empty (upload the image, then pick it in Beaver Builder): ' . implode( ', ', $this->missing ) . '.';
			}
			return $this->nodes;
		}

		/**
		 * Resolve {{image:key}}, {{image_url:key}}, {{url:/path/}} and
		 * {{asset:path}} (a file in the Fig Leaf child theme).
		 *
		 * @param mixed $v Value.
		 * @return mixed
		 */
		private function resolve( $v ) {
			if ( is_array( $v ) ) {
				return array_map( array( $this, 'resolve' ), $v );
			}
			if ( ! is_string( $v ) || false === strpos( $v, '{{' ) ) {
				return $v;
			}
			if ( preg_match( '/^\{\{(image|image_url):([a-z0-9_-]+)\}\}$/i', $v, $m ) ) {
				$img = $this->spec_image( $m[2] );
				if ( ! $img ) {
					return '';
				}
				return 'image' === $m[1] ? (string) $img['id'] : $img['url'];
			}
			$v = preg_replace_callback(
				'/\{\{asset:([^}]*)\}\}/',
				function ( $m ) {
					return get_theme_root_uri() . '/figleaf-bb-child/' . ltrim( $m[1], '/' );
				},
				$v
			);
			return preg_replace_callback(
				'/\{\{url:([^}]*)\}\}/',
				function ( $m ) {
					return esc_url( home_url( $m[1] ) );
				},
				$v
			);
		}

		/**
		 * An image by its key in layout-styled.json.
		 *
		 * @param string $key Key.
		 * @return array|null id, url
		 */
		private function spec_image( $key ) {
			if ( empty( $this->spec['images'][ $key ]['file'] ) ) {
				return null;
			}
			$i = $this->spec['images'][ $key ];
			return $this->image( $i['file'], isset( $i['alt'] ) ? $i['alt'] : '' );
		}

		/**
		 * The approved hero's markup, with this site's photos and links.
		 *
		 * @param array $h Hero settings.
		 * @return string
		 */
		private function hero_html( array $h ) {
			$links = array(
				'car'      => self::QUOTE_URL,
				'home'     => self::QUOTE_URL,
				'business' => self::BUSINESS_URL,
				'boat'     => self::QUOTE_URL,
			);
			$items  = isset( $h['items'] ) ? $h['items'] : array();
			$prefix = isset( $h['prefix'] ) ? $h['prefix'] : 'your';
			$spoken = array();
			foreach ( $items as $it ) {
				$spoken[] = $prefix . ' ' . rtrim( $it['word'], '.' );
			}
			$last     = array_pop( $spoken );
			$sentence = ( $spoken ? implode( ', ', $spoken ) . ' and ' : '' ) . $last . '.';

			$o  = '<section class="hero hero--scene hero--stack" aria-labelledby="hero-title">' . "\n";
			$o .= '<div class="hero__content">' . "\n";
			$o .= '<h1 class="hero__title" id="hero-title"><span class="hero__eyebrow">' . esc_html( $h['lead'] ) . '</span> ';
			$o .= '<span class="scene-line" aria-hidden="true">';
			foreach ( $items as $i => $it ) {
				$o .= '<span class="scene-word' . ( 0 === $i ? ' is-active' : '' ) . '" data-scene="' . esc_attr( $it['key'] ) . '">' . esc_html( $prefix ) . ' <em>' . esc_html( $it['word'] ) . '</em></span>';
			}
			$o .= '</span><span class="visually-hidden">' . esc_html( $sentence ) . '</span></h1>' . "\n";
			$o .= '<span class="hero__rule" aria-hidden="true"></span>' . "\n";
			$o .= '<p class="hero__subhead">' . esc_html( $h['subhead'] ) . '</p>' . "\n";
			$o .= '<div class="hero__actions"><a class="hero__cta" href="' . esc_url( home_url( self::QUOTE_URL ) ) . '">Start My New Quote</a> ';
			$o .= '<a class="hero__call" href="tel:' . self::PHONE_TEL . '">Call ' . self::PHONE . '</a></div>' . "\n";
			$o .= '</div>' . "\n";
			$o .= '<div class="scene hx hx--panels" data-hx data-count="' . count( $items ) . '" data-auto="1" data-auto-ms="3600" data-resume-ms="2500" role="group" aria-label="' . esc_attr( isset( $h['scene_label'] ) ? $h['scene_label'] : '' ) . '">' . "\n";
			foreach ( $items as $i => $it ) {
				$num  = sprintf( '%02d', $i + 1 );
				$img  = $this->spec_image( 'hero-' . $it['key'] );
				$link = isset( $links[ $it['key'] ] ) ? $links[ $it['key'] ] : '';
				$o   .= '<div class="hx__item' . ( 0 === $i ? ' is-active' : '' ) . '" data-scene="' . esc_attr( $it['key'] ) . '">';
				if ( $img ) {
					$o .= wp_get_attachment_image(
						$img['id'],
						'full',
						false,
						array(
							'class'    => 'hx__img',
							'decoding' => 'async',
							'loading'  => 0 === $i ? 'eager' : 'lazy',
							'sizes'    => '(max-width: 760px) 100vw, 50vw',
						)
					);
				}
				$o .= '<span class="hx__tag" aria-hidden="true"><span class="hx__num">' . $num . '</span><span class="hx__label">' . esc_html( $it['label'] ) . '</span></span>';
				$o .= '<button class="hx__hit" type="button" aria-pressed="' . ( 0 === $i ? 'true' : 'false' ) . '" aria-controls="hx-' . esc_attr( $it['key'] ) . '"><span class="visually-hidden">' . esc_html( $it['card_title'] ) . '</span></button>';
				$o .= '<div class="hx__body" id="hx-' . esc_attr( $it['key'] ) . '"><span class="hx__num" aria-hidden="true">' . $num . '</span>';
				$o .= '<p class="hx__title">' . esc_html( $it['card_title'] ) . '</p><p class="hx__text">' . esc_html( $it['card_text'] ) . '</p>';
				$o .= $link
					? '<a class="hx__link" href="' . esc_url( home_url( $link ) ) . '">' . esc_html( $it['link_text'] ) . ' <span aria-hidden="true">&rarr;</span></a>'
					: '<span class="hx__link fls-link-pending">' . esc_html( $it['link_text'] ) . ' <span aria-hidden="true">&rarr;</span></span>';
				$o .= '</div><span class="hx__bar" aria-hidden="true"></span></div>' . "\n";
			}
			$o .= '</div>' . "\n" . '</section>';
			return $o;
		}

		/* ---- 1. Hero ------------------------------------------------------ */

		private function hero() {
			$row   = $this->row(
				'Home 1: hero',
				$this->sides() + $this->dark() + $this->vpad( 72, 88 ) + array( 'id' => 'top' )
			);
			$group = $this->group( $row );
			$left  = $this->col(
				$group,
				44,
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
				'heading',
				'Eyebrow',
				array(
					'heading'               => 'We cover',
					'tag'                   => 'p',
					'color'                 => self::GOLD,
					'typography'            => $this->type( self::SANS, '900', 30, 1.1, 4.3, 'uppercase' ),
					'typography_responsive' => $this->type( null, null, 22, null, 3 ),
					'margin_bottom'         => '14',
				)
			);
			$g = function ( $word ) {
				return '<span style="color:' . self::GOLD . '">' . $word . '</span>';
			};
			$this->module(
				$left,
				'heading',
				'Headline (the gold words are spans)',
				array(
					'heading'               => 'your ' . $g( 'car' ) . ', ' . $g( 'home' ) . ', ' . $g( 'business' ) . ' and ' . $g( 'boat' ) . '.',
					'tag'                   => 'h1',
					'color'                 => self::WHITE,
					'typography'            => $this->type( self::SERIF, '600', 64, 1.05, -1.5 ),
					'typography_large'      => $this->type( null, null, 56 ),
					'typography_medium'     => $this->type( null, null, 52 ),
					'typography_responsive' => $this->type( null, null, 40, 1.08, -1 ),
					'margin_bottom'         => '24',
				)
			);
			$this->module(
				$left,
				'rich-text',
				'Subhead',
				array(
					'text'                  => '<p>Your car, your home, your business, your boat. We find the right coverage at the best value, then walk you through every line of it, so nothing stays hidden.</p>',
					'color'                 => self::WHITE,
					'typography'            => $this->type( self::SANS, '400', 21.6, 1.5 ),
					'typography_responsive' => $this->type( null, null, 18 ),
					'margin_bottom'         => '32',
				)
			);
			$actions = $this->module(
				$left,
				'box',
				'Quote button and call link',
				array(
					'layout'         => 'flex',
					'flex_direction' => 'row',
					'flex_wrap'      => 'wrap',
					'align_items'    => 'center',
					'gap'            => '28',
				)
			);
			$this->module( $actions, 'button', 'Start My New Quote', $this->pill( 'Start My New Quote', $this->url( self::QUOTE_URL ) ) );
			$this->module(
				$actions,
				'rich-text',
				'Call link',
				array(
					'text'       => '<p>or call <a href="tel:' . self::PHONE_TEL . '" style="text-decoration:underline;text-underline-offset:4px">' . self::PHONE . '</a></p>',
					'color'      => self::WHITE,
					'typography' => $this->type( self::SANS, '700', 16.8, 1.3 ),
				)
			);

			// Right: four photo tiles, two by two (nested columns).
			$right = $this->col(
				$group,
				56,
				array(
					'size_medium'        => '100',
					'size_responsive'    => '100',
					'padding_top_medium' => '40',
					'content_alignment'  => 'center',
				)
			);
			$tiles = array(
				array( 'car.jpg', 'Auto', 'Auto insurance', 'Liability, collision and comprehensive, compared across our carriers.', 'Start a car insurance quote', self::QUOTE_URL ),
				array( 'home.jpg', 'Home', 'Homeowners insurance', 'Your house, your belongings and your liability, explained line by line.', 'Start a home insurance quote', self::QUOTE_URL ),
				array( 'business.jpg', 'Business', 'Business insurance', 'Liability, property, commercial auto and workers comp for local businesses.', 'See business coverage', self::BUSINESS_URL ),
				array( 'boat.jpg', 'Boat', 'Boat insurance', 'Hull, liability and on-the-water coverage for weekends on the bay.', 'Ask about boat coverage', '/boat-insurance/' ),
			);
			foreach ( array_chunk( $tiles, 2 ) as $r => $pair ) {
				$inner = $this->group( $right );
				foreach ( $pair as $i => $t ) {
					$cell = $this->col(
						$inner,
						50,
						array(
							'size_responsive'  => '50',
							'padding_left'     => 0 === $i ? '0' : '10',
							'padding_right'    => 0 === $i ? '10' : '0',
							'padding_bottom'   => 0 === $r ? '20' : '0',
							'padding_left_responsive'  => 0 === $i ? '0' : '6',
							'padding_right_responsive' => 0 === $i ? '6' : '0',
							'padding_bottom_responsive' => '14',
						)
					);
					$this->photo(
						$cell,
						$t[0],
						$t[1] . ' photo',
						array(
							'crop'      => 'landscape',
							'link_type' => 'url',
							'link_url'  => $this->url( $t[5] ),
							'border'    => $this->card_border( '', 0, 22 ),
							'margin_bottom' => '14',
							'margin_bottom_responsive' => '8',
						)
					);
					$this->module(
						$cell,
						'heading',
						$t[1] . ' label',
						array(
							'heading'    => $t[2],
							'tag'        => 'h3',
							'color'      => self::WHITE,
							'typography' => $this->type( self::SERIF, '600', 21, 1.2 ),
							'typography_responsive' => $this->type( null, null, 16 ),
							'margin_bottom' => '6',
						)
					);
					$this->module(
						$cell,
						'rich-text',
						$t[1] . ' text and link',
						array(
							'text'       => '<p>' . $t[3] . '</p><p style="margin-top:8px">' . $this->link( $t[4] . ' →', $t[5], 'color:' . self::GOLD . ';font-weight:700' ) . '</p>',
							'color'      => 'rgba(255,255,255,0.78)',
							'typography' => $this->type( self::SANS, '400', 15, 1.5 ),
							// On phones the tiles sit two by two, photo and title only.
							'responsive_display' => 'desktop,large,medium',
						)
					);
				}
			}
		}

		/* ---- 2. Stats + "Every policy you need" -------------------------- */

		private function coverage() {
			$row = $this->row(
				'Home 2: stats and coverage',
				$this->sides() + $this->dark() + $this->vpad( 0, 112 ) + array( 'id' => 'coverage' )
			);

			// Stats card: one column with the gold border, three counters
			// side by side inside it.
			$card  = $this->col(
				$this->group( $row ),
				100,
				array(
					'node_label'             => 'Stats card',
					'border'                 => $this->card_border( self::GOLD, 1 ),
					'padding_top'            => '36',
					'padding_bottom'         => '36',
					'padding_left'           => '40',
					'padding_right'          => '40',
					'padding_left_responsive'  => '20',
					'padding_right_responsive' => '20',
					'margin_bottom'          => '96',
					'margin_bottom_responsive' => '56',
				)
			);
			$inner = $this->group( $card );
			$stats = array(
				array( '20', '+', 'Years serving New Jersey families and businesses' ),
				array( '1000', 's', 'Happy clients across personal and commercial lines' ),
				array( '5', '.0', '★★★★★  Five star rated across 140+ Google reviews' ),
			);
			foreach ( $stats as $i => $s ) {
				$c = $this->col(
					$inner,
					33.33,
					array(
						'size_responsive'        => '100',
						'padding_left'           => '20',
						'padding_right'          => '20',
						'padding_bottom_responsive' => 2 === $i ? '0' : '24',
						'border'                 => $i ? $this->side_border( 'left', 'rgba(232,194,126,0.35)' ) : $this->no_border(),
						'border_responsive'      => $this->no_border(),
					)
				);
				$this->counter( $c, $s[0], $s[1], $s[2] );
			}

			// Split heading.
			$this->split(
				$row,
				'Every policy you need',
				'<p>Coverage for the things that matter most, from your home and vehicle to your assets and financial future. See all ' . $this->link( 'Personal', self::PERSONAL_URL, 'color:' . self::GOLD ) . ' and ' . $this->link( 'Business', self::BUSINESS_URL, 'color:' . self::GOLD ) . ' insurance policies.</p>',
				true
			);

			// Four coverage lines, two by two.
			$lines = array(
				array( 'fas fa-car', 'Auto Insurance', 'Protect yourself, your passengers and your vehicle from accidents, damage and the unexpected.', '/auto-insurance/' ),
				array( 'fas fa-home', 'Home Insurance', 'Protect your home, belongings and property from damage, theft, accidents and liability.', '/homeowners-insurance/' ),
				array( 'fas fa-ship', 'Boat Insurance', 'Protect your boat, passengers and yourself with coverage for damage, accidents, liability and more.', '/boat-insurance/' ),
				array( 'fas fa-umbrella', 'Personal Umbrella', 'Protect your assets and future earnings with extra liability coverage when you need it most.', '/personal-umbrella-insurance/' ),
			);
			foreach ( array_chunk( $lines, 2 ) as $pair ) {
				$g = $this->group( $row );
				foreach ( $pair as $i => $l ) {
					$c = $this->col(
						$g,
						50,
						array(
							'size_responsive' => '100',
							'border'          => $this->side_border( 'top', 'rgba(255,255,255,0.16)' ),
							'padding_top'     => '36',
							'padding_bottom'  => '36',
							'padding_left'    => 0 === $i ? '0' : '28',
							'padding_right'   => 0 === $i ? '28' : '0',
							'padding_left_responsive'  => '0',
							'padding_right_responsive' => '0',
							'padding_top_responsive'   => '28',
							'padding_bottom_responsive' => '28',
							'margin_left'     => 0 === $i ? '0' : '14',
							'margin_right'    => 0 === $i ? '14' : '0',
							'margin_left_responsive'  => '0',
							'margin_right_responsive' => '0',
						)
					);
					$this->module(
						$c,
						'icon',
						$l[1] . ' icon',
						array(
							'icon'          => $l[0],
							'size'          => '34',
							'color'         => self::GOLD,
							'align'         => 'left',
							'margin_bottom' => '18',
						)
					);
					$this->module(
						$c,
						'heading',
						$l[1],
						array(
							'heading'    => $l[1],
							'tag'        => 'h3',
							'color'      => self::WHITE,
							'typography' => $this->type( self::SERIF, '500', 30.4, 1.15 ),
							'typography_responsive' => $this->type( null, null, 26 ),
							'margin_bottom' => '12',
						)
					);
					$this->module(
						$c,
						'rich-text',
						$l[1] . ' text',
						array(
							'text'       => '<p>' . $l[2] . '</p>',
							'color'      => 'rgba(255,255,255,0.82)',
							'typography' => $this->type( self::SANS, '400', 17, 1.6 ),
							'margin_bottom' => '16',
						)
					);
					$this->more( $c, 'Learn more', $l[3], self::GOLD );
				}
			}
		}

		/* ---- 3. Bundle ---------------------------------------------------- */

		private function bundle() {
			$row  = $this->row(
				'Home 3: bundle',
				$this->sides() + $this->vpad() + array(
					'bg_type'       => 'color',
					'bg_color'      => self::GREEN,
					'text_color'    => self::WHITE,
					'heading_color' => self::WHITE,
					'id'            => 'bundle',
				)
			);
			$card = $this->col(
				$this->group( $row ),
				100,
				array(
					'node_label'               => 'Bundle card',
					'bg_type'                  => 'color',
					'bg_color'                 => self::INK,
					'text_color'               => self::WHITE,
					'link_color'               => self::GOLD,
					'hover_color'              => self::WHITE,
					'border'                   => $this->card_border( self::GOLD, 1 ),
					'padding_top'              => '64',
					'padding_bottom'           => '64',
					'padding_left'             => '56',
					'padding_right'            => '56',
					'padding_top_responsive'   => '36',
					'padding_bottom_responsive' => '36',
					'padding_left_responsive'  => '20',
					'padding_right_responsive' => '20',
				)
			);
			$this->split(
				$card,
				'Bundle your home and car',
				'<p>You can select either Homeowners, Renters, or Condo Owners alone or bundle it with Auto!</p>',
				true,
				function ( $col ) {
					$this->module(
						$col,
						'button',
						'Start My New Quote',
						$this->pill( 'Start My New Quote', $this->url( self::QUOTE_URL ), true ) + array( 'margin_top' => '24' )
					);
				},
				0
			);
		}

		/* ---- 4. About ----------------------------------------------------- */

		private function about() {
			$row   = $this->row(
				'Home 4: about',
				$this->sides() + $this->vpad() + array(
					'bg_type'  => 'color',
					'bg_color' => self::WHITE,
					'id'       => 'about',
				)
			);
			$group = $this->group( $row );
			$pics  = $this->col(
				$group,
				48,
				array(
					'size_medium'          => '100',
					'size_responsive'      => '100',
					'padding_right'        => '48',
					'padding_right_medium' => '0',
					'padding_bottom_medium' => '48',
					'content_alignment'    => 'center',
				)
			);
			$inner = $this->group( $pics );
			foreach ( array(
				array( 'old-building-figleaf.jpg', 'Where we started', 'portrait' ),
				array( 'team-photo.jpg', 'Our team today', 'portrait' ),
			) as $i => $p ) {
				$c = $this->col(
					$inner,
					50,
					array(
						'padding_left'  => 0 === $i ? '0' : '14',
						'padding_right' => 0 === $i ? '14' : '0',
						'padding_top'   => 0 === $i ? '0' : '48',
						'padding_top_responsive' => '0',
					)
				);
				$this->photo(
					$c,
					$p[0],
					$p[1],
					array(
						'crop'          => $p[2],
						'border'        => array(
							'style'  => '',
							'color'  => '',
							'width'  => array( 'top' => '', 'right' => '', 'bottom' => '', 'left' => '' ),
							'radius' => array( 'top_left' => '22', 'top_right' => '22', 'bottom_left' => '22', 'bottom_right' => '22' ),
							'shadow' => array( 'color' => self::GOLD, 'horizontal' => '12', 'vertical' => '12', 'blur' => '0', 'spread' => '0' ),
						),
						'margin_bottom' => '22',
					)
				);
				$this->module(
					$c,
					'heading',
					$p[1] . ' caption',
					array(
						'heading'    => $p[1],
						'tag'        => 'p',
						'color'      => self::GREEN,
						'align'      => 'center',
						'typography' => $this->type( self::LABEL, '700', 12.5, 1.4, 1.4, 'uppercase' ),
					)
				);
			}

			$text = $this->col(
				$group,
				52,
				array(
					'size_medium'       => '100',
					'size_responsive'   => '100',
					'content_alignment' => 'center',
				)
			);
			$this->module(
				$text,
				'heading',
				'About heading',
				array(
					'heading'               => 'A better way to buy insurance in New Jersey',
					'tag'                   => 'h2',
					'color'                 => self::GREEN,
					'typography'            => $this->type( self::SERIF, '500', 36.8, 1.15, -0.5 ),
					'typography_responsive' => $this->type( null, null, 30 ),
					'margin_bottom'         => '22',
				)
			);
			$this->module(
				$text,
				'rich-text',
				'About text',
				array(
					'text'          => '<p>Fig Leaf Insurance Agency was founded to give New Jersey a better alternative to high insurance costs and impersonal service. We take the time to find the best possible coverage and price while making sure every client understands what they\'re buying and how they\'re protected.</p><p>Our leadership learned an important lesson while working on the NYSE that applies to every industry: Your word is your bond.</p>',
					'color'         => self::INK,
					'typography'    => $this->type( self::SANS, '400', 16.8, 1.7 ),
					'margin_bottom' => '30',
				)
			);
			$this->module(
				$text,
				'button',
				'Learn More About Us',
				array(
					'text'             => 'Learn More About Us',
					'link'             => $this->url( '/about/' ),
					'style'            => 'flat',
					'bg_color'         => 'rgba(0,0,0,0)',
					'bg_hover_color'   => self::GREEN,
					'text_color'       => self::GREEN,
					'text_hover_color' => self::WHITE,
					'typography'       => $this->type( self::SANS, '700', 14.4, 1.2, 1, 'uppercase' ),
					'border'           => $this->card_border( self::GREEN, 2, 999 ),
					'border_hover_color' => self::GREEN,
					'padding_top'      => '13',
					'padding_bottom'   => '13',
					'padding_left'     => '28',
					'padding_right'    => '28',
				)
			);
		}

		/* ---- 5. Beyond home and auto --------------------------------------- */

		private function services() {
			$row = $this->row(
				'Home 5: beyond home and auto',
				$this->sides() + $this->vpad() + array(
					'bg_type'       => 'color',
					'bg_color'      => self::GREEN,
					'text_color'    => self::WHITE,
					'heading_color' => self::WHITE,
					'link_color'    => self::GOLD,
					'hover_color'   => self::WHITE,
					'id'            => 'services',
				)
			);
			$this->split(
				$row,
				'Beyond home and auto',
				'<p>Beyond your everyday policies, we protect local businesses and families, help contractors stay covered on the job, and help drivers keep their records and premiums down.</p>',
				true
			);
			$cards = array(
				array( 'business-insurance.jpg', 'Business Insurance', 'Protection for New Jersey shops, offices and service businesses, from general liability and commercial auto to workers comp and employee benefits.', 'Learn more', self::BUSINESS_URL ),
				array( 'contractor-policies.jpg', 'Contractor Policies', 'Coverage built for trades working across New Jersey, including general liability, tools and equipment, and workers comp all in one place.', 'Learn more', '/contractors-policies/' ),
				array( 'defensive-driving-course.jpg', 'Defensive Driving Course', 'Remove points from your license and earn a discount on your car insurance while taking the course on your own schedule.', 'Start the course', self::COURSE_URL ),
				array( 'life-insurance.jpg', 'Life Insurance', 'Term and whole life policies that keep your family secure, compared across our carriers and explained before you sign.', 'Learn more', '/life-insurance/' ),
			);
			$g = $this->group( $row );
			foreach ( $cards as $i => $c ) {
				$col = $this->col(
					$g,
					25,
					array(
						'node_label'      => 'Card: ' . $c[1],
						'size_medium'     => '50',
						'size_responsive' => '100',
						'equal_height'    => 'yes',
						'bg_type'         => 'color',
						'bg_color'        => self::INK,
						'border'          => $this->card_border( '', 0, 22 ),
						'margin_left'     => 0 === $i ? '0' : '10',
						'margin_right'    => 3 === $i ? '0' : '10',
						'margin_bottom_medium'    => '20',
						'margin_left_responsive'  => '0',
						'margin_right_responsive' => '0',
						'padding_top'     => '0',
						'padding_bottom'  => '28',
						'padding_left'    => '0',
						'padding_right'   => '0',
					)
				);
				$this->photo(
					$col,
					$c[0],
					$c[1] . ' photo',
					array(
						'crop'          => 'landscape',
						'border'        => array(
							'style'  => '',
							'color'  => '',
							'width'  => array( 'top' => '', 'right' => '', 'bottom' => '', 'left' => '' ),
							'radius' => array( 'top_left' => '22', 'top_right' => '22', 'bottom_left' => '0', 'bottom_right' => '0' ),
							'shadow' => array( 'color' => '', 'horizontal' => '', 'vertical' => '', 'blur' => '', 'spread' => '' ),
						),
						'margin_bottom' => '22',
					)
				);
				$pad = array(
					'margin_left'  => '24',
					'margin_right' => '24',
				);
				$this->module(
					$col,
					'heading',
					$c[1],
					array(
						'heading'       => $c[1],
						'tag'           => 'h3',
						'color'         => self::WHITE,
						'typography'    => $this->type( self::SERIF, '500', 23.2, 1.2 ),
						'margin_bottom' => '10',
					) + $pad
				);
				$this->module(
					$col,
					'rich-text',
					$c[1] . ' text',
					array(
						'text'          => '<p>' . $c[2] . '</p>',
						'color'         => 'rgba(255,255,255,0.82)',
						'typography'    => $this->type( self::SANS, '400', 15.5, 1.6 ),
						'margin_bottom' => '16',
					) + $pad
				);
				$this->more( $col, $c[3], $c[4], self::GOLD, $pad );
			}
		}

		/* ---- 6. Reviews --------------------------------------------------- */

		private function reviews() {
			$row = $this->row(
				'Home 6: reviews',
				$this->sides() + $this->vpad() + array(
					'bg_type'     => 'color',
					'bg_color'    => self::WHITE,
					'link_color'  => self::GREEN,
					'hover_color' => self::INK,
					'id'          => 'reviews',
				)
			);
			$stars = '<span style="color:' . self::GOLD . ';letter-spacing:2px">★★★★★</span>';
			$this->split(
				$row,
				'140+ five-star reviews',
				'<p style="font-size:20px"><strong style="font-family:' . self::SERIF . ',serif;font-size:30px;color:' . self::GREEN . '">5.0</strong> ' . $stars . ' across 140+ reviews</p>',
				false,
				function ( $col ) {
					$box = $this->module(
						$col,
						'box',
						'Review links',
						array(
							'layout'         => 'flex',
							'flex_direction' => 'row',
							'flex_wrap'      => 'wrap',
							'gap'            => '24',
							'margin_top'     => '12',
						)
					);
					$this->more( $box, 'See all reviews', self::REVIEWS_URL, self::GREEN );
					$this->more( $box, 'Review us on Google', self::REVIEW_GOOGLE_URL, self::GREEN );
				}
			);

			$g = $this->group( $row );

			// Video card: poster photo linking to YouTube, green caption band.
			$video = $this->col(
				$g,
				33.33,
				array(
					'node_label'      => 'Video card',
					'size_medium'     => '100',
					'size_responsive' => '100',
					'equal_height'    => 'yes',
					'bg_type'         => 'color',
					'bg_color'        => self::GREEN,
					'text_color'      => self::WHITE,
					'link_color'      => self::GOLD,
					'hover_color'     => self::WHITE,
					'border'          => $this->card_border( '', 0, 22 ),
					'margin_right'    => '14',
					'margin_right_medium' => '0',
					'margin_bottom_medium' => '24',
					'padding_top'     => '0',
					'padding_left'    => '0',
					'padding_right'   => '0',
					'padding_bottom'  => '24',
				)
			);
			$this->photo(
				$video,
				'testimonial-poster.jpg',
				'Video poster (opens YouTube)',
				array(
					'crop'            => 'landscape',
					'link_type'       => 'url',
					'link_url'        => self::VIDEO_URL,
					'link_url_target' => '_blank',
					'border'          => array(
						'style'  => '',
						'color'  => '',
						'width'  => array( 'top' => '', 'right' => '', 'bottom' => '', 'left' => '' ),
						'radius' => array( 'top_left' => '22', 'top_right' => '22', 'bottom_left' => '0', 'bottom_right' => '0' ),
						'shadow' => array( 'color' => '', 'horizontal' => '', 'vertical' => '', 'blur' => '', 'spread' => '' ),
					),
					'margin_bottom'   => '20',
				)
			);
			$this->module(
				$video,
				'rich-text',
				'Video caption',
				array(
					'text'         => '<p><strong>▶ Hear what our clients have to say</strong></p>',
					'color'        => self::WHITE,
					'typography'   => $this->type( self::SERIF, '600', 19, 1.35 ),
					'margin_left'  => '24',
					'margin_right' => '24',
					'margin_bottom' => '10',
				)
			);
			$this->more( $video, 'See More', '/about/testimonials/', self::GOLD, array( 'margin_left' => '24', 'margin_right' => '24' ) );

			$reviews = array(
				array( 'N', 'Natalie Montesino', '“Jarihana genuinely was a big help! She helped me get lower insurance than the one I previously had…”' ),
				array( 'J', 'Jaylynn Cabrera', '“Jarihana muy amable, profesional, me contestó mis inquietudes . Hablamos por teléfono siempre dispuesta a ayudar…”' ),
			);
			foreach ( $reviews as $i => $r ) {
				$card = $this->col(
					$g,
					33.33,
					array(
						'node_label'      => 'Review card: ' . $r[1],
						'size_medium'     => '50',
						'size_responsive' => '100',
						'equal_height'    => 'yes',
						'bg_type'         => 'color',
						'bg_color'        => self::WHITE,
						'border'          => $this->card_border( self::LINE, 1, 22 ),
						'margin_left'     => '14',
						'margin_right'    => 0 === $i ? '14' : '0',
						'margin_left_medium'  => 0 === $i ? '0' : '12',
						'margin_right_medium' => 0 === $i ? '12' : '0',
						'margin_left_responsive'  => '0',
						'margin_right_responsive' => '0',
						'margin_bottom_responsive' => '24',
						'padding_top'     => '30',
						'padding_bottom'  => '30',
						'padding_left'    => '30',
						'padding_right'   => '30',
					)
				);
				$this->module(
					$card,
					'rich-text',
					'Review by ' . $r[1],
					array(
						'text'       => '<p>' . $stars . '</p>'
							. '<p style="margin:14px 0 22px;font-family:' . self::SERIF . ',serif;font-size:19px;line-height:1.5;color:' . self::INK . '">' . $r[2] . '</p>'
							. '<p style="display:flex;align-items:center;gap:12px;margin:0 0 18px"><span aria-hidden="true" style="flex:0 0 42px;width:42px;height:42px;border-radius:50%;background:' . self::GREEN . ';color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:700">' . $r[0] . '</span><span><strong>' . $r[1] . '</strong><br><span style="font-size:13px;opacity:.7">Google review</span></span></p>'
							. '<p>' . $this->link( 'Read the full review on Google', self::REVIEWS_URL, 'text-decoration:underline;font-weight:700;color:' . self::GREEN ) . '</p>',
						'color'      => self::INK,
						'typography' => $this->type( self::SANS, '400', 15.5, 1.5 ),
					)
				);
			}

			$foot = $this->col( $this->group( $row ), 100, array( 'padding_top' => '28' ) );
			$this->more( $foot, 'See more', '/about/testimonials/#reviews', self::GREEN, array( 'align' => 'center' ) );
		}

		/* ---- 7. Carriers -------------------------------------------------- */

		private function carriers() {
			$row = $this->row(
				'Home 7: carriers',
				$this->sides() + $this->vpad() + array(
					'bg_type'     => 'color',
					'bg_color'    => self::WHITE,
					'link_color'  => self::GREEN,
					'hover_color' => self::INK,
					'id'          => 'carriers',
				)
			);
			$this->split(
				$row,
				'We shop the carriers',
				'<p>As an independent agency we compare policies from dozens of trusted carriers to find the right fit for you. ' . $this->link( 'See all our carriers', '/carriers/', 'text-decoration:underline;font-weight:700' ) . '.</p>',
				false
			);

			$logos = array(
				array( 'provider_logo_american_collectors_insurance.png', 'American Collectors Insurance' ),
				array( 'provider_logo_american_modern.png', 'American Modern' ),
				array( 'provider_logo_bristol_west.png', 'Bristol West' ),
				array( 'provider_logo_cabrillo_coastal.png', 'Cabrillo Coastal' ),
				array( 'provider_logo_cincinnati.png', 'Cincinnati Insurance' ),
				array( 'provider_logo_cumberland_insurance_group.png', 'Cumberland Insurance Group' ),
				array( 'provider_logo_cure.png', 'CURE' ),
				array( 'provider_logo_foremost.png', 'Foremost' ),
				array( 'provider_logo_foremost_star.png', 'Foremost STAR' ),
				array( 'provider_logo_franklin_mutual.png', 'Franklin Mutual' ),
				array( 'provider_logo_great_bay.png', 'Great Bay' ),
				array( 'provider_logo_hagerty.png', 'Hagerty' ),
				array( 'provider_logo_jimcor.png', 'Jimcor' ),
				array( 'provider_logo_mercury_insurance.png', 'Mercury Insurance' ),
				array( 'provider_logo_msi.png', 'MSI' ),
				array( 'provider_logo_national_general.png', 'National General' ),
				array( 'provider_logo_orchid.png', 'Orchid' ),
				array( 'provider_logo_plymouth_rock.png', 'Plymouth Rock' ),
				array( 'provider_logo_progressive.png', 'Progressive' ),
				array( 'provider_logo_providence_mutual.png', 'Providence Mutual' ),
				array( 'provider_logo_steadily.png', 'Steadily' ),
				array( 'provider_logo_swyfft.png', 'Swyfft' ),
				array( 'provider_logo_philadelphia_contributionship.png', 'The Philadelphia Contributionship' ),
				array( 'provider_logo_travellers.png', 'Travelers' ),
			);
			$w = '1';
			foreach ( array_chunk( $logos, 6 ) as $r => $six ) {
				$g = $this->group( $row );
				foreach ( $six as $i => $l ) {
					$col = $this->col(
						$g,
						16.66,
						array(
							'node_label'        => 'Carrier: ' . $l[1],
							'size_medium'       => '33.33',
							'size_responsive'   => '50',
							'equal_height'      => 'yes',
							'content_alignment' => 'center',
							'border'            => array(
								'style'  => 'solid',
								'color'  => self::LINE,
								'width'  => array(
									'top'    => 0 === $r ? $w : '0',
									'right'  => $w,
									'bottom' => $w,
									'left'   => 0 === $i ? $w : '0',
								),
								'radius' => array( 'top_left' => '', 'top_right' => '', 'bottom_left' => '', 'bottom_right' => '' ),
								'shadow' => array( 'color' => '', 'horizontal' => '', 'vertical' => '', 'blur' => '', 'spread' => '' ),
							),
							// Below 1000 px the grid wraps, so every cell gets all four sides.
							'border_medium'     => array(
								'width' => array( 'top' => $w, 'right' => $w, 'bottom' => $w, 'left' => $w ),
							),
							'padding_top'       => '26',
							'padding_bottom'    => '26',
							'padding_left'      => '18',
							'padding_right'     => '18',
						)
					);
					$this->photo(
						$col,
						$l[0],
						$l[1] . ' logo',
						array(
							'align'      => 'center',
							'width'      => '150',
							'width_unit' => 'px',
						),
						$l[1]
					);
				}
			}
		}

		/* ================================================================== */
		/* Pieces                                                             */
		/* ================================================================== */

		/**
		 * Dark section settings.
		 *
		 * @return array
		 */
		private function dark() {
			return array(
				'bg_type'       => 'color',
				'bg_color'      => self::INK,
				'text_color'    => self::WHITE,
				'link_color'    => self::GOLD,
				'hover_color'   => self::WHITE,
				'heading_color' => self::WHITE,
			);
		}

		/**
		 * The approved split heading: the title right-aligned on the left, a
		 * gold rule, then the text on the right.
		 *
		 * @param string        $parent Row, or a column (nested).
		 * @param string        $title  Heading.
		 * @param string        $html   Text.
		 * @param bool          $light  White heading (dark section) or green.
		 * @param callable|null $extra  Adds more modules under the text.
		 * @param int           $gap    Space under the block.
		 */
		private function split( $parent, $title, $html, $light, $extra = null, $gap = 72 ) {
			$g    = $this->group( $parent );
			$left = $this->col(
				$g,
				40,
				array(
					'size_medium'       => '100',
					'size_responsive'   => '100',
					'padding_right'     => '40',
					'padding_right_medium' => '0',
					'padding_bottom'    => (string) $gap,
					'padding_bottom_medium' => '18',
					'content_alignment' => 'center',
				)
			);
			$this->module(
				$left,
				'heading',
				'Section title',
				array(
					'heading'               => $title,
					'tag'                   => 'h2',
					'color'                 => $light ? self::WHITE : self::GREEN,
					'align'                 => 'right',
					'align_medium'          => 'left',
					'typography'            => $this->type( self::SERIF, '600', 44.8, 1.1, -0.6 ),
					'typography_medium'     => $this->type( null, null, 38 ),
					'typography_responsive' => $this->type( null, null, 32 ),
				)
			);
			$right = $this->col(
				$g,
				60,
				array(
					'size_medium'          => '100',
					'size_responsive'      => '100',
					'border'               => $this->side_border( 'left', self::GOLD, 2 ),
					'padding_left'         => '36',
					'padding_left_responsive' => '16',
					'margin_bottom'        => (string) $gap,
					'margin_bottom_medium' => (string) (int) round( $gap * 0.7 ),
					'content_alignment'    => 'center',
				)
			);
			$this->module(
				$right,
				'rich-text',
				'Section text',
				array(
					'text'       => $html,
					'color'      => $light ? 'rgba(255,255,255,0.86)' : self::INK,
					'typography' => $this->type( self::SANS, '400', 17.3, 1.65 ),
				)
			);
			if ( $extra ) {
				$extra( $right );
			}
		}

		/**
		 * A Number Counter, or a plain Heading + Text if this Beaver Builder
		 * has no Number Counter module.
		 */
		private function counter( $parent, $number, $suffix, $text ) {
			if ( isset( FLBuilderModel::$modules['numbers'] ) ) {
				$this->module(
					$parent,
					'numbers',
					'Stat: ' . $number . $suffix,
					array(
						'layout'            => 'default',
						'number_type'       => 'standard',
						'number'            => $number,
						'max_number'        => $number,
						'number_suffix'     => $suffix,
						'after_number_text' => $text,
						'number_color'      => self::GOLD,
						'text_color'        => 'rgba(255,255,255,0.82)',
						'number_typography' => $this->type( self::SERIF, '600', 52, 1.1 ),
						'text_typography'   => $this->type( self::SANS, '400', 15.5, 1.5 ),
						'align'             => 'left',
					)
				);
				return;
			}
			$this->log[] = 'Note: this Beaver Builder has no Number Counter module, so the stats are plain text.';
			$this->module(
				$parent,
				'heading',
				'Stat: ' . $number . $suffix,
				array(
					'heading'    => $number . $suffix,
					'tag'        => 'p',
					'color'      => self::GOLD,
					'typography' => $this->type( self::SERIF, '600', 52, 1.1 ),
					'margin_bottom' => '6',
				)
			);
			$this->module(
				$parent,
				'rich-text',
				'Stat text',
				array(
					'text'       => '<p>' . $text . '</p>',
					'color'      => 'rgba(255,255,255,0.82)',
					'typography' => $this->type( self::SANS, '400', 15.5, 1.5 ),
				)
			);
		}

		/**
		 * A "Learn more" style link: small, bold, uppercase.
		 */
		private function more( $parent, $text, $url, $color, array $extra = array() ) {
			$this->module(
				$parent,
				'rich-text',
				$text . ' link',
				$extra + array(
					'text'       => '<p>' . $this->link( $text, $url, 'color:' . $color ) . '</p>',
					'color'      => $color,
					'typography' => $this->type( self::SANS, '700', 14.7, 1.4, 1.2, 'uppercase' ),
				)
			);
		}

		/**
		 * A link, or plain text when there is no address yet.
		 */
		private function link( $text, $url, $style = '' ) {
			$style = $style ? ' style="' . esc_attr( $style ) . '"' : '';
			if ( '' === (string) $url ) {
				return '<span' . $style . '>' . $text . '</span>';
			}
			$ext = 0 === strpos( $url, 'http' ) ? ' target="_blank" rel="noopener"' : '';
			return '<a href="' . esc_url( $this->url( $url ) ) . '"' . $style . $ext . '>' . $text . '</a>';
		}

		/**
		 * Site-relative paths become full addresses on this site.
		 */
		private function url( $path ) {
			if ( '' === (string) $path || preg_match( '#^(https?:|tel:|mailto:|\#)#', $path ) ) {
				return $path;
			}
			return home_url( $path );
		}

		/**
		 * The gold pill button.
		 */
		private function pill( $text, $link, $small = false ) {
			return array(
				'text'             => $text,
				'link'             => $link,
				'style'            => 'flat',
				'bg_color'         => self::GOLD,
				'bg_hover_color'   => self::WHITE,
				'text_color'       => self::INK,
				'text_hover_color' => self::INK,
				'typography'       => $small
					? $this->type( self::SANS, '700', 14.4, 1.2, 1, 'uppercase' )
					: $this->type( self::SANS, '700', 16.8, 1.2 ),
				'border'           => $this->card_border( self::GOLD, 2, 999 ),
				'border_hover_color' => self::WHITE,
				'padding_top'      => $small ? '13' : '17',
				'padding_bottom'   => $small ? '13' : '17',
				'padding_left'     => $small ? '28' : '34',
				'padding_right'    => $small ? '28' : '34',
			);
		}

		/**
		 * A Photo module from the Media Library (found, or added).
		 */
		private function photo( $parent, $file, $label, array $settings, $alt = '' ) {
			$img = $this->image( $file, $alt );
			return $this->module(
				$parent,
				'photo',
				$label,
				$settings + array(
					'photo_source' => $img ? 'library' : 'url',
					'photo'        => $img ? (string) $img['id'] : '',
					'photo_src'    => $img ? $img['url'] : '',
					'photo_url'    => '',
					'align'        => 'center',
				)
			);
		}

		/* ================================================================== */
		/* Node helpers (same as the Contact page script)                     */
		/* ================================================================== */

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

		private function side_border( $side, $color, $width = 1 ) {
			$b                          = $this->no_border();
			$b['style']                 = 'solid';
			$b['color']                 = $color;
			$b['width'][ $side ]        = (string) $width;
			return $b;
		}

		private function no_border() {
			return array(
				'style'  => '',
				'color'  => '',
				'width'  => array( 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0' ),
				'radius' => array( 'top_left' => '', 'top_right' => '', 'bottom_left' => '', 'bottom_right' => '' ),
				'shadow' => array( 'color' => '', 'horizontal' => '', 'vertical' => '', 'blur' => '', 'spread' => '' ),
			);
		}

		private function row( $label, array $settings ) {
			$settings += array(
				'width'         => 'full',
				'content_width' => 'fixed',
				'max_content_width' => '1312',
				'max_content_width_unit' => 'px',
				'node_label'    => $label,
			);
			return $this->add( 'row', null, $this->settings( 'row', '', $settings ) );
		}

		private function group( $parent ) {
			return $this->add( 'column-group', $parent, '' );
		}

		private function col( $group, $size, array $settings ) {
			$settings['size'] = (string) $size;
			return $this->add( 'column', $group, $this->settings( 'column', '', $settings ) );
		}

		private function module( $parent, $type, $label, array $settings ) {
			$settings['node_label'] = $label;
			$settings += array(
				'margin_top'    => '0',
				'margin_right'  => '0',
				'margin_bottom' => '0',
				'margin_left'   => '0',
			);
			$obj       = $this->settings( 'module', $type, $settings );
			$obj->type = $type;
			return $this->add( 'module', $parent, $obj );
		}

		/** @var array<string,bool> Unknown keys already reported. */
		private $reported = array();

		private function settings( $kind, $type, array $values ) {
			$defaults = null;
			if ( 'row' === $kind ) {
				$defaults = FLBuilderModel::get_row_defaults();
			} elseif ( 'column' === $kind ) {
				$defaults = FLBuilderModel::get_col_defaults();
			} elseif ( isset( FLBuilderModel::$modules[ $type ] ) ) {
				$defaults = FLBuilderModel::get_module_defaults( $type );
			} elseif ( empty( $this->reported[ 'module:' . $type ] ) ) {
				$this->reported[ 'module:' . $type ] = true;
				$this->log[] = 'Warning: the "' . $type . '" module is not installed; those modules will not show.';
			}
			$obj   = is_object( $defaults ) ? clone $defaults : new stdClass();
			$known = get_object_vars( $obj );
			foreach ( $values as $key => $value ) {
				$tag = $kind . ':' . $type . ':' . $key;
				if ( $known && ! array_key_exists( $key, $known ) && 'size' !== $key && empty( $this->reported[ $tag ] ) ) {
					$this->reported[ $tag ] = true;
					$this->log[] = 'Note: ' . $kind . ( $type ? ' "' . $type . '"' : '' ) . ' setting "' . $key . '" is unknown to this Beaver Builder version (harmless; that one detail is skipped).';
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
		 * ever turned off).
		 */
		private function plain_copy() {
			return '<h1>We cover your car, home, business and boat.</h1>'
				. '<p>Your car, your home, your business, your boat. We find the right coverage at the best value, then walk you through every line of it, so nothing stays hidden.</p>'
				. '<p><a href="' . esc_url( home_url( self::QUOTE_URL ) ) . '">Start My New Quote</a> or call ' . self::PHONE . '</p>'
				. '<h2>Every policy you need</h2><p>Auto, home, boat and personal umbrella insurance.</p>'
				. '<h2>Bundle your home and car</h2><h2>A better way to buy insurance in New Jersey</h2>'
				. '<h2>Beyond home and auto</h2><p>Business insurance, contractor policies, a defensive driving course and life insurance.</p>'
				. '<h2>140+ five-star reviews</h2><h2>We shop the carriers</h2>';
		}

		/* ================================================================== */
		/* Images                                                             */
		/* ================================================================== */

		/**
		 * Find an image in the Media Library by its file name; if it is not
		 * there, add it from images/ next to this file, or fetch it from the
		 * current site's uploads (read only).
		 *
		 * @param string $file File name, e.g. car.jpg.
		 * @param string $alt  Alt text for a newly added image.
		 * @return array|null id, url
		 */
		private function image( $file, $alt = '' ) {
			if ( array_key_exists( $file, $this->images ) ) {
				return $this->images[ $file ];
			}
			global $wpdb;
			$base = pathinfo( $file, PATHINFO_FILENAME );
			$ext  = pathinfo( $file, PATHINFO_EXTENSION );
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value LIKE %s ORDER BY post_id DESC",
					'%' . $wpdb->esc_like( $base ) . '%'
				)
			);
			$re = '#(^|/)' . preg_quote( $base, '#' ) . '(-\d+)?(-scaled)?\.' . preg_quote( $ext, '#' ) . '$#i';
			foreach ( (array) $rows as $row ) {
				if ( preg_match( $re, $row->meta_value ) && 'attachment' === get_post_type( (int) $row->post_id ) ) {
					$id = (int) $row->post_id;
					return $this->images[ $file ] = array( 'id' => $id, 'url' => $this->image_url( $id ) );
				}
			}

			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			$bundled = __DIR__ . '/images/' . $file;
			if ( file_exists( $bundled ) ) {
				$tmp = wp_tempnam( $file );
				copy( $bundled, $tmp );
				$how = 'from the plugin';
			} elseif ( $this->remote_ok ) {
				$tmp = download_url( self::IMAGE_SOURCE . rawurlencode( $file ), 20 );
				$how = 'from ' . wp_parse_url( self::IMAGE_SOURCE, PHP_URL_HOST );
				if ( is_wp_error( $tmp ) ) {
					$this->remote_ok = false;
					$this->log[] = 'Could not download images from ' . wp_parse_url( self::IMAGE_SOURCE, PHP_URL_HOST ) . ' (' . $tmp->get_error_message() . '), so no more downloads were tried.';
				}
			} else {
				$tmp = new WP_Error( 'skipped', 'skipped' );
			}
			if ( is_wp_error( $tmp ) ) {
				$this->missing[] = $file;
				return $this->images[ $file ] = null;
			}
			$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0, $alt ? $alt : $base );
			if ( is_wp_error( $id ) ) {
				if ( file_exists( $tmp ) ) {
					wp_delete_file( $tmp );
				}
				$this->log[] = 'Could not add ' . $file . ': ' . $id->get_error_message() . ' Its Photo module is left empty.';
				return $this->images[ $file ] = null;
			}
			if ( $alt ) {
				update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			}
			$this->log[] = 'Added ' . $file . ' to the Media Library ' . $how . ' (ID ' . $id . ').';
			return $this->images[ $file ] = array( 'id' => (int) $id, 'url' => $this->image_url( $id ) );
		}

		private function image_url( $id ) {
			$url = wp_get_attachment_image_url( $id, 'large' );
			return $url ? $url : wp_get_attachment_url( $id );
		}

		/* ================================================================== */
		/* Admin screen (Tools > Fig Leaf Home Page)                          */
		/* ================================================================== */

		public static function admin_menu() {
			add_management_page( 'Fig Leaf Home Page', 'Fig Leaf Home Page', 'manage_options', 'flhp', array( __CLASS__, 'screen' ) );
		}

		public static function handle() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Not allowed.' );
			}
			check_admin_referer( 'flhp' );
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			$job = new self();
			if ( isset( $_POST['flhp_restore'] ) ) {
				$job->restore();
			} else {
				$job->run( ! empty( $_POST['flhp_publish'] ), ! empty( $_POST['flhp_replace'] ), ! empty( $_POST['flhp_front'] ), isset( $_POST['flhp_look'] ) && 'plain' === $_POST['flhp_look'] ? 'plain' : 'styled' );
			}
			set_transient( 'flhp_log_' . get_current_user_id(), $job->log, 300 );
			wp_safe_redirect( admin_url( 'tools.php?page=flhp&done=1' ) );
			exit;
		}

		public static function screen() {
			$page   = self::target();
			$log    = get_transient( 'flhp_log_' . get_current_user_id() );
			$backup = $page && get_post_meta( $page->ID, self::BACKUP, true );
			$is_front = $page && 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === (int) $page->ID;
			delete_transient( 'flhp_log_' . get_current_user_id() );
			?>
			<div class="wrap">
				<h1>Fig Leaf Home Page</h1>
				<p>Builds the homepage from the approved design with stock Beaver Builder modules only. Nothing comes from the Fig Leaf Site plugin or the child theme. Run it once, check the page, then deactivate and delete this plugin. The page stays.</p>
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
							'the homepage is "%s" (ID %d, %s%s). <a href="%s">View</a> · <a href="%s">Edit in Beaver Builder</a>',
							esc_html( $page->post_title ),
							(int) $page->ID,
							esc_html( $page->post_status ),
							$is_front ? ', set in Settings > Reading' : ', not yet set in Settings > Reading',
							esc_url( get_permalink( $page ) ),
							esc_url( add_query_arg( 'fl_builder', '', get_permalink( $page ) ) )
						);
					} else {
						echo 'there is no homepage page yet; one called "Home" will be created.';
					}
					?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'flhp' ); ?>
					<input type="hidden" name="action" value="flhp">
					<fieldset style="margin:1em 0"><legend><strong>Look</strong></legend>
						<p><label><input type="radio" name="flhp_look" value="styled" checked> Approved look: stock modules carrying the approved design's class names, styled by the Fig Leaf child theme (2.0.4 or later)</label></p>
						<p><label><input type="radio" name="flhp_look" value="plain"> Plain: stock modules with Beaver Builder's own settings only (looks the same with or without the child theme)</label></p>
					</fieldset>
					<p><label><input type="checkbox" name="flhp_publish" value="1"> Publish it (otherwise a new page is saved as a Draft, and an existing page keeps its status)</label></p>
					<?php if ( $page ) : ?>
						<p><label><input type="checkbox" name="flhp_replace" value="1"> Rebuild the existing homepage (its current layout is kept and can be restored)</label></p>
					<?php endif; ?>
					<?php if ( ! $is_front ) : ?>
						<p><label><input type="checkbox" name="flhp_front" value="1"> Make it the site's homepage (Settings > Reading)</label></p>
					<?php endif; ?>
					<p><button class="button button-primary">Build the homepage</button>
					<?php if ( $backup ) : ?>
						<button class="button" name="flhp_restore" value="1">Restore the previous layout</button>
					<?php endif; ?></p>
				</form>
			</div>
			<?php
		}
	}

endif;

/* ---- Entry points ------------------------------------------------------ */

if ( ! function_exists( 'flhp_is_eval_file' ) ) {
	/**
	 * True only when this file is run with "wp eval-file".
	 *
	 * @return bool
	 */
	function flhp_is_eval_file() {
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

if ( flhp_is_eval_file() ) {
	// "wp eval-file figleaf-home-page.php [publish] [replace] [front] [restore]".
	$flhp_args = isset( $args ) && is_array( $args ) ? array_map( 'strtolower', $args ) : array();
	$flhp_job  = new FLHP_Home_Page();
	if ( in_array( 'restore', $flhp_args, true ) ) {
		$flhp_job->restore();
	} else {
		$flhp_job->run( in_array( 'publish', $flhp_args, true ), in_array( 'replace', $flhp_args, true ), in_array( 'front', $flhp_args, true ), in_array( 'plain', $flhp_args, true ) ? 'plain' : 'styled' );
	}
	foreach ( $flhp_job->log as $flhp_line ) {
		if ( class_exists( 'WP_CLI' ) ) {
			WP_CLI::log( $flhp_line );
		} else {
			echo esc_html( $flhp_line ) . "\n";
		}
	}
} elseif ( ! did_action( 'init' ) && ! has_action( 'admin_post_flhp' ) ) {
	add_action( 'admin_menu', array( 'FLHP_Home_Page', 'admin_menu' ) );
	add_action( 'admin_post_flhp', array( 'FLHP_Home_Page', 'handle' ) );
}
