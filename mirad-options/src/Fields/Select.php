<?php
/**
 * Select field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

use Mirad\Options\View\Icons;

defined( 'ABSPATH' ) || exit;

/**
 * Native select control with a choice allowlist.
 */
final class Select extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'select';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'choices'     => array(),
				'multiple'    => false,
				'searchable'  => false,
				'placeholder' => '',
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
		$id          = $this->control_id( $name );
		$choices     = $this->arg( 'choices', array() );
		$choices     = is_array( $choices ) ? $choices : array();
		$placeholder = (string) $this->arg( 'placeholder', '' );

		if ( ! empty( $this->args['multiple'] ) ) {
			return $this->render_multiple( $id, $name, $choices, $value, $placeholder );
		}

		$selected = $this->string_value( $value );
		$options  = '';

		if ( '' !== $placeholder ) {
			$options .= '<option value="">' . esc_html( $placeholder ) . '</option>';
		}

		foreach ( $choices as $key => $label ) {
			$key      = (string) $key;
			$options .= sprintf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( $key ),
				$key === $selected ? ' selected' : '',
				esc_html( is_scalar( $label ) ? (string) $label : $key )
			);
		}

		$select = sprintf(
			'<select id="%1$s" name="%2$s" class="%3$s"%4$s%5$s%6$s>%7$s</select>',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $this->classes( 'mirad-select' ) ),
			! empty( $this->args['searchable'] ) ? ' data-searchable="1"' : '',
			$this->state_attrs(),
			$this->extra_attrs(),
			$options
		);

		return '<div class="mirad-select-wrap">'
			. $select
			. '<span class="mirad-select__arrows" aria-hidden="true">'
			. Icons::get( 'arrow-down', 'mirad-select__arrow mirad-select__arrow--down' )
			. Icons::get( 'arrow-up', 'mirad-select__arrow mirad-select__arrow--up' )
			. '</span>'
			. '</div>';
	}

	/**
	 * Render a custom multiple select using a native details/summary control.
	 *
	 * @param string               $id          Control id.
	 * @param string               $name        Input name.
	 * @param array<string, mixed> $choices     Choices.
	 * @param mixed                $value       Stored value.
	 * @param string               $placeholder Placeholder text.
	 */
	private function render_multiple( string $id, string $name, array $choices, $value, string $placeholder ): string {
		$selected_keys   = is_array( $value ) ? array_map( 'strval', $value ) : array();
		$selected_labels = array();
		$options         = '';
		$disabled        = ! empty( $this->args['disabled'] ) || ! empty( $this->args['readonly'] );

		if ( '' === $placeholder ) {
			$placeholder = __( 'Select…', 'mirad-options' );
		}

		foreach ( $choices as $key => $label ) {
			$key       = (string) $key;
			$text      = is_scalar( $label ) ? (string) $label : $key;
			$is_active = in_array( $key, $selected_keys, true );

			if ( $is_active ) {
				$selected_labels[] = $text;
			}

			$options .= sprintf(
				'<label class="mirad-multiselect__option">'
				. '<input type="checkbox" name="%1$s" value="%2$s"%3$s%4$s />'
				. '<span class="mirad-multiselect__label">%5$s</span>'
				. '</label>',
				esc_attr( $name . '[]' ),
				esc_attr( $key ),
				$is_active ? ' checked' : '',
				$disabled ? ' disabled' : '',
				esc_html( $text )
			);
		}

		$separator    = is_rtl() ? '، ' : ', ';
		$summary_text = ! empty( $selected_labels ) ? implode( $separator, $selected_labels ) : $placeholder;

		return sprintf(
			'<details class="%1$s" id="%2$s" data-multiselect data-placeholder="%3$s"%4$s>'
			. '<summary class="mirad-multiselect__control"%5$s>'
			. '<span class="mirad-multiselect__summary%6$s">%7$s</span>'
			. '<span class="mirad-multiselect__arrow" aria-hidden="true">%8$s</span>'
			. '</summary>'
			. '<div class="mirad-multiselect__panel">%9$s</div>'
			. '</details>',
			esc_attr( $this->classes( 'mirad-multiselect' ) ),
			esc_attr( $id ),
			esc_attr( $placeholder ),
			$disabled ? ' aria-disabled="true"' : '',
			$disabled ? ' aria-disabled="true"' : '',
			empty( $selected_labels ) ? ' is-placeholder' : '',
			esc_html( $summary_text ),
			Icons::get( 'arrow-down', 'mirad-multiselect__icon' ),
			$options
		);
	}
}
