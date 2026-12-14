<?php
/**
 * Snapshot constants tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use CodeSoup\WebArchive\Snapshot\Constants;
use PHPUnit\Framework\TestCase;

final class SnapshotConstantsTest extends TestCase {

	public function test_searchable_meta_map_and_list_keys(): void {
		$this->assertSame(
			array( 'wa_source_post_id' => 'source_post_id' ),
			Constants::searchable_meta_map()
		);
		$this->assertSame( array( 'display_name', 'ID' ), Constants::list_snapshot_keys() );
	}

	public function test_post_type_args_include_snapshot_caps(): void {
		$args = Constants::get_post_type_args();
		$this->assertSame( 'snapshot', Constants::POST_TYPE );
		$this->assertSame( 'snapshot', $args['capability_type'] );
		$this->assertFalse( $args['publicly_queryable'] );
	}
}