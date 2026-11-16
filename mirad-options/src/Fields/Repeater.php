<?php
/**
 * Repeater field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

use Mirad\Options\View\Icons;

defined( 'ABSPATH' ) || exit;

/**
 * Repeatable group of child fields.
 */
final class Repeater extends AbstractField {

	/**
	 * Child fields keyed by id.
	 *
	 * @var array<string, AbstractField>
	 */
	private array $children = array();

	/**
	 * Nesting depth.
	 */
	private int $depth = 0;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $args Field args.
	 */
	public function __construct( array $args ) {
		parent::__construct( $args );

		$this->depth = isset( $this->args['_depth'] ) ? (int) $this->args['_depth'] : 0;
		$max_depth   = (int) apply_filters( 'mirad_options/repeater_max_depth', 3 );
		$children    = isset( $this->args['fields'] ) && is_array( $this->args['fields'] ) ? $this->args['fields'] : array();

		foreach ( $children as $child_args ) {
			if ( ! is_array( $child_args ) || empty( $child_args['type'] ) ) {
				continue;
			}

			$child_args['_depth'] = $this->depth + 1;

			if ( 'repeater' === $child_args['type'] && ( $this->depth + 1 ) > $max_depth ) {
				continue;
			}

			$child = FieldRegistry::create( $child_args );

			if ( $child instanceof AbstractField && '' !== $child->id() ) {
				$this->children[ $child->id() ] = $child;
			}
		}
	}

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'repeater';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'fields'       => array(),
				'min'          => 0,
				'max'          => 50,
				'button_label' => __( 'Add item', 'mirad-options' ),
				'row_title'    => '',
				'collapsed'    => false,
				'sortable'     => true,
				'default'      => array(),
				'_depth'       => 0,
		)
		);
	}

	/**
	 * Child fields.
	 *
	 * @return array<string, AbstractField>
	 */
	public function children(): array {
		return $this->children;
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$max  = (int) $this->arg( 'max', 50 );
		$max  = $max > 0 ? $max : 50;
		$rows = array();

		foreach ( array_slice( array_values( $raw ), 0, $max ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$clean = array(
				'_key' => isset( $row['_key'] ) && is_scalar( $row['_key'] ) ? sanitize_key( (string) $row['_key'] ) : '',
			);

			if ( '' === $clean['_key'] ) {
				$clean['_key'] = substr( wp_generate_password( 12, false, false ), 0, 10 );
			}

			foreach ( $this->children as $child ) {
				if ( ! $child->is_data_field() ) {
					continue;
				}

				$child_id          = $child->id();
				$clean[ $child_id ] = $child->sanitize( $row[ $child_id ] ?? null );
			}

			$rows[] = $clean;
		}

		return $rows;
	}

	/**
	 * {@inheritDoc}
	 */
	public function validate( $value ) {
		$parent = parent::validate( $value );

		if ( is_wp_error( $parent ) ) {
			return $parent;
		}

		if ( ! is_array( $value ) ) {
			$value = array();
		}

		$min = (int) $this->arg( 'min', 0 );

		if ( $min > 0 && count( $value ) < $min ) {
			return new \WP_Error(
				'min_rows',
				/* translators: %d: minimum rows. */
				sprintf( __( 'At least %d rows are required.', 'mirad-options' ), $min )
			);
		}

		if ( empty( $value ) ) {
			return true;
		}

		$errors = new \WP_Error();

		foreach ( array_values( $value ) as $index => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			foreach ( $this->children as $child ) {
				if ( ! $child->is_data_field() ) {
					continue;
				}

				$result = $child->validate( $row[ $child->id() ] ?? null );

				if ( is_wp_error( $result ) ) {
					foreach ( $result->get_error_messages() as $message ) {
						$errors->add(
							$result->get_error_code(),
							/* translators: 1: row number, 2: validation message. */
							sprintf( __( 'Row %1$d: %2$s', 'mirad-options' ), $index + 1, $message )
						);
					}
				}
			}
		}

		return $errors->has_errors() ? $errors : true;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( $value, string $name ): string {
		$rows      = is_array( $value ) ? array_values( $value ) : array();
		$base      = $name;
		$max       = (int) $this->arg( 'max', 50 );
		$max       = $max > 0 ? $max : 50;
		$sortable  = ! empty( $this->args['sortable'] );
		$collapsed = ! empty( $this->args['collapsed'] );
		$html      = sprintf(
			'<div class="mirad-repeater" data-min="%1$d" data-max="%2$d" data-sortable="%3$d" data-collapsed="%4$d" data-next-index="%5$d" data-title-field="%6$s">'
			. '<div class="mirad-repeater__rows" data-repeater-rows>',
			(int) $this->arg( 'min', 0 ),
			$max,
			$sortable ? 1 : 0,
			$collapsed ? 1 : 0,
			count( $rows ),
			esc_attr( (string) $this->arg( 'row_title', '' ) )
		);

		foreach ( $rows as $index => $row ) {
			$html .= $this->render_row( $index, is_array( $row ) ? $row : array(), $base );
		}

		$html .= '</div>';
		$html .= '<template class="mirad-repeater__template">' . $this->render_row( '__i__', array(), $base ) . '</template>';
		$html .= sprintf(
			'<button type="button" class="mirad-btn mirad-btn--ghost mirad-repeater__add" data-repeater-add>%1$s</button>'
			. '</div>',
			esc_html( (string) $this->arg( 'button_label', __( 'Add item', 'mirad-options' ) ) )
		);

		return $html;
	}

	/**
	 * Render a single row.
	 *
	 * @param int|string           $index Row index or __i__ placeholder.
	 * @param array<string, mixed> $row   Row values.
	 * @param string               $base  Base input name.
	 */
	private function render_row( $index, array $row, string $base ): string {
		$index     = (string) $index;
		$sortable  = ! empty( $this->args['sortable'] );
		$collapsed = ! empty( $this->args['collapsed'] );
		$key       = isset( $row['_key'] ) && is_scalar( $row['_key'] ) ? sanitize_key( (string) $row['_key'] ) : '';
		$title_id  = (string) $this->arg( 'row_title', '' );
		$title     = '';

		if ( '' !== $title_id && isset( $this->children[ $title_id ] ) ) {
			$title_value = $row[ $title_id ] ?? '';
			$title       = is_scalar( $title_value ) ? (string) $title_value : '';
		}

		if ( '' === $title ) {
			$title = '__i__' === $index
				? __( 'New item', 'mirad-options' )
				/* translators: %d: row number. */
				: sprintf( __( 'Item %d', 'mirad-options' ), (int) $index + 1 );
		}

		$drag_icon   = $sortable ? Icons::get( 'category-2', 'mirad-repeater__drag-icon' ) : '';
		$toggle_icon = Icons::get( 'arrow-down', 'mirad-repeater__toggle-icon' );
		$remove_icon = Icons::get( 'logout', 'mirad-repeater__remove-icon' );
		$html = sprintf(
			'<div class="mirad-repeater__row%1$s" data-repeater-row data-index="%2$s">'
			. '<div class="mirad-repeater__row-head">'
			. '%3$s'
			. '<span class="mirad-repeater__row-title">%4$s</span>'
			. '<div class="mirad-repeater__row-actions">'
			. '<button type="button" class="mirad-icon-btn" data-repeater-toggle aria-label="%5$s">%9$s</button>'
			. '<button type="button" class="mirad-icon-btn mirad-icon-btn--danger" data-repeater-remove aria-label="%6$s">%10$s</button>'
			. '</div></div>'
			. '<div class="mirad-repeater__row-body">'
			. '<input type="hidden" name="%7$s[%2$s][_key]" value="%8$s" class="mirad-repeater__key" />',
			$collapsed ? ' is-collapsed' : '',
			esc_attr( $index ),
			$sortable ? '<button type="button" class="mirad-repeater__drag" data-repeater-drag aria-label="' . esc_attr__( 'Drag to reorder', 'mirad-options' ) . '">' . $drag_icon . '</button>' : '',
			esc_html( $title ),
			esc_attr__( 'Toggle row', 'mirad-options' ),
			esc_attr__( 'Remove row', 'mirad-options' ),
			esc_attr( $base ),
			esc_attr( $key ),
			$toggle_icon,
			$remove_icon
		);
		foreach ( $this->children as $child ) {
			$child_name = $base . '[' . $index . '][' . $child->id() . ']';
			$child_value = $row[ $child->id() ] ?? $child->arg( 'default' );

			if ( ! $child->is_data_field() ) {
				$html .= '<div class="mirad-field mirad-field--nondata" data-type="' . esc_attr( $child->field_type() ) . '">'
					. $child->render( $child_value, $child_name )
					. '</div>';
				continue;
			}

			$control_id = $child->control_id( $child_name );

			$html .= '<div class="mirad-field" data-field-id="' . esc_attr( $child->id() ) . '" data-type="' . esc_attr( $child->field_type() ) . '">'
				. '<div class="mirad-field__head"><label class="mirad-field__label" for="' . esc_attr( $control_id ) . '">' . esc_html( $child->title() ) . '</label>';

			if ( '' !== $child->description() ) {
				$html .= '<p class="mirad-field__desc">' . esc_html( $child->description() ) . '</p>';
			}

			$html .= '</div><div class="mirad-field__control">' . $child->render( $child_value, $child_name ) . '</div></div>';
		}

		return $html . '</div></div>';
	}
}

