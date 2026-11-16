<?php
/**
 * Capability helpers.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Thin wrapper around capability checks.
 */
final class Capability {

	/**
	 * Check whether the current user has a capability.
	 *
	 * @param string $capability Capability name.
	 */
	public static function user_can( string $capability ): bool {
		if ( '' === $capability ) {
			return true;
		}

		return current_user_can( $capability );
	}
}
