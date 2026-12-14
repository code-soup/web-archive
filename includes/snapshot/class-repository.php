<?php
/**
 * Persistence for snapshot entities (legacy-compatible storage).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Snapshot;

use CodeSoup\Artifact\Abstract_Entity;
use CodeSoup\Artifact\Abstract_Entity_Repository;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Reads and writes snapshot CPT rows without changing legacy JSON shape.
 */
class Repository extends Abstract_Entity_Repository {

	protected function get_entity_class(): string {
		return Entity::class;
	}

	protected function get_constants_class(): string {
		return Constants::class;
	}

	/**
	 * Persist a new pending snapshot log entry.
	 *
	 * @param array<string, mixed> $source_post Sanitized source post document.
	 * @param array<string, mixed> $author      Sanitized author snapshot.
	 */
	public function insert_pending_log(
		int $captured_at,
		array $source_post,
		int $source_post_id,
		array $author,
		int $wp_user_id
	): int|\WP_Error {
		$entity = Entity::from_array(
			array(
				'captured_at'    => $captured_at,
				'source'         => $source_post,
				'author'         => $author,
				'source_post_id' => $source_post_id,
			)
		);

		return $this->save_legacy(
			$entity,
			array(
				'post_status'    => 'pending',
				'post_author'    => $wp_user_id,
				'post_parent'    => $source_post_id,
				'post_mime_type' => 'application/json',
			)
		);
	}

	public function find_by_id( int $id ): ?Entity {
		$entity = parent::find_by_id( $id );
		if ( ! $entity instanceof Entity ) {
			return null;
		}

		$post = get_post( $id );
		if ( $post instanceof \WP_Post ) {
			$entity->attach_wp_post( $post );
		}

		return $entity;
	}

	/**
	 * @param array<string, mixed> $query_args WP_Query arguments.
	 * @return list<Entity>
	 */
	public function find_for_rest_list( array $query_args = array() ): array {
		$entities = array();
		$defaults = array(
			'post_type'   => Constants::POST_TYPE,
			'post_status' => 'any',
			'orderby'     => 'date',
			'order'       => 'DESC',
		);

		$posts = $this->query->query( array_merge( $defaults, $query_args ) );
		if ( ! is_array( $posts ) ) {
			return array();
		}

		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}
			$entity = Entity::from_post( $post );
			$entity->attach_wp_post( $post );
			$entities[] = $entity;
		}

		return $entities;
	}

	/**
	 * @param array<string, mixed> $query_args WP_Query arguments.
	 * @return array{posts: list<\WP_Post>, pages: int, found: int}
	 */
	public function query_posts( array $query_args ): array {
		$defaults = array(
			'post_type'   => Constants::POST_TYPE,
			'post_status' => 'any',
			'orderby'     => 'date',
			'order'       => 'DESC',
		);

		$query = new \WP_Query( array_merge( $defaults, $query_args ) );

		return array(
			'posts' => is_array( $query->posts ) ? $query->posts : array(),
			'pages' => (int) $query->max_num_pages,
			'found' => (int) $query->found_posts,
		);
	}

	public function set_html_archive_guid( int $snapshot_id, string $guid ): void {
		global $wpdb;

		$wpdb->update(
			$wpdb->posts,
			array( 'guid' => $guid ),
			array( 'ID' => $snapshot_id ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public function mark_published( int $snapshot_id ): void {
		wp_update_post(
			array(
				'ID'          => $snapshot_id,
				'post_status' => 'publish',
			)
		);
	}

	/**
	 * Save using historic storage: post_content = source JSON, post_excerpt = author JSON.
	 *
	 * @param array<string, mixed> $post_overrides wp_insert_post / wp_update_post fields.
	 */
	public function save_legacy( Entity $entity, array $post_overrides = array() ): int|\WP_Error {
		$post_id = $entity->get_post_id();

		$postarr = array_merge(
			array(
				'post_type'    => Constants::POST_TYPE,
				'post_title'   => $entity->generate_title(),
				'post_name'    => $entity->generate_slug(),
				'post_content' => wp_json_encode( $entity->get_legacy_source_document() ),
				'post_excerpt' => wp_json_encode( $entity->get_legacy_author_snapshot() ),
			),
			$post_overrides
		);

		if ( $post_id > 0 ) {
			$postarr['ID'] = $post_id;
			$result        = wp_update_post( $postarr, true );
		} else {
			$result = wp_insert_post( $postarr, true );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$post_id = (int) $result;
		$entity->set_post_id( $post_id );
		$this->sync_searchable_meta( $post_id, $entity );

		return $post_id;
	}

	/**
	 * @param array<string, mixed> $post_overrides
	 */
	public function save( Abstract_Entity $entity, array $post_overrides = array() ) {
		if ( $entity instanceof Entity ) {
			return $this->save_legacy( $entity, $post_overrides );
		}

		return parent::save( $entity, $post_overrides );
	}
}
