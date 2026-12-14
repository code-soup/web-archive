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
 * Admin-specific hooks (settings screen assets).
 */
class Init {

	use HelpersTrait;

	private Hooker $hooker;

	private Assets $assets;

	private string $plugin_version;

	private ?string $screen = null;

	public function __construct( Hooker $hooker, Assets $assets, string $plugin_version ) {
		$this->hooker          = $hooker;
		$this->assets          = $assets;
		$this->plugin_version  = $plugin_version;
		$this->screen          = empty( $_GET['page'] ) ? null : sanitize_title( (string) $_GET['page'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	public function init(): void {
		$this->hooker->add_action( 'admin_enqueue_scripts', $this, 'enqueue_styles' );
		$this->hooker->add_action( 'admin_enqueue_scripts', $this, 'enqueue_scripts' );
	}

	public function enqueue_styles(): void {
		if ( 'web-archive' !== $this->screen ) {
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

	public function enqueue_scripts(): void {
		if ( 'web-archive' !== $this->screen ) {
			return;
		}

		$script_id = $this->get_plugin_id( '/wp/js' );

		wp_enqueue_script(
			$script_id,
			wp_make_link_relative( $this->assets->get( 'scripts/admin.js' ) ),
			array(),
			$this->plugin_version,
			false
		);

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