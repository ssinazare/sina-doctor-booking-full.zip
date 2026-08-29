<?php
/**
 * توابع کمکی افزونه سینا (تنظیمات، اعداد فارسی، وضعیت‌ها، دسترسی‌ها، صفحات).
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مقادیر پیش‌فرض تنظیمات.
 *
 * @return array
 */
function sdb_default_settings() {
	return array(
		'clinic_name'           => 'مطب سینا',
		'clinic_phone'          => '',
		'clinic_address'        => '',
		'currency'              => 'تومان',
		'default_booking_fee'   => 5000,
		'booking_horizon_days'  => 14,
		'default_slot_length'   => 20,
		'pending_ttl'           => 30,
		'cancel_deadline_hours' => 24,
		'enable_online_payment' => 0,
		'enable_clinic_payment' => 1,
		'woo_product_id'        => 0,
		'paper_width'           => 80,
		'booking_terms'         => 'لطفاً ۱۵ دقیقه قبل از ساعت نوبت در مطب حضور داشته باشید.',
		'booking_page_id'       => 0,
		'patient_page_id'       => 0,
		'secretary_page_id'     => 0,
	);
}

/**
 * دریافت کل تنظیمات.
 *
 * @return array
 */
function sdb_get_settings() {
	$saved = get_option( 'sdb_settings', array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	return wp_parse_args( $saved, sdb_default_settings() );
}

/**
 * دریافت یک تنظیم.
 *
 * @param string $key     کلید.
 * @param mixed  $default پیش‌فرض.
 * @return mixed
 */
function sdb_setting( $key, $default = null ) {
	$s = sdb_get_settings();
	return isset( $s[ $key ] ) ? $s[ $key ] : $default;
}

/**
 * به‌روزرسانی تنظیمات.
 *
 * @param array $new مقادیر جدید.
 * @return array
 */
function sdb_update_settings( $new ) {
	$s = array_merge( sdb_get_settings(), (array) $new );
	update_option( 'sdb_settings', $s );
	return $s;
}

/**
 * تبدیل ارقام به فارسی.
 *
 * @param string|int|float $input ورودی.
 * @return string
 */
function sdb_fa_num( $input ) {
	$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	return str_replace( $en, $fa, (string) $input );
}

/**
 * تبدیل ارقام فارسی/عربی به انگلیسی (برای ورودی‌های کاربر).
 *
 * @param string $input ورودی.
 * @return string
 */
function sdb_en_num( $input ) {
	$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	$ar = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
	$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	return str_replace( array_merge( $fa, $ar ), array_merge( $en, $en ), (string) $input );
}

/**
 * نمایش مبلغ با جداکننده و واحد.
 *
 * @param int|float $amount مبلغ.
 * @return string
 */
function sdb_money( $amount ) {
	return sdb_fa_num( number_format( (float) $amount ) ) . ' ' . sdb_setting( 'currency', 'تومان' );
}

/**
 * تاریخ شمسی با اعداد فارسی. خروجی: «شنبه ۱۴ شهریور ۱۴۰۵»
 *
 * @param string $ymd       تاریخ میلادی Y-m-d.
 * @param bool   $with_year نمایش سال.
 * @return string
 */
function sdb_fa_date( $ymd, $with_year = true ) {
	return sdb_fa_num( SDB_Persian_Date::format( $ymd, $with_year ) );
}

/**
 * ساعت فارسی (H:i).
 *
 * @param string $time زمان H:i:s یا H:i.
 * @return string
 */
function sdb_fa_time( $time ) {
	return sdb_fa_num( substr( (string) $time, 0, 5 ) );
}

/**
 * تاریخ امروز (میلادی) بر اساس منطقه زمانی وردپرس.
 *
 * @return string
 */
function sdb_today() {
	return current_time( 'Y-m-d' );
}

/**
 * وضعیت‌های نوبت.
 *
 * @return array
 */
function sdb_statuses() {
	return array(
		'pending'   => 'در انتظار پرداخت',
		'booked'    => 'رزرو شده',
		'visited'   => 'ویزیت شده',
		'cancelled' => 'لغو شده',
	);
}

/**
 * برچسب فارسی وضعیت نوبت.
 *
 * @param string $status وضعیت.
 * @return string
 */
function sdb_status_label( $status ) {
	$all = sdb_statuses();
	return isset( $all[ $status ] ) ? $all[ $status ] : $status;
}

/**
 * وضعیت‌های پرداخت.
 *
 * @return array
 */
function sdb_payment_statuses() {
	return array(
		'unpaid'  => 'پرداخت نشده',
		'paid'    => 'پرداخت شده',
		'refund'  => 'مسترد شده',
	);
}

/**
 * برچسب فارسی وضعیت پرداخت.
 *
 * @param string $status وضعیت.
 * @return string
 */
function sdb_payment_label( $status ) {
	$all = sdb_payment_statuses();
	return isset( $all[ $status ] ) ? $all[ $status ] : $status;
}

/**
 * نام روزهای هفته برای فرم‌ها.
 *
 * @return array
 */
function sdb_weekdays() {
	return SDB_Persian_Date::$weekdays;
}

/**
 * شناسه پزشک متصل به کاربر (منشی/مدیر مطب).
 *
 * @param int|null $user_id شناسه کاربر.
 * @return int
 */
function sdb_get_user_doctor_id( $user_id = null ) {
	if ( null === $user_id ) {
		$user_id = get_current_user_id();
	}
	if ( ! $user_id ) {
		return 0;
	}
	return (int) get_user_meta( $user_id, 'sdb_doctor_id', true );
}

/**
 * آیا کاربر می‌تواند نوبت‌های این پزشک را مدیریت کند؟
 * (مدیر کل سایت همه‌ی پزشکان — منشی فقط پزشک خودش)
 *
 * @param int      $doctor_id شناسه پزشک.
 * @param int|null $user_id   شناسه کاربر.
 * @return bool
 */
function sdb_can_manage_doctor( $doctor_id, $user_id = null ) {
	if ( null === $user_id ) {
		$user_id = get_current_user_id();
	}
	if ( ! $user_id ) {
		return false;
	}
	if ( user_can( $user_id, 'manage_options' ) ) {
		return true;
	}
	$doctor_id = (int) $doctor_id;
	return $doctor_id > 0 && sdb_get_user_doctor_id( $user_id ) === $doctor_id;
}

/**
 * تولید کد رهگیری یکتا.
 *
 * @return string
 */
function sdb_generate_tracking_code() {
	global $wpdb;
	$table = SDB_DB::table( 'appointments' );
	do {
		$code   = 'S' . strtoupper( wp_generate_password( 7, false, false ) );
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE tracking_code = %s", $code ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	} while ( $exists );
	return $code;
}

/**
 * نشانی صفحه‌ی ذخیره‌شده در تنظیمات.
 *
 * @param string $key کلید (booking_page_id و ...).
 * @return string
 */
function sdb_page_url( $key ) {
	$id = (int) sdb_setting( $key );
	if ( $id && 'publish' === get_post_status( $id ) ) {
		return get_permalink( $id );
	}
	return '';
}

/**
 * ساخت خودکار صفحات لازم افزونه (رزرو، پنل بیمار، پنل منشی).
 *
 * @return array شناسه صفحات.
 */
function sdb_ensure_pages() {
	$settings = array();
	$pages    = array(
		'booking_page_id'   => array(
			'title'     => 'رزرو نوبت',
			'slug'      => 'booking',
			'shortcode' => '[sina_doctor_booking]',
		),
		'patient_page_id'   => array(
			'title'     => 'پنل بیمار',
			'slug'      => 'my-appointments',
			'shortcode' => '[sdb_patient_panel]',
		),
		'secretary_page_id' => array(
			'title'     => 'پنل منشی',
			'slug'      => 'secretary-panel',
			'shortcode' => '[sdb_secretary_panel]',
		),
	);
	foreach ( $pages as $key => $page ) {
		$id = (int) sdb_setting( $key );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			continue;
		}
		$existing = get_page_by_path( $page['slug'] );
		if ( $existing ) {
			$settings[ $key ] = $existing->ID;
			continue;
		}
		$new_id = wp_insert_post(
			array(
				'post_title'   => $page['title'],
				'post_name'    => $page['slug'],
				'post_content' => $page['shortcode'],
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);
		if ( $new_id && ! is_wp_error( $new_id ) ) {
			$settings[ $key ] = $new_id;
		}
	}
	if ( $settings ) {
		sdb_update_settings( $settings );
	}
	return $settings;
}

/**
 * لغو نوبت‌های «در انتظار پرداخت»ی که مهلتشان گذشته است.
 */
function sdb_expire_stale_pending() {
	global $wpdb;
	$ttl   = max( 5, (int) sdb_setting( 'pending_ttl', 30 ) );
	$limit = gmdate( 'Y-m-d H:i:s', time() - ( $ttl * 60 ) );
	$table = SDB_DB::table( 'appointments' );
	$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, order_id FROM {$table} WHERE status = 'pending' AND created_at < %s", $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	foreach ( (array) $rows as $row ) {
		// اگر سفارش ووکامرس در حال پرداخت/پرداخت‌شده باشد دست نمی‌زنیم.
		if ( $row->order_id && class_exists( 'WooCommerce' ) ) {
			$order = wc_get_order( $row->order_id );
			if ( $order && in_array( $order->get_status(), array( 'processing', 'completed', 'on-hold' ), true ) ) {
				continue;
			}
		}
		$wpdb->update( $table, array( 'status' => 'cancelled', 'notes' => 'لغو خودکار: مهلت پرداخت به پایان رسید.' ), array( 'id' => (int) $row->id ) );
	}
}

/**
 * هزینه رزرو نوبت یک پزشک (اختصاصی یا سراسری).
 *
 * @param object|array|null $doctor پزشک.
 * @return int
 */
function sdb_doctor_booking_fee( $doctor ) {
	$fee = null;
	if ( is_object( $doctor ) ) {
		$fee = $doctor->booking_fee;
	} elseif ( is_array( $doctor ) && isset( $doctor['booking_fee'] ) ) {
		$fee = $doctor['booking_fee'];
	}
	if ( null === $fee || '' === $fee ) {
		$fee = sdb_setting( 'default_booking_fee', 5000 );
	}
	return max( 0, (int) $fee );
}

/**
 * نشانی عکس پزشک (یا تصویر پیش‌فرض).
 *
 * @param object|null $doctor پزشک.
 * @param string      $size   سایز تصویر.
 * @return string
 */
function sdb_doctor_photo( $doctor, $size = 'medium' ) {
	if ( $doctor && ! empty( $doctor->photo_id ) ) {
		$url = wp_get_attachment_image_url( (int) $doctor->photo_id, $size );
		if ( $url ) {
			return $url;
		}
	}
	return SDB_URL . 'assets/img/doctor-placeholder.svg';
}
