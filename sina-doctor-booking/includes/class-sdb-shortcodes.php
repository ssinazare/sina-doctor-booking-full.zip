<?php
/**
 * شورت‌کد‌ها و جریان رزرو (فرانت).
 *
 * [sdb_booking]          جریان کامل: پزشکان ← روزها ← ساعت‌ها ← فرم ← موفقیت
 * [sdb_doctors]          فقط شبکه‌ی پزشکان
 * [sdb_track]            پیگیری با کد رهگیری یا تلفن
 * [sdb_my_appointments]  پنل بیمار
 * [sdb_announcements]    لیست اطلاعیه‌ها
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SDB_Shortcodes
 */
class SDB_Shortcodes {

	/**
	 * راه‌اندازی شورت‌کد‌ها.
	 */
	public static function init() {
		add_shortcode( 'sdb_booking', array( __CLASS__, 'sc_booking' ) );
		add_shortcode( 'sdb_doctors', array( __CLASS__, 'sc_doctors' ) );
		add_shortcode( 'sdb_track', array( __CLASS__, 'sc_track' ) );
		add_shortcode( 'sdb_my_appointments', array( __CLASS__, 'sc_my_appointments' ) );
		add_shortcode( 'sdb_announcements', array( __CLASS__, 'sc_announcements' ) );
	}

	/**
	 * لود قالب با متغیرها.
	 *
	 * @param string $name نام قالب (بدون پسوند).
	 * @param array  $vars متغیرها.
	 */
	public static function template( $name, $vars = array() ) {
		$file = SDB_PLUGIN_DIR . 'templates/' . $name . '.php';
		if ( ! file_exists( $file ) ) {
			return;
		}
		extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
		include $file;
	}

	/**
	 * بارگذاری استایل و اسکریپت‌های فرانت.
	 */
	private static function assets() {
		wp_enqueue_style( 'sdb', SDB_PLUGIN_URL . 'assets/css/sdb.css', array(), SDB_VERSION );
		wp_enqueue_script( 'sdb', SDB_PLUGIN_URL . 'assets/js/sdb.js', array(), SDB_VERSION, true );
	}

	/**
	 * سربرگ مشترک (سلام + پیوندها + پیام flash).
	 *
	 * @param array $keep_args پارامترهایی که باید در لینک‌ها حفظ شوند.
	 */
	private static function header( $keep_args = array() ) {
		self::assets();
		$flash = SDB_U::get_flash();
		$u     = wp_get_current_user();
		?>
		<div class="sdb-wrap" dir="rtl">
			<?php if ( $flash[1] !== '' ) : ?>
				<div class="sdb-flash sdb-flash-<?php echo esc_attr( $flash[0] ); ?>"><?php echo esc_html( $flash[1] ); ?></div>
			<?php endif; ?>
			<?php if ( is_user_logged_in() ) : ?>
				<div class="sdb-userbar">
					<span class="sdb-hello">
						<?php
						printf(
							/* translators: %s: نام کاربر */
							esc_html__( 'سلام، %s', 'sdb' ),
							esc_html( SDB_U::user_full_name( (int) $u->ID ) )
						);
						?>
					</span>
					<a href="<?php echo esc_url( add_query_arg( array_filter( $keep_args ), sdb_page_url( 'sdb_my_appointments' ) ) ); ?>">
						<?php esc_html_e( 'نوبت‌های من', 'sdb' ); ?>
					</a>
					<a href="<?php echo esc_url( wp_logout_url( esc_url_raw( SDB_U::flow_url( $keep_args ) ) ) ); ?>">
						<?php esc_html_e( 'خروج', 'sdb' ); ?>
					</a>
				</div>
			<?php else : ?>
				<div class="sdb-userbar">
					<span class="sdb-hello"><?php esc_html_e( 'برای رزرو نوبت ابتدا وارد شوید یا ثبت‌نام کنید', 'sdb' ); ?></span>
				</div>
			<?php endif; ?>
		<?php
	}

	/**
	 * بستن div بسته.
	 */
	private static function footer() {
		echo '</div>'; // .sdb-wrap
	}

