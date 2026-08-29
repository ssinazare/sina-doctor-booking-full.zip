<?php
/**
 * پنل مدیریت: منو، نوبت‌ها، اطلاعیه‌ها، تنظیمات.
 * (بخش‌های جدول و فرم‌ها با پنل منشی به‌اشتراک می‌روند.)
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SDB_Admin
 */
class SDB_Admin {

	/**
	 * راه‌اندازی هوک‌ها.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menus' ) );
		add_action( 'admin_post_sdb_save_appointment', array( __CLASS__, 'save_appointment' ) );
		add_action( 'admin_post_sdb_settle', array( __CLASS__, 'settle_appointment' ) );
		add_action( 'admin_post_sdb_announcement_add', array( __CLASS__, 'save_announcement' ) );
		add_action( 'admin_post_sdb_announcement_delete', array( __CLASS__, 'delete_announcement' ) );
		add_action( 'admin_post_sdb_settings_save', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_post_sdb_appointment_status', array( __CLASS__, 'quick_status' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * منوهای مدیر.
	 */
	public static function menus() {
		if ( ! current_user_can( 'sdb_manage_all' ) ) {
			return;
		}
		add_menu_page(
			__( 'نوبت‌دهی سینا', 'sdb' ),
			__( 'نوبت‌دهی', 'sdb' ),
			'sdb_manage_all',
			'sdb_main',
			array( __CLASS__, 'screen_overview' ),
			'dashicons-calendar-alt',
			26
		);
		add_submenu_page( 'sdb_main', __( 'نمای کلی', 'sdb' ), __( 'نمای کلی', 'sdb' ), 'sdb_manage_all', 'sdb_main', array( __CLASS__, 'screen_overview' ) );
		add_submenu_page( 'sdb_main', __( 'پزشکان', 'sdb' ), __( 'پزشکان', 'sdb' ), 'edit_posts', 'edit.php?post_type=sdb_doctor' );
		add_submenu_page( 'sdb_main', __( 'نوبت‌ها', 'sdb' ), __( 'نوبت‌ها', 'sdb' ), 'sdb_manage_all', 'sdb_appointments', array( __CLASS__, 'screen_appointments' ) );
		add_submenu_page( 'sdb_main', __( 'اطلاعیه‌ها', 'sdb' ), __( 'اطلاعیه‌ها', 'sdb' ), 'sdb_manage_all', 'sdb_announcements_page', array( __CLASS__, 'screen_announcements' ) );
		add_submenu_page( 'sdb_main', __( 'تنظیمات', 'sdb' ), __( 'تنظیمات', 'sdb' ), 'sdb_manage_all', 'sdb_settings_page', array( __CLASS__, 'screen_settings' ) );
	}

	/**
	 * استایل/اسکریپت صفحات پنل.
	 *
	 * @param string $hook صفحه.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( $hook, 'sdb_' ) && 'toplevel_page_sdb_main' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'sdb-admin', SDB_PLUGIN_URL . 'assets/css/sdb-admin.css', array(), SDB_VERSION );
		wp_enqueue_script( 'sdb-admin', SDB_PLUGIN_URL . 'assets/js/sdb-admin.js', array( 'jquery' ), SDB_VERSION, true );
		wp_localize_script(
			'sdb-admin',
			'sdbAdmin',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'confirm' => __( 'آیا مطمئن هستید؟', 'sdb' ),
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * صفحه‌ی نمای کلی
	 * ------------------------------------------------------------------ */

