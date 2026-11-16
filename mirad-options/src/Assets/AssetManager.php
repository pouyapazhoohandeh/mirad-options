<?php
/**
 * Conditional asset loading.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Assets;

use Mirad\Options\Core\Loader;
use Mirad\Options\Fields\Color;
use Mirad\Options\Panel\Panel;
use Mirad\Options\Panel\PanelRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Enqueues CSS/JS only on panel screens.
 */
final class AssetManager {

	/**
	 * Enqueue assets when a panel page is displayed.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public static function enqueue( string $hook_suffix ): void {
		$panel = self::panel_for_hook( $hook_suffix );

		if ( ! $panel ) {
			return;
		}

		$version = defined( 'MIRAD_OPTIONS_VERSION' ) ? (string) MIRAD_OPTIONS_VERSION : '1.0.0';
		$url     = defined( 'MIRAD_OPTIONS_URL' ) ? (string) MIRAD_OPTIONS_URL : Loader::url();

		wp_enqueue_style( 'dashicons' );

		$font       = 'mirad-options-font-' . $version;
		$tokens     = 'mirad-options-tokens-' . $version;
		$base       = 'mirad-options-base-' . $version;
		$components = 'mirad-options-components-' . $version;
		$glass      = 'mirad-options-glass-' . $version;

		wp_enqueue_style( $font, $url . 'assets/css/font.css', array(), $version );
		wp_enqueue_style( $tokens, $url . 'assets/css/tokens.css', array( $font ), $version );
		wp_enqueue_style( $base, $url . 'assets/css/base.css', array( $tokens ), $version );
		wp_enqueue_style( $components, $url . 'assets/css/components.css', array( $base ), $version );
		wp_enqueue_style( $glass, $url . 'assets/css/glass.css', array( $components ), $version );

		wp_enqueue_media();

		$toast    = 'mirad-options-toast-' . $version;
		$color    = 'mirad-options-color-' . $version;
		$image    = 'mirad-options-image-' . $version;
		$repeater = 'mirad-options-repeater-' . $version;
		$core     = 'mirad-options-core-' . $version;

		wp_enqueue_script( $toast, $url . 'assets/js/toast.js', array(), $version, true );
		wp_enqueue_script( $color, $url . 'assets/js/fields/color.js', array( $toast ), $version, true );
		wp_enqueue_script( $image, $url . 'assets/js/fields/image.js', array( $toast ), $version, true );
		wp_enqueue_script( $repeater, $url . 'assets/js/fields/repeater.js', array( $toast ), $version, true );
		wp_enqueue_script( $core, $url . 'assets/js/core.js', array( $toast, $color, $image, $repeater ), $version, true );

		wp_localize_script(
			$core,
			'MiradOptionsData',
			array(
				'panelId'  => $panel->id(),
				'restUrl'  => esc_url_raw( rest_url( 'mirad-options/v1/' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'adminUrl' => esc_url_raw( admin_url( 'admin-post.php' ) ),
				'values'   => $panel->get_values(),
				'fields'   => $panel->to_js()['fields'],
				'direction' => is_rtl() ? 'rtl' : 'ltr',
				'strings'  => array(
					'saving'           => __( 'Saving…', 'mirad-options' ),
					'saved'            => __( 'Changes saved.', 'mirad-options' ),
					'noChanges'        => __( 'No changes to save.', 'mirad-options' ),
					'validationFailed' => __( 'Some fields need attention.', 'mirad-options' ),
					'forbidden'        => __( 'Your session has expired. Reload the page and try again.', 'mirad-options' ),
					'networkError'     => __( 'Could not reach the server.', 'mirad-options' ),
					'saveFailed'       => __( 'The settings could not be saved.', 'mirad-options' ),
					'unsaved'          => __( 'You have unsaved changes.', 'mirad-options' ),
					'confirmLeave'     => __( 'You have unsaved changes. Leave this page?', 'mirad-options' ),
					'dirty'            => __( 'Unsaved changes', 'mirad-options' ),
					'colorInvalid'     => __( 'Invalid color. Try #0063ba, rgb(0, 99, 186) or rgba(0, 99, 186, 0.5).', 'mirad-options' ),
					'addRow'           => __( 'Add item', 'mirad-options' ),
					'removeRow'        => __( 'Remove', 'mirad-options' ),
					'selectImage'      => __( 'Select image', 'mirad-options' ),
					'noImage'          => __( 'No image selected', 'mirad-options' ),
					'reset'            => __( 'Reset to defaults', 'mirad-options' ),
					'resetting'        => __( 'Resetting…', 'mirad-options' ),
					'resetConfirm'     => __( 'Reset all settings in this panel to their defaults?', 'mirad-options' ),
					'error'            => __( 'Something went wrong.', 'mirad-options' ),
				),
			)
		);

		wp_set_script_translations( $core, 'mirad-options', defined( 'MIRAD_OPTIONS_PATH' ) ? MIRAD_OPTIONS_PATH . '/languages' : Loader::path( 'languages' ) );

		self::inline_theme( $panel, $tokens );
	}

	/**
	 * Find the panel registered for a hook suffix.
	 *
	 * @param string $hook_suffix Hook suffix.
	 */
	private static function panel_for_hook( string $hook_suffix ): ?Panel {
		foreach ( PanelRegistry::all() as $panel ) {
			if ( $panel->hook_suffix() === $hook_suffix ) {
				return $panel;
			}
		}

		return null;
	}

	/**
	 * Apply the theme filter as scoped CSS variables.
	 *
	 * @param Panel  $panel  Panel.
	 * @param string $handle Style handle.
	 */
	private static function inline_theme( Panel $panel, string $handle ): void {
		$theme = apply_filters(
			'mirad_options/theme',
			array(
				'brand'  => '#0063ba',
				'radius' => 18,
				'mode'   => 'auto',
			),
			$panel->id()
		);

		if ( ! is_array( $theme ) ) {
			return;
		}

		$brand  = isset( $theme['brand'] ) && is_string( $theme['brand'] ) ? Color::parse( $theme['brand'] ) : null;
		$radius = isset( $theme['radius'] ) && is_numeric( $theme['radius'] ) ? (int) $theme['radius'] : 0;
		$css    = '';

		if ( is_array( $brand ) ) {
			[ $r, $g, $b ] = $brand;
			$css          .= '--mirad-brand:rgb(' . (int) $r . ', ' . (int) $g . ', ' . (int) $b . ');';
		}

		if ( $radius >= 0 && isset( $theme['radius'] ) ) {
			$css .= '--mirad-radius-lg:' . $radius . 'px;';
		}

		if ( '' !== $css ) {
			wp_add_inline_style( $handle, '.mirad-app[data-mirad-panel="' . esc_attr( $panel->id() ) . '"]{' . $css . '}' );
		}
	}
}