	/**
	 * [sdb_doctors]
	 *
	 * @param array $atts اتس.
	 * @return string
	 */
	public static function sc_doctors( $atts = array() ) {
		self::assets();
		$doctors = SDB_Doctor::all();
		ob_start();
		self::template(
			'doctors',
			array(
				'doctors'  => $doctors,
				'settings' => SDB_U::settings(),
			)
		);
		return (string) ob_get_clean();
	}

	/**
	 * [sdb_booking]
	 *
	 * @param array $atts اتس (doctor: شناسه پزشک شروع).
	 * @return string
	 */
	public static function sc_booking( $atts = array() ) {
		$atts = shortcode_atts( array( 'doctor' => 0 ), $atts, 'sdb_booking' );

		self::assets();

		$step      = isset( $_GET['sdb_step'] ) ? sanitize_key( wp_unslash( $_GET['sdb_step'] ) ) : '';
		$doctor_id = isset( $_GET['sdb_doctor'] ) ? (int) $_GET['sdb_doctor'] : (int) $atts['doctor'];
		$date      = isset( $_GET['sdb_date'] ) ? sanitize_text_field( wp_unslash( $_GET['sdb_date'] ) ) : '';
		$time      = isset( $_GET['sdb_time'] ) ? sanitize_text_field( wp_unslash( $_GET['sdb_time'] ) ) : '';
		$tab       = isset( $_GET['sdb_tab'] ) ? sanitize_key( wp_unslash( $_GET['sdb_tab'] ) ) : '';

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			$date = '';
		}
		if ( $date && ! preg_match( '/^\d{1,2}:\d{2}$/', $time ) ) {
			$time = '';
		}
		if ( $doctor_id && ( ! get_post( $doctor_id ) || 'sdb_doctor' !== get_post_type( $doctor_id ) ) ) {
			$doctor_id = 0;
			$date      = '';
			$time      = '';
		}

		ob_start();
		self::header();

		$settings = SDB_U::settings();

		if ( 'success' === $step && isset( $_GET['sdb_code'] ) ) {
			$code = preg_replace( '/[^0-9A-Za-z]/', '', (string) wp_unslash( $_GET['sdb_code'] ) );
			$apt  = SDB_Appointment::get_by_code( $code );
			$self = ( is_user_logged_in() && $apt && (int) $apt->patient_id === get_current_user_id() )
				|| current_user_can( 'sdb_manage_all' )
				|| ( is_user_logged_in() && SDB_Receptionist::can_manage_doctor( get_current_user_id(), $apt ? (int) $apt->doctor_id : 0 ) );
			self::template(
				'success',
				array(
					'apt'      => $apt,
					'can_view' => (bool) $self,
					'settings' => $settings,
				)
			);
			self::footer();
			return (string) ob_get_clean();
		}

		if ( $doctor_id && $date && $time ) {
			// مرحله‌ی فرم / ورود.
			self::template(
				'booking-form',
				array(
					'doctor_id' => $doctor_id,
					'date'      => $date,
					'time'      => $time,
					'settings'  => $settings,
					'tab'       => $tab,
				)
			);
			self::footer();
			return (string) ob_get_clean();
		}

		if ( $doctor_id && $date ) {
			// مرحله‌ی انتخاب ساعت.
			$all_slots = SDB_Appointment::all_slots( $doctor_id, $date );
			$slots     = array();
			foreach ( $all_slots as $t ) {
				$taken = SDB_Appointment::slot_taken( $doctor_id, $date, $t );
				$block = SDB_U::slot_block( $doctor_id, $date, $t );
				$past  = SDB_U::is_past( $date, $t );
				$slots[] = array(
					'time'  => $t,
					'free'  => ! $taken && ! $block && ! $past,
					'block' => $block,
					'taken' => $taken,
					'past'  => $past,
				);
			}
			self::template(
				'slots',
				array(
					'doctor_id' => $doctor_id,
					'date'      => $date,
					'slots'     => $slots,
					'settings'  => $settings,
				)
			);
			self::footer();
			return (string) ob_get_clean();
		}

