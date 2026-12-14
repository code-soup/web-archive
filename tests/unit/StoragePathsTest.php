<?php
/**
 * Snapshot storage path tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use CodeSoup\WebArchive\Snapshot\Storage_Paths;
use PHPUnit\Framework\TestCase;

final class StoragePathsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		if ( ! function_exists( 'content_url' ) ) {
			function content_url( $path = '' ) {
				return 'https://example.test/wp-content' . $path;
			}
		}
		if ( ! function_exists( 'home_url' ) ) {
			function home_url( $path = '' ) {
				return 'https://example.test' . $path;
			}
		}
		if ( ! function_exists( 'untrailingslashit' ) ) {
			function untrailingslashit( $url ) {
				return rtrim( (string) $url, '/' );
			}
		}
		if ( ! function_exists( 'get_stylesheet_directory_uri' ) ) {
			function get_stylesheet_directory_uri() {
				return 'https://example.test/wp-content/themes/demo';
			}
		}
		if ( ! function_exists( 'wp_upload_dir' ) ) {
			function wp_upload_dir() {
				return array(
					'path'   => '/tmp/uploads',
					'url'    => 'https://example.test/wp-content/uploads',
					'subdir' => '',
					'basedir' => '/tmp/uploads',
					'baseurl' => 'https://example.test/wp-content/uploads',
					'error'  => false,
				);
			}
		}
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