<?php
/**
 * General settings metabox (metabox-schema).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

use CodeSoup\MetaboxSchema\Renderer;
use CodeSoup\Options\Manager;
use CodeSoup\WebArchive\Options\Post_Type_Options;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

$options_helper = new Post_Type_Options();
$manager        = Manager::get( Post_Type_Options::MANAGER_KEY );
$values         = $manager ? $manager->get_options( Post_Type_Options::PAGE_ID ) : array();

Renderer::render(
	array(
		'schema'      => $options_helper->get_render_schema(),
		'form_prefix' => Post_Type_Options::FORM_PREFIX,
		'values'      => $values,
	)
);
