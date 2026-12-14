<?php
/**
 * Post type options coverage tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use Brain\Monkey\Functions;
use CodeSoup\Options\Manager;
use CodeSoup\WebArchive\Options\Post_Type_Options;
use CodeSoup\WebArchive\Tests\TestCase;
use Mockery;

final class PostTypeOptionsCoverageTest extends TestCase {

	private Post_Type_Options $options;

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'sanitize_key' )->alias(
			static function ( $key ): string {
				$key = strtolower( (string) $key );
				return (string) preg_replace( '/[^a-z0-9_\-]/', '', $key );
			}
		);
		$this->options = new Post_Type_Options();
	}

	protected function tearDown(): void {
		$ref = new \ReflectionClass( Manager::class );
		$prop = $ref->getProperty( 'instances' );
		$prop->setAccessible( true );
		$prop->setValue( null, array() );
		Mockery::close();
		parent::tearDown();
	}

	public function test_build_post_type_choices_skips_excluded_slugs(): void {
		$post              = new \stdClass();
		$post->labels      = new \stdClass();
		$post->labels->name = 'Posts';

		$attachment              = new \stdClass();
		$attachment->labels      = new \stdClass();
		$attachment->labels->name = 'Media';

		$choices = $this->options->build_post_type_choices(
			array(
				'post'       => $post,
				'attachment' => $attachment,
				'snapshot'   => $post,
			)
		);

		$this->assertSame( array( 'post' => 'Posts' ), $choices );
	}

	public function test_get_render_schema_merges_post_type_objects(): void {
		Functions\expect( 'get_post_types' )->once()->andReturn(
			array(
				'post' => (object) array(
					'labels' => (object) array( 'name' => 'Posts' ),
				),
			)
		);

		$schema = $this->options->get_render_schema();
		$this->assertArrayHasKey( 'post', $schema['post_type']['options'] );
	}

	public function test_get_enabled_post_types_reads_manager_then_legacy(): void {
		$manager = Mockery::mock( Manager::class );
		$manager->shouldReceive( 'get_options' )->with( 'general' )->andReturn(
			array( 'post_type' => array( 'post' ) )
		);

		$ref = new \ReflectionClass( Manager::class );
		$prop = $ref->getProperty( 'instances' );
		$prop->setAccessible( true );
		$prop->setValue( null, array( Post_Type_Options::MANAGER_KEY => $manager ) );

		$this->assertSame( array( 'post' ), $this->options->get_enabled_post_types() );

		$prop->setValue( null, array() );
	}

	public function test_get_enabled_post_types_falls_back_to_legacy_option(): void {
		Functions\when( 'get_option' )->alias(
			static function ( string $key ) {
				if ( Post_Type_Options::LEGACY_OPTION === $key ) {
					return array( 'post_type' => array( 'page', 'snapshot' ) );
				}
				return false;
			}
		);

		$this->assertSame( array( 'page' ), $this->options->get_enabled_post_types() );
	}

	public function test_maybe_migrate_legacy_writes_when_needed(): void {
		Functions\expect( 'get_option' )
			->with( Post_Type_Options::MIGRATION_FLAG )
			->andReturn( false );
		Functions\expect( 'get_option' )
			->with( Post_Type_Options::LEGACY_OPTION )
			->andReturn( array( 'post_type' => array( 'page' ) ) );
		Functions\expect( 'update_option' )->once();
		Functions\when( 'clean_post_cache' )->justReturn( true );
		Functions\when( 'maybe_serialize' )->returnArg();

		$post = wa_test_wp_post( array( 'ID' => 500 ) );

		$manager = Mockery::mock( Manager::class );
		$manager->shouldReceive( 'get_post_by_page_id' )->with( 'general' )->andReturn( $post );
		$manager->shouldReceive( 'get_options' )->with( 'general' )->andReturn( array() );

		global $wpdb;
		$wpdb        = Mockery::mock( \stdClass::class );
		$wpdb->posts = 'wp_posts';
		$wpdb->shouldReceive( 'update' )->andReturn( 1 );

		$this->options->maybe_migrate_legacy( $manager );
		$this->assertTrue( true );
	}
}