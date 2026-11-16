<?php
/**
 * Color field with a custom canonical parser.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * Color picker + manual HEX / RGB / RGBA input.
 */
final class Color extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'color';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'alpha'       => true,
				'format'      => 'preserve',
				'palette'     => array(),
				'eyedropper'  => true,
				'allow_empty' => true,
				'default'     => '',
		)
		);
	}

	/**
	 * Parse a color string into an RGBA tuple.
	 *
	 * @param string $input Raw color.
	 *
	 * @return array{0:int,1:int,2:int,3:float}|null
	 */
	public static function parse( string $input ): ?array {
		$value = strtolower( trim( $input ) );

		if ( '' === $value || strlen( $value ) > 64 ) {
			return null;
		}

		if ( preg_match( '/^#?([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $value, $matches ) ) {
			$hex = $matches[1];

			if ( strlen( $hex ) <= 4 ) {
				$expanded = array();

				foreach ( str_split( $hex ) as $char ) {
					$expanded[] = $char . $char;
				}

				$hex = implode( '', $expanded );
			}

			$alpha = 8 === strlen( $hex ) ? round( hexdec( substr( $hex, 6, 2 ) ) / 255, 3 ) : 1.0;

			return array(
				(int) hexdec( substr( $hex, 0, 2 ) ),
				(int) hexdec( substr( $hex, 2, 2 ) ),
				(int) hexdec( substr( $hex, 4, 2 ) ),
				(float) $alpha,
			);
		}

		if ( preg_match(
			'/^rgba?\(\s*([\d.]+%?)\s*[,\s]\s*([\d.]+%?)\s*[,\s]\s*([\d.]+%?)\s*(?:[,\/]\s*([\d.]+%?)\s*)?\)$/',
			$value,
			$matches
		) ) {
			$channels = array();

			foreach ( array( $matches[1], $matches[2], $matches[3] ) as $channel ) {
				$is_percent = str_ends_with( $channel, '%' );
				$number     = rtrim( $channel, '%' );

				if ( ! is_numeric( $number ) ) {
					return null;
				}

				$number = (float) $number;
				$number = $is_percent ? $number * 2.55 : $number;

				if ( $number < 0 || $number > 255.0001 ) {
					return null;
				}

				$channels[] = (int) round( $number );
			}

			$alpha = 1.0;

			if ( isset( $matches[4] ) && '' !== $matches[4] ) {
				$is_percent = str_ends_with( $matches[4], '%' );
				$alpha      = (float) rtrim( $matches[4], '%' );
				$alpha      = $is_percent ? $alpha / 100 : $alpha;

				if ( $alpha < 0 || $alpha > 1 ) {
					return null;
				}
			}

			return array( $channels[0], $channels[1], $channels[2], round( $alpha, 3 ) );
		}

		return null;
	}

	/**
	 * Convert an RGBA tuple into its canonical string.
	 *
	 * @param array{0:int,1:int,2:int,3:float} $rgba     RGBA tuple.
	 * @param string                           $original Original input.
	 */
	private function format_value( array $rgba, string $original ): string {
		list( $red, $green, $blue, $alpha ) = $rgba;

		if ( empty( $this->args['alpha'] ) ) {
			$alpha = 1.0;
		}

		$mode = (string) $this->arg( 'format', 'preserve' );

		if ( 'preserve' === $mode ) {
			$mode = preg_match( '/^\s*#?[0-9a-f]{3,8}\s*$/i', $original ) ? 'hex' : 'rgb';
		}

		if ( 'hex' === $mode ) {
			$hex = sprintf( '#%02x%02x%02x', $red, $green, $blue );

			return $alpha < 1 ? $hex . sprintf( '%02x', (int) round( $alpha * 255 ) ) : $hex;
		}

		if ( $alpha < 1 ) {
			$alpha_string = rtrim( rtrim( number_format( $alpha, 3, '.', '' ), '0' ), '.' );

			return sprintf( 'rgba(%d, %d, %d, %s)', $red, $green, $blue, $alpha_string );
		}

		return sprintf( 'rgb(%d, %d, %d)', $red, $green, $blue );
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}

		$raw = trim( $raw );

		if ( '' === $raw ) {
			return '';
		}

		$rgba = self::parse( $raw );

		if ( null === $rgba ) {
			return '__invalid__:' . substr( sanitize_text_field( $raw ), 0, 64 );
		}

		return $this->format_value( $rgba, $raw );
	}

	/**
	 * {@inheritDoc}
	 */
	public function validate( $value ) {
		if ( is_string( $value ) && str_starts_with( $value, '__invalid__:' ) ) {
			return new \WP_Error(
				'invalid_color',
				__( 'Invalid color code. Allowed examples: #0063ba, rgb(0, 99, 186), rgba(0, 99, 186, 0.5).', 'mirad-options' )
			);
		}

		if ( '' === $value && empty( $this->args['allow_empty'] ) ) {
			return new \WP_Error( 'required', __( 'Please choose a color.', 'mirad-options' ) );
		}

		return parent::validate( $value );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( $value, string $name ): string {
		$id        = $this->control_id( $name );
		$value     = $this->string_value( $value );
		$palette   = $this->arg( 'palette', array() );
		$palette   = is_array( $palette ) ? array_values( array_filter( array_map( 'strval', $palette ) ) ) : array();
		$chip      = '' !== $value ? $value : 'transparent';
		$alpha     = ! empty( $this->args['alpha'] ) ? 1 : 0;
		$eyedropper = ! empty( $this->args['eyedropper'] ) ? 1 : 0;

		return sprintf(
			'<div class="mirad-color" data-alpha="%1$d" data-format="%2$s" data-eyedropper="%3$d" data-palette="%4$s" data-allow-empty="%5$d">'
			. '<button type="button" class="mirad-color__swatch" aria-haspopup="dialog" aria-label="%6$s">'
			. '<span class="mirad-color__chip" style="--mirad-chip:%7$s"></span>'
			. '</button>'
			. '<input type="text" id="%8$s" name="%9$s" value="%10$s" class="mirad-color__input" dir="ltr" spellcheck="false" autocomplete="off" placeholder="#0063ba"%11$s />'
			. '</div>',
			$alpha,
			esc_attr( (string) $this->arg( 'format', 'preserve' ) ),
			$eyedropper,
			esc_attr( (string) wp_json_encode( $palette ) ),
			! empty( $this->args['allow_empty'] ) ? 1 : 0,
			esc_attr__( 'Pick a color', 'mirad-options' ),
			esc_attr( $chip ),
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $value ),
			$this->state_attrs() . $this->extra_attrs()
		);
	}
}
