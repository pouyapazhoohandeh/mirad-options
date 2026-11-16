<?php
/**
 * Main boot class.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Core;

use Mirad\Options\Assets\AssetManager;
use Mirad\Options\I18n\Locale;
use Mirad\Options\Panel\Menu;
use Mirad\Options\Rest\SaveController;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the framework layers together.
 */
final class Plugin {

	/**
	 * Whether the plugin has been booted.
	 */
	private static bool $booted = false;

	/**
	 * Boot the framework.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}

		self::$booted = true;

		Locale::boot();

		add_action( 'admin_menu', array( Menu::class, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( AssetManager::class, 'enqueue' ) );
		add_action( 'rest_api_init', array( SaveController::class, 'register_routes' ) );
		add_action( 'admin_post_mirad_options_save', array( SaveController::class, 'handle_form_post' ) );
		add_action( 'admin_notices', array( SaveController::class, 'render_form_notice' ) );
	}
}
