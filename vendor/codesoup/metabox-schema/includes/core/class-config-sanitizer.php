<?php
/**
 * Config_Sanitizer Class
 *
 * Handles sanitization of field configuration arrays.
 * Provides centralized sanitization logic to ensure consistent data handling.
 *
 * @package CodeSoup\MetaboxSchema
 */

declare( strict_types=1 );

namespace CodeSoup\MetaboxSchema;

/**
 * Config_Sanitizer Class.
 *
 * Sanitizes field configuration data.
 */
class Config_Sanitizer {

	/**
	 * Sanitization rules mapping.
	 *
	 * Maps configuration keys to their sanitization callbacks.
	 *
	 * @var array<string, string>
	 */
	private const SANITIZATION_RULES = array(
		'name'           => 'sanitize_key',
		'type'           => 'sanitize_key',
		'label'          => 'sanitize_text_field',
		'form_prefix'    => 'sanitize_key',
		'rows'           => 'absint',
		'required_class' => 'sanitize_html_class',
	);

	/**
	 * Sanitize field configuration.
	 *
	 * Applies sanitization rules to configuration array.
	 *
	 * @param array $config Raw configuration array.
	 * @return array Sanitized configuration.
	 */
	public function sanitize( array $config ): array {
		$sanitized = $config;

		foreach ( self::SANITIZATION_RULES as $key => $callback ) {
			if ( isset( $sanitized[ $key ] ) && function_exists( $callback ) ) {
				$sanitized[ $key ] = $callback( $sanitized[ $key ] );
			}
		}

		$sanitized = $this->sanitize_wrapper( $sanitized );
		$sanitized = $this->sanitize_wrapper_class( $sanitized );
		$sanitized = $this->sanitize_help_position( $sanitized );
		$sanitized = $this->sanitize_options( $sanitized );
		$sanitized = $this->sanitize_attributes( $sanitized );

		return $sanitized;
	}

	/**
	 * Sanitize wrapper tag.
	 *
	 * Validates wrapper against whitelist, falls back to default if invalid.
	 *
	 * @param array $config Configuration array.
	 * @return array Configuration with sanitized wrapper.
	 */
	protected function sanitize_wrapper( array $config ): array {
		if ( isset( $config['wrapper'] ) && ! in_array( $config['wrapper'], Constants::VALID_WRAPPER_TAGS, true ) ) {
			$config['wrapper'] = Constants::DEFAULT_WRAPPER;
		}
		return $config;
	}

	/**
	 * Sanitize wrapper_class.
	 *
	 * Converts arrays to space-separated string and sanitizes class names.
	 *
	 * @param array $config Configuration array.
	 * @return array Configuration with sanitized wrapper_class.
	 */
	protected function sanitize_wrapper_class( array $config ): array {
		if ( isset( $config['wrapper_class'] ) ) {
			if ( is_array( $config['wrapper_class'] ) ) {
				$classes                 = array_map( 'sanitize_html_class', $config['wrapper_class'] );
				$config['wrapper_class'] = implode( ' ', array_filter( $classes ) );
			} elseif ( is_string( $config['wrapper_class'] ) ) {
				$classes                 = explode( ' ', $config['wrapper_class'] );
				$classes                 = array_map( 'sanitize_html_class', $classes );
				$config['wrapper_class'] = implode( ' ', array_filter( $classes ) );
			} else {
				unset( $config['wrapper_class'] );
			}
		}
		return $config;
	}

	/**
	 * Sanitize help_position.
	 *
	 * Validates help_position against whitelist, falls back to default if invalid.
	 *
	 * @param array $config Configuration array.
	 * @return array Configuration with sanitized help_position.
	 */
	protected function sanitize_help_position( array $config ): array {
		if ( isset( $config['help_position'] ) && ! in_array( $config['help_position'], Constants::VALID_HELP_POSITIONS, true ) ) {
			$config['help_position'] = Constants::DEFAULT_HELP_POSITION;
		}
		return $config;
	}

	/**
	 * Sanitize options array.
	 *
	 * Sanitizes all option labels for select fields.
	 *
	 * @param array $config Configuration array.
	 * @return array Configuration with sanitized options.
	 */
	protected function sanitize_options( array $config ): array {
		if ( isset( $config['options'] ) && is_array( $config['options'] ) ) {
			$sanitized_options = array();
			foreach ( $config['options'] as $key => $value ) {
				if ( is_array( $value ) ) {
					// Handle optgroup (nested array).
					$sanitized_options[ sanitize_text_field( $key ) ] = array_map( 'sanitize_text_field', $value );
				} else {
					$sanitized_options[ sanitize_text_field( $key ) ] = sanitize_text_field( $value );
				}
			}
			$config['options'] = $sanitized_options;
		}
		return $config;
	}

	/**
	 * Sanitize attributes array.
	 *
	 * Validates attribute structure and filters non-scalar values.
	 * Sanitizes values with sanitize_text_field and escapes at output time.
	 *
	 * @param array $config Configuration array.
	 * @return array Configuration with validated attributes.
	 */
	protected function sanitize_attributes( array $config ): array {
		if ( isset( $config['attributes'] ) && is_array( $config['attributes'] ) ) {
			$sanitized_attrs = array();
			foreach ( $config['attributes'] as $key => $value ) {
				if ( is_scalar( $value ) ) {
					$sanitized_attrs[ sanitize_key( $key ) ] = sanitize_text_field( (string) $value );
				}
			}
			$config['attributes'] = $sanitized_attrs;
		}
		return $config;
	}
}
