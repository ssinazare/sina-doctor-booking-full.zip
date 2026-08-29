<?php
/**
 * لایه‌ی پایگاه‌داده: ساخت جدول‌ها و CRUD پایه.
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مدیریت جدول‌های افزونه.
 */
class SDB_DB {

	/**
	 * نام کامل جدول با پیشوند وردپرس.
	 *
	 * @param string $name نام منطقی جدول.
	 * @return string
	 */
	public static function table( $name ) {
		global $wpdb;
		$map = array(
			'doctors'         => 'sdb_doctors',
			'schedules'       => 'sdb_schedules',
			'blocked_days'    => 'sdb_blocked_days',
			'appointments'    => 'sdb_appointments',
			'services'        => 'sdb_services',
			'appt_services'   => 'sdb_appointment_services',
			'announcements'   => 'sdb_announcements',
		);
		return $wpdb->prefix . ( isset( $map[ $name ] ) ? $map[ $name ] : $name );
	}

	/**
	 * نصب / ارتقای جدول‌ها.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset_collate = $wpdb->get_charset_collate();

		$doctors         = self::table( 'doctors' );
		$schedules       = self::table( 'schedules' );
		$blocked         = self::table( 'blocked_days' );
		$appointments    = self::table( 'appointments' );
		$services        = self::table( 'services' );
		$appt_services   = self::table( 'appt_services' );
		$announcements   = self::table( 'announcements' );

		$sql = array();

		// پزشکان.
		$sql[] = "CREATE TABLE {$doctors} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL,
			specialty varchar(190) NOT NULL DEFAULT '',
			phone varchar(40) NOT NULL DEFAULT '',
			bio text NULL,
			photo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			visit_price bigint(20) unsigned NOT NULL DEFAULT 0,
			booking_fee bigint(20) NULL DEFAULT NULL,
			active tinyint(1) NOT NULL DEFAULT 1,
			sort_order int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY active (active)
		) {$charset_collate};";

		// برنامه‌ی هفتگی نوبت‌دهی هر پزشک.
		$sql[] = "CREATE TABLE {$schedules} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			doctor_id bigint(20) unsigned NOT NULL,
			weekday tinyint(1) NOT NULL DEFAULT 0,
			start_time time NOT NULL,
			end_time time NOT NULL,
			slot_length int(11) NOT NULL DEFAULT 20,
			active tinyint(1) NOT NULL DEFAULT 1,
			PRIMARY KEY  (id),
			KEY doctor_day (doctor_id, weekday)
		) {$charset_collate};";

		// روزهای تعطیل / ممنوع برای هر پزشک (همراه با دلیل — همان اطلاعیه).
		$sql[] = "CREATE TABLE {$blocked} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			doctor_id bigint(20) unsigned NOT NULL,
			day date NOT NULL,
			reason varchar(255) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			UNIQUE KEY doctor_day (doctor_id, day)
		) {$charset_collate};";

		// نوبت‌ها.
		$sql[] = "CREATE TABLE {$appointments} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			tracking_code varchar(20) NOT NULL,
			doctor_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			patient_name varchar(190) NOT NULL DEFAULT '',
			patient_phone varchar(20) NOT NULL DEFAULT '',
			patient_national_code varchar(20) NOT NULL DEFAULT '',
			appt_date date NOT NULL,
			start_time time NOT NULL,
			end_time time NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'booked',
			booking_fee bigint(20) NOT NULL DEFAULT 0,
			payment_status varchar(20) NOT NULL DEFAULT 'unpaid',
			payment_method varchar(40) NOT NULL DEFAULT '',
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			visit_fee bigint(20) NOT NULL DEFAULT 0,
			services_total bigint(20) NOT NULL DEFAULT 0,
			grand_total bigint(20) NOT NULL DEFAULT 0,
			visit_payment_status varchar(20) NOT NULL DEFAULT 'unpaid',
			visit_payment_method varchar(40) NOT NULL DEFAULT '',
			note_id text NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY tracking_code (tracking_code),
			KEY doctor_date (doctor_id, appt_date, start_time),
			KEY user_id (user_id),
			KEY status (status)
		) {$charset_collate};";

		// خدمات هر پزشک با قیمت.
		$sql[] = "CREATE TABLE {$services} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			doctor_id bigint(20) unsigned NOT NULL,
			title varchar(190) NOT NULL DEFAULT '',
			price bigint(20) NOT NULL DEFAULT 0,
			active tinyint(1) NOT NULL DEFAULT 1,
			sort_order int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY doctor_id (doctor_id, active)
		) {$charset_collate};";

		// اقلام فاکتور هر نوبت (خدمات انجام‌شده هنگام ویزیت).
		$sql[] = "CREATE TABLE {$appt_services} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			appointment_id bigint(20) unsigned NOT NULL,
			service_id bigint(20) unsigned NOT NULL DEFAULT 0,
			title varchar(190) NOT NULL DEFAULT '',
			qty int(11) NOT NULL DEFAULT 1,
			price bigint(20) NOT NULL DEFAULT 0,
			total bigint(20) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY appointment_id (appointment_id)
		) {$charset_collate};";

		// اطلاعیه‌ها (سراسری یا مخصوص یک پزشک).
		$sql[] = "CREATE TABLE {$announcements} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			doctor_id bigint(20) unsigned NOT NULL DEFAULT 0,
			message text NOT NULL,
			active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY doctor_active (doctor_id, active)
		) {$charset_collate};";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}

		update_option( 'sdb_db_version', SDB_DB_VERSION );
	}

	/**
	 * بررسی نسخه دیتابیس و ارتقا در صورت نیاز.
	 */
	public static function maybe_upgrade() {
		if ( (int) get_option( 'sdb_db_version', 0 ) !== SDB_DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * دریافت یک پزشک.
	 *
	 * @param int $id شناسه.
	 * @return object|null
	 */
	public static function get_doctor( $id ) {
		global $wpdb;
		$table = self::table( 'doctors' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * لیست پزشکان.
	 *
	 * @param bool $only_active فقط فعال‌ها.
	 * @return array
	 */
	public static function get_doctors( $only_active = false ) {
		global $wpdb;
		$table = self::table( 'doctors' );
		$where = $only_active ? 'WHERE active = 1' : '';
		return $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY sort_order ASC, id ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * ذخیره (درج/ویرایش) پزشک.
	 *
	 * @param array $data داده‌ها.
	 * @param int   $id   شناسه (۰ = درج).
	 * @return int|false
	 */
	public static function save_doctor( $data, $id = 0 ) {
		global $wpdb;
		$table   = self::table( 'doctors' );
		$formats = array( '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d' );
		$row     = array(
			'name'         => isset( $data['name'] ) ? $data['name'] : '',
			'specialty'    => isset( $data['specialty'] ) ? $data['specialty'] : '',
			'phone'        => isset( $data['phone'] ) ? $data['phone'] : '',
			'bio'          => isset( $data['bio'] ) ? $data['bio'] : '',
			'photo_id'     => isset( $data['photo_id'] ) ? (int) $data['photo_id'] : 0,
			'visit_price'  => isset( $data['visit_price'] ) ? (int) $data['visit_price'] : 0,
			'booking_fee'  => ( isset( $data['booking_fee'] ) && '' !== $data['booking_fee'] ) ? (int) $data['booking_fee'] : null,
			'active'       => isset( $data['active'] ) ? (int) $data['active'] : 1,
			'sort_order'   => isset( $data['sort_order'] ) ? (int) $data['sort_order'] : 0,
		);
		$id = (int) $id;
		if ( $id > 0 ) {
			$updated = $wpdb->update( $table, $row, array( 'id' => $id ), $formats, array( '%d' ) );
			return false === $updated ? false : $id;
		}
		$inserted = $wpdb->insert( $table, $row, $formats );
		return $inserted ? (int) $wpdb->insert_id : false;
	}

	/**
	 * حذف پزشک (در صورت نداشتن نوبت ثبت‌شده).
	 *
	 * @param int $id شناسه.
	 * @return true|string
	 */
	public static function delete_doctor( $id ) {
		global $wpdb;
		$id           = (int) $id;
		$appointments = self::table( 'appointments' );
		$count        = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$appointments} WHERE doctor_id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $count > 0 ) {
			return 'این پزشک دارای نوبت ثبت‌شده است و قابل حذف نیست. می‌توانید آن را غیرفعال کنید.';
		}
		$wpdb->delete( self::table( 'doctors' ), array( 'id' => $id ), array( '%d' ) );
		$wpdb->delete( self::table( 'schedules' ), array( 'doctor_id' => $id ), array( '%d' ) );
		$wpdb->delete( self::table( 'services' ), array( 'doctor_id' => $id ), array( '%d' ) );
		$wpdb->delete( self::table( 'blocked_days' ), array( 'doctor_id' => $id ), array( '%d' ) );
		$wpdb->delete( self::table( 'announcements' ), array( 'doctor_id' => $id ), array( '%d' ) );
		return true;
	}

	/**
	 * دریافت نوبت با شناسه.
	 *
	 * @param int $id شناسه.
	 * @return object|null
	 */
	public static function get_appointment( $id ) {
		global $wpdb;
		$table = self::table( 'appointments' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * دریافت نوبت با کد رهگیری.
	 *
	 * @param string $code کد رهگیری.
	 * @return object|null
	 */
	public static function get_appointment_by_tracking( $code ) {
		global $wpdb;
		$table = self::table( 'appointments' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE tracking_code = %s", $code ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * اقلام فاکتور یک نوبت.
	 *
	 * @param int $appointment_id شناسه نوبت.
	 * @return array
	 */
	public static function get_appointment_items( $appointment_id ) {
		global $wpdb;
		$table = self::table( 'appt_services' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE appointment_id = %d ORDER BY id ASC", (int) $appointment_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
