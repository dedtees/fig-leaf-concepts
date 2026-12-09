<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName -- Beaver Builder requires the module file to be named after its folder.
/**
 * Office status badge and announcements bell. Its content comes from
 * Settings > Fig Leaf Office; the module has no settings of its own.
 *
 * @package FigLeafSite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Beaver Builder module class.
 */
class FLS_Office_Status_Module extends FLBuilderModule {

	/**
	 * Register the module with Beaver Builder.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'name'            => __( 'Office status', 'figleaf-site' ),
				'description'     => __( 'Open or closed badge with the week\'s hours, and the announcements bell. Edit them under Settings > Fig Leaf Office.', 'figleaf-site' ),
				'category'        => __( 'Fig Leaf', 'figleaf-site' ),
				'dir'             => FLS_DIR . 'modules/figleaf-office-status/',
				'url'             => FLS_URL . 'modules/figleaf-office-status/',
				'partial_refresh' => true,
			)
		);
	}
}

FLBuilder::register_module(
	'FLS_Office_Status_Module',
	array(
		'general' => array(
			'title'    => __( 'General', 'figleaf-site' ),
			'sections' => array(
				'info' => array(
					'title'  => '',
					'fields' => array(
						'show_bell' => array(
							'type'    => 'select',
							'label'   => __( 'Show the announcements bell', 'figleaf-site' ),
							'default' => 'yes',
							'options' => array(
								'yes' => __( 'Yes', 'figleaf-site' ),
								'no'  => __( 'No', 'figleaf-site' ),
							),
						),
					),
				),
			),
		),
	)
);
