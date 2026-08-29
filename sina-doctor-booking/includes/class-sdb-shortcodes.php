<?php
/**
 * شورت‌کدها: ویزارد رزرو نوبت، پنل بیمار، پنل منشی.
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس شورت‌کدها.
 */
class SDB_Shortcodes {

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_shortcode( 'sina_doctor_booking', array( $this, 'booking' ) );
		add_shortcode( 'sdb_patient_panel', array( $this, 'patient' ) );
		add_shortcode( 'sdb_secretary_panel', array( $this, 'secretary' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ) );
	}

	/**
	 * بارگذاری دارایی‌ها فقط در صفحاتی که شورت‌کد دارند.
	 */
	public function maybe_enqueue() {
		global $post;
		if ( ! is_singular() || ! $post ) {
			return;
		}
		$content = $post->post_content;

		if ( has_shortcode( $content, 'sina_doctor_booking' ) ) {
			wp_enqueue_style( 'sdb-font' );
			wp_enqueue_style( 'sdb-frontend' );
			wp_enqueue_script( 'sdb-booking' );
			wp_localize_script( 'sdb-booking', 'SDB_BOOK', $this->book_data() );
		}
		if ( has_shortcode( $content, 'sdb_patient_panel' ) ) {
			wp_enqueue_style( 'sdb-font' );
			wp_enqueue_style( 'sdb-frontend' );
			wp_enqueue_script( 'sdb-patient' );
			wp_localize_script( 'sdb-patient', 'SDB_PATIENT', $this->patient_data() );
		}
		if ( has_shortcode( $content, 'sdb_secretary_panel' ) ) {
			if ( is_user_logged_in() && ( current_user_can( 'manage_options' ) || sdb_get_user_doctor_id() ) ) {
				wp_enqueue_style( 'sdb-font' );
				wp_enqueue_style( 'sdb-frontend' );
				wp_enqueue_script( 'sdb-manager' );
				wp_localize_script( 'sdb-manager', 'SDB_MGR', self::manager_data() );
			}
		}
	}

	/**
	 * داده‌های مشترک کاربر جاری برای JS.
	 *
	 * @return array
	 */
	public static function current_user_data() {
		if ( ! is_user_logged_in() ) {
			return null;
		}
		$uid  = get_current_user_id();
		$user = wp_get_current_user();
		return array(
			'name'  => $user->display_name,
			'phone' => get_user_meta( $uid, 'sdb_phone', true ),
			'ncode' => get_user_meta( $uid, 'sdb_national_code', true ),
		);
	}

	/**
	 * داده‌ی ویزارد رزرو برای JS.
	 *
	 * @return array
	 */
	private function book_data() {
		return array(
			'ajax'        => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'sdb_frontend' ),
			'isLogged'    => is_user_logged_in(),
			'user'        => self::current_user_data(),
			'online'      => (bool) ( sdb_setting( 'enable_online_payment' ) && SDB_WooCommerce::available() ),
			'clinicPay'   => (bool) sdb_setting( 'enable_clinic_payment', 1 ),
			'terms'       => (string) sdb_setting( 'booking_terms', '' ),
			'clinic_name' => (string) sdb_setting( 'clinic_name', '' ),
			'panelUrl'    => sdb_page_url( 'patient_page_id' ),
		);
	}

	/**
	 * داده‌ی پنل بیمار برای JS.
	 *
	 * @return array
	 */
	private function patient_data() {
		return array(
			'ajax'     => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'sdb_frontend' ),
			'isLogged' => is_user_logged_in(),
			'user'     => self::current_user_data(),
			'bookUrl'  => sdb_page_url( 'booking_page_id' ),
		);
	}

	/**
	 * داده‌ی پنل منشی/مدیر برای JS (مشترک با پیشخوان).
	 *
	 * @return array
	 */
	public static function manager_data() {
		$data = array(
			'ajax'       => admin_url( 'admin-ajax.php' ),
			'nonce'      => wp_create_nonce( 'sdb_manager' ),
			'canChoose'  => current_user_can( 'manage_options' ),
			'doctorId'   => 0,
			'doctors'    => array(),
			'weekdays'   => array_values( sdb_weekdays() ),
			'payMethods' => array( 'نقدی', 'کارتخوان', 'کارت‌به‌کارت', 'آنلاین' ),
		);
		if ( current_user_can( 'manage_options' ) ) {
			foreach ( (array) SDB_DB::get_doctors() as $d ) {
				$data['doctors'][] = array(
					'id'        => (int) $d->id,
					'name'      => $d->name,
					'specialty' => $d->specialty,
				);
			}
			if ( $data['doctors'] ) {
				$data['doctorId'] = $data['doctors'][0]['id'];
			}
		} else {
			$data['doctorId'] = sdb_get_user_doctor_id();
		}
		return $data;
	}

	/**
	 * اطلاعیه‌های فعال (سراسری + مخصوص یک پزشک).
	 *
	 * @param int $doctor_id شناسه پزشک (۰ = فقط سراسری).
	 * @return array
	 */
	public static function get_announcements( $doctor_id = 0 ) {
		global $wpdb;
		$table = SDB_DB::table( 'announcements' );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT doctor_id, message FROM {$table} WHERE active = 1 AND (doctor_id = 0 OR doctor_id = %d) ORDER BY id DESC LIMIT 10", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $doctor_id
			)
		);
		$items = array();
		foreach ( (array) $rows as $r ) {
			$items[] = array(
				'doctor_id' => (int) $r->doctor_id,
				'message'   => $r->message,
			);
		}
		return $items;
	}

	/**
	 * خروجی HTML اطلاعیه‌ها.
	 *
	 * @param array $items اطلاعیه‌ها.
	 * @return string
	 */
	private static function announcements_html( $items ) {
		if ( ! $items ) {
			return '';
		}
		$out = '<div class="sdb-announcements">';
		foreach ( $items as $item ) {
			$out .= '<div class="sdb-announcement"><span class="sdb-announcement-icon">📢</span> ' . esc_html( $item['message'] ) . '</div>';
		}
		$out .= '</div>';
		return $out;
	}

	/**
	 * نوار پیشرفت مراحل.
	 *
	 * @return string
	 */
	private static function progress_html() {
		$steps = array(
			'۱. انتخاب پزشک',
			'۲. انتخاب روز',
			'۳. انتخاب ساعت',
			'۴. اطلاعات بیمار',
			'۵. پرداخت و تایید',
		);
		$out   = '<ol class="sdb-progress">';
		foreach ( $steps as $i => $label ) {
			$class = 0 === $i ? ' is-active' : '';
			$out  .= '<li class="sdb-progress-step' . $class . '" data-step="' . ( $i + 1 ) . '"><span>' . esc_html( $label ) . '</span></li>';
		}
		$out .= '</ol>';
		return $out;
	}

	/**
	 * شورت‌کد ویزارد رزرو نوبت.
	 *
	 * @return string
	 */
	public function booking() {
		$doctors = SDB_DB::get_doctors( true );
		ob_start();
		?>
		<div class="sdb sdb-booking-wrap" id="sdb-booking" dir="rtl">
			<div class="sdb-clinic-head">
				<h2 class="sdb-title">رزرو نوبت <?php echo esc_html( sdb_setting( 'clinic_name' ) ); ?></h2>
				<?php if ( sdb_setting( 'clinic_phone' ) ) : ?>
					<div class="sdb-clinic-sub">تلفن: <?php echo esc_html( sdb_fa_num( sdb_setting( 'clinic_phone' ) ) ); ?></div>
				<?php endif; ?>
			</div>

			<div id="sdb-global-announce">
				<?php echo self::announcements_html( self::get_announcements( 0 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>

			<?php echo self::progress_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<div class="sdb-steps">
				<!-- مرحله ۱: پزشکان -->
				<section class="sdb-step is-active" data-step="1">
					<?php if ( ! $doctors ) : ?>
						<div class="sdb-empty">هنوز پزشکی ثبت نشده است.</div>
					<?php else : ?>
						<div class="sdb-doctors">
							<?php foreach ( $doctors as $d ) : ?>
								<button type="button" class="sdb-doctor" data-id="<?php echo (int) $d->id; ?>" data-name="<?php echo esc_attr( $d->name ); ?>">
									<span class="sdb-doctor-photo"><img src="<?php echo esc_url( sdb_doctor_photo( $d ) ); ?>" alt="<?php echo esc_attr( $d->name ); ?>"></span>
									<span class="sdb-doctor-name"><?php echo esc_html( $d->name ); ?></span>
									<span class="sdb-doctor-spec"><?php echo esc_html( $d->specialty ); ?></span>
									<span class="sdb-doctor-fee">هزینه رزرو: <?php echo esc_html( sdb_money( sdb_doctor_booking_fee( $d ) ) ); ?></span>
									<span class="sdb-doctor-cta">انتخاب پزشک ←</span>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</section>

				<!-- مرحله ۲: روزها -->
				<section class="sdb-step" data-step="2">
					<div class="sdb-step-head">
						<button type="button" class="sdb-back" data-goto="1">→ بازگشت</button>
						<h3 class="sdb-step-title">روز مورد نظر را انتخاب کنید <span class="sdb-chosen-doctor"></span></h3>
					</div>
					<div id="sdb-doctor-announce"></div>
					<div id="sdb-days" class="sdb-days"></div>
				</section>

				<!-- مرحله ۳: ساعت‌ها -->
				<section class="sdb-step" data-step="3">
					<div class="sdb-step-head">
						<button type="button" class="sdb-back" data-goto="2">→ بازگشت</button>
						<h3 class="sdb-step-title">ساعت مورد نظر را انتخاب کنید <span class="sdb-chosen-day"></span></h3>
					</div>
					<div id="sdb-slots" class="sdb-slots"></div>
				</section>

				<!-- مرحله ۴: اطلاعات بیمار / ورود -->
				<section class="sdb-step" data-step="4">
					<div class="sdb-step-head">
						<button type="button" class="sdb-back" data-goto="3">→ بازگشت</button>
						<h3 class="sdb-step-title">اطلاعات بیمار</h3>
					</div>
					<div id="sdb-auth-area"></div>
					<form id="sdb-patient-form" class="sdb-form" style="display:none">
						<label>نام و نام خانوادگی <input type="text" name="name" required></label>
						<label>شماره موبایل <input type="tel" name="phone" inputmode="numeric" placeholder="09123456789" required></label>
						<label>کد ملی (اختیاری) <input type="text" name="ncode" inputmode="numeric" maxlength="10" placeholder="0012345678"></label>
					</form>
				</section>

				<!-- مرحله ۵: خلاصه و پرداخت -->
				<section class="sdb-step" data-step="5">
					<div class="sdb-step-head">
						<button type="button" class="sdb-back" data-goto="4">→ بازگشت</button>
						<h3 class="sdb-step-title">بازبینی و پرداخت</h3>
					</div>
					<div id="sdb-summary"></div>
				</section>

				<!-- مرحله پایانی: کد رهگیری -->
				<section class="sdb-step" data-step="6">
					<div id="sdb-success"></div>
				</section>
			</div>
			<div id="sdb-toast" class="sdb-toast" role="status"></div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * شورت‌کد پنل بیمار.
	 *
	 * @return string
	 */
	public function patient() {
		ob_start();
		?>
		<div class="sdb sdb-patient-wrap" id="sdb-patient" dir="rtl">
			<div id="sdb-patient-auth"></div>
			<div id="sdb-patient-panel" style="display:none">
				<div class="sdb-panel-head">
					<h2 class="sdb-title">نوبت‌های من</h2>
					<div class="sdb-panel-head-actions">
						<span id="sdb-patient-hello"></span>
						<a href="<?php echo esc_url( wp_logout_url( get_permalink() ) ); ?>" class="sdb-link">خروج</a>
					</div>
				</div>
				<div class="sdb-tabs">
					<button type="button" class="sdb-tab is-active" data-tab="appointments">نوبت‌های من</button>
					<button type="button" class="sdb-tab" data-tab="profile">حساب کاربری</button>
				</div>
				<div class="sdb-tab-body" data-tab="appointments">
					<div id="sdb-my-appointments"></div>
				</div>
				<div class="sdb-tab-body" data-tab="profile" style="display:none">
					<form id="sdb-profile-form" class="sdb-form sdb-box">
						<h3>ویرایش اطلاعات</h3>
						<label>نام و نام خانوادگی <input type="text" name="name"></label>
						<label>کد ملی <input type="text" name="ncode" inputmode="numeric" maxlength="10"></label>
						<button type="submit" class="sdb-btn">ذخیره</button>
					</form>
					<form id="sdb-password-form" class="sdb-form sdb-box">
						<h3>تغییر رمز عبور</h3>
						<label>رمز فعلی <input type="password" name="current" required></label>
						<label>رمز جدید <input type="password" name="new" minlength="6" required></label>
						<button type="submit" class="sdb-btn">تغییر رمز</button>
					</form>
				</div>
			</div>
			<div id="sdb-toast" class="sdb-toast" role="status"></div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * شورت‌کد پنل منشی.
	 *
	 * @return string
	 */
	public function secretary() {
		if ( ! is_user_logged_in() ) {
			$login_url = wp_login_url( get_permalink() );
			return '<div class="sdb sdb-box" dir="rtl"><h3>پنل منشی</h3><p>برای ورود به پنل، ابتدا وارد حساب کاربری شوید.</p><p><a class="sdb-btn" href="' . esc_url( $login_url ) . '">ورود</a></p></div>';
		}
		if ( ! current_user_can( 'manage_options' ) && ! sdb_get_user_doctor_id() ) {
			return '<div class="sdb sdb-box" dir="rtl"><h3>پنل منشی</h3><p>حساب شما به هیچ پزشکی متصل نیست. لطفاً مدیر سایت از بخش «نوبت‌دهی ← منشی‌ها» حساب شما را به پزشک مربوطه متصل کند.</p></div>';
		}
		return self::manager_skeleton();
	}

	/**
	 * اسکلت HTML پنل مدیریت نوبت‌ها (مشترک بین فرانت‌اند و پیشخوان).
	 *
	 * @return string
	 */
	public static function manager_skeleton() {
		ob_start();
		?>
		<div class="sdb sdb-manager-wrap" id="sdb-manager" dir="rtl">
			<div class="sdb-panel-head">
				<h2 class="sdb-title">پنل مدیریت نوبت‌ها <span id="sdb-mgr-doctor-name"></span></h2>
				<div class="sdb-panel-head-actions">
					<select id="sdb-mgr-doctor" style="display:none"></select>
				</div>
			</div>
			<div class="sdb-stats" id="sdb-mgr-stats"></div>
			<div class="sdb-tabs">
				<button type="button" class="sdb-tab is-active" data-tab="appointments">نوبت‌ها</button>
				<button type="button" class="sdb-tab" data-tab="add">افزودن نوبت</button>
				<button type="button" class="sdb-tab" data-tab="services">خدمات و قیمت‌ها</button>
				<button type="button" class="sdb-tab" data-tab="schedule">برنامه‌ی هفتگی</button>
				<button type="button" class="sdb-tab" data-tab="news">اطلاعیه و تعطیلی</button>
			</div>

			<!-- نوبت‌ها -->
			<div class="sdb-tab-body" data-tab="appointments">
				<div class="sdb-toolbar">
					<button type="button" id="sdb-prev-day" class="sdb-btn sdb-btn-light" title="روز قبل">⇦</button>
					<input type="date" id="sdb-date">
					<button type="button" id="sdb-next-day" class="sdb-btn sdb-btn-light" title="روز بعد">⇨</button>
					<button type="button" id="sdb-today" class="sdb-btn sdb-btn-light">امروز</button>
					<select id="sdb-scope">
						<option value="day">همان روز</option>
						<option value="week">هفته‌ی جاری</option>
						<option value="upcoming">از امروز به‌بعد</option>
						<option value="all">همه</option>
					</select>
					<select id="sdb-status-filter">
						<option value="">همه‌ی وضعیت‌ها</option>
						<option value="booked">رزرو شده</option>
						<option value="visited">ویزیت شده</option>
						<option value="pending">در انتظار پرداخت</option>
						<option value="cancelled">لغو شده</option>
					</select>
					<input type="search" id="sdb-search" placeholder="جستجو: نام، موبایل، کد رهگیری">
					<button type="button" id="sdb-refresh" class="sdb-btn sdb-btn-light">↻ تازه‌سازی</button>
				</div>
				<div id="sdb-mgr-date-title" class="sdb-mgr-date-title"></div>
				<div id="sdb-mgr-appointments"></div>
			</div>

			<!-- افزودن نوبت -->
			<div class="sdb-tab-body" data-tab="add" style="display:none">
				<div class="sdb-box">
					<h3>افزودن نوبت جدید</h3>
					<div class="sdb-grid-2">
						<label>تاریخ <input type="date" id="sdb-add-date"></label>
						<div class="sdb-form-actions-inline">
							<button type="button" id="sdb-add-load" class="sdb-btn sdb-btn-light">نمایش ساعت‌ها</button>
						</div>
					</div>
					<div id="sdb-add-slots" class="sdb-slots"></div>
					<form id="sdb-add-form" class="sdb-form" style="display:none">
						<div class="sdb-selected-slot"></div>
						<label>شماره موبایل بیمار <input type="tel" name="patient_phone" inputmode="numeric" placeholder="09123456789" required></label>
						<label>نام و نام خانوادگی بیمار <input type="text" name="patient_name" required></label>
						<label>کد ملی (اختیاری) <input type="text" name="patient_ncode" inputmode="numeric" maxlength="10"></label>
						<label class="sdb-checkbox"><input type="checkbox" name="force"> در صورت پر بودن ساعت، باز هم ثبت شود (اضطراری)</label>
						<button type="submit" class="sdb-btn">ثبت نوبت</button>
					</form>
				</div>
			</div>

			<!-- خدمات -->
			<div class="sdb-tab-body" data-tab="services" style="display:none">
				<div class="sdb-box">
					<h3>خدمات پزشک و قیمت‌ها <span id="sdb-visit-price-hint"></span></h3>
					<form id="sdb-service-form" class="sdb-form sdb-inline-form">
						<input type="hidden" name="id" value="0">
						<input type="text" name="title" placeholder="عنوان خدمت (مثلاً سونوگرافی)" required>
						<input type="text" name="price" inputmode="numeric" placeholder="قیمت (تومان)" required>
						<label class="sdb-checkbox"><input type="checkbox" name="active" checked> فعال</label>
						<button type="submit" class="sdb-btn">ذخیره خدمت</button>
						<button type="button" id="sdb-service-cancel" class="sdb-btn sdb-btn-light" style="display:none">انصراف</button>
					</form>
					<div id="sdb-services-list"></div>
				</div>
			</div>

			<!-- برنامه‌ی هفتگی -->
			<div class="sdb-tab-body" data-tab="schedule" style="display:none">
				<div class="sdb-box">
					<h3>روزها و ساعت‌های نوبت‌دهی هفتگی</h3>
					<form id="sdb-schedule-form" class="sdb-form sdb-inline-form">
						<input type="hidden" name="id" value="0">
						<select name="weekday"></select>
						<label>از <input type="time" name="start_time" required></label>
						<label>تا <input type="time" name="end_time" required></label>
						<label>هر <input type="number" name="slot_length" min="5" max="120" value="20" style="width:70px"> دقیقه</label>
						<label class="sdb-checkbox"><input type="checkbox" name="active" checked> فعال</label>
						<button type="submit" class="sdb-btn">ذخیره برنامه</button>
						<button type="button" id="sdb-schedule-cancel" class="sdb-btn sdb-btn-light" style="display:none">انصراف</button>
					</form>
					<div id="sdb-schedules-list"></div>
				</div>
			</div>

			<!-- اطلاعیه و تعطیلی -->
			<div class="sdb-tab-body" data-tab="news" style="display:none">
				<div class="sdb-box">
					<h3>اطلاعیه‌های پزشک</h3>
					<form id="sdb-announce-form" class="sdb-form sdb-inline-form">
						<input type="hidden" name="id" value="0">
						<input type="text" name="message" placeholder="مثلاً: دکتر روز پنجشنبه در کنگره هستند." class="sdb-grow" required>
						<label class="sdb-checkbox"><input type="checkbox" name="active" checked> فعال</label>
						<button type="submit" class="sdb-btn">ثبت</button>
					</form>
					<div id="sdb-announce-list"></div>
				</div>
				<div class="sdb-box">
					<h3>روزهای تعطیل / مسدود</h3>
					<p class="sdb-desc">در این روزها نوبت‌دهی انجام نمی‌شود و دلیل آن به بیمار نمایش داده می‌شود.</p>
					<form id="sdb-block-form" class="sdb-form sdb-inline-form">
						<input type="date" name="day" required>
						<input type="text" name="reason" placeholder="دلیل (مثلاً مأموریت درمانی)" class="sdb-grow">
						<button type="submit" class="sdb-btn">افزودن</button>
					</form>
					<div id="sdb-block-list"></div>
				</div>
			</div>

			<!-- پنجره‌ها -->
			<div class="sdb-modal" id="sdb-modal" style="display:none">
				<div class="sdb-modal-box">
					<button type="button" class="sdb-modal-close" id="sdb-modal-close">×</button>
					<div id="sdb-modal-content"></div>
				</div>
			</div>
			<div id="sdb-toast" class="sdb-toast" role="status"></div>
		</div>
		<?php
		return ob_get_clean();
	}
}
