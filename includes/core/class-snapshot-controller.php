<?php
/**
 * REST API for snapshot listing (dashboard).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Core;

use CodeSoup\WebArchive\Snapshot\Repository;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Read-only snapshot collection endpoint for the React manager.
 */
class SnapshotController {

	private Repository $repository;

	public function __construct( ?Repository $repository = null ) {
		$this->repository = $repository ?? new Repository();
	}

	public function register_routes(): void {
		register_rest_route(
			'web-archive/v1',
			'/snapshots',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
					'args'                => $this->get_collection_params(),
				),
			)
		);
	}

	public function get_items( \WP_REST_Request $request ) {
		$params = $request->get_params();

		$post_status = 'pending';
		if ( ! empty( $params['status'] ) && 'any' !== $params['status'] ) {
			$post_status = sanitize_key( (string) $params['status'] );
		}

		$args = array(
			'paged'          => empty( $params['page'] ) ? 1 : (int) $params['page'],
			'posts_per_page' => empty( $params['per_page'] ) ? 15 : (int) $params['per_page'],
			'post_type'      => 'snapshot',
			'post_status'    => $post_status,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( ! empty( $params['search'] ) ) {
			$args['s']           = sanitize_text_field( (string) $params['search'] );
			$args['post_status'] = 'any';
		}

		$result = $this->repository->query_posts( $args );

		$data = array(
			'posts' => array(),
			'pages' => $result['pages'],
			'found' => $result['found'],
		);

		foreach ( $result['posts'] as $wp_post ) {
			if ( ! $wp_post instanceof \WP_Post ) {
				continue;
			}

			$data['posts'][] = array(
				'id'     => $wp_post->ID,
				'time'   => $wp_post->post_title,
				'url'    => $wp_post->guid,
				'status' => $wp_post->post_status,
				'post'   => json_decode( $wp_post->post_content, true ),
				'user'   => json_decode( $wp_post->post_excerpt, true ),
			);
		}

		return rest_ensure_response( $data );
	}

	public function get_items_permissions_check( \WP_REST_Request $request ): bool { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$wp_user = wp_get_current_user();

		if ( ! empty( $wp_user->ID ) ) {
			return $wp_user->has_cap( 'manage_snapshots' );
		}

		return false;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public function get_collection_params(): array {
		return array(
			'page'     => array(
				'description'       => 'Current page of the collection.',
				'type'              => 'integer',
				'minimum'           => 1,
				'default'           => 1,
				'sanitize_callback' => 'absint',
			),
			'per_page' => array(
				'description'       => 'Maximum number of items to be returned in result set.',
				'type'              => 'integer',
				'minimum'           => 1,
				'default'           => 15,
				'sanitize_callback' => 'absint',
			),
			'search'   => array(
				'description'       => 'Limit results to those matching a string.',
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'status'   => array(
				'description'       => 'Snapshot post status (pending, publish, or any).',
				'type'              => 'string',
				'default'           => 'pending',
				'sanitize_callback' => 'sanitize_key',
			),
		);
	}
}
