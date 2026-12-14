<?php
/**
 * Minimal artifact entity for repository delegation tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

namespace CodeSoup\WebArchive\Tests\Fixtures;

use CodeSoup\Artifact\Abstract_Entity;
use CodeSoup\WebArchive\Snapshot\Constants;

final class Foreign_Entity extends Abstract_Entity {

	protected function get_constants_class(): string {
		return Constants::class;
	}

	public static function from_array( array $input, array $options = array() ): static {
		$entity = new self();
		$entity->set_post_id( (int) ( $options['post_id'] ?? 0 ) );
		$entity->set_data( $input );
		return $entity;
	}

	public static function from_post( \WP_Post $post ): static {
		return self::from_array( array() );
	}

	public function set_data( array $input ): void {
		$this->data = $input;
	}

	public function generate_title(): string {
		return 'fixture';
	}

	public function generate_slug(): string {
		return 'fixture';
	}

	public function to_list_snapshot(): array {
		return array( 'display_name' => 'fixture' );
	}

	public function get_searchable_meta(): array {
		return array();
	}

	public function validate_domain(): void {
	}
}