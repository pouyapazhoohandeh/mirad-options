<?php
/**
 * Server side renderer.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\View;

use Mirad\Options\Fields\AbstractField;
use Mirad\Options\Panel\Panel;
use Mirad\Options\Panel\Section;
use Mirad\Options\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the panel using simple PHP templates.
 */
final class Renderer {

	/**
	 * Render a full panel.
	 *
	 * @param Panel $panel Panel instance.
	 */
	public static function render( Panel $panel ): string {
		$args     = $panel->args();
		$sections = $panel->sections();
		$values   = $panel->get_values();
		$active   = isset( $sections[0] ) ? $sections[0]->id() : '';

		return self::template(
			'panel',
			array(
				'panel'    => $panel,
				'args'     => $args,
				'sections' => $sections,
				'values'   => $values,
				'active'   => $active,
				'dir'      => is_rtl() ? 'rtl' : 'ltr',
				'theme'    => isset( $args['ui']['theme'] ) ? (string) $args['ui']['theme'] : 'auto',
				'glass'    => ! empty( $args['ui']['glass'] ),
			)
		);
	}

	/**
	 * Render one section.
	 *
	 * @param Panel                $panel   Panel.
	 * @param Section              $section Section.
	 * @param array<string, mixed> $values  Current values.
	 * @param string               $active  Active section id.
	 */
	public static function section( Panel $panel, Section $section, array $values, string $active = '' ): string {
		return self::template(
			'section',
			array(
				'panel'   => $panel,
				'section' => $section,
				'values'  => $values,
				'active'  => $active,
			)
		);
	}

	/**
	 * Render one field row.
	 *
	 * @param AbstractField $field   Field.
	 * @param mixed         $value   Current value.
	 * @param string        $name    Input name.
	 * @param string        $context Section id or "repeater".
	 */
	public static function field( AbstractField $field, $value, string $name, string $context = '' ): string {
		if ( ! $field->is_data_field() ) {
			$dependency = $field->arg( 'dependency', array() );
			$dep_attr   = ! empty( $dependency ) ? ' data-dependency="' . esc_attr( (string) wp_json_encode( $dependency ) ) . '"' : '';
			$id_attr    = '' !== $field->id() ? ' data-field-id="' . esc_attr( $field->id() ) . '"' : '';

			return '<div class="mirad-field mirad-field--nondata" data-type="' . esc_attr( $field->field_type() ) . '"' . $dep_attr . $id_attr . '>'
				. $field->render( $value, $name )
				. '</div>';
		}

		$dependency = $field->arg( 'dependency', array() );
		$control_id = $field->control_id( $name );

		return self::template(
			'field-row',
			array(
				'field'          => $field,
				'value'          => $value,
				'name'           => $name,
				'control_id'     => $control_id,
				'control'        => $field->render( $value, $name ),
				'dependency_json' => ! empty( $dependency ) ? (string) wp_json_encode( $dependency ) : '',
				'context'        => $context,
			)
		);
	}

	/**
	 * Render a template file.
	 *
	 * @param string               $name Template name without extension.
	 * @param array<string, mixed> $vars Template variables.
	 */
	public static function template( string $name, array $vars = array() ): string {
		if ( ! preg_match( '/^[a-z0-9_-]+$/', $name ) ) {
			return '';
		}

		$file = __DIR__ . '/templates/' . $name . '.php';

		if ( ! is_readable( $file ) ) {
			return '';
		}

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- Controlled template variables.
		extract( $vars, EXTR_SKIP );

		ob_start();
		include $file;

		return (string) ob_get_clean();
	}

	/**
	 * Build a dashicon class.
	 *
	 * @param string $icon Icon slug.
	 */
	public static function dashicon( string $icon ): string {
		$icon = trim( $icon );

		if ( '' === $icon ) {
			return 'dashicons-admin-generic';
		}

		return str_starts_with( $icon, 'dashicons-' ) ? $icon : 'dashicons-' . sanitize_html_class( $icon );
	}

	/**
	 * Render an icon element.
	 *
	 * @param string $icon Icon slug or URL.
	 */
	public static function icon( string $icon ): string {
		if ( preg_match( '#^https?://#i', $icon ) ) {
			return '<img class="mirad-icon-img" src="' . esc_url( $icon ) . '" alt="" aria-hidden="true" />';
		}

		if ( Icons::exists( $icon ) ) {
			return Icons::get( $icon );
		}

		return '<span class="dashicons ' . esc_attr( self::dashicon( $icon ) ) . '" aria-hidden="true"></span>';
	}

	/**
	 * Sanitize a header logo URL.
	 *
	 * @param mixed $logo Logo URL.
	 */
	public static function logo_url( $logo ): string {
		return Sanitizer::url( $logo );
	}
}

