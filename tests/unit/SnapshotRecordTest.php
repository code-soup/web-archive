<?php
/**
 * Snapshot record view-model tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use CodeSoup\WebArchive\Snapshots\Snapshot_Record;
use PHPUnit\Framework\TestCase;

final class SnapshotRecordTest extends TestCase {

	public function test_from_post_returns_null_for_other_post_types(): void {
		$post = $this->getMockBuilder( \WP_Post::class )->getMock();
		$post->post_type = 'post';

		$this->assertNull( Snapshot_Record::from_post( $post ) );
	}

	public function test_get_render_schema_includes_decoded_fields(): void {
		$post              = $this->getMockBuilder( \WP_Post::class )->getMock();
		$post->ID          = 42;
		$post->post_type   = 'snapshot';
		$post->post_status = 'pending';
		$post->post_title  = '1700000000';
		$post->post_parent = 7;
		$post->guid        = 'https://example.test/snapshots/index.html';
		$post->post_content = wp_json_encode(
			array(
				'ID'          => 7,
				'post_title'  => 'Hello',
				'post_type'   => 'page',
				'permalink'   => 'https://example.test/hello/',
				'old_status'  => 'draft',
				'new_status'  => 'publish',
			)
		);
		$post->post_excerpt = wp_json_encode(
			array(
				'display_name' => 'Editor',
			)
		);

		$record = Snapshot_Record::from_post( $post );
		$this->assertInstanceOf( Snapshot_Record::class, $record );

		$schema = $record->get_render_schema();
		$this->assertSame( 'Hello', $schema['source_title']['value'] );
		$this->assertSame( 'page', $schema['source_type']['value'] );
		$this->assertSame( 'draft → publish', $schema['transition']['value'] );
		$this->assertSame( 'Editor', $schema['captured_by']['value'] );
	}

	public function test_get_schema_declares_read_only_text_fields(): void {
		$schema = Snapshot_Record::get_schema();
		$this->assertSame( 'text', $schema['source_title']['type'] );
		$this->assertSame( 'readonly', $schema['source_title']['attributes']['readonly'] );
	}
}