<?php
/**
 * A panel section.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Panel;

use Mirad\Options\Fields\AbstractField;
use Mirad\Options\Fields\FieldRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Groups fields under a navigable tab.
 */
final class Section {

	/**
	 * Section id.
	 */
	private string $id;

	/**
	 * Section args.
	 *
	 * @var array<string, mixed>
	 */
	private array $args;

	/**
	 * Fields in this section.
	 *
	 * @var AbstractField[]
	 */
	private array $fields = array();

	/**
	 * Constructor.
	 *
	 * @param string               $id   Section id.
	 * @param array<string, mixed> $args Section args.
	 */
	public function __construct( string $id, array $args ) {
		$this->id   = sanitize_key( $id );
		$this->args = $args;

		$fields = isset( $args['fields'] ) && is_array( $args['fields'] ) ? $args['fields'] : array();

		foreach ( $fields as $field_args ) {
			if ( ! is_array( $field_args ) ) {
				continue;
			}

			$field = FieldRegistry::create( $field_args );

			if ( $field instanceof AbstractField ) {
				$this->fields[] = $field;
			}
		}
	}

	/**
	 * Section id.
	 */
	public function id(): string {
		return $this->id;
	}

	/**
	 * Section title.
	 */
	public function title(): string {
		return isset( $this->args['title'] ) ? (string) $this->args['title'] : $this->id;
	}

	/**
	 * Section icon (dashicon slug).
	 */
	public function icon(): string {
		return isset( $this->args['icon'] ) ? (string) $this->args['icon'] : 'admin-generic';
	}

	/**
	 * Section description.
	 */
	public function description(): string {
		return isset( $this->args['description'] ) ? (string) $this->args['description'] : '';
	}

	/**
	 * Fields in this section.
	 *
	 * @return AbstractField[]
	 */
	public function fields(): array {
		return $this->fields;
	}
}
