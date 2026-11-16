<?php
/**
 * Public API functions.
 *
 * @package Mirad\Options
 */

use Mirad\Options\Fields\Color;
use Mirad\Options\Panel\PanelRegistry;

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'mirad_options_register_panel' ) ) {
	/**
	 * Register a settings panel.
	 *
	 * @param string               $panel_id Unique panel id.
	 * @param array<string, mixed> $args     Panel configuration.
	 *
	 * @return \Mirad\Options\Panel\Panel|null
	 */
	function mirad_options_register_panel( string $panel_id, array $args = array() ) {
		return PanelRegistry::register( $panel_id, $args );
	}
}

if ( ! function_exists( 'mirad_options_get' ) ) {
	/**
	 * Read a single option value.
	 *
	 * @param string $panel_id Panel id.
	 * @param string $key      Field id.
	 * @param mixed  $default  Fallback value.
	 *
	 * @return mixed
	 */
	function mirad_options_get( string $panel_id, string $key, $default = null ) {
		$panel = PanelRegistry::get( $panel_id );

		if ( $panel ) {
			$value = $panel->get( $key, $default );

			return ( null === $value && null !== $default ) ? $default : $value;
		}

		$all = get_option( sanitize_key( $panel_id ), array() );

		return is_array( $all ) && array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}
}

if ( ! function_exists( 'mirad_options_all' ) ) {
	/**
	 * Read every value of a panel, with defaults merged in.
	 *
	 * @param string $panel_id Panel id.
	 *
	 * @return array<string, mixed>
	 */
	function mirad_options_all( string $panel_id ): array {
		$panel = PanelRegistry::get( $panel_id );

		if ( $panel ) {
			return $panel->get_values();
		}

		$all = get_option( sanitize_key( $panel_id ), array() );

		return is_array( $all ) ? $all : array();
	}
}

if ( ! function_exists( 'mirad_options_panel' ) ) {
	/**
	 * Get a registered panel object.
	 *
	 * @param string $panel_id Panel id.
	 *
	 * @return \Mirad\Options\Panel\Panel|null
	 */
	function mirad_options_panel( string $panel_id ) {
		return PanelRegistry::get( $panel_id );
	}
}

if ( ! function_exists( 'mirad_options_color_to_array' ) ) {
	/**
	 * Convert a canonical color string to an RGBA tuple.
	 *
	 * @param string $color Color string.
	 *
	 * @return array{0:int,1:int,2:int,3:float}|null
	 */
	function mirad_options_color_to_array( string $color ): ?array {
		return Color::parse( $color );
	}
}
