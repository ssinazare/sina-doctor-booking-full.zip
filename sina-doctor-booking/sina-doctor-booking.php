<?php
/**
 * Plugin Name:       Sina Doctor Booking (نوبت‌دهی سینا)
 * Plugin URI:        https://github.com/ssinazare/sina-doctor-booking
 * Description:       نظام نوبت‌دهی مطب: رزرو آنلاین نوبت با کد رهگیری، اطلاعیه‌ها، پنل منشی/مدیر (ثبت پزشک، ویرایش نوبت، تسویه خدمات)، پنل بیمار، پرداخت پیش‌پرداخت با ووکامرس، ویجت‌های المنتور و چاپ نوبت/فاکتور با دستگاه حرارتی.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Sina
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sdb
 * Domain Path:       /languages
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

define( 'SDB_VERSION', '1.0.0' );
define( 'SDB_PLUGIN_FILE', __FILE__ );
define( 'SDB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SDB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SDB_BASE', 'sdb_' ); // پیشوند ثابت برای option ها.

require_once SDB_PLUGIN_DIR . 'includes/class-sdb-activator.php';
require_once SDB_PLUGIN_DIR . 'includes/class-sdb-utils.php';
require_once SDB_PLUGIN_DIR . 'includes/class-sdb-appointment.php';
require_once SDB_PLUGIN_DIR . 'includes/class-sdb-doctor.php';
require_once SDB_PLUGIN_DIR . 'includes/class-sdb-woocommerce.php';
require_once SDB_PLUGIN_DIR . 'includes/class-sdb-shortcodes.php';
require_once SDB_PLUGIN_DIR . 'includes/class-sdb-admin.php';
require_once SDB_PLUGIN_DIR . 'includes/class-sdb-receptionist.php';
require_once SDB_PLUGIN_DIR . 'includes/class-sdb-print.php';
require_once SDB_PLUGIN_DIR . 'includes/class-sdb-elementor.php';

register_activation_hook( __FILE__, array( 'SDB_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SDB_Activator', 'deactivate' ) );

/**
 * لود ترجمه‌ها و راه‌اندازی ماژول‌ها.
 */
function sdb_init() {
	load_plugin_textdomain( 'sdb', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	SDB_Doctor::init();
	SDB_Appointment::init();
	SDB_Woo::init();
	SDB_Shortcodes::init();
	SDB_Admin::init();
	SDB_Receptionist::init();
	SDB_Print::init();
	SDB_Elementor::init();
}
add_action( 'plugins_loaded', 'sdb_init' );

/**
 * آیا ووکامرس فعال است؟
 *
 * @return bool
 */
function sdb_is_woo_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * آیا پرداخت آنلاین فعال است (ووکامرس فعال + گزینه روشن)؟
 *
 * @return bool
 */
function sdb_woo_enabled() {
	$s = sdb_settings();
	return sdb_is_woo_active() && ! empty( $s['enable_woo'] );
}
