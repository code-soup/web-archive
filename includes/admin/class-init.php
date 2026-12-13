<?php
/**
 * Admin functionality.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Admin;

use CodeSoup\WebArchive\Core\Assets;
use CodeSoup\WebArchive\Core\Hooker;
use CodeSoup\WebArchive\Traits\HelpersTrait;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Admin-specific hooks (dashboard + snapshot screens).
 */
class Init {

	use HelpersTrait;

	private Hooker $hooker;

	private Assets $assets;

	private string $plugin_version;

	public function __construct( Hooker $hooker, Assets $assets, string $plugin_version ) {
		$this->hooker         = $hooker;
		$this->assets         = $assets;
		$this->plugin_version = $plugin_version;
	}

	public function init(): void {
		$this->hooker->add_action( 'admin_enqueue_scripts', $this, 'enqueue_styles' );
		$this->hooker->add_action( 'admin_enqueue_scripts', $this, 'enqueue_scripts' );
	}

	public function enqueue_styles( string $hook ): void {
		if ( ! $this->should_load_assets( $hook ) ) {
			return;
		}

		wp_enqueue_style(
			$this->get_plugin_id( '/wp/css' ),
			$this->assets->get( 'styles/admin.css' ),
			array(),
			$this->plugin_version,
			'all'
		);
	}

	public function enqueue_scripts( string $hook ): void {
		if ( ! $this->should_load_assets( $hook ) ) {
			return;
		}

		$script_id = $this->get_plugin_id( '/wp/js' );

		wp_enqueue_script(
			$script_id,
			wp_make_link_relative( $this->assets->get( 'scripts/admin.js' ) ),
			array(),
			$this->plugin_version,
			true
		);

		if ( 'web-archive' === $this->get_screen_page() ) {
			wp_localize_script(
				$script_id,
				'WebArchive',
				array(
					'root'     => get_rest_url(),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'post_id'  => get_the_ID(),
				)
			);
		}
	}

	private function should_load_assets( string $hook ): bool {
		if ( in_array( $hook, array( 'toplevel_page_web-archive', 'snapshot_page_wa-snapshot-list' ), true ) ) {
			return true;
		}

		if ( in_array( $hook, array( 'post.php', 'post-new.php', 'edit.php' ), true ) ) {
			$post_type = $this->get_current_post_type();
			return 'snapshot' === $post_type;
		}

		return false;
	}

	private function get_screen_page(): ?string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Menu slug only.
		return empty( $_GET['page'] ) ? null : sanitize_title( (string) $_GET['page'] );
	}

	private function get_current_post_type(): ?string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin screen detection.
		if ( ! empty( $_GET['post_type'] ) ) {
			return sanitize_key( (string) $_GET['post_type'] );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['post'] ) ) {
			$post = get_post( (int) $_GET['post'] );
			return $post instanceof \WP_Post ? $post->post_type : null;
		}
		return null;
	}
}
