<?php
/**
 * Wire codesoup/options for Web Archive settings.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Options;

use CodeSoup\MetaboxSchema\Validator;
use CodeSoup\Options\Manager;
use CodeSoup\WebArchive\Core\Hooker;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Registers the options Manager instance, runtime pages, and save/migration hooks.
 */
class Options_Bootstrap {

	private Hooker $hooker;

	private Post_Type_Options $post_type_options;

	public function __construct( Hooker $hooker, Post_Type_Options $post_type_options ) {
		$this->hooker            = $hooker;
		$this->post_type_options = $post_type_options;
	}

	public function register_manager(): Manager {
		$manager = Manager::create(
			Post_Type_Options::MANAGER_KEY,
			array(
				'post_type'    => 'wa_options',
				'prefix'       => 'wa_opt',
				'revisions'    => true,
				'menu'         => array(
					'label'  => __( 'Settings', 'webarchive' ),
					'parent' => 'web-archive',
				),
				'integrations' => array(
					'acf' => array(
						'enabled' => false,
					),
				),
				'assets'       => array(
					'disable_branding' => true,
				),
			)
		);

		$manager->register_page(
			array(
				'id'          => Post_Type_Options::PAGE_ID,
				'title'       => __( 'General Settings', 'webarchive' ),
				'capability'  => 'manage_webarchive',
				'description' => __( 'Control which post types are snapshotted on publish.', 'webarchive' ),
			)
		);

		$manager->register_metabox(
			array(
				'page'  => Post_Type_Options::PAGE_ID,
				'title' => __( 'General Settings', 'webarchive' ),
				'path'  => __DIR__ . '/templates/general-settings.php',
				'class' => 'wa-general-settings-metabox',
			)
		);

		return $manager;
	}

	public function register_hooks(): void {
		$this->hooker->add_action( 'init', $this, 'bootstrap_runtime', 5 );
		$this->hooker->add_action( 'init', $this, 'bootstrap_admin', 20 );
		$this->hooker->add_action( 'save_post', $this, 'save_general_settings', 10, 2 );
	}

	public function bootstrap_runtime(): void {
		$manager = $this->get_manager();
		$manager->get_post_manager()->register_post_type();
		$manager->get_post_manager()->ensure_pages_exist();
		$this->post_type_options->maybe_migrate_legacy( $manager );
	}

	public function bootstrap_admin(): void {
		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}

		$this->get_manager()->init();
	}

	/**
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 */
	public function save_general_settings( $post_id, $post ): void {
		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		$manager = $this->get_manager();

		if ( $post->post_type !== $manager->get_config( 'post_type' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$page_id = $manager->resolve_page_id_for_post( $post );
		if ( Post_Type_Options::PAGE_ID !== $page_id ) {
			return;
		}

		$prefix = Post_Type_Options::FORM_PREFIX;

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified via Manager::save_options.
		if ( ! isset( $_POST[ $prefix ], $_POST['_wpnonce'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated by MetaboxSchema.
		$raw = wp_unslash( $_POST[ $prefix ] );
		if ( ! is_array( $raw ) ) {
			return;
		}

		$schema    = $this->post_type_options->get_render_schema();
		$validator = new Validator();
		$validated = $validator->validate( $raw, $schema );

		if ( $validator->has_errors() ) {
			return;
		}

		$allowed = array_keys( $schema['post_type']['options'] ?? array() );
		$slugs   = $this->post_type_options->sanitize_post_type_slugs(
			$validated['post_type'] ?? array(),
			$allowed
		);

		$result = $manager->save_options(
			array(
				'post_id' => (int) $post_id,
				'nonce'   => sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ),
				'data'    => array(
					'post_type' => $slugs,
				),
			)
		);

		if ( is_wp_error( $result ) ) {
			$manager->get_logger()->error( $result->get_error_message() );
		}
	}

	private function get_manager(): Manager {
		$manager = Manager::get( Post_Type_Options::MANAGER_KEY );

		if ( ! $manager ) {
			$manager = $this->register_manager();
		}

		return $manager;
	}
}
