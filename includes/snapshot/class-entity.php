<?php
/**
 * Snapshot domain entity (legacy JSON on snapshot posts).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Snapshot;

use CodeSoup\Artifact\Abstract_Entity;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * One snapshot log row: source post JSON in post_content, author in post_excerpt.
 */
final class Entity extends Abstract_Entity {

	/**
	 * WordPress post row for HTML guid / status (not encoded in JSON).
	 */
	private ?\WP_Post $wp_post = null;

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
		$content = trim( (string) $post->post_content );
		$data    = array();

		if ( '' !== $content ) {
			$decoded = json_decode( $content, true, 512 );
			if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
				$data = $decoded;
			}
		}

		$entity = new self();
		$entity->set_post_id( (int) $post->ID );
		$entity->wp_post = $post;

		if ( isset( $data['schema_version'] ) ) {
			unset( $data['schema_version'] );
			$entity->set_data( $data );
			return $entity;
		}

		$author  = array();
		$excerpt = trim( (string) $post->post_excerpt );
		if ( '' !== $excerpt ) {
			$decoded_author = json_decode( $excerpt, true );
			if ( is_array( $decoded_author ) ) {
				$author = $decoded_author;
			}
		}

		$entity->set_data(
			array(
				'captured_at'    => (int) $post->post_title,
				'source'         => $data,
				'author'         => $author,
				'source_post_id' => (int) $post->post_parent,
			)
		);

		return $entity;
	}

	public function attach_wp_post( \WP_Post $post ): void {
		$this->wp_post = $post;
	}

	public function get_wp_post(): ?\WP_Post {
		return $this->wp_post;
	}

	public function set_data( array $input ): void {
		$source = $input['source'] ?? array();
		if ( ! is_array( $source ) ) {
			$source = array();
		}

		$author = $input['author'] ?? array();
		if ( ! is_array( $author ) ) {
			$author = array();
		}

		$source_post_id = (int) ( $input['source_post_id'] ?? ( $source['ID'] ?? 0 ) );

		$this->data = array(
			'captured_at'    => (int) ( $input['captured_at'] ?? 0 ),
			'source'         => $source,
			'author'         => $author,
			'source_post_id' => $source_post_id,
		);
	}

	public function generate_title(): string {
		$captured = (int) ( $this->data['captured_at'] ?? 0 );
		if ( $captured > 0 ) {
			return (string) $captured;
		}

		return (string) gmdate( 'U' );
	}

	public function generate_slug(): string {
		return $this->generate_title();
	}

	public function to_list_snapshot(): array {
		$author = $this->data['author'] ?? array();
		if ( ! is_array( $author ) ) {
			return array();
		}

		return $this->pick_data_keys_from( $author, Constants::list_snapshot_keys() );
	}

	public function get_searchable_meta(): array {
		$id = (int) ( $this->data['source_post_id'] ?? 0 );
		if ( $id <= 0 ) {
			return array();
		}

		return array(
			'source_post_id' => $id,
		);
	}

	public function validate_domain(): void {
		$source = $this->data['source'] ?? array();
		if ( empty( $source['ID'] ) ) {
			$message = __( 'Source post is required.', 'webarchive' );
			if ( ! is_string( $message ) || '' === $message ) {
				$message = 'Source post is required.';
			}
			$this->add_domain_error( 'source', $message );
		}
	}

	/**
	 * Legacy on-disk post_content JSON (source post fields only).
	 *
	 * @return array<string, mixed>
	 */
	public function get_legacy_source_document(): array {
		$source = $this->data['source'] ?? array();
		return is_array( $source ) ? $source : array();
	}

	/**
	 * Legacy post_excerpt JSON (author snapshot).
	 *
	 * @return array<string, mixed>
	 */
	public function get_legacy_author_snapshot(): array {
		$author = $this->data['author'] ?? array();
		return is_array( $author ) ? $author : array();
	}

	public function get_source_post_id(): int {
		return (int) ( $this->data['source_post_id'] ?? 0 );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_source_post(): array {
		$source = $this->data['source'] ?? array();
		return is_array( $source ) ? $source : array();
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_author(): array {
		$author = $this->data['author'] ?? array();
		return is_array( $author ) ? $author : array();
	}

	public function get_captured_at(): int {
		return (int) ( $this->data['captured_at'] ?? 0 );
	}

	public function get_post_status(): string {
		if ( $this->wp_post instanceof \WP_Post ) {
			return (string) $this->wp_post->post_status;
		}
		return 'pending';
	}

	public function get_html_archive_url(): string {
		if ( $this->wp_post instanceof \WP_Post ) {
			return (string) $this->wp_post->guid;
		}
		return '';
	}

	/**
	 * @param list<string> $keys
	 * @return array<string, mixed>
	 */
	private function pick_data_keys_from( array $data, array $keys ): array {
		$result = array();
		foreach ( $keys as $key ) {
			if ( array_key_exists( $key, $data ) ) {
				$result[ $key ] = $data[ $key ];
			}
		}
		return $result;
	}
}
