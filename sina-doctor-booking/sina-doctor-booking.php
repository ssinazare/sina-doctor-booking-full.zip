<?php
/**
 * Plugin Name:       سینا | نوبت‌دهی پزشکان
 * Plugin URI:        https://github.com/ssinazare/sina-doctor-booking-full.zip
 * Description:       افزونه کامل نوبت‌دهی آنلاین پزشکان — لیست پزشکان، انتخاب روز و ساعت، ثبت‌نام بیمار، پرداخت هزینه رزرو (ووکامرس) یا پرداخت در مطب، صدور کد رهگیری، اطلاعیه‌ها، پنل بیمار، پنل منشی/مدیر مطب (خدمات، قیمت‌ها، ویرایش نوبت) و فاکتور با خروجی پرینتر حرارتی.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Sina
 * License:           Unlicense
 * Text Domain:       sina-doctor-booking
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // دسترسی مستقیم ممنوع.
}

define( 'SDB_VERSION', '1.0.0' );
define( 'SDB_DB_VERSION', 1 );
define( 'SDB_FILE', __FILE__ );
define( 'SDB_PATH', plugin_dir_path( __FILE__ ) );
define( 'SDB_URL', plugin_dir_url( __FILE__ ) );

// بارگذاری کلاس‌ها و توابع.
require_once SDB_PATH . 'includes/class-sdb-persian-date.php';
require_once SDB_PATH . 'includes/helpers.php';
require_once SDB_PATH . 'includes/class-sdb-db.php';
require_once SDB_PATH . 'includes/class-sdb-slots.php';
require_once SDB_PATH . 'includes/class-sdb-core.php';
require_once SDB_PATH . 'includes/class-sdb-auth.php';
require_once SDB_PATH . 'includes/class-sdb-frontend-ajax.php';
require_once SDB_PATH . 'includes/class-sdb-manager.php';
require_once SDB_PATH . 'includes/class-sdb-shortcodes.php';
require_once SDB_PATH . 'includes/class-sdb-print.php';
require_once SDB_PATH . 'includes/class-sdb-woocommerce.php';

if ( is_admin() ) {
	require_once SDB_PATH . 'includes/admin/class-sdb-admin.php';
}

/**
 * نقطه‌ی شروع افزونه.
 */
function sdb() {
	return SDB_Core::instance();
}
sdb();

register_activation_hook( __FILE__, array( 'SDB_Core', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SDB_Core', 'deactivate' ) );
