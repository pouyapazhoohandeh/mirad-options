<?php
/**
 * Base field class.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

use Mirad\Options\Security\Capability;
use Mirad\Options\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * Every field type extends this class.
 */
abstract class AbstractField {

	/**
	 * Merged field args.
	 *
	 * @var array<string, mixed>
	 */
	protected array $args;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function __construct( array $args ) {
		$this->args = wp_parse_args( $args, static::defaults() );

		$id = isset( $this->args['id'] ) && is_string( $this->args['id'] ) ? sanitize_key( $this->args['id'] ) : '';

		$this->args['id']   = $id;
		$this->args['type'] = static::type();
	}

	/**
	 * Field type slug.
	 */
	abstract public static function type(): string;

	/**
	 * Field type specific defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'id'          => '',
			'type'        => static::type(),
			'title'       => '',
			'description' => '',
			'default'     => null,
			'required'    => false,
			'readonly'    => false,
			'disabled'    => false,
			'class'       => '',
			'attrs'       => array(),
			'dependency'  => array(),
			'capability'  => '',
		);
	}

	/**
	 * Sanitize an untrusted value.
	 *
	 * @param mixed $raw Raw value.
	 *
	 * @return mixed
	 */
	abstract public function sanitize( $raw );

	/**
	 * Render the control markup.
	 *
	 * @param mixed  $value Stored/current value.
	 * @param string $name  Input name attribute.
	 */
	abstract public function render( $value, string $name ): string;

	/**
	 * Field id.
	 */
	public function id(): string {
		return (string) $this->args['id'];
	}

	/**
	 * Field type (instance accessor).
	 */
	public function field_type(): string {
		return static::type();
	}

	/**
	 * Field title.
	 */
	public function title(): string {
		return isset( $this->args['title'] ) ? (string) $this->args['title'] : '';
	}

	/**
	 * Field description.
	 */
	public function description(): string {
		return isset( $this->args['description'] ) ? (string) $this->args['description'] : '';
	}

	/**
	 * Get an argument.
	 *
	 * @param string $key     Argument key.
	 * @param mixed  $default Fallback.
	 *
	 * @return mixed
	 */
	public function arg( string $key, $default = null ) {
		return array_key_exists( $key, $this->args ) ? $this->args[ $key ] : $default;
	}

	/**
	 * All field args.
	 *
	 * @return array<string, mixed>
	 */
	public function args(): array {
		return $this->args;
	}

	/**
	 * Whether the field stores data.
	 */
	public function is_data_field(): bool {
		return true;
	}

	/**
	 * Whether the current user may edit this field.
	 */
	public function user_can_edit(): bool {
		$capability = (string) $this->arg( 'capability', '' );

		return '' === $capability || Capability::user_can( $capability );
	}

	/**
	 * Validate a sanitized value.
	 *
	 * @param mixed $value Sanitized value.
	 *
	 * @return true|\WP_Error
	 */
	public function validate( $value ) {
		if ( ! empty( $this->args['required'] ) ) {
			$empty = null === $value || '' === $value || array() === $value;

			if ( $empty ) {
				return new \WP_Error(
					'required',
					/* translators: %s: field title. */
					sprintf( __( '%s is required.', 'mirad-options' ), '' !== $this->title() ? $this->title() : $this->id() )
				);
			}
		}

		return true;
	}

	/**
	 * Default input name for the field.
	 */
	public function field_name(): string {
		return 'mirad_values[' . $this->id() . ']';
	}

	/**
	 * Stable DOM id derived from the input name.
	 *
	 * @param string $name Input name.
	 */
	public function control_id( string $name ): string {
		$slug = preg_replace( '/[^a-z0-9_-]+/i', '-', $name );
		$slug = is_string( $slug ) ? trim( $slug, '-' ) : '';

		return 'mirad-' . sanitize_html_class( strtolower( (string) $slug ) );
	}

	/**
	 * Data passed to the JS layer.
	 *
	 * @return array<string, mixed>
	 */
	public function to_js(): array {
		return array(
			'id'         => $this->id(),
			'type'       => static::type(),
			'dependency' => $this->arg( 'dependency', array() ),
		);
	}

	/**
	 * Normalize a scalar value to string.
	 *
	 * @param mixed $value Value.
	 */
	protected function string_value( $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Common class list for a control.
	 *
	 * @param string $base  Base class.
	 * @param string $extra Extra classes from args.
	 */
	protected function classes( string $base, string $extra = '' ): string {
		$classes = array( $base );
		$custom  = Sanitizer::html_class( $this->arg( 'class', '' ) );

		if ( '' !== $custom ) {
			$classes[] = $custom;
		}

		if ( '' !== $extra ) {
			$classes[] = $extra;
		}

		return implode( ' ', array_filter( $classes ) );
	}

	/**
	 * HTML for extra sanitized attributes.
	 */
	protected function extra_attrs(): string {
		$attrs = $this->arg( 'attrs', array() );

		return is_array( $attrs ) ? Sanitizer::attrs_html( Sanitizer::attrs( $attrs ) ) : '';
	}

	/**
	 * Common boolean attributes.
	 */
	protected function state_attrs(): string {
		$html = '';

		if ( ! empty( $this->args['readonly'] ) ) {
			$html .= ' readonly';
		}

		if ( ! empty( $this->args['disabled'] ) ) {
			$html .= ' disabled';
		}

		if ( ! empty( $this->args['required'] ) ) {
			$html .= ' required aria-required="true"';
		}

		return $html;
	}
}
