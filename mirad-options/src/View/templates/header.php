<?php
/**
 * Panel header template.
 *
 * @package Mirad\Options
 *
 * @var \Mirad\Options\Panel\Panel $panel
 * @var array<string, mixed>       $args
 */

defined( 'ABSPATH' ) || exit;

use Mirad\Options\View\Renderer;

$header    = isset( $args['header'] ) && is_array( $args['header'] ) ? $args['header'] : array();
$menu      = isset( $args['menu'] ) && is_array( $args['menu'] ) ? $args['menu'] : array();
$title     = isset( $header['title'] ) && '' !== $header['title'] ? (string) $header['title'] : (string) ( $menu['title'] ?? $panel->id() );
$subtitle  = isset( $header['subtitle'] ) ? (string) $header['subtitle'] : '';
$logo      = Renderer::logo_url( $header['logo'] ?? '' );
$version   = isset( $header['version'] ) ? (string) $header['version'] : '';
$badges    = isset( $header['badges'] ) && is_array( $header['badges'] ) ? $header['badges'] : array();
$actions   = isset( $header['actions'] ) && is_array( $header['actions'] ) ? $header['actions'] : array();
?>
<header class="mirad-header">
	<div class="mirad-header__brand">
		<?php if ( '' !== $logo ) : ?>
			<img class="mirad-header__logo" src="<?php echo esc_url( $logo ); ?>" alt="" aria-hidden="true" />
		<?php else : ?>
			<span class="mirad-header__logo mirad-header__logo--fallback" aria-hidden="true">M</span>
		<?php endif; ?>

		<div class="mirad-header__titles">
			<h1 class="mirad-header__title"><?php echo esc_html( $title ); ?></h1>
			<?php if ( '' !== $subtitle ) : ?>
				<p class="mirad-header__subtitle"><?php echo esc_html( $subtitle ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<div class="mirad-header__meta">
		<?php if ( '' !== $version ) : ?>
			<span class="mirad-badge mirad-badge--neutral"><?php echo esc_html( $version ); ?></span>
		<?php endif; ?>

		<?php foreach ( $badges as $badge ) : ?>
			<?php
			if ( ! is_array( $badge ) || empty( $badge['label'] ) ) {
				continue;
			}

			$type = isset( $badge['type'] ) ? (string) $badge['type'] : 'info';
			$type = in_array( $type, array( 'info', 'success', 'warning', 'danger', 'neutral' ), true ) ? $type : 'info';
			?>
			<span class="mirad-badge mirad-badge--<?php echo esc_attr( $type ); ?>"><?php echo esc_html( (string) $badge['label'] ); ?></span>
		<?php endforeach; ?>

		<?php if ( ! empty( $actions ) ) : ?>
			<div class="mirad-header__actions">
				<?php foreach ( $actions as $action ) : ?>
					<?php
					if ( ! is_array( $action ) || empty( $action['label'] ) || empty( $action['url'] ) ) {
						continue;
					}
					?>
					<a class="mirad-btn mirad-btn--ghost mirad-header__action" href="<?php echo esc_url( $action['url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php if ( ! empty( $action['icon'] ) ) : ?>
							<?php echo Renderer::icon( (string) $action['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endif; ?>
						<span><?php echo esc_html( (string) $action['label'] ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php
	/**
	 * Fires inside the panel header.
	 *
	 * @param \Mirad\Options\Panel\Panel $panel Panel instance.
	 */
	do_action( 'mirad_options/render_header', $panel );
	?>
</header>
