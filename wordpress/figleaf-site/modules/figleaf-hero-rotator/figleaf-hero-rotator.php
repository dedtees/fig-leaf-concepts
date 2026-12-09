<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName -- Beaver Builder requires the module file to be named after its folder.
/**
 * Hero rotator: "We cover your car / home / business / boat" with matching
 * photo cards. Every word, card, link and timing value is a setting in the
 * builder panel; nothing is raw HTML.
 *
 * @package FigLeafSite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Beaver Builder module class.
 */
class FLS_Hero_Rotator_Module extends FLBuilderModule {

	/**
	 * Register the module with Beaver Builder.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'name'            => __( 'Hero rotator', 'figleaf-site' ),
				'description'     => __( 'Rotating headline word with matching photo cards.', 'figleaf-site' ),
				'category'        => __( 'Fig Leaf', 'figleaf-site' ),
				'dir'             => FLS_DIR . 'modules/figleaf-hero-rotator/',
				'url'             => FLS_URL . 'modules/figleaf-hero-rotator/',
				'partial_refresh' => true,
			)
		);
	}

	/**
	 * The item's key ("car", "home"): ties the headline word to its photo
	 * panel, and picks the approved photo framing for car, home and boat.
	 *
	 * @param object $item  Item settings.
	 * @param int    $index Item position.
	 * @return string
	 */
	public static function scene_key( $item, $index ) {
		$key = sanitize_key( ! empty( $item->key ) ? $item->key : (string) $item->word );
		return '' !== $key ? $key : 'item-' . ( $index + 1 );
	}
}

FLBuilder::register_module(
	'FLS_Hero_Rotator_Module',
	array(
		'content' => array(
			'title'    => __( 'Content', 'figleaf-site' ),
			'sections' => array(
				'headline' => array(
					'title'  => __( 'Headline', 'figleaf-site' ),
					'fields' => array(
						'lead'        => array(
							'type'    => 'text',
							'label'   => __( 'Lead text', 'figleaf-site' ),
							'default' => 'We cover',
						),
						'prefix'      => array(
							'type'    => 'text',
							'label'   => __( 'Word before each item', 'figleaf-site' ),
							'default' => 'your',
						),
						'subhead'     => array(
							'type'  => 'textarea',
							'label' => __( 'Subheading', 'figleaf-site' ),
							'rows'  => 3,
						),
						'scene_label' => array(
							'type'        => 'text',
							'label'       => __( 'Description of the photos, for screen readers', 'figleaf-site' ),
							'description' => __( 'Leave empty to use the photos\' alt text.', 'figleaf-site' ),
						),
					),
				),
				'items'    => array(
					'title'  => __( 'Items', 'figleaf-site' ),
					'fields' => array(
						'items' => array(
							'type'         => 'form',
							'label'        => __( 'Item', 'figleaf-site' ),
							'form'         => 'flt_hero_item',
							'preview_text' => 'word',
							'multiple'     => true,
						),
					),
				),
				'buttons'  => array(
					'title'  => __( 'Buttons', 'figleaf-site' ),
					'fields' => array(
						'cta_text'  => array(
							'type'    => 'text',
							'label'   => __( 'Main button text', 'figleaf-site' ),
							'default' => 'Start My New Quote',
						),
						'cta_link'  => array(
							'type'    => 'link',
							'label'   => __( 'Main button link', 'figleaf-site' ),
							'help'    => __( 'Leave empty, or use #get-a-quote, for the quote page set in Settings > Fig Leaf Office.', 'figleaf-site' ),
							'default' => '#get-a-quote',
						),
						'call_text' => array(
							'type'  => 'text',
							'label' => __( 'Second link text', 'figleaf-site' ),
							'help'  => __( 'Leave empty for "Call" and the office phone from Settings > Fig Leaf Office.', 'figleaf-site' ),
						),
						'call_link' => array(
							'type'  => 'link',
							'label' => __( 'Second link', 'figleaf-site' ),
							'help'  => __( 'Leave empty, or use #call, to call the office phone.', 'figleaf-site' ),
						),
					),
				),
			),
		),
		'motion'  => array(
			'title'    => __( 'Motion', 'figleaf-site' ),
			'sections' => array(
				'timing' => array(
					'title'  => '',
					'fields' => array(
						'animate'      => array(
							'type'    => 'select',
							'label'   => __( 'Rotate automatically', 'figleaf-site' ),
							'default' => 'yes',
							'options' => array(
								'yes' => __( 'Yes', 'figleaf-site' ),
								'no'  => __( 'No', 'figleaf-site' ),
							),
						),
						'seconds'      => array(
							'type'    => 'unit',
							'label'   => __( 'Seconds on each item', 'figleaf-site' ),
							'default' => '3.6',
							'units'   => array( 's' ),
						),
						'resume_after' => array(
							'type'    => 'unit',
							'label'   => __( 'Resume after hover (seconds)', 'figleaf-site' ),
							'default' => '2.5',
							'units'   => array( 's' ),
						),
					),
				),
			),
		),
	)
);

FLBuilder::register_settings_form(
	'flt_hero_item',
	array(
		'title' => __( 'Hero item', 'figleaf-site' ),
		'tabs'  => array(
			'general' => array(
				'title'    => __( 'General', 'figleaf-site' ),
				'sections' => array(
					'general' => array(
						'title'  => '',
						'fields' => array(
							'word'       => array(
								'type'  => 'text',
								'label' => __( 'Headline word', 'figleaf-site' ),
							),
							'label'      => array(
								'type'  => 'text',
								'label' => __( 'Short label on the photo', 'figleaf-site' ),
							),
							'key'        => array(
								'type'        => 'text',
								'label'       => __( 'Key', 'figleaf-site' ),
								'description' => __( 'Optional. car, home or boat keeps the approved photo framing.', 'figleaf-site' ),
							),
							'photo'      => array(
								'type'  => 'photo',
								'label' => __( 'Photo', 'figleaf-site' ),
							),
							'card_title' => array(
								'type'  => 'text',
								'label' => __( 'Card title', 'figleaf-site' ),
							),
							'card_text'  => array(
								'type'  => 'textarea',
								'label' => __( 'Card text', 'figleaf-site' ),
								'rows'  => 3,
							),
							'link_text'  => array(
								'type'  => 'text',
								'label' => __( 'Card link text', 'figleaf-site' ),
							),
							'link'       => array(
								'type'  => 'link',
								'label' => __( 'Card link', 'figleaf-site' ),
							),
						),
					),
				),
			),
		),
	)
);
