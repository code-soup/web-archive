<?php
/**
 * Plugin Name: Web Archive
 * Plugin URI: https://github.com/code-soup/web-archive
 * Description: Automatically creates HTML copies of your posts and pages when they're published, allowing you to track every version.
 * Version: 1.0.1
 * Requires at least: 6.6
 * Requires PHP: 8.2
 * Author: Code Soup
 * Author URI: https://www.codesoup.co
 * License: GPL-2.0-or-later
 * Text Domain: webarchive
 */

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

if ( ! defined( 'wa_PLUGIN_FILE' ) ) {
	define( 'wa_PLUGIN_FILE', __FILE__ );
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/autoloader.php';
\CodeSoup\WebArchive\Autoloader::register( __DIR__ );

register_activation_hook(
	__FILE__,
	array( \CodeSoup\WebArchive\Core\Activator::class, 'activate' )
);

register_deactivation_hook(
	__FILE__,
	array( \CodeSoup\WebArchive\Core\Deactivator::class, 'deactivate' )
);

require_once __DIR__ . '/run.php';
