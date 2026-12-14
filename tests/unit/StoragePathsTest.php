<?php
/**
 * Snapshot storage path tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use Brain\Monkey\Functions;
use CodeSoup\WebArchive\Snapshot\Storage_Paths;
use CodeSoup\WebArchive\Tests\TestCase;

final class StoragePathsTest extends TestCase {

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

	public function test_for_capture_builds_stable_hierarchy(): void {
		if ( ! defined( 'SNAPSHOTS_BASE_DIR' ) ) {
			define( 'SNAPSHOTS_BASE_DIR', '/tmp/web-archive/snapshots' );
		}
		if ( ! defined( 'SNAPSHOTS_BASE_URI' ) ) {
			define( 'SNAPSHOTS_BASE_URI', '/web-archive/snapshots' );
		}
		if ( ! defined( 'SNAPSHOTS_UPLOADS_DIR' ) ) {
			define( 'SNAPSHOTS_UPLOADS_DIR', '/tmp/web-archive/snapshots/uploads' );
		}
		if ( ! defined( 'SNAPSHOTS_UPLOADS_URI' ) ) {
			define( 'SNAPSHOTS_UPLOADS_URI', 'https://example.test/wp-content/web-archive/snapshots/uploads' );
		}

		$paths = ( new Storage_Paths() )->for_capture( 42, 1700000000 );

		$this->assertSame(
			'/tmp/web-archive/snapshots/2023/11/14/42/1700000000',
			$paths['snapshot_path']
		);
		$this->assertSame(
			'/tmp/web-archive/snapshots/2023/11/14/42/1700000000/assets',
			$paths['assets_path']
		);
		$this->assertStringEndsWith( '/1700000000/index.html', ( new Storage_Paths() )->html_index_path( $paths ) );
	}
}