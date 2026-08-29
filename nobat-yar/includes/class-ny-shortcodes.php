<?php
/**
 * شورت‌کد‌ها و جریان رزرو (فرانت).
 *
 * [ny_booking]          جریان کامل: پزشکان ← روزها ← ساعت‌ها ← فرم ← موفقیت
 * [ny_doctors]          فقط شبکه‌ی پزشکان
 * [ny_track]            پیگیری با کد رهگیری یا تلفن
 * [ny_my_appointments]  پنل بیمار
 * [ny_announcements]    لیست اطلاعیه‌ها
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NY_Shortcodes
 */
class NY_Shortcodes {

	/**
	 * راه‌اندازی شورت‌کد‌ها.
	 */
	public static function init() {
		add_shortcode( 'ny_booking', array( __CLASS__, 'sc_booking' ) );
		add_shortcode( 'ny_doctors', array( __CLASS__, 'sc_doctors' ) );
		add_shortcode( 'ny_track', array( __CLASS__, 'sc_track' ) );
		add_shortcode( 'ny_my_appointments', array( __CLASS__, 'sc_my_appointments' ) );
		add_shortcode( 'ny_announcements', array( __CLASS__, 'sc_announcements' ) );
	}

	/**
	 * لود قالب با متغیرها.
	 *
	 * @param string $name نام قالب (بدون پسوند).
	 * @param array  $vars متغیرها.
	 */
	public static function template( $name, $vars = array() ) {
		$file = NY_PLUGIN_DIR . 'templates/' . $name . '.php';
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
		wp_enqueue_style( 'nobat-yar', NY_PLUGIN_URL . 'assets/css/ny.css', array(), NY_VERSION );
		wp_enqueue_script( 'nobat-yar', NY_PLUGIN_URL . 'assets/js/ny.js', array(), NY_VERSION, true );
	}

	/**
	 * سربرگ مشترک (سلام + پیوندها + پیام flash).
	 *
	 * @param array $keep_args پارامترهایی که باید در لینک‌ها حفظ شوند.
	 */
	private static function header( $keep_args = array() ) {
		self::assets();
		$flash = NY_U::get_flash();
		$u     = wp_get_current_user();
		?>
		<div class="ny-wrap" dir="rtl">
			<?php if ( $flash[1] !== '' ) : ?>
				<div class="ny-flash ny-flash-<?php echo esc_attr( $flash[0] ); ?>"><?php echo esc_html( $flash[1] ); ?></div>
			<?php endif; ?>
			<?php if ( is_user_logged_in() ) : ?>
				<div class="ny-userbar">
					<span class="ny-hello">
						<?php
						printf(
							/* translators: %s: نام کاربر */
							esc_html__( 'سلام، %s', 'nobat-yar' ),
							esc_html( NY_U::user_full_name( (int) $u->ID ) )
						);
						?>
					</span>
					<a href="<?php echo esc_url( add_query_arg( array_filter( $keep_args ), ny_page_url( 'ny_my_appointments' ) ) ); ?>">
						<?php esc_html_e( 'نوبت‌های من', 'nobat-yar' ); ?>
					</a>
					<a href="<?php echo esc_url( wp_logout_url( esc_url_raw( NY_U::flow_url( $keep_args ) ) ) ); ?>">
						<?php esc_html_e( 'خروج', 'nobat-yar' ); ?>
					</a>
				</div>
			<?php else : ?>
				<div class="ny-userbar">
					<span class="ny-hello"><?php esc_html_e( 'برای رزرو نوبت ابتدا وارد شوید یا ثبت‌نام کنید', 'nobat-yar' ); ?></span>
				</div>
			<?php endif; ?>
		<?php
	}

	/**
	 * بستن div بسته.
	 */
	private static function footer() {
		echo '</div>'; // .ny-wrap
	}

	/**
	 * [ny_doctors]
	 *
	 * @param array $atts اتس.
	 * @return string
	 */
	public static function sc_doctors( $atts = array() ) {
		self::assets();
		$doctors = NY_Doctor::all();
		ob_start();
		self::template(
			'doctors',
			array(
				'doctors'  => $doctors,
				'settings' => NY_U::settings(),
			)
		);
		return (string) ob_get_clean();
	}

	/**
	 * [ny_booking]
	 *
	 * @param array $atts اتس (doctor: شناسه پزشک شروع).
	 * @return string
	 */
	public static function sc_booking( $atts = array() ) {
		$atts = shortcode_atts( array( 'doctor' => 0 ), $atts, 'ny_booking' );

		self::assets();

		$step      = isset( $_GET['ny_step'] ) ? sanitize_key( wp_unslash( $_GET['ny_step'] ) ) : '';
		$doctor_id = isset( $_GET['ny_doctor'] ) ? (int) $_GET['ny_doctor'] : (int) $atts['doctor'];
		$date      = isset( $_GET['ny_date'] ) ? sanitize_text_field( wp_unslash( $_GET['ny_date'] ) ) : '';
		$time      = isset( $_GET['ny_time'] ) ? sanitize_text_field( wp_unslash( $_GET['ny_time'] ) ) : '';
		$tab       = isset( $_GET['ny_tab'] ) ? sanitize_key( wp_unslash( $_GET['ny_tab'] ) ) : '';

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			$date = '';
		}
		if ( $date && ! preg_match( '/^\d{1,2}:\d{2}$/', $time ) ) {
			$time = '';
		}
		if ( $doctor_id && ( ! get_post( $doctor_id ) || 'ny_doctor' !== get_post_type( $doctor_id ) ) ) {
			$doctor_id = 0;
			$date      = '';
			$time      = '';
		}

