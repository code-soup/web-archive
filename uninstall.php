<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package CodeSoup\WebArchive
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/vendor/autoload.php';
\CodeSoup\WebArchive\Autoloader::register( __DIR__ );

\CodeSoup\WebArchive\Core\Uninstaller::run();
