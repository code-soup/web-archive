<?php
/**
 * Snapshot record coverage tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use Brain\Monkey\Functions;
use CodeSoup\WebArchive\Snapshots\Snapshot_Record;
use CodeSoup\WebArchive\Tests\TestCase;

final class SnapshotRecordCoverageTest extends TestCase {

	public function test_has_html_archive_when_published_with_guid(): void {
		$post = wa_test_wp_post(
			array(
				'ID'           => 1,
				'post_type'    => 'snapshot',
				'post_status'  => 'publish',
				'post_title'   => '1700000000',
				'post_parent'  => 2,
				'guid'         => 'https://example.test/html/index.html',
				'post_content' => json_encode( array( 'ID' => 2, 'post_title' => 'Src' ) ),
				'post_excerpt' => json_encode( array( 'display_name' => 'A' ) ),
			)
		);

		$record = Snapshot_Record::from_post( $post );
		$this->assertInstanceOf( Snapshot_Record::class, $record );
		$this->assertTrue( $record->has_html_archive() );
	}

	public function test_render_schema_includes_edit_link_and_pending_help(): void {
		Functions\expect( 'admin_url' )->andReturn( 'https://example.test/wp-admin/post.php' );
		Functions\when( 'esc_html__' )->returnArg( 1 );
		Functions\when( '__' )->returnArg( 1 );

		$post = wa_test_wp_post(
			array(
				'ID'            => 1,
				'post_type'     => 'snapshot',
				'post_status'   => 'pending',
				'post_title'    => '0',
				'post_parent'   => 2,
				'post_date_gmt' => '2024-01-01 00:00:00',
				'post_content'  => json_encode(
					array(
						'ID'         => 2,
						'post_title' => 'Src',
						'old_status' => 'draft',
						'new_status' => 'publish',
					)
				),
				'post_excerpt'  => json_encode( array( 'display_name' => 'A' ) ),
			)
		);

		$record = Snapshot_Record::from_post( $post );
		$schema = $record->get_render_schema();

		$this->assertArrayHasKey( 'source_edit', $schema );
		$this->assertStringContainsString( 'Edit source post', (string) $schema['source_edit']['content']() );
		$this->assertArrayHasKey( 'html_archive', $schema );
		$this->assertStringContainsString( 'not ready', (string) $schema['html_archive']['help'] );
	}
}