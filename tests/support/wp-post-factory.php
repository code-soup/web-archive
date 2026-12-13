<?php
/**
 * Instantiate WP_Post objects for unit tests (final class; not mockable).
 *
 * @package CodeSoup\WebArchive\Tests
 */

declare(strict_types=1);

/**
 * @param array<string, mixed> $properties
 */
function wa_test_wp_post( array $properties = array() ): \WP_Post {
	$post = new \WP_Post( (object) array() );

	foreach ( $properties as $key => $value ) {
		$post->{$key} = $value;
	}

	return $post;
}