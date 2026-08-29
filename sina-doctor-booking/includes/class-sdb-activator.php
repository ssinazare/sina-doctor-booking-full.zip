<?php
/**
 * فعال‌سازی / غیرفعال‌سازی افزونه.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SDB_Activator
 */
class SDB_Activator {

	/**
	 * فعال‌سازی: ساخت جدول، نقش‌ها، گزینه‌های پیش‌فرض و صفحات.
	 */
	public static function activate() {
		self::create_table();
		self::create_roles();
		self::create_default_options();
		self::create_default_pages();
		flush_rewrite_rules();
	}

	/**
	 * غیرفعال‌سازی.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * ساخت جدول نوبت‌ها.
	 */
	public static function create_table() {
		global $wpdb;

		$table         = $wpdb->prefix . 'sdb_appointments';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			tracking_code varchar(16) NOT NULL,
			doctor_id bigint(20) unsigned NOT NULL,
			patient_id bigint(20) unsigned NOT NULL DEFAULT 0,
			patient_name varchar(190) NOT NULL DEFAULT '',
			patient_phone varchar(40) NOT NULL DEFAULT '',
			appointment_date date NOT NULL,
			appointment_time time NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			deposit_amount bigint(20) NOT NULL DEFAULT 0,
			paid tinyint(1) NOT NULL DEFAULT 0,
			woocommerce_order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			services longtext NULL,
			total_amount bigint(20) NOT NULL DEFAULT 0,
			notes text NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY tracking_code (tracking_code),
			KEY doctor_date (doctor_id, appointment_date),
			KEY patient (patient_id),
			KEY status (status)
		) {$charset_collate};";

		require_if_not_loaded( ABSPATH . 'wp-admin/includes/upgrade.php' );
		dbDelta( $sql );

		update_option( 'sdb_db_version', '1.0' );
	}

	/**
	 * ساخت نقش‌ها و قابلیت‌ها.
	 */
	public static function create_roles() {
		add_role(
			'sdb_receptionist',
			__( 'منشی', 'sdb' ),
			array( 'read' => true )
		);

		add_role(
			'sdb_patient',
			__( 'بیمار', 'sdb' ),
			array( 'read' => true )
		);

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( 'sdb_manage_all' );
		}

		$rec = get_role( 'sdb_receptionist' );
		if ( $rec ) {
			$rec->add_cap( 'sdb_manage_own_appointments' );
		}
	}

	/**
	 * گزینه‌های پیش‌فرض.
	 */
	public static function create_default_options() {
		if ( false === get_option( 'sdb_settings' ) ) {
			add_option( 'sdb_settings', sdb_default_settings() );
		}
		if ( false === get_option( 'sdb_announcements' ) ) {
			add_option( 'sdb_announcements', array() );
		}
	}

	/**
	 * ساخت صفحات پیش‌فرض (اگر وجود نداشتند).
	 */
	public static function create_default_pages() {
		$pages = array(
			'sdb_booking'          => array(
				'title'   => __( 'رزرو نوبت', 'sdb' ),
				'content' => '[sdb_booking]',
			),
			'sdb_track'            => array(
				'title'   => __( 'پیگیری نوبت', 'sdb' ),
				'content' => '[sdb_track]',
			),
			'sdb_my_appointments'  => array(
				'title'   => __( 'نوبت‌های من', 'sdb' ),
				'content' => '[sdb_my_appointments]',
			),
		);

		$saved = get_option( 'sdb_pages', array() );

		foreach ( $pages as $key => $page ) {
			if ( ! empty( $saved[ $key ] ) && get_post( $saved[ $key ] ) ) {
				continue;
			}
			$post_id = wp_insert_post(
				array(
					'post_title'   => $page['title'],
					'post_content' => $page['content'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
			if ( $post_id && ! is_wp_error( $post_id ) ) {
				$saved[ $key ] = $post_id;
			}
		}

		update_option( 'sdb_pages', $saved );
	}

	/**
	 * حذف صفحه‌های ساخته‌شده (وقتی uninstall می‌خواهد).
	 */
	public static function delete_pages() {
		$saved = (array) get_option( 'sdb_pages', array() );
		foreach ( $saved as $post_id ) {
			wp_delete_post( (int) $post_id, true );
		}
		delete_option( 'sdb_pages' );
	}
}

/**
 * تنظیمات پیش‌فرض افزونه.
 *
 * @return array
 */
function sdb_default_settings() {
	return array(
		'deposit'               => 5000,
		'currency'              => __( 'تومان', 'sdb' ),
		'days_ahead'            => 30,
		'duration'              => 30,
		'enable_woo'            => 1,
		'payment_note'          => __( 'پیش‌پرداخت نوبت هنگام مراجعه به مطب قابل پرداخت است.', 'sdb' ),
		'receipt_header'        => __( 'مطب تخصصی', 'sdb' ),
		'receipt_footer'        => __( 'از همراهی شما سپاسگزاریم.', 'sdb' ),
		'allow_patient_cancel'  => 1,
		'cancel_hours'          => 24,
	);
}
