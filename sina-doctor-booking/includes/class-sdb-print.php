<?php
/**
 * خروجی چاپ: کارت نوبت (A5) و فاکتور حرارتی (۵۸mm).
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SDB_Print
 */
class SDB_Print {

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
		if ( current_user_can( 'sdb_manage_all' ) ) {
			return true;
		}
		if ( is_user_logged_in() ) {
			$uid = get_current_user_id();
			if ( (int) $apt->patient_id === (int) $uid ) {
				return true;
			}
			if ( SDB_Receptionist::can_manage_doctor( $uid, (int) $apt->doctor_id ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * رندر صفحه‌ی چاپ اگر پارامتر وجود داشت.
	 */
	public static function maybe_print() {
		if ( ! isset( $_GET['sdb_print'] ) ) {
			return;
		}
		$type = sanitize_key( wp_unslash( $_GET['sdb_print'] ) );
		$id   = isset( $_GET['sdb_id'] ) ? (int) $_GET['sdb_id'] : 0;

		if ( ! in_array( $type, array( 'appointment', 'receipt' ), true ) || ! $id ) {
			return;
		}

		$apt = SDB_Appointment::get( $id );
		if ( ! $apt ) {
			wp_die( esc_html__( 'نوبت یافت نشد.', 'sdb' ), 404 );
		}
		if ( ! self::user_can_view( $apt ) ) {
			wp_die( esc_html__( 'شما اجازه‌ی مشاهده‌ی این نوبت را ندارید.', 'sdb' ), 403 );
		}

		nocache_headers();
		self::render( $type, $apt );
	}

	/**
	 * ساخت و نمایش سند کامل چاپ.
	 *
	 * @param string $type appointment|receipt.
	 * @param object $apt  نوبت.
	 */
	public static function render( $type, $apt ) {
		$settings = SDB_U::settings();
		$css_file = SDB_PLUGIN_DIR . 'assets/css/sdb-print.css';
		$css      = file_exists( $css_file ) ? file_get_contents( $css_file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$title    = ( 'receipt' === $type ) ? __( 'فاکتور نوبت', 'sdb' ) : __( 'کارت نوبت', 'sdb' );

		header( 'Content-Type: text/html; charset=' . esc_attr( get_bloginfo( 'charset' ) ) );
		?>
<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $title . ' - ' . $apt->tracking_code ); ?></title>
<style>
<?php echo $css; // phpcs:ignore WordPress.Security.EscapeOutput ?>
</style>
</head>
<body class="sdb-print-body sdb-print-<?php echo 'receipt' === $type ? 'th' : 'pa'; ?>">
	<?php
	SDB_Shortcodes::template(
		( 'receipt' === $type ) ? 'print-receipt' : 'print-appointment',
		array(
			'apt'      => $apt,
			'settings' => $settings,
		)
	);
	?>
	<div class="sdb-print-toolbar no-print">
		<button onclick="window.print()"><?php esc_html_e( 'چاپ', 'sdb' ); ?></button>
		<button onclick="window.close()"><?php esc_html_e( 'بستن', 'sdb' ); ?></button>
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
