<?php
/**
 * اتصال به ووکامرس: پیش‌پرداخت رزرو به‌صورت سفارش آنلاین.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NY_Woo
 */
class NY_Woo {

	/**
	 * راه‌اندازی (فقط وقتی ووکامرس فعال است).
	 */
	public static function init() {
		if ( ! ny_is_woo_active() ) {
			return;
		}
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'order_paid' ), 10, 2 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'order_paid' ), 10, 2 );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'thankyou_box' ) );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'order_admin_box' ) );
	}

	/**
	 * پرداخت موفق سفارش → تأیید نوبت.
	 *
	 * @param int    $order_id شناسه سفارش.
	 * @param string $prev_status وضعیت قبلی.
	 */
	public static function order_paid( $order_id, $prev_status = '' ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$apt_id = (int) $order->get_meta( '_ny_appointment_id' );
		if ( $apt_id ) {
			$apt         = NY_Appointment::get( $apt_id );
			$was_pending = $apt && 'pending' === $apt->status;
			NY_Appointment::mark_paid( $apt_id, (int) $order_id );
			if ( $was_pending ) {
				NY_Appointment::notify_email( $apt_id, 'confirmed' );
			}
		}
	}

	/**
	 * ساخت سفارش پیش‌پرداخت برای یک نوبت.
	 *
	 * @param int $apt_id   شناسه نوبت.
	 * @param int $user_id  شناسه بیمار.
	 * @return int|WP_Error شناسه سفارش.
	 */
	public static function create_deposit_order( $apt_id, $user_id ) {
		$apt = NY_Appointment::get( $apt_id );
		if ( ! $apt ) {
			return new WP_Error( 'ny_apt_missing', __( 'نوبت یافت نشد.', 'nobat-yar' ) );
		}
		if ( ! function_exists( 'wc_create_order' ) ) {
			return new WP_Error( 'ny_woo_missing', __( 'ووکامرس به‌درستی راه‌اندازی نشده است.', 'nobat-yar' ) );
		}

		$s        = NY_U::settings();
		$deposit  = max( 0, (int) $s['deposit'] );
		$user     = get_user_by( 'id', (int) $user_id );
		$doctor   = get_the_title( (int) $apt->doctor_id );

		try {
			$order = wc_create_order(
				array(
					'created_via' => 'ny-booking',
				)
			);
			if ( is_wp_error( $order ) ) {
				return $order;
			}

			$line = new WC_Order_Item_Product();
			$line->set_name( sprintf( __( 'نوبت ویزیت — %s', 'nobat-yar' ), $doctor ) );
			$line->set_quantity( 1 );
			$line->set_total( $deposit );
			$line->set_tax_status( 'taxable' );
			$line->add_meta_data( __( 'کد رهگیری', 'nobat-yar' ), (string) $apt->tracking_code, true );
			$line->add_meta_data(
				__( 'زمان نوبت', 'nobat-yar' ),
				NY_U::fa_date( $apt->appointment_date, true ) . ' - ' . NY_U::fa_time( $apt->appointment_time ),
				true
			);
			$line->save();
			$order->add_item( $line );

			$order->set_customer_id( (int) $user_id );
			if ( $user ) {
				$order->set_billing_first_name( $user->first_name );
				$order->set_billing_last_name( $user->last_name );
				$order->set_billing_email( $user->user_email );
				$order->set_billing_phone( ! empty( $apt->patient_phone ) ? $apt->patient_phone : '' );
			}

			$order->update_meta_data( '_ny_appointment_id', (int) $apt_id, true );
			$order->update_meta_data( '_ny_tracking_code', (string) $apt->tracking_code, true );

			// درگاه پیش‌فرض ووکامرس.
			$gateways   = get_option( 'woocommerce_default_payment_gateways', array() );
			$pm         = is_array( $gateways ) && ! empty( $gateways ) ? reset( $gateways ) : 'bacs';
			$registered = array();
			if ( WC()->payment_gateways ) {
				foreach ( WC()->payment_gateways->payment_gateways() as $g ) {
					$registered[] = $g->id;
				}
			}
			if ( ! in_array( $pm, $registered, true ) ) {
				$pm = 'bacs';
			}
			$order->set_payment_method( $pm );

			$order->calculate_totals();
			$order->set_status( 'pending', __( 'در انتظار پرداخت پیش‌پرداخت نوبت', 'nobat-yar' ) );
			$order->save();

			return (int) $order->get_id();
		} catch ( Exception $e ) { // phpcs:ignore Generic.Classes.DeprecatedExceptionNames
			return new WP_Error( 'ny_woo_error', __( 'خطا در ساخت سفارش؛ لطفاً مجدداً تلاش کنید.', 'nobat-yar' ) );
		}
	}

	/**
	 * آدرس چک‌اوت برای یک سفارش.
	 *
	 * @param int $order_id شناسه سفارش.
	 * @return string
	 */
	public static function checkout_url( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return wc_get_checkout_url();
		}
		return add_query_arg(
			array(
				'wc_order_id' => (int) $order->get_id(),
				'key'         => $order->get_order_key(),
			),
			wc_get_checkout_url()
		);
	}

	/**
	 * نمایش کد رهگیری در صفحه‌ی «سفارش شما با موفقیت ثبت شد».
	 *
	 * @param int $order_id شناسه سفارش.
	 */
	public static function thankyou_box( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$apt_id = (int) $order->get_meta( '_ny_appointment_id' );
		if ( ! $apt_id ) {
			return;
		}
		$apt = NY_Appointment::get( $apt_id );
		if ( ! $apt ) {
			return;
		}
		$doctor = get_the_title( (int) $apt->doctor_id );
		?>
		<div style="margin-top:20px;padding:16px;border:1px solid #0f766e;border-radius:8px;background:#f0fdfa;">
			<h3 style="margin:0 0 8px;"><?php esc_html_e( 'نوبت شما با موفقیت ثبت شد', 'nobat-yar' ); ?></h3>
			<p>
				<?php
				printf(
					/* translators: %s: نام پزشک */
					wp_kses_post( __( 'پزشک: %s', 'nobat-yar' ) ),
					esc_html( $doctor )
				);
				?>
			</p>
			<p>
				<?php
				printf(
					/* translators: %s: تاریخ و ساعت */
					wp_kses_post( __( 'زمان نوبت: %s', 'nobat-yar' ) ),
					esc_html( NY_U::fa_date( $apt->appointment_date, true ) . ' - ' . NY_U::fa_time( $apt->appointment_time ) )
				);
				?>
			</p>
			<p style="font-size:18px;">
				<strong><?php esc_html_e( 'کد رهگیری:', 'nobat-yar' ); ?></strong>
				<code style="font-size:20px;letter-spacing:2px;"><?php echo esc_html( $apt->tracking_code ); ?></code>
			</p>
			<p>
				<a class="button" href="<?php echo esc_url( ny_print_url( 'appointment', (int) $apt->id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'چاپ کارت نوبت', 'nobat-yar' ); ?></a>
				<a class="button" href="<?php echo esc_url( ny_page_url( 'ny_my_appointments' ) ); ?>"><?php esc_html_e( 'مشاهده نوبت‌های من', 'nobat-yar' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * نمایش اطلاعات نوبت در صفحه‌ی ویرایش سفارش.
	 *
	 * @param WC_Order $order سفارش.
	 */
	public static function order_admin_box( $order ) {
		$apt_id = (int) $order->get_meta( '_ny_appointment_id' );
		if ( ! $apt_id ) {
			return;
		}
		$apt = NY_Appointment::get( $apt_id );
		if ( ! $apt ) {
			return;
		}
		?>
		<h2><?php esc_html_e( 'اطلاعات نوبت (نوبت یار)', 'nobat-yar' ); ?></h2>
		<p>
			<?php
			printf(
				wp_kses_post(
					__( 'کد رهگیری: <code>%s</code> | بیمار: %s | پزشک: %s | زمان: %s', 'nobat-yar' )
				),
				esc_html( $apt->tracking_code ),
				esc_html( $apt->patient_name ),
				esc_html( get_the_title( (int) $apt->doctor_id ) ),
				esc_html( NY_U::fa_date( $apt->appointment_date, true ) . ' - ' . NY_U::fa_time( $apt->appointment_time ) )
			);
			?>
		</p>
		<?php
	}
}

/**
 * لینک صفحه‌های افزونه.
 *
 * @param string $key کلید صفحه (ny_booking|ny_track|ny_my_appointments).
 * @return string
 */
function ny_page_url( $key ) {
	$pages = (array) get_option( 'ny_pages', array() );
	if ( ! empty( $pages[ $key ] ) && get_post( $pages[ $key ] ) ) {
		return get_permalink( $pages[ $key ] );
	}
	return home_url( '/' );
}

/**
 * لینک چاپ.
 *
 * @param string $type   appointment|receipt|daily.
 * @param int    $apt_id شناسه نوبت (برای daily صفر).
 * @param string $date   تاریخ (برای daily).
 * @return string
 */
function ny_print_url( $type, $apt_id = 0, $date = '' ) {
	$pages = (array) get_option( 'ny_pages', array() );
	$base  = ! empty( $pages['ny_booking'] ) && get_post( $pages['ny_booking'] ) ? get_permalink( $pages['ny_booking'] ) : home_url( '/' );
	$args  = array(
		'ny_print' => $type,
	);
	if ( 'daily' === $type ) {
		$args['ny_date'] = $date ? $date : date( 'Y-m-d', current_time( 'timestamp' ) );
	} else {
		$args['ny_id'] = (int) $apt_id;
	}
	return add_query_arg( $args, $base );
}
