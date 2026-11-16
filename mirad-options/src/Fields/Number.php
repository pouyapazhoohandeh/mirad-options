<?php
/**
 * Number field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Numeric input with min/max clamping.
 */
final class Number extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'number';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'min'         => null,
				'max'         => null,
				'step'        => '1',
				'unit'        => '',
				'placeholder' => '',
		)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( $raw ) {
		if ( ! is_numeric( $raw ) ) {
			return '';
		}

		$value = (float) $raw;
		$min   = $this->arg( 'min', null );
		$max   = $this->arg( 'max', null );

		if ( is_numeric( $min ) ) {
			$value = max( $value, (float) $min );
		}

		if ( is_numeric( $max ) ) {
			$value = min( $value, (float) $max );
		}

		return ( (float) (int) $value === $value ) ? (int) $value : $value;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( $value, string $name ): string {
		$id    = $this->control_id( $name );
		$min   = $this->arg( 'min', null );
		$max   = $this->arg( 'max', null );
		$unit  = (string) $this->arg( 'unit', '' );
		$input = sprintf(
			'<input type="number" id="%1$s" name="%2$s" value="%3$s" class="%4$s" step="%5$s" placeholder="%6$s" dir="ltr"%7$s%8$s%9$s />',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $this->string_value( $value ) ),
			esc_attr( $this->classes( 'mirad-input', 'mirad-input--number' ) ),
			esc_attr( (string) $this->arg( 'step', '1' ) ),
			esc_attr( (string) $this->arg( 'placeholder', '' ) ),
			is_numeric( $min ) ? ' min="' . esc_attr( (string) $min ) . '"' : '',
			is_numeric( $max ) ? ' max="' . esc_attr( (string) $max ) . '"' : '',
			$this->state_attrs() . $this->extra_attrs()
		);

		if ( '' === $unit ) {
			return $input;
		}

		return '<div class="mirad-number">' . $input . '<span class="mirad-number__unit">' . esc_html( $unit ) . '</span></div>';
	}
}
