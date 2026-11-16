<?php
/**
 * Front-end support modal powered by Mirad Options.
 *
 * @package TestPlugin
 */

defined( 'ABSPATH' ) || exit;

use Mirad\Options\Fields\Color;

/**
 * Renders and controls the support modal.
 */
final class Test_Plugin_Support_Modal {

	/**
	 * Register hooks.
	 */
	public static function boot(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_footer', array( self::class, 'render' ), 100 );
	}

	/**
	 * Load settings with safe fallbacks.
	 *
	 * @return array<string, mixed>
	 */
	private static function settings(): array {
		$panel = Test_Plugin_Settings::PANEL_ID;

		$accent = mirad_options_get( $panel, 'accent_color', '#0063ba' );
		$accent = is_string( $accent ) && Color::parse( $accent ) ? $accent : '#0063ba';

		$logo = mirad_options_get( $panel, 'logo', array() );
		$logo = is_array( $logo ) && ! empty( $logo['url'] ) ? (string) $logo['url'] : '';

		return array(
			'enabled'      => (bool) mirad_options_get( $panel, 'enabled', true ),
			'position'     => 'start' === mirad_options_get( $panel, 'position', 'end' ) ? 'start' : 'end',
			'show_after'   => max( 0, (int) mirad_options_get( $panel, 'show_after', 0 ) ),
			'title'          => (string) mirad_options_get( $panel, 'title', __( 'پشتیبانی', 'test-plugin' ) ),
			'launcher_label' => (string) mirad_options_get( $panel, 'launcher_label', __( 'پشتیبانی', 'test-plugin' ) ),
			'message'      => (string) mirad_options_get( $panel, 'message', __( 'چطور می‌توانیم کمک کنیم؟', 'test-plugin' ) ),
			'button_label' => (string) mirad_options_get( $panel, 'button_label', __( 'شروع گفتگو', 'test-plugin' ) ),
			'support_url'  => (string) mirad_options_get( $panel, 'support_url', '' ),
			'accent'       => $accent,
			'logo'         => $logo,
		);
	}

	/**
	 * Enqueue front-end assets when the modal is enabled.
	 */
	public static function enqueue(): void {
		if ( is_admin() ) {
			return;
		}

		$settings = self::settings();

		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$version = defined( 'TEST_PLUGIN_VERSION' ) ? TEST_PLUGIN_VERSION : '1.0.0';

		wp_enqueue_style( 'test-plugin-support-font', TEST_PLUGIN_URL . 'mirad-options/assets/css/font.css', array(), $version );
		wp_enqueue_style( 'test-plugin-support', TEST_PLUGIN_URL . 'assets/css/support-modal.css', array( 'test-plugin-support-font' ), $version );
		wp_enqueue_script( 'test-plugin-support', TEST_PLUGIN_URL . 'assets/js/support-modal.js', array(), $version, true );
	}

	/**
	 * Render the modal in the footer.
	 */
	public static function render(): void {
		if ( is_admin() ) {
			return;
		}

		$settings = self::settings();

		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$classes = 'tp-support tp-support--' . $settings['position'];
		$support_url = $settings['support_url'];

		if ( '' !== $support_url ) {
			$support_url = esc_url_raw( $support_url, array( 'http', 'https' ) );
		}

		$has_url = '' !== $support_url;
		$style   = '--tp-accent: ' . $settings['accent'] . ';';

		if ( (int) $settings['show_after'] > 0 ) {
			$style .= ' --tp-delay: ' . (int) $settings['show_after'] . 's;';
		}
		?>
		<div
			class="<?php echo esc_attr( $classes ); ?>"
			data-tp-support
			data-show-after="<?php echo esc_attr( (string) $settings['show_after'] ); ?>"
			style="<?php echo esc_attr( $style ); ?>"
			dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>"
		>
			<button type="button" class="tp-support__launcher" data-tp-open aria-haspopup="dialog" aria-controls="tp-support-dialog">
				<svg class="tp-support__launcher-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
					<path d="M21 11.5a8.38 8.38 0 0 1-1.9 5.4A8.5 8.5 0 0 1 12.5 20a8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8A8.5 8.5 0 0 1 7.1 4.9 8.38 8.38 0 0 1 12.5 3h.5a8.48 8.48 0 0 1 8 8z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
				</svg>
				<span class="tp-support__launcher-label"><?php echo esc_html( '' !== $settings['launcher_label'] ? $settings['launcher_label'] : $settings['title'] ); ?></span>
			</button>

			<div class="tp-support__overlay" data-tp-overlay hidden>
				<div class="tp-support__dialog" id="tp-support-dialog" role="dialog" aria-modal="true" aria-labelledby="tp-support-title" data-tp-dialog>
					<button type="button" class="tp-support__close" data-tp-close aria-label="<?php esc_attr_e( 'بستن', 'test-plugin' ); ?>">×</button>

					<?php if ( '' !== $settings['logo'] ) : ?>
						<img class="tp-support__logo" src="<?php echo esc_url( $settings['logo'] ); ?>" alt="" loading="lazy" />
					<?php endif; ?>

					<h2 class="tp-support__title" id="tp-support-title"><?php echo esc_html( $settings['title'] ); ?></h2>
					<div class="tp-support__message"><?php echo nl2br( esc_html( $settings['message'] ) ); ?></div>

					<?php if ( $has_url ) : ?>
						<a class="tp-support__action" href="<?php echo esc_url( $support_url ); ?>" target="_blank" rel="noopener noreferrer" data-tp-action>
							<?php echo esc_html( $settings['button_label'] ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}
}