		if ( $doctor_id ) {
			// مرحله‌ی انتخاب روز.
			$days = SDB_Appointment::upcoming_days( $doctor_id, (int) $settings['days_ahead'] );
			self::template(
				'days',
				array(
					'doctor_id' => $doctor_id,
					'days'      => $days,
					'settings'  => $settings,
				)
			);
			self::footer();
			return (string) ob_get_clean();
		}

		// مرحله‌ی اول: لیست پزشکان.
		self::template(
			'doctors',
			array(
				'doctors'  => SDB_Doctor::all(),
				'settings' => $settings,
			)
		);
		self::footer();
		return (string) ob_get_clean();
	}

	/**
	 * [sdb_track]
	 *
	 * @param array $atts اتس.
	 * @return string
	 */
	public static function sc_track( $atts = array() ) {
		self::assets();
		$code  = '';
		$phone = '';
		if ( isset( $_POST['sdb_track_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['sdb_track_nonce'] ) ), 'sdb_track' )
			&& isset( $_POST['sdb_track_action'] ) && 'search' === $_POST['sdb_track_action'] ) {
			$code  = isset( $_POST['sdb_track_code'] ) ? sanitize_text_field( wp_unslash( $_POST['sdb_track_code'] ) ) : '';
			$phone = isset( $_POST['sdb_track_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['sdb_track_phone'] ) ) : '';
		}

		$appointments = array();
		$found        = false;
		if ( $code !== '' ) {
			$apt     = SDB_Appointment::get_by_code( $code );
			$found   = (bool) $apt;
			if ( $apt ) {
				$appointments[] = $apt;
			}
		} elseif ( $phone !== '' ) {
			$appointments = SDB_Appointment::get_by_phone( $phone );
			$found        = ! empty( $appointments );
		}

		$can_view_all = current_user_can( 'sdb_manage_all' )
			|| ( is_user_logged_in() && in_array( 'sdb_receptionist', (array) wp_get_current_user()->roles, true ) );

		self::template(
			'track',
			array(
				'appointments' => $appointments,
				'found'        => $found,
				'code'         => $code,
				'phone'        => $phone,
				'can_view_all' => $can_view_all,
			)
		);
	}

	/**
	 * [sdb_my_appointments]
	 *
	 * @param array $atts اتس.
	 * @return string
	 */
	public static function sc_my_appointments( $atts = array() ) {
		self::assets();
		if ( ! is_user_logged_in() ) {
			$login_url  = wp_login_url( esc_url_raw( sdb_page_url( 'sdb_my_appointments' ) ) );
			$register   = sdb_page_url( 'sdb_booking' ) . '#sdb-auth';
			?>
			<div class="sdb-wrap sdb-login-notice">
				<h2><?php esc_html_e( 'نوبت‌های من', 'sdb' ); ?></h2>
				<p><?php esc_html_e( 'برای مشاهده‌ی نوبت‌هایتان وارد حساب خود شوید.', 'sdb' ); ?></p>
				<p>
					<a class="sdb-btn sdb-btn-primary" href="<?php echo esc_url( $login_url ); ?>"><?php esc_html_e( 'ورود', 'sdb' ); ?></a>
					<a class="sdb-btn" href="<?php echo esc_url( $register ); ?>"><?php esc_html_e( 'ثبت‌نام', 'sdb' ); ?></a>
				</p>
			</div>
			<?php
			return '';
		}

		$appointments = SDB_Appointment::query(
			array(
				'patient_id' => get_current_user_id(),
				'per_page'   => 100,
			)
		);
		self::template(
			'my-appointments',
			array(
				'appointments' => $appointments,
			)
		);
	}

	/**
	 * [sdb_announcements]
	 *
	 * @param array $atts اتس (doctor: شناسه پزشک).
	 * @return string
	 */
	public static function sc_announcements( $atts = array() ) {
		$atts = shortcode_atts( array( 'doctor' => 0 ), $atts, 'sdb_announcements' );
		$list = SDB_U::announcements_for( (int) $atts['doctor'] );
		ob_start();
		self::template(
			'announcements',
			array(
				'list'      => $list,
				'compact'   => true,
			)
		);
		return (string) ob_get_clean();
	}
}
