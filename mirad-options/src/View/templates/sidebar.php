<?php
/**
 * Sidebar navigation template.
 *
 * @package Mirad\Options
 *
 * @var \Mirad\Options\Panel\Section[] $sections
 * @var string                         $active
 */

defined( 'ABSPATH' ) || exit;
?>
<nav class="mirad-sidebar" aria-label="<?php esc_attr_e( 'Settings sections', 'mirad-options' ); ?>">
	<ul class="mirad-nav" role="tablist" aria-orientation="vertical">
		<?php foreach ( $sections as $section ) : ?>
			<?php $is_active = $section->id() === $active; ?>
			<li class="mirad-nav__item" role="presentation">
				<a
					class="mirad-nav__link<?php echo $is_active ? ' is-active' : ''; ?>"
					id="mirad-tab-<?php echo esc_attr( $section->id() ); ?>"
					href="#mirad-section-<?php echo esc_attr( $section->id() ); ?>"
					role="tab"
					aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
					aria-controls="mirad-section-<?php echo esc_attr( $section->id() ); ?>"
					data-section-target="<?php echo esc_attr( $section->id() ); ?>"
				>
					<span class="mirad-nav__label"><?php echo esc_html( $section->title() ); ?></span>
					<span class="mirad-nav__dot" aria-hidden="true" hidden></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
