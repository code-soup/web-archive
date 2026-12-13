<?php
/**
 * Snapshot capture pipeline (log entry + HTML archive).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Snapshot;

use CodeSoup\WebArchive\Traits\HelpersTrait;
use CodeSoup\WebArchive\Utils\DOMNodeProcessor;
use GuzzleHttp\Client;
use voku\helper\HtmlDomParser;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Creates snapshot CPT rows and writes HTML under Storage_Paths.
 */
final class Capture_Service {

	use HelpersTrait;

	/** @var list<string> */
	private array $post_types;

	private Repository $repository;

	private Storage_Paths $storage_paths;

	private Client $http;

	/**
	 * @param list<string>         $post_types Enabled source post types.
	 * @param Client|null          $http       Optional HTTP client (tests).
	 */
	public function __construct( Repository $repository, Storage_Paths $storage_paths, array $post_types = array(), ?Client $http = null ) {
		$this->repository     = $repository;
		$this->storage_paths  = $storage_paths;
		$this->post_types     = array_values( $post_types );
		$this->http           = $http ?? new Client(
			array(
				'http_errors' => false,
			)
		);

		if ( ! defined( 'FS_CHMOD_DIR' ) ) {
			define( 'FS_CHMOD_DIR', ( 0755 & ~ umask() ) );
		}
		if ( ! defined( 'FS_CHMOD_FILE' ) ) {
			define( 'FS_CHMOD_FILE', ( 0644 & ~ umask() ) );
		}

		if ( ! class_exists( 'WP_Filesystem_Direct', false ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		}
	}

	public function create_log_entry( string $new_status, string $old_status, \WP_Post $post ): void {
		if ( ! in_array( $post->post_type, $this->post_types, true ) ) {
			return;
		}

		if ( 'publish' !== $new_status && 'publish' !== $old_status ) {
			return;
		}

		$time = (int) gmdate( 'U' );

		$user = wp_get_current_user();
		$name = empty( $user->display_name ) ? $user->user_login : $user->display_name;

		$_user = (array) $user->data;
		$_skip = array(
			'password',
			'user_url',
			'user_pass',
			'user_login',
			'user_email',
			'user_status',
			'user_nicename',
			'user_registered',
			'user_activation_key',
		);
		foreach ( $_skip as $key ) {
			unset( $_user[ $key ] );
		}

		$_post = (array) $post;
		$_skip = array(
			'comment_count',
			'comment_status',
			'filter',
			'ping_status',
			'pinged',
			'post_content_filtered',
			'post_mime_type',
			'post_password',
			'to_ping',
		);
		foreach ( $_skip as $key ) {
			unset( $_post[ $key ] );
		}

		$_post['old_status'] = $old_status;
		$_post['new_status'] = $new_status;
		$_post['permalink']  = home_url( wp_make_link_relative( get_permalink( (int) $_post['ID'] ) ) );

		$snapshot_id = $this->repository->insert_pending_log(
			$time,
			$_post,
			(int) $post->ID,
			$_user,
			(int) $user->ID
		);

		if ( is_wp_error( $snapshot_id ) ) {
			return;
		}

		if ( 'publish' === $new_status ) {
			wp_schedule_single_event( $time + 600, 'webarchive_create_snapshot', array( (int) $snapshot_id ) );
		}
	}

	public function do_snapshot( int $snapshot_id ): void {
		$entity = $this->repository->find_by_id( $snapshot_id );
		if ( ! $entity instanceof Entity ) {
			return;
		}

		$source = $entity->get_source_post();
		$post_id = (int) ( $source['ID'] ?? 0 );
		if ( $post_id <= 0 ) {
			return;
		}

		$dirs = $this->storage_paths->for_capture( $post_id, $entity->get_captured_at() ?: null );
		$this->storage_paths->ensure_directories( $dirs );

		$this->repository->set_html_archive_guid( $snapshot_id, $this->storage_paths->html_index_uri( $dirs ) );

		$fs = new \WP_Filesystem_Direct( '' );
		$this->save_to_disk( $post_id, $dirs, $fs );

		$_meta = wp_json_encode( get_post_meta( $post_id ) );
		$fs->put_contents( "{$dirs['json_path']}/meta.json", (string) $_meta );
		$fs->put_contents( "{$dirs['json_path']}/post.json", wp_json_encode( $entity->get_legacy_source_document() ) );

		$this->repository->mark_published( $snapshot_id );
	}

	/**
	 * @param array<string, mixed> $dirs
	 */
	private function save_to_disk( int $post_id, array $dirs, \WP_Filesystem_Direct $fs ): void {
		$permalink = home_url( wp_make_link_relative( get_permalink( $post_id ) ) );
		$headers   = array(
			'User-Agent' => "WPWebArchive/{$this->get_plugin_version()}",
			'X-WP-Nonce' => wp_create_nonce( 'create_snapshot' ),
		);

		$content = $this->http->request(
			'GET',
			$permalink,
			array(
				'headers' => $headers,
			)
		)->getBody()->getContents();

		$dom   = HtmlDomParser::str_get_html( $content );
		$nodes = $dom->find( 'link, script, img, source' );

		foreach ( $nodes as $node ) {
			if ( ! $node->hasAttribute( 'src' ) && ! $node->hasAttribute( 'href' ) ) {
				continue;
			}

			$updater = new DOMNodeProcessor( $node, $dirs, $fs );
			$updater->processNode();
		}

		$fs->put_contents( $this->storage_paths->html_index_path( $dirs ), $dom->save() );
	}
}