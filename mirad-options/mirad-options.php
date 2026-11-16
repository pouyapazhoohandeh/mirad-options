<?php
/**
 * Plugin Name: Mirad Options
 * Description: A lightweight, secure and multilingual settings panel framework for WordPress.
 * Version: 1.2.0
 * Requires PHP: 8.0
 * Requires at least: 6.5
 * License: GPL-2.0-or-later
 * Text Domain: mirad-options
 *
 * @package Mirad\Options
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['mirad_options_registry'] = isset( $GLOBALS['mirad_options_registry'] ) && is_array( $GLOBALS['mirad_options_registry'] )
	? $GLOBALS['mirad_options_registry']
	: array();

$GLOBALS['mirad_options_registry']['1.2.0'] = __DIR__;

if ( ! function_exists( 'mirad_options_bootstrap' ) ) {
	/**
	 * Boot the highest registered framework version exactly once.
	 */
	function mirad_options_bootstrap(): void {
		if ( defined( 'MIRAD_OPTIONS_LOADED' ) ) {
			return;
		}

		if ( PHP_VERSION_ID < 80000 ) {
			add_action(
				'admin_notices',
				static function (): void {
					echo '<div class="notice notice-error"><p>';
					echo esc_html__( 'Mirad Options requires PHP 8.0 or newer. The panel has been disabled.', 'mirad-options' );
					echo '</p></div>';
				}
			);

			return;
		}

		$registry = isset( $GLOBALS['mirad_options_registry'] ) ? $GLOBALS['mirad_options_registry'] : array();
		$versions = array_keys( $registry );

		usort( $versions, 'version_compare' );
		$winner = end( $versions );
		$path   = $registry[ $winner ];

		define( 'MIRAD_OPTIONS_LOADED', $winner );
		define( 'MIRAD_OPTIONS_VERSION', $winner );
		define( 'MIRAD_OPTIONS_PATH', $path );
		define( 'MIRAD_OPTIONS_FILE', $path . '/mirad-options.php' );
		define( 'MIRAD_OPTIONS_URL', plugin_dir_url( MIRAD_OPTIONS_FILE ) );

		require_once $path . '/src/Core/Loader.php';

		\Mirad\Options\Core\Loader::register( $path );
		\Mirad\Options\Core\Plugin::boot();

		/**
		 * Fires when the framework is ready. Register panels here.
		 */
		do_action( 'mirad_options/init' );
	}

	add_action( 'init', 'mirad_options_bootstrap', 0 );
}
