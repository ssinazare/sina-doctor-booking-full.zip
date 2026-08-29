<?php
/**
 * خروجی چاپ: کارت نوبت (A5) و فاکتور حرارتی (۵۸mm).
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NY_Print
 */
class NY_Print {

	/**
	 * راه‌اندازی.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_print' ), 5 );
	}

	/**
	 * آیا کاربر اجازه‌ی دیدن نوبت را دارد؟
	 *
	 * @param object $apt نوبت.
	 * @return bool
	 */
	public static function user_can_view( $apt ) {
		if ( current_user_can( 'ny_manage_all' ) ) {
			return true;
		}
		if ( is_user_logged_in() ) {
			$uid = get_current_user_id();
			if ( (int) $apt->patient_id === (int) $uid ) {
				return true;
			}
			if ( NY_Receptionist::can_manage_doctor( $uid, (int) $apt->doctor_id ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * رندر صفحه‌ی چاپ اگر پارامتر وجود داشت.
	 */
	public static function maybe_print() {
		if ( ! isset( $_GET['ny_print'] ) ) {
			return;
		}
		$type = sanitize_key( wp_unslash( $_GET['ny_print'] ) );

		// چاپ لیست نوبت‌های یک روز (فقط منشی/مدیر).
		if ( 'daily' === $type ) {
			if ( ! is_user_logged_in() ) {
				wp_die( esc_html__( 'دسترسی ندارید.', 'nobat-yar' ), 403 );
			}
			$uid   = get_current_user_id();
			$is_admin = current_user_can( 'ny_manage_all' );
			$is_rec   = in_array( 'ny_receptionist', (array) wp_get_current_user()->roles, true );
			if ( ! $is_admin && ! $is_rec ) {
				wp_die( esc_html__( 'شما اجازه‌ی مشاهده‌ی این لیست را ندارید.', 'nobat-yar' ), 403 );
			}
			$date = ( isset( $_GET['ny_date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['ny_date'] ) )
				? sanitize_text_field( wp_unslash( $_GET['ny_date'] ) )
				: date( 'Y-m-d', current_time( 'timestamp' ) );

			$f = array(
				'date'     => $date,
				'per_page' => 500,
				'orderby'  => 'asc',
			);
			if ( ! $is_admin ) {
				$ids = array();
				foreach ( NY_Receptionist::my_doctors( $uid ) as $d ) {
					$ids[] = (int) $d->ID;
				}
				if ( empty( $ids ) ) {
					wp_die( esc_html__( 'پزشکی به شما واگذار نشده است.', 'nobat-yar' ), 403 );
				}
				$f['doctor_ids'] = $ids;
			}

			$appointments = NY_Appointment::query( $f );
			nocache_headers();
			self::render(
				'daily',
				null,
				array(
					'appointments' => $appointments,
					'date'         => $date,
				)
			);
			return;
		}

		$id = isset( $_GET['ny_id'] ) ? (int) $_GET['ny_id'] : 0;

		if ( ! in_array( $type, array( 'appointment', 'receipt' ), true ) || ! $id ) {
			return;
		}

		$apt = NY_Appointment::get( $id );
		if ( ! $apt ) {
			wp_die( esc_html__( 'نوبت یافت نشد.', 'nobat-yar' ), 404 );
		}
		if ( ! self::user_can_view( $apt ) ) {
			wp_die( esc_html__( 'شما اجازه‌ی مشاهده‌ی این نوبت را ندارید.', 'nobat-yar' ), 403 );
		}

		nocache_headers();
		self::render( $type, $apt );
	}

	/**
	 * ساخت و نمایش سند کامل چاپ.
	 *
	 * @param string       $type  appointment|receipt|daily.
	 * @param object|null  $apt   نوبت (برای daily خالی).
	 * @param array        $extra متغیرهای قالب (daily).
	 */
	public static function render( $type, $apt = null, $extra = array() ) {
		$settings = NY_U::settings();
		$css_file = NY_PLUGIN_DIR . 'assets/css/ny-print.css';
		$css      = file_exists( $css_file ) ? file_get_contents( $css_file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions

		$titles = array(
			'appointment' => __( 'کارت نوبت', 'nobat-yar' ),
			'receipt'     => __( 'فاکتور نوبت', 'nobat-yar' ),
			'daily'       => __( 'لیست نوبت‌های روز', 'nobat-yar' ),
		);
		$title  = isset( $titles[ $type ] ) ? $titles[ $type ] : 'چاپ';
		if ( $apt ) {
			$title .= ' - ' . $apt->tracking_code;
		}

		$tpl = 'daily' === $type ? 'print-daily' : ( 'receipt' === $type ? 'print-receipt' : 'print-appointment' );

		header( 'Content-Type: text/html; charset=' . esc_attr( get_bloginfo( 'charset' ) ) );
		?>
<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $title ); ?></title>
<style>
<?php echo $css; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</style>
</head>
<body class="ny-print-body ny-print-<?php echo in_array( $type, array( 'receipt', 'daily' ), true ) ? 'th' : 'pa'; ?>">
	<?php
	NY_Shortcodes::template(
		$tpl,
		array_merge(
			array(
				'apt'      => $apt,
				'settings' => $settings,
			),
			$extra
		)
	);
	?>
	<div class="ny-print-toolbar no-print">
		<button onclick="window.print()"><?php esc_html_e( 'چاپ', 'nobat-yar' ); ?></button>
		<button onclick="window.close()"><?php esc_html_e( 'بستن', 'nobat-yar' ); ?></button>
	</div>
	<script>
	/* eslint-disable */
	window.addEventListener( 'load', function () {
		setTimeout( function () { window.print(); }, 400 );
	} );
	</script>
</body>
</html>
		<?php
		exit;
	}
}
