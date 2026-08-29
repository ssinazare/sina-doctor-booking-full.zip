<?php
/**
 * درخواست‌های AJAX سمت بیمار: رزرو نوبت، نوبت‌های من، لغو، پرداخت، پروفایل.
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس AJAX بخش بیمار.
 */
class SDB_Frontend_Ajax {

	/**
	 * سازنده — ثبت هوک‌ها.
	 */
	public function __construct() {
		// عمومی (مهمان هم می‌تواند روزها/ساعت‌ها را ببیند).
		add_action( 'wp_ajax_sdb_get_days', array( $this, 'get_days' ) );
		add_action( 'wp_ajax_nopriv_sdb_get_days', array( $this, 'get_days' ) );
		add_action( 'wp_ajax_sdb_get_slots', array( $this, 'get_slots' ) );
		add_action( 'wp_ajax_nopriv_sdb_get_slots', array( $this, 'get_slots' ) );

		// فقط کاربران واردشده.
		add_action( 'wp_ajax_sdb_book', array( $this, 'book' ) );
		add_action( 'wp_ajax_sdb_my_appointments', array( $this, 'my_appointments' ) );
		add_action( 'wp_ajax_sdb_cancel_appointment', array( $this, 'cancel_appointment' ) );
		add_action( 'wp_ajax_sdb_pay_appointment', array( $this, 'pay_appointment' ) );
		add_action( 'wp_ajax_sdb_update_profile', array( $this, 'update_profile' ) );
		add_action( 'wp_ajax_sdb_change_password', array( $this, 'change_password' ) );
	}

	/**
	 * دریافت پزشک معتبر و فعال.
	 *
	 * @param int $doctor_id شناسه.
	 */
	private function valid_doctor( $doctor_id ) {
		$doctor = SDB_DB::get_doctor( (int) $doctor_id );
		if ( ! $doctor || ! (int) $doctor->active ) {
			wp_send_json_error( array( 'message' => 'پزشک یافت نشد یا غیرفعال است.' ) );
		}
		return $doctor;
	}

	/**
	 * روزهای قابل رزرو یک پزشک + اطلاعیه‌ها و هزینه رزرو.
	 */
	public function get_days() {
		check_ajax_referer( 'sdb_frontend', 'nonce' );
		$doctor_id = isset( $_GET['doctor_id'] ) ? (int) $_GET['doctor_id'] : 0;
		$doctor    = $this->valid_doctor( $doctor_id );
		sdb_expire_stale_pending();

		wp_send_json_success(
			array(
				'doctor'        => array(
					'id'       => (int) $doctor->id,
					'name'     => $doctor->name,
					'fee'      => sdb_doctor_booking_fee( $doctor ),
					'fee_html' => sdb_money( sdb_doctor_booking_fee( $doctor ) ),
				),
				'days'          => SDB_Slots::get_days( $doctor_id ),
				'announcements' => SDB_Shortcodes::get_announcements( $doctor_id ),
			)
		);
	}

