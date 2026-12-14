<?php
/**
 * Decode snapshot CPT storage into structured data for admin UI.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Snapshots;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Read-only view model for a snapshot post.
 */
final class Snapshot_Record {

	private \WP_Post $post;

	/** @var array<string, mixed> */
	private array $source_post;

	/** @var array<string, mixed> */
	private array $author;

	/**
	 * @param array<string, mixed> $source_post Decoded post_content JSON.
	 * @param array<string, mixed> $author      Decoded post_excerpt JSON.
	 */
	private function __construct( \WP_Post $post, array $source_post, array $author ) {
		$this->post        = $post;
		$this->source_post = $source_post;
		$this->author      = $author;
	}

	public static function from_post( \WP_Post $post ): ?self {
		if ( 'snapshot' !== $post->post_type ) {
			return null;
		}

		$source = json_decode( $post->post_content, true );
		$author = json_decode( $post->post_excerpt, true );

		if ( ! is_array( $source ) ) {
			$source = array();
		}
		if ( ! is_array( $author ) ) {
			$author = array();
		}

		return new self( $post, $source, $author );
	}

	public function get_post_id(): int {
		return (int) $this->post->ID;
	}

	public function get_status(): string {
		return (string) $this->post->post_status;
	}

	public function has_html_archive(): bool {
		return 'publish' === $this->post->post_status && ! empty( $this->post->guid );
	}

	public function get_html_url(): string {
		return (string) $this->post->guid;
	}

	/**
	 * @return array<string, string>
	 */
	public function get_field_values(): array {
		$parent_id = (int) ( $this->source_post['ID'] ?? $this->post->post_parent );
		$edit_link = $parent_id > 0
			? admin_url( 'post.php?post=' . $parent_id . '&action=edit' )
			: '';

		return array(
			'source_title'   => (string) ( $this->source_post['post_title'] ?? '' ),
			'source_type'    => (string) ( $this->source_post['post_type'] ?? '' ),
			'source_permalink' => (string) ( $this->source_post['permalink'] ?? '' ),
			'transition'     => $this->format_transition(),
			'captured_at'    => $this->format_captured_at(),
			'captured_by'    => (string) ( $this->author['display_name'] ?? '' ),
			'snapshot_status' => ucfirst( $this->get_status() ),
			'html_archive'   => $this->has_html_archive() ? $this->get_html_url() : '',
			'source_edit'    => $edit_link,
		);
	}

	/**
	 * Metabox-schema definition (read-only).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_schema(): array {
		return array(
			'source_title' => array(
				'type'       => 'text',
				'label'      => __( 'Source title', 'webarchive' ),
				'attributes' => array(
					'readonly' => 'readonly',
					'class'    => 'large-text',
				),
			),
			'source_type' => array(
				'type'       => 'text',
				'label'      => __( 'Post type', 'webarchive' ),
				'attributes' => array(
					'readonly' => 'readonly',
				),
			),
			'source_permalink' => array(
				'type'       => 'url',
				'label'      => __( 'Permalink at capture', 'webarchive' ),
				'attributes' => array(
					'readonly' => 'readonly',
					'class'    => 'large-text',
				),
			),
			'transition' => array(
				'type'       => 'text',
				'label'      => __( 'Status transition', 'webarchive' ),
				'attributes' => array(
					'readonly' => 'readonly',
				),
			),
			'captured_at' => array(
				'type'       => 'text',
				'label'      => __( 'Captured at', 'webarchive' ),
				'attributes' => array(
					'readonly' => 'readonly',
				),
			),
			'captured_by' => array(
				'type'       => 'text',
				'label'      => __( 'Captured by', 'webarchive' ),
				'attributes' => array(
					'readonly' => 'readonly',
				),
			),
			'snapshot_status' => array(
				'type'       => 'text',
				'label'      => __( 'Snapshot status', 'webarchive' ),
				'help'       => __( 'Pending: log only or HTML capture queued. Publish: HTML archive is available.', 'webarchive' ),
				'attributes' => array(
					'readonly' => 'readonly',
				),
			),
			'html_archive' => array(
				'type'       => 'url',
				'label'      => __( 'HTML archive', 'webarchive' ),
				'attributes' => array(
					'readonly' => 'readonly',
					'class'    => 'large-text',
				),
			),
			'source_edit' => array(
				'type'    => 'html',
				'content' => static function (): string {
					return '';
				},
			),
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public function get_render_schema(): array {
		$schema = self::get_schema();
		$values = $this->get_field_values();

		foreach ( array_keys( $schema ) as $key ) {
			if ( isset( $values[ $key ] ) ) {
				$schema[ $key ]['value'] = $values[ $key ];
			}
		}

		if ( ! empty( $values['source_edit'] ) ) {
			$schema['source_edit']['content'] = static function () use ( $values ): string {
				return sprintf(
					'<p><a class="button button-secondary" href="%s">%s</a></p>',
					esc_url( $values['source_edit'] ),
					esc_html__( 'Edit source post', 'webarchive' )
				);
			};
		} else {
			unset( $schema['source_edit'] );
		}

		if ( empty( $values['html_archive'] ) ) {
			$schema['html_archive']['help'] = __( 'HTML capture is not ready yet. Pending snapshots become available after the scheduled capture runs.', 'webarchive' );
		}

		return $schema;
	}

	private function format_transition(): string {
		$old = (string) ( $this->source_post['old_status'] ?? '' );
		$new = (string) ( $this->source_post['new_status'] ?? '' );

		if ( '' === $old && '' === $new ) {
			return '';
		}

		return sprintf( '%s → %s', $old, $new );
	}

	private function format_captured_at(): string {
		$timestamp = (int) $this->post->post_title;
		if ( $timestamp <= 0 ) {
			return (string) $this->post->post_date_gmt;
		}

		return gmdate( 'Y-m-d H:i:s', $timestamp ) . ' UTC';
	}
}