		ob_start();
		self::header();

		$settings = NY_U::settings();

		if ( 'success' === $step && isset( $_GET['ny_code'] ) ) {
			$code = preg_replace( '/[^0-9A-Za-z]/', '', (string) wp_unslash( $_GET['ny_code'] ) );
			$apt  = NY_Appointment::get_by_code( $code );
			// آدرس موفقیت از رزرو حاوی شناسه‌ی عددی نوبت است (نه کد رهگیری)؛
			// اگر به‌عنوان کد رهگیری یافت نشد، به‌عنوان شناسه‌ی نوبت جست‌وجو می‌شود.
			if ( ! $apt && is_numeric( $code ) ) {
				$apt = NY_Appointment::get( (int) $code );
			}
			$self = ( is_user_logged_in() && $apt && (int) $apt->patient_id === get_current_user_id() )
				|| current_user_can( 'ny_manage_all' )
				|| ( is_user_logged_in() && NY_Receptionist::can_manage_doctor( get_current_user_id(), $apt ? (int) $apt->doctor_id : 0 ) );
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
			$all_slots = NY_Appointment::all_slots( $doctor_id, $date );
			$slots     = array();
			foreach ( $all_slots as $t ) {
				$taken = NY_Appointment::slot_taken( $doctor_id, $date, $t );
				$block = NY_U::slot_block( $doctor_id, $date, $t );
				$past  = NY_U::is_past( $date, $t );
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
			$days = NY_Appointment::upcoming_days( $doctor_id, (int) $settings['days_ahead'] );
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
				'doctors'  => NY_Doctor::all(),
				'settings' => $settings,
			)
		);
		self::footer();
		return (string) ob_get_clean();
	}

	/**
	 * [ny_track]
	 *
	 * @param array $atts اتس.
	 * @return string
	 */
	public static function sc_track( $atts = array() ) {
		self::assets();
		$code  = '';
		$phone = '';
		if ( isset( $_POST['ny_track_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ny_track_nonce'] ) ), 'ny_track' )
			&& isset( $_POST['ny_track_action'] ) && 'search' === $_POST['ny_track_action'] ) {
			$code  = isset( $_POST['ny_track_code'] ) ? sanitize_text_field( wp_unslash( $_POST['ny_track_code'] ) ) : '';
			$phone = isset( $_POST['ny_track_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['ny_track_phone'] ) ) : '';
		}

		$appointments = array();
		$found        = false;
		if ( $code !== '' ) {
			$apt     = NY_Appointment::get_by_code( $code );
			$found   = (bool) $apt;
			if ( $apt ) {
				$appointments[] = $apt;
			}
		} elseif ( $phone !== '' ) {
			$appointments = NY_Appointment::get_by_phone( $phone );
			$found        = ! empty( $appointments );
		}

		$can_view_all = current_user_can( 'ny_manage_all' )
			|| ( is_user_logged_in() && in_array( 'ny_receptionist', (array) wp_get_current_user()->roles, true ) );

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
	 * [ny_my_appointments]
	 *
	 * @param array $atts اتس.
	 * @return string
	 */
	public static function sc_my_appointments( $atts = array() ) {
		self::assets();
		if ( ! is_user_logged_in() ) {
			$login_url  = wp_login_url( esc_url_raw( ny_page_url( 'ny_my_appointments' ) ) );
			$register   = ny_page_url( 'ny_booking' ) . '#ny-auth';
			?>
			<div class="ny-wrap ny-login-notice">
				<h2><?php esc_html_e( 'نوبت‌های من', 'nobat-yar' ); ?></h2>
				<p><?php esc_html_e( 'برای مشاهده‌ی نوبت‌هایتان وارد حساب خود شوید.', 'nobat-yar' ); ?></p>
				<p>
					<a class="ny-btn ny-btn-primary" href="<?php echo esc_url( $login_url ); ?>"><?php esc_html_e( 'ورود', 'nobat-yar' ); ?></a>
					<a class="ny-btn" href="<?php echo esc_url( $register ); ?>"><?php esc_html_e( 'ثبت‌نام', 'nobat-yar' ); ?></a>
				</p>
			</div>
			<?php
			return '';
		}

		$appointments = NY_Appointment::query(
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
	 * [ny_announcements]
	 *
	 * @param array $atts اتس (doctor: شناسه پزشک).
	 * @return string
	 */
	public static function sc_announcements( $atts = array() ) {
		$atts = shortcode_atts( array( 'doctor' => 0 ), $atts, 'ny_announcements' );
		$list = NY_U::announcements_for( (int) $atts['doctor'] );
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
