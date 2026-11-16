<?php
/**
 * Demo panel definition.
 *
 * @package TestPlugin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the "Support modal" demo panel.
 */
final class Test_Plugin_Settings {

	/**
	 * Panel id.
	 */
	public const PANEL_ID = 'test_plugin_support';

	/**
	 * Register hooks.
	 */
	public static function boot(): void {
		add_action( 'mirad_options/init', array( self::class, 'register_panel' ) );
	}

	/**
	 * Define the panel.
	 */
	public static function register_panel(): void {
		mirad_options_register_panel(
			self::PANEL_ID,
			array(
				'menu'     => array(
					'type'       => 'menu',
					'title'      => __( 'مودال پشتیبانی', 'test-plugin' ),
					'menu_title' => __( 'مودال پشتیبانی', 'test-plugin' ),
					'icon'       => 'dashicons-format-chat',
					'position'   => 58,
					'capability' => 'manage_options',
				),
				'header'   => array(
					'title'    => __( 'تنظیمات مودال پشتیبانی', 'test-plugin' ),
					'subtitle' => __( 'نمونه کامل فریم‌ورک Mirad Options — همه فیلدها را اینجا تست کنید', 'test-plugin' ),
					'logo'     => TEST_PLUGIN_URL . 'assets/images/pmlicense.png',
					'version'  => TEST_PLUGIN_VERSION,
					'badges'   => array(
						array(
							'label' => __( 'دمو', 'test-plugin' ),
							'type'  => 'success',
						),
						array(
							'label' => __( 'همه فیلدها', 'test-plugin' ),
							'type'  => 'info',
						),
					),
				),
				'footer'   => array(
					'text' => __( 'ساخته‌شده با فریم‌ورک Mirad Options', 'test-plugin' ),
				),
				'storage'  => array(
					'option_name' => self::PANEL_ID,
					'autoload'    => false,
					'scope'       => 'site',
				),
				'i18n'     => array(
					'text_domain' => 'test-plugin',
				),
				'sections' => array(
					self::support_section(),
					self::appearance_section(),
					self::playground_section(),
				),
			)
		);
	}

	/**
	 * Real modal settings.
	 *
	 * @return array<string, mixed>
	 */
	private static function support_section(): array {
		return array(
			'id'          => 'support',
			'title'       => __( 'تنظیمات مودال', 'test-plugin' ),
			'icon'        => 'message-text',
			'description' => __( 'این مقادیر مستقیماً روی مودال پشتیبانی در فرانت‌اند اثر می‌گذارند.', 'test-plugin' ),
			'fields'      => array(
				array(
					'id'    => 'support_behavior_heading',
					'type'  => 'heading',
					'title' => __( 'وضعیت و رفتار', 'test-plugin' ),
				),
				array(
					'id'          => 'enabled',
					'type'        => 'switcher',
					'title'       => __( 'فعال‌سازی مودال', 'test-plugin' ),
					'description' => __( 'اگر خاموش باشد، دکمه و مودال در سایت نمایش داده نمی‌شوند.', 'test-plugin' ),
					'default'     => true,
					'text_on'     => __( 'فعال', 'test-plugin' ),
					'text_off'    => __( 'غیرفعال', 'test-plugin' ),
				),
				array(
					'id'          => 'position',
					'type'        => 'select',
					'title'       => __( 'موقعیت دکمه', 'test-plugin' ),
					'description' => __( 'دکمه شناور در کدام گوشه صفحه قرار بگیرد؟', 'test-plugin' ),
					'choices'     => array(
						'end'   => __( 'گوشه پایانی (راست در RTL)', 'test-plugin' ),
						'start' => __( 'گوشه شروع (چپ در RTL)', 'test-plugin' ),
					),
					'default'     => 'end',
				),
				array(
					'id'          => 'show_after',
					'type'        => 'number',
					'title'       => __( 'تأخیر نمایش دکمه', 'test-plugin' ),
					'description' => __( 'پس از چند ثانیه دکمه شناور ظاهر شود. صفر یعنی بلافاصله.', 'test-plugin' ),
					'default'     => 0,
					'min'         => 0,
					'max'         => 120,
					'step'        => 1,
					'unit'        => __( 'ثانیه', 'test-plugin' ),
				),
				array(
					'id'          => 'launcher_label',
					'type'        => 'text',
					'title'       => __( 'متن دکمه شناور', 'test-plugin' ),
					'description' => __( 'این فیلد فقط وقتی مودال فعال باشد نمایش داده می‌شود.', 'test-plugin' ),
					'default'     => __( 'پشتیبانی', 'test-plugin' ),
					'dependency'  => array(
						'field'    => 'enabled',
						'operator' => '==',
						'value'    => true,
					),
				),
				array(
					'id'    => 'support_content_heading',
					'type'  => 'heading',
					'title' => __( 'محتوای مودال', 'test-plugin' ),
				),
				array(
					'id'      => 'title',
					'type'    => 'text',
					'title'   => __( 'عنوان مودال', 'test-plugin' ),
					'default' => __( 'پشتیبانی', 'test-plugin' ),
				),
				array(
					'id'          => 'message',
					'type'        => 'textarea',
					'title'       => __( 'متن مودال', 'test-plugin' ),
					'description' => __( 'پیامی که داخل مودال نمایش داده می‌شود.', 'test-plugin' ),
					'default'     => __( 'سلام! چطور می‌توانیم به شما کمک کنیم؟', 'test-plugin' ),
					'rows'        => 4,
				),
				array(
					'id'          => 'support_url',
					'type'        => 'text',
					'title'       => __( 'لینک پشتیبانی', 'test-plugin' ),
					'description' => __( 'مثلاً لینک واتساپ، تلگرام یا صفحه تماس با ما.', 'test-plugin' ),
					'input_type'  => 'url',
					'placeholder' => 'https://wa.me/98912...',
					'default'     => 'https://example.com',
				),
				array(
					'id'          => 'button_label',
					'type'        => 'text',
					'title'       => __( 'متن دکمه تماس', 'test-plugin' ),
					'default'     => __( 'شروع گفتگو', 'test-plugin' ),
					'dependency'  => array(
						'field'    => 'support_url',
						'operator' => 'not_empty',
						'value'    => '',
					),
				),
				array(
					'id'      => 'support_notice',
					'type'    => 'notice',
					'level'   => 'info',
					'message' => __( 'این بخش واقعی است؛ تغییرات را ذخیره کنید و مودال را در فرانت‌اند ببینید.', 'test-plugin' ),
				),
			),
		);
	}

