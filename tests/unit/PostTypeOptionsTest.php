<?php
/**
 * Post type options unit tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Unit;

use Brain\Monkey\Functions;
use CodeSoup\WebArchive\Options\Post_Type_Options;
use CodeSoup\WebArchive\Tests\TestCase;

final class PostTypeOptionsTest extends TestCase {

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

	public function test_sanitize_post_type_slugs_filters_invalid_and_excluded(): void {
		$slugs = $this->options->sanitize_post_type_slugs(
			array(
				'post',
				'snapshot',
				'attachment',
				'',
				123,
				' custom-type ',
				'post',
			),
			array( 'post', 'page', 'custom-type' )
		);

		$this->assertSame( array( 'post', 'custom-type' ), $slugs );
	}

	public function test_extract_legacy_post_types_reads_wa_general_shape(): void {
		$legacy = array(
			'post_type' => array( 'page', 'snapshot', 'post' ),
		);

		$this->assertSame(
			array( 'page', 'post' ),
			$this->options->extract_legacy_post_types( $legacy )
		);
	}

	public function test_extract_enabled_post_types_reads_options_array(): void {
		$data = array(
			'post_type' => array( 'post', '!!!', 'page' ),
		);

		$this->assertSame(
			array( 'post', 'page' ),
			$this->options->extract_enabled_post_types( $data )
		);
	}

	public function test_get_base_schema_declares_checkbox_group(): void {
		$schema = $this->options->get_base_schema();

		$this->assertArrayHasKey( 'post_type', $schema );
		$this->assertSame( 'checkbox_group', $schema['post_type']['type'] );
	}
}