	/**
	 * ساعت‌های یک روز برای یک پزشک.
	 */
	public function get_slots() {
		check_ajax_referer( 'sdb_frontend', 'nonce' );
		$doctor_id = isset( $_GET['doctor_id'] ) ? (int) $_GET['doctor_id'] : 0;
		$date      = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';
		$this->valid_doctor( $doctor_id );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			wp_send_json_error( array( 'message' => 'تاریخ نامعتبر است.' ) );
		}
		sdb_expire_stale_pending();
		wp_send_json_success( SDB_Slots::get_slots( $doctor_id, $date ) );
	}

	/**
	 * ثبت نوبت توسط بیمار واردشده.
	 */
	public function book() {
		check_ajax_referer( 'sdb_frontend', 'nonce' );
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'ابتدا وارد حساب کاربری شوید.', 'auth' => true ) );
		}

		$doctor_id = isset( $_POST['doctor_id'] ) ? (int) $_POST['doctor_id'] : 0;
		$date      = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		$start     = isset( $_POST['start'] ) ? sanitize_text_field( wp_unslash( $_POST['start'] ) ) : '';
		$name      = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$phone     = isset( $_POST['phone'] ) ? SDB_Auth::normalize_phone( wp_unslash( $_POST['phone'] ) ) : false;
		$ncode     = isset( $_POST['ncode'] ) ? preg_replace( '/\D/', '', sdb_en_num( wp_unslash( $_POST['ncode'] ) ) ) : '';
		$method    = isset( $_POST['payment_method'] ) ? sanitize_key( wp_unslash( $_POST['payment_method'] ) ) : 'clinic';

		if ( mb_strlen( $name ) < 2 ) {
			wp_send_json_error( array( 'message' => 'نام و نام خانوادگی را کامل وارد کنید.' ) );
		}
		if ( ! $phone ) {
			wp_send_json_error( array( 'message' => 'شماره موبایل معتبر نیست.' ) );
		}
		if ( '' !== $ncode && ! preg_match( '/^\d{10}$/', $ncode ) ) {
			wp_send_json_error( array( 'message' => 'کد ملی باید ۱۰ رقم باشد.' ) );
		}

		$doctor = $this->valid_doctor( $doctor_id );
		sdb_expire_stale_pending();

		$slot = SDB_Slots::find_slot( $doctor_id, $date, $start );
		if ( ! $slot ) {
			wp_send_json_error( array( 'message' => 'این ساعت برای پزشک تعریف نشده است.' ) );
		}
		if ( ! $slot['available'] ) {
			wp_send_json_error( array( 'message' => 'متأسفانه این ساعت همین حالا رزرو شد؛ لطفاً ساعت دیگری انتخاب کنید.' ) );
		}

		$fee       = sdb_doctor_booking_fee( $doctor );
		$user_id   = get_current_user_id();
		$is_online = ( 'online' === $method && sdb_setting( 'enable_online_payment' ) && SDB_WooCommerce::available() && $fee > 0 );

		global $wpdb;
		$table = SDB_DB::table( 'appointments' );
		$code  = sdb_generate_tracking_code();

		$data = array(
			'tracking_code'         => $code,
			'doctor_id'             => (int) $doctor_id,
			'user_id'               => (int) $user_id,
			'patient_name'          => $name,
			'patient_phone'         => $phone,
			'patient_national_code' => $ncode,
			'appt_date'             => $date,
			'start_time'            => $slot['start'],
			'end_time'              => $slot['end'],
			'status'                => $is_online ? 'pending' : 'booked',
			'booking_fee'           => $fee,
			'payment_status'        => ( 0 === $fee ) ? 'paid' : 'unpaid',
			'payment_method'        => $is_online ? 'woocommerce' : ( $fee > 0 ? 'clinic' : 'free' ),
			'created_at'            => current_time( 'mysql' ),
			'updated_at'            => current_time( 'mysql' ),
		);
		$ok   = $wpdb->insert( $table, $data );
		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => 'خطا در ثبت نوبت؛ لطفاً دوباره تلاش کنید.' ) );
		}
		$appt_id = (int) $wpdb->insert_id;

		// به‌روزرسانی اطلاعات کاربر.
		update_user_meta( $user_id, 'sdb_phone', $phone );
		if ( '' !== $ncode ) {
			update_user_meta( $user_id, 'sdb_national_code', $ncode );
		}

		/**
		 * رویداد پس از ساخت نوبت — مناسب اتصال به پیامک.
		 *
		 * @param int $appt_id شناسه نوبت.
		 */
		do_action( 'sdb_appointment_created', $appt_id );

		if ( $is_online ) {
			$pay_url = SDB_WooCommerce::create_order_for_appointment( $appt_id );
			if ( $pay_url ) {
				wp_send_json_success(
					array(
						'redirect' => $pay_url,
						'pending'  => true,
					)
				);
			}
			// اگر ساخت سفارش ناموفق بود، نوبت را در حالت «پرداخت در مطب» نگه می‌داریم.
			$wpdb->update( $table, array( 'status' => 'booked', 'payment_method' => 'clinic' ), array( 'id' => $appt_id ) );
		}

		wp_send_json_success(
			array(
				'tracking_code' => $code,
				'fa_date'       => sdb_fa_date( $date, true ),
				'fa_time'       => sdb_fa_time( $slot['start'] ) . ' تا ' . sdb_fa_time( $slot['end'] ),
				'fee_html'      => sdb_money( $fee ),
				'slip_url'      => SDB_Print::url( 'slip', $appt_id ),
				'panel_url'     => sdb_page_url( 'patient_page_id' ),
			)
		);
	}

	/**
	 * بررسی مالکیت نوبت برای کاربر فعلی.
	 *
	 * @param object $appt نوبت.
	 * @return bool
	 */
	public static function user_owns( $appt ) {
		$uid = get_current_user_id();
		if ( ! $uid || ! $appt ) {
			return false;
		}
		if ( (int) $appt->user_id === (int) $uid ) {
			return true;
		}
		$phone = get_user_meta( $uid, 'sdb_phone', true );
		return $phone && $appt->patient_phone === $phone;
	}

	/**
	 * نوبت‌های کاربر فعلی.
	 */
	public function my_appointments() {
		check_ajax_referer( 'sdb_frontend', 'nonce' );
		$uid = get_current_user_id();
		if ( ! $uid ) {
			wp_send_json_error( array( 'message' => 'ابتدا وارد شوید.', 'auth' => true ) );
		}
		sdb_expire_stale_pending();

		global $wpdb;
		$table_a = SDB_DB::table( 'appointments' );
		$table_d = SDB_DB::table( 'doctors' );
		$phone   = get_user_meta( $uid, 'sdb_phone', true );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.*, d.name AS doctor_name, d.specialty AS doctor_specialty
				FROM {$table_a} a LEFT JOIN {$table_d} d ON d.id = a.doctor_id
				WHERE a.user_id = %d OR (a.user_id = 0 AND a.patient_phone = %s)
				ORDER BY a.appt_date DESC, a.start_time DESC LIMIT 100", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$uid,
				$phone
			)
		);

		$items = array();
		foreach ( (array) $rows as $r ) {
			$items[] = self::present_appointment( $r );
		}
		wp_send_json_success(
			array(
				'items' => $items,
				'user'  => array(
					'name'  => wp_get_current_user()->display_name,
					'phone' => $phone,
					'ncode' => get_user_meta( $uid, 'sdb_national_code', true ),
				),
			)
		);
	}

	/**
	 * ساخت خروجی یک نوبت برای پنل بیمار.
	 *
	 * @param object $r رکورد نوبت.
	 * @return array
	 */
	public static function present_appointment( $r ) {
		$appt_ts     = strtotime( $r->appt_date . ' ' . $r->start_time );
		$deadline    = $appt_ts - ( ( (int) sdb_setting( 'cancel_deadline_hours', 24 ) ) * HOUR_IN_SECONDS );
		$can_cancel  = ( 'booked' === $r->status ) && time() < $deadline;
		$can_pay     = false;
		$pay_url     = '';
		$online_on   = sdb_setting( 'enable_online_payment' ) && SDB_WooCommerce::available();
		$needs_pay   = ( 'pending' === $r->status ) || ( in_array( $r->status, array( 'booked' ), true ) && 'unpaid' === $r->payment_status && (int) $r->booking_fee > 0 );
		if ( $online_on && $needs_pay ) {
			$can_pay = true;
		}
		return array(
			'id'              => (int) $r->id,
			'tracking_code'   => $r->tracking_code,
			'doctor'          => isset( $r->doctor_name ) ? $r->doctor_name : '',
			'specialty'       => isset( $r->doctor_specialty ) ? $r->doctor_specialty : '',
			'patient_name'    => $r->patient_name,
			'fa_date'         => sdb_fa_date( $r->appt_date, true ),
			'fa_time'         => sdb_fa_time( $r->start_time ) . ' تا ' . sdb_fa_time( $r->end_time ),
			'status'          => $r->status,
			'status_label'    => sdb_status_label( $r->status ),
			'payment_label'   => sdb_payment_label( $r->payment_status ),
			'payment_status'  => $r->payment_status,
			'fee_html'        => sdb_money( $r->booking_fee ),
			'grand_html'      => ( 'visited' === $r->status && (int) $r->grand_total > 0 ) ? sdb_money( $r->grand_total ) : '',
			'can_cancel'      => $can_cancel,
			'can_pay'         => $can_pay,
			'slip_url'        => SDB_Print::url( 'slip', $r->id ),
			'invoice_url'     => ( 'visited' === $r->status ) ? SDB_Print::url( 'invoice', $r->id ) : '',
			'is_future'       => $appt_ts >= time(),
		);
	}

	/**
	 * لغو نوبت توسط بیمار.
	 */
	public function cancel_appointment() {
		check_ajax_referer( 'sdb_frontend', 'nonce' );
		$id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$appt = SDB_DB::get_appointment( $id );
		if ( ! self::user_owns( $appt ) ) {
			wp_send_json_error( array( 'message' => 'دسترسی مجاز نیست.' ) );
		}
		if ( 'booked' !== $appt->status ) {
			wp_send_json_error( array( 'message' => 'فقط نوبت‌های «رزرو شده» قابل لغو هستند.' ) );
		}
		$appt_ts  = strtotime( $appt->appt_date . ' ' . $appt->start_time );
		$deadline = $appt_ts - ( ( (int) sdb_setting( 'cancel_deadline_hours', 24 ) ) * HOUR_IN_SECONDS );
		if ( time() >= $deadline ) {
			wp_send_json_error( array( 'message' => 'مهلت لغو این نوبت به پایان رسیده است.' ) );
		}
		global $wpdb;
		$wpdb->update( SDB_DB::table( 'appointments' ), array( 'status' => 'cancelled', 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id ) );
		wp_send_json_success( array( 'message' => 'نوبت شما با موفقیت لغو شد.' ) );
	}

	/**
	 * پرداخت آنلاین نوبت (ساخت/بازیابی سفارش ووکامرس).
	 */
	public function pay_appointment() {
		check_ajax_referer( 'sdb_frontend', 'nonce' );
		$id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$appt = SDB_DB::get_appointment( $id );
		if ( ! self::user_owns( $appt ) ) {
			wp_send_json_error( array( 'message' => 'دسترسی مجاز نیست.' ) );
		}
		if ( ! SDB_WooCommerce::available() ) {
			wp_send_json_error( array( 'message' => 'پرداخت آنلاین فعال نیست.' ) );
		}
		if ( 'paid' === $appt->payment_status ) {
			wp_send_json_error( array( 'message' => 'هزینه این نوبت قبلاً پرداخت شده است.' ) );
		}
		if ( ! in_array( $appt->status, array( 'pending', 'booked' ), true ) ) {
			wp_send_json_error( array( 'message' => 'این نوبت قابل پرداخت نیست.' ) );
		}
		$url = SDB_WooCommerce::create_order_for_appointment( $id );
		if ( ! $url ) {
			wp_send_json_error( array( 'message' => 'خطا در اتصال به درگاه پرداخت.' ) );
		}
		wp_send_json_success( array( 'redirect' => $url ) );
	}

	/**
	 * ویرایش نام و کد ملی بیمار.
	 */
	public function update_profile() {
		check_ajax_referer( 'sdb_frontend', 'nonce' );
		$uid   = get_current_user_id();
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$ncode = isset( $_POST['ncode'] ) ? preg_replace( '/\D/', '', sdb_en_num( wp_unslash( $_POST['ncode'] ) ) ) : '';
		if ( mb_strlen( $name ) < 2 ) {
			wp_send_json_error( array( 'message' => 'نام را کامل وارد کنید.' ) );
		}
		if ( '' !== $ncode && ! preg_match( '/^\d{10}$/', $ncode ) ) {
			wp_send_json_error( array( 'message' => 'کد ملی باید ۱۰ رقم باشد.' ) );
		}
		wp_update_user(
			array(
				'ID'           => $uid,
				'display_name' => $name,
				'first_name'   => $name,
			)
		);
		update_user_meta( $uid, 'sdb_national_code', $ncode );
		wp_send_json_success( array( 'message' => 'اطلاعات با موفقیت ذخیره شد.' ) );
	}

	/**
	 * تغییر رمز عبور بیمار.
	 */
	public function change_password() {
		check_ajax_referer( 'sdb_frontend', 'nonce' );
		$uid     = get_current_user_id();
		$current = isset( $_POST['current'] ) ? (string) wp_unslash( $_POST['current'] ) : '';
		$new     = isset( $_POST['new'] ) ? (string) wp_unslash( $_POST['new'] ) : '';
		$user    = get_user_by( 'id', $uid );
		if ( ! $user || ! wp_check_password( $current, $user->user_pass, $uid ) ) {
			wp_send_json_error( array( 'message' => 'رمز عبور فعلی اشتباه است.' ) );
		}
		if ( strlen( $new ) < 6 ) {
			wp_send_json_error( array( 'message' => 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد.' ) );
		}
		wp_set_password( $new, $uid );
		wp_set_auth_cookie( $uid, true );
		wp_send_json_success(
			array(
				'message'   => 'رمز عبور تغییر کرد.',
				'new_nonce' => wp_create_nonce( 'sdb_frontend' ),
			)
		);
	}
}
