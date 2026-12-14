<?php
/**
 * Core domain service provider.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Providers;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

use CodeSoup\WebArchive\Abstracts\AbstractServiceProvider;
use CodeSoup\WebArchive\Core\Container;
use CodeSoup\WebArchive\Core\Hooker;
use CodeSoup\WebArchive\Core\Init as CoreInit;
use CodeSoup\WebArchive\Options\Post_Type_Options;
use CodeSoup\WebArchive\Snapshot\Capture_Service;
use CodeSoup\WebArchive\Snapshot\Repository;

/**
 * Registers snapshot CPT, admin menu, and snapshot hooks.
 */
class CoreServiceProvider extends AbstractServiceProvider {

	public function register(): void {
		$this->container->singleton(
			'core',
			function ( Container $container ): CoreInit {
				return new CoreInit(
					$container->get( 'hooker' ),
					$container->get( Post_Type_Options::class ),
					$container->get( Capture_Service::class ),
					$container->get( Repository::class )
				);
			}
		);
	}

	public function boot(): void {
		parent::boot();
		$this->container->get( 'core' );
	}
}