	/**
	 * Real modal appearance.
	 *
	 * @return array<string, mixed>
	 */
	private static function appearance_section(): array {
		return array(
			'id'          => 'appearance',
			'title'       => __( 'ظاهر مودال', 'test-plugin' ),
			'icon'        => 'brush',
			'description' => __( 'رنگ و لوگوی مودال را تنظیم کنید.', 'test-plugin' ),
			'fields'      => array(
				array(
					'id'          => 'accent_color',
					'type'        => 'color',
					'title'       => __( 'رنگ برند', 'test-plugin' ),
					'description' => __( 'رنگ دکمه شناور و دکمه اصلی مودال.', 'test-plugin' ),
					'default'     => '#0063ba',
					'format'      => 'preserve',
					'alpha'       => true,
					'palette'     => array( '#0063ba', '#22a55b', '#e59a0f', '#d93a3a', '#7c5cff' ),
				),
				array(
					'id'             => 'logo',
					'type'           => 'image',
					'title'          => __( 'لوگوی پشتیبانی', 'test-plugin' ),
					'description'    => __( 'بالای عنوان مودال نمایش داده می‌شود. می‌توانید از گالری انتخاب کنید یا URL بدهید.', 'test-plugin' ),
					'library'        => 'image',
					'store'          => 'both',
					'allow_external' => true,
					'default'        => array(
						'id'  => 0,
						'url' => TEST_PLUGIN_URL . 'assets/images/pmlicense.png',
					),
				),
				array(
					'id'      => 'appearance_notice',
					'type'    => 'notice',
					'level'   => 'success',
					'message' => __( 'رنگ برند به‌صورت خودکار در دکمه‌ها و هاورها استفاده می‌شود.', 'test-plugin' ),
				),
			),
		);
	}

