<?php
/**
 * Default wp_options storage adapter.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Stores each panel as a single option row.
 */
final class OptionStorage implements StorageInterface {

	/**
	 * Option name.
	 */
	private string $option_name;

	/**
	 * Autoload flag.
	 */
	private bool $autoload;

	/**
	 * Storage scope: site or network.
	 */
	private string $scope;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $args Storage args.
	 * @param string               $fallback_name Fallback option name.
	 */
	public function __construct( array $args = array(), string $fallback_name = '' ) {
		$this->option_name = isset( $args['option_name'] ) && is_string( $args['option_name'] ) && '' !== $args['option_name']
			? sanitize_key( $args['option_name'] )
			: $fallback_name;

		$this->autoload = ! empty( $args['autoload'] );
		$this->scope    = isset( $args['scope'] ) && 'network' === $args['scope'] ? 'network' : 'site';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_all( string $panel_id ): array {
		$name = $this->option_name ? $this->option_name : $panel_id;

		$value = 'network' === $this->scope
			? get_site_option( $name, array() )
			: get_option( $name, array() );

		return is_array( $value ) ? $value : array();
	}

	/**
	 * {@inheritDoc}
	 */
	public function get( string $panel_id, string $key, $default = null ) {
		$all = $this->get_all( $panel_id );

		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * {@inheritDoc}
	 */
	public function update( string $panel_id, array $values ): bool {
		$name = $this->option_name ? $this->option_name : $panel_id;
		$all  = $this->get_all( $panel_id );
		$new  = array_merge( $all, $values );

		if ( $new === $all ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Deep array comparison.
			return false;
		}

		if ( 'network' === $this->scope ) {
			return (bool) update_site_option( $name, $new );
		}

		return (bool) update_option( $name, $new, $this->autoload );
	}

	/**
	 * {@inheritDoc}
	 */
	public function replace( string $panel_id, array $values ): bool {
		$name = $this->option_name ? $this->option_name : $panel_id;

		if ( 'network' === $this->scope ) {
			return (bool) update_site_option( $name, $values );
		}

		return (bool) update_option( $name, $values, $this->autoload );
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete( string $panel_id ): bool {
		$name = $this->option_name ? $this->option_name : $panel_id;

		if ( 'network' === $this->scope ) {
			return (bool) delete_site_option( $name );
		}

		return (bool) delete_option( $name );
	}
}
