<?php
/**
 * Panel registry.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Panel;

defined( 'ABSPATH' ) || exit;

/**
 * Holds all registered panels.
 */
final class PanelRegistry {

	/**
	 * Panels keyed by id.
	 *
	 * @var array<string, Panel>
	 */
	private static array $panels = array();

	/**
	 * Register a panel.
	 *
	 * @param string               $id   Panel id.
	 * @param array<string, mixed> $args Panel args.
	 */
	public static function register( string $id, array $args ): ?Panel {
		$id = sanitize_key( $id );

		if ( '' === $id ) {
			return null;
		}

		if ( isset( self::$panels[ $id ] ) ) {
			return self::$panels[ $id ];
		}

		/**
		 * Filters the panel configuration before it is registered.
		 *
		 * @param array<string, mixed> $args Panel args.
		 * @param string               $id   Panel id.
		 */
		$args = (array) apply_filters( 'mirad_options/panel_args', $args, $id );

		$panel = new Panel( $id, $args );

		self::$panels[ $id ] = $panel;

		return $panel;
	}

	/**
	 * Get a panel by id.
	 *
	 * @param string $id Panel id.
	 */
	public static function get( string $id ): ?Panel {
		$id = sanitize_key( $id );

		return self::$panels[ $id ] ?? null;
	}

	/**
	 * All panels.
	 *
	 * @return array<string, Panel>
	 */
	public static function all(): array {
		return self::$panels;
	}
}
