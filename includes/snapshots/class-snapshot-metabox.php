<?php
/**
 * Snapshot CPT metabox (metabox-schema).
 *
 * @package CodeSoup\WebArchive
 */

declare( strict_types=1 );

namespace CodeSoup\WebArchive\Snapshots;

use CodeSoup\MetaboxSchema\Renderer;
use CodeSoup\WebArchive\Core\Hooker;
use CodeSoup\WebArchive\Snapshot\Constants;

defined( 'ABSPATH' ) || defined( 'WPINC' ) || die;

/**
 * Registers read-only snapshot details on the edit screen.
 */
final class Snapshot_Metabox {

	public const METABOX_ID = 'wa_snapshot_details';

	private Hooker $hooker;

	public function __construct( Hooker $hooker ) {
		$this->hooker = $hooker;
	}

	public function register_hooks(): void {
		$this->hooker->add_action( 'add_meta_boxes', $this, 'register_meta_box' );
	}

	public function register_meta_box(): void {
		add_meta_box(
			self::METABOX_ID,
			__( 'Snapshot details', 'webarchive' ),
			array( $this, 'render' ),
			Constants::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * @param \WP_Post $post Post object.
	 */
	public function render( $post ): void {
		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		$record = Snapshot_Record::from_post( $post );
		if ( null === $record ) {
			echo '<p>' . esc_html__( 'Unable to read snapshot data.', 'webarchive' ) . '</p>';
			return;
		}

		echo '<div class="wa-pico pico wa-snapshot-metabox">';
		Renderer::render(
			array(
				'schema'      => $record->get_render_schema(),
				'form_prefix' => 'wa_snapshot',
			)
		);
		echo '</div>';
	}
}
