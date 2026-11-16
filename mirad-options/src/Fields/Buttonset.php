<?php
/**
 * Buttonset field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Segmented button group backed by radio/checkbox inputs.
 */
final class Buttonset extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'buttonset';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'choices'  => array(),
				'multiple' => false,
		)
		);
	}

	/**
	 * Valid choice keys.
	 *
	 * @return string[]
	 */
	private function choice_keys(): array {
		$choices = $this->arg( 'choices', array() );

		return is_array( $choices ) ? array_map( 'strval', array_keys( $choices ) ) : array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( $raw ) {
		$keys = $this->choice_keys();

		if ( ! empty( $this->args['multiple'] ) ) {
			if ( ! is_array( $raw ) ) {
				return array();
			}

			$clean = array();

			foreach ( $raw as $item ) {
				$item = is_scalar( $item ) ? (string) $item : '';

				if ( in_array( $item, $keys, true ) ) {
					$clean[] = $item;
				}
			}

			return array_values( array_unique( $clean ) );
		}

		if ( ! is_scalar( $raw ) ) {
			return '';
		}

		$value = (string) $raw;

		return in_array( $value, $keys, true ) ? $value : '';
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( $value, string $name ): string {
		$id       = $this->control_id( $name );
		$multiple = ! empty( $this->args['multiple'] );
		$choices  = $this->arg( 'choices', array() );
		$choices  = is_array( $choices ) ? $choices : array();
		$selected = $multiple ? ( is_array( $value ) ? array_map( 'strval', $value ) : array() ) : array( $this->string_value( $value ) );
		$type     = $multiple ? 'checkbox' : 'radio';
		$html     = sprintf(
			'<div class="%1$s" role="%2$s"%3$s>',
			esc_attr( $this->classes( 'mirad-buttonset' ) ),
			$multiple ? 'group' : 'radiogroup',
			$this->extra_attrs()
		);
		$index    = 0;

		foreach ( $choices as $key => $label ) {
			$key      = (string) $key;
			$input_id = 0 === $index ? $id : $id . '-' . $index;

			$html .= sprintf(
				'<label class="mirad-buttonset__item" for="%1$s">'
				. '<input type="%2$s" id="%1$s" name="%3$s" value="%4$s"%5$s class="mirad-buttonset__input" />'
				. '<span class="mirad-buttonset__label">%6$s</span>'
				. '</label>',
				esc_attr( $input_id ),
				esc_attr( $type ),
				esc_attr( $multiple ? $name . '[]' : $name ),
				esc_attr( $key ),
				in_array( $key, $selected, true ) ? ' checked' : '',
				esc_html( is_scalar( $label ) ? (string) $label : $key )
			);

			++$index;
		}

		return $html . '</div>';
	}
}
