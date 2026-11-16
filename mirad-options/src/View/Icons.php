<?php
/**
 * Inline SVG icon loader.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\View;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the bundled SVG icons inline so they inherit the current text color.
 */
final class Icons {

	/**
	 * Cached icon markup.
	 *
	 * @var array<string, string>
	 */
	private static array $cache = array();

	/**
	 * Get an inline SVG icon.
	 *
	 * @param string $name  Icon file name without extension.
	 * @param string $class Extra CSS classes.
	 */
	public static function get( string $name, string $class = '' ): string {
		$name = preg_replace( '/[^a-z0-9_-]/i', '', $name );
		$name = is_string( $name ) ? $name : '';

		if ( '' === $name ) {
			return '';
		}

		if ( ! array_key_exists( $name, self::$cache ) ) {
			$base = defined( 'MIRAD_OPTIONS_PATH' ) ? MIRAD_OPTIONS_PATH : dirname( __DIR__, 2 );
			$file = $base . '/assets/icons/' . $name . '.svg';

			self::$cache[ $name ] = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled asset.
		}

		$svg = self::$cache[ $name ];

		if ( '' === $svg ) {
			return '';
		}

		$svg = preg_replace( '/<script\b[^>]*>.*?<\/script>/is', '', $svg );
		$svg = preg_replace( '/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string) $svg );
		$svg = preg_replace( '/stroke\s*=\s*"#0c4787"/i', 'stroke="currentColor"', (string) $svg );
		$svg = preg_replace( '/fill\s*=\s*"#0c4787"/i', 'fill="currentColor"', (string) $svg );

		$classes = 'mirad-icon-svg' . ( '' !== $class ? ' ' . $class : '' );

		$svg = preg_replace_callback(
			'/<svg\b[^>]*>/i',
			static function ( array $matches ) use ( $classes ): string {
				$tag = preg_replace( '/\s(width|height)\s*=\s*"[^"]*"/i', '', $matches[0] );
				$tag = preg_replace( '/\sclass\s*=\s*"[^"]*"/i', '', (string) $tag );

				return preg_replace(
					'/<svg\b/i',
					'<svg class="' . esc_attr( $classes ) . '" aria-hidden="true" focusable="false"',
					(string) $tag,
					1
				);
			},
			(string) $svg,
			1
		);

		return (string) $svg;
	}

	/**
	 * Whether a bundled icon exists.
	 *
	 * @param string $name Icon name.
	 */
	public static function exists( string $name ): bool {
		$name = preg_replace( '/[^a-z0-9_-]/i', '', $name );

		if ( ! is_string( $name ) || '' === $name ) {
			return false;
		}

		$base = defined( 'MIRAD_OPTIONS_PATH' ) ? MIRAD_OPTIONS_PATH : dirname( __DIR__, 2 );

		return is_readable( $base . '/assets/icons/' . $name . '.svg' );
	}
}
