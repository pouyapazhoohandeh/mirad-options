<?php
/**
 * Text input field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Single line text input.
 */
final class Text extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'text';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'placeholder' => '',
				'maxlength'   => 0,
				'pattern'     => '',
				'input_type'  => 'text',
		)
		);
	}

	/**
	 * Allowed input types.
	 *
	 * @return string[]
	 */
	private function allowed_input_types(): array {
		return array( 'text', 'email', 'url', 'password', 'search', 'tel' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}

		$input_type = (string) $this->arg( 'input_type', 'text' );

		if ( 'email' === $input_type ) {
			return sanitize_email( $raw );
		}

		if ( 'url' === $input_type ) {
			return esc_url_raw( $raw, array( 'http', 'https' ) );
		}

		return sanitize_text_field( $raw );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( $value, string $name ): string {
		$input_type = (string) $this->arg( 'input_type', 'text' );
		$input_type = in_array( $input_type, $this->allowed_input_types(), true ) ? $input_type : 'text';
		$id         = $this->control_id( $name );
		$maxlength  = (int) $this->arg( 'maxlength', 0 );
		$pattern    = (string) $this->arg( 'pattern', '' );
		$dir        = in_array( $input_type, array( 'email', 'url', 'password' ), true ) ? ' dir="ltr"' : '';

		return sprintf(
			'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="%5$s" placeholder="%6$s"%7$s%8$s%9$s%10$s />',
			esc_attr( $input_type ),
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $this->string_value( $value ) ),
			esc_attr( $this->classes( 'mirad-input' ) ),
			esc_attr( (string) $this->arg( 'placeholder', '' ) ),
			$maxlength > 0 ? ' maxlength="' . esc_attr( (string) $maxlength ) . '"' : '',
			'' !== $pattern ? ' pattern="' . esc_attr( $pattern ) . '"' : '',
			$dir,
			$this->state_attrs() . $this->extra_attrs()
		);
	}
}
