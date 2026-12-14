<?php
/**
 * Repository-relative paths in the 100% line coverage gate.
 *
 * Patterns use * as a single path segment wildcard.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

return array(
	'includes/autoloader.php',
	'includes/options/class-post-type-options.php',
	'includes/snapshot/*.php',
	'includes/snapshots/class-snapshot-record.php',
);