<?php
/**
 * Snapshot admin (metabox-schema + list screen support).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Providers;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

use CodeSoup\WebArchive\Abstracts\AbstractServiceProvider;
use CodeSoup\WebArchive\Core\Container;
use CodeSoup\WebArchive\Core\Hooker;
use CodeSoup\WebArchive\Snapshots\Snapshot_Metabox;

/**
 * Schema-driven snapshot edit UI.
 */
class Snapshot_Admin_Service_Provider extends AbstractServiceProvider {

	public function register(): void {
		$this->container->singleton(
			'snapshot_metabox',
			function ( Container $container ): Snapshot_Metabox {
				return new Snapshot_Metabox( $container->get( 'hooker' ) );
			}
		);
	}

	public function boot(): void {
		parent::boot();

		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}

		$this->container->get( 'snapshot_metabox' )->register_hooks();
	}
}
