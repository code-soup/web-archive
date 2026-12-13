<?php
/**
 * PHPUnit bootstrap.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

$root = dirname(__DIR__);

if (! defined('ABSPATH')) {
	define('ABSPATH', '/tmp/wordpress/');
}

if (! defined('WPINC')) {
	define('WPINC', 'wp-includes');
}

if (! defined('WP_CONTENT_DIR')) {
	define('WP_CONTENT_DIR', ABSPATH . 'wp-content');
}

if (! defined('WP_CONTENT_URL')) {
	define('WP_CONTENT_URL', 'https://example.test/wp-content');
}

require_once $root . '/vendor/php-stubs/wordpress-stubs/wordpress-stubs.php';
require_once $root . '/vendor/autoload.php';

\CodeSoup\WebArchive\Autoloader::register($root);