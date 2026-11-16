<?php
/**
 * Textarea field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Multi line text input.
 */
final class Textarea extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'textarea';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'rows'       => 5,
				'maxlength'  => 0,
				'allow_html' => false,
				'placeholder' => '',
		)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}

		return ! empty( $this->args['allow_html'] )
			? wp_kses_post( $raw )
			: sanitize_textarea_field( $raw );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( $value, string $name ): string {
		$id        = $this->control_id( $name );
		$rows      = max( 1, (int) $this->arg( 'rows', 5 ) );
		$maxlength = (int) $this->arg( 'maxlength', 0 );

		return sprintf(
			'<textarea id="%1$s" name="%2$s" rows="%3$s" class="%4$s" placeholder="%5$s"%6$s%7$s>%8$s</textarea>',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( (string) $rows ),
			esc_attr( $this->classes( 'mirad-textarea' ) ),
			esc_attr( (string) $this->arg( 'placeholder', '' ) ),
			$maxlength > 0 ? ' maxlength="' . esc_attr( (string) $maxlength ) . '"' : '',
			$this->state_attrs() . $this->extra_attrs(),
			esc_textarea( $this->string_value( $value ) )
		);
	}
}
