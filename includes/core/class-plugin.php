<?php
/**
 * Main Plugin class.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Core;

use CodeSoup\WebArchive\Providers\AdminServiceProvider;
use CodeSoup\WebArchive\Providers\CoreServiceProvider;
use CodeSoup\WebArchive\Providers\OptionsServiceProvider;
use CodeSoup\WebArchive\Providers\Snapshot_Admin_Service_Provider;
use CodeSoup\WebArchive\Providers\Snapshot_Service_Provider;
use CodeSoup\WebArchive\Traits\RequirementChecksTrait;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * The main plugin class.
 */
final class Plugin {

	use RequirementChecksTrait;

	/**
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * @var array<string, mixed>
	 */
	public array $config = array();

	private ?string $error_message = null;

	public Container $container;

	private string $plugin_file;

	/**
	 * @var array<int, class-string>
	 */
	protected array $providers = array(
		OptionsServiceProvider::class,
		Snapshot_Service_Provider::class,
		Snapshot_Admin_Service_Provider::class,
		CoreServiceProvider::class,
		AdminServiceProvider::class,
	);

	public static function instance( string $plugin_file, array $config ): Plugin {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self( $plugin_file, $config );
		}

		return self::$instance;
	}

	public function __clone() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Cheatin&#8217; huh?', 'webarchive' ), '1.0.1' );
	}

	public function __wakeup() {
		_doing_it_wrong( __FUNCTION__, esc_html__( 'Cheatin&#8217; huh?', 'webarchive' ), '1.0.1' );
	}

	private function __construct( string $plugin_file, array $config ) {
		$this->plugin_file = $plugin_file;
		$this->setup_config( $config );
		$this->container = new Container();

		$this->container->instance( self::class, $this );
		$this->container->instance( Container::class, $this->container );

		$this->bind_services();
	}

	public function run(): void {
		$this->define_constants();

		if ( ! $this->is_compatible() ) {
			$this->get( 'hooker' )->run();
			return;
		}

		$this->get( 'hooker' )->add_action( 'init', $this, 'load_textdomain', 1 );

		$this->load_providers();
		$this->get( 'hooker' )->run();
	}

	public function load_textdomain(): void {
		load_plugin_textdomain(
			'webarchive',
			false,
			dirname( $this->config['PLUGIN_BASENAME'] ) . '/languages/'
		);
	}

	/**
	 * @return mixed
	 */
	public function get( string $alias ) {
		return $this->container->get( $alias );
	}

	public function get_hooker(): Hooker {
		/** @var Hooker $hooker */
		$hooker = $this->get( 'hooker' );
		return $hooker;
	}

	public function get_assets(): Assets {
		/** @var Assets $assets */
		$assets = $this->get( 'assets' );
		return $assets;
	}

	private function bind_services(): void {
		$this->container->singleton( 'hooker', Hooker::class );
		$this->container->alias( 'hooker', Hooker::class );

		$this->container->singleton(
			Assets::class,
			function ( Container $container ): Assets {
				/** @var self $plugin */
				$plugin = $container->get( self::class );
				return new Assets( $plugin );
			}
		);
		$this->container->singleton( 'assets', Assets::class );
		$this->container->alias( 'assets', Assets::class );
	}

	private function load_providers(): void {
		foreach ( $this->providers as $provider_class ) {
			if ( ! class_exists( $provider_class ) ) {
				throw new \Exception(
					sprintf(
						'Service Provider class "%s" not found.',
						$provider_class
					)
				);
			}

			$provider = new $provider_class( $this->container );
			$provider->register();
			$provider->boot();
		}
	}

	private function is_compatible(): bool {
		try {
			self::run_requirement_checks( $this->config );
			return true;
		} catch ( \Exception $e ) {
			$this->error_message = $e->getMessage();
			$this->get( 'hooker' )->add_action( 'admin_notices', $this, 'render_error_notice' );
			return false;
		}
	}

	public function render_error_notice(): void {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( (string) $this->error_message )
		);
	}

	/**
	 * @param array<string, mixed> $config
	 */
	private function setup_config( array $config ): void {
		$this->config = array_merge(
			$config,
			array(
				'PLUGIN_BASE_PATH' => plugin_dir_path( $this->plugin_file ),
				'PLUGIN_URL'       => plugin_dir_url( $this->plugin_file ),
				'PLUGIN_BASENAME'  => plugin_basename( $this->plugin_file ),
			)
		);
	}

	private function define_constants(): void {
		$definitions = array(
			'MIN_WP_VERSION_SUPPORT_TERMS' => $this->config['MIN_WP_VERSION_SUPPORT_TERMS'] ?? '6.0',
			'MIN_WP_VERSION'               => $this->config['MIN_WP_VERSION'] ?? '6.0',
			'MIN_PHP_VERSION'              => $this->config['MIN_PHP_VERSION'] ?? '8.2',
			'MIN_MYSQL_VERSION'            => $this->config['MIN_MYSQL_VERSION'] ?? '',
			'PLUGIN_PREFIX'                => $this->config['PLUGIN_PREFIX'] ?? 'wa',
			'PLUGIN_NAME'                  => $this->config['PLUGIN_NAME'] ?? 'Web Archive',
			'PLUGIN_VERSION'               => $this->config['PLUGIN_VERSION'] ?? '1.0.1',
			'PLUGIN_TEXTDOMAIN'            => $this->config['PLUGIN_TEXTDOMAIN'] ?? 'webarchive',
			'SNAPSHOTS_BASE_DIR'           => $this->config['SNAPSHOTS_BASE_DIR'] ?? ( WP_CONTENT_DIR . '/web-archive/snapshots' ),
			'SNAPSHOTS_UPLOADS_DIR'        => $this->config['SNAPSHOTS_UPLOADS_DIR'] ?? ( WP_CONTENT_DIR . '/web-archive/snapshots/uploads' ),
			'SNAPSHOTS_BASE_URI'           => $this->config['SNAPSHOTS_BASE_URI'] ?? '/web-archive/snapshots',
			'SNAPSHOTS_UPLOADS_URI'        => $this->config['SNAPSHOTS_UPLOADS_URI'] ?? ( WP_CONTENT_URL . '/web-archive/snapshots/uploads' ),
		);

		foreach ( $definitions as $name => $value ) {
			if ( ! defined( $name ) ) {
				define( $name, $value );
			}
		}
	}
}
