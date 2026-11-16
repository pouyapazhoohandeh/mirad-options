<?php
/**
 * Heading pseudo field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Visual group heading. Stores no data.
 */
final class Heading extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'heading';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'level' => 3,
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
		$level = (int) $this->arg( 'level', 3 );
		$level = in_array( $level, array( 2, 3, 4 ), true ) ? $level : 3;
		$desc  = $this->description();

		return sprintf(
			'<div class="mirad-heading"><h%1$d class="mirad-heading__title">%2$s</h%1$d>%3$s</div>',
			$level,
			esc_html( $this->title() ),
			'' !== $desc ? '<p class="mirad-heading__desc">' . esc_html( $desc ) . '</p>' : ''
		);
	}
}
