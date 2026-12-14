<?php
/**
 * Minimal WP filesystem classes for capture service unit tests.
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

if (! class_exists('WP_Filesystem_Base', false)) {
	class WP_Filesystem_Base {
	}
}

if (! class_exists('WP_Filesystem_Direct', false)) {
	class WP_Filesystem_Direct extends WP_Filesystem_Base {
		/** @var array<string, string> */
		private array $files = array();

		public function __construct( $arg ) {
		}

		public function put_contents( $file, $contents, $mode = false ): bool {
			$this->files[ (string) $file ] = (string) $contents;
			return true;
		}

		public function get_last_path(): array {
			return array_keys( $this->files );
		}
	}
}