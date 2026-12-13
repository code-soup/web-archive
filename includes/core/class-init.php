<?php
/**
 * Core plugin hooks (snapshots, CPT, admin menu).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Core;

use CodeSoup\WebArchive\Options\Post_Type_Options;
use CodeSoup\WebArchive\Snapshot\Capture_Service;
use CodeSoup\WebArchive\Snapshot\Constants;
use CodeSoup\WebArchive\Snapshot\Repository;
use CodeSoup\WebArchive\Traits\HelpersTrait;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Registers snapshot post type, menus, and capture hooks.
 */
class Init {

	use HelpersTrait;

	private Hooker $hooker;

	private Post_Type_Options $post_type_options;

	private Capture_Service $capture_service;

	private Repository $snapshot_repository;

	public function __construct(
		Hooker $hooker,
		Post_Type_Options $post_type_options,
		Capture_Service $capture_service,
		Repository $snapshot_repository
	) {
		$this->hooker                = $hooker;
		$this->post_type_options     = $post_type_options;
		$this->capture_service       = $capture_service;
		$this->snapshot_repository   = $snapshot_repository;

		$this->hooker->add_action( 'init', $this );
		$this->hooker->add_action( 'admin_menu', $this );
		$this->hooker->add_action( 'transition_post_status', $this, 'transition_post_status', 10, 3 );
		$this->hooker->add_action( 'webarchive_create_snapshot', $this, 'webarchive_create_snapshot', 10, 3 );
		$this->hooker->add_action( 'rest_api_init', $this );
	}

	public function rest_api_init(): void {
		$rest = new SnapshotController( $this->snapshot_repository );
		$rest->register_routes();
	}

	public function transition_post_status( $new_status, $old_status, $post ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( empty( $post ) ) {
			return;
		}

		$this->capture_service->create_log_entry( $new_status, $old_status, $post );
	}

	public function webarchive_create_snapshot( $snapshot_id ): void {
		if ( empty( $snapshot_id ) ) {
			return;
		}

		$this->capture_service->do_snapshot( (int) $snapshot_id );
	}

	public function init(): void {
		register_post_type( Constants::POST_TYPE, Constants::get_post_type_args() );
	}

	public function admin_menu(): void {
		add_menu_page(
			'Web Archive',
			'Web Archive',
			'manage_snapshots',
			'web-archive',
			array( $this, 'render_dashboard' ),
			'dashicons-welcome-view-site'
		);

		add_submenu_page(
			'web-archive',
			'Dashboard',
			'Dashboard',
			'manage_webarchive',
			'web-archive',
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			'web-archive',
			__( 'All Snapshots', 'webarchive' ),
			__( 'All Snapshots', 'webarchive' ),
			'manage_snapshots',
			'wa-snapshot-list',
			array( $this, 'redirect_snapshot_list' )
		);
	}

	public function redirect_snapshot_list(): void {
		wp_safe_redirect( admin_url( 'edit.php?post_type=snapshot' ) );
		exit;
	}

	public function render_dashboard(): void {
		printf( '<div id="web-archive-app" data-theme="light"></div>' );
	}

	public static function capabilities_setup(): void {
		$admin_caps = array(
			'edit_snapshot',
			'read_snapshot',
			'delete_snapshot',
			'edit_snapshots',
			'edit_others_snapshots',
			'publish_snapshots',
			'read_private_snapshots',
			'delete_snapshots',
			'delete_private_snapshots',
			'delete_published_snapshots',
			'delete_others_snapshots',
			'edit_private_snapshots',
			'edit_published_snapshots',
			'manage_snapshots',
			'manage_webarchive',
		);

		add_role( 'compliance_admin', 'Compliance Admin', $admin_caps );

		$manager_caps = array(
			'edit_snapshot',
			'read_snapshot',
			'manage_snapshots',
		);

		add_role( 'compliance_manager', 'Compliance Manager', $manager_caps );

		$admin_role = get_role( 'administrator' );

		if ( $admin_role ) {
			foreach ( $admin_caps as $cap ) {
				$admin_role->add_cap( $cap );
			}
		}
	}
}