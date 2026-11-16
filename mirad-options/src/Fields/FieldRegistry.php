<?php
/**
 * Field type registry.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Maps field type slugs to field classes.
 */
final class FieldRegistry {

	/**
	 * Whether builtin types have been registered.
	 */
	private static bool $booted = false;

	/**
	 * Registered types.
	 *
	 * @var array<string, class-string<AbstractField>>
	 */
	private static array $types = array();

	/**
	 * Register builtin types and let third parties add their own.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}

		self::$booted = true;

		$builtins = array(
			Text::class,
			Textarea::class,
			Number::class,
			Select::class,
			Switcher::class,
			Buttonset::class,
			Color::class,
			Image::class,
			Tinymce::class,
			Repeater::class,
			Heading::class,
			Notice::class,
			Divider::class,
		);

		foreach ( $builtins as $class ) {
			self::register( $class::type(), $class );
		}

		do_action( 'mirad_options/register_field_types', new self() );
	}

	/**
	 * Register a field type.
	 *
	 * @param string $type  Type slug.
	 * @param string $class Fully qualified class name extending AbstractField.
	 */
	public static function register( string $type, string $class ): void {
		$type = sanitize_key( $type );

		if ( '' === $type || ! class_exists( $class ) || ! is_subclass_of( $class, AbstractField::class ) ) {
			return;
		}

		self::$types[ $type ] = $class;
	}

	/**
	 * Create a field instance.
	 *
	 * @param array<string, mixed> $args Field args.
	 */
	public static function create( array $args ): ?AbstractField {
		self::boot();

		$type  = isset( $args['type'] ) && is_string( $args['type'] ) ? sanitize_key( $args['type'] ) : 'text';
		$class = self::$types[ $type ] ?? null;

		if ( null === $class ) {
			return null;
		}

		return new $class( $args );
	}

	/**
	 * Registered type map.
	 *
	 * @return array<string, class-string<AbstractField>>
	 */
	public static function types(): array {
		self::boot();

		return self::$types;
	}
}
