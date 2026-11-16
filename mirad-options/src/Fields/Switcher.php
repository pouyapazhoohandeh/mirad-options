<?php
/**
 * Switcher field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Boolean toggle.
 */
final class Switcher extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'switcher';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'default'  => false,
				'text_on'  => __( 'Enabled', 'mirad-options' ),
				'text_off' => __( 'Disabled', 'mirad-options' ),
		)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( $raw ) {
		if ( is_string( $raw ) ) {
			$raw = in_array( strtolower( $raw ), array( '1', 'true', 'on', 'yes' ), true );
		}

		return (bool) $raw;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( $value, string $name ): string {
		$id       = $this->control_id( $name );
		$checked  = (bool) $value;
		$text_on  = (string) $this->arg( 'text_on', __( 'Enabled', 'mirad-options' ) );
		$text_off = (string) $this->arg( 'text_off', __( 'Disabled', 'mirad-options' ) );

		return sprintf(
			'<label class="mirad-switch" for="%1$s">'
			. '<input type="checkbox" id="%1$s" name="%2$s" value="1" class="mirad-switch__input"%3$s%4$s%5$s />'
			. '<span class="mirad-switch__track" aria-hidden="true"><span class="mirad-switch__thumb"></span></span>'
			. '<span class="mirad-switch__text">'
			. '<span class="mirad-switch__text-on">%6$s</span>'
			. '<span class="mirad-switch__text-off">%7$s</span>'
			. '</span>'
			. '</label>',
			esc_attr( $id ),
			esc_attr( $name ),
			$checked ? ' checked' : '',
			$this->state_attrs(),
			$this->extra_attrs(),
			esc_html( $text_on ),
			esc_html( $text_off )
		);
	}
}
