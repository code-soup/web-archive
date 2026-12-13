<?php
/**
 * Assets class.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Core;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Handles plugin asset URLs (legacy assets.json manifest).
 */
final class Assets {

	private Plugin $plugin;

	private bool $is_production;

	private string $transient_key;

	private string $manifest_path;

	/** @var array<string, string>|null */
	private ?array $manifest = null;

	public function __construct( Plugin $plugin ) {
		$this->plugin        = $plugin;
		$this->is_production = 'production' === ( $plugin->config['ENVIRONMENT'] ?? 'production' );

		$this->manifest_path = sprintf(
			'%sdist/assets.json',
			$this->plugin->config['PLUGIN_BASE_PATH']
		);
		$this->transient_key = sprintf(
			'%s_asset_manifest_%s',
			$this->plugin->config['PLUGIN_PREFIX'] ?? 'wa',
			$this->plugin->config['PLUGIN_VERSION'] ?? '1.0.1'
		);
	}

	/**
	 * Legacy manifest lookup (e.g. styles/admin.css).
	 */
	public function get( string $filename = '' ): string {
		$filename = trim( $filename, '/' );
		$manifest = $this->get_manifest();
		$base_url = untrailingslashit( $this->plugin->config['PLUGIN_URL'] ) . '/dist';

		if ( isset( $manifest[ $filename ] ) ) {
			return sprintf( '%s/%s', $base_url, $manifest[ $filename ] );
		}

		switch ( pathinfo( $filename, PATHINFO_EXTENSION ) ) {
			case 'js':
				$filename = 'scripts/' . $filename;
				break;
			case 'css':
				$filename = 'styles/' . $filename;
				break;
		}

		return sprintf( '%s/%s', $base_url, $filename );
	}

	public function get_asset_url( string $asset_key ): string {
		return $this->get( $asset_key );
	}

	public function asset_exists( string $asset_key ): bool {
		$manifest = $this->get_manifest();
		$path     = $manifest[ $asset_key ] ?? $asset_key;
		$path     = str_replace( array( '..', '\\' ), '', $path );

		return file_exists(
			sprintf(
				'%sdist/%s',
				$this->plugin->config['PLUGIN_BASE_PATH'],
				$path
			)
		);
	}

	/**
	 * @return array<string, string>
	 */
	private function get_manifest(): array {
		if ( null !== $this->manifest ) {
			return $this->manifest;
		}

		$cache_key = $this->transient_key;

		if ( $this->is_production ) {
			$manifest_mtime = file_exists( $this->manifest_path ) ? (int) filemtime( $this->manifest_path ) : 0;
			$cache_key     .= '_' . $manifest_mtime;
			$cached         = get_transient( $cache_key );
			if ( is_array( $cached ) ) {
				$this->manifest = $cached;
				return $this->manifest;
			}
		}

		if ( file_exists( $this->manifest_path ) ) {
			$decoded        = json_decode( (string) file_get_contents( $this->manifest_path ), true );
			$this->manifest = is_array( $decoded ) ? $decoded : array();
		} else {
			$this->manifest = array();
		}

		if ( $this->is_production ) {
			set_transient( $cache_key, $this->manifest, WEEK_IN_SECONDS );
		}

		return $this->manifest;
	}
}
