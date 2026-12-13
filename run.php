<?php
/**
 * Plugin bootstrap.
 *
 * @package CodeSoup\WebArchive
 */

namespace CodeSoup\WebArchive;

use CodeSoup\WebArchive\Core\Plugin;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Returns the plugin singleton.
 *
 * @return Plugin
 */
function plugin(): Plugin {
	static $instance = null;

	if ( is_null( $instance ) ) {
		$plugin_file = defined( 'wa_PLUGIN_FILE' ) ? wa_PLUGIN_FILE : __FILE__;

		$config = array(
			'MIN_WP_VERSION_SUPPORT_TERMS' => '6.0',
			'MIN_WP_VERSION'               => '6.6',
			'MIN_PHP_VERSION'              => '8.2',
			'MIN_MYSQL_VERSION'            => '',
			'PLUGIN_PREFIX'                => 'wa',
			'PLUGIN_NAME'                  => 'Web Archive',
			'PLUGIN_VERSION'               => '1.0.1',
			'PLUGIN_TEXTDOMAIN'            => 'webarchive',
			'ENVIRONMENT'                  => function_exists( 'wp_get_environment_type' ) ? wp_get_environment_type() : 'production',
			'SNAPSHOTS_BASE_DIR'           => WP_CONTENT_DIR . '/web-archive/snapshots',
			'SNAPSHOTS_UPLOADS_DIR'        => WP_CONTENT_DIR . '/web-archive/snapshots/uploads',
			'SNAPSHOTS_BASE_URI'           => '/web-archive/snapshots',
			'SNAPSHOTS_UPLOADS_URI'        => WP_CONTENT_URL . '/web-archive/snapshots/uploads',
		);

		$instance = Plugin::instance( $plugin_file, $config );
	}

	return $instance;
}

plugin()->run();
