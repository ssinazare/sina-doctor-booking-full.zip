<?php
/**
 * مدل نوبت‌دهی: جدول، تولید کد رهگیری، در دسترس‌بودن ساعت‌ها.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NY_Appointment
 */
class NY_Appointment {

	/**
	 * راه‌اندازی هوک‌ها.
	 */
	public static function init() {
		add_action( 'admin_post_ny_book', array( __CLASS__, 'handle_book' ) );
		add_action( 'admin_post_ny_register', array( __CLASS__, 'handle_register' ) );
		add_action( 'admin_post_ny_login', array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_post_ny_cancel', array( __CLASS__, 'handle_cancel' ) );
		add_action( 'wp_ajax_ny_get_slots', array( __CLASS__, 'ajax_get_slots' ) );
		add_action( 'wp_ajax_nopriv_ny_get_slots', array( __CLASS__, 'ajax_get_slots' ) );
	}

	/**
	 * نام جدول.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ny_appointments';
	}

	/**
	 * تولید کد رهگیری یکتا (۱۰ رقم).
	 *
	 * @return string
	 */
	public static function generate_code() {
		global $wpdb;
		$table = self::table();
		for ( $i = 0; $i < 10; $i++ ) {
			// کد ۱۰ رقمی. به‌جای wp_rand(1000000000, 9999999999) از دو بخش استفاده
			// می‌کنیم تا روی PHP 32 بیتی (که عدد صحیح ۳۲ بیتی دارد) خطای
			// «float given» ندهد و همیشه ۱۰ رقم بماند.
			$code = (string) wp_rand( 100000000, 999999999 ) . (string) wp_rand( 0, 9 );
			$hit  = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE tracking_code = %s LIMIT 1", $code ) );
			if ( ! $hit ) {
				return $code;
			}
		}
		return $code;
	}

	/**
	 * ساخت نوبت جدید.
	 *
	 * @param array $d داده‌ها: doctor_id, patient_id, patient_name, patient_phone, appointment_date, appointment_time, status, deposit_amount, paid, woocommerce_order_id, notes.
	 * @return int|WP_Error شناسه نوبت.
	 */
	public static function create( $d ) {
		global $wpdb;

		$now = current_time( 'mysql' );
		$wpdb->insert(
			self::table(),
			array(
				'tracking_code'      => self::generate_code(),
				'doctor_id'          => (int) $d['doctor_id'],
				'patient_id'         => isset( $d['patient_id'] ) ? (int) $d['patient_id'] : 0,
				'patient_name'       => isset( $d['patient_name'] ) ? sanitize_text_field( $d['patient_name'] ) : '',
				'patient_phone'      => isset( $d['patient_phone'] ) ? sanitize_text_field( $d['patient_phone'] ) : '',
				'appointment_date'   => $d['appointment_date'],
				'appointment_time'   => $d['appointment_time'],
				'status'             => isset( $d['status'] ) ? $d['status'] : 'pending',
				'deposit_amount'     => isset( $d['deposit_amount'] ) ? (int) $d['deposit_amount'] : 0,
				'paid'               => ! empty( $d['paid'] ) ? 1 : 0,
				'woocommerce_order_id' => isset( $d['woocommerce_order_id'] ) ? (int) $d['woocommerce_order_id'] : 0,
				'notes'              => isset( $d['notes'] ) ? sanitize_textarea_field( $d['notes'] ) : '',
				'created_at'         => $now,
				'updated_at'         => $now,
			),
			array( '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s', '%s' )
		);

		if ( ! $wpdb->insert_id ) {
			return new WP_Error( 'ny_insert_failed', __( 'خطا در ثبت نوبت در پایگاه داده.', 'nobat-yar' ) );
		}
		return (int) $wpdb->insert_id;
	}

	/**
	 * دریافت نوبت.
	 *
	 * @param int $id شناسه.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::table() . " WHERE id = %d", (int) $id ) );
	}

	/**
	 * دریافت نوبت با کد رهگیری.
	 *
	 * @param string $code کد.
	 * @return object|null
	 */
	public static function get_by_code( $code ) {
		global $wpdb;
		$code = preg_replace( '/[^0-9A-Za-z]/', '', (string) $code );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::table() . " WHERE tracking_code = %s LIMIT 1", $code ) );
	}

	/**
	 * دریافت نوبت‌ها با شماره تلفن.
	 *
	 * @param string $phone تلفن.
	 * @return array
	 */
	public static function get_by_phone( $phone ) {
		global $wpdb;
		$phone = preg_replace( '/[^0-9+]/', '', (string) $phone );
		if ( strlen( $phone ) < 6 ) {
			return array();
		}
		return (array) $wpdb->get_results( $wpdb->prepare(
			"SELECT * FROM " . self::table() . " WHERE patient_phone LIKE %s ORDER BY appointment_date DESC, appointment_time DESC LIMIT 50",
			'%' . $wpdb->esc_like( $phone ) . '%'
		) );
	}

	/**
	 * به‌روزرسانی نوبت.
	 *
	 * @param int   $id شناسه.
	 * @param array $d   فیلدهای مجاز.
	 * @return bool
	 */
	public static function update( $id, $d ) {
		global $wpdb;

		$fields   = array();
		$formats  = array();
		$allowed  = array(
			'tracking_code'      => '%s',
			'doctor_id'          => '%d',
			'patient_id'         => '%d',
			'patient_name'       => '%s',
			'patient_phone'      => '%s',
			'appointment_date'   => '%s',
			'appointment_time'   => '%s',
			'status'             => '%s',
			'deposit_amount'     => '%d',
			'paid'               => '%d',
			'woocommerce_order_id' => '%d',
			'services'           => '%s',
			'total_amount'       => '%d',
			'notes'              => '%s',
		);
		foreach ( $allowed as $col => $fmt ) {
			if ( array_key_exists( $col, $d ) ) {
				$fields[ $col ] = $d[ $col ];
				$formats[]      = $fmt;
			}
		}
		if ( ! $fields ) {
			return false;
		}
		$fields['updated_at'] = current_time( 'mysql' );
		$formats[]            = '%s';

		return false !== $wpdb->update( self::table(), $fields, array( 'id' => (int) $id ), $formats, array( '%d' ) );
	}

	/**
	 * تغییر وضعیت.
	 *
	 * @param int    $id     شناسه.
	 * @param string $status وضعیت.
	 * @return bool
	 */
	public static function set_status( $id, $status ) {
		return self::update( $id, array( 'status' => $status ) );
	}

	/**
	 * علامت‌گذاری پرداخت موفق.
	 *
	 * @param int $apt_id  شناسه نوبت.
	 * @param int $order_id شناسه سفارش.
	 */
	public static function mark_paid( $apt_id, $order_id = 0 ) {
		$apt = self::get( $apt_id );
		if ( ! $apt ) {
			return;
		}
		$d = array( 'paid' => 1 );
		if ( $order_id ) {
			$d['woocommerce_order_id'] = (int) $order_id;
		}
		if ( 'pending' === $apt->status ) {
			$d['status'] = 'confirmed';
		}
		self::update( $apt_id, $d );
	}

	/**
	 * ارسال ایمیل اطلاع‌رسانی به بیمار.
	 *
	 * @param int    $apt_id  شناسه نوبت.
	 * @param string $context booked|confirmed.
	 */
	public static function notify_email( $apt_id, $context = 'booked' ) {
		$s = NY_U::settings();
		if ( empty( $s['email_notify'] ) ) {
			return;
		}
		$apt = self::get( $apt_id );
		if ( ! $apt || ! $apt->patient_id ) {
			return;
		}
		$user = get_user_by( 'id', (int) $apt->patient_id );
		if ( ! $user || empty( $user->user_email ) ) {
			return;
		}

		$when    = NY_U::fa_date( $apt->appointment_date, true ) . ' - ' . NY_U::fa_time( $apt->appointment_time );
		$doctor  = get_the_title( (int) $apt->doctor_id );
		$clinic  = $s['receipt_header'];
		$print   = ny_print_url( 'appointment', (int) $apt->id );

		if ( 'confirmed' === $context ) {
			$subject = sprintf(
				/* translators: %s: کد رهگیری */
				__( 'نوبت شما تأیید شد — کد رهگیری: %s', 'nobat-yar' ),
				$apt->tracking_code
			);
			$lead    = __( 'پرداخت شما انجام شد و نوبت‌تان تأیید شد.', 'nobat-yar' );
		} else {
			$subject = sprintf(
				/* translators: %s: کد رهگیری */
				__( 'ثبت نوبت شما — کد رهگیری: %s', 'nobat-yar' ),
				$apt->tracking_code
			);
			$lead    = __( 'نوبت شما با موفقیت ثبت شد.', 'nobat-yar' );
		}

		$body  = $clinic . PHP_EOL . PHP_EOL;
		$body .= $apt->patient_name . ' ' . __( 'عزیز،', 'nobat-yar' ) . PHP_EOL;
		$body .= sprintf(
			/* translators: %s: نام پزشک */
			__( 'به مطب %s نوبت گرفته‌اید.', 'nobat-yar' ),
			$doctor
		) . PHP_EOL . PHP_EOL;
		$body .= $lead . PHP_EOL . PHP_EOL;
		$body .= __( 'جزئیات نوبت:', 'nobat-yar' ) . PHP_EOL;
		$body .= sprintf( __( '- زمان: %s', 'nobat-yar' ), $when ) . PHP_EOL;
		$body .= sprintf( __( '- کد رهگیری: %s', 'nobat-yar' ), $apt->tracking_code ) . PHP_EOL . PHP_EOL;
		$body .= __( 'کارت نوبت را می‌توانید از آدرس زیر چاپ کنید:', 'nobat-yar' ) . PHP_EOL;
		$body .= $print . PHP_EOL . PHP_EOL;
		$body .= $s['payment_note'] . PHP_EOL;
		$body .= $s['receipt_footer'];

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		wp_mail( $user->user_email, $subject, $body, $headers );
	}

	/**
	 * شمارش نوبت‌ها بر اساس وضعیت.
	 *
	 * @return array
	 */
	public static function counts() {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( "SELECT status, COUNT(*) AS c FROM {$table} GROUP BY status" );
		$out   = array(
			'pending'   => 0,
			'confirmed' => 0,
			'completed' => 0,
			'cancelled' => 0,
		);
		foreach ( (array) $rows as $r ) {
			$out[ $r->status ] = (int) $r->c;
		}
		return $out;
	}

	/**
	 * فیلترهای مجاز query.
	 *
	 * @param array $f فیلترها.
	 * @return array
	 */
	private static function prepare_query( $f ) {
		global $wpdb;

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $f['doctor_id'] ) ) {
			$where[]  = 'doctor_id = %d';
			$params[] = (int) $f['doctor_id'];
		}
		if ( ! empty( $f['doctor_ids'] ) ) {
			$ids      = array_map( 'intval', (array) $f['doctor_ids'] );
			$where[]  = 'doctor_id IN (' . implode( ',', $ids ) . ')';
		}
		if ( ! empty( $f['status'] ) && 'all' !== $f['status'] ) {
			$where[]  = 'status = %s';
			$params[] = $f['status'];
		}
		if ( ! empty( $f['patient_id'] ) ) {
			$where[]  = 'patient_id = %d';
			$params[] = (int) $f['patient_id'];
		}
		if ( ! empty( $f['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['date'] ) ) {
			$where[]  = 'appointment_date = %s';
			$params[] = $f['date'];
		}
		if ( ! empty( $f['date_from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['date_from'] ) ) {
			$where[]  = 'appointment_date >= %s';
			$params[] = $f['date_from'];
		}
		if ( ! empty( $f['date_to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f['date_to'] ) ) {
			$where[]  = 'appointment_date <= %s';
			$params[] = $f['date_to'];
		}
		if ( ! empty( $f['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( sanitize_text_field( $f['search'] ) ) . '%';
			$where[]  = '(patient_name LIKE %s OR patient_phone LIKE %s OR tracking_code LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		if ( ! empty( $f['exclude_cancelled'] ) ) {
			$where[] = "status != 'cancelled'";
		}

		return array(
			'where'  => implode( ' AND ', $where ),
			'params' => $params,
		);
	}

	/**
	 * لیست نوبت‌ها.
	 *
	 * @param array $f فیلترها + page/per_page.
	 * @return array
	 */
	public static function query( $f = array() ) {
		global $wpdb;

		$prepared = self::prepare_query( $f );
		$orderby  = ! empty( $f['orderby'] ) && 'asc' === $f['orderby'] ? 'ASC' : 'DESC';
		$limit    = isset( $f['per_page'] ) ? max( 1, (int) $f['per_page'] ) : 30;
		$offset   = ( max( 1, (int) ( isset( $f['page'] ) ? $f['page'] : 1 ) ) - 1 ) * $limit;

		$sql  = "SELECT * FROM " . self::table() . " WHERE {$prepared['where']} ORDER BY appointment_date {$orderby}, appointment_time {$orderby} LIMIT {$limit} OFFSET {$offset}";
		if ( $prepared['params'] ) {
			$sql = $wpdb->prepare( $sql, $prepared['params'] );
		}
		return (array) $wpdb->get_results( $sql );
	}

	/**
	 * تعداد نوبت‌ها با فیلتر.
	 *
	 * @param array $f فیلترها.
	 * @return int
	 */
	public static function count( $f = array() ) {
		global $wpdb;
		$prepared = self::prepare_query( $f );
		$sql      = "SELECT COUNT(*) FROM " . self::table() . " WHERE {$prepared['where']}";
		if ( $prepared['params'] ) {
			$sql = $wpdb->prepare( $sql, $prepared['params'] );
		}
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * آیا پزشک در این روز کار می‌کند؟
	 *
	 * @param int    $doctor_id شناسه.
	 * @param string $date      Y-m-d.
	 * @return bool
	 */
	public static function doctor_works_on( $doctor_id, $date ) {
		$days = NY_Doctor::working_days( $doctor_id );
		$w    = (int) date( 'w', strtotime( $date . ' 12:00:00' ) );
		return in_array( $w, $days, true );
	}

	/**
	 * همه‌ی ساعت‌های تولیدی یک روز برای پزشک.
	 *
	 * @param int    $doctor_id شناسه.
	 * @param string $date      Y-m-d.
	 * @return array H:i
	 */
	public static function all_slots( $doctor_id, $date ) {
		$sched = NY_Doctor::schedule( $doctor_id );
		$w     = (int) date( 'w', strtotime( $date . ' 12:00:00' ) );
		if ( ! in_array( $w, $sched['days'], true ) ) {
			return array();
		}
		return NY_U::slots_from_hours( $sched['hours'], $sched['duration'] );
	}

	/**
	 * ساعت‌های در دسترس (بدون نوبت و بدون اطلاعیه‌ی مسدودکننده).
	 *
	 * @param int    $doctor_id شناسه.
	 * @param string $date      Y-m-d.
	 * @return array
	 */
	public static function available_slots( $doctor_id, $date ) {
		$out = array();
		foreach ( self::all_slots( $doctor_id, $date ) as $time ) {
			if ( NY_U::is_past( $date, $time ) ) {
				continue;
			}
			if ( self::slot_taken( $doctor_id, $date, $time ) ) {
				continue;
			}
			if ( NY_U::slot_block( $doctor_id, $date, $time ) ) {
				continue;
			}
			$out[] = $time;
		}
		return $out;
	}

	/**
	 * آیا این ساعت (نوبت فعال) گرفته شده است؟
	 *
	 * @param int    $doctor_id شناسه.
	 * @param string $date      Y-m-d.
	 * @param string $time      H:i.
	 * @param int    $exclude_id نادیده‌گیری نوبت.
	 * @return bool
	 */
	public static function slot_taken( $doctor_id, $date, $time, $exclude_id = 0 ) {
		global $wpdb;
		$sql  = "SELECT id FROM " . self::table() . " WHERE doctor_id = %d AND appointment_date = %s AND appointment_time = %s AND status IN ('pending','confirmed')";
		$args = array( (int) $doctor_id, $date, $time );
		if ( $exclude_id ) {
			$sql   .= ' AND id != %d';
			$args[] = (int) $exclude_id;
		}
		$sql .= ' LIMIT 1';
		$hit  = $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
		return (bool) $hit;
	}

	/**
	 * آیا بیمار می‌تواند نوبتش را لغو کند؟
	 *
	 * @param object $apt نوبت.
	 * @return bool
	 */
	public static function patient_can_cancel( $apt ) {
		$s = NY_U::settings();
		if ( empty( $s['allow_patient_cancel'] ) ) {
			return false;
		}
		if ( ! in_array( $apt->status, array( 'pending', 'confirmed' ), true ) ) {
			return false;
		}
		$ts = strtotime( $apt->appointment_date . ' ' . $apt->appointment_time . ':00' );
		if ( $ts === false ) {
			return false;
		}
		return $ts > ( current_time( 'timestamp' ) + (int) $s['cancel_hours'] * HOUR_IN_SECONDS );
	}

	/**
	 * لیست روزهای کاری آینده برای یک پزشک.
	 *
	 * @param int $doctor_id شناسه.
	 * @param int $days_ahead تعداد روز.
	 * @return array آرایه از Y-m-d
	 */
	public static function upcoming_days( $doctor_id, $days_ahead = 0 ) {
		$days_ahead = $days_ahead ? (int) $days_ahead : (int) NY_U::settings()['days_ahead'];
		$days       = array();
		for ( $i = 0; $i < $days_ahead; $i++ ) {
			$date = date( 'Y-m-d', current_time( 'timestamp' ) + $i * DAY_IN_SECONDS );
			if ( self::doctor_works_on( $doctor_id, $date ) ) {
				$days[] = $date;
			}
		}
		return $days;
	}

	/* ---------------------------------------------------------------------
	 * فرم‌های عمومی (رزرو، ثبت‌نام، ورود، لغو)
	 * ------------------------------------------------------------------ */

	/**
	 * ارسال فرم رزرو (مراجعه‌کننده).
	 */
	public static function handle_book() {
		check_admin_referer( 'ny_book' );

		$back = ! empty( $_POST['ny_page_url'] ) ? esc_url_raw( wp_unslash( $_POST['ny_page_url'] ) ) : home_url( '/' );

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'info', __( 'برای رزرو نوبت ابتدا وارد حساب خود شوید یا ثبت‌نام کنید.', 'nobat-yar' ) ) );
			exit;
		}

		$user       = wp_get_current_user();
		$doctor_id  = isset( $_POST['doctor_id'] ) ? (int) $_POST['doctor_id'] : 0;
		$date       = isset( $_POST['appointment_date'] ) ? sanitize_text_field( wp_unslash( $_POST['appointment_date'] ) ) : '';
		$time       = isset( $_POST['appointment_time'] ) ? sanitize_text_field( wp_unslash( $_POST['appointment_time'] ) ) : '';
		$name       = isset( $_POST['patient_name'] ) ? sanitize_text_field( wp_unslash( $_POST['patient_name'] ) ) : '';
		$phone      = isset( $_POST['patient_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['patient_phone'] ) ) : '';
		$notes      = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		$settings = NY_U::settings();

		// اعتبارسنجی.
		if ( ! $doctor_id || ! get_post( $doctor_id ) || 'ny_doctor' !== get_post_type( $doctor_id ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'پزشک انتخابی معتبر نیست.', 'nobat-yar' ) ) );
			exit;
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || strtotime( $date . ' 12:00:00' ) === false ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'تاریخ انتخابی معتبر نیست.', 'nobat-yar' ) ) );
			exit;
		}
		if ( ! preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', $time ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'ساعت انتخابی معتبر نیست.', 'nobat-yar' ) ) );
			exit;
		}
		$time = sprintf( '%02d:%s', (int) substr( $time, 0, 2 ), substr( $time, 3, 2 ) );
		if ( $name === '' ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'نام و نام خانوادگی الزامی است.', 'nobat-yar' ) ) );
			exit;
		}
		$phone_digits = preg_replace( '/\D/', '', $phone );
		if ( strlen( $phone_digits ) < 10 ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'شماره تماس معتبر وارد کنید.', 'nobat-yar' ) ) );
			exit;
		}
		if ( $date < date( 'Y-m-d', current_time( 'timestamp' ) ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'نمی‌توان برای گذشته نوبت گرفت.', 'nobat-yar' ) ) );
			exit;
		}
		if ( ! self::doctor_works_on( $doctor_id, $date ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'این پزشک در روز انتخابی نوبت ندارد.', 'nobat-yar' ) ) );
			exit;
		}
		if ( ! in_array( $time, self::all_slots( $doctor_id, $date ), true ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'ساعت انتخابی در محدوده‌ی ساعات کاری نیست.', 'nobat-yar' ) ) );
			exit;
		}
		if ( self::slot_taken( $doctor_id, $date, $time ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'متأسفانه این ساعت گرفته شده است؛ ساعت دیگری انتخاب کنید.', 'nobat-yar' ) ) );
			exit;
		}
		if ( NY_U::slot_block( $doctor_id, $date, $time ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'برای این ساعت اطلاعیه‌ای ثبت شده و قابل رزرو نیست.', 'nobat-yar' ) ) );
			exit;
		}
		// برای نوبت‌های امروز، ساعت باید آینده باشد.
		if ( $date === date( 'Y-m-d', current_time( 'timestamp' ) ) ) {
			$slot_ts = strtotime( $date . ' ' . $time . ':00' );
			if ( $slot_ts < ( current_time( 'timestamp' ) + 60 * MINUTE_IN_SECONDS ) ) {
				wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'برای امروز باید حداقل ۱ ساعت تا نوبت باقی مانده باشد.', 'nobat-yar' ) ) );
				exit;
			}
		}

		$deposit = max( 0, (int) $settings['deposit'] );
		$use_woo = ny_woo_enabled() && $deposit > 0;

		$apt = self::create(
			array(
				'doctor_id'        => $doctor_id,
				'patient_id'       => (int) $user->ID,
				'patient_name'     => $name,
				'patient_phone'    => $phone,
				'appointment_date' => $date,
				'appointment_time' => $time,
				'status'           => $use_woo ? 'pending' : 'confirmed',
				'deposit_amount'   => $deposit,
				'paid'             => $use_woo ? 0 : 1,
				'notes'            => $notes,
			)
		);
		if ( is_wp_error( $apt ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', $apt->get_error_message() ) );
			exit;
		}

		if ( $use_woo ) {
			$order = NY_Woo::create_deposit_order( (int) $apt, (int) $user->ID );
			if ( is_wp_error( $order ) ) {
				// در صورت خطای سفارش، نوبت را لغو و پیام نشان بده.
				self::set_status( $apt, 'cancelled' );
				wp_safe_redirect( NY_U::url_with_msg( $back, 'error', $order->get_error_message() ) );
				exit;
			}
			wp_safe_redirect( NY_Woo::checkout_url( $order ) );
			exit;
		}

		self::notify_email( $apt, 'booked' );

		$url = add_query_arg(
			array(
				'ny_step' => 'success',
				'ny_code' => $apt,
			),
			$back
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * ثبت‌نام بیمار جدید.
	 */
	public static function handle_register() {
		check_admin_referer( 'ny_register' );

		$back = ! empty( $_POST['ny_page_url'] ) ? esc_url_raw( wp_unslash( $_POST['ny_page_url'] ) ) : home_url( '/' );

		$username   = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ) ) : '';
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$password   = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$password2  = isset( $_POST['password2'] ) ? (string) wp_unslash( $_POST['password2'] ) : '';
		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$phone      = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';

		if ( $username === '' || username_exists( $username ) ) {
			// نام کاربری خالی یا تکراری.
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'نام کاربری معتبر نیست یا قبلاً ثبت شده است.', 'nobat-yar' ) ) );
			exit;
		}
		if ( ! is_email( $email ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'آدرس ایمیل معتبر نیست.', 'nobat-yar' ) ) );
			exit;
		}
		if ( email_exists( $email ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'این ایمیل قبلاً ثبت شده است؛ از فرم ورود استفاده کنید.', 'nobat-yar' ) ) );
			exit;
		}
		if ( strlen( $password ) < 6 ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'رمز عبور باید حداقل ۶ کاراکتر باشد.', 'nobat-yar' ) ) );
			exit;
		}
		if ( $password !== $password2 ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'تکرار رمز عبور یکسان نیست.', 'nobat-yar' ) ) );
			exit;
		}

		$user_id = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => $password,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'role'         => 'ny_patient',
			)
		);
		if ( is_wp_error( $user_id ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', $user_id->get_error_message() ) );
			exit;
		}
		if ( $phone !== '' ) {
			update_user_meta( $user_id, 'ny_phone', $phone );
		}
		if ( $first_name !== '' ) {
			update_user_meta( $user_id, 'ny_name', trim( $first_name . ' ' . $last_name ) );
		}

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );

		$url = add_query_arg( 'ny_tab', 'book', $back );
		wp_safe_redirect( NY_U::url_with_msg( $url, 'ok', __( 'حساب شما ساخته شد. اکنون می‌توانید نوبت رزرو کنید.', 'nobat-yar' ) ) );
		exit;
	}

	/**
	 * ورود بیمار.
	 */
	public static function handle_login() {
		check_admin_referer( 'ny_login' );

		$back = ! empty( $_POST['ny_page_url'] ) ? esc_url_raw( wp_unslash( $_POST['ny_page_url'] ) ) : home_url( '/' );

		$username = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '';
		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';

		$user = wp_authenticate( $username, $password );
		if ( is_wp_error( $user ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'نام کاربری یا رمز عبور اشتباه است.', 'nobat-yar' ) ) );
			exit;
		}
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true );

		$url = add_query_arg( 'ny_tab', 'book', $back );
		wp_safe_redirect( NY_U::url_with_msg( $url, 'ok', __( 'با موفقیت وارد شدید.', 'nobat-yar' ) ) );
		exit;
	}

	/**
	 * لغو نوبت توسط بیمار.
	 */
	public static function handle_cancel() {
		check_admin_referer( 'ny_cancel' );

		$back = ! empty( $_POST['ny_page_url'] ) ? esc_url_raw( wp_unslash( $_POST['ny_page_url'] ) ) : home_url( '/' );
		$id   = isset( $_POST['apt_id'] ) ? (int) $_POST['apt_id'] : 0;

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( $back );
			exit;
		}
		$apt = self::get( $id );
		if ( ! $apt || (int) $apt->patient_id !== (int) get_current_user_id() ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'نوبت یافت نشد.', 'nobat-yar' ) ) );
			exit;
		}
		if ( ! self::patient_can_cancel( $apt ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'امکان لغو این نوبت نیست (زمان لغو گذشته یا وضعیت نوبت قابل لغو نیست).', 'nobat-yar' ) ) );
			exit;
		}
		self::set_status( $id, 'cancelled' );
		wp_safe_redirect( NY_U::url_with_msg( $back, 'ok', __( 'نوبت شما لغو شد.', 'nobat-yar' ) ) );
		exit;
	}

	/**
	 * Ajax: ساعت‌های در دسترس یک روز (برای فرم منشی/مدیر).
	 */
	public static function ajax_get_slots() {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'not logged in' ) );
		}
		$doctor_id = isset( $_POST['doctor_id'] ) ? (int) $_POST['doctor_id'] : 0;
		$date      = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		$exclude   = isset( $_POST['exclude_id'] ) ? (int) $_POST['exclude_id'] : 0;

		if ( ! $doctor_id || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			wp_send_json_error( array( 'message' => 'bad args' ) );
		}
		if ( ! current_user_can( 'ny_manage_all' ) && ! NY_Receptionist::can_manage_doctor( get_current_user_id(), $doctor_id ) ) {
			wp_send_json_error( array( 'message' => 'forbidden' ) );
		}

		$slots  = array();
		foreach ( self::all_slots( $doctor_id, $date ) as $time ) {
			$taken = self::slot_taken( $doctor_id, $date, $time, $exclude );
			$block = NY_U::slot_block( $doctor_id, $date, $time );
			$past  = NY_U::is_past( $date, $time );
			if ( $block ) {
				$note = ! empty( $block['title'] ) ? $block['title'] : __( 'غیرفعال با اطلاعیه', 'nobat-yar' );
			} elseif ( $taken ) {
				$note = __( 'پر شده', 'nobat-yar' );
			} elseif ( $past ) {
				$note = __( 'گذشته', 'nobat-yar' );
			} else {
				$note = '';
			}
			$slots[] = array(
				'time' => $time,
				'free' => ! $taken && ! $block && ! $past,
				'note' => $note,
			);
		}
		wp_send_json_success( array( 'slots' => $slots ) );
	}
}
