<?php
/**
 * Fired during plugin activation.
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Core;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Fired during plugin activation.
 */
class Activator {

	public static function activate(): void {
		Init::capabilities_setup();
		do_action( 'wa_activate' );
	}
}
