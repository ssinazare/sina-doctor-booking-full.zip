<?php
/**
 * ثبت‌نام و ورود بیماران (AJAX).
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس احراز هویت بیمار.
 */
class SDB_Auth {

	/**
	 * سازنده — ثبت هوک‌ها.
	 */
	public function __construct() {
		add_action( 'wp_ajax_nopriv_sdb_register', array( $this, 'register' ) );
		add_action( 'wp_ajax_nopriv_sdb_login', array( $this, 'login' ) );
	}

	/**
	 * محدودسازی تلاش‌های ورود (۵ تلاش در ۱۰ دقیقه برای هر IP).
	 *
	 * @return bool
	 */
	private function throttled() {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key   = 'sdb_att_' . md5( $ip );
		$tries = (int) get_transient( $key );
		if ( $tries >= 10 ) {
			return true;
		}
		set_transient( $key, $tries + 1, 10 * MINUTE_IN_SECONDS );
		return false;
	}

	/**
	 * اعتبارسنجی شماره موبایل ایران.
	 *
	 * @param string $phone شماره.
	 * @return string|false
	 */
	public static function normalize_phone( $phone ) {
		$phone = preg_replace( '/\D/', '', sdb_en_num( $phone ) );
		if ( preg_match( '/^989(\d{9})$/', $phone, $m ) ) {
			$phone = '09' . $m[1];
		} elseif ( preg_match( '/^9(\d{9})$/', $phone, $m ) ) {
			$phone = '0' . $phone;
		}
		if ( preg_match( '/^09\d{9}$/', $phone ) ) {
			return $phone;
		}
		return false;
	}

	/**
	 * پاسخ موفق ورود/ثبت‌نام.
	 *
	 * @param WP_User $user کاربر.
	 */
	private function respond_success( $user ) {
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true );
		wp_send_json_success(
			array(
				'message'   => 'خوش آمدید، ' . $user->display_name,
				'user'      => array(
					'name'  => $user->display_name,
					'phone' => get_user_meta( $user->ID, 'sdb_phone', true ),
					'ncode' => get_user_meta( $user->ID, 'sdb_national_code', true ),
				),
				'new_nonce' => wp_create_nonce( 'sdb_frontend' ),
			)
		);
	}

	/**
	 * ثبت‌نام بیمار با موبایل و رمز عبور.
	 */
	public function register() {
		check_ajax_referer( 'sdb_frontend', 'nonce' );

		$name     = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$phone    = isset( $_POST['phone'] ) ? self::normalize_phone( wp_unslash( $_POST['phone'] ) ) : false;
		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$ncode    = isset( $_POST['ncode'] ) ? preg_replace( '/\D/', '', sdb_en_num( wp_unslash( $_POST['ncode'] ) ) ) : '';

		if ( mb_strlen( $name ) < 2 ) {
			wp_send_json_error( array( 'message' => 'نام و نام خانوادگی را کامل وارد کنید.' ) );
		}
		if ( ! $phone ) {
			wp_send_json_error( array( 'message' => 'شماره موبایل معتبر نیست. مثال: 09123456789' ) );
		}
		if ( strlen( $password ) < 6 ) {
			wp_send_json_error( array( 'message' => 'رمز عبور باید حداقل ۶ کاراکتر باشد.' ) );
		}
		if ( '' !== $ncode && ! preg_match( '/^\d{10}$/', $ncode ) ) {
			wp_send_json_error( array( 'message' => 'کد ملی باید ۱۰ رقم باشد.' ) );
		}
		if ( username_exists( $phone ) ) {
			wp_send_json_error( array( 'message' => 'این شماره موبایل قبلاً ثبت شده است؛ از بخش «ورود» وارد شوید.' ) );
		}

		$user_id = wp_create_user( $phone, $password );
		if ( is_wp_error( $user_id ) ) {
			wp_send_json_error( array( 'message' => 'خطا در ساخت حساب کاربری. لطفاً دوباره تلاش کنید.' ) );
		}

		$user = new WP_User( $user_id );
		$user->set_role( 'sdb_patient' );
		wp_update_user(
			array(
				'ID'           => $user_id,
				'display_name' => $name,
				'first_name'   => $name,
			)
		);
		update_user_meta( $user_id, 'sdb_phone', $phone );
		update_user_meta( $user_id, 'sdb_national_code', $ncode );
		update_user_meta( $user_id, 'billing_phone', $phone );

		$this->respond_success( get_user_by( 'id', $user_id ) );
	}

	/**
	 * ورود بیمار با موبایل و رمز عبور.
	 */
	public function login() {
		check_ajax_referer( 'sdb_frontend', 'nonce' );

		if ( $this->throttled() ) {
			wp_send_json_error( array( 'message' => 'تعداد تلاش‌های شما زیاد است؛ چند دقیقه دیگر دوباره امتحان کنید.' ) );
		}

		$phone    = isset( $_POST['phone'] ) ? self::normalize_phone( wp_unslash( $_POST['phone'] ) ) : false;
		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';

		if ( ! $phone || '' === $password ) {
			wp_send_json_error( array( 'message' => 'موبایل و رمز عبور را وارد کنید.' ) );
		}

		$user = wp_signon(
			array(
				'user_login'    => $phone,
				'user_password' => $password,
				'remember'      => true,
			),
			is_ssl()
		);
		if ( is_wp_error( $user ) ) {
			wp_send_json_error( array( 'message' => 'شماره موبایل یا رمز عبور اشتباه است.' ) );
		}
		if ( '' === $user->display_name || $user->user_login === $user->display_name ) {
			$name_from_meta = get_user_meta( $user->ID, 'first_name', true );
			if ( $name_from_meta ) {
				$user->display_name = $name_from_meta;
			}
		}
		$this->respond_success( $user );
	}
}
