<?php
/**
 * Divider pseudo field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Horizontal separator. Stores no data.
 */
final class Divider extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'divider';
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
		return '<hr class="mirad-divider" />';
	}
}
