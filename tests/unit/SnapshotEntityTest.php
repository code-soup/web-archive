<?php
/**
 * Snapshot entity tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use CodeSoup\WebArchive\Snapshot\Entity;
use PHPUnit\Framework\TestCase;

final class SnapshotEntityTest extends TestCase {

	public function test_from_post_decodes_legacy_json_shape(): void {
		$post              = $this->getMockBuilder( \WP_Post::class )->getMock();
		$post->ID          = 99;
		$post->post_type   = 'snapshot';
		$post->post_status = 'pending';
		$post->post_title  = '1700000001';
		$post->post_parent = 12;
		$post->post_content = wp_json_encode(
			array(
				'ID'         => 12,
				'post_title' => 'Page',
				'permalink'  => 'https://example.test/page/',
			)
		);
		$post->post_excerpt = wp_json_encode(
			array(
				'display_name' => 'Admin',
				'ID'           => 1,
			)
		);

		$entity = Entity::from_post( $post );
		$entity->attach_wp_post( $post );

		$this->assertSame( 99, $entity->get_post_id() );
		$this->assertSame( 12, $entity->get_source_post_id() );
		$this->assertSame( 'Page', $entity->get_source_post()['post_title'] );
		$this->assertSame( 'Admin', $entity->get_author()['display_name'] );
		$this->assertSame( 1700000001, $entity->get_captured_at() );
		$this->assertSame( '1700000001', $entity->generate_title() );
	}

	public function test_legacy_documents_exclude_schema_version_wrapper(): void {
		$entity = Entity::from_array(
			array(
				'captured_at' => 123,
				'source'      => array( 'ID' => 5, 'post_title' => 'X' ),
				'author'      => array( 'display_name' => 'Y' ),
			),
			array( 'post_id' => 0 )
		);

		$this->assertArrayHasKey( 'ID', $entity->get_legacy_source_document() );
		$this->assertArrayNotHasKey( 'schema_version', $entity->get_legacy_source_document() );
		$this->assertSame( 'Y', $entity->get_legacy_author_snapshot()['display_name'] );
	}
}