<?php
/**
 * TinyMCE / WYSIWYG field.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Fields;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress editor field.
 */
final class Tinymce extends AbstractField {

	/**
	 * {@inheritDoc}
	 */
	public static function type(): string {
		return 'tinymce';
	}

	/**
	 * {@inheritDoc}
	 */
	public static function defaults(): array {
		return array_merge(
			parent::defaults(),
			array(
				'rows'          => 8,
				'media_buttons' => true,
				'teeny'         => false,
				'allowed_html'  => null,
				'content_style' => 'body{font-family:"Yekan Bakh VF","YekanBakh",system-ui,-apple-system,sans-serif;font-size:14px;line-height:1.8;}',
				'default'       => '',
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function sanitize( $raw ) {
		if ( ! is_string( $raw ) ) {
			return '';
		}

		$allowed = $this->arg( 'allowed_html', null );

		return is_array( $allowed ) ? wp_kses( $raw, $allowed ) : wp_kses_post( $raw );
	}

	/**
	 * {@inheritDoc}
	 */
	public function render( $value, string $name ): string {
		$editor_id = str_replace( '-', '_', $this->control_id( $name ) );
		$rows      = max( 3, (int) $this->arg( 'rows', 8 ) );

		ob_start();

		wp_editor(
			$this->string_value( $value ),
			$editor_id,
			array(
				'textarea_name' => $name,
				'textarea_rows' => $rows,
				'media_buttons' => ! empty( $this->args['media_buttons'] ),
				'teeny'         => ! empty( $this->args['teeny'] ),
				'editor_class'  => $this->classes( 'mirad-editor' ),
				'quicktags'     => true,
				'tinymce'       => array(
					'content_style' => (string) $this->arg( 'content_style', '' ),
				),
			)
		);

		return (string) ob_get_clean();
	}
}
