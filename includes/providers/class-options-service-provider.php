<?php
/**
 * Options package integration.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Providers;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

use CodeSoup\WebArchive\Abstracts\AbstractServiceProvider;
use CodeSoup\WebArchive\Core\Container;
use CodeSoup\WebArchive\Core\Hooker;
use CodeSoup\WebArchive\Options\Options_Bootstrap;
use CodeSoup\WebArchive\Options\Post_Type_Options;

/**
 * Registers codesoup/options for general plugin settings.
 */
class OptionsServiceProvider extends AbstractServiceProvider {

	public function register(): void {
		$this->container->singleton(
			Post_Type_Options::class,
			static function (): Post_Type_Options {
				return new Post_Type_Options();
			}
		);

		$this->container->singleton(
			'options_bootstrap',
			function ( Container $container ): Options_Bootstrap {
				return new Options_Bootstrap(
					$container->get( 'hooker' ),
					$container->get( Post_Type_Options::class )
				);
			}
		);

		$this->container->alias( 'post_type_options', Post_Type_Options::class );
	}

	public function boot(): void {
		parent::boot();

		/** @var Options_Bootstrap $bootstrap */
		$bootstrap = $this->container->get( 'options_bootstrap' );
		$bootstrap->register_manager();
		$bootstrap->register_hooks();
	}
}
