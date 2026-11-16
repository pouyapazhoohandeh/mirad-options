<?php
/**
 * Nonce helpers.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Thin wrapper around the WordPress nonce API.
 */
final class Nonce {

	/**
	 * Create a nonce.
	 *
	 * @param string $action Action name.
	 */
	public static function create( string $action ): string {
		return wp_create_nonce( $action );
	}

	/**
	 * Verify a nonce.
	 *
	 * @param string $nonce  Nonce value.
	 * @param string $action Action name.
	 */
	public static function verify( string $nonce, string $action ): bool {
		return (bool) wp_verify_nonce( $nonce, $action );
	}
}
