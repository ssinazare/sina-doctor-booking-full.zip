<?php
/**
 * فعال‌سازی / غیرفعال‌سازی افزونه.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NY_Activator
 */
class NY_Activator {

	/**
	 * فعال‌سازی: ساخت جدول، نقش‌ها، گزینه‌های پیش‌فرض و صفحات.
	 */
	public static function activate() {
		if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
			ny_fatal_report( 'نوبت‌یار — خطای فعال‌سازی', 'نوبت‌یار برای کار کردن به PHP نسخه‌ی 7.4 یا بالاتر نیاز دارد؛ نسخه‌ی فعلی سرور/وینی‌لوکال شما: ' . PHP_VERSION . '. لطفاً PHP را به‌روزرسانی کنید.' );
		}

		try {
			self::create_table();
			self::create_roles();
			self::create_default_options();
			self::create_default_pages();
			flush_rewrite_rules();
		} catch ( \Throwable $e ) {
			ny_fatal_report( 'نوبت‌یار — خطای فعال‌سازی', 'خطا در مرحله‌ی فعال‌سازی: ' . $e->getMessage() . ' در فایل ' . basename( (string) $e->getFile() ) . ' خط ' . $e->getLine(), $e );
		}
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

		$table         = $wpdb->prefix . 'ny_appointments';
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

		update_option( 'ny_db_version', '1.0' );
	}

	/**
	 * ساخت نقش‌ها و قابلیت‌ها.
	 */
	public static function create_roles() {
		add_role(
			'ny_receptionist',
			__( 'منشی', 'nobat-yar' ),
			array( 'read' => true )
		);

		add_role(
			'ny_patient',
			__( 'بیمار', 'nobat-yar' ),
			array( 'read' => true )
		);

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( 'ny_manage_all' );
		}

		$rec = get_role( 'ny_receptionist' );
		if ( $rec ) {
			$rec->add_cap( 'ny_manage_own_appointments' );
		}
	}

	/**
	 * گزینه‌های پیش‌فرض.
	 */
	public static function create_default_options() {
		if ( false === get_option( 'ny_settings' ) ) {
			add_option( 'ny_settings', ny_default_settings() );
		}
		if ( false === get_option( 'ny_announcements' ) ) {
			add_option( 'ny_announcements', array() );
		}
	}

	/**
	 * ساخت صفحات پیش‌فرض (اگر وجود نداشتند).
	 */
	public static function create_default_pages() {
		$pages = array(
			'ny_booking'          => array(
				'title'   => __( 'رزرو نوبت', 'nobat-yar' ),
				'content' => '[ny_booking]',
			),
			'ny_track'            => array(
				'title'   => __( 'پیگیری نوبت', 'nobat-yar' ),
				'content' => '[ny_track]',
			),
			'ny_my_appointments'  => array(
				'title'   => __( 'نوبت‌های من', 'nobat-yar' ),
				'content' => '[ny_my_appointments]',
			),
		);

		$saved = get_option( 'ny_pages', array() );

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

		update_option( 'ny_pages', $saved );
	}

	/**
	 * حذف صفحه‌های ساخته‌شده (وقتی uninstall می‌خواهد).
	 */
	public static function delete_pages() {
		$saved = (array) get_option( 'ny_pages', array() );
		foreach ( $saved as $post_id ) {
			wp_delete_post( (int) $post_id, true );
		}
		delete_option( 'ny_pages' );
	}
}

/**
 * تنظیمات پیش‌فرض افزونه.
 *
 * @return array
 */
function ny_default_settings() {
	return array(
		'deposit'               => 5000,
		'currency'              => __( 'تومان', 'nobat-yar' ),
		'days_ahead'            => 30,
		'duration'              => 30,
		'enable_woo'            => 1,
		'payment_note'          => __( 'پیش‌پرداخت نوبت هنگام مراجعه به مطب قابل پرداخت است.', 'nobat-yar' ),
		'receipt_header'        => __( 'مطب تخصصی', 'nobat-yar' ),
		'receipt_footer'        => __( 'از همراهی شما سپاسگزاریم.', 'nobat-yar' ),
		'allow_patient_cancel'  => 1,
		'cancel_hours'          => 24,
		'email_notify'          => 1,
	);
}
