<?php
/**
 * PSR-4 style autoloader and path helpers.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the framework autoloader.
 */
final class Loader {

	/**
	 * Framework root path.
	 */
	private static string $base_path = '';

	/**
	 * Register the autoloader and load global API functions.
	 *
	 * @param string $path Framework root path.
	 */
	public static function register( string $path ): void {
		self::$base_path = rtrim( $path, '/\\' );

		spl_autoload_register( array( self::class, 'autoload' ) );

		require_once self::$base_path . '/src/Api/functions.php';
	}

	/**
	 * Autoload classes inside the Mirad\Options namespace.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public static function autoload( string $class ): void {
		$prefix = 'Mirad\\Options\\';

		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$file     = self::path( 'src/' . str_replace( '\\', '/', $relative ) . '.php' );

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * Get an absolute path inside the framework.
	 *
	 * @param string $relative Relative path.
	 */
	public static function path( string $relative = '' ): string {
		$relative = ltrim( str_replace( '\\', '/', $relative ), '/' );

		return rtrim( self::$base_path, '/\\' ) . ( '' !== $relative ? '/' . $relative : '' );
	}

	/**
	 * Get a URL inside the framework.
	 *
	 * @param string $relative Relative path.
	 */
	public static function url( string $relative = '' ): string {
		$relative = ltrim( str_replace( '\\', '/', $relative ), '/' );

		return defined( 'MIRAD_OPTIONS_URL' )
			? MIRAD_OPTIONS_URL . ( '' !== $relative ? $relative : '' )
			: '';
	}
}
