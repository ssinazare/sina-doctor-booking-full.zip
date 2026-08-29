<?php
/**
 * Plugin Name:       Nobat Yar (نوبت یار)
 * Plugin URI:        https://github.com/ssinazare/nobat-yar
 * Description:       نظام نوبت‌دهی مطب: رزرو آنلاین نوبت با کد رهگیری، اطلاعیه‌ها، پنل منشی/مدیر (ثبت پزشک، ویرایش نوبت، تسویه خدمات)، پنل بیمار، پرداخت پیش‌پرداخت با ووکامرس، ویجت‌های المنتور، ایمیل اطلاع‌رسانی و چاپ نوبت/فاکتور با دستگاه حرارتی.
 * Version:           1.1.2
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Sina
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nobat-yar
 * Domain Path:       /languages
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

define( 'NY_VERSION', '1.1.2' );
define( 'NY_PLUGIN_FILE', __FILE__ );
define( 'NY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'NY_BASE', 'ny_' ); // پیشوند ثابت برای option ها.

/**
 * نمایش خطای فیتال در صفحه (به‌جای پیام کلی «مشکلی جدی») + ثبت در فایل
 * activation-error.log داخل پوشه‌ی افزونه برای بررسی دقیق‌تر.
 *
 * @param string   $title    عنوان خطا.
 * @param string   $message  متن خطا.
 * @param \Throwable|null $e  استثنا (برای بک‌تریس).
 */
function ny_fatal_report( $title, $message, $e = null ) {
	$trace = ( $e instanceof \Throwable ) ? $e->getTraceAsString() : '';
	$info  = sprintf(
		"نوبت‌یار %s — گزارش خطا\nPHP: %s | WordPress: %s | زمان: %s\n\n%s%s",
		NY_VERSION,
		PHP_VERSION,
		defined( 'WP_VERSION' ) ? WP_VERSION : '?',
		gmdate( 'Y-m-d H:i:s' ),
		$message,
		$trace ? "\n\nBacktrace:\n" . $trace : ''
	);
	@file_put_contents( NY_PLUGIN_DIR . 'activation-error.log', $info . "\n" . str_repeat( '-', 70 ) . "\n", FILE_APPEND ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	wp_die( $info, $title, array( 'response' => 500, 'back_link' => true ) );
}

try {
	require_once NY_PLUGIN_DIR . 'includes/class-ny-activator.php';
	require_once NY_PLUGIN_DIR . 'includes/class-ny-utils.php';
	require_once NY_PLUGIN_DIR . 'includes/class-ny-appointment.php';
	require_once NY_PLUGIN_DIR . 'includes/class-ny-doctor.php';
	require_once NY_PLUGIN_DIR . 'includes/class-ny-woocommerce.php';
	require_once NY_PLUGIN_DIR . 'includes/class-ny-shortcodes.php';
	require_once NY_PLUGIN_DIR . 'includes/class-ny-admin.php';
	require_once NY_PLUGIN_DIR . 'includes/class-ny-receptionist.php';
	require_once NY_PLUGIN_DIR . 'includes/class-ny-print.php';
	require_once NY_PLUGIN_DIR . 'includes/class-ny-elementor.php';
} catch ( \Throwable $e ) {
	ny_fatal_report( 'نوبت‌یار — خطای بارگذاری افزونه', 'خطا هنگام بارگذاری فایل‌های افزونه: ' . $e->getMessage() . ' در فایل ' . basename( (string) $e->getFile() ) . ' خط ' . $e->getLine(), $e );
}

register_activation_hook( __FILE__, array( 'NY_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'NY_Activator', 'deactivate' ) );

/**
 * لود ترجمه‌ها و راه‌اندازی ماژول‌ها.
 */
function ny_init() {
	load_plugin_textdomain( 'nobat-yar', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	NY_Doctor::init();
	NY_Appointment::init();
	NY_Woo::init();
	NY_Shortcodes::init();
	NY_Admin::init();
	NY_Receptionist::init();
	NY_Print::init();
	NY_Elementor::init();
}
add_action( 'plugins_loaded', 'ny_init' );

/**
 * آیا ووکامرس فعال است؟
 *
 * @return bool
 */
function ny_is_woo_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * تنظیمات افزونه با مقادیر پیش‌فرض.
 *
 * @return array
 */
function ny_settings() {
	return NY_U::settings();
}

/**
 * آیا پرداخت آنلاین فعال است (ووکامرس فعال + گزینه روشن)؟
 *
 * @return bool
 */
function ny_woo_enabled() {
	$s = ny_settings();
	return ny_is_woo_active() && ! empty( $s['enable_woo'] );
}
