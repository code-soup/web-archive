<?php
/**
 * General settings: enabled post types for snapshots.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Options;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Reads, sanitizes, and migrates post-type enablement options.
 */
class Post_Type_Options {

	public const MANAGER_KEY     = 'web_archive';

	public const PAGE_ID         = 'general';

	public const LEGACY_OPTION   = 'wa_general';

	public const MIGRATION_FLAG  = 'wa_options_migrated_v1';

	public const FORM_PREFIX     = 'wa_general_settings';

	/** @var array<int, string> */
	private const EXCLUDED_TYPES = array( 'attachment', 'snapshot' );

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public function get_base_schema(): array {
		return require __DIR__ . '/schemas/general-settings.php';
	}

	/**
	 * Build checkbox_group choices from post type objects.
	 *
	 * @param array<string, \WP_Post_Type> $types
	 * @return array<string, string>
	 */
	public function build_post_type_choices( array $types ): array {
		$choices = array();

		foreach ( $types as $name => $object ) {
			if ( in_array( $name, self::EXCLUDED_TYPES, true ) ) {
				continue;
			}

			$choices[ $name ] = $object->labels->name;
		}

		return $choices;
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	public function get_render_schema(): array {
		$schema = $this->get_base_schema();

		if ( function_exists( 'get_post_types' ) ) {
			$types = get_post_types(
				array( 'publicly_queryable' => true ),
				'objects'
			);

			if ( is_array( $types ) ) {
				$schema['post_type']['options'] = $this->build_post_type_choices( $types );
			}
		}

		return $schema;
	}

	/**
	 * Normalize stored or submitted post type slugs.
	 *
	 * @param mixed              $slugs     Raw list.
	 * @param array<int, string> $allowed   Optional allow-list.
	 * @return array<int, string>
	 */
	public function sanitize_post_type_slugs( $slugs, array $allowed = array() ): array {
		if ( ! is_array( $slugs ) ) {
			return array();
		}

		$clean = array();

		foreach ( $slugs as $slug ) {
			if ( ! is_string( $slug ) ) {
				continue;
			}

			$key = sanitize_key( $slug );

			if ( ! is_string( $key ) || '' === $key ) {
				continue;
			}

			if ( in_array( $key, self::EXCLUDED_TYPES, true ) ) {
				continue;
			}

			if ( $allowed && ! in_array( $key, $allowed, true ) ) {
				continue;
			}

			$clean[] = $key;
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * @param mixed $legacy Value from get_option( wa_general ).
	 * @return array<int, string>
	 */
	public function extract_legacy_post_types( $legacy ): array {
		if ( ! is_array( $legacy ) || ! isset( $legacy['post_type'] ) ) {
			return array();
		}

		return $this->sanitize_post_type_slugs( $legacy['post_type'] );
	}

	/**
	 * @param array<string, mixed> $options Options page data.
	 * @return array<int, string>
	 */
	public function extract_enabled_post_types( array $options ): array {
		return $this->sanitize_post_type_slugs( $options['post_type'] ?? array() );
	}

	/**
	 * Enabled post types for snapshot capture.
	 *
	 * @return array<int, string>
	 */
	public function get_enabled_post_types(): array {
		$manager = \CodeSoup\Options\Manager::get( self::MANAGER_KEY );

		if ( $manager ) {
			$options = $manager->get_options( self::PAGE_ID );
			$slugs   = $this->extract_enabled_post_types( $options );

			if ( $slugs ) {
				return $slugs;
			}
		}

		$legacy = get_option( self::LEGACY_OPTION );
		return $this->extract_legacy_post_types( $legacy );
	}

	/**
	 * One-time migration from wp_options `wa_general` into codesoup/options storage.
	 */
	public function maybe_migrate_legacy( \CodeSoup\Options\Manager $manager ): void {
		if ( get_option( self::MIGRATION_FLAG ) ) {
			return;
		}

		$legacy = get_option( self::LEGACY_OPTION );
		if ( false === $legacy ) {
			update_option( self::MIGRATION_FLAG, 1, false );
			return;
		}

		$slugs = $this->extract_legacy_post_types( $legacy );
		$post  = $manager->get_post_by_page_id( self::PAGE_ID );

		if ( ! $post ) {
			return;
		}

		$existing = $manager->get_options( self::PAGE_ID );
		if ( $this->extract_enabled_post_types( $existing ) ) {
			update_option( self::MIGRATION_FLAG, 1, false );
			return;
		}

		if ( ! $slugs ) {
			update_option( self::MIGRATION_FLAG, 1, false );
			return;
		}

		$data = array(
			'post_type' => $slugs,
		);

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Match Manager::save_options persistence.
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_content' => maybe_serialize( $data ),
			),
			array( 'ID' => $post->ID ),
			array( '%s' ),
			array( '%d' )
		);

		clean_post_cache( (int) $post->ID );
		update_option( self::MIGRATION_FLAG, 1, false );
	}
}