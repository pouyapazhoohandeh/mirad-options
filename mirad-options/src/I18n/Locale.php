<?php
/**
 * i18n and RTL helpers.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\I18n;

defined( 'ABSPATH' ) || exit;

/**
 * Loads the framework translations.
 */
final class Locale {

	/**
	 * Whether the locale hooks have been registered.
	 */
	private static bool $booted = false;

	/**
	 * Register locale hooks and load translations.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}

		self::$booted = true;

		self::load();

		add_action(
			'change_locale',
			static function (): void {
				self::load();
			}
		);
	}

	/**
	 * Load the text domain for the current locale.
	 */
	public static function load(): void {
		if ( ! defined( 'MIRAD_OPTIONS_PATH' ) ) {
			return;
		}

		$locale = determine_locale();
		$mofile = MIRAD_OPTIONS_PATH . '/languages/mirad-options-' . $locale . '.mo';

		unload_textdomain( 'mirad-options', true );

		if ( is_readable( $mofile ) || is_readable( (string) preg_replace( '/\.mo$/', '.l10n.php', $mofile ) ) ) {
			load_textdomain( 'mirad-options', $mofile, $locale );
		}
	}
}

