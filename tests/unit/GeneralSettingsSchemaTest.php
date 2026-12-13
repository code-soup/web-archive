<?php
/**
 * General settings schema file tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use CodeSoup\MetaboxSchema\Validator;
use PHPUnit\Framework\TestCase;

final class GeneralSettingsSchemaTest extends TestCase {

	public function test_validator_accepts_post_type_slug_list(): void {
		$schema = require dirname( __DIR__, 2 ) . '/includes/options/schemas/general-settings.php';

		$validator = new Validator();
		$result    = $validator->validate(
			array(
				'post_type' => array( 'post', 'page' ),
			),
			$schema
		);

		$this->assertFalse( $validator->has_errors() );
		$this->assertArrayHasKey( 'post_type', $result );
	}
}