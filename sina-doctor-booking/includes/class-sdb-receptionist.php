<?php
/**
 * پنل منشی: دسترسی محدود به نوبت‌های پزشک/پزشکان واگذارشده.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SDB_Receptionist
 */
class SDB_Receptionist {

	/**
	 * راه‌اندازی.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menus' ), 20 );
		add_action( 'admin_menu', array( __CLASS__, 'hide_menus' ), 99 );
		add_action( 'admin_body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * منوی منشی.
	 */
	public static function menus() {
		$user  = wp_get_current_user();
		$roles = (array) $user->roles;
		if ( ! in_array( 'sdb_receptionist', $roles, true ) || current_user_can( 'sdb_manage_all' ) ) {
			return;
		}
		add_menu_page(
			__( 'پنل منشی — نوبت‌دهی سینا', 'sdb' ),
			__( 'پنل منشی', 'sdb' ),
			'read',
			'sdb_rp',
			array( 'SDB_Admin', 'screen_appointments' ),
			'dashicons-clipboard',
			25
		);
		add_submenu_page( 'sdb_rp', __( 'نوبت‌ها', 'sdb' ), __( 'نوبت‌ها', 'sdb' ), 'read', 'sdb_rp_appointments', array( 'SDB_Admin', 'screen_appointments' ) );
	}

	/**
	 * پنهان‌کردن بخش‌های دیگر wp-admin برای منشی و بیمار.
	 */
	public static function hide_menus() {
		$user = wp_get_current_user();
		if ( current_user_can( 'sdb_manage_all' ) ) {
			return;
		}
		$roles = (array) $user->roles;
		if ( ! array_intersect( $roles, array( 'sdb_receptionist', 'sdb_patient' ) ) ) {
			return;
		}
		$hide = array(
			'index.php',
			'edit.php',
			'upload.php',
			'link-manager.php',
			'edit.php?post_type=page',
			'edit-comments.php',
			'themes.php',
			'plugins.php',
			'users.php',
			'tools.php',
			'options-general.php',
		);
		foreach ( $hide as $page ) {
			remove_menu_page( $page );
		}
	}

	/**
	 * کلاس body برای پنهان‌سازی‌های اضافی با CSS.
	 *
	 * @param string $classes کلاس‌ها.
	 * @return string
	 */
	public static function body_class( $classes ) {
		$user  = wp_get_current_user();
		$roles = (array) $user->roles;
		if ( in_array( 'sdb_receptionist', $roles, true ) ) {
			$classes .= ' sdb-role-receptionist';
		} elseif ( in_array( 'sdb_patient', $roles, true ) ) {
			$classes .= ' sdb-role-patient';
		}
		return $classes;
	}

	/**
	 * پزشکانی که به این منشی واگذار شده‌اند.
	 *
	 * @param int $user_id شناسه منشی.
	 * @return WP_Post[]
	 */
	public static function my_doctors( $user_id ) {
		$out = array();
		foreach ( SDB_Doctor::all() as $d ) {
			if ( in_array( (int) $user_id, SDB_Doctor::receptionists( $d->ID ), true ) ) {
				$out[] = $d;
			}
		}
		return $out;
	}

	/**
	 * آیا این کاربر می‌تواند روی نوبت‌های این پزشک کار کند؟
	 *
	 * @param int $user_id   شناسه کاربر.
	 * @param int $doctor_id شناسه پزشک.
	 * @return bool
	 */
	public static function can_manage_doctor( $user_id, $doctor_id ) {
		$user_id   = (int) $user_id;
		$doctor_id = (int) $doctor_id;
		if ( ! $user_id || ! $doctor_id ) {
			return false;
		}
		if ( user_can( $user_id, 'sdb_manage_all' ) ) {
			return true;
		}
		$user = get_user_by( 'id', $user_id );
		if ( ! $user || ! in_array( 'sdb_receptionist', (array) $user->roles, true ) ) {
			return false;
		}
		return in_array( $user_id, SDB_Doctor::receptionists( $doctor_id ), true );
	}
}
