<?php
/**
 * Field row template.
 *
 * @package Mirad\Options
 *
 * @var \Mirad\Options\Fields\AbstractField $field
 * @var mixed                               $value
 * @var string                              $name
 * @var string                              $control_id
 * @var string                              $control
 * @var string                              $dependency_json
 * @var string                              $context
 */

defined( 'ABSPATH' ) || exit;

$required  = ! empty( $field->arg( 'required' ) );
$dep_attr  = '' !== $dependency_json ? ' data-dependency="' . esc_attr( $dependency_json ) . '"' : '';
$ctx_attr  = '' !== $context ? ' data-context="' . esc_attr( $context ) . '"' : '';
$desc      = $field->description();
?>
<div
	class="mirad-field"
	data-field-id="<?php echo esc_attr( $field->id() ); ?>"
	data-type="<?php echo esc_attr( $field->field_type() ); ?>"<?php echo $dep_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo $ctx_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
>
	<div class="mirad-field__head">
		<label class="mirad-field__label" for="<?php echo esc_attr( $control_id ); ?>">
			<?php echo esc_html( $field->title() ); ?>
			<?php if ( $required ) : ?>
				<span class="mirad-required" aria-hidden="true">*</span>
			<?php endif; ?>
		</label>
		<?php if ( '' !== $desc ) : ?>
			<p class="mirad-field__desc"><?php echo wp_kses_post( $desc ); ?></p>
		<?php endif; ?>
	</div>

	<div class="mirad-field__control">
		<?php echo $control; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each field escapes its own output. ?>
	</div>

	<p class="mirad-field__error" data-field-error hidden></p>
</div>

