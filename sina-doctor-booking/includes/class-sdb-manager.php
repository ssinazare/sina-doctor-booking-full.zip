<?php
/**
 * پنل مدیریت نوبت‌ها (منشی/مدیر مطب و مدیر کل) — AJAX مشترک بین فرانت‌اند و پیشخوان.
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس مدیر نوبت‌ها.
 */
class SDB_Manager {

	/**
	 * سازنده — ثبت هوک‌ها.
	 */
	public function __construct() {
		$priv = array(
			'sdb_mgr_state'             => 'state',
			'sdb_mgr_slots'             => 'slots',
			'sdb_mgr_appointments'      => 'appointments',
			'sdb_mgr_add_appointment'   => 'add_appointment',
			'sdb_mgr_update_appt'       => 'update_appointment',
			'sdb_mgr_delete_appt'       => 'delete_appointment',
			'sdb_mgr_save_visit'        => 'save_visit',
			'sdb_mgr_services'          => 'services',
			'sdb_mgr_save_service'      => 'save_service',
			'sdb_mgr_delete_service'    => 'delete_service',
			'sdb_mgr_schedules'         => 'schedules',
			'sdb_mgr_save_schedule'     => 'save_schedule',
			'sdb_mgr_delete_schedule'   => 'delete_schedule',
			'sdb_mgr_announcements'     => 'announcements',
			'sdb_mgr_save_announcement' => 'save_announcement',
			'sdb_mgr_delete_announce'   => 'delete_announcement',
			'sdb_mgr_blocked'           => 'blocked',
			'sdb_mgr_add_blocked'       => 'add_blocked',
			'sdb_mgr_delete_blocked'    => 'delete_blocked',
			'sdb_mgr_lookup_patient'    => 'lookup_patient',
		);
		foreach ( $priv as $action => $method ) {
			add_action( 'wp_ajax_' . $action, array( $this, $method ) );
		}
	}

