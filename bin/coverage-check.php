#!/usr/bin/env php
<?php
/**
 * Fail when scoped PHP files are below 100% line coverage (PHPUnit Clover report).
 *
 * Usage: php bin/coverage-check.php [path/to/clover.xml]
 *
 * @package CodeSoup\WebArchive
 */

declare(strict_types=1);

$clover_path = $argv[1] ?? 'build/coverage/clover.xml';

if ( ! is_readable( $clover_path ) ) {
	fwrite( STDERR, "Coverage report not found or unreadable: {$clover_path}\n" );
	exit( 1 );
}

/** @var list<string> $scope_patterns */
$scope_patterns = require dirname( __DIR__ ) . '/tests/coverage-scope.php';

$root = realpath( dirname( __DIR__ ) );
if ( false === $root ) {
	fwrite( STDERR, "Could not resolve plugin root.\n" );
	exit( 1 );
}

$xml = simplexml_load_file( $clover_path );
if ( false === $xml ) {
	fwrite( STDERR, "Invalid Clover XML: {$clover_path}\n" );
	exit( 1 );
}

$in_scope = static function ( string $relative_path ) use ( $scope_patterns ): bool {
	foreach ( $scope_patterns as $pattern ) {
		if ( $pattern === $relative_path ) {
			return true;
		}

		$regex = '#^' . str_replace( '\*', '[^/]+', preg_quote( $pattern, '#' ) ) . '$#';
		if ( 1 === preg_match( $regex, $relative_path ) ) {
			return true;
		}
	}

	return false;
};

$failures = array();

foreach ( $xml->project->file as $coverage_file ) {
	$coverage_path = (string) $coverage_file['name'];

	if ( str_starts_with( $coverage_path, $root ) ) {
		$relative = ltrim( substr( $coverage_path, strlen( $root ) ), '/\\' );
	} else {
		$relative = ltrim( str_replace( '\\', '/', $coverage_path ), '/' );
	}

	if ( ! $in_scope( $relative ) ) {
		continue;
	}

	$statements = (int) $coverage_file->metrics['statements'];
	$covered    = (int) $coverage_file->metrics['coveredstatements'];

	if ( $statements > 0 && $covered < $statements ) {
		$failures[] = sprintf(
			'%s: %d/%d lines covered',
			$relative,
			$covered,
			$statements
		);
	}
}

if ( $failures ) {
	fwrite( STDERR, "Coverage gate failed (100% required on scoped files):\n" );
	foreach ( $failures as $line ) {
		fwrite( STDERR, "  - {$line}\n" );
	}
	exit( 1 );
}

fwrite( STDOUT, 'Coverage gate passed for ' . count( $scope_patterns ) . " scope pattern(s).\n" );
exit( 0 );
