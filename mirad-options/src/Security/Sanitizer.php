<?php
/**
 * Shared sanitizers.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Small collection of reusable sanitizers.
 */
final class Sanitizer {

	/**
	 * Sanitize additional HTML attributes against a safe allowlist.
	 *
	 * @param array<string, mixed> $attrs Raw attributes.
	 *
	 * @return array<string, string>
	 */
	public static function attrs( array $attrs ): array {
		$clean = array();

		foreach ( $attrs as $name => $value ) {
			if ( ! is_string( $name ) || ! is_scalar( $value ) ) {
				continue;
			}

			if ( ! preg_match( '/^[a-z0-9_:-]+$/i', $name ) ) {
				continue;
			}

			if ( str_starts_with( strtolower( $name ), 'on' ) ) {
				continue;
			}

			if ( in_array( strtolower( $name ), array( 'style', 'srcdoc', 'formaction' ), true ) ) {
				continue;
			}

			$clean[ $name ] = (string) $value;
		}

		return $clean;
	}

	/**
	 * Build an attribute string from a sanitized map.
	 *
	 * @param array<string, string> $attrs Attributes.
	 */
	public static function attrs_html( array $attrs ): string {
		$html = '';

		foreach ( $attrs as $name => $value ) {
			$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}

		return $html;
	}

	/**
	 * Sanitize a URL, allowing only http/https by default.
	 *
	 * @param mixed $url Raw URL.
	 */
	public static function url( $url ): string {
		if ( ! is_string( $url ) ) {
			return '';
		}

		$url = esc_url_raw( trim( $url ), array( 'http', 'https' ) );

		return $url;
	}

	/**
	 * Normalize a CSS class string.
	 *
	 * @param mixed $class Raw class.
	 */
	public static function html_class( $class ): string {
		if ( ! is_string( $class ) ) {
			return '';
		}

		$parts = preg_split( '/\s+/', trim( $class ) );
		$parts = is_array( $parts ) ? array_filter( array_map( 'sanitize_html_class', $parts ) ) : array();

		return implode( ' ', $parts );
	}
}
