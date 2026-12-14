<?php
/**
 * Identifiers and projections for the snapshot custom post type.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Snapshot;

use CodeSoup\Artifact\Contracts\Entity_Constants_Interface;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Snapshot CPT constants (Artifact layout).
 */
final class Constants implements Entity_Constants_Interface {

	public const POST_TYPE      = 'snapshot';
	public const SCHEMA_VERSION = 1;

	public static function searchable_meta_map(): array {
		return array(
			'wa_source_post_id' => 'source_post_id',
		);
	}

	/**
	 * @return list<string>
	 */
	public static function list_snapshot_keys(): array {
		return array( 'display_name', 'ID' );
	}

	public static function get_labels(): array {
		return array(
			'post_type_singular' => __( 'Snapshot', 'webarchive' ),
			'post_type_plural'   => __( 'Snapshots', 'webarchive' ),
		);
	}

	/**
	 * Args for register_post_type().
	 *
	 * @return array<string, mixed>
	 */
	public static function get_post_type_args(): array {
		$labels = array(
			'name'               => self::get_labels()['post_type_plural'],
			'singular_name'      => self::get_labels()['post_type_singular'],
			'add_new'            => _x( 'Add New Snapshot', 'Add new item', 'webarchive' ),
			'add_new_item'       => __( 'Add New Snapshot', 'webarchive' ),
			'edit_item'          => __( 'Edit Snapshot', 'webarchive' ),
			'new_item'           => __( 'New Snapshot', 'webarchive' ),
			'view_item'          => __( 'View Snapshot', 'webarchive' ),
			'search_items'       => __( 'Search Snapshots', 'webarchive' ),
			'not_found'          => __( 'No snapshots found', 'webarchive' ),
			'not_found_in_trash' => __( 'No snapshots found in Trash', 'webarchive' ),
			'parent_item_colon'  => __( 'Parent Snapshot:', 'webarchive' ),
			'menu_name'          => self::get_labels()['post_type_plural'],
		);

		return array(
			'labels'              => $labels,
			'hierarchical'        => false,
			'description'         => _x( 'HTML archive log entry', 'Post type description', 'webarchive' ),
			'taxonomies'          => array(),
			'public'              => true,
			'show_ui'             => true,
			'show_in_menu'        => false,
			'show_in_admin_bar'   => false,
			'menu_position'       => null,
			'menu_icon'           => 'dashicons-welcome-view-site',
			'show_in_nav_menus'   => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => false,
			'has_archive'         => false,
			'query_var'           => true,
			'show_in_rest'        => false,
			'can_export'          => false,
			'rewrite'             => false,
			'capability_type'     => 'snapshot',
		);
	}
}
