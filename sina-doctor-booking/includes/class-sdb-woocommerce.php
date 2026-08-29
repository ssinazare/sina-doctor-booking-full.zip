<?php
/**
 * اتصال به ووکامرس برای پرداخت آنلاین هزینه‌ی رزرو نوبت.
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس اتصال به ووکامرس.
 */
class SDB_WooCommerce {

	/**
	 * نمونه‌ی تکی.
	 *
	 * @var SDB_WooCommerce|null
	 */
	private static $instance = null;

	/**
	 * دریافت نمونه.
	 *
	 * @return SDB_WooCommerce
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * سازنده — هوک‌ها دیر ثبت می‌شوند تا ووکامرس حتماً بارگذاری شده باشد.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'boot' ), 30 );
	}

	/**
	 * ثبت هوک‌های ووکامرس (فقط اگر ووکامرس فعال باشد).
	 */
	public function boot() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		add_action( 'woocommerce_payment_complete', array( $this, 'mark_paid' ) );
		add_action( 'woocommerce_order_status_processing', array( $this, 'mark_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'mark_paid' ) );
		add_action( 'woocommerce_order_status_cancelled', array( $this, 'mark_cancelled' ) );
		add_action( 'woocommerce_thankyou', array( $this, 'thankyou' ) );
	}

	/**
	 * آیا پرداخت آنلاین آماده است؟
	 *
	 * @return bool
	 */
	public static function available() {
		return class_exists( 'WooCommerce' ) && (int) sdb_setting( 'enable_online_payment' );
	}

	/**
	 * ساخت سفارش ووکامرس برای پرداخت هزینه‌ی رزرو و بازگرداندن نشانی پرداخت.
	 *
	 * @param int $appointment_id شناسه نوبت.
	 * @return string|false
	 */
	public static function create_order_for_appointment( $appointment_id ) {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return false;
		}
		$appt = SDB_DB::get_appointment( $appointment_id );
		if ( ! $appt ) {
			return false;
		}

		// اگر سفارش قبلی هنوز قابل پرداخت است، همان را بده.
		if ( $appt->order_id ) {
			$old = wc_get_order( $appt->order_id );
			if ( $old && in_array( $old->get_status(), array( 'pending', 'failed', 'draft' ), true ) ) {
				return $old->get_checkout_payment_url();
			}
			if ( $old && in_array( $old->get_status(), array( 'processing', 'completed', 'on-hold' ), true ) ) {
				return false; // پرداخت شده است.
			}
		}

		try {
			$order = wc_create_order( array( 'customer_id' => (int) $appt->user_id ) );
			if ( is_wp_error( $order ) ) {
				return false;
			}

			$item = new WC_Order_Item_Fee();
			/* translators: %s: tracking code */
			$item->set_name( sprintf( 'هزینه رزرو نوبت (کد %s)', $appt->tracking_code ) );
			$item->set_amount( (float) $appt->booking_fee );
			$item->set_total( (float) $appt->booking_fee );
			$order->add_item( $item );

			$order->set_billing_first_name( $appt->patient_name );
			$order->set_billing_phone( $appt->patient_phone );
			$user = get_user_by( 'id', (int) $appt->user_id );
			if ( $user && $user->user_email ) {
				$order->set_billing_email( $user->user_email );
			}

			$order->update_meta_data( '_sdb_appointment_id', (int) $appt->id );
			$order->calculate_totals();
			$order->save();

			global $wpdb;
			$wpdb->update(
				SDB_DB::table( 'appointments' ),
				array(
					'order_id'       => $order->get_id(),
					'payment_method' => 'woocommerce',
					'updated_at'     => current_time( 'mysql' ),
				),
				array( 'id' => (int) $appt->id )
			);

			return $order->get_checkout_payment_url();
		} catch ( Exception $e ) {
			return false;
		}
	}

	/**
	 * یافتن نوبت بر اساس شناسه سفارش.
	 *
	 * @param int $order_id شناسه سفارش.
	 * @return object|null
	 */
	private static function find_by_order( $order_id ) {
		global $wpdb;
		$table = SDB_DB::table( 'appointments' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE order_id = %d", (int) $order_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * علامت‌گذاری نوبت پس از پرداخت موفق سفارش.
	 *
	 * @param int $order_id شناسه سفارش.
	 */
	public function mark_paid( $order_id ) {
		$appt = self::find_by_order( $order_id );
		if ( ! $appt || 'paid' === $appt->payment_status ) {
			return;
		}
		global $wpdb;
		$wpdb->update(
			SDB_DB::table( 'appointments' ),
			array(
				'status'         => in_array( $appt->status, array( 'pending', 'booked' ), true ) ? 'booked' : $appt->status,
				'payment_status' => 'paid',
				'payment_method' => 'woocommerce',
				'updated_at'     => current_time( 'mysql' ),
			),
			array( 'id' => (int) $appt->id )
		);
		do_action( 'sdb_appointment_paid', (int) $appt->id );
	}

	/**
	 * لغو نوبت در صورت لغو سفارش (فقط اگر هنوز پرداخت نشده باشد).
	 *
	 * @param int $order_id شناسه سفارش.
	 */
	public function mark_cancelled( $order_id ) {
		$appt = self::find_by_order( $order_id );
		if ( ! $appt || 'pending' !== $appt->status ) {
			return;
		}
		global $wpdb;
		$wpdb->update(
			SDB_DB::table( 'appointments' ),
			array(
				'status'     => 'cancelled',
				'updated_at' => current_time( 'mysql' ),
			),
			array( 'id' => (int) $appt->id )
		);
	}

	/**
	 * نمایش اطلاعات نوبت در صفحه‌ی تشکر ووکامرس.
	 *
	 * @param int $order_id شناسه سفارش.
	 */
	public function thankyou( $order_id ) {
		$appt = self::find_by_order( $order_id );
		if ( ! $appt ) {
			return;
		}
		$doctor = SDB_DB::get_doctor( $appt->doctor_id );
		echo '<div class="sdb-thankyou" style="direction:rtl;text-align:right;border:2px solid #0d9488;border-radius:12px;padding:16px 20px;margin:20px 0;background:#f0fdfa;">';
		echo '<h3 style="margin:0 0 8px;">' . esc_html( 'نوبت شما با موفقیت ثبت شد ✅' ) . '</h3>';
		echo '<p style="margin:4px 0;">' . esc_html( 'کد رهگیری:' ) . ' <strong style="font-size:1.3em;">' . esc_html( $appt->tracking_code ) . '</strong></p>';
		if ( $doctor ) {
			echo '<p style="margin:4px 0;">' . esc_html( $doctor->name ) . ' — ' . esc_html( sdb_fa_date( $appt->appt_date, true ) ) . ' ساعت ' . esc_html( sdb_fa_time( $appt->start_time ) ) . '</p>';
		}
		$slip_url  = SDB_Print::url( 'slip', $appt->id );
		$panel_url = sdb_page_url( 'patient_page_id' );
		echo '<p style="margin:8px 0 0;"><a class="button" target="_blank" href="' . esc_url( $slip_url ) . '">' . esc_html( 'پرنت رسید نوبت' ) . '</a> ';
		if ( $panel_url ) {
			echo '<a class="button" href="' . esc_url( $panel_url ) . '">' . esc_html( 'نوبت‌های من' ) . '</a>';
		}
		echo '</p></div>';
	}
}
