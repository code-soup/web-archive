<?php
/**
 * Capture service tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use Brain\Monkey\Functions;
use CodeSoup\WebArchive\Snapshot\Capture_Service;
use CodeSoup\WebArchive\Snapshot\Entity;
use CodeSoup\WebArchive\Snapshot\Repository;
use CodeSoup\WebArchive\Snapshot\Storage_Paths;
use CodeSoup\WebArchive\Tests\TestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Mockery;

final class CaptureServiceTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();

		require_once dirname( __DIR__ ) . '/support/wp-filesystem-stubs.php';

		$admin = ABSPATH . 'wp-admin/includes/';
		if (! is_dir( $admin )) {
			mkdir( $admin, 0777, true );
		}

		$base = $admin . 'class-wp-filesystem-base.php';
		if (! is_file( $base )) {
			file_put_contents( $base, '<?php class WP_Filesystem_Base {}' );
		}

		$direct = $admin . 'class-wp-filesystem-direct.php';
		if (! is_file( $direct )) {
			file_put_contents(
				$direct,
				'<?php require_once __DIR__ . "/class-wp-filesystem-base.php"; class WP_Filesystem_Direct extends WP_Filesystem_Base { public function __construct($a){} public function put_contents($f,$c,$m=false){ return true; } }'
			);
		}

		if (! defined( 'PLUGIN_VERSION' )) {
			define( 'PLUGIN_VERSION', '9.9.9' );
		}
	}

	public function test_create_log_entry_noop_for_disabled_post_type(): void {
		$repo  = Mockery::mock( Repository::class );
		$paths = new Storage_Paths();
		$svc   = new Capture_Service( $repo, $paths, array( 'page' ) );

		$post = $this->getMockBuilder( \WP_Post::class )->getMock();
		$post->post_type = 'post';

		$repo->shouldReceive( 'insert_pending_log' )->never();
		$svc->create_log_entry( 'publish', 'draft', $post );
		$this->assertTrue( true );
	}

	public function test_create_log_entry_inserts_and_schedules_publish(): void {
		Functions\when( 'home_url' )->returnArg();
		Functions\when( 'wp_make_link_relative' )->returnArg();
		Functions\when( 'get_permalink' )->justReturn( '/p/' );
		Functions\expect( 'wp_get_current_user' )->andReturn(
			(object) array(
				'ID'           => 3,
				'display_name' => 'User',
				'user_login'   => 'user',
				'data'         => (object) array( 'ID' => 3, 'display_name' => 'User' ),
			)
		);
		Functions\expect( 'wp_schedule_single_event' )->once();
		Functions\when( 'is_wp_error' )->justReturn( false );

		$repo = Mockery::mock( Repository::class );
		$repo->shouldReceive( 'insert_pending_log' )->once()->andReturn( 44 );

		$post = $this->getMockBuilder( \WP_Post::class )->getMock();
		$post->ID        = 12;
		$post->post_type = 'page';

		$svc = new Capture_Service( $repo, new Storage_Paths(), array( 'page' ) );
		$svc->create_log_entry( 'publish', 'draft', $post );
	}

	public function test_do_snapshot_writes_files_and_publishes(): void {
		Functions\when( 'home_url' )->returnArg();
		Functions\when( 'wp_make_link_relative' )->returnArg();
		Functions\when( 'get_permalink' )->justReturn( '/hello/' );
		Functions\when( 'wp_create_nonce' )->justReturn( 'nonce' );
		Functions\when( 'get_post_meta' )->justReturn( array() );
		Functions\when( 'wp_json_encode' )->alias( 'wp_json_encode' );
		Functions\expect( 'wp_mkdir_p' )->andReturn( true );

		$entity = Entity::from_array(
			array(
				'captured_at'    => 1700000000,
				'source'         => array(
					'ID'         => 7,
					'post_title' => 'Hello',
					'permalink'  => 'https://example.test/hello/',
				),
				'author'         => array( 'display_name' => 'A' ),
				'source_post_id' => 7,
			),
			array( 'post_id' => 44 )
		);

		$repo = Mockery::mock( Repository::class );
		$repo->shouldReceive( 'find_by_id' )->with( 44 )->andReturn( $entity );
		$repo->shouldReceive( 'set_html_archive_guid' )->once();
		$repo->shouldReceive( 'mark_published' )->with( 44 )->once();

		$paths = Mockery::mock( Storage_Paths::class );
		$paths->shouldReceive( 'for_capture' )->andReturn(
			array(
				'snapshot_path' => '/tmp/snap',
				'assets_path'   => '/tmp/snap/assets',
				'json_path'     => '/tmp/snap/json',
				'snapshot_uri'  => 'https://example.test/snap',
				'baseurl'       => 'https://example.test/wp-content/uploads',
				'uploads_path'  => '/tmp/uploads',
				'uploads_uri'   => 'https://example.test/uploads',
				'theme_url'     => 'https://example.test/theme',
				'home_url'      => 'https://example.test',
			)
		);
		$paths->shouldReceive( 'ensure_directories' )->andReturn( true );
		$paths->shouldReceive( 'html_index_path' )->andReturn( '/tmp/snap/index.html' );
		$paths->shouldReceive( 'html_index_uri' )->andReturn( 'https://example.test/snap/index.html' );

		$html = '<html><head><link href="/style.css" rel="stylesheet"></head><body>Hi</body></html>';
		$http = new Client(
			array(
				'handler' => HandlerStack::create(
					new MockHandler(
						array(
							new Response( 200, array(), $html ),
						)
					)
				),
			)
		);

		$svc = new Capture_Service( $repo, $paths, array( 'page' ), $http );
		$svc->do_snapshot( 44 );
	}

	public function test_do_snapshot_returns_when_entity_missing(): void {
		$repo = Mockery::mock( Repository::class );
		$repo->shouldReceive( 'find_by_id' )->with( 1 )->andReturn( null );

		$svc = new Capture_Service( $repo, new Storage_Paths(), array() );
		$svc->do_snapshot( 1 );
		$this->assertTrue( true );
	}

	public function test_do_snapshot_returns_when_source_id_missing(): void {
		$entity = Entity::from_array(
			array(
				'captured_at' => 1,
				'source'      => array(),
				'author'      => array(),
			)
		);

		$repo = Mockery::mock( Repository::class );
		$repo->shouldReceive( 'find_by_id' )->with( 2 )->andReturn( $entity );

		$svc = new Capture_Service( $repo, new Storage_Paths(), array() );
		$svc->do_snapshot( 2 );
		$this->assertTrue( true );
	}

	public function test_create_log_entry_skips_non_publish_transitions(): void {
		$repo = Mockery::mock( Repository::class );
		$repo->shouldReceive( 'insert_pending_log' )->never();

		$post = $this->getMockBuilder( \WP_Post::class )->getMock();
		$post->post_type = 'page';

		$svc = new Capture_Service( $repo, new Storage_Paths(), array( 'page' ) );
		$svc->create_log_entry( 'draft', 'pending', $post );
	}
}