<?php
/**
 * Snapshot repository tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use Brain\Monkey\Functions;
use CodeSoup\WebArchive\Snapshot\Entity;
use CodeSoup\WebArchive\Snapshot\Repository;
use CodeSoup\WebArchive\Tests\Fixtures\Foreign_Entity;
use CodeSoup\WebArchive\Tests\TestCase;
use Mockery;

final class SnapshotRepositoryTest extends TestCase {

	protected function tearDown(): void {
		Mockery::close();
		parent::tearDown();
	}

	public function test_insert_pending_log_persists_pending_row(): void {
		Functions\expect( 'wp_insert_post' )->once()->andReturn( 100 );
		Functions\expect( 'is_wp_error' )->andReturn( false );
		Functions\expect( 'update_post_meta' )->andReturn( true );

		$query = Mockery::mock( \WP_Query::class );
		$repo  = new Repository( $query );

		$result = $repo->insert_pending_log(
			1700000001,
			array( 'ID' => 12, 'post_title' => 'Page' ),
			12,
			array( 'display_name' => 'Admin' ),
			9
		);

		$this->assertSame( 100, $result );
	}

	public function test_find_for_rest_list_skips_non_posts(): void {
		$post = wa_test_wp_post(
			array(
				'ID'           => 1,
				'post_type'    => 'snapshot',
				'post_title'   => '99',
				'post_parent'  => 5,
				'post_content' => json_encode( array( 'ID' => 5, 'post_title' => 'Src' ) ),
				'post_excerpt' => json_encode( array( 'display_name' => 'A' ) ),
			)
		);

		$query = Mockery::mock( \WP_Query::class );
		$query->shouldReceive( 'query' )->once()->andReturn( array( $post, 'invalid', null ) );

		$repo     = new Repository( $query );
		$entities = $repo->find_for_rest_list();

		$this->assertCount( 1, $entities );
		$this->assertInstanceOf( Entity::class, $entities[0] );
	}

	public function test_query_posts_returns_array_shape(): void {
		$repo   = new Repository();
		$result = $repo->query_posts( array( 'posts_per_page' => 1 ) );

		$this->assertArrayHasKey( 'posts', $result );
		$this->assertArrayHasKey( 'pages', $result );
		$this->assertArrayHasKey( 'found', $result );
		$this->assertIsArray( $result['posts'] );
	}

	public function test_save_legacy_inserts_new_post(): void {
		Functions\expect( 'wp_insert_post' )->once()->andReturn( 55 );
		Functions\expect( 'is_wp_error' )->andReturn( false );
		Functions\expect( 'update_post_meta' )->andReturn( true );

		$repo = new Repository();

		$entity = Entity::from_array(
			array(
				'captured_at'    => 123,
				'source'         => array( 'ID' => 7, 'post_title' => 'Hello' ),
				'author'         => array( 'display_name' => 'User' ),
				'source_post_id' => 7,
			)
		);

		$id = $repo->save_legacy( $entity, array( 'post_status' => 'pending' ) );
		$this->assertSame( 55, $id );
		$this->assertSame( 55, $entity->get_post_id() );
	}

	public function test_save_legacy_updates_existing_post(): void {
		Functions\expect( 'wp_update_post' )->once()->andReturn( 77 );
		Functions\expect( 'is_wp_error' )->andReturn( false );
		Functions\expect( 'update_post_meta' )->andReturn( true );

		$repo = new Repository();

		$entity = Entity::from_array(
			array(
				'captured_at'    => 123,
				'source'         => array( 'ID' => 7, 'post_title' => 'Hello' ),
				'author'         => array( 'display_name' => 'User' ),
				'source_post_id' => 7,
			),
			array( 'post_id' => 77 )
		);

		$id = $repo->save_legacy( $entity );
		$this->assertSame( 77, $id );
	}

	public function test_save_delegates_non_snapshot_entity_to_parent(): void {
		Functions\when( 'wp_json_encode' )->alias(
			static function ( $data, $options = 0, $depth = 512 ) {
				return json_encode( $data, $options, $depth );
			}
		);
		Functions\expect( 'wp_insert_post' )->once()->andReturn( 1 );
		Functions\expect( 'is_wp_error' )->andReturn( false );
		Functions\expect( 'update_post_meta' )->andReturn( true );

		$repo   = new Repository();
		$result = $repo->save( Foreign_Entity::from_array( array( 'note' => 'x' ) ) );
		$this->assertSame( 1, $result );
	}

	public function test_find_by_id_attaches_wp_post(): void {
		$post = wa_test_wp_post(
			array(
				'ID'           => 10,
				'post_type'    => 'snapshot',
				'post_title'   => '1',
				'post_parent'  => 2,
				'post_content' => json_encode( array( 'ID' => 2 ) ),
				'post_excerpt' => json_encode( array( 'display_name' => 'X' ) ),
			)
		);

		Functions\expect( 'get_post' )->with( 10 )->andReturn( $post );

		$repo   = new Repository();
		$entity = $repo->find_by_id( 10 );

		$this->assertInstanceOf( Entity::class, $entity );
		$this->assertSame( $post, $entity->get_wp_post() );
	}

	public function test_mark_published_and_set_guid_delegate_to_wp(): void {
		Functions\expect( 'wp_update_post' )->once()->andReturn( 1 );

		global $wpdb;
		$wpdb        = Mockery::mock( \stdClass::class );
		$wpdb->posts = 'wp_posts';
		$wpdb->shouldReceive( 'update' )->once()->andReturn( 1 );

		$repo = new Repository();
		$repo->set_html_archive_guid( 5, 'https://example.test/archive/index.html' );
		$repo->mark_published( 5 );

		$this->assertTrue( true );
	}
}