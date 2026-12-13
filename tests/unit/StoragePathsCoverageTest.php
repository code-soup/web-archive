<?php
/**
 * Storage paths coverage tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use Brain\Monkey\Functions;
use CodeSoup\WebArchive\Snapshot\Storage_Paths;
use CodeSoup\WebArchive\Tests\TestCase;

final class StoragePathsCoverageTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'content_url' )->alias(
			static function ( string $path = '' ): string {
				return 'https://example.test/wp-content' . $path;
			}
		);
		Functions\when( 'home_url' )->justReturn( 'https://example.test' );
		Functions\when( 'untrailingslashit' )->returnArg();
		Functions\when( 'get_stylesheet_directory_uri' )->justReturn( 'https://example.test/wp-content/themes/demo' );
		Functions\when( 'wp_upload_dir' )->justReturn(
			array(
				'path'    => '/tmp/uploads',
				'url'     => 'https://example.test/wp-content/uploads',
				'subdir'  => '',
				'basedir' => '/tmp/uploads',
				'baseurl' => 'https://example.test/wp-content/uploads',
				'error'   => false,
			)
		);
	}

	public function test_ensure_directories_requires_snapshot_path(): void {
		$paths = new Storage_Paths();
		$this->assertFalse( $paths->ensure_directories( array() ) );
	}

	public function test_ensure_directories_creates_snapshot_assets_and_json(): void {
		Functions\expect( 'wp_mkdir_p' )->times( 3 )->andReturn( true );

		$paths = new Storage_Paths();
		$this->assertTrue(
			$paths->ensure_directories(
				array(
					'snapshot_path' => '/tmp/snap',
					'assets_path'   => '/tmp/snap/assets',
					'json_path'     => '/tmp/snap/json',
				)
			)
		);
	}

	public function test_html_index_uri_and_defaults_without_constants(): void {
		$paths = new Storage_Paths();
		$dirs  = $paths->for_capture( 3, 1700000000 );

		$this->assertStringContainsString( '/web-archive/snapshots/', $dirs['snapshot_path'] );
		$this->assertSame(
			$dirs['snapshot_uri'] . '/index.html',
			$paths->html_index_uri( $dirs )
		);
	}
}