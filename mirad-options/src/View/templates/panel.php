<?php
/**
 * Panel layout template.
 *
 * @package Mirad\Options
 *
 * @var \Mirad\Options\Panel\Panel $panel
 * @var array<string, mixed>       $args
 * @var \Mirad\Options\Panel\Section[] $sections
 * @var array<string, mixed>       $values
 * @var string                     $active
 * @var string                     $dir
 * @var string                     $theme
 * @var bool                       $glass
 */

defined( 'ABSPATH' ) || exit;

use Mirad\Options\View\Renderer;

$app_classes = 'mirad-app' . ( $glass ? ' mirad-glass' : '' );
$footer      = isset( $args['footer'] ) && is_array( $args['footer'] ) ? $args['footer'] : array();
$footer_text = isset( $footer['text'] ) ? (string) $footer['text'] : '';
$footer_url  = isset( $footer['url'] ) ? (string) $footer['url'] : '';
?>
<div class="<?php echo esc_attr( $app_classes ); ?>"
	dir="<?php echo esc_attr( $dir ); ?>"
	data-mirad-panel="<?php echo esc_attr( $panel->id() ); ?>"
	data-theme="<?php echo esc_attr( $theme ); ?>"
	data-direction="<?php echo esc_attr( $dir ); ?>">

	<?php
	echo Renderer::template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		'header',
		array(
			'panel' => $panel,
			'args'  => $args,
		)
	);
	?>

	<div class="mirad-layout">
		<?php
		echo Renderer::template( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			'sidebar',
			array(
				'sections' => $sections,
				'active'   => $active,
			)
		);
		?>

		<main class="mirad-content">
			<form class="mirad-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-mirad-form novalidate>
				<input type="hidden" name="action" value="mirad_options_save" />
				<input type="hidden" name="mirad_panel" value="<?php echo esc_attr( $panel->id() ); ?>" />
				<?php wp_nonce_field( 'mirad_save_' . $panel->id(), '_mirad_nonce' ); ?>

				<div class="mirad-sections" data-mirad-sections>
					<?php foreach ( $sections as $section ) : ?>
						<?php echo Renderer::section( $panel, $section, $values, $active ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>

				<?php if ( empty( $sections ) ) : ?>
					<p class="mirad-empty"><?php esc_html_e( 'This panel has no sections yet.', 'mirad-options' ); ?></p>
				<?php endif; ?>

				<div class="mirad-savebar">
					<span class="mirad-savebar__status" data-save-status aria-live="polite"></span>
					<div class="mirad-savebar__actions">
						<button type="button" class="mirad-btn mirad-btn--ghost" data-reset>
							<?php esc_html_e( 'Reset to defaults', 'mirad-options' ); ?>
						</button>
						<button type="submit" class="mirad-btn mirad-btn--primary mirad-savebar__button" data-save>
							<span class="mirad-spinner" aria-hidden="true"></span>
							<span class="mirad-savebar__label"><?php esc_html_e( 'Save changes', 'mirad-options' ); ?></span>
						</button>
					</div>
				</div>
			</form>

			<?php if ( '' !== $footer_text ) : ?>
				<footer class="mirad-footer">
					<?php if ( '' !== $footer_url ) : ?>
						<a href="<?php echo esc_url( $footer_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $footer_text ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $footer_text ); ?></span>
					<?php endif; ?>
				</footer>
			<?php endif; ?>
		</main>
	</div>

	<div class="mirad-toast-root" id="mirad-toast-root" aria-live="polite" aria-atomic="false"></div>
</div>
