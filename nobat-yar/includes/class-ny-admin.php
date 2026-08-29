<?php
/**
 * پنل مدیریت: منو، نوبت‌ها، اطلاعیه‌ها، تنظیمات.
 * (بخش‌های جدول و فرم‌ها با پنل منشی به‌اشتراک می‌روند.)
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NY_Admin
 */
class NY_Admin {

	/**
	 * راه‌اندازی هوک‌ها.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menus' ) );
		add_action( 'admin_post_ny_save_appointment', array( __CLASS__, 'save_appointment' ) );
		add_action( 'admin_post_ny_settle', array( __CLASS__, 'settle_appointment' ) );
		add_action( 'admin_post_ny_announcement_add', array( __CLASS__, 'save_announcement' ) );
		add_action( 'admin_post_ny_announcement_delete', array( __CLASS__, 'delete_announcement' ) );
		add_action( 'admin_post_ny_settings_save', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_post_ny_appointment_status', array( __CLASS__, 'quick_status' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * منوهای مدیر.
	 */
	public static function menus() {
		if ( ! current_user_can( 'ny_manage_all' ) ) {
			return;
		}
		add_menu_page(
			__( 'نوبت یار', 'nobat-yar' ),
			__( 'نوبت‌دهی', 'nobat-yar' ),
			'ny_manage_all',
			'ny_main',
			array( __CLASS__, 'screen_overview' ),
			'dashicons-calendar-alt',
			26
		);
		add_submenu_page( 'ny_main', __( 'نمای کلی', 'nobat-yar' ), __( 'نمای کلی', 'nobat-yar' ), 'ny_manage_all', 'ny_main', array( __CLASS__, 'screen_overview' ) );
		add_submenu_page( 'ny_main', __( 'پزشکان', 'nobat-yar' ), __( 'پزشکان', 'nobat-yar' ), 'edit_posts', 'edit.php?post_type=ny_doctor' );
		add_submenu_page( 'ny_main', __( 'نوبت‌ها', 'nobat-yar' ), __( 'نوبت‌ها', 'nobat-yar' ), 'ny_manage_all', 'ny_appointments', array( __CLASS__, 'screen_appointments' ) );
		add_submenu_page( 'ny_main', __( 'اطلاعیه‌ها', 'nobat-yar' ), __( 'اطلاعیه‌ها', 'nobat-yar' ), 'ny_manage_all', 'ny_announcements_page', array( __CLASS__, 'screen_announcements' ) );
		add_submenu_page( 'ny_main', __( 'تنظیمات', 'nobat-yar' ), __( 'تنظیمات', 'nobat-yar' ), 'ny_manage_all', 'ny_settings_page', array( __CLASS__, 'screen_settings' ) );
	}

