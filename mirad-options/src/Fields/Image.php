<?php
/**
 * Image / media field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

use Mirad\Options\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * Media library picker.
 */
final class Image extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'image';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'library'        => 'image',
				'store'          => 'both',
				'allow_external' => false,
				'default'        => array(),
		)
		);
	}

	/**
	 * Normalize any accepted input into an id/url pair.
	 *
	 * @param mixed $raw Raw value.
	 *
	 * @return array{id:int,url:string}
	 */
	private function normalize( $raw ): array {
		$id  = 0;
		$url = '';

		if ( is_string( $raw ) ) {
			$raw = trim( $raw );

			if ( '' === $raw ) {
				return array( 'id' => 0, 'url' => '' );
			}

			if ( is_numeric( $raw ) ) {
				$id = absint( $raw );
			} elseif ( '{' === $raw[0] || '[' === $raw[0] ) {
				$decoded = json_decode( $raw, true );

				if ( is_array( $decoded ) ) {
					$raw = $decoded;
				}
			} else {
				$url = Sanitizer::url( $raw );
			}
		}

		if ( is_int( $raw ) || is_float( $raw ) ) {
			$id = absint( $raw );
		}

		if ( is_array( $raw ) ) {
			$id  = isset( $raw['id'] ) ? absint( $raw['id'] ) : $id;
			$url = isset( $raw['url'] ) && is_string( $raw['url'] ) ? $raw['url'] : $url;
		}

		if ( $id > 0 ) {
			$post = get_post( $id );

			if ( $post && 'attachment' === $post->post_type ) {
				$attachment_url = wp_get_attachment_url( $id );
				$url            = $attachment_url ? (string) $attachment_url : '';
			} else {
				$id  = 0;
				$url = '';
			}
		}

		if ( $id <= 0 && ! empty( $this->args['allow_external'] ) ) {
			$url = Sanitizer::url( $url );
		} elseif ( $id <= 0 ) {
			$url = '';
		}

		return array( 'id' => $id, 'url' => $url );
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( $raw ) {
		$data  = $this->normalize( $raw );
		$store = (string) $this->arg( 'store', 'both' );

		if ( 'id' === $store ) {
			return $data['id'];
		}

		if ( 'url' === $store ) {
			return $data['url'];
		}

		return ( 0 === $data['id'] && '' === $data['url'] )
			? array()
			: array(
				'id'  => $data['id'],
				'url' => $data['url'],
			);
	}

	/**
	 * {@inheritDoc}
	 */
	public function validate( $value ) {
		if ( ! empty( $this->args['required'] ) ) {
			$empty = ( is_array( $value ) && empty( $value['id'] ) && empty( $value['url'] ) )
				|| 0 === $value
				|| '' === $value
				|| array() === $value;

			if ( $empty ) {
				return new \WP_Error( 'required', __( 'Please choose an image.', 'mirad-options' ) );
			}
		}

		return true;
	}

	/**
	 * Resolve a display URL for the current value.
	 *
	 * @param mixed $value Stored value.
	 *
	 * @return array{id:int,url:string}
	 */
	private function display_value( $value ): array {
		$id  = 0;
		$url = '';

		if ( is_array( $value ) ) {
			$id  = isset( $value['id'] ) ? absint( $value['id'] ) : 0;
			$url = isset( $value['url'] ) && is_string( $value['url'] ) ? $value['url'] : '';
		} elseif ( is_numeric( $value ) ) {
			$id = absint( $value );
		} elseif ( is_string( $value ) ) {
			$url = $value;
		}

		if ( $id > 0 ) {
			$attachment_url = wp_get_attachment_url( $id );
			$url            = $attachment_url ? (string) $attachment_url : $url;
		}

		return array( 'id' => $id, 'url' => $url );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( $value, string $name ): string {
		$id      = $this->control_id( $name );
		$data    = $this->display_value( $value );
		$payload = ( 0 === $data['id'] && '' === $data['url'] )
			? ''
			: (string) wp_json_encode( $data );
		$preview = '' !== $data['url']
			? '<img class="mirad-image__preview" src="' . esc_url( $data['url'] ) . '" alt="" loading="lazy" />'
			: '<span class="mirad-image__placeholder" aria-hidden="true">' . esc_html__( 'No image selected', 'mirad-options' ) . '</span>';

		return sprintf(
			'<div class="mirad-image" data-library="%1$s">'
			. '<div class="mirad-image__frame">%2$s</div>'
			. '<div class="mirad-image__actions">'
			. '<button type="button" class="mirad-btn mirad-btn--ghost mirad-image__select">%3$s</button>'
			. '<button type="button" class="mirad-btn mirad-btn--ghost mirad-image__remove"%4$s>%5$s</button>'
			. '<span class="mirad-image__url" dir="ltr">%6$s</span>'
			. '</div>'
			. '<input type="hidden" id="%7$s" name="%8$s" class="mirad-image__value" value="%9$s"%10$s />'
			. '</div>',
			esc_attr( (string) $this->arg( 'library', 'image' ) ),
			$preview,
			esc_html__( 'Select from library', 'mirad-options' ),
			'' === $data['url'] ? ' hidden' : '',
			esc_html__( 'Remove', 'mirad-options' ),
			esc_html( $data['url'] ),
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $payload ),
			$this->state_attrs() . $this->extra_attrs()
		);
	}
}
