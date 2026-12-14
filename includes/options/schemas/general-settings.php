<?php
/**
 * Schema for Web Archive general options (post-type enablement).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

return array(
	'post_type' => array(
		'type'     => 'checkbox_group',
		'label'    => __( 'Enable for Post Types', 'webarchive' ),
		'help'     => __( 'Automatically save new version every time post is published.', 'webarchive' ),
		'options'  => array(),
		'sanitize' => array( 'sanitize_text_field' ),
	),
);