	/**
	 * استایل/اسکریپت صفحات پنل.
	 *
	 * @param string $hook صفحه.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( $hook, 'ny_' ) && 'toplevel_page_ny_main' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'ny-admin', NY_PLUGIN_URL . 'assets/css/ny-admin.css', array(), NY_VERSION );
		wp_enqueue_script( 'ny-admin', NY_PLUGIN_URL . 'assets/js/ny-admin.js', array( 'jquery' ), NY_VERSION, true );
		wp_localize_script(
			'ny-admin',
			'nyAdmin',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'confirm' => __( 'آیا مطمئن هستید؟', 'nobat-yar' ),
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
		$counts     = NY_Appointment::counts();
		$today      = date( 'Y-m-d', current_time( 'timestamp' ) );
		$today_cnt  = NY_Appointment::count( array( 'date' => $today ) );
		$doctors    = NY_Doctor::all();
		$recent     = NY_Appointment::query( array( 'per_page' => 10 ) );
		$admin_url  = admin_url( 'admin.php?page=ny_appointments' );
		?>
		<div class="wrap ny-admin-wrap">
			<h1><?php esc_html_e( 'نوبت یار — نمای کلی', 'nobat-yar' ); ?></h1>
			<div class="ny-cards">
				<a class="ny-card" href="<?php echo esc_url( $admin_url . '&ny_date=' . $today ); ?>">
					<span class="ny-card-num"><?php echo esc_html( NY_U::fa_num( $today_cnt ) ); ?></span>
					<span class="ny-card-label"><?php esc_html_e( 'نوبت‌های امروز', 'nobat-yar' ); ?></span>
				</a>
				<a class="ny-card" href="<?php echo esc_url( $admin_url . '&ny_status=pending' ); ?>">
					<span class="ny-card-num"><?php echo esc_html( NY_U::fa_num( $counts['pending'] ) ); ?></span>
					<span class="ny-card-label"><?php esc_html_e( 'در انتظار پرداخت', 'nobat-yar' ); ?></span>
				</a>
				<a class="ny-card" href="<?php echo esc_url( $admin_url . '&ny_status=confirmed' ); ?>">
					<span class="ny-card-num"><?php echo esc_html( NY_U::fa_num( $counts['confirmed'] ) ); ?></span>
					<span class="ny-card-label"><?php esc_html_e( 'تأیید شده', 'nobat-yar' ); ?></span>
				</a>
				<a class="ny-card" href="<?php echo esc_url( $admin_url . '&ny_status=completed' ); ?>">
					<span class="ny-card-num"><?php echo esc_html( NY_U::fa_num( $counts['completed'] ) ); ?></span>
					<span class="ny-card-label"><?php esc_html_e( 'انجام شده', 'nobat-yar' ); ?></span>
				</a>
				<div class="ny-card">
					<span class="ny-card-num"><?php echo esc_html( NY_U::fa_num( count( $doctors ) ) ); ?></span>
					<span class="ny-card-label"><?php esc_html_e( 'پزشکان', 'nobat-yar' ); ?></span>
				</div>
			</div>

			<h2><?php esc_html_e( 'آخرین نوبت‌ها', 'nobat-yar' ); ?></h2>
			<?php
			NY_Admin::render_table(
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
		$is_receptionist = ! current_user_can( 'ny_manage_all' );

		$doctors = $is_receptionist ? NY_Receptionist::my_doctors( get_current_user_id() ) : NY_Doctor::all();
		if ( empty( $doctors ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'نوبت‌ها', 'nobat-yar' ) . '</h1><p>';
			echo $is_receptionist
				? esc_html__( 'هنوز به شما پزشکی واگذار نشده است. از بخش «پزشکان» در پنل مدیریت، منشی‌های مسئول را انتخاب کنید.', 'nobat-yar' )
				: esc_html__( 'هنوز پزشکی ثبت نشده است؛ ابتدا از بخش «پزشکان» پزشک اضافه کنید.', 'nobat-yar' );
			echo '</p></div>';
			return;
		}

		$action = isset( $_GET['ny_action'] ) ? sanitize_key( wp_unslash( $_GET['ny_action'] ) ) : '';
		$id     = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;

		$base_url = $is_receptionist
			? admin_url( 'admin.php?page=ny_rp_appointments' )
			: admin_url( 'admin.php?page=ny_appointments' );

		if ( 'add' === $action ) {
			echo '<div class="wrap ny-admin-wrap">';
			self::render_appointment_form( null, $doctors, $base_url, $is_receptionist );
			echo '</div>';
			return;
		}

		if ( 'edit' === $action && $id ) {
			$apt = NY_Appointment::get( $id );
			if ( $apt && self::user_can_manage_doctor( (int) $apt->doctor_id ) ) {
				echo '<div class="wrap ny-admin-wrap">';
				self::render_appointment_form( $apt, $doctors, $base_url, $is_receptionist );
				echo '</div>';
				return;
			}
			wp_safe_redirect( $base_url );
			exit;
		}

		if ( 'settle' === $action && $id ) {
			$apt = NY_Appointment::get( $id );
			if ( $apt && self::user_can_manage_doctor( (int) $apt->doctor_id ) ) {
				echo '<div class="wrap ny-admin-wrap">';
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
		} elseif ( isset( $_GET['ny_doctor'] ) && $_GET['ny_doctor'] ) {
			$f['doctor_id'] = (int) $_GET['ny_doctor'];
		}
		if ( isset( $_GET['ny_status'] ) && $_GET['ny_status'] && 'all' !== $_GET['ny_status'] ) {
			$f['status'] = sanitize_key( wp_unslash( $_GET['ny_status'] ) );
		}
		if ( isset( $_GET['ny_date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['ny_date'] ) ) {
			$f['date'] = sanitize_text_field( wp_unslash( $_GET['ny_date'] ) );
		}
		if ( isset( $_GET['ny_search'] ) && $_GET['ny_search'] !== '' ) {
			$f['search'] = sanitize_text_field( wp_unslash( $_GET['ny_search'] ) );
		}
		// منشی: پیش‌فرض، نوبت‌های امروز را ببیند (با ny_all=1 همه‌ی تاریخ‌ها).
		if ( $is_receptionist && empty( $f['date'] ) && empty( $_GET['ny_all'] ) ) {
			$f['date'] = date( 'Y-m-d', current_time( 'timestamp' ) );
		}

		$today    = date( 'Y-m-d', current_time( 'timestamp' ) );
		$tomorrow = date( 'Y-m-d', current_time( 'timestamp' ) + DAY_IN_SECONDS );

		$appointments = NY_Appointment::query( $f );
		$total        = NY_Appointment::count( $f );
		$pages        = max( 1, (int) ceil( $total / $f['per_page'] ) );

		$flash = NY_U::get_flash();
		?>
		<div class="wrap ny-admin-wrap">
			<h1><?php echo $is_receptionist ? esc_html__( 'پنل منشی — نوبت‌ها', 'nobat-yar' ) : esc_html__( 'نوبت‌ها', 'nobat-yar' ); ?></h1>

			<?php if ( $flash[1] !== '' ) : ?>
				<div class="notice notice-<?php echo 'error' === $flash[0] ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $flash[1] ); ?></p></div>
			<?php endif; ?>

			<div class="ny-toolbar">
				<a class="button button-primary" href="<?php echo esc_url( add_query_arg( 'ny_action', 'add', $base_url ) ); ?>">
					+ <?php esc_html_e( 'افزودن نوبت', 'nobat-yar' ); ?>
				</a>
				<a class="button" target="_blank" rel="noopener"
					href="<?php echo esc_url( ny_print_url( 'daily', 0, ! empty( $f['date'] ) ? $f['date'] : $today ) ); ?>">
					🖨 <?php esc_html_e( 'چاپ لیست این روز', 'nobat-yar' ); ?>
				</a>
				<form class="ny-filters" method="get">
					<input type="hidden" name="page" value="<?php echo esc_attr( $is_receptionist ? 'ny_rp_appointments' : 'ny_appointments' ); ?>">
					<a class="button ny-quick" href="<?php echo esc_url( add_query_arg( 'ny_date', $today, $base_url ) ); ?>">
						<?php esc_html_e( 'امروز', 'nobat-yar' ); ?>
					</a>
					<a class="button ny-quick" href="<?php echo esc_url( add_query_arg( 'ny_date', $tomorrow, $base_url ) ); ?>">
						<?php esc_html_e( 'فردا', 'nobat-yar' ); ?>
					</a>
					<?php if ( ! $is_receptionist ) : ?>
						<select name="ny_doctor">
							<option value=""><?php esc_html_e( 'همه‌ی پزشکان', 'nobat-yar' ); ?></option>
							<?php foreach ( NY_Doctor::all() as $d ) : ?>
								<option value="<?php echo (int) $d->ID; ?>" <?php selected( isset( $f['doctor_id'] ) && $f['doctor_id'] === (int) $d->ID ); ?>><?php echo esc_html( get_the_title( $d ) ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
					<select name="ny_status">
						<option value=""><?php esc_html_e( 'همه‌ی وضعیت‌ها', 'nobat-yar' ); ?></option>
						<?php foreach ( NY_U::statuses() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( isset( $f['status'] ) && $f['status'] === $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
					<input type="date" name="ny_date" value="<?php echo esc_attr( isset( $f['date'] ) ? $f['date'] : '' ); ?>">
					<input type="text" name="ny_search" value="<?php echo esc_attr( isset( $f['search'] ) ? $f['search'] : '' ); ?>" placeholder="<?php esc_attr_e( 'جست‌وجو: نام، تلفن، کد', 'nobat-yar' ); ?>">
					<button class="button"><?php esc_html_e( 'فیلتر', 'nobat-yar' ); ?></button>
					<?php if ( $is_receptionist ) : ?>
						<a class="button" href="<?php echo esc_url( add_query_arg( 'ny_all', '1', $base_url ) ); ?>"><?php esc_html_e( 'همه‌ی تاریخ‌ها', 'nobat-yar' ); ?></a>
					<?php elseif ( isset( $_GET['ny_doctor'] ) || isset( $_GET['ny_status'] ) || isset( $_GET['ny_date'] ) || isset( $_GET['ny_search'] ) ) : ?>
						<a class="button" href="<?php echo esc_url( $base_url ); ?>"><?php esc_html_e( 'پاک‌کردن', 'nobat-yar' ); ?></a>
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
		if ( current_user_can( 'ny_manage_all' ) ) {
			return true;
		}
		return NY_Receptionist::can_manage_doctor( get_current_user_id(), (int) $doctor_id );
	}

	/**
	 * رندر جدول نوبت‌ها (مشترک با پنل منشی).
	 *
	 * @param array $args {appointments, pagination, base, compact, is_receptionist}.
	 */
	public static function render_table( $args ) {
		$appointments = $args['appointments'];
		$base         = isset( $args['base'] ) ? $args['base'] : admin_url( 'admin.php?page=ny_appointments' );
		$compact      = ! empty( $args['compact'] );

		if ( empty( $appointments ) ) {
			echo '<table class="widefat"><tbody><tr><td>' . esc_html__( 'نوبتی یافت نشد.', 'nobat-yar' ) . '</td></tr></tbody></table>';
			return;
		}
		?>
		<table class="widefat ny-apt-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'کد رهگیری', 'nobat-yar' ); ?></th>
					<?php if ( ! $compact ) : ?>
						<th><?php esc_html_e( 'پزشک', 'nobat-yar' ); ?></th>
					<?php endif; ?>
					<th><?php esc_html_e( 'بیمار', 'nobat-yar' ); ?></th>
					<th><?php esc_html_e( 'تاریخ', 'nobat-yar' ); ?></th>
					<th><?php esc_html_e( 'ساعت', 'nobat-yar' ); ?></th>
					<th><?php esc_html_e( 'پیش‌پرداخت', 'nobat-yar' ); ?></th>
					<th><?php esc_html_e( 'وضعیت', 'nobat-yar' ); ?></th>
					<th><?php esc_html_e( 'عملیات', 'nobat-yar' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $appointments as $apt ) : ?>
					<tr class="ny-status-row-<?php echo esc_attr( $apt->status ); ?>">
						<td><code dir="ltr"><?php echo esc_html( $apt->tracking_code ); ?></code></td>
						<?php if ( ! $compact ) : ?>
							<td><?php echo esc_html( get_the_title( (int) $apt->doctor_id ) ); ?></td>
						<?php endif; ?>
						<td>
							<div class="ny-apt-name"><?php echo esc_html( $apt->patient_name ); ?></div>
							<div class="ny-apt-phone" dir="ltr"><?php echo esc_html( $apt->patient_phone ); ?></div>
						</td>
						<td><?php echo esc_html( NY_U::fa_date( $apt->appointment_date ) ); ?></td>
						<td dir="ltr"><?php echo esc_html( NY_U::fa_time( $apt->appointment_time ) ); ?></td>
						<td>
							<?php
							if ( $apt->paid ) {
								echo '<span class="ny-paid">' . esc_html__( 'پرداخت شده', 'nobat-yar' ) . '</span>';
							} elseif ( (int) $apt->deposit_amount > 0 ) {
								echo esc_html( NY_U::fa_price( $apt->deposit_amount ) );
							} else {
								echo '—';
							}
							?>
						</td>
						<td><span class="ny-badge ny-badge-<?php echo esc_attr( $apt->status ); ?>"><?php echo esc_html( NY_U::status_label( $apt->status ) ); ?></span></td>
						<td class="ny-apt-actions">
							<?php if ( self::user_can_manage_doctor( (int) $apt->doctor_id ) ) : ?>
								<a class="button button-small" href="<?php echo esc_url( add_query_arg(
									array(
										'ny_action' => 'edit',
										'id'         => (int) $apt->id,
									),
									$base
								) ); ?>"><?php esc_html_e( 'ویرایش', 'nobat-yar' ); ?></a>
								<?php if ( 'completed' !== $apt->status ) : ?>
									<a class="button button-small" href="<?php echo esc_url( add_query_arg(
										array(
											'ny_action' => 'settle',
											'id'         => (int) $apt->id,
										),
										$base
									) ); ?>"><?php esc_html_e( 'تسویه و خدمات', 'nobat-yar' ); ?></a>
								<?php endif; ?>
								<?php if ( in_array( $apt->status, array( 'pending', 'confirmed' ), true ) ) : ?>
									<form class="ny-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
										onsubmit="return confirm('<?php echo esc_js( __( 'این نوبت لغو شود؟', 'nobat-yar' ) ); ?>');">
										<input type="hidden" name="action" value="ny_appointment_status">
										<input type="hidden" name="apt_id" value="<?php echo (int) $apt->id; ?>">
										<input type="hidden" name="status" value="cancelled">
										<input type="hidden" name="back" value="<?php echo esc_attr( $base ); ?>">
										<?php wp_nonce_field( 'ny_apt_status' ); ?>
										<button class="button button-small" type="submit"><?php esc_html_e( 'لغو', 'nobat-yar' ); ?></button>
									</form>
								<?php elseif ( 'cancelled' === $apt->status ) : ?>
									<form class="ny-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="ny_appointment_status">
										<input type="hidden" name="apt_id" value="<?php echo (int) $apt->id; ?>">
										<input type="hidden" name="status" value="confirmed">
										<input type="hidden" name="back" value="<?php echo esc_attr( $base ); ?>">
										<?php wp_nonce_field( 'ny_apt_status' ); ?>
										<button class="button button-small" type="submit"><?php esc_html_e( 'بازیابی', 'nobat-yar' ); ?></button>
									</form>
								<?php endif; ?>
							<?php endif; ?>
							<a class="button button-small" href="<?php echo esc_url( ny_print_url( 'appointment', (int) $apt->id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'چاپ', 'nobat-yar' ); ?></a>
							<?php if ( 'completed' === $apt->status && (int) $apt->total_amount > 0 ) : ?>
								<a class="button button-small" href="<?php echo esc_url( ny_print_url( 'receipt', (int) $apt->id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'فاکتور', 'nobat-yar' ); ?></a>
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
		<h1><?php echo $is_new ? esc_html__( 'افزودن نوبت', 'nobat-yar' ) : esc_html__( 'ویرایش نوبت #' . (int) $apt->id, 'nobat-yar' ); ?></h1>
		<p>
			<a class="button" href="<?php echo esc_url( $base_url ); ?>">← <?php esc_html_e( 'بازگشت به لیست', 'nobat-yar' ); ?></a>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ny-form-admin">
			<input type="hidden" name="action" value="ny_save_appointment">
			<input type="hidden" name="apt_id" value="<?php echo $is_new ? 0 : (int) $apt->id; ?>">
			<input type="hidden" name="base_url" value="<?php echo esc_attr( $base_url ); ?>">
			<?php wp_nonce_field( 'ny_save_appointment' ); ?>

			<table class="form-table">
				<tr>
					<th><label for="f_doctor"><?php esc_html_e( 'پزشک *', 'nobat-yar' ); ?></label></th>
					<td>
						<select name="doctor_id" id="f_doctor" class="ny-doctor-select">
							<option value=""><?php esc_html_e( 'انتخاب کنید…', 'nobat-yar' ); ?></option>
							<?php foreach ( $doctors as $d ) : ?>
								<option value="<?php echo (int) $d->ID; ?>" <?php selected( $doctor_id, (int) $d->ID ); ?>><?php echo esc_html( get_the_title( $d ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th><label for="f_date"><?php esc_html_e( 'تاریخ *', 'nobat-yar' ); ?></label></th>
					<td><input type="date" name="appointment_date" id="f_date" value="<?php echo esc_attr( $date ); ?>" class="ny-date-input"></td>
				</tr>
				<tr>
					<th><label for="f_time"><?php esc_html_e( 'ساعت *', 'nobat-yar' ); ?></label></th>
					<td>
						<select name="appointment_time" id="f_time" class="ny-time-select">
							<?php if ( $time && $is_new ) : ?>
								<option value="<?php echo esc_attr( $time ); ?>"><?php echo esc_html( $time ); ?></option>
							<?php elseif ( $time ) : ?>
								<option value="<?php echo esc_attr( $time ); ?>"><?php echo esc_html( $time ); ?> (<?php esc_html_e( 'وضعیت فعلی', 'nobat-yar' ); ?>)</option>
							<?php endif; ?>
						</select>
						<span class="description"><?php esc_html_e( 'پس از انتخاب پزشک و تاریخ، ساعت‌های خالی بارگذاری می‌شود.', 'nobat-yar' ); ?></span>
					</td>
				</tr>
				<tr>
					<th><label for="f_name"><?php esc_html_e( 'نام بیمار *', 'nobat-yar' ); ?></label></th>
					<td><input type="text" name="patient_name" id="f_name" class="regular-text" value="<?php echo $apt ? esc_attr( $apt->patient_name ) : ''; ?>" required></td>
				</tr>
				<tr>
					<th><label for="f_phone"><?php esc_html_e( 'تلفن بیمار', 'nobat-yar' ); ?></label></th>
					<td><input type="text" name="patient_phone" id="f_phone" class="regular-text" value="<?php echo $apt ? esc_attr( $apt->patient_phone ) : ''; ?>" dir="ltr"></td>
				</tr>
				<tr>
					<th><label for="f_status"><?php esc_html_e( 'وضعیت', 'nobat-yar' ); ?></label></th>
					<td>
						<select name="status" id="f_status">
							<?php
							$current_status = $apt ? $apt->status : 'confirmed';
							foreach ( NY_U::statuses() as $key => $label ) :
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
					<th><label for="f_deposit"><?php esc_html_e( 'پیش‌پرداخت (تومان)', 'nobat-yar' ); ?></label></th>
					<td><input type="number" name="deposit_amount" id="f_deposit" min="0" step="1000" value="<?php echo $apt ? (int) $apt->deposit_amount : (int) NY_U::settings()['deposit']; ?>"></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'پرداخت شده؟', 'nobat-yar' ); ?></th>
					<td><label><input type="checkbox" name="paid" value="1" <?php checked( $apt ? (int) $apt->paid : 0 ); ?>> <?php esc_html_e( 'بله، پرداخت شده است', 'nobat-yar' ); ?></label></td>
				</tr>
				<tr>
					<th><label for="f_notes"><?php esc_html_e( 'یادداشت', 'nobat-yar' ); ?></label></th>
					<td><textarea name="notes" id="f_notes" class="large-text" rows="3"><?php echo $apt ? esc_textarea( (string) $apt->notes ) : ''; ?></textarea></td>
				</tr>
			</table>

			<?php submit_button( $is_new ? __( 'ثبت نوبت', 'nobat-yar' ) : __( 'ذخیره‌ی تغییرات', 'nobat-yar' ) ); ?>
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
		$services   = NY_Doctor::services( $doctor_id );
		$visit      = NY_Doctor::price( $doctor_id );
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
		<h1><?php esc_html_e( 'تسویه و ثبت خدمات', 'nobat-yar' ); ?></h1>
		<p>
			<a class="button" href="<?php echo esc_url( $base_url ); ?>">← <?php esc_html_e( 'بازگشت به لیست', 'nobat-yar' ); ?></a>
		</p>

		<div class="ny-settle-info">
			<strong><?php echo esc_html( $apt->patient_name ); ?></strong> —
			<?php echo esc_html( get_the_title( $doctor_id ) ); ?> —
			<?php echo esc_html( NY_U::fa_date( $apt->appointment_date, true ) . ' ' . NY_U::fa_time( $apt->appointment_time ) ); ?>
			<?php if ( (int) $apt->total_amount > 0 ) : ?>
				— <?php esc_html_e( 'مجموع فعلی:', 'nobat-yar' ); ?> <?php echo esc_html( NY_U::fa_price( (int) $apt->total_amount ) ); ?> <?php esc_html_e( 'تومان', 'nobat-yar' ); ?>
			<?php endif; ?>
		</div>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ny-form-admin">
			<input type="hidden" name="action" value="ny_settle">
			<input type="hidden" name="apt_id" value="<?php echo (int) $apt->id; ?>">
			<input type="hidden" name="base_url" value="<?php echo esc_attr( $base_url ); ?>">
			<?php wp_nonce_field( 'ny_settle' ); ?>

			<table class="widefat ny-settle-table">
				<thead>
					<tr>
						<th style="width:40px"><?php esc_html_e( '✔', 'nobat-yar' ); ?></th>
						<th><?php esc_html_e( 'خدمت', 'nobat-yar' ); ?></th>
						<th><?php esc_html_e( 'قیمت (تومان)', 'nobat-yar' ); ?></th>
						<th style="width:100px"><?php esc_html_e( 'تعداد', 'nobat-yar' ); ?></th>
						<th style="width:140px"><?php esc_html_e( 'مبلغ', 'nobat-yar' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr class="ny-visit-row" data-visit="<?php echo (int) $visit; ?>">
						<td><input type="checkbox" name="include_visit" value="1" id="ny_include_visit" checked></td>
						<td>
							<label for="ny_include_visit"><?php esc_html_e( 'مبلغ ویزیت', 'nobat-yar' ); ?></label>
							<?php if ( $visit <= 0 ) : ?>
								<span class="description"><?php esc_html_e( '(مبلغ ویزیت برای این پزشک تعریف نشده)', 'nobat-yar' ); ?></span>
							<?php endif; ?>
						</td>
						<td dir="ltr"><?php echo esc_html( NY_U::fa_price( $visit ) ); ?></td>
						<td>1</td>
						<td class="ny-row-total" dir="ltr"><?php echo esc_html( NY_U::fa_price( $visit ) ); ?></td>
					</tr>
					<?php foreach ( $services as $i => $svc ) :
						$name  = isset( $svc['name'] ) ? $svc['name'] : '';
						$price = isset( $svc['price'] ) ? (int) $svc['price'] : 0;
						$qty   = isset( $existing[ $name ] ) ? $existing[ $name ] : 0;
						$on    = $qty > 0;
						?>
						<tr class="ny-svc-line" data-price="<?php echo (int) $price; ?>">
							<td><input type="checkbox" name="svc_on[]" value="<?php echo (int) $i; ?>" class="ny-svc-check" <?php checked( $on ); ?>></td>
							<td><?php echo esc_html( $name ); ?></td>
							<td dir="ltr"><?php echo esc_html( NY_U::fa_price( $price ) ); ?></td>
							<td><input type="number" name="svc_qty[<?php echo (int) $i; ?>]" value="<?php echo (int) ( $on ? $qty : 1 ); ?>" min="1" class="ny-svc-qty small-text"></td>
							<td class="ny-row-total" dir="ltr"><?php echo esc_html( NY_U::fa_price( $on ? $price * $qty : $price ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					<?php if ( empty( $services ) ) : ?>
						<tr><td colspan="5" class="description"><?php esc_html_e( 'خدمتی برای این پزشک تعریف نشده است. می‌توانید از «افزودن خدمت سفارشی» استفاده کنید یا در ویرایش پزشک خدمات را اضافه کنید.', 'nobat-yar' ); ?></td></tr>
					<?php endif; ?>
				</tbody>
			</table>

			<p>
				<button type="button" class="button" id="ny-add-custom"><?php esc_html_e( '+ افزودن خدمت سفارشی', 'nobat-yar' ); ?></button>
			</p>
			<table class="widefat ny-settle-table" id="ny-custom-services" style="display:none">
				<thead>
					<tr>
						<th><?php esc_html_e( 'نام خدمت', 'nobat-yar' ); ?></th>
						<th><?php esc_html_e( 'قیمت (تومان)', 'nobat-yar' ); ?></th>
						<th style="width:100px"><?php esc_html_e( 'تعداد', 'nobat-yar' ); ?></th>
						<th style="width:140px"><?php esc_html_e( 'مبلغ', 'nobat-yar' ); ?></th>
						<th style="width:40px"></th>
					</tr>
				</thead>
				<tbody></tbody>
			</table>

			<div class="ny-total-box">
				<span><?php esc_html_e( 'مجموع کل:', 'nobat-yar' ); ?></span>
				<span class="ny-total-value" id="ny-total" dir="ltr"><?php echo esc_html( NY_U::fa_price( (int) $apt->total_amount > 0 ? $apt->total_amount : $visit ) ); ?> <?php esc_html_e( 'تومان', 'nobat-yar' ); ?></span>
			</div>

			<?php submit_button( __( 'ذخیره و انجام‌شده کردن نوبت', 'nobat-yar' ), 'primary', 'ny_settle_submit' ); ?>
			<span class="button" id="ny-print-after" style="display:none"><?php esc_html_e( 'چاپ فاکتور', 'nobat-yar' ); ?></span>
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
		check_admin_referer( 'ny_save_appointment' );
		$back = ! empty( $_POST['base_url'] ) ? esc_url_raw( wp_unslash( $_POST['base_url'] ) ) : admin_url( 'admin.php?page=ny_appointments' );

		$apt_id = isset( $_POST['apt_id'] ) ? (int) $_POST['apt_id'] : 0;
		$apt    = $apt_id ? NY_Appointment::get( $apt_id ) : null;

		$doctor_id = isset( $_POST['doctor_id'] ) ? (int) $_POST['doctor_id'] : ( $apt ? (int) $apt->doctor_id : 0 );
		if ( ! $doctor_id || ! self::user_can_manage_doctor( $doctor_id ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'شما دسترسی روی این پزشک را ندارید.', 'nobat-yar' ) ) );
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
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'نام بیمار الزامی است.', 'nobat-yar' ) ) );
			exit;
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'تاریخ معتبر نیست.', 'nobat-yar' ) ) );
			exit;
		}
		if ( ! preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', $time ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'ساعت معتبر نیست.', 'nobat-yar' ) ) );
			exit;
		}
		$time = sprintf( '%02d:%s', (int) substr( $time, 0, 2 ), substr( $time, 3, 2 ) );
		if ( ! array_key_exists( $status, NY_U::statuses() ) ) {
			$status = 'confirmed';
		}

		// چک تداخل (وقتی وضعیت فعال است).
		if ( in_array( $status, array( 'pending', 'confirmed' ), true ) ) {
			if ( ! NY_Appointment::doctor_works_on( $doctor_id, $date ) ) {
				wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'این پزشک در روز انتخابی نوبت نمی‌دهد.', 'nobat-yar' ) ) );
				exit;
			}
			if ( ! in_array( $time, NY_Appointment::all_slots( $doctor_id, $date ), true ) ) {
				wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'ساعت انتخابی در ساعات کاری این پزشک نیست.', 'nobat-yar' ) ) );
				exit;
			}
			if ( NY_Appointment::slot_taken( $doctor_id, $date, $time, $apt_id ) ) {
				wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'این ساعت قبلاً گرفته شده است.', 'nobat-yar' ) ) );
				exit;
			}
		}

		if ( $apt ) {
			NY_Appointment::update(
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
			$msg = __( 'نوبت با موفقیت به‌روزرسانی شد.', 'nobat-yar' );
		} else {
			$new = NY_Appointment::create(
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
				wp_safe_redirect( NY_U::url_with_msg( $back, 'error', $new->get_error_message() ) );
				exit;
			}
			$msg = __( 'نوبت جدید ثبت شد. کد رهگیری: ' . NY_Appointment::get( $new )->tracking_code, 'nobat-yar' );
		}

		wp_safe_redirect( NY_U::url_with_msg( $back, 'ok', $msg ) );
		exit;
	}

	/**
	 * تسویه: ثبت خدمات + مجموع + انجام‌شده.
	 */
	public static function settle_appointment() {
		check_admin_referer( 'ny_settle' );
		$back = ! empty( $_POST['base_url'] ) ? esc_url_raw( wp_unslash( $_POST['base_url'] ) ) : admin_url( 'admin.php?page=ny_appointments' );

		$apt_id = isset( $_POST['apt_id'] ) ? (int) $_POST['apt_id'] : 0;
		$apt    = $apt_id ? NY_Appointment::get( $apt_id ) : null;
		if ( ! $apt || ! self::user_can_manage_doctor( (int) $apt->doctor_id ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'دسترسی ندارید.', 'nobat-yar' ) ) );
			exit;
		}

		$doctor_id = (int) $apt->doctor_id;
		$services  = NY_Doctor::services( $doctor_id );
		$visit     = NY_Doctor::price( $doctor_id );

		$include_visit = ! empty( $_POST['include_visit'] );
		$svc_on        = isset( $_POST['svc_on'] ) && is_array( $_POST['svc_on'] ) ? array_map( 'intval', wp_unslash( $_POST['svc_on'] ) ) : array();
		$svc_qty       = isset( $_POST['svc_qty'] ) && is_array( $_POST['svc_qty'] ) ? (array) wp_unslash( $_POST['svc_qty'] ) : array();

		$items = array();
		if ( $include_visit && $visit > 0 ) {
			$items[] = array(
				'name'  => __( 'مبلغ ویزیت', 'nobat-yar' ),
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

		NY_Appointment::update(
			$apt_id,
			array(
				'status'       => 'completed',
				'services'     => wp_json_encode( $items ),
				'total_amount' => (int) $total,
			)
		);

		// به صفحه‌ی چاپ فاکتور می‌رویم.
		wp_safe_redirect( ny_print_url( 'receipt', $apt_id ) );
		exit;
	}

	/**
	 * تغییر سریع وضعیت (لغو/بازیابی از جدول).
	 */
	public static function quick_status() {
		check_admin_referer( 'ny_apt_status' );
		$back = ! empty( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : admin_url( 'admin.php?page=ny_appointments' );
		$id   = isset( $_POST['apt_id'] ) ? (int) $_POST['apt_id'] : 0;
		$st   = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';

		$apt = $id ? NY_Appointment::get( $id ) : null;
		if ( ! $apt || ! self::user_can_manage_doctor( (int) $apt->doctor_id ) ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'دسترسی ندارید.', 'nobat-yar' ) ) );
			exit;
		}
		if ( ! array_key_exists( $st, NY_U::statuses() ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		NY_Appointment::set_status( $id, $st );
		wp_safe_redirect( NY_U::url_with_msg( $back, 'ok', __( 'وضعیت نوبت تغییر کرد.', 'nobat-yar' ) ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * اطلاعیه‌ها
	 * ------------------------------------------------------------------ */

	/**
	 * صفحه‌ی اطلاعیه‌ها.
	 */
	public static function screen_announcements() {
		if ( ! current_user_can( 'ny_manage_all' ) ) {
			return;
		}
		$flash     = NY_U::get_flash();
		$list      = NY_U::announcements();
		$doctors   = NY_Doctor::all();
		$base_url  = admin_url( 'admin.php?page=ny_announcements_page' );
		?>
		<div class="wrap ny-admin-wrap">
			<h1><?php esc_html_e( 'اطلاعیه‌ها', 'nobat-yar' ); ?></h1>
			<p class="description"><?php esc_html_e( 'اطلاعیه‌های سراسری در صفحه‌ی رزرو نمایش داده می‌شوند. اگر «پزشک»، «تاریخ» و «ساعت» را برای یک اطلاعیه مشخص کنید، همان ساعت از رزرو خارج می‌شود (مثلاً: دکتر فلانی ساعت ۱۰ صبح امروز نیست).', 'nobat-yar' ); ?></p>

			<?php if ( $flash[1] !== '' ) : ?>
				<div class="notice notice-<?php echo 'error' === $flash[0] ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $flash[1] ); ?></p></div>
			<?php endif; ?>

			<div class="ny-two-col">
				<div class="ny-col">
					<h2><?php esc_html_e( 'افزودن اطلاعیه', 'nobat-yar' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ny-form-admin">
						<input type="hidden" name="action" value="ny_announcement_add">
						<input type="hidden" name="back" value="<?php echo esc_attr( $base_url ); ?>">
						<?php wp_nonce_field( 'ny_announcement' ); ?>
						<p><label><?php esc_html_e( 'عنوان (اختیاری)', 'nobat-yar' ); ?></label><br>
							<input type="text" name="title" class="regular-text" placeholder="<?php esc_attr_e( 'مثلاً: عدم حضور پزشک', 'nobat-yar' ); ?>"></p>
						<p><label><?php esc_html_e( 'متن اطلاعیه', 'nobat-yar' ); ?></label><br>
							<textarea name="text" class="large-text" rows="3" placeholder="<?php esc_attr_e( 'مثلاً: دکتر از ۱۵ تیر تا ۲۰ تیر مرخصی است', 'nobat-yar' ); ?>"></textarea></p>
						<p>
							<label><?php esc_html_e( 'مختص به پزشک (اختیاری)', 'nobat-yar' ); ?></label><br>
							<select name="doctor_id">
								<option value="0"><?php esc_html_e( 'سراسری (همه‌ی پزشکان)', 'nobat-yar' ); ?></option>
								<?php foreach ( $doctors as $d ) : ?>
									<option value="<?php echo (int) $d->ID; ?>"><?php echo esc_html( get_the_title( $d ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<p class="description"><?php esc_html_e( 'دو فیلد زیر اختیاری است؛ اگر هر سه (پزشک + تاریخ + ساعت) تکمیل شود، آن ساعت مسدود می‌شود:', 'nobat-yar' ); ?></p>
						<p>
							<label><?php esc_html_e( 'تاریخ', 'nobat-yar' ); ?></label><br>
							<input type="date" name="date">
						</p>
						<p>
							<label><?php esc_html_e( 'ساعت', 'nobat-yar' ); ?></label><br>
							<input type="time" name="time">
						</p>
						<?php submit_button( __( 'ثبت اطلاعیه', 'nobat-yar' ) ); ?>
					</form>
				</div>
				<div class="ny-col">
					<h2><?php esc_html_e( 'اطلاعیه‌های ثبت‌شده', 'nobat-yar' ); ?></h2>
					<table class="widefat ny-announce-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'عنوان', 'nobat-yar' ); ?></th>
								<th><?php esc_html_e( 'متن', 'nobat-yar' ); ?></th>
								<th><?php esc_html_e( 'پزشک', 'nobat-yar' ); ?></th>
								<th><?php esc_html_e( 'تاریخ / ساعت', 'nobat-yar' ); ?></th>
								<th></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $list ) ) : ?>
								<tr><td colspan="5"><?php esc_html_e( 'اطلاعیه‌ای ثبت نشده است.', 'nobat-yar' ); ?></td></tr>
							<?php endif; ?>
							<?php foreach ( $list as $a ) : ?>
								<tr>
									<td><?php echo esc_html( ! empty( $a['title'] ) ? $a['title'] : '—' ); ?></td>
									<td><?php echo esc_html( $a['text'] ); ?></td>
									<td><?php echo 0 === (int) $a['doctor_id'] ? esc_html__( 'سراسری', 'nobat-yar' ) : esc_html( get_the_title( (int) $a['doctor_id'] ) ); ?></td>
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
										<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'حذف شود؟', 'nobat-yar' ) ); ?>');">
											<input type="hidden" name="action" value="ny_announcement_delete">
											<input type="hidden" name="ann_id" value="<?php echo esc_attr( $a['id'] ); ?>">
											<input type="hidden" name="back" value="<?php echo esc_attr( $base_url ); ?>">
											<?php wp_nonce_field( 'ny_announcement_del' ); ?>
											<button class="button button-small button-link-delete" type="submit"><?php esc_html_e( 'حذف', 'nobat-yar' ); ?></button>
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
		check_admin_referer( 'ny_announcement' );
		$back = ! empty( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : admin_url( 'admin.php?page=ny_announcements_page' );

		if ( ! current_user_can( 'ny_manage_all' ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$text  = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : '';
		$doc   = isset( $_POST['doctor_id'] ) ? (int) $_POST['doctor_id'] : 0;
		$date  = isset( $_POST['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '';
		$time  = isset( $_POST['time'] ) && preg_match( '/^([01]?\d|2[0-3]):[0-5]\d$/', (string) $_POST['time'] ) ? sanitize_text_field( wp_unslash( $_POST['time'] ) ) : '';

		if ( $title === '' && $text === '' ) {
			wp_safe_redirect( NY_U::url_with_msg( $back, 'error', __( 'متن اطلاعیه را پر کنید.', 'nobat-yar' ) ) );
			exit;
		}

		$list = NY_U::announcements();
		$list[] = array(
			'id'        => time() . wp_rand( 10, 99 ),
			'title'     => $title,
			'text'      => $text,
			'doctor_id' => $doc,
			'date'      => $date,
			'time'      => $time,
			'created'   => current_time( 'mysql' ),
		);
		update_option( 'ny_announcements', $list );
		wp_safe_redirect( NY_U::url_with_msg( $back, 'ok', __( 'اطلاعیه ثبت شد.', 'nobat-yar' ) ) );
		exit;
	}

	/**
	 * حذف اطلاعیه.
	 */
	public static function delete_announcement() {
		check_admin_referer( 'ny_announcement_del' );
		$back = ! empty( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : admin_url( 'admin.php?page=ny_announcements_page' );

		if ( ! current_user_can( 'ny_manage_all' ) ) {
			wp_safe_redirect( $back );
			exit;
		}
		$id   = isset( $_POST['ann_id'] ) ? (string) wp_unslash( $_POST['ann_id'] ) : '';
		$list = NY_U::announcements();
		$kept = array();
		foreach ( $list as $a ) {
			if ( (string) $a['id'] !== (string) $id ) {
				$kept[] = $a;
			}
		}
		update_option( 'ny_announcements', $kept );
		wp_safe_redirect( NY_U::url_with_msg( $back, 'ok', __( 'اطلاعیه حذف شد.', 'nobat-yar' ) ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * تنظیمات
	 * ------------------------------------------------------------------ */

	/**
	 * صفحه‌ی تنظیمات.
	 */
	public static function screen_settings() {
		if ( ! current_user_can( 'ny_manage_all' ) ) {
			return;
		}
		$s     = NY_U::settings();
		$flash = NY_U::get_flash();
		?>
		<div class="wrap ny-admin-wrap">
			<h1><?php esc_html_e( 'تنظیمات نوبت‌دهی', 'nobat-yar' ); ?></h1>
			<?php if ( $flash[1] !== '' ) : ?>
				<div class="notice notice-<?php echo 'error' === $flash[0] ? 'error' : 'success'; ?> is-dismissible"><p><?php echo esc_html( $flash[1] ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ny-form-admin">
				<input type="hidden" name="action" value="ny_settings_save">
				<?php wp_nonce_field( 'ny_settings' ); ?>
				<table class="form-table">
					<tr>
						<th><label for="st_deposit"><?php esc_html_e( 'پیش‌پرداخت رزرو (تومان)', 'nobat-yar' ); ?></label></th>
						<td>
							<input type="number" id="st_deposit" name="deposit" min="0" step="1000" value="<?php echo (int) $s['deposit']; ?>">
							<span class="description"><?php esc_html_e( 'مبلغ ناچیز رزرو (مثلاً ۵۰۰۰). اگر ۰ باشد، پیش‌پرداخت گرفته نمی‌شود.', 'nobat-yar' ); ?></span>
						</td>
					</tr>
					<tr>
						<th><label for="st_currency"><?php esc_html_e( 'واحد پول', 'nobat-yar' ); ?></label></th>
						<td><input type="text" id="st_currency" name="currency" class="regular-text" value="<?php echo esc_attr( $s['currency'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="st_days"><?php esc_html_e( 'نمایش چند روز آینده', 'nobat-yar' ); ?></label></th>
						<td>
							<input type="number" id="st_days" name="days_ahead" min="1" max="120" value="<?php echo (int) $s['days_ahead']; ?>">
							<span class="description"><?php esc_html_e( 'تعداد روزهای کاری آینده‌ای که به بیمار نمایش داده می‌شود.', 'nobat-yar' ); ?></span>
						</td>
					</tr>
					<tr>
						<th><label for="st_duration"><?php esc_html_e( 'مدت پیش‌فرض نوبت (دقیقه)', 'nobat-yar' ); ?></label></th>
						<td><input type="number" id="st_duration" name="duration" min="5" max="240" step="5" value="<?php echo (int) $s['duration']; ?>"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'پرداخت آنلاین', 'nobat-yar' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="enable_woo" value="1" <?php checked( ! empty( $s['enable_woo'] ) ); ?>>
								<?php esc_html_e( 'دریافت پیش‌پرداخت با ووکامرس', 'nobat-yar' ); ?>
							</label>
							<br>
							<span class="description">
								<?php
								if ( ny_is_woo_active() ) {
									esc_html_e( 'ووکامرس فعال است. با رزرو، سفارشی برای پیش‌پرداخت ساخته و بیمار به چک‌اوت هدایت می‌شود؛ پس از پرداخت، نوبت تأیید می‌شود.', 'nobat-yar' );
								} else {
									esc_html_e( 'ووکامرس فعال نیست؛ تا نصب ووکامرس، رزرو بدون پرداخت آنلاین انجام می‌شود.', 'nobat-yar' );
								}
								?>
							</span>
						</td>
					</tr>
					<tr>
						<th><label for="st_paynote"><?php esc_html_e( 'نویسه‌ی پرداخت', 'nobat-yar' ); ?></label></th>
						<td>
							<textarea id="st_paynote" name="payment_note" class="large-text" rows="2"><?php echo esc_textarea( $s['payment_note'] ); ?></textarea>
							<span class="description"><?php esc_html_e( 'در صورت غیرفعال بودن پرداخت آنلاین، این متن به بیمار نمایش داده می‌شود.', 'nobat-yar' ); ?></span>
						</td>
					</tr>
					<tr>
						<th><label for="st_header"><?php esc_html_e( 'نام مطب (بالای فاکتور/کارت)', 'nobat-yar' ); ?></label></th>
						<td><input type="text" id="st_header" name="receipt_header" class="regular-text" value="<?php echo esc_attr( $s['receipt_header'] ); ?>"></td>
					</tr>
					<tr>
						<th><label for="st_footer"><?php esc_html_e( 'متن پایانی فاکتور', 'nobat-yar' ); ?></label></th>
						<td><input type="text" id="st_footer" name="receipt_footer" class="regular-text" value="<?php echo esc_attr( $s['receipt_footer'] ); ?>"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'لغو توسط بیمار', 'nobat-yar' ); ?></th>
						<td>
							<label><input type="checkbox" name="allow_patient_cancel" value="1" <?php checked( ! empty( $s['allow_patient_cancel'] ) ); ?>> <?php esc_html_e( 'بیمار بتواند نوبتش را لغو کند', 'nobat-yar' ); ?></label>
					<p>
							<label for="st_cancel_hours"><?php esc_html_e( 'حداقل زمان باقی‌مانده برای لغو (ساعت):', 'nobat-yar' ); ?></label>
							<input type="number" id="st_cancel_hours" name="cancel_hours" min="0" max="720" value="<?php echo (int) $s['cancel_hours']; ?>">
						</p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'ایمیل', 'nobat-yar' ); ?></th>
					<td>
						<label><input type="checkbox" name="email_notify" value="1" <?php checked( ! empty( $s['email_notify'] ) ); ?>> <?php esc_html_e( 'ارسال ایمیل به بیمار بعد از ثبت/تأیید نوبت', 'nobat-yar' ); ?></label>
						<p class="description"><?php esc_html_e( 'جزئیات نوبت، کد رهگیری و لینک چاپ به ایمیل حساب بیمار ارسال می‌شود.', 'nobat-yar' ); ?></p>
					</td>
				</tr>
			</table>
				<?php submit_button( __( 'ذخیره‌ی تنظیمات', 'nobat-yar' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * ذخیره‌ی تنظیمات.
	 */
	public static function save_settings() {
		check_admin_referer( 'ny_settings' );
		$back = admin_url( 'admin.php?page=ny_settings_page' );

		if ( ! current_user_can( 'ny_manage_all' ) ) {
			wp_safe_redirect( $back );
			exit;
		}

		$s = NY_U::settings();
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
		$s['email_notify']         = ! empty( $_POST['email_notify'] ) ? 1 : 0;

		update_option( 'ny_settings', $s );
		wp_safe_redirect( NY_U::url_with_msg( $back, 'ok', __( 'تنظیمات ذخیره شد.', 'nobat-yar' ) ) );
		exit;
	}
}
