<?php
/**
 * هسته‌ی افزونه: راه‌اندازی، نقش‌ها، دارایی‌ها (CSS/JS).
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس اصلی افزونه.
 */
final class SDB_Core {

	/**
	 * نمونه‌ی تکی.
	 *
	 * @var SDB_Core|null
	 */
	private static $instance = null;

	/**
	 * دریافت نمونه.
	 *
	 * @return SDB_Core
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * سازنده.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'init', array( 'SDB_DB', 'maybe_upgrade' ), 5 );

		new SDB_Auth();
		new SDB_Frontend_Ajax();
		new SDB_Manager();
		new SDB_Shortcodes();
		new SDB_Print();
		SDB_WooCommerce::instance();

		if ( is_admin() ) {
			new SDB_Admin();
		}
	}

	/**
	 * فعال‌سازی افزونه.
	 */
	public static function activate() {
		SDB_DB::install();
		self::register_roles();
		if ( ! get_option( 'sdb_settings' ) ) {
			add_option( 'sdb_settings', sdb_default_settings() );
		}
		sdb_ensure_pages();
	}

	/**
	 * غیرفعال‌سازی (داده‌ها حفظ می‌شوند).
	 */
	public static function deactivate() {
		// عمداً خالی — داده‌ها هنگام حذف افزونه (uninstall.php) پاک می‌شوند.
	}

	/**
	 * مقداردهی اولیه.
	 */
	public function init() {
		self::register_roles();
		$this->register_assets();
	}

	/**
	 * ثبت نقش‌های کاربری: منشی مطب و بیمار.
	 */
	public static function register_roles() {
		if ( ! get_role( 'sdb_secretary' ) ) {
			add_role(
				'sdb_secretary',
				'منشی مطب',
				array(
					'read' => true,
				)
			);
		}
		if ( ! get_role( 'sdb_patient' ) ) {
			add_role(
				'sdb_patient',
				'بیمار',
				array(
					'read' => true,
				)
			);
		}
	}

	/**
	 * ثبت فایل‌های CSS/JS.
	 */
	public function register_assets() {
		// فونت وزیرمتن (در صورت دسترسی به CDN؛ در غیر این‌صورت فونت سیستمی استفاده می‌شود).
		wp_register_style(
			'sdb-font',
			'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
			array(),
			SDB_VERSION
		);
		wp_register_style( 'sdb-frontend', SDB_URL . 'assets/css/frontend.css', array(), SDB_VERSION );
		wp_register_style( 'sdb-admin', SDB_URL . 'assets/css/admin.css', array(), SDB_VERSION );

		wp_register_script( 'sdb-booking', SDB_URL . 'assets/js/booking.js', array(), SDB_VERSION, true );
		wp_register_script( 'sdb-patient', SDB_URL . 'assets/js/patient.js', array(), SDB_VERSION, true );
		wp_register_script( 'sdb-manager', SDB_URL . 'assets/js/manager.js', array(), SDB_VERSION, true );
		wp_register_script( 'sdb-admin-doctors', SDB_URL . 'assets/js/admin-doctors.js', array( 'jquery' ), SDB_VERSION, true );
	}
}
