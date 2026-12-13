<?php
/**
 * Additional snapshot entity coverage.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use CodeSoup\WebArchive\Snapshot\Entity;
use PHPUnit\Framework\TestCase;

final class SnapshotEntityCoverageTest extends TestCase {

	public function test_from_post_handles_schema_version_payload(): void {
		$post = $this->getMockBuilder( \WP_Post::class )->getMock();
		$post->ID           = 1;
		$post->post_type    = 'snapshot';
		$post->post_content = wp_json_encode(
			array(
				'schema_version' => 1,
				'source'         => array( 'ID' => 3 ),
				'author'         => array( 'display_name' => 'A' ),
				'captured_at'    => 9,
			)
		);

		$entity = Entity::from_post( $post );
		$this->assertSame( 9, $entity->get_captured_at() );
	}

	public function test_setters_coerce_invalid_shapes(): void {
		$entity = Entity::from_array(
			array(
				'captured_at'    => 0,
				'source'         => 'not-array',
				'author'         => null,
				'source_post_id' => 4,
			)
		);

		$this->assertSame( array(), $entity->get_source_post() );
		$this->assertSame( array(), $entity->get_author() );
		$this->assertMatchesRegularExpression( '/^\d+$/', $entity->generate_title() );
	}

	public function test_validate_domain_records_missing_source(): void {
		$entity = Entity::from_array(
			array(
				'captured_at' => 1,
				'source'      => array(),
				'author'      => array(),
			)
		);
		$entity->validate_domain();
		$this->assertTrue( $entity->has_validation_errors() );
	}

	public function test_list_snapshot_and_search_meta(): void {
		$entity = Entity::from_array(
			array(
				'captured_at'    => 1,
				'source'         => array( 'ID' => 8 ),
				'author'         => array( 'display_name' => 'N', 'ID' => 2, 'extra' => 'x' ),
				'source_post_id' => 8,
			)
		);

		$this->assertSame( array( 'display_name' => 'N', 'ID' => 2 ), $entity->to_list_snapshot() );
		$this->assertSame( array( 'source_post_id' => 8 ), $entity->get_searchable_meta() );

		$empty = Entity::from_array(
			array(
				'captured_at' => 1,
				'source'      => array(),
				'author'      => array(),
			)
		);
		$this->assertSame( array(), $empty->get_searchable_meta() );
	}

	public function test_post_status_and_archive_url_from_wp_post(): void {
		$post = $this->getMockBuilder( \WP_Post::class )->getMock();
		$post->post_status = 'publish';
		$post->guid        = 'https://example.test/snap/index.html';

		$entity = Entity::from_array(
			array(
				'captured_at' => 1,
				'source'      => array( 'ID' => 1 ),
				'author'      => array(),
			)
		);
		$entity->attach_wp_post( $post );

		$this->assertSame( 'publish', $entity->get_post_status() );
		$this->assertSame( 'https://example.test/snap/index.html', $entity->get_html_archive_url() );
	}
}