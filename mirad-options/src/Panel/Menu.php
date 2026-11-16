<?php
/**
 * Admin menu registration.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Panel;

defined( 'ABSPATH' ) || exit;

/**
 * Registers every panel as an admin menu entry.
 */
final class Menu {

	/**
	 * Hook callback for admin_menu.
	 */
	public static function register(): void {
		foreach ( PanelRegistry::all() as $panel ) {
			$panel->register_menu();
		}
	}
}
