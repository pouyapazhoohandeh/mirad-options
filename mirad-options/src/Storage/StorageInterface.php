<?php
/**
 * Storage contract.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Contract for panel storage adapters.
 */
interface StorageInterface {

	/**
	 * Get every stored value for a panel.
	 *
	 * @param string $panel_id Panel id.
	 *
	 * @return array<string, mixed>
	 */
	public function get_all( string $panel_id ): array;

	/**
	 * Get a single value.
	 *
	 * @param string $panel_id Panel id.
	 * @param string $key      Field id.
	 * @param mixed  $default  Fallback value.
	 *
	 * @return mixed
	 */
	public function get( string $panel_id, string $key, $default = null );

	/**
	 * Merge values into the stored set.
	 *
	 * @param string               $panel_id Panel id.
	 * @param array<string, mixed> $values   Sanitized values.
	 */
	public function update( string $panel_id, array $values ): bool;

	/**
	 * Replace the whole stored set.
	 *
	 * @param string               $panel_id Panel id.
	 * @param array<string, mixed> $values   Sanitized values.
	 */
	public function replace( string $panel_id, array $values ): bool;

	/**
	 * Delete all stored values.
	 *
	 * @param string $panel_id Panel id.
	 */
	public function delete( string $panel_id ): bool;
}
