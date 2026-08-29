<?php
/**
 * صدور خروجی پرینت: رسید نوبت (بیمار) و فاکتور حرارتی (پس از ویزیت).
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس چاپ.
 */
class SDB_Print {

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_action( 'admin_post_sdb_print_slip', array( $this, 'slip' ) );
		add_action( 'admin_post_sdb_print_invoice', array( $this, 'invoice' ) );
	}

	/**
	 * ساخت نشانی امن چاپ.
	 *
	 * @param string $type نوع (slip|invoice).
	 * @param int    $id   شناسه نوبت.
	 * @return string
	 */
	public static function url( $type, $id ) {
		$action = 'slip' === $type ? 'sdb_print_slip' : 'sdb_print_invoice';
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . $action . '&id=' . (int) $id ),
			'sdb_print_' . $type . '_' . (int) $id
		);
	}

	/**
	 * بررسی دسترسی به نوبت (مالک یا مدیر پزشک).
	 *
	 * @param string $type نوع چاپ.
	 * @return object
	 */
	private function authorize( $type ) {
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		if ( ! is_user_logged_in() || ! wp_verify_nonce( isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '', 'sdb_print_' . $type . '_' . $id ) ) {
			wp_die( 'دسترسی مجاز نیست.', 'خطا', array( 'response' => 403 ) );
		}
		$appt = SDB_DB::get_appointment( $id );
		if ( ! $appt ) {
			wp_die( 'نوبت یافت نشد.', 'خطا', array( 'response' => 404 ) );
		}
		if ( ! SDB_Frontend_Ajax::user_owns( $appt ) && ! sdb_can_manage_doctor( $appt->doctor_id ) ) {
			wp_die( 'دسترسی مجاز نیست.', 'خطا', array( 'response' => 403 ) );
		}
		return $appt;
	}

	/**
	 * سربرگ HTML مشترک چاپ.
	 *
	 * @param string $title عنوان.
	 * @param string $extra_css استایل اضافه.
	 */
	private function head( $title, $extra_css = '' ) {
		echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8">';
		echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
		echo '<title>' . esc_html( $title ) . '</title>';
		echo '<style>
			* { box-sizing: border-box; }
			body { font-family: Vazirmatn, Tahoma, sans-serif; margin: 0; padding: 0; color: #111; background: #fff; }
			.center { text-align: center; }
			.muted { color: #555; font-size: 12px; }
			.dash { border-top: 1.5px dashed #333; margin: 8px 0; }
			.row { display: flex; justify-content: space-between; padding: 3px 0; font-size: 14px; }
			.row.total { font-weight: 800; font-size: 16px; }
			h1 { font-size: 18px; margin: 6px 0; }
			h2 { font-size: 15px; margin: 4px 0; }
			.tracking { font-size: 26px; font-weight: 800; letter-spacing: 2px; margin: 8px 0; direction: ltr; }
			.barcode { height: 38px; margin: 6px 0; background: repeating-linear-gradient(90deg,#111 0 2px,transparent 2px 5px,#111 5px 6px,transparent 6px 10px,#111 10px 14px,transparent 14px 16px,#111 16px 17px,transparent 17px 21px); }
			.actions { text-align: center; margin: 14px 0; }
			.actions button, .actions a { font-family: inherit; font-size: 14px; padding: 8px 22px; border: 0; border-radius: 8px; background: #0d9488; color: #fff; cursor: pointer; text-decoration: none; display: inline-block; margin: 0 4px; }
			.actions a { background: #444; }
			@media print { .no-print { display: none !important; } }
			' . $extra_css . '</style></head><body>';
	}

	/**
	 * پاپان چاپ (دکمه‌ها).
	 */
	private function foot() {
		echo '<div class="actions no-print">';
		echo '<button onclick="window.print()">چاپ</button>';
		echo '<a href="javascript:window.close()">بستن</a>';
		echo '</div>';
		echo '<script>window.addEventListener("load",function(){setTimeout(function(){window.print()},400);});</script>';
		echo '</body></html>';
		exit;
	}

	/**
	 * رسید نوبت بیمار (A5 / نیم‌صفحه).
	 */
	public function slip() {
		$appt   = $this->authorize( 'slip' );
		$doctor = SDB_DB::get_doctor( $appt->doctor_id );

		$this->head(
			'رسید نوبت',
			'body { width: 148mm; max-width: 100%; margin: 0 auto; padding: 10mm; }
			 @page { size: A5; margin: 8mm; }
			 .card { border: 2px solid #0d9488; border-radius: 14px; padding: 16px 20px; }
			 .badge { display:inline-block; padding:3px 12px; border-radius: 20px; font-size: 12px; background:#f0fdfa; border:1px solid #0d9488; }'
		);

		echo '<div class="card">';
		echo '<div class="center"><h1>' . esc_html( sdb_setting( 'clinic_name' ) ) . '</h1>';
		if ( sdb_setting( 'clinic_address' ) ) {
			echo '<div class="muted">' . esc_html( sdb_setting( 'clinic_address' ) ) . '</div>';
		}
		if ( sdb_setting( 'clinic_phone' ) ) {
			echo '<div class="muted">تلفن: ' . esc_html( sdb_fa_num( sdb_setting( 'clinic_phone' ) ) ) . '</div>';
		}
		echo '</div><div class="dash"></div>';

		echo '<div class="center"><span class="badge">رسید نوبت</span>';
		echo '<div class="tracking">' . esc_html( $appt->tracking_code ) . '</div>';
		echo '<div class="barcode"></div></div>';

		echo '<div class="row"><span>پزشک:</span><strong>' . esc_html( $doctor ? $doctor->name : '' );
		if ( $doctor && $doctor->specialty ) {
			echo ' (' . esc_html( $doctor->specialty ) . ')';
		}
		echo '</strong></div>';
		echo '<div class="row"><span>بیمار:</span><strong>' . esc_html( $appt->patient_name ) . '</strong></div>';
		echo '<div class="row"><span>موبایل:</span><strong>' . esc_html( sdb_fa_num( $appt->patient_phone ) ) . '</strong></div>';
		if ( $appt->patient_national_code ) {
			echo '<div class="row"><span>کد ملی:</span><strong>' . esc_html( sdb_fa_num( $appt->patient_national_code ) ) . '</strong></div>';
		}
		echo '<div class="row"><span>تاریخ:</span><strong>' . esc_html( sdb_fa_date( $appt->appt_date, true ) ) . '</strong></div>';
		echo '<div class="row"><span>ساعت:</span><strong>' . esc_html( sdb_fa_time( $appt->start_time ) . ' تا ' . sdb_fa_time( $appt->end_time ) ) . '</strong></div>';
		echo '<div class="row"><span>هزینه رزرو:</span><strong>' . esc_html( sdb_money( $appt->booking_fee ) ) . ' — ' . esc_html( sdb_payment_label( $appt->payment_status ) ) . '</strong></div>';
		echo '<div class="row"><span>وضعیت:</span><strong>' . esc_html( sdb_status_label( $appt->status ) ) . '</strong></div>';

		$terms = sdb_setting( 'booking_terms' );
		if ( $terms ) {
			echo '<div class="dash"></div><div class="muted center">' . esc_html( $terms ) . '</div>';
		}
		echo '<div class="dash"></div><div class="muted center">صادر شده در ' . esc_html( sdb_fa_date( current_time( 'Y-m-d' ), true ) . ' — ساعت ' . sdb_fa_time( current_time( 'H:i:s' ) ) ) . '</div>';
		echo '</div>';

		$this->foot();
	}

	/**
	 * فاکتور حرارتی خدمات (پس از ویزیت).
	 */
	public function invoice() {
		$appt   = $this->authorize( 'invoice' );
		$doctor = SDB_DB::get_doctor( $appt->doctor_id );
		$items  = SDB_DB::get_appointment_items( $appt->id );
		$width  = (int) sdb_setting( 'paper_width', 80 );
		$width  = in_array( $width, array( 58, 80 ), true ) ? $width : 80;

		$this->head(
			'فاکتور خدمات',
			'body { width: ' . ( $width - 8 ) . 'mm; margin: 0 auto; padding: 2mm 1mm; font-size: 13px; }
			 @page { size: ' . $width . 'mm auto; margin: 0; }
			 table { width: 100%; border-collapse: collapse; font-size: 12px; }
			 th, td { padding: 4px 2px; text-align: right; border-bottom: 1px dotted #999; }
			 th { border-bottom: 1.5px solid #333; }
			 .num { direction: ltr; text-align: left; }'
		);

		echo '<div class="center">';
		echo '<h1>' . esc_html( sdb_setting( 'clinic_name' ) ) . '</h1>';
		if ( sdb_setting( 'clinic_phone' ) ) {
			echo '<div class="muted">تلفن: ' . esc_html( sdb_fa_num( sdb_setting( 'clinic_phone' ) ) ) . '</div>';
		}
		echo '<div class="muted">فاکتور خدمات درمانی</div>';
		echo '</div><div class="dash"></div>';

		echo '<div class="row"><span>پزشک:</span><strong>' . esc_html( $doctor ? $doctor->name : '' ) . '</strong></div>';
		echo '<div class="row"><span>بیمار:</span><strong>' . esc_html( $appt->patient_name ) . '</strong></div>';
		echo '<div class="row"><span>تاریخ:</span><strong>' . esc_html( sdb_fa_date( $appt->appt_date, true ) ) . '</strong></div>';
		echo '<div class="row"><span>کد رهگیری:</span><strong class="num">' . esc_html( $appt->tracking_code ) . '</strong></div>';
		echo '<div class="dash"></div>';

		echo '<table><thead><tr><th>شرح</th><th>تعداد</th><th>مبلغ</th><th>جمع</th></tr></thead><tbody>';
		if ( (int) $appt->visit_fee > 0 ) {
			echo '<tr><td>حق‌الزحمه ویزیت</td><td>۱</td><td class="num">' . esc_html( sdb_fa_num( number_format( (int) $appt->visit_fee ) ) ) . '</td><td class="num">' . esc_html( sdb_fa_num( number_format( (int) $appt->visit_fee ) ) ) . '</td></tr>';
		}
		foreach ( (array) $items as $it ) {
			echo '<tr><td>' . esc_html( $it->title ) . '</td>';
			echo '<td>' . esc_html( sdb_fa_num( $it->qty ) ) . '</td>';
			echo '<td class="num">' . esc_html( sdb_fa_num( number_format( (int) $it->price ) ) ) . '</td>';
			echo '<td class="num">' . esc_html( sdb_fa_num( number_format( (int) $it->total ) ) ) . '</td></tr>';
		}
		echo '</tbody></table>';

		echo '<div class="dash"></div>';
		echo '<div class="row"><span>مبلغ ویزیت:</span><span class="num">' . esc_html( sdb_fa_num( number_format( (int) $appt->visit_fee ) ) ) . '</span></div>';
		echo '<div class="row"><span>خدمات:</span><span class="num">' . esc_html( sdb_fa_num( number_format( (int) $appt->services_total ) ) ) . '</span></div>';
		echo '<div class="row total"><span>جمع کل (' . esc_html( sdb_setting( 'currency', 'تومان' ) ) . '):</span><span class="num">' . esc_html( sdb_fa_num( number_format( (int) $appt->grand_total ) ) ) . '</span></div>';
		echo '<div class="row"><span>وضعیت پرداخت:</span><strong>' . esc_html( sdb_payment_label( $appt->visit_payment_status ) );
		if ( $appt->visit_payment_method ) {
			echo ' (' . esc_html( $appt->visit_payment_method ) . ')';
		}
		echo '</strong></div>';

		echo '<div class="dash"></div><div class="center tracking">' . esc_html( $appt->tracking_code ) . '</div><div class="barcode"></div>';
		echo '<div class="center muted">با سپاس از اعتماد شما 🌸<br>' . esc_html( sdb_fa_date( current_time( 'Y-m-d' ), true ) . ' — ' . sdb_fa_time( current_time( 'H:i:s' ) ) ) . '</div>';

		$this->foot();
	}
}
