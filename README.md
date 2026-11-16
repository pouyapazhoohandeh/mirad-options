<div dir="rtl" align="right">

# Mirad Options Demo

یک نمونه پلاگین وردپرس بر پایه‌ی فریم‌ورک **Mirad Options** برای ساخت پنل تنظیمات با ظاهر شیشه‌ای (Glassmorphism)، پشتیبانی کامل از RTL و فونت Yekan Bakh.

این ریپو هم فریم‌ورک را در پوشه‌ی `mirad-options/` دارد و هم یک پلاگین دمو که مودال پشتیبانی را در فرانت‌اند نمایش می‌دهد.

## امکانات

- پنل تنظیمات مبتنی بر Config و بدون HTML دستی
- فیلدهای آماده:
  - `text` (text/email/url/password/pattern/readonly/disabled/required)
  - `textarea` (با یا بدون HTML مجاز)
  - `number`
  - `select` (تکی و چندانتخابی)
  - `buttonset` (تکی و چندانتخابی)
  - `switcher`
  - `color` (HEX / RGB / RGBA / Alpha / Palette / Eyedropper)
  - `image` (با `wp.media`)
  - `tinymce` (با `wp_editor`)
  - `repeater` (افزودن/حذف/مرتب‌سازی Drag)
  - `heading` / `notice` / `divider`
- ذخیره‌سازی امن با REST API + Nonce + Capability
- اعتبارسنجی و Sanitize سمت سرور برای هر فیلد
- منطق شرطی (Dependency) در UI و سرور
- Toast، Dirty State، Ctrl/Cmd+S و فرم fallback بدون JavaScript
- آیکون‌های inline SVG با `currentColor`
- فونت متغیر YekanBakh و طراحی ریسپانسیو
- ترجمه‌ی فارسی فریم‌ورک

## نیازمندی‌ها

- WordPress 6.5 یا بالاتر
- PHP 8.0 یا بالاتر

## نصب

1. پوشه‌ی `test-plugin` را در `wp-content/plugins/` قرار دهید.
2. از پیشخوان وردپرس، افزونه‌ی **Test Plugin — Mirad Options Demo** را فعال کنید.
3. از منوی **مودال پشتیبانی** تنظیمات را باز کنید.

## استفاده در فرانت‌اند

تنظیمات مودال با API فریم‌ورک خوانده می‌شوند:

```php
$enabled = mirad_options_get( 'test_plugin_support', 'enabled', true );
$title   = mirad_options_get( 'test_plugin_support', 'title', 'پشتیبانی' );
$accent  = mirad_options_get( 'test_plugin_support', 'accent_color', '#0063ba' );
```

> همیشه هنگام خروجی گرفتن از `esc_html()`، `esc_url()` و `esc_attr()` استفاده کنید.

## تعریف پنل جدید

```php
add_action( 'mirad_options/init', function () {
    mirad_options_register_panel( 'my_panel', array(
        'menu'     => array(
            'type'       => 'menu',
            'title'      => 'تنظیمات من',
            'capability' => 'manage_options',
            'icon'       => 'dashicons-admin-generic',
        ),
        'sections' => array(
            array(
                'id'     => 'general',
                'title'  => 'عمومی',
                'fields' => array(
                    array(
                        'id'      => 'brand_color',
                        'type'    => 'color',
                        'title'   => 'رنگ برند',
                        'default' => '#0063ba',
                    ),
                    array(
                        'id'      => 'enabled',
                        'type'    => 'switcher',
                        'title'   => 'فعال باشد',
                        'default' => true,
                    ),
                ),
            ),
        ),
    ) );
} );
```

## ساختار پروژه

```text
test-plugin/
├── test-plugin.php              # بوت‌استرپ پلاگین دمو
├── includes/
│   ├── class-settings.php       # تعریف پنل و همه‌ی فیلدها
│   └── class-support-modal.php  # مودال پشتیبانی فرانت‌اند
├── assets/
│   ├── css/support-modal.css
│   ├── js/support-modal.js
│   └── images/pmlicense.png
└── mirad-options/               # فریم‌ورک
    ├── src/
    ├── assets/
    │   ├── css/
    │   ├── js/
    │   ├── fonts/YekanBakh-VF.ttf
    │   └── icons/
    └── languages/
```

## امنیت

- تمام Routeهای REST دارای `permission_callback` و Capability هستند.
- هر فیلد Sanitize و Validate اختصاصی دارد.
- خروجی‌ها در Templateها Escape می‌شوند.
- درخواست‌های تغییر داده فقط با `POST`، Nonce و بررسی دسترسی پذیرفته می‌شوند.

## مجوز

این پروژه تحت مجوز **GPL-2.0-or-later** منتشر می‌شود. فایل [LICENSE](LICENSE) را ببینید.

## اعتبارها

- فونت **YekanBakh-VF** — متعلق به صاحب اثر؛ با اجازه‌ی مالک پروژه در این ریپو قرار گرفته است.
- آیکون‌ها از مجموعه‌ی **Iconsax**.
- ساخته‌شده با ❤️ برای اکوسیستم وردپرس.

</div>