	/**
	 * بررسی دسترسی و تعیین پزشک جاری.
	 *
	 * @return int شناسه پزشک.
	 */
	private function doctor_id() {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'ابتدا وارد شوید.', 'auth' => true ) );
		}
		$requested = isset( $_REQUEST['doctor_id'] ) ? (int) $_REQUEST['doctor_id'] : 0;
		if ( current_user_can( 'manage_options' ) ) {
			$doctor_id = $requested;
		} else {
			$doctor_id = sdb_get_user_doctor_id();
		}
		if ( ! $doctor_id || ! sdb_can_manage_doctor( $doctor_id ) ) {
			wp_send_json_error( array( 'message' => 'به این بخش دسترسی ندارید.' ) );
		}
		if ( ! SDB_DB::get_doctor( $doctor_id ) ) {
			wp_send_json_error( array( 'message' => 'پزشک یافت نشد.' ) );
		}
		return $doctor_id;
	}

	/**
	 * بررسی nonce.
	 */
	private function verify() {
		check_ajax_referer( 'sdb_manager', 'nonce' );
	}

	/**
	 * وضعیت اولیه پنل: پزشک، خدمات، آمار امروز.
	 */
	public function state() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		sdb_expire_stale_pending();

		global $wpdb;
		$table_a = SDB_DB::table( 'appointments' );
		$today   = sdb_today();
		$stats   = array(
			'today_total'   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_a} WHERE doctor_id = %d AND appt_date = %s AND status != 'cancelled'", $doctor_id, $today ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'today_booked'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_a} WHERE doctor_id = %d AND appt_date = %s AND status = 'booked'", $doctor_id, $today ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'today_visited' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_a} WHERE doctor_id = %d AND appt_date = %s AND status = 'visited'", $doctor_id, $today ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'today_income'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(grand_total),0) FROM {$table_a} WHERE doctor_id = %d AND appt_date = %s AND status = 'visited' AND visit_payment_status = 'paid'", $doctor_id, $today ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'fa_today'      => sdb_fa_date( $today, true ),
			'today'         => $today,
		);
		$stats['income_html'] = sdb_money( $stats['today_income'] );

		$doctor = SDB_DB::get_doctor( $doctor_id );
		wp_send_json_success(
			array(
				'doctor'       => array(
					'id'               => (int) $doctor->id,
					'name'             => $doctor->name,
					'specialty'        => $doctor->specialty,
					'visit_price'      => (int) $doctor->visit_price,
					'visit_price_html' => sdb_money( $doctor->visit_price ),
				),
				'stats'        => $stats,
				'weekdays'     => sdb_weekdays(),
				'slot_default' => (int) sdb_setting( 'default_slot_length', 20 ),
			)
		);
	}

	/**
	 * اسلات‌های یک روز برای پنل مدیریت (شامل روزهای گذشته و مسدود).
	 */
	public function slots() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$date      = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : '';
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			wp_send_json_error( array( 'message' => 'تاریخ نامعتبر است.' ) );
		}
		sdb_expire_stale_pending();
		wp_send_json_success( SDB_Slots::get_slots_manager( $doctor_id, $date ) );
	}

	/**
	 * نوبت‌های یک روز (یا امروز به‌بعد).
	 */
	public function appointments() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		sdb_expire_stale_pending();

		$date   = isset( $_REQUEST['date'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['date'] ) ) : sdb_today();
		$scope  = isset( $_REQUEST['scope'] ) ? sanitize_key( wp_unslash( $_REQUEST['scope'] ) ) : 'day';
		$status = isset( $_REQUEST['status'] ) ? sanitize_key( wp_unslash( $_REQUEST['status'] ) ) : '';
		$q      = isset( $_REQUEST['q'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['q'] ) ) : '';

		global $wpdb;
		$table  = SDB_DB::table( 'appointments' );
		$where  = $wpdb->prepare( 'WHERE doctor_id = %d', $doctor_id );
		$params = array( $doctor_id );
		if ( 'day' === $scope && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			$where   .= ' AND appt_date = %s';
			$params[] = $date;
		} elseif ( 'upcoming' === $scope ) {
			$where   .= ' AND appt_date >= %s';
			$params[] = sdb_today();
		} elseif ( 'week' === $scope ) {
			$where   .= ' AND appt_date >= %s AND appt_date <= %s';
			$params[] = sdb_today();
			$params[] = wp_date( 'Y-m-d', strtotime( sdb_today() . ' +7 days' ) );
		}
		if ( $status && in_array( $status, array_keys( sdb_statuses() ), true ) ) {
			$where   .= ' AND status = %s';
			$params[] = $status;
		}
		if ( '' !== $q ) {
			$like     = '%' . $wpdb->esc_like( $q ) . '%';
			$where   .= ' AND (patient_name LIKE %s OR patient_phone LIKE %s OR tracking_code LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$sql     = "SELECT * FROM {$table} {$where} ORDER BY appt_date ASC, start_time ASC LIMIT 300"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows    = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$items   = array();
		foreach ( (array) $rows as $r ) {
			$items[] = $this->present( $r );
		}
		wp_send_json_success(
			array(
				'items'   => $items,
				'fa_date' => sdb_fa_date( $date, true ),
			)
		);
	}

	/**
	 * خروجی آماده‌ی یک نوبت برای پنل مدیریت.
	 *
	 * @param object $r رکورد نوبت.
	 * @return array
	 */
	private function present( $r ) {
		$items      = SDB_DB::get_appointment_items( $r->id );
		$items_json = array();
		foreach ( (array) $items as $it ) {
			$items_json[] = array(
				'id'      => (int) $it->id,
				'title'   => $it->title,
				'qty'     => (int) $it->qty,
				'price'   => (int) $it->price,
				'total'   => (int) $it->total,
				'price_html' => sdb_money( $it->price ),
				'total_html' => sdb_money( $it->total ),
			);
		}
		return array(
			'id'                 => (int) $r->id,
			'tracking_code'      => $r->tracking_code,
			'patient_name'       => $r->patient_name,
			'patient_phone'      => $r->patient_phone,
			'patient_ncode'      => $r->patient_national_code,
			'date'               => $r->appt_date,
			'fa_date'            => sdb_fa_date( $r->appt_date, true ),
			'fa_time'            => sdb_fa_time( $r->start_time ) . ' تا ' . sdb_fa_time( $r->end_time ),
			'start'              => substr( $r->start_time, 0, 5 ),
			'status'             => $r->status,
			'status_label'       => sdb_status_label( $r->status ),
			'booking_fee'        => (int) $r->booking_fee,
			'booking_fee_html'   => sdb_money( $r->booking_fee ),
			'payment_status'     => $r->payment_status,
			'payment_label'      => sdb_payment_label( $r->payment_status ),
			'visit_fee'          => (int) $r->visit_fee,
			'services_total'     => (int) $r->services_total,
			'grand_total'        => (int) $r->grand_total,
			'grand_html'         => sdb_money( $r->grand_total ),
			'visit_payment_status' => $r->visit_payment_status,
			'visit_payment_label'  => sdb_payment_label( $r->visit_payment_status ),
			'visit_payment_method' => $r->visit_payment_method,
			'items'              => $items_json,
			'slip_url'           => SDB_Print::url( 'slip', $r->id ),
			'invoice_url'        => SDB_Print::url( 'invoice', $r->id ),
		);
	}

	/**
	 * خواندن مشخصات بیمار از ورودی.
	 *
	 * @return array|WP_Error
	 */
	private function read_patient_fields() {
		$name  = isset( $_POST['patient_name'] ) ? sanitize_text_field( wp_unslash( $_POST['patient_name'] ) ) : '';
		$phone = isset( $_POST['patient_phone'] ) ? SDB_Auth::normalize_phone( wp_unslash( $_POST['patient_phone'] ) ) : false;
		$ncode = isset( $_POST['patient_ncode'] ) ? preg_replace( '/\D/', '', sdb_en_num( wp_unslash( $_POST['patient_ncode'] ) ) ) : '';
		if ( mb_strlen( $name ) < 2 ) {
			return new WP_Error( 'name', 'نام بیمار را کامل وارد کنید.' );
		}
		if ( ! $phone ) {
			return new WP_Error( 'phone', 'شماره موبایل بیمار معتبر نیست.' );
		}
		if ( '' !== $ncode && ! preg_match( '/^\d{10}$/', $ncode ) ) {
			return new WP_Error( 'ncode', 'کد ملی باید ۱۰ رقم باشد.' );
		}
		return array(
			'name'  => $name,
			'phone' => $phone,
			'ncode' => $ncode,
		);
	}

	/**
	 * افزودن نوبت توسط منشی (پرداخت در مطب).
	 */
	public function add_appointment() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$doctor    = SDB_DB::get_doctor( $doctor_id );

		$patient = $this->read_patient_fields();
		if ( is_wp_error( $patient ) ) {
			wp_send_json_error( array( 'message' => $patient->get_error_message() ) );
		}
		$date  = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		$start = isset( $_POST['start'] ) ? sanitize_text_field( wp_unslash( $_POST['start'] ) ) : '';
		$force = ! empty( $_POST['force'] );

		$slot = SDB_Slots::find_slot_manager( $doctor_id, $date, $start );
		if ( ! $slot ) {
			wp_send_json_error( array( 'message' => 'این ساعت در برنامه‌ی پزشک نیست.' ) );
		}
		if ( ! $slot['available'] && ! $force ) {
			wp_send_json_error( array( 'message' => 'این ساعت قبلاً رزرو شده است.', 'busy' => true ) );
		}

		// اتصال به حساب کاربری بیمار (اگر با این موبایل ثبت‌نام کرده باشد).
		$user = get_user_by( 'login', $patient['phone'] );
		$uid  = $user ? (int) $user->ID : 0;

		global $wpdb;
		$fee  = sdb_doctor_booking_fee( $doctor );
		$code = sdb_generate_tracking_code();
		$ok   = $wpdb->insert(
			SDB_DB::table( 'appointments' ),
			array(
				'tracking_code'         => $code,
				'doctor_id'             => $doctor_id,
				'user_id'               => $uid,
				'patient_name'          => $patient['name'],
				'patient_phone'         => $patient['phone'],
				'patient_national_code' => $patient['ncode'],
				'appt_date'             => $date,
				'start_time'            => $slot['start'],
				'end_time'              => $slot['end'],
				'status'                => 'booked',
				'booking_fee'           => $fee,
				'payment_status'        => $fee > 0 ? 'unpaid' : 'paid',
				'payment_method'        => 'clinic',
				'created_at'            => current_time( 'mysql' ),
				'updated_at'            => current_time( 'mysql' ),
			)
		);
		if ( ! $ok ) {
			wp_send_json_error( array( 'message' => 'خطا در ثبت نوبت.' ) );
		}
		$id = (int) $wpdb->insert_id;
		do_action( 'sdb_appointment_created', $id );
		wp_send_json_success(
			array(
				'message' => 'نوبت با کد ' . $code . ' ثبت شد.',
				'id'      => $id,
			)
		);
	}

	/**
	 * ویرایش نوبت (تاریخ، ساعت، مشخصات بیمار، وضعیت).
	 */
	public function update_appointment() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$id        = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$appt      = SDB_DB::get_appointment( $id );
		if ( ! $appt || (int) $appt->doctor_id !== (int) $doctor_id ) {
			wp_send_json_error( array( 'message' => 'نوبت یافت نشد.' ) );
		}

		$patient = $this->read_patient_fields();
		if ( is_wp_error( $patient ) ) {
			wp_send_json_error( array( 'message' => $patient->get_error_message() ) );
		}
		$date   = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		$start  = isset( $_POST['start'] ) ? sanitize_text_field( wp_unslash( $_POST['start'] ) ) : '';
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		$force  = ! empty( $_POST['force'] );
		if ( ! in_array( $status, array_keys( sdb_statuses() ), true ) ) {
			$status = $appt->status;
		}

		$slot = SDB_Slots::find_slot_manager( $doctor_id, $date, $start, $id );
		if ( ! $slot ) {
			wp_send_json_error( array( 'message' => 'این ساعت در برنامه‌ی پزشک نیست.' ) );
		}
		if ( ! $slot['available'] && ! $force && 'cancelled' !== $status ) {
			wp_send_json_error( array( 'message' => 'ساعت مقصد قبلاً رزرو شده است.', 'busy' => true ) );
		}

		global $wpdb;
		$wpdb->update(
			SDB_DB::table( 'appointments' ),
			array(
				'patient_name'          => $patient['name'],
				'patient_phone'         => $patient['phone'],
				'patient_national_code' => $patient['ncode'],
				'appt_date'             => $date,
				'start_time'            => $slot['start'],
				'end_time'              => $slot['end'],
				'status'                => $status,
				'updated_at'            => current_time( 'mysql' ),
			),
			array( 'id' => $id )
		);
		wp_send_json_success( array( 'message' => 'نوبت به‌روزرسانی شد.' ) );
	}

	/**
	 * حذف کامل نوبت.
	 */
	public function delete_appointment() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$id        = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$appt      = SDB_DB::get_appointment( $id );
		if ( ! $appt || (int) $appt->doctor_id !== (int) $doctor_id ) {
			wp_send_json_error( array( 'message' => 'نوبت یافت نشد.' ) );
		}
		global $wpdb;
		$wpdb->delete( SDB_DB::table( 'appointments' ), array( 'id' => $id ) );
		$wpdb->delete( SDB_DB::table( 'appt_services' ), array( 'appointment_id' => $id ) );
		wp_send_json_success( array( 'message' => 'نوبت حذف شد.' ) );
	}

	/**
	 * ثبت ویزیت: مبلغ ویزیت + خدمات، محاسبه‌ی خودکار و آماده‌سازی فاکتور.
	 */
	public function save_visit() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$id        = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$appt      = SDB_DB::get_appointment( $id );
		if ( ! $appt || (int) $appt->doctor_id !== (int) $doctor_id ) {
			wp_send_json_error( array( 'message' => 'نوبت یافت نشد.' ) );
		}

		$visit_fee = isset( $_POST['visit_fee'] ) ? max( 0, (int) sdb_en_num( wp_unslash( $_POST['visit_fee'] ) ) ) : 0;
		$pay_stat  = isset( $_POST['visit_payment_status'] ) && 'paid' === $_POST['visit_payment_status'] ? 'paid' : 'unpaid';
		$pay_meth  = isset( $_POST['visit_payment_method'] ) ? sanitize_text_field( wp_unslash( $_POST['visit_payment_method'] ) ) : '';

		// اقلام خدمات — مبالغ سمت سرور دوباره محاسبه می‌شوند.
		$raw_items = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : array();
		$items     = array();
		foreach ( $raw_items as $it ) {
			$title = isset( $it['title'] ) ? sanitize_text_field( $it['title'] ) : '';
			$qty   = isset( $it['qty'] ) ? max( 1, (int) sdb_en_num( $it['qty'] ) ) : 1;
			$price = isset( $it['price'] ) ? max( 0, (int) sdb_en_num( $it['price'] ) ) : 0;
			$sid   = isset( $it['service_id'] ) ? (int) $it['service_id'] : 0;
			if ( '' === $title ) {
				continue;
			}
			$items[] = array(
				'service_id' => $sid,
				'title'      => $title,
				'qty'        => $qty,
				'price'      => $price,
				'total'      => $qty * $price,
			);
		}

		$services_total = 0;
		foreach ( $items as $it ) {
			$services_total += $it['total'];
		}
		$grand = $visit_fee + $services_total;

		global $wpdb;
		$wpdb->query( 'START TRANSACTION' );
		$wpdb->delete( SDB_DB::table( 'appt_services' ), array( 'appointment_id' => $id ) );
		foreach ( $items as $it ) {
			$wpdb->insert( SDB_DB::table( 'appt_services' ), array_merge( array( 'appointment_id' => $id ), $it ) );
		}
		$wpdb->update(
			SDB_DB::table( 'appointments' ),
			array(
				'status'               => 'visited',
				'visit_fee'            => $visit_fee,
				'services_total'       => $services_total,
				'grand_total'          => $grand,
				'visit_payment_status' => $pay_stat,
				'visit_payment_method' => $pay_meth,
				'updated_at'           => current_time( 'mysql' ),
			),
			array( 'id' => $id )
		);
		$wpdb->query( 'COMMIT' );

		do_action( 'sdb_appointment_visited', $id );

		wp_send_json_success(
			array(
				'message'     => 'ویزیت ثبت شد. جمع فاکتور: ' . sdb_money( $grand ),
				'grand_html'  => sdb_money( $grand ),
				'invoice_url' => SDB_Print::url( 'invoice', $id ),
			)
		);
	}

	/**
	 * لیست خدمات پزشک.
	 */
	public function services() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		global $wpdb;
		$table = SDB_DB::table( 'services' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE doctor_id = %d ORDER BY sort_order ASC, id ASC", $doctor_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$items = array();
		foreach ( (array) $rows as $r ) {
			$items[] = array(
				'id'         => (int) $r->id,
				'title'      => $r->title,
				'price'      => (int) $r->price,
				'price_html' => sdb_money( $r->price ),
				'active'     => (int) $r->active,
			);
		}
		wp_send_json_success( array( 'items' => $items ) );
	}

	/**
	 * ذخیره خدمت (درج/ویرایش).
	 */
	public function save_service() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$id        = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$title     = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$price     = isset( $_POST['price'] ) ? max( 0, (int) sdb_en_num( wp_unslash( $_POST['price'] ) ) ) : 0;
		$active    = ! empty( $_POST['active'] ) ? 1 : 0;
		if ( '' === $title ) {
			wp_send_json_error( array( 'message' => 'عنوان خدمت را وارد کنید.' ) );
		}
		global $wpdb;
		$table = SDB_DB::table( 'services' );
		$data  = array(
			'doctor_id' => $doctor_id,
			'title'     => $title,
			'price'     => $price,
			'active'    => $active,
		);
		if ( $id ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d AND doctor_id = %d", $id, $doctor_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! $row ) {
				wp_send_json_error( array( 'message' => 'خدمت یافت نشد.' ) );
			}
			$wpdb->update( $table, $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( $table, $data );
			$id = (int) $wpdb->insert_id;
		}
		wp_send_json_success( array( 'message' => 'خدمت ذخیره شد.', 'id' => $id ) );
	}

	/**
	 * حذف خدمت.
	 */
	public function delete_service() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$id        = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		global $wpdb;
		$wpdb->delete( SDB_DB::table( 'services' ), array( 'id' => $id, 'doctor_id' => $doctor_id ) );
		wp_send_json_success( array( 'message' => 'خدمت حذف شد.' ) );
	}

	/**
	 * لیست برنامه‌ی هفتگی پزشک.
	 */
	public function schedules() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		global $wpdb;
		$table = SDB_DB::table( 'schedules' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE doctor_id = %d ORDER BY weekday ASC, start_time ASC", $doctor_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$items = array();
		foreach ( (array) $rows as $r ) {
			$items[] = array(
				'id'          => (int) $r->id,
				'weekday'     => (int) $r->weekday,
				'weekday_fa'  => SDB_Persian_Date::$weekdays[ (int) $r->weekday ],
				'start_time'  => substr( $r->start_time, 0, 5 ),
				'end_time'    => substr( $r->end_time, 0, 5 ),
				'fa_start'    => sdb_fa_time( $r->start_time ),
				'fa_end'      => sdb_fa_time( $r->end_time ),
				'slot_length' => (int) $r->slot_length,
				'active'      => (int) $r->active,
			);
		}
		wp_send_json_success( array( 'items' => $items ) );
	}

	/**
	 * ذخیره‌ی برنامه‌ی هفتگی.
	 */
	public function save_schedule() {
		$this->verify();
		$doctor_id   = $this->doctor_id();
		$id          = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$weekday     = isset( $_POST['weekday'] ) ? (int) $_POST['weekday'] : -1;
		$start       = isset( $_POST['start_time'] ) ? sanitize_text_field( wp_unslash( $_POST['start_time'] ) ) : '';
		$end         = isset( $_POST['end_time'] ) ? sanitize_text_field( wp_unslash( $_POST['end_time'] ) ) : '';
		$slot_length = isset( $_POST['slot_length'] ) ? max( 5, (int) sdb_en_num( wp_unslash( $_POST['slot_length'] ) ) ) : (int) sdb_setting( 'default_slot_length', 20 );
		$active      = ! empty( $_POST['active'] ) ? 1 : 0;

		if ( $weekday < 0 || $weekday > 6 ) {
			wp_send_json_error( array( 'message' => 'روز هفته معتبر نیست.' ) );
		}
		if ( ! preg_match( '/^\d{2}:\d{2}$/', $start ) || ! preg_match( '/^\d{2}:\d{2}$/', $end ) || $start >= $end ) {
			wp_send_json_error( array( 'message' => 'بازه‌ی ساعت معتبر نیست.' ) );
		}
		global $wpdb;
		$table = SDB_DB::table( 'schedules' );
		$data  = array(
			'doctor_id'   => $doctor_id,
			'weekday'     => $weekday,
			'start_time'  => $start . ':00',
			'end_time'    => $end . ':00',
			'slot_length' => $slot_length,
			'active'      => $active,
		);
		if ( $id ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d AND doctor_id = %d", $id, $doctor_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! $row ) {
				wp_send_json_error( array( 'message' => 'برنامه یافت نشد.' ) );
			}
			$wpdb->update( $table, $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( $table, $data );
			$id = (int) $wpdb->insert_id;
		}
		wp_send_json_success( array( 'message' => 'برنامه ذخیره شد.', 'id' => $id ) );
	}

	/**
	 * حذف برنامه‌ی هفتگی.
	 */
	public function delete_schedule() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$id        = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		global $wpdb;
		$wpdb->delete( SDB_DB::table( 'schedules' ), array( 'id' => $id, 'doctor_id' => $doctor_id ) );
		wp_send_json_success( array( 'message' => 'برنامه حذف شد.' ) );
	}

	/**
	 * لیست اطلاعیه‌های پزشک.
	 */
	public function announcements() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		global $wpdb;
		$table = SDB_DB::table( 'announcements' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE doctor_id = %d ORDER BY id DESC LIMIT 100", $doctor_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$items = array();
		foreach ( (array) $rows as $r ) {
			$items[] = array(
				'id'      => (int) $r->id,
				'message' => $r->message,
				'active'  => (int) $r->active,
				'fa_date' => sdb_fa_date( wp_date( 'Y-m-d', strtotime( $r->created_at ) ), true ),
			);
		}
		wp_send_json_success( array( 'items' => $items ) );
	}

	/**
	 * ذخیره‌ی اطلاعیه.
	 */
	public function save_announcement() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$id        = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$message   = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$active    = ! empty( $_POST['active'] ) ? 1 : 0;
		if ( '' === $message ) {
			wp_send_json_error( array( 'message' => 'متن اطلاعیه را بنویسید.' ) );
		}
		global $wpdb;
		$table = SDB_DB::table( 'announcements' );
		$data  = array(
			'doctor_id' => $doctor_id,
			'message'   => $message,
			'active'    => $active,
		);
		if ( $id ) {
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$table} WHERE id = %d AND doctor_id = %d", $id, $doctor_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! $row ) {
				wp_send_json_error( array( 'message' => 'اطلاعیه یافت نشد.' ) );
			}
			$wpdb->update( $table, $data, array( 'id' => $id ) );
		} else {
			$wpdb->insert( $table, $data );
			$id = (int) $wpdb->insert_id;
		}
		wp_send_json_success( array( 'message' => 'اطلاعیه ذخیره شد.', 'id' => $id ) );
	}

	/**
	 * حذف اطلاعیه.
	 */
	public function delete_announcement() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$id        = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		global $wpdb;
		$wpdb->delete( SDB_DB::table( 'announcements' ), array( 'id' => $id, 'doctor_id' => $doctor_id ) );
		wp_send_json_success( array( 'message' => 'اطلاعیه حذف شد.' ) );
	}

	/**
	 * لیست روزهای مسدود پزشک.
	 */
	public function blocked() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		global $wpdb;
		$table = SDB_DB::table( 'blocked_days' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE doctor_id = %d AND day >= %s ORDER BY day ASC", $doctor_id, sdb_today() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$items = array();
		foreach ( (array) $rows as $r ) {
			$items[] = array(
				'id'      => (int) $r->id,
				'day'     => $r->day,
				'fa_date' => sdb_fa_date( $r->day, true ),
				'reason'  => $r->reason,
			);
		}
		wp_send_json_success( array( 'items' => $items ) );
	}

	/**
	 * افزودن روز مسدود (مثلاً «دکتر در مأموریت است»).
	 */
	public function add_blocked() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$day       = isset( $_POST['day'] ) ? sanitize_text_field( wp_unslash( $_POST['day'] ) ) : '';
		$reason    = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ) {
			wp_send_json_error( array( 'message' => 'تاریخ معتبر نیست.' ) );
		}
		if ( $day < sdb_today() ) {
			wp_send_json_error( array( 'message' => 'تاریخ باید امروز یا بعد از آن باشد.' ) );
		}
		global $wpdb;
		$wpdb->replace(
			SDB_DB::table( 'blocked_days' ),
			array(
				'doctor_id' => $doctor_id,
				'day'       => $day,
				'reason'    => $reason,
			)
		);
		wp_send_json_success( array( 'message' => 'روز مسدود ذخیره شد.' ) );
	}

	/**
	 * حذف روز مسدود.
	 */
	public function delete_blocked() {
		$this->verify();
		$doctor_id = $this->doctor_id();
		$id        = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		global $wpdb;
		$wpdb->delete( SDB_DB::table( 'blocked_days' ), array( 'id' => $id, 'doctor_id' => $doctor_id ) );
		wp_send_json_success( array( 'message' => 'روز مسدود حذف شد.' ) );
	}

	/**
	 * جستجوی بیمار بر اساس موبایل (تکمیل خودکار مشخصات در پنل منشی).
	 */
	public function lookup_patient() {
		$this->verify();
		$this->doctor_id();
		$phone = isset( $_GET['phone'] ) ? SDB_Auth::normalize_phone( wp_unslash( $_GET['phone'] ) ) : false;
		if ( ! $phone ) {
			wp_send_json_error( array( 'message' => 'شماره معتبر نیست.' ) );
		}
		$user = get_user_by( 'login', $phone );
		if ( ! $user ) {
			global $wpdb;
			$table = SDB_DB::table( 'appointments' );
			$row   = $wpdb->get_row( $wpdb->prepare( "SELECT patient_name, patient_national_code FROM {$table} WHERE patient_phone = %s ORDER BY id DESC", $phone ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $row ) {
				wp_send_json_success(
					array(
						'name'  => $row->patient_name,
						'ncode' => $row->patient_national_code,
					)
				);
			}
			wp_send_json_error( array( 'message' => 'بیماری با این شماره پیدا نشد.' ) );
		}
		wp_send_json_success(
			array(
				'name'  => $user->display_name,
				'ncode' => get_user_meta( $user->ID, 'sdb_national_code', true ),
			)
		);
	}
}