	/**
	 * نمای کلی.
	 */
	public static function screen_overview() {
		$counts     = SDB_Appointment::counts();
		$today      = date( 'Y-m-d', current_time( 'timestamp' ) );
		$today_cnt  = SDB_Appointment::count( array( 'date' => $today ) );
		$doctors    = SDB_Doctor::all();
		$recent     = SDB_Appointment::query( array( 'per_page' => 10 ) );
		$admin_url  = admin_url( 'admin.php?page=sdb_appointments' );
		?>
		<div class="wrap sdb-admin-wrap">
			<h1><?php esc_html_e( 'نوبت‌دهی سینا — نمای کلی', 'sdb' ); ?></h1>
			<div class="sdb-cards">
				<a class="sdb-card" href="<?php echo esc_url( $admin_url . '&sdb_date=' . $today ); ?>">
					<span class="sdb-card-num"><?php echo esc_html( SDB_U::fa_num( $today_cnt ) ); ?></span>
					<span class="sdb-card-label"><?php esc_html_e( 'نوبت‌های امروز', 'sdb' ); ?></span>
				</a>
				<a class="sdb-card" href="<?php echo esc_url( $admin_url . '&sdb_status=pending' ); ?>">
					<span class="sdb-card-num"><?php echo esc_html( SDB_U::fa_num( $counts['pending'] ) ); ?></span>
					<span class="sdb-card-label"><?php esc_html_e( 'در انتظار پرداخت', 'sdb' ); ?></span>
				</a>
				<a class="sdb-card" href="<?php echo esc_url( $admin_url . '&sdb_status=confirmed' ); ?>">
					<span class="sdb-card-num"><?php echo esc_html( SDB_U::fa_num( $counts['confirmed'] ) ); ?></span>
					<span class="sdb-card-label"><?php esc_html_e( 'تأیید شده', 'sdb' ); ?></span>
				</a>
				<a class="sdb-card" href="<?php echo esc_url( $admin_url . '&sdb_status=completed' ); ?>">
					<span class="sdb-card-num"><?php echo esc_html( SDB_U::fa_num( $counts['completed'] ) ); ?></span>
					<span class="sdb-card-label"><?php esc_html_e( 'انجام شده', 'sdb' ); ?></span>
				</a>
				<div class="sdb-card">
					<span class="sdb-card-num"><?php echo esc_html( SDB_U::fa_num( count( $doctors ) ) ); ?></span>
					<span class="sdb-card-label"><?php esc_html_e( 'پزشکان', 'sdb' ); ?></span>
				</div>
			</div>

			<h2><?php esc_html_e( 'آخرین نوبت‌ها', 'sdb' ); ?></h2>
			<?php
			SDB_Admin::render_table(
				array(
					'appointments' => $recent,
					'pagination'   => null,
					'base'         => $admin_url,
					'compact'      => true,
				)
			);
			?>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * صفحه‌ی نوبت‌ها
	 * ------------------------------------------------------------------ */

	/**
	 * صفحه‌ی نوبت‌ها (فیلتر + جدول یا فرم افزودن/ویرایش/تسویه).
	 */
	public static function screen_appointments() {
		// منشی هم از همین صفحه استفاده می‌کند.
		$is_receptionist = ! current_user_can( 'sdb_manage_all' );

		$doctors = $is_receptionist ? SDB_Receptionist::my_doctors( get_current_user_id() ) : SDB_Doctor::all();
		if ( empty( $doctors ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'نوبت‌ها', 'sdb' ) . '</h1><p>';
			echo $is_receptionist
				? esc_html__( 'هنوز به شما پزشکی واگذار نشده است. از بخش «پزشکان» در پنل مدیریت، منشی‌های مسئول را انتخاب کنید.', 'sdb' )
				: esc_html__( 'هنوز پزشکی ثبت نشده است؛ ابتدا از بخش «پزشکان» پزشک اضافه کنید.', 'sdb' );
			echo '</p></div>';
			return;
		}

		$action = isset( $_GET['sdb_action'] ) ? sanitize_key( wp_unslash( $_GET['sdb_action'] ) ) : '';
		$id     = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;

		$base_url = $is_receptionist
			? admin_url( 'admin.php?page=sdb_rp_appointments' )
			: admin_url( 'admin.php?page=sdb_appointments' );

		if ( 'add' === $action ) {
			echo '<div class="wrap sdb-admin-wrap">';
			self::render_appointment_form( null, $doctors, $base_url, $is_receptionist );
			echo '</div>';
			return;
		}

		if ( 'edit' === $action && $id ) {
			$apt = SDB_Appointment::get( $id );
			if ( $apt && self::user_can_manage_doctor( (int) $apt->doctor_id ) ) {
				echo '<div class="wrap sdb-admin-wrap">';
				self::render_appointment_form( $apt, $doctors, $base_url, $is_receptionist );
				echo '</div>';
				return;
			}
			wp_safe_redirect( $base_url );
			exit;
		}

		if ( 'settle' === $action && $id ) {
			$apt = SDB_Appointment::get( $id );
			if ( $apt && self::user_can_manage_doctor( (int) $apt->doctor_id ) ) {
				echo '<div class="wrap sdb-admin-wrap">';
				self::render_settle_form( $apt, $base_url );
				echo '</div>';
				return;
			}
			wp_safe_redirect( $base_url );
			exit;
		}

		// جدول.
		$f = array(
			'per_page' => 30,
			'page'     => isset( $_GET['paged'] ) ? (int) $_GET['paged'] : 1,
		);
		if ( $is_receptionist ) {
			$ids  = array();
			foreach ( $doctors as $d ) {
				$ids[] = (int) $d->ID;
			}
			$f['doctor_ids'] = $ids;
		} elseif ( isset( $_GET['sdb_doctor'] ) && $_GET['sdb_doctor'] ) {
			$f['doctor_id'] = (int) $_GET['sdb_doctor'];
		}
		if ( isset( $_GET['sdb_status'] ) && $_GET['sdb_status'] && 'all' !== $_GET['sdb_status'] ) {
			$f['status'] = sanitize_key( wp_unslash( $_GET['sdb_status'] ) );
		}
		if ( isset( $_GET['sdb_date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['sdb_date'] ) ) {
			$f['date'] = sanitize_text_field( wp_unslash( $_GET['sdb_date'] ) );
		}
		if ( isset( $_GET['sdb_search'] ) && $_GET['sdb_search'] !== '' ) {
			$f['search'] = sanitize_text_field( wp_unslash( $_GET['sdb_search'] ) );
		}

		$appointments = SDB_Appointment::query( $f );
		$total        = SDB_Appointment::count( $f );
		$pages        = max( 1, (int) ceil( $total / $f['per_page'] ) );

		$flash = SDB_U::get_flash();
		?>
		<div class="wrap sdb-admin-wrap">
			<h1><?php echo $is_receptionist ? esc_html__( 'پنل منشی — نوبت‌ها', 'sdb' ) : esc_html__( 'نوبت‌ها', 'sdb' ); ?></h1>

			<?php if ( $flash[1] !== '' ) : ?>
				<div class="notice notice-<?php echo 'error' === $flash[0] ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $flash[1] ); ?></p></div>
			<?php endif; ?>

			<div class="sdb-toolbar">
				<a class="button button-primary" href="<?php echo esc_url( add_query_arg( 'sdb_action', 'add', $base_url ) ); ?>">
					+ <?php esc_html_e( 'افزودن نوبت', 'sdb' ); ?>
				</a>
				<form class="sdb-filters" method="get">
					<input type="hidden" name="page" value="<?php echo esc_attr( $is_receptionist ? 'sdb_rp_appointments' : 'sdb_appointments' ); ?>">
					<?php if ( ! $is_receptionist ) : ?>
						<select name="sdb_doctor">
							<option value=""><?php esc_html_e( 'همه‌ی پزشکان', 'sdb' ); ?></option>
							<?php foreach ( SDB_Doctor::all() as $d ) : ?>
								<option value="<?php echo (int) $d->ID; ?>" <?php selected( isset( $f['doctor_id'] ) && $f['doctor_id'] === (int) $d->ID ); ?>><?php echo esc_html( get_the_title( $d ) ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
					<select name="sdb_status">
						<option value=""><?php esc_html_e( 'همه‌ی وضعیت‌ها', 'sdb' ); ?></option>
						<?php foreach ( SDB_U::statuses() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( isset( $f['status'] ) && $f['status'] === $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<input type="date" name="sdb_date" value="<?php echo esc_attr( isset( $f['date'] ) ? $f['date'] : '' ); ?>">
					<input type="text" name="sdb_search" value="<?php echo esc_attr( isset( $f['search'] ) ? $f['search'] : '' ); ?>" placeholder="<?php esc_attr_e( 'جست‌وجو: نام، تلفن، کد', 'sdb' ); ?>">
					<button class="button"><?php esc_html_e( 'فیلتر', 'sdb' ); ?></button>
					<?php if ( ! $is_receptionist && ( isset( $_GET['sdb_doctor'] ) || isset( $_GET['sdb_status'] ) || isset( $_GET['sdb_date'] ) || isset( $_GET['sdb_search'] ) ) ) : ?>
						<a class="button" href="<?php echo esc_url( $base_url ); ?>"><?php esc_html_e( 'پاک‌کردن', 'sdb' ); ?></a>
					<?php endif; ?>
				</form>
			</div>

			<?php
			self::render_table(
				array(
					'appointments' => $appointments,
					'pagination'   => array(
						'page'  => $f['page'],
						'pages' => $pages,
						'base'  => $base_url,
					),
					'base'      => $base_url,
					'is_receptionist' => $is_receptionist,
				)
			);
			?>
		</div>
		<?php
	}

	/**
	 * آیا کاربر فعلی می‌تواند روی این پزشک کار کند؟
	 *
	 * @param int $doctor_id شناسه.
	 * @return bool
	 */
	public static function user_can_manage_doctor( $doctor_id ) {
		if ( current_user_can( 'sdb_manage_all' ) ) {
			return true;
		}
		return SDB_Receptionist::can_manage_doctor( get_current_user_id(), (int) $doctor_id );
	}

	/**
	 * رندر جدول نوبت‌ها (مشترک با پنل منشی).
	 *
	 * @param array $args {appointments, pagination, base, compact, is_receptionist}.
	 */
	public static function render_table( $args ) {
		$appointments = $args['appointments'];
		$base         = isset( $args['base'] ) ? $args['base'] : admin_url( 'admin.php?page=sdb_appointments' );
		$compact      = ! empty( $args['compact'] );

		if ( empty( $appointments ) ) {
			echo '<table class="widefat"><tbody><tr><td>' . esc_html__( 'نوبتی یافت نشد.', 'sdb' ) . '</td></tr></tbody></table>';
			return;
		}
		?>
		<table class="widefat sdb-apt-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'کد رهگیری', 'sdb' ); ?></th>
					<?php if ( ! $compact ) : ?>
						<th><?php esc_html_e( 'پزشک', 'sdb' ); ?></th>
					<?php endif; ?>
					<th><?php esc_html_e( 'بیمار', 'sdb' ); ?></th>
					<th><?php esc_html_e( 'تاریخ', 'sdb' ); ?></th>
					<th><?php esc_html_e( 'ساعت', 'sdb' ); ?></th>
					<th><?php esc_html_e( 'پیش‌پرداخت', 'sdb' ); ?></th>
					<th><?php esc_html_e( 'وضعیت', 'sdb' ); ?></th>
					<th><?php esc_html_e( 'عملیات', 'sdb' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $appointments as $apt ) : ?>
					<tr class="sdb-status-row-<?php echo esc_attr( $apt->status ); ?>">
						<td><code dir="ltr"><?php echo esc_html( $apt->tracking_code ); ?></code></td>
						<?php if ( ! $compact ) : ?>
							<td><?php echo esc_html( get_the_title( (int) $apt->doctor_id ) ); ?></td>
						<?php endif; ?>
						<td>
							<div class="sdb-apt-name"><?php echo esc_html( $apt->patient_name ); ?></div>
							<div class="sdb-apt-phone" dir="ltr"><?php echo esc_html( $apt->patient_phone ); ?></div>
						</td>
						<td><?php echo esc_html( SDB_U::fa_date( $apt->appointment_date ) ); ?></td>
						<td dir="ltr"><?php echo esc_html( SDB_U::fa_time( $apt->appointment_time ) ); ?></td>
						<td>
							<?php
							if ( $apt->paid ) {
								echo '<span class="sdb-paid">' . esc_html__( 'پرداخت شده', 'sdb' ) . '</span>';
							} elseif ( (int) $apt->deposit_amount > 0 ) {
								echo esc_html( SDB_U::fa_price( $apt->deposit_amount ) );
							} else {
								echo '—';
							}
							?>
						</td>
						<td><span class="sdb-badge sdb-badge-<?php echo esc_attr( $apt->status ); ?>"><?php echo esc_html( SDB_U::status_label( $apt->status ) ); ?></span></td>
						<td class="sdb-apt-actions">
							<?php if ( self::user_can_manage_doctor( (int) $apt->doctor_id ) ) : ?>
								<a class="button button-small" href="<?php echo esc_url( add_query_arg(
									array(
										'sdb_action' => 'edit',
										'id'         => (int) $apt->id,
									),
									$base
								) ); ?>"><?php esc_html_e( 'ویرایش', 'sdb' ); ?></a>
								<?php if ( 'completed' !== $apt->status ) : ?>
									<a class="button button-small" href="<?php echo esc_url( add_query_arg(
										array(
											'sdb_action' => 'settle',
											'id'         => (int) $apt->id,
										),
										$base
									) ); ?>"><?php esc_html_e( 'تسویه و خدمات', 'sdb' ); ?></a>
								<?php endif; ?>
								<?php if ( in_array( $apt->status, array( 'pending', 'confirmed' ), true ) ) : ?>
									<form class="sdb-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
										onsubmit="return confirm('<?php echo esc_js( __( 'این نوبت لغو شود؟', 'sdb' ) ); ?>');">
										<input type="hidden" name="action" value="sdb_appointment_status">
										<input type="hidden" name="apt_id" value="<?php echo (int) $apt->id; ?>">
										<input type="hidden" name="status" value="cancelled">
										<input type="hidden" name="back" value="<?php echo esc_attr( $base ); ?>">
										<?php wp_nonce_field( 'sdb_apt_status' ); ?>
										<button class="button button-small" type="submit"><?php esc_html_e( 'لغو', 'sdb' ); ?></button>
									</form>
								<?php elseif ( 'cancelled' === $apt->status ) : ?>
									<form class="sdb-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="sdb_appointment_status">
										<input type="hidden" name="apt_id" value="<?php echo (int) $apt->id; ?>">
										<input type="hidden" name="status" value="confirmed">
										<input type="hidden" name="back" value="<?php echo esc_attr( $base ); ?>">
										<?php wp_nonce_field( 'sdb_apt_status' ); ?>
										<button class="button button-small" type="submit"><?php esc_html_e( 'بازیابی', 'sdb' ); ?></button>
									</form>
								<?php endif; ?>
							<?php endif; ?>
							<a class="button button-small" href="<?php echo esc_url( sdb_print_url( 'appointment', (int) $apt->id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'چاپ', 'sdb' ); ?></a>
							<?php if ( 'completed' === $apt->status && (int) $apt->total_amount > 0 ) : ?>
								<a class="button button-small" href="<?php echo esc_url( sdb_print_url( 'receipt', (int) $apt->id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'فاکتور', 'sdb' ); ?></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		if ( ! empty( $args['pagination'] ) && $args['pagination']['pages'] > 1 ) {
			$p = $args['pagination'];
			for ( $i = 1; $i <= $p['pages']; $i++ ) {
				$url = add_query_arg( array( 'paged' => $i ), $p['base'] );
				echo '<a class="page-numbers ' . ( $i === $p['page'] ? 'current' : '' ) . '" href="' . esc_url( $url ) . '">' . (int) $i . '</a> ';
			}
		}
	}

	/**
	 * فرم افزودن/ویرایش نوبت.
	 *
	 * @param object|null $apt         نوبت (null = جدید).
	 * @param WP_Post[]   $doctors     پزشکان مجاز.
	 * @param string      $base_url    آدرس بازگشت.
	 * @param bool        $is_receptionist منشی است؟
	 */
	public static function render_appointment_form( $apt, $doctors, $base_url, $is_receptionist = false ) {
		$is_new   = ! $apt;
		$doctor_id = $is_new ? 0 : (int) $apt->doctor_id;
		$date      = $is_new ? '' : $apt->appointment_date;
		$time      = $is_new ? '' : $apt->appointment_time;
		$services  = array();
		foreach ( $doctors as $d ) {
			$services[ $d->ID ] = $d;
		}
		?>
		<h1><?php echo $is_new ? esc_html__( 'افزودن نوبت', 'sdb' ) : esc_html__( 'ویرایش نوبت #' . (int) $apt->id, 'sdb' ); ?></h1>
		<p>
			<a class="button" href="<?php echo esc_url( $base_url ); ?>">← <?php esc_html_e( 'بازگشت به لیست', 'sdb' ); ?></a>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sdb-form-admin">
			<input type="hidden" name="action" value="sdb_save_appointment">
			<input type="hidden" name="apt_id" value="<?php echo $is_new ? 0 : (int) $apt->id; ?>">
			<input type="hidden" name="base_url" value="<?php echo esc_attr( $base_url ); ?>">
			<?php wp_nonce_field( 'sdb_save_appointment' ); ?>

			<table class="form-table">
				<tr>
					<th><label for="f_doctor"><?php esc_html_e( 'پزشک *', 'sdb' ); ?></label></th>
					<td>
						<select name="doctor_id" id="f_doctor" class="sdb-doctor-select">
							<option value=""><?php esc_html_e( 'انتخاب کنید…', 'sdb' ); ?></option>
							<?php foreach ( $doctors as $d ) : ?>
								<option value="<?php echo (int) $d->ID; ?>" <?php selected( $doctor_id, (int) $d->ID ); ?>><?php echo esc_html( get_the_title( $d ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="f_date"><?php esc_html_e( 'تاریخ *', 'sdb' ); ?></label></th>
					<td><input type="date" name="appointment_date" id="f_date" value="<?php echo esc_attr( $date ); ?>" class="sdb-date-input"></td>
				</tr>
				<tr>
					<th><label for="f_time"><?php esc_html_e( 'ساعت *', 'sdb' ); ?></label></th>
					<td>
						<select name="appointment_time" id="f_time" class="sdb-time-select">
							<?php if ( $time && $is_new ) : ?>
								<option value="<?php echo esc_attr( $time ); ?>"><?php echo esc_html( $time ); ?></option>
							<?php elseif ( $time ) : ?>
								<option value="<?php echo esc_attr( $time ); ?>"><?php echo esc_html( $time ); ?> (<?php esc_html_e( 'وضعیت فعلی', 'sdb' ); ?>)</option>
							<?php endif; ?>
						</select>
						<span class="description"><?php esc_html_e( 'پس از انتخاب پزشک و تاریخ، ساعت‌های خالی بارگذاری می‌شود.', 'sdb' ); ?></span>
					</td>
				</tr>
				<tr>
					<th><label for="f_name"><?php esc_html_e( 'نام بیمار *', 'sdb' ); ?></label></th>
					<td><input type="text" name="patient_name" id="f_name" class="regular-text" value="<?php echo $apt ? esc_attr( $apt->patient_name ) : ''; ?>" required></td>
				</tr>
				<tr>
					<th><label for="f_phone"><?php esc_html_e( 'تلفن بیمار', 'sdb' ); ?></label></th>
					<td><input type="text" name="patient_phone" id="f_phone" class="regular-text" value="<?php echo $apt ? esc_attr( $apt->patient_phone ) : ''; ?>" dir="ltr"></td>
				</tr>
				<tr>
					<th><label for="f_status"><?php esc_html_e( 'وضعیت', 'sdb' ); ?></label></th>
					<td>
						<select name="status" id="f_status">
							<?php
							$current_status = $apt ? $apt->status : 'confirmed';
							foreach ( SDB_U::statuses() as $key => $label ) :
								if ( 'completed' === $key && $is_new ) {
									continue;
								}
								?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current_status, $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="f_deposit"><?php esc_html_e( 'پیش‌پرداخت (تومان)', 'sdb' ); ?></label></th>
					<td><input type="number" name="deposit_amount" id="f_deposit" min="0" step="1000" value="<?php echo $apt ? (int) $apt->deposit_amount : (int) SDB_U::settings()['deposit']; ?>"></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'پرداخت شده؟', 'sdb' ); ?></th>
					<td><label><input type="checkbox" name="paid" value="1" <?php checked( $apt ? (int) $apt->paid : 0 ); ?>> <?php esc_html_e( 'بله، پرداخت شده است', 'sdb' ); ?></label></td>
				</tr>
				<tr>
					<th><label for="f_notes"><?php esc_html_e( 'یادداشت', 'sdb' ); ?></label></th>
					<td><textarea name="notes" id="f_notes" class="large-text" rows="3"><?php echo $apt ? esc_textarea( (string) $apt->notes ) : ''; ?></textarea></td>
				</tr>
			</table>

			<?php submit_button( $is_new ? __( 'ثبت نوبت', 'sdb' ) : __( 'ذخیره‌ی تغییرات', 'sdb' ) ); ?>
		</form>
		<?php
	}

	/**
	 * فرم تسویه و ثبت خدمات (بعد از مراجعه‌ی بیمار).
	 *
	 * @param object $apt      نوبت.
	 * @param string $base_url آدرس بازگشت.
	 */
	public static function render_settle_form( $apt, $base_url ) {
		$doctor_id  = (int) $apt->doctor_id;
		$services   = SDB_Doctor::services( $doctor_id );
		$visit      = SDB_Doctor::price( $doctor_id );
		$saved      = $apt->services ? json_decode( (string) $apt->services, true ) : array();
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$existing = array();
		foreach ( $saved as $s ) {
			$key = trim( (string) ( isset( $s['name'] ) ? $s['name'] : '' ) );
			if ( $key !== '' ) {
				$existing[ $key ] = isset( $s['qty'] ) ? (int) $s['qty'] : 1;
			}
		}
		?>
		<h1><?php esc_html_e( 'تسویه و ثبت خدمات', 'sdb' ); ?></h1>
		<p>
			<a class="button" href="<?php echo esc_url( $base_url ); ?>">← <?php esc_html_e( 'بازگشت به لیست', 'sdb' ); ?></a>
		</p>

		<div class="sdb-settle-info">
			<strong><?php echo esc_html( $apt->patient_name ); ?></strong> —
			<?php echo esc_html( get_the_title( $doctor_id ) ); ?> —
			<?php echo esc_html( SDB_U::fa_date( $apt->appointment_date, true ) . ' ' . SDB_U::fa_time( $apt->appointment_time ) ); ?>
			<?php if ( (int) $apt->total_amount > 0 ) : ?>
				— <?php esc_html_e( 'مجموع فعلی:', 'sdb' ); ?> <?php echo esc_html( SDB_U::fa_price( (int) $apt->total_amount ) ); ?> <?php esc_html_e( 'تومان', 'sdb' ); ?>
			<?php endif; ?>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sdb-form-admin">
			<input type="hidden" name="action" value="sdb_settle">
			<input type="hidden" name="apt_id" value="<?php echo (int) $apt->id; ?>">
			<input type="hidden" name="base_url" value="<?php echo esc_attr( $base_url ); ?>">
			<?php wp_nonce_field( 'sdb_settle' ); ?>

			<table class="widefat sdb-settle-table">
				<thead>
					<tr>
						<th style="width:40px"><?php esc_html_e( '✔', 'sdb' ); ?></th>
						<th><?php esc_html_e( 'خدمت', 'sdb' ); ?></th>
						<th><?php esc_html_e( 'قیمت (تومان)', 'sdb' ); ?></th>
						<th style="width:100px"><?php esc_html_e( 'تعداد', 'sdb' ); ?></th>
						<th style="width:140px"><?php esc_html_e( 'مبلغ', 'sdb' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr class="sdb-visit-row" data-visit="<?php echo (int) $visit; ?>">
						<td><input type="checkbox" name="include_visit" value="1" id="sdb_include_visit" checked></td>
						<td>
							<label for="sdb_include_visit"><?php esc_html_e( 'مبلغ ویزیت', 'sdb' ); ?></label>
							<?php if ( $visit <= 0 ) : ?>
								<span class="description"><?php esc_html_e( '(مبلغ ویزیت برای این پزشک تعریف نشده)', 'sdb' ); ?></span>
							<?php endif; ?>
						</td>
						<td dir="ltr"><?php echo esc_html( SDB_U::fa_price( $visit ) ); ?></td>
						<td>1</td>
						<td class="sdb-row-total" dir="ltr"><?php echo esc_html( SDB_U::fa_price( $visit ) ); ?></td>
					</tr>
					<?php foreach ( $services as $i => $svc ) :
						$name  = isset( $svc['name'] ) ? $svc['name'] : '';
						$price = isset( $svc['price'] ) ? (int) $svc['price'] : 0;
						$qty   = isset( $existing[ $name ] ) ? $existing[ $name ] : 0;
						$on    = $qty > 0;
						?>
						<tr class="sdb-svc-line" data-price="<?php echo (int) $price; ?>">
							<td><input type="checkbox" name="svc_on[]" value="<?php echo (int) $i; ?>" class="sdb-svc-check" <?php checked( $on ); ?>></td>
							<td><?php echo esc_html( $name ); ?></td>
							<td dir="ltr"><?php echo esc_html( SDB_U::fa_price( $price ) ); ?></td>
							<td><input type="number" name="svc_qty[<?php echo (int) $i; ?>]" value="<?php echo (int) ( $on ? $qty : 1 ); ?>" min="1" class="sdb-svc-qty small-text"></td>
							<td class="sdb-row-total" dir="ltr"><?php echo esc_html( SDB_U::fa_price( $on ? $price * $qty : $price ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					<?php if ( empty( $services ) ) : ?>
						<tr><td colspan="5" class="description"><?php esc_html_e( 'خدمتی برای این پزشک تعریف نشده است. می‌توانید از «افزودن خدمت سفارشی» استفاده کنید یا در ویرایش پزشک خدمات را اضافه کنید.', 'sdb' ); ?></td></tr>
					<?php endif; ?>
				</tbody>
			</table>

			<p>
				<button type="button" class="button" id="sdb-add-custom"><?php esc_html_e( '+ افزودن خدمت سفارشی', 'sdb' ); ?></button>
			</p>
			<table class="widefat sdb-settle-table" id="sdb-custom-services" style="display:none">
				<thead>
					<tr>
						<th><?php esc_html_e( 'نام خدمت', 'sdb' ); ?></th>
						<th><?php esc_html_e( 'قیمت (تومان)', 'sdb' ); ?></th>
						<th style="width:100px"><?php esc_html_e( 'تعداد', 'sdb' ); ?></th>
						<th style="width:140px"><?php esc_html_e( 'مبلغ', 'sdb' ); ?></th>
						<th style="width:40px"></th>
					</tr>
				</thead>
				<tbody></tbody>
			</table>

			<div class="sdb-total-box">
				<span><?php esc_html_e( 'مجموع کل:', 'sdb' ); ?></span>
				<span class="sdb-total-value" id="sdb-total" dir="ltr"><?php echo esc_html( SDB_U::fa_price( (int) $apt->total_amount > 0 ? $apt->total_amount : $visit ) ); ?> <?php esc_html_e( 'تومان', 'sdb' ); ?></span>
			</div>

			<?php submit_button( __( 'ذخیره و انجام‌شده کردن نوبت', 'sdb' ), 'primary', 'sdb_settle_submit' ); ?>
			<span class="button" id="sdb-print-after" style="display:none"><?php esc_html_e( 'چاپ فاکتور', 'sdb' ); ?></span>
		</form>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * پردازنده‌های فرم
	 * ------------------------------------------------------------------ */

	/**
	 * ذخیره‌ی نوبت (افزودن/ویرایش).
	 */
	public static function save_appointment() {
		check_admin_referer( 'sdb_save_appointment' );
		$back = ! empty( $_POST['base_url'] ) ? esc_url_raw( wp_unslash( $_POST['base_url'] ) ) : admin_url( 'admin.php?page=sdb_appointments' );

		$apt_id = isset( $_POST['apt_id'] ) ? (int) $_POST['apt_id'] : 0;
		$apt    = $apt_id ? SDB_Appointment::get( $apt_id ) : null;

		$doctor_id = isset( $_POST['doctor_id'] ) ? (int) $_POST['doctor_id'] : ( $apt ? (int) $apt->doctor_id : 0 );
		if ( ! $doctor_id || ! self::user_can_manage_doctor( $doctor_id ) ) {
			wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', __( 'شما دسترسی روی این پزشک را ندارید.', 'sdb' ) ) );
			exit;
		}

		$date = isset( $_POST['appointment_date'] ) ? sanitize_text_field( wp_unslash( $_POST['appointment_date'] ) ) : '';
		$time = isset( $_POST['appointment_time'] ) ? sanitize_text_field( wp_unslash( $_POST['appointment_time'] ) ) : ( $apt ? $apt->appointment_time : '' );
		$name = isset( $_POST['patient_name'] ) ? sanitize_text_field( wp_unslash( $_POST['patient_name'] ) ) : '';
		$phone = isset( $_POST['patient_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['patient_phone'] ) ) : '';
		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'confirmed';
		$deposit = isset( $_POST['deposit_amount'] ) ? (int) $_POST['deposit_amount'] : 0;
		$paid    = ! empty( $_POST['paid'] ) ? 1 : 0;
		$notes   = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		if ( ! $name ) {
			wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', __( 'نام بیمار الزامی است.', 'sdb' ) ) );
			exit;
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', __( 'تاریخ معتبر نیست.', 'sdb' ) ) );
			exit;
		}
		if ( ! preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', $time ) ) {
			wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', __( 'ساعت معتبر نیست.', 'sdb' ) ) );
			exit;
		}
		$time = sprintf( '%02d:%s', (int) substr( $time, 0, 2 ), substr( $time, 3, 2 ) );
		if ( ! array_key_exists( $status, SDB_U::statuses() ) ) {
			$status = 'confirmed';
		}

		// چک تداخل (وقتی وضعیت فعال است).
		if ( in_array( $status, array( 'pending', 'confirmed' ), true ) ) {
			if ( ! SDB_Appointment::doctor_works_on( $doctor_id, $date ) ) {
				wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', __( 'این پزشک در روز انتخابی نوبت نمی‌دهد.', 'sdb' ) ) );
				exit;
			}
			if ( ! in_array( $time, SDB_Appointment::all_slots( $doctor_id, $date ), true ) ) {
				wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', __( 'ساعت انتخابی در ساعات کاری این پزشک نیست.', 'sdb' ) ) );
				exit;
			}
			if ( SDB_Appointment::slot_taken( $doctor_id, $date, $time, $apt_id ) ) {
				wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', __( 'این ساعت قبلاً گرفته شده است.', 'sdb' ) ) );
				exit;
			}
		}

		if ( $apt ) {
			SDB_Appointment::update(
				$apt_id,
				array(
					'doctor_id'        => $doctor_id,
					'patient_name'     => $name,
					'patient_phone'    => $phone,
					'appointment_date' => $date,
					'appointment_time' => $time,
					'status'           => $status,
					'deposit_amount'   => $deposit,
					'paid'             => $paid,
					'notes'            => $notes,
				)
			);
			$msg = __( 'نوبت با موفقیت به‌روزرسانی شد.', 'sdb' );
		} else {
			$new = SDB_Appointment::create(
				array(
					'doctor_id'        => $doctor_id,
					'patient_id'       => 0,
					'patient_name'     => $name,
					'patient_phone'    => $phone,
					'appointment_date' => $date,
					'appointment_time' => $time,
					'status'           => $status,
					'deposit_amount'   => $deposit,
					'paid'             => $paid,
					'notes'            => $notes,
				)
			);
			if ( is_wp_error( $new ) ) {
				wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', $new->get_error_message() ) );
				exit;
			}
			$msg = __( 'نوبت جدید ثبت شد. کد رهگیری: ' . SDB_Appointment::get( $new )->tracking_code, 'sdb' );
		}

		wp_safe_redirect( SDB_U::url_with_msg( $back, 'ok', $msg ) );
		exit;
	}

	/**
	 * تسویه: ثبت خدمات + مجموع + انجام‌شده.
	 */
	public static function settle_appointment() {
		check_admin_referer( 'sdb_settle' );
		$back = ! empty( $_POST['base_url'] ) ? esc_url_raw( wp_unslash( $_POST['base_url'] ) ) : admin_url( 'admin.php?page=sdb_appointments' );

		$apt_id = isset( $_POST['apt_id'] ) ? (int) $_POST['apt_id'] : 0;
		$apt    = $apt_id ? SDB_Appointment::get( $apt_id ) : null;
		if ( ! $apt || ! self::user_can_manage_doctor( (int) $apt->doctor_id ) ) {
			wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', __( 'دسترسی ندارید.', 'sdb' ) ) );
			exit;
		}

		$doctor_id = (int) $apt->doctor_id;
		$services  = SDB_Doctor::services( $doctor_id );
		$visit     = SDB_Doctor::price( $doctor_id );

		$include_visit = ! empty( $_POST['include_visit'] );
		$svc_on        = isset( $_POST['svc_on'] ) && is_array( $_POST['svc_on'] ) ? array_map( 'intval', wp_unslash( $_POST['svc_on'] ) ) : array();
		$svc_qty       = isset( $_POST['svc_qty'] ) && is_array( $_POST['svc_qty'] ) ? (array) wp_unslash( $_POST['svc_qty'] ) : array();

		$items = array();
		if ( $include_visit && $visit > 0 ) {
			$items[] = array(
				'name'  => __( 'مبلغ ویزیت', 'sdb' ),
				'price' => $visit,
				'qty'   => 1,
			);
		}
		foreach ( $svc_on as $i ) {
			if ( ! isset( $services[ $i ] ) ) {
				continue;
			}
			$qty = isset( $svc_qty[ (string) $i ] ) ? max( 1, (int) $svc_qty[ (string) $i ] ) : 1;
			$items[] = array(
				'name'  => $services[ $i ]['name'],
				'price' => (int) $services[ $i ]['price'],
				'qty'   => $qty,
			);
		}

		// خدمات سفارشی.
		$custom_names  = isset( $_POST['custom_name'] ) && is_array( $_POST['custom_name'] ) ? (array) wp_unslash( $_POST['custom_name'] ) : array();
		$custom_prices = isset( $_POST['custom_price'] ) && is_array( $_POST['custom_price'] ) ? (array) wp_unslash( $_POST['custom_price'] ) : array();
		$custom_qty    = isset( $_POST['custom_qty'] ) && is_array( $_POST['custom_qty'] ) ? (array) wp_unslash( $_POST['custom_qty'] ) : array();
		foreach ( $custom_names as $k => $cname ) {
			$cname = sanitize_text_field( $cname );
			if ( $cname === '' ) {
				continue;
			}
			$cprice = isset( $custom_prices[ $k ] ) ? (int) $custom_prices[ $k ] : 0;
			$cqty   = isset( $custom_qty[ $k ] ) ? max( 1, (int) $custom_qty[ $k ] ) : 1;
			$items[] = array(
				'name'  => $cname,
				'price' => $cprice,
				'qty'   => $cqty,
			);
		}

		$total = 0;
		foreach ( $items as $it ) {
			$total += $it['price'] * $it['qty'];
		}

		SDB_Appointment::update(
			$apt_id,
			array(
				'status'       => 'completed',
				'services'     => wp_json_encode( $items ),
				'total_amount' => (int) $total,
			)
		);

		// به صفحه‌ی چاپ فاکتور می‌رویم.
		wp_safe_redirect( sdb_print_url( 'receipt', $apt_id ) );
		exit;
	}

	/**
	 * تغییر سریع وضعیت (لغو/بازیابی از جدول).
	 */
	public static function quick_status() {
		check_admin_referer( 'sdb_apt_status' );
		$back = ! empty( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : admin_url( 'admin.php?page=sdb_appointments' );
		$id   = isset( $_POST['apt_id'] ) ? (int) $_POST['apt_id'] : 0;
		$st   = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';

		$apt = $id ? SDB_Appointment::get( $id ) : null;
		if ( ! $apt || ! self::user_can_manage_doctor( (int) $apt->doctor_id ) ) {
			wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', __( 'دسترسی ندارید.', 'sdb' ) ) );
			exit;
		}
		if ( ! array_key_exists( $st, SDB_U::statuses() ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		SDB_Appointment::set_status( $id, $st );
		wp_safe_redirect( SDB_U::url_with_msg( $back, 'ok', __( 'وضعیت نوبت تغییر کرد.', 'sdb' ) ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * اطلاعیه‌ها
	 * ------------------------------------------------------------------ */

	/**
	 * صفحه‌ی اطلاعیه‌ها.
	 */
	public static function screen_announcements() {
		if ( ! current_user_can( 'sdb_manage_all' ) ) {
			return;
		}
		$flash     = SDB_U::get_flash();
		$list      = SDB_U::announcements();
		$doctors   = SDB_Doctor::all();
		$base_url  = admin_url( 'admin.php?page=sdb_announcements_page' );
		?>
		<div class="wrap sdb-admin-wrap">
			<h1><?php esc_html_e( 'اطلاعیه‌ها', 'sdb' ); ?></h1>
			<p class="description"><?php esc_html_e( 'اطلاعیه‌های سراسری در صفحه‌ی رزرو نمایش داده می‌شوند. اگر «پزشک»، «تاریخ» و «ساعت» را برای یک اطلاعیه مشخص کنید، همان ساعت از رزرو خارج می‌شود (مثلاً: دکتر فلانی ساعت ۱۰ صبح امروز نیست).', 'sdb' ); ?></p>

			<?php if ( $flash[1] !== '' ) : ?>
				<div class="notice notice-<?php echo 'error' === $flash[0] ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $flash[1] ); ?></p></div>
			<?php endif; ?>

			<div class="sdb-two-col">
				<div class="sdb-col">
					<h2><?php esc_html_e( 'افزودن اطلاعیه', 'sdb' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sdb-form-admin">
						<input type="hidden" name="action" value="sdb_announcement_add">
						<input type="hidden" name="back" value="<?php echo esc_attr( $base_url ); ?>">
						<?php wp_nonce_field( 'sdb_announcement' ); ?>
						<p><label><?php esc_html_e( 'عنوان (اختیاری)', 'sdb' ); ?></label><br>
							<input type="text" name="title" class="regular-text" placeholder="<?php esc_attr_e( 'مثلاً: عدم حضور پزشک', 'sdb' ); ?>"></p>
						<p><label><?php esc_html_e( 'متن اطلاعیه', 'sdb' ); ?></label><br>
							<textarea name="text" class="large-text" rows="3" placeholder="<?php esc_attr_e( 'مثلاً: دکتر از ۱۵ تیر تا ۲۰ تیر مرخصی است', 'sdb' ); ?>"></textarea></p>
						<p>
							<label><?php esc_html_e( 'مختص به پزشک (اختیاری)', 'sdb' ); ?></label><br>
							<select name="doctor_id">
								<option value="0"><?php esc_html_e( 'سراسری (همه‌ی پزشکان)', 'sdb' ); ?></option>
								<?php foreach ( $doctors as $d ) : ?>
									<option value="<?php echo (int) $d->ID; ?>"><?php echo esc_html( get_the_title( $d ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<p class="description"><?php esc_html_e( 'دو فیلد زیر اختیاری است؛ اگر هر سه (پزشک + تاریخ + ساعت) تکمیل شود، آن ساعت مسدود می‌شود:', 'sdb' ); ?></p>
						<p>
							<label><?php esc_html_e( 'تاریخ', 'sdb' ); ?></label><br>
							<input type="date" name="date">
						</p>
						<p>
							<label><?php esc_html_e( 'ساعت', 'sdb' ); ?></label><br>
							<input type="time" name="time">
						</p>
						<?php submit_button( __( 'ثبت اطلاعیه', 'sdb' ) ); ?>
					</form>
				</div>
				<div class="sdb-col">
					<h2><?php esc_html_e( 'اطلاعیه‌های ثبت‌شده', 'sdb' ); ?></h2>
					<table class="widefat sdb-announce-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'عنوان', 'sdb' ); ?></th>
								<th><?php esc_html_e( 'متن', 'sdb' ); ?></th>
								<th><?php esc_html_e( 'پزشک', 'sdb' ); ?></th>
								<th><?php esc_html_e( 'تاریخ / ساعت', 'sdb' ); ?></th>
								<th></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $list ) ) : ?>
								<tr><td colspan="5"><?php esc_html_e( 'اطلاعیه‌ای ثبت نشده است.', 'sdb' ); ?></td></tr>
							<?php endif; ?>
							<?php foreach ( $list as $a ) : ?>
								<tr>
									<td><?php echo esc_html( ! empty( $a['title'] ) ? $a['title'] : '—' ); ?></td>
									<td><?php echo esc_html( $a['text'] ); ?></td>
									<td><?php echo 0 === (int) $a['doctor_id'] ? esc_html__( 'سراسری', 'sdb' ) : esc_html( get_the_title( (int) $a['doctor_id'] ) ); ?></td>
									<td>
										<?php
										$when = array();
										if ( ! empty( $a['date'] ) ) {
											$when[] = $a['date'];
										}
										if ( ! empty( $a['time'] ) ) {
											$when[] = $a['time'];
										}
										echo $when ? esc_html( implode( ' ', $when ) ) : '—';
										?>
									</td>
									<td>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'حذف شود؟', 'sdb' ) ); ?>');">
											<input type="hidden" name="action" value="sdb_announcement_delete">
											<input type="hidden" name="ann_id" value="<?php echo esc_attr( $a['id'] ); ?>">
											<input type="hidden" name="back" value="<?php echo esc_attr( $base_url ); ?>">
											<?php wp_nonce_field( 'sdb_announcement_del' ); ?>
											<button class="button button-small button-link-delete" type="submit"><?php esc_html_e( 'حذف', 'sdb' ); ?></button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * ثبت اطلاعیه.
	 */
	public static function save_announcement() {
		check_admin_referer( 'sdb_announcement' );
		$back = ! empty( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : admin_url( 'admin.php?page=sdb_announcements_page' );

		if ( ! current_user_can( 'sdb_manage_all' ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$text  = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : '';
		$doc   = isset( $_POST['doctor_id'] ) ? (int) $_POST['doctor_id'] : 0;
		$date  = isset( $_POST['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		$time  = isset( $_POST['time'] ) && preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', (string) $_POST['time'] ) ? sanitize_text_field( wp_unslash( $_POST['time'] ) ) : '';

		if ( $title === '' && $text === '' ) {
			wp_safe_redirect( SDB_U::url_with_msg( $back, 'error', __( 'متن اطلاعیه را پر کنید.', 'sdb' ) ) );
			exit;
		}

		$list = SDB_U::announcements();
		$list[] = array(
			'id'        => time() . wp_rand( 10, 99 ),
			'title'     => $title,
			'text'      => $text,
			'doctor_id' => $doc,
			'date'      => $date,
			'time'      => $time,
			'created'   => current_time( 'mysql' ),
		);
		update_option( 'sdb_announcements', $list );
		wp_safe_redirect( SDB_U::url_with_msg( $back, 'ok', __( 'اطلاعیه ثبت شد.', 'sdb' ) ) );
		exit;
	}

	/**
	 * حذف اطلاعیه.
	 */
	public static function delete_announcement() {
		check_admin_referer( 'sdb_announcement_del' );
		$back = ! empty( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : admin_url( 'admin.php?page=sdb_announcements_page' );

		if ( ! current_user_can( 'sdb_manage_all' ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		$id   = isset( $_POST['ann_id'] ) ? (string) wp_unslash( $_POST['ann_id'] ) : '';
		$list = SDB_U::announcements();
		$kept = array();
		foreach ( $list as $a ) {
			if ( (string) $a['id'] !== (string) $id ) {
				$kept[] = $a;
			}
		}
		update_option( 'sdb_announcements', $kept );
		wp_safe_redirect( SDB_U::url_with_msg( $back, 'ok', __( 'اطلاعیه حذف شد.', 'sdb' ) ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * تنظیمات
	 * ------------------------------------------------------------------ */

	/**
	 * صفحه‌ی تنظیمات.
	 */
	public static function screen_settings() {
		if ( ! current_user_can( 'sdb_manage_all' ) ) {
			return;
		}
		$s     = SDB_U::settings();
		$flash = SDB_U::get_flash();
		?>
		<div class="wrap sdb-admin-wrap">
			<h1><?php esc_html_e( 'تنظیمات نوبت‌دهی', 'sdb' ); ?></h1>
			<?php if ( $flash[1] !== '' ) : ?>
				<div class="notice notice-<?php echo 'error' === $flash[0] ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $flash[1] ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sdb-form-admin">
				<input type="hidden" name="action" value="sdb_settings_save">
				<?php wp_nonce_field( 'sdb_settings' ); ?>
				<table class="form-table">
					<tr>
						<th><label for="st_deposit"><?php esc_html_e( 'پیش‌پرداخت رزرو (تومان)', 'sdb' ); ?></label></th>
						<td>
							<input type="number" id="st_deposit" name="deposit" min="0" step="1000" value="<?php echo (int) $s['deposit']; ?>">
							<span class="description"><?php esc_html_e( 'مبلغ ناچیز رزرو (مثلاً ۵۰۰۰). اگر ۰ باشد، پیش‌پرداخت گرفته نمی‌شود.', 'sdb' ); ?></span>
						</td>
					</tr>
					<tr>
						<th><label for="st_currency"><?php esc_html_e( 'واحد پول', 'sdb' ); ?></label></th>
						<td><input type="text" id="st_currency" name="currency" class="regular-text" value="<?php echo esc_attr( $s['currency'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="st_days"><?php esc_html_e( 'نمایش چند روز آینده', 'sdb' ); ?></label></th>
						<td>
							<input type="number" id="st_days" name="days_ahead" min="1" max="120" value="<?php echo (int) $s['days_ahead']; ?>">
							<span class="description"><?php esc_html_e( 'تعداد روزهای کاری آینده‌ای که به بیمار نمایش داده می‌شود.', 'sdb' ); ?></span>
						</td>
					</tr>
					<tr>
						<th><label for="st_duration"><?php esc_html_e( 'مدت پیش‌فرض نوبت (دقیقه)', 'sdb' ); ?></label></th>
						<td><input type="number" id="st_duration" name="duration" min="5" max="240" step="5" value="<?php echo (int) $s['duration']; ?>"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'پرداخت آنلاین', 'sdb' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="enable_woo" value="1" <?php checked( ! empty( $s['enable_woo'] ) ); ?>>
								<?php esc_html_e( 'دریافت پیش‌پرداخت با ووکامرس', 'sdb' ); ?>
							</label>
							<br>
							<span class="description">
								<?php
								if ( sdb_is_woo_active() ) {
									esc_html_e( 'ووکامرس فعال است. با رزرو، سفارشی برای پیش‌پرداخت ساخته و بیمار به چک‌اوت هدایت می‌شود؛ پس از پرداخت، نوبت تأیید می‌شود.', 'sdb' );
								} else {
									esc_html_e( 'ووکامرس فعال نیست؛ تا نصب ووکامرس، رزرو بدون پرداخت آنلاین انجام می‌شود.', 'sdb' );
								}
								?>
							</span>
						</td>
					</tr>
					<tr>
						<th><label for="st_paynote"><?php esc_html_e( 'نویسه‌ی پرداخت', 'sdb' ); ?></label></th>
						<td>
							<textarea id="st_paynote" name="payment_note" class="large-text" rows="2"><?php echo esc_textarea( $s['payment_note'] ); ?></textarea>
							<span class="description"><?php esc_html_e( 'در صورت غیرفعال بودن پرداخت آنلاین، این متن به بیمار نمایش داده می‌شود.', 'sdb' ); ?></span>
						</td>
					</tr>
					<tr>
						<th><label for="st_header"><?php esc_html_e( 'نام مطب (بالای فاکتور/کارت)', 'sdb' ); ?></label></th>
						<td><input type="text" id="st_header" name="receipt_header" class="regular-text" value="<?php echo esc_attr( $s['receipt_header'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="st_footer"><?php esc_html_e( 'متن پایانی فاکتور', 'sdb' ); ?></label></th>
						<td><input type="text" id="st_footer" name="receipt_footer" class="regular-text" value="<?php echo esc_attr( $s['receipt_footer'] ); ?>"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'لغو توسط بیمار', 'sdb' ); ?></th>
						<td>
							<label><input type="checkbox" name="allow_patient_cancel" value="1" <?php checked( ! empty( $s['allow_patient_cancel'] ) ); ?>> <?php esc_html_e( 'بیمار بتواند نوبتش را لغو کند', 'sdb' ); ?></label>
							<p>
								<label for="st_cancel_hours"><?php esc_html_e( 'حداقل زمان باقی‌مانده برای لغو (ساعت):', 'sdb' ); ?></label>
								<input type="number" id="st_cancel_hours" name="cancel_hours" min="0" max="720" value="<?php echo (int) $s['cancel_hours']; ?>">
							</p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'ذخیره‌ی تنظیمات', 'sdb' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * ذخیره‌ی تنظیمات.
	 */
	public static function save_settings() {
		check_admin_referer( 'sdb_settings' );
		$back = admin_url( 'admin.php?page=sdb_settings_page' );

		if ( ! current_user_can( 'sdb_manage_all' ) ) {
			wp_safe_redirect( $back );
			exit;
		}

		$s = SDB_U::settings();
		$s['deposit']              = isset( $_POST['deposit'] ) ? max( 0, (int) $_POST['deposit'] ) : $s['deposit'];
		$s['currency']             = isset( $_POST['currency'] ) ? sanitize_text_field( wp_unslash( $_POST['currency'] ) ) : $s['currency'];
		$s['days_ahead']           = isset( $_POST['days_ahead'] ) ? max( 1, min( 120, (int) $_POST['days_ahead'] ) ) : $s['days_ahead'];
		$s['duration']             = isset( $_POST['duration'] ) ? max( 5, (int) $_POST['duration'] ) : $s['duration'];
		$s['enable_woo']           = ! empty( $_POST['enable_woo'] ) ? 1 : 0;
		$s['payment_note']         = isset( $_POST['payment_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['payment_note'] ) ) : $s['payment_note'];
		$s['receipt_header']       = isset( $_POST['receipt_header'] ) ? sanitize_text_field( wp_unslash( $_POST['receipt_header'] ) ) : $s['receipt_header'];
		$s['receipt_footer']       = isset( $_POST['receipt_footer'] ) ? sanitize_text_field( wp_unslash( $_POST['receipt_footer'] ) ) : $s['receipt_footer'];
		$s['allow_patient_cancel'] = ! empty( $_POST['allow_patient_cancel'] ) ? 1 : 0;
		$s['cancel_hours']         = isset( $_POST['cancel_hours'] ) ? max( 0, (int) $_POST['cancel_hours'] ) : $s['cancel_hours'];

		update_option( 'sdb_settings', $s );
		wp_safe_redirect( SDB_U::url_with_msg( $back, 'ok', __( 'تنظیمات ذخیره شد.', 'sdb' ) ) );
		exit;
	}
}
