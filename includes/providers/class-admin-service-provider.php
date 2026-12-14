<?php
/**
 * Admin service provider.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Providers;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

use CodeSoup\WebArchive\Abstracts\AbstractServiceProvider;
use CodeSoup\WebArchive\Admin\Init as AdminInit;
use CodeSoup\WebArchive\Core\Assets;
use CodeSoup\WebArchive\Core\Container;
use CodeSoup\WebArchive\Core\Hooker;
use CodeSoup\WebArchive\Core\Plugin;
use CodeSoup\WebArchive\Core\Settings_Page;

/**
 * Admin assets and settings UI.
 */
class AdminServiceProvider extends AbstractServiceProvider {

	public function register(): void {
		$this->container->singleton(
			'admin',
			function ( Container $container ): AdminInit {
				/** @var Plugin $plugin */
				$plugin = $container->get( Plugin::class );

				return new AdminInit(
					$container->get( 'hooker' ),
					$container->get( 'assets' ),
					(string) $plugin->config['PLUGIN_VERSION']
				);
			}
		);

		$this->container->singleton(
			'settings_page',
			function ( Container $container ): Settings_Page {
				return new Settings_Page( $container->get( 'hooker' ) );
			}
		);
	}

	public function boot(): void {
		parent::boot();

		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}

		$this->container->get( 'admin' )->init();
		$this->container->get( 'settings_page' );
	}
}