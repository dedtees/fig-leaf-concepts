<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName -- Beaver Builder requires the module file to be named after its folder.
/**
 * Hero rotator: "We cover your car / home / business / boat" with matching
 * photo cards. Every word, card, link and timing value is a setting in the
 * builder panel; nothing is raw HTML.
 *
 * @package FigLeafLayoutTest
 */

defined( 'ABSPATH' ) || exit;

/**
 * Beaver Builder module class.
 */
class FLT_Hero_Rotator_Module extends FLBuilderModule {

	/**
	 * Register the module with Beaver Builder.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'name'            => __( 'Hero rotator', 'figleaf-layout-test' ),
				'description'     => __( 'Rotating headline word with matching photo cards.', 'figleaf-layout-test' ),
				'category'        => __( 'Fig Leaf', 'figleaf-layout-test' ),
				'dir'             => FLT_DIR . 'modules/figleaf-hero-rotator/',
				'url'             => FLT_URL . 'modules/figleaf-hero-rotator/',
				'partial_refresh' => true,
			)
		);
	}
}

FLBuilder::register_module(
	'FLT_Hero_Rotator_Module',
	array(
		'content' => array(
			'title'    => __( 'Content', 'figleaf-layout-test' ),
			'sections' => array(
				'headline' => array(
					'title'  => __( 'Headline', 'figleaf-layout-test' ),
					'fields' => array(
						'lead'    => array(
							'type'    => 'text',
							'label'   => __( 'Lead text', 'figleaf-layout-test' ),
							'default' => 'We cover',
						),
						'prefix'  => array(
							'type'    => 'text',
							'label'   => __( 'Word before each item', 'figleaf-layout-test' ),
							'default' => 'your',
						),
						'subhead' => array(
							'type'  => 'textarea',
							'label' => __( 'Subheading', 'figleaf-layout-test' ),
							'rows'  => 3,
						),
					),
				),
				'items'    => array(
					'title'  => __( 'Items', 'figleaf-layout-test' ),
					'fields' => array(
						'items' => array(
							'type'         => 'form',
							'label'        => __( 'Item', 'figleaf-layout-test' ),
							'form'         => 'flt_hero_item',
							'preview_text' => 'word',
							'multiple'     => true,
						),
					),
				),
				'buttons'  => array(
					'title'  => __( 'Buttons', 'figleaf-layout-test' ),
					'fields' => array(
						'cta_text'  => array(
							'type'    => 'text',
							'label'   => __( 'Main button text', 'figleaf-layout-test' ),
							'default' => 'Start My New Quote',
						),
						'cta_link'  => array(
							'type'  => 'link',
							'label' => __( 'Main button link', 'figleaf-layout-test' ),
						),
						'call_text' => array(
							'type'  => 'text',
							'label' => __( 'Second link text', 'figleaf-layout-test' ),
						),
						'call_link' => array(
							'type'  => 'link',
							'label' => __( 'Second link', 'figleaf-layout-test' ),
						),
					),
				),
			),
		),
		'motion'  => array(
			'title'    => __( 'Motion', 'figleaf-layout-test' ),
			'sections' => array(
				'timing' => array(
					'title'  => '',
					'fields' => array(
						'animate'      => array(
							'type'    => 'select',
							'label'   => __( 'Rotate automatically', 'figleaf-layout-test' ),
							'default' => 'yes',
							'options' => array(
								'yes' => __( 'Yes', 'figleaf-layout-test' ),
								'no'  => __( 'No', 'figleaf-layout-test' ),
							),
						),
						'seconds'      => array(
							'type'    => 'unit',
							'label'   => __( 'Seconds on each item', 'figleaf-layout-test' ),
							'default' => '3.6',
							'units'   => array( 's' ),
						),
						'resume_after' => array(
							'type'    => 'unit',
							'label'   => __( 'Resume after hover (seconds)', 'figleaf-layout-test' ),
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
		'title' => __( 'Hero item', 'figleaf-layout-test' ),
		'tabs'  => array(
			'general' => array(
				'title'    => __( 'General', 'figleaf-layout-test' ),
				'sections' => array(
					'general' => array(
						'title'  => '',
						'fields' => array(
							'word'       => array(
								'type'  => 'text',
								'label' => __( 'Headline word', 'figleaf-layout-test' ),
							),
							'label'      => array(
								'type'  => 'text',
								'label' => __( 'Short label on the photo', 'figleaf-layout-test' ),
							),
							'photo'      => array(
								'type'  => 'photo',
								'label' => __( 'Photo', 'figleaf-layout-test' ),
							),
							'card_title' => array(
								'type'  => 'text',
								'label' => __( 'Card title', 'figleaf-layout-test' ),
							),
							'card_text'  => array(
								'type'  => 'textarea',
								'label' => __( 'Card text', 'figleaf-layout-test' ),
								'rows'  => 3,
							),
							'link_text'  => array(
								'type'  => 'text',
								'label' => __( 'Card link text', 'figleaf-layout-test' ),
							),
							'link'       => array(
								'type'  => 'link',
								'label' => __( 'Card link', 'figleaf-layout-test' ),
							),
						),
					),
				),
			),
		),
	)
);