	/**
	 * Every field type and option, for testing the framework.
	 *
	 * @return array<string, mixed>
	 */
	private static function playground_section(): array {
		return array(
			'id'          => 'playground',
			'title'       => __( 'آزمایشگاه فیلدها', 'test-plugin' ),
			'icon'        => 'setting-2',
			'description' => __( 'همه فیلدها و حالت‌های فریم‌ورک اینجا هستند. این مقادیر در فرانت‌اند استفاده نمی‌شوند و فقط برای تست‌اند.', 'test-plugin' ),
			'fields'      => array(
				array(
					'id'      => 'playground_notice',
					'type'    => 'notice',
					'level'   => 'warning',
					'message' => __( 'همه مقادیر این بخش ذخیره می‌شوند تا رفتار فرم، اعتبارسنجی و UI را آزمایش کنید.', 'test-plugin' ),
				),
				array(
					'id'    => 'text_fields_heading',
					'type'  => 'heading',
					'title' => __( 'فیلدهای متنی', 'test-plugin' ),
					'level' => 3,
				),
				array(
					'id'          => 'text_demo',
					'type'        => 'text',
					'title'       => __( 'متن ساده', 'test-plugin' ),
					'description' => __( 'حداکثر ۶۰ کاراکتر؛ Placeholder هم دارد.', 'test-plugin' ),
					'default'     => __( 'متن نمونه', 'test-plugin' ),
					'placeholder' => __( 'اینجا تایپ کنید…', 'test-plugin' ),
					'maxlength'   => 60,
				),
				array(
					'id'          => 'text_pattern_demo',
					'type'        => 'text',
					'title'       => __( 'متن با Pattern و Attribute', 'test-plugin' ),
					'description' => __( 'کلاس سفارشی، pattern چهاررقمی و attributeهای اضافه را نشان می‌دهد.', 'test-plugin' ),
					'default'     => '1234',
					'placeholder' => '1234',
					'maxlength'   => 4,
					'pattern'     => '[0-9]{4}',
					'class'       => 'mirad-code-input',
					'attrs'       => array(
						'inputmode'    => 'numeric',
						'autocomplete' => 'off',
					),
				),
				array(
					'id'         => 'email_demo',
					'type'       => 'text',
					'title'      => __( 'فیلد ایمیل', 'test-plugin' ),
					'input_type' => 'email',
					'default'    => 'info@example.com',
				),
				array(
					'id'         => 'url_demo',
					'type'       => 'text',
					'title'      => __( 'فیلد URL', 'test-plugin' ),
					'input_type' => 'url',
					'default'    => 'https://example.com',
				),
				array(
					'id'         => 'password_demo',
					'type'       => 'text',
					'title'      => __( 'فیلد رمز عبور', 'test-plugin' ),
					'input_type' => 'password',
					'default'    => 'secret123',
				),
				array(
					'id'          => 'required_demo',
					'type'        => 'text',
					'title'       => __( 'فیلد الزامی', 'test-plugin' ),
					'description' => __( 'اگر خالی شود، ذخیره با خطای اعتبارسنجی متوقف می‌شود.', 'test-plugin' ),
					'required'    => true,
					'default'     => __( 'مقدار الزامی', 'test-plugin' ),
				),
				array(
					'id'      => 'required_notice',
					'type'    => 'notice',
					'level'   => 'danger',
					'message' => __( 'اگر «فیلد الزامی» را خالی کنید، ذخیره با خطا متوقف می‌شود.', 'test-plugin' ),
				),
				array(
					'id'       => 'readonly_demo',
					'type'     => 'text',
					'title'    => __( 'فیلد فقط‌خواندنی', 'test-plugin' ),
					'default'  => __( 'قابل ویرایش نیست', 'test-plugin' ),
					'readonly' => true,
				),
				array(
					'id'       => 'disabled_demo',
					'type'     => 'text',
					'title'    => __( 'فیلد غیرفعال', 'test-plugin' ),
					'default'  => __( 'غیرفعال شده', 'test-plugin' ),
					'disabled' => true,
				),
				array(
					'id'    => 'textarea_heading',
					'type'  => 'heading',
					'title' => __( 'چندخطی و عدد', 'test-plugin' ),
					'level' => 3,
				),
				array(
					'id'          => 'textarea_demo',
					'type'        => 'textarea',
					'title'       => __( 'متن چندخطی', 'test-plugin' ),
					'description' => __( 'متن ساده بدون HTML مجاز.', 'test-plugin' ),
					'default'     => __( "خط اول\nخط دوم\nخط سوم", 'test-plugin' ),
					'rows'        => 4,
				),
				array(
					'id'          => 'textarea_html_demo',
					'type'        => 'textarea',
					'title'       => __( 'چندخطی با HTML مجاز', 'test-plugin' ),
					'description' => __( 'با wp_kses_post پاک‌سازی می‌شود.', 'test-plugin' ),
					'default'     => '<strong>متن پررنگ</strong> و <a href="https://example.com">یک لینک</a>',
					'allow_html'  => true,
					'rows'        => 3,
				),
				array(
					'id'          => 'number_demo',
					'type'        => 'number',
					'title'       => __( 'عدد با محدوده', 'test-plugin' ),
					'description' => __( 'بین ۰ تا ۱۰۰ با گام ۵.', 'test-plugin' ),
					'default'     => 50,
					'min'         => 0,
					'max'         => 100,
					'step'        => 5,
					'unit'        => __( 'درصد', 'test-plugin' ),
				),
				array(
					'id'   => 'divider_demo',
					'type' => 'divider',
				),
				array(
					'id'    => 'choice_heading',
					'type'  => 'heading',
					'title' => __( 'انتخابی', 'test-plugin' ),
					'level' => 3,
				),
				array(
					'id'      => 'select_demo',
					'type'    => 'select',
					'title'   => __( 'انتخاب تک‌گزینه‌ای', 'test-plugin' ),
					'choices' => array(
						'one'   => __( 'گزینه اول', 'test-plugin' ),
						'two'   => __( 'گزینه دوم', 'test-plugin' ),
						'three' => __( 'گزینه سوم', 'test-plugin' ),
					),
					'default' => 'two',
				),
				array(
					'id'          => 'select_multiple_demo',
					'type'        => 'select',
					'title'       => __( 'انتخاب چندانتخابی', 'test-plugin' ),
					'multiple'    => true,
					'placeholder' => __( 'انتخاب کنید…', 'test-plugin' ),
					'choices'     => array(
						'a' => 'A',
						'b' => 'B',
						'c' => 'C',
						'd' => 'D',
					),
					'default'     => array( 'a', 'c' ),
				),
				array(
					'id'          => 'buttonset_demo',
					'type'        => 'buttonset',
					'title'       => __( 'گروه دکمه تک‌انتخابی', 'test-plugin' ),
					'choices'     => array(
						'small'  => __( 'کوچک', 'test-plugin' ),
						'medium' => __( 'متوسط', 'test-plugin' ),
						'large'  => __( 'بزرگ', 'test-plugin' ),
					),
					'default'     => 'medium',
				),
				array(
					'id'          => 'buttonset_multiple_demo',
					'type'        => 'buttonset',
					'title'       => __( 'گروه دکمه چندانتخابی', 'test-plugin' ),
					'multiple'    => true,
					'choices'     => array(
						'bold'   => __( 'ضخیم', 'test-plugin' ),
						'italic' => __( 'کج', 'test-plugin' ),
						'underline' => __( 'زیرخط', 'test-plugin' ),
					),
					'default'     => array( 'bold', 'underline' ),
				),
				array(
					'id'       => 'switcher_demo',
					'type'     => 'switcher',
					'title'    => __( 'سوییچ', 'test-plugin' ),
					'default'  => true,
					'text_on'  => __( 'روشن', 'test-plugin' ),
					'text_off' => __( 'خاموش', 'test-plugin' ),
				),
				array(
					'id'    => 'color_heading',
					'type'  => 'heading',
					'title' => __( 'رنگ‌ها', 'test-plugin' ),
					'level' => 3,
				),
				array(
					'id'          => 'color_hex_demo',
					'type'        => 'color',
					'title'       => __( 'رنگ HEX بدون Alpha', 'test-plugin' ),
					'description' => __( 'فقط HEX ذخیره می‌شود و نوار Alpha مخفی است.', 'test-plugin' ),
					'default'     => '#0063ba',
					'format'      => 'hex',
					'alpha'       => false,
				),
				array(
					'id'          => 'color_rgb_demo',
					'type'        => 'color',
					'title'       => __( 'رنگ RGB/RGBA', 'test-plugin' ),
					'description' => __( 'خروجی همیشه rgb() یا rgba() است.', 'test-plugin' ),
					'default'     => 'rgba(124, 92, 255, 0.6)',
					'format'      => 'rgb',
					'alpha'       => true,
					'palette'     => array( '#0063ba', '#7c5cff', '#22a55b', '#d93a3a' ),
				),
				array(
					'id'    => 'media_heading',
					'type'  => 'heading',
					'title' => __( 'رسانه و ویرایشگر', 'test-plugin' ),
					'level' => 3,
				),
				array(
					'id'             => 'image_demo',
					'type'           => 'image',
					'title'          => __( 'انتخاب تصویر از گالری', 'test-plugin' ),
					'description'    => __( 'شناسه و URL تصویر به‌صورت آرایه ذخیره می‌شود.', 'test-plugin' ),
					'library'        => 'image',
					'store'          => 'both',
					'allow_external' => true,
				),
				array(
					'id'            => 'tinymce_demo',
					'type'          => 'tinymce',
					'title'         => __( 'ویرایشگر WYSIWYG', 'test-plugin' ),
					'description'   => __( 'با wp_editor ساخته می‌شود و خروجی با wp_kses_post پاک‌سازی می‌شود.', 'test-plugin' ),
					'default'       => '<p>این یک <strong>ویرایشگر</strong> نمونه است.</p>',
					'rows'          => 6,
					'media_buttons' => true,
				),
				array(
					'id'    => 'repeater_heading',
					'type'  => 'heading',
					'title' => __( 'فیلد تکرارشونده', 'test-plugin' ),
					'level' => 3,
				),
				array(
					'id'           => 'repeater_demo',
					'type'         => 'repeater',
					'title'        => __( 'اسلایدها', 'test-plugin' ),
					'description'  => __( 'ردیف اضافه/حذف کنید، ترتیب را با Drag عوض کنید و فیلدهای فرزند را تست کنید.', 'test-plugin' ),
					'button_label' => __( 'افزودن اسلاید', 'test-plugin' ),
					'row_title'    => 'slide_title',
					'min'          => 0,
					'max'          => 5,
					'sortable'     => true,
					'collapsed'    => false,
					'fields'       => array(
						array(
							'id'          => 'slide_title',
							'type'        => 'text',
							'title'       => __( 'عنوان', 'test-plugin' ),
							'required'    => true,
							'placeholder' => __( 'عنوان اسلاید', 'test-plugin' ),
						),
						array(
							'id'      => 'slide_icon',
							'type'    => 'select',
							'title'   => __( 'آیکون', 'test-plugin' ),
							'choices' => array(
								'chat'   => __( 'گفتگو', 'test-plugin' ),
								'star'   => __( 'ستاره', 'test-plugin' ),
								'heart'  => __( 'قلب', 'test-plugin' ),
							),
							'default' => 'chat',
						),
						array(
							'id'      => 'slide_color',
							'type'    => 'color',
							'title'   => __( 'رنگ', 'test-plugin' ),
							'default' => '#0063ba',
							'format'  => 'hex',
							'alpha'   => false,
						),
						array(
							'id'      => 'slide_enabled',
							'type'    => 'switcher',
							'title'   => __( 'فعال', 'test-plugin' ),
							'default' => true,
						),
						array(
							'id'      => 'slide_order',
							'type'    => 'number',
							'title'   => __( 'ترتیب', 'test-plugin' ),
							'default' => 0,
							'min'     => 0,
							'max'     => 100,
							'step'    => 1,
						),
					),
				),
				array(
					'id'    => 'dependency_heading',
					'type'  => 'heading',
					'title' => __( 'منطق شرطی', 'test-plugin' ),
					'level' => 3,
				),
				array(
					'id'          => 'show_extra',
					'type'        => 'switcher',
					'title'       => __( 'نمایش فیلد شرطی', 'test-plugin' ),
					'description' => __( 'فیلد پایین را روشن/خاموش می‌کند (هم در UI و هم در سرور).', 'test-plugin' ),
					'default'     => false,
				),
				array(
					'id'          => 'extra_text',
					'type'        => 'text',
					'title'       => __( 'فیلد شرطی', 'test-plugin' ),
					'description' => __( 'فقط وقتی سوییچ بالا روشن باشد دیده می‌شود.', 'test-plugin' ),
					'default'     => __( 'مقدار فیلد شرطی', 'test-plugin' ),
					'dependency'  => array(
						'field'    => 'show_extra',
						'operator' => '==',
						'value'    => true,
					),
				),
				array(
					'id'      => 'playground_success',
					'type'    => 'notice',
					'level'   => 'success',
					'message' => __( 'اگر این پیام را می‌بینید، همه فیلدها با موفقیت رندر شده‌اند.', 'test-plugin' ),
				),
			),
		);
	}
}
