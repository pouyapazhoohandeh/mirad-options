<?php
/**
 * Section template.
 *
 * @package Mirad\Options
 *
 * @var \Mirad\Options\Panel\Panel   $panel
 * @var \Mirad\Options\Panel\Section $section
 * @var array<string, mixed>         $values
 */

defined( 'ABSPATH' ) || exit;

use Mirad\Options\View\Renderer;

$is_active = isset( $active ) ? $section->id() === $active : false;
?>
<section
	class="mirad-section"
	id="mirad-section-<?php echo esc_attr( $section->id() ); ?>"
	data-section="<?php echo esc_attr( $section->id() ); ?>"
	role="tabpanel"
	aria-labelledby="mirad-tab-<?php echo esc_attr( $section->id() ); ?>"
	data-active="<?php echo $is_active ? '1' : '0'; ?>"
>
	<header class="mirad-section__head">
		<h2 class="mirad-section__title">
			<?php echo Renderer::icon( $section->icon() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><?php echo esc_html( $section->title() ); ?></span>
		</h2>
		<?php if ( '' !== $section->description() ) : ?>
			<p class="mirad-section__desc"><?php echo wp_kses_post( $section->description() ); ?></p>
		<?php endif; ?>
	</header>

	<div class="mirad-section__fields">
		<?php foreach ( $section->fields() as $field ) : ?>
			<?php
			$value = $field->is_data_field()
				? ( array_key_exists( $field->id(), $values ) ? $values[ $field->id() ] : $field->arg( 'default' ) )
				: null;

			echo Renderer::field( $field, $value, $field->field_name(), $section->id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		<?php endforeach; ?>
	</div>
</section>
