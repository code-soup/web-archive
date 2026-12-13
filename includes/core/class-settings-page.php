<?php
/**
 * Settings page (legacy Settings API).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Core;

use CodeSoup\WebArchive\Traits\HelpersTrait;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

class Settings_Page {

	use HelpersTrait;

	private Hooker $hooker;

	public function __construct( Hooker $hooker ) {
		$this->hooker = $hooker;
		$this->hooker->add_action( 'admin_menu', $this, 'admin_menu' );
		$this->hooker->add_action( 'admin_init', $this, 'admin_init' );
	}

	public function admin_menu(): void {
		add_submenu_page(
			'web-archive',
			'Settings',
			'Settings',
			'manage_webarchive',
			'web-archive-settings',
			array( $this, 'render_settings_page' )
		);
	}

	public function admin_init(): void {
		register_setting(
			'wa_general_page',
			'wa_general'
		);

		add_settings_section(
			'wa_general_page',
			'General Settings',
			null,
			'wa_settings'
		);

		add_settings_field(
			'wa-post-type',
			'Enable for Post Types',
			array( $this, 'cb_checkboxes_post_type' ),
			'wa_settings',
			'wa_general_page'
		);
	}

	public function render_settings_page(): void {
		include __DIR__ . '/settings/settings-general.php';
	}

	public function cb_checkboxes_post_type(): void {
		$options = get_option( 'wa_general' );
		$types   = get_post_types( array( 'publicly_queryable' => true ), 'objects' );
		$skip    = array( 'attachment', 'snapshot' );

		if ( ! is_array( $options ) ) {
			$options = array(
				'post_type' => array(),
			);
		}

		foreach ( $types as $type ) {
			if ( in_array( $type->name, $skip, true ) ) {
				continue;
			}

			printf(
				'<label for="%1$s"><input type="checkbox" id="%1$s" name="wa_general[post_type][]" value="%1$s"%2$s> %3$s</label><br>',
				esc_attr( $type->name ),
				in_array( $type->name, $options['post_type'], true ) ? ' checked' : '',
				esc_html( $type->labels->name )
			);
		}

		printf(
			'<p class="description">%s</p>',
			'Automatically save new version every time post is published.'
		);
	}
}