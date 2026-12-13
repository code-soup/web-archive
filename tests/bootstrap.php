<?php
/**
 * PHPUnit bootstrap.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

$root = dirname(__DIR__);

require_once $root . '/vendor/autoload.php';

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}

require_once $root . '/includes/autoloader.php';

\CodeSoup\WebArchive\Autoloader::register( $root );