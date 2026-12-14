<?php
/**
 * Filesystem layout for HTML snapshot archives (stable paths).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Snapshot;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Builds snapshot directory paths under wp-content/web-archive/snapshots.
 */
class Storage_Paths {

	/**
	 * @param int      $source_post_id Published post that was snapshotted.
	 * @param int|null $captured_at Unix timestamp; defaults to now (UTC).
	 * @return array<string, mixed>
	 */
	public function for_capture( int $source_post_id, ?int $captured_at = null ): array {
		$time = $captured_at ?? (int) gmdate( 'U' );
		$now  = gmdate( 'Y/m/d', $time );

		$base_dir = (string) ( defined( 'SNAPSHOTS_BASE_DIR' ) ? SNAPSHOTS_BASE_DIR : WP_CONTENT_DIR . '/web-archive/snapshots' );
		$base_uri = content_url(
			(string) ( defined( 'SNAPSHOTS_BASE_URI' ) ? SNAPSHOTS_BASE_URI : '/web-archive/snapshots' )
		);

		$paths = array(
			'snapshot_path' => "{$base_dir}/{$now}/{$source_post_id}/{$time}",
			'assets_path'   => "{$base_dir}/{$now}/{$source_post_id}/{$time}/assets",
			'json_path'     => "{$base_dir}/{$now}/{$source_post_id}/{$time}/json",
			'snapshot_uri'  => "{$base_uri}/{$now}/{$source_post_id}/{$time}",
			'assets_uri'    => "{$base_uri}/{$now}/{$source_post_id}/{$time}/assets",
			'uploads_path'  => (string) ( defined( 'SNAPSHOTS_UPLOADS_DIR' ) ? SNAPSHOTS_UPLOADS_DIR : WP_CONTENT_DIR . '/web-archive/snapshots/uploads' ),
			'uploads_uri'   => (string) ( defined( 'SNAPSHOTS_UPLOADS_URI' ) ? SNAPSHOTS_UPLOADS_URI : WP_CONTENT_URL . '/web-archive/snapshots/uploads' ),
			'home_url'      => untrailingslashit( home_url() ),
			'theme_url'     => untrailingslashit( get_stylesheet_directory_uri() ),
		);

		$uploads = wp_upload_dir();

		return array_merge( $paths, is_array( $uploads ) ? $uploads : array() );
	}

	/**
	 * @param array<string, mixed> $dirs Paths from for_capture().
	 */
	public function ensure_directories( array $dirs ): bool {
		$snapshot_path = (string) ( $dirs['snapshot_path'] ?? '' );
		if ( '' === $snapshot_path ) {
			return false;
		}

		if ( ! wp_mkdir_p( $snapshot_path ) ) {
			return false;
		}

		$assets = (string) ( $dirs['assets_path'] ?? '' );
		$json   = (string) ( $dirs['json_path'] ?? '' );

		if ( '' !== $assets ) {
			wp_mkdir_p( $assets );
		}
		if ( '' !== $json ) {
			wp_mkdir_p( $json );
			$this->harden_directory_against_direct_http( $json );
		}

		return true;
	}

	/**
	 * Drop Apache / index stubs so json/meta.json is not web-readable (see WA-SEC-01).
	 */
	public function harden_directory_against_direct_http( string $directory ): void {
		$directory = rtrim( $directory, '/\\' );
		if ( '' === $directory || ! is_dir( $directory ) ) {
			return;
		}

		$htaccess = $directory . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			$rules = <<<'HTACCESS'
# Prevent direct HTTP access to snapshot metadata on Apache.
<IfModule mod_authz_core.c>
	Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
	Order deny,allow
	Deny from all
</IfModule>
HTACCESS;
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- mirrors core directory hardening.
			file_put_contents( $htaccess, $rules );
		}

		$index = $directory . '/index.php';
		if ( ! file_exists( $index ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}
	}

	public function html_index_path( array $dirs ): string {
		return (string) ( $dirs['snapshot_path'] ?? '' ) . '/index.html';
	}

	public function html_index_uri( array $dirs ): string {
		return (string) ( $dirs['snapshot_uri'] ?? '' ) . '/index.html';
	}
}
