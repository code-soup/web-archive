<?php
/**
 * Snapshot domain (Artifact entity + repository).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Providers;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

use CodeSoup\WebArchive\Abstracts\AbstractServiceProvider;
use CodeSoup\WebArchive\Core\Container;
use CodeSoup\WebArchive\Options\Post_Type_Options;
use CodeSoup\WebArchive\Snapshot\Capture_Service;
use CodeSoup\WebArchive\Snapshot\Repository;
use CodeSoup\WebArchive\Snapshot\Storage_Paths;

/**
 * Registers snapshot repository and capture service.
 */
class Snapshot_Service_Provider extends AbstractServiceProvider {

	public function register(): void {
		$this->container->singleton( Repository::class, Repository::class );
		$this->container->singleton( Storage_Paths::class, Storage_Paths::class );

		$this->container->singleton(
			Capture_Service::class,
			function ( Container $container ): Capture_Service {
				/** @var Post_Type_Options $options */
				$options = $container->get( Post_Type_Options::class );
				return new Capture_Service(
					$container->get( Repository::class ),
					$container->get( Storage_Paths::class ),
					$options->get_enabled_post_types()
				);
			}
		);
	}
}
