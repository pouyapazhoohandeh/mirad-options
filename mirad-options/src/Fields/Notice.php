<?php
/**
 * Notice pseudo field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Inline notice. Stores no data.
 */
final class Notice extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'notice';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'level'   => 'info',
				'message' => '',
		)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_data_field(): bool {
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( $raw ) {
		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( $value, string $name ): string {
		$level   = (string) $this->arg( 'level', 'info' );
		$level   = in_array( $level, array( 'info', 'success', 'warning', 'danger' ), true ) ? $level : 'info';
		$message = (string) $this->arg( 'message', '' );
		$title   = $this->title();

		if ( '' === $message ) {
			$message = $title;
			$title   = '';
		}

		return sprintf(
			'<div class="mirad-notice mirad-notice--%1$s" role="note">%2$s<div class="mirad-notice__body">%3$s</div></div>',
			esc_attr( $level ),
			'' !== $title ? '<strong class="mirad-notice__title">' . esc_html( $title ) . '</strong>' : '',
			wp_kses_post( $message )
		);
	}
}
