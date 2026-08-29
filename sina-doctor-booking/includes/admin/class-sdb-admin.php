<?php
/**
 * پیشخوان وردپرس: منوها، پزشکان، اطلاعیه‌های سراسری، منشی‌ها، تنظیمات.
 *
 * @package Sina_Doctor_Booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس مدیریت پیشخوان.
 */
class SDB_Admin {

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );

		add_action( 'admin_post_sdb_save_doctor', array( $this, 'save_doctor' ) );
		add_action( 'admin_post_sdb_delete_doctor', array( $this, 'delete_doctor' ) );
		add_action( 'admin_post_sdb_save_gannounce', array( $this, 'save_global_announcement' ) );
		add_action( 'admin_post_sdb_delete_gannounce', array( $this, 'delete_global_announcement' ) );
		add_action( 'admin_post_sdb_save_settings', array( $this, 'save_settings' ) );
		add_action( 'admin_post_sdb_assign_secretary', array( $this, 'assign_secretary' ) );
		add_action( 'admin_post_sdb_unassign_secretary', array( $this, 'unassign_secretary' ) );
		add_action( 'admin_post_sdb_recreate_pages', array( $this, 'recreate_pages' ) );
	}

	/**
	 * ثبت منوها.
	 */
	public function menus() {
		add_menu_page(
			'نوبت‌دهی سینا',
			'نوبت‌دهی سینا',
			'manage_options',
			'sdb-dashboard',
			array( $this, 'page_dashboard' ),
			'dashicons-calendar-alt',
			26
		);
		add_submenu_page( 'sdb-dashboard', 'پیشخوان', 'پیشخوان', 'manage_options', 'sdb-dashboard', array( $this, 'page_dashboard' ) );
		add_submenu_page( 'sdb-dashboard', 'پزشکان', 'پزشکان', 'manage_options', 'sdb-doctors', array( $this, 'page_doctors' ) );
		add_submenu_page( 'sdb-dashboard', 'مدیریت نوبت‌ها', 'مدیریت نوبت‌ها', 'manage_options', 'sdb-manager', array( $this, 'page_manager' ) );
		add_submenu_page( 'sdb-dashboard', 'اطلاعیه‌های سراسری', 'اطلاعیه‌های سراسری', 'manage_options', 'sdb-announcements', array( $this, 'page_announcements' ) );
		add_submenu_page( 'sdb-dashboard', 'منشی‌ها', 'منشی‌ها', 'manage_options', 'sdb-secretaries', array( $this, 'page_secretaries' ) );
		add_submenu_page( 'sdb-dashboard', 'تنظیمات', 'تنظیمات', 'manage_options', 'sdb-settings', array( $this, 'page_settings' ) );
	}

	/**
	 * دارایی‌های پیشخوان.
	 *
	 * @param string $hook هوک صفحه.
	 */
	public function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, 'sdb-' ) ) {
			return;
		}
		wp_enqueue_style( 'sdb-font' );
		wp_enqueue_style( 'sdb-admin' );

		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.RecommendedNonce
		if ( 'sdb-manager' === $page ) {
			wp_enqueue_style( 'sdb-frontend' );
			wp_enqueue_script( 'sdb-manager' );
			wp_localize_script( 'sdb-manager', 'SDB_MGR', SDB_Shortcodes::manager_data() );
		}
		if ( 'sdb-doctors' === $page ) {
			wp_enqueue_media();
			wp_enqueue_script( 'sdb-admin-doctors' );
		}
	}

	/**
	 * نمایش پیام‌های مدیریتی.
	 */
	public function notices() {
		if ( empty( $_GET['sdb_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.RecommendedNonce
			return;
		}
		$msg  = sanitize_text_field( wp_unslash( $_GET['sdb_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.RecommendedNonce
		$type = isset( $_GET['sdb_err'] ) ? 'error' : 'success'; // phpcs:ignore WordPress.Security.NonceVerification.RecommendedNonce
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $type ), esc_html( $msg ) );
	}

	/**
	 * بازگردانی به صفحه با پیام.
	 *
	 * @param string $page   صفحه.
	 * @param string $msg    پیام.
	 * @param bool   $is_err خطا؟
	 * @param array  $extra  آرگومان‌های اضافه.
	 */
	private function redirect( $page, $msg, $is_err = false, $extra = array() ) {
		$args = array_merge( array( 'page' => $page, 'sdb_msg' => $msg ), $extra );
		if ( $is_err ) {
			$args['sdb_err'] = 1;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/* -------------------------------------------------------------------------
	 * پیشخوان
	 * ---------------------------------------------------------------------- */

	/**
	 * صفحه‌ی پیشخوان افزونه.
	 */
	public function page_dashboard() {
		sdb_expire_stale_pending();
		global $wpdb;
		$table_a = SDB_DB::table( 'appointments' );
		$table_d = SDB_DB::table( 'doctors' );
		$today   = sdb_today();

		$stats = array(
			'doctors'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_d} WHERE active = 1" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'today'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_a} WHERE appt_date = %s AND status != 'cancelled'", $today ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'booked'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_a} WHERE status = 'booked' AND appt_date >= CURDATE()" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			'visited'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_a} WHERE status = 'visited'" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT a.*, d.name AS doctor_name FROM {$table_a} a LEFT JOIN {$table_d} d ON d.id = a.doctor_id WHERE a.appt_date = %s ORDER BY a.start_time ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$today
			)
		);
		?>
		<div class="wrap sdb-admin" dir="rtl">
			<h1>پیشخوان نوبت‌دهی سینا</h1>
			<p class="description">امروز: <strong><?php echo esc_html( sdb_fa_date( $today, true ) ); ?></strong></p>

			<div class="sdb-cards">
				<div class="sdb-card"><span class="sdb-card-num"><?php echo esc_html( sdb_fa_num( $stats['doctors'] ) ); ?></span> پزشک فعال</div>
				<div class="sdb-card"><span class="sdb-card-num"><?php echo esc_html( sdb_fa_num( $stats['today'] ) ); ?></span> نوبت امروز</div>
				<div class="sdb-card"><span class="sdb-card-num"><?php echo esc_html( sdb_fa_num( $stats['booked'] ) ); ?></span> رزرو در راه</div>
				<div class="sdb-card"><span class="sdb-card-num"><?php echo esc_html( sdb_fa_num( $stats['visited'] ) ); ?></span> ویزیت‌شده (کل)</div>
			</div>

			<div class="sdb-cols">
				<div class="sdb-col">
					<h2>نوبت‌های امروز</h2>
					<?php if ( ! $rows ) : ?>
						<p>نوبتی برای امروز ثبت نشده است.</p>
					<?php else : ?>
						<table class="widefat striped">
							<thead><tr><th>ساعت</th><th>بیمار</th><th>پزشک</th><th>وضعیت</th><th>کد رهگیری</th><th></th></tr></thead>
							<tbody>
							<?php foreach ( $rows as $r ) : ?>
								<tr>
									<td><?php echo esc_html( sdb_fa_time( $r->start_time ) ); ?></td>
									<td><?php echo esc_html( $r->patient_name ); ?><br><small><?php echo esc_html( sdb_fa_num( $r->patient_phone ) ); ?></small></td>
									<td><?php echo esc_html( $r->doctor_name ); ?></td>
									<td><?php echo esc_html( sdb_status_label( $r->status ) ); ?></td>
									<td><code><?php echo esc_html( $r->tracking_code ); ?></code></td>
									<td><a class="button button-small" target="_blank" href="<?php echo esc_url( SDB_Print::url( 'slip', $r->id ) ); ?>">رسید</a></td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
				<div class="sdb-col sdb-col-side">
					<h2>راهنمای شورت‌کدها</h2>
					<ul class="sdb-help">
						<li><code>[sina_doctor_booking]</code> — ویزارد رزرو نوبت (صفحه‌ی اصلی)</li>
						<li><code>[sdb_patient_panel]</code> — پنل بیمار</li>
						<li><code>[sdb_secretary_panel]</code> — پنل منشی</li>
					</ul>
					<h2>وضعیت سیستم</h2>
					<ul class="sdb-help">
						<li>ووکامرس: <?php echo class_exists( 'WooCommerce' ) ? '✅ فعال' : '❌ غیرفعال (پرداخت آنلاین نیاز دارد)'; ?></li>
						<li>صفحه رزرو: <?php echo sdb_page_url( 'booking_page_id' ) ? '<a href="' . esc_url( sdb_page_url( 'booking_page_id' ) ) . '" target="_blank">مشاهده</a>' : '—'; ?></li>
						<li>صفحه پنل بیمار: <?php echo sdb_page_url( 'patient_page_id' ) ? '<a href="' . esc_url( sdb_page_url( 'patient_page_id' ) ) . '" target="_blank">مشاهده</a>' : '—'; ?></li>
						<li>صفحه پنل منشی: <?php echo sdb_page_url( 'secretary_page_id' ) ? '<a href="' . esc_url( sdb_page_url( 'secretary_page_id' ) ) . '" target="_blank">مشاهده</a>' : '—'; ?></li>
					</ul>
				</div>
			</div>
		</div>
		<?php
	}

	/* -------------------------------------------------------------------------
	 * پزشکان
	 * ---------------------------------------------------------------------- */

	/**
	 * صفحه‌ی پزشکان (لیست + فرم).
	 */
	public function page_doctors() {
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.RecommendedNonce
		if ( 'new' === $action || 'edit' === $action ) {
			$this->doctor_form( 'edit' === $action && isset( $_GET['id'] ) ? (int) $_GET['id'] : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.RecommendedNonce
			return;
		}
		$doctors = SDB_DB::get_doctors();
		?>
		<div class="wrap sdb-admin" dir="rtl">
			<h1>پزشکان <a href="<?php echo esc_url( admin_url( 'admin.php?page=sdb-doctors&action=new' ) ); ?>" class="page-title-action">افزودن پزشک جدید</a></h1>
			<?php if ( ! $doctors ) : ?>
				<p>هنوز پزشکی ثبت نشده است.</p>
			<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th>عکس</th><th>نام</th><th>تخصص</th><th>حق ویزیت</th><th>هزینه رزرو</th><th>وضعیت</th><th>اقدامات</th></tr></thead>
				<tbody>
				<?php foreach ( $doctors as $d ) : ?>
					<tr>
						<td><img src="<?php echo esc_url( sdb_doctor_photo( $d, 'thumbnail' ) ); ?>" style="width:44px;height:44px;border-radius:50%;object-fit:cover" alt=""></td>
						<td><strong><?php echo esc_html( $d->name ); ?></strong></td>
						<td><?php echo esc_html( $d->specialty ); ?></td>
						<td><?php echo esc_html( sdb_money( $d->visit_price ) ); ?></td>
						<td><?php echo null !== $d->booking_fee ? esc_html( sdb_money( $d->booking_fee ) ) : 'پیش‌فرض (' . esc_html( sdb_money( sdb_setting( 'default_booking_fee' ) ) ) . ')'; ?></td>
						<td><?php echo (int) $d->active ? '✅ فعال' : '⛔ غیرفعال'; ?></td>
						<td>
							<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=sdb-doctors&action=edit&id=' . (int) $d->id ) ); ?>">ویرایش</a>
							<a class="button button-small sdb-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sdb_delete_doctor&id=' . (int) $d->id ), 'sdb_delete_doctor_' . (int) $d->id ) ); ?>" onclick="return confirm('حذف پزشک؟ این کار قابل بازگشت نیست.');">حذف</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php endif; ?>
			<p class="description">برنامه‌ی نوبت، خدمات و اطلاعیه‌های هر پزشک از بخش «مدیریت نوبت‌ها» قابل تنظیم است.</p>
		</div>
		<?php
	}

	/**
	 * فرم افزودن/ویرایش پزشک.
	 *
	 * @param int $id شناسه (۰ = جدید).
	 */
	private function doctor_form( $id ) {
		$d = $id ? SDB_DB::get_doctor( $id ) : null;
		if ( $id && ! $d ) {
			$this->redirect( 'sdb-doctors', 'پزشک یافت نشد.', true );
		}
		?>
		<div class="wrap sdb-admin" dir="rtl">
			<h1><?php echo $id ? 'ویرایش پزشک' : 'افزودن پزشک جدید'; ?></h1>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sdb-settings-form">
				<input type="hidden" name="action" value="sdb_save_doctor">
				<input type="hidden" name="id" value="<?php echo (int) $id; ?>">
				<?php wp_nonce_field( 'sdb_save_doctor' ); ?>
				<table class="form-table">
					<tr>
						<th>نام و نام خانوادگی</th>
						<td><input type="text" name="name" class="regular-text" required value="<?php echo esc_attr( $d ? $d->name : '' ); ?>" placeholder="دکتر علی احمدی"></td>
					</tr>
					<tr>
						<th>تخصص</th>
						<td><input type="text" name="specialty" class="regular-text" value="<?php echo esc_attr( $d ? $d->specialty : '' ); ?>" placeholder="متخصص قلب و عروق"></td>
					</tr>
					<tr>
						<th>تلفن مطب</th>
						<td><input type="text" name="phone" class="regular-text" value="<?php echo esc_attr( $d ? $d->phone : '' ); ?>"></td>
					</tr>
					<tr>
						<th>حق‌الزحمه ویزیت (تومان)</th>
						<td><input type="number" min="0" name="visit_price" value="<?php echo esc_attr( $d ? (int) $d->visit_price : 200000 ); ?>">
						<p class="description">مبلغ پایه‌ی ویزیت که هنگام پذیرش با خدمات جمع می‌شود.</p></td>
					</tr>
					<tr>
						<th>هزینه رزرو نوبت (تومان)</th>
						<td><input type="number" min="0" name="booking_fee" value="<?php echo esc_attr( $d && null !== $d->booking_fee ? (int) $d->booking_fee : '' ); ?>" placeholder="خالی = مقدار سراسری">
						<p class="description">مبلغ ناچیز رزرو که بیمار هنگام ثبت نوبت می‌پردازد (پیش‌فرض سراسری: <?php echo esc_html( sdb_money( sdb_setting( 'default_booking_fee' ) ) ); ?>).</p></td>
					</tr>
					<tr>
						<th>عکس پزشک</th>
						<td>
							<input type="hidden" name="photo_id" id="sdb-photo-id" value="<?php echo esc_attr( $d ? (int) $d->photo_id : 0 ); ?>">
							<img id="sdb-photo-preview" src="<?php echo esc_url( sdb_doctor_photo( $d, 'thumbnail' ) ); ?>" style="width:90px;height:90px;border-radius:10px;object-fit:cover;display:block;margin-bottom:8px" alt="">
							<button type="button" class="button" id="sdb-select-photo">انتخاب از رسانه‌ها</button>
						</td>
					</tr>
					<tr>
						<th>درباره</th>
						<td><textarea name="bio" rows="4" class="large-text"><?php echo esc_textarea( $d ? $d->bio : '' ); ?></textarea></td>
					</tr>
					<tr>
						<th>ترتیب نمایش</th>
						<td><input type="number" name="sort_order" value="<?php echo esc_attr( $d ? (int) $d->sort_order : 0 ); ?>" style="width:80px"></td>
					</tr>
					<tr>
						<th>فعال</th>
						<td><label><input type="checkbox" name="active" value="1" <?php checked( ! $d || (int) $d->active ); ?>> در صفحه‌ی رزرو نمایش داده شود</label></td>
					</tr>
				</table>
				<?php submit_button( $id ? 'ذخیره تغییرات' : 'افزودن پزشک' ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * ذخیره‌ی پزشک.
	 */
	public function save_doctor() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'sdb_save_doctor' ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}
		$id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( '' === $name ) {
			$this->redirect( 'sdb-doctors', 'نام پزشک الزامی است.', true );
		}
		$data = array(
			'name'        => $name,
			'specialty'   => isset( $_POST['specialty'] ) ? sanitize_text_field( wp_unslash( $_POST['specialty'] ) ) : '',
			'phone'       => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
			'bio'         => isset( $_POST['bio'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bio'] ) ) : '',
			'photo_id'    => isset( $_POST['photo_id'] ) ? (int) $_POST['photo_id'] : 0,
			'visit_price' => isset( $_POST['visit_price'] ) ? max( 0, (int) $_POST['visit_price'] ) : 0,
			'booking_fee' => ( isset( $_POST['booking_fee'] ) && '' !== $_POST['booking_fee'] ) ? max( 0, (int) $_POST['booking_fee'] ) : null,
			'active'      => ! empty( $_POST['active'] ) ? 1 : 0,
			'sort_order'  => isset( $_POST['sort_order'] ) ? (int) $_POST['sort_order'] : 0,
		);
		$saved = SDB_DB::save_doctor( $data, $id );
		if ( false === $saved ) {
			$this->redirect( 'sdb-doctors', 'خطا در ذخیره‌ی پزشک.', true );
		}
		$this->redirect( 'sdb-doctors', 'پزشک با موفقیت ذخیره شد.' );
	}

	/**
	 * حذف پزشک.
	 */
	public function delete_doctor() {
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'sdb_delete_doctor_' . $id ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}
		$result = SDB_DB::delete_doctor( $id );
		if ( true !== $result ) {
			$this->redirect( 'sdb-doctors', $result, true );
		}
		$this->redirect( 'sdb-doctors', 'پزشک حذف شد.' );
	}

	/* -------------------------------------------------------------------------
	 * مدیریت نوبت‌ها (استفاده از اسکلت مشترک)
	 * ---------------------------------------------------------------------- */

	/**
	 * صفحه‌ی مدیریت نوبت‌ها.
	 */
	public function page_manager() {
		echo '<div class="wrap sdb-admin sdb-admin-manager" dir="rtl">';
		echo SDB_Shortcodes::manager_skeleton(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
	}

	/* -------------------------------------------------------------------------
	 * اطلاعیه‌های سراسری
	 * ---------------------------------------------------------------------- */

	/**
	 * صفحه‌ی اطلاعیه‌های سراسری.
	 */
	public function page_announcements() {
		global $wpdb;
		$table = SDB_DB::table( 'announcements' );
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} WHERE doctor_id = 0 ORDER BY id DESC LIMIT 100" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		?>
		<div class="wrap sdb-admin" dir="rtl">
			<h1>اطلاعیه‌های سراسری</h1>
			<p class="description">این اطلاعیه‌ها در صفحه‌ی اول رزرو (لیست پزشکان) به همه نمایش داده می‌شود. اطلاعیه‌ی مخصوص هر پزشک از بخش «مدیریت نوبت‌ها» ثبت می‌شود.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sdb-inline-wrap">
				<input type="hidden" name="action" value="sdb_save_gannounce">
				<?php wp_nonce_field( 'sdb_save_gannounce' ); ?>
				<input type="text" name="message" class="regular-text" placeholder="مثلاً: کلینیک روزهای جمعه تعطیل است." required>
				<label><input type="checkbox" name="active" value="1" checked> فعال</label>
				<button class="button button-primary">ثبت اطلاعیه</button>
			</form>
			<table class="widefat striped" style="margin-top:16px">
				<thead><tr><th>متن</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( (array) $rows as $r ) : ?>
					<tr>
						<td><?php echo esc_html( $r->message ); ?></td>
						<td><?php echo (int) $r->active ? '✅' : '⛔'; ?></td>
						<td><?php echo esc_html( sdb_fa_date( wp_date( 'Y-m-d', strtotime( $r->created_at ) ), true ) ); ?></td>
						<td><a class="button button-small sdb-danger" onclick="return confirm('حذف شود؟');" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=sdb_delete_gannounce&id=' . (int) $r->id ), 'sdb_delete_gannounce_' . (int) $r->id ) ); ?>">حذف</a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * ذخیره‌ی اطلاعیه‌ی سراسری.
	 */
	public function save_global_announcement() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'sdb_save_gannounce' ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		if ( '' === $message ) {
			$this->redirect( 'sdb-announcements', 'متن اطلاعیه خالی است.', true );
		}
		global $wpdb;
		$wpdb->insert(
			SDB_DB::table( 'announcements' ),
			array(
				'doctor_id' => 0,
				'message'   => $message,
				'active'    => ! empty( $_POST['active'] ) ? 1 : 0,
			)
		);
		$this->redirect( 'sdb-announcements', 'اطلاعیه ثبت شد.' );
	}

	/**
	 * حذف اطلاعیه‌ی سراسری.
	 */
	public function delete_global_announcement() {
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'sdb_delete_gannounce_' . $id ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}
		global $wpdb;
		$wpdb->delete( SDB_DB::table( 'announcements' ), array( 'id' => $id, 'doctor_id' => 0 ) );
		$this->redirect( 'sdb-announcements', 'اطلاعیه حذف شد.' );
	}

	/* -------------------------------------------------------------------------
	 * منشی‌ها
	 * ---------------------------------------------------------------------- */

	/**
	 * صفحه‌ی منشی‌ها.
	 */
	public function page_secretaries() {
		$users   = get_users( array( 'meta_key' => 'sdb_doctor_id', 'meta_compare' => '>' , 'meta_value' => 0 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key,WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		$doctors = SDB_DB::get_doctors( true );
		?>
		<div class="wrap sdb-admin" dir="rtl">
			<h1>منشی‌ها</h1>
			<p class="description">هر منشی به یک پزشک متصل می‌شود و در «پنل منشی» فقط نوبت‌ها، برنامه‌ها و خدمات همان پزشک را می‌بیند. نشانی پنل منشی: <code><?php echo esc_html( sdb_page_url( 'secretary_page_id' ) ); ?></code></p>

			<h2>اتصال کاربر موجود به پزشک</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sdb-inline-wrap">
				<input type="hidden" name="action" value="sdb_assign_secretary">
				<?php wp_nonce_field( 'sdb_assign_secretary' ); ?>
				<select name="doctor_id" required>
					<option value="">انتخاب پزشک…</option>
					<?php foreach ( (array) $doctors as $d ) : ?>
						<option value="<?php echo (int) $d->id; ?>"><?php echo esc_html( $d->name ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="user_id">
					<option value="0">انتخاب کاربر موجود…</option>
					<?php foreach ( get_users( array( 'number' => 200, 'fields' => array( 'ID', 'display_name', 'user_login' ) ) ) as $u ) : ?>
						<option value="<?php echo (int) $u->ID; ?>"><?php echo esc_html( $u->display_name . ' (' . $u->user_login . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
				<span>یا ساخت کاربر جدید:</span>
				<input type="text" name="new_name" placeholder="نام منشی">
				<input type="text" name="new_phone" placeholder="موبایل (نام‌کاربری)">
				<input type="text" name="new_password" placeholder="رمز عبور">
				<button class="button button-primary">اتصال</button>
			</form>

			<h2>منشی‌های فعلی</h2>
			<?php if ( ! $users ) : ?>
				<p>هنوز منشی‌ای تعریف نشده است.</p>
			<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th>منشی</th><th>نام‌کاربری</th><th>پزشک</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $users as $u ) : ?>
					<?php
					$doc    = SDB_DB::get_doctor( (int) get_user_meta( $u->ID, 'sdb_doctor_id', true ) );
					$unlink = wp_nonce_url( admin_url( 'admin-post.php?action=sdb_unassign_secretary&user_id=' . (int) $u->ID ), 'sdb_unassign_' . (int) $u->ID );
					?>
					<tr>
						<td><?php echo esc_html( $u->display_name ); ?></td>
						<td><code><?php echo esc_html( $u->user_login ); ?></code></td>
						<td><?php echo $doc ? esc_html( $doc->name ) : '—'; ?></td>
						<td><a class="button button-small sdb-danger" href="<?php echo esc_url( $unlink ); ?>" onclick="return confirm('قطع اتصال؟');">قطع اتصال</a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * اتصال منشی به پزشک (کاربر موجود یا ساخت کاربر جدید).
	 */
	public function assign_secretary() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'sdb_assign_secretary' ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}
		$doctor_id = isset( $_POST['doctor_id'] ) ? (int) $_POST['doctor_id'] : 0;
		$user_id   = isset( $_POST['user_id'] ) ? (int) $_POST['user_id'] : 0;
		$doctor    = SDB_DB::get_doctor( $doctor_id );
		if ( ! $doctor ) {
			$this->redirect( 'sdb-secretaries', 'پزشک یافت نشد.', true );
		}

		if ( ! $user_id ) {
			// ساخت کاربر جدید.
			$name     = isset( $_POST['new_name'] ) ? sanitize_text_field( wp_unslash( $_POST['new_name'] ) ) : '';
			$phone    = isset( $_POST['new_phone'] ) ? SDB_Auth::normalize_phone( wp_unslash( $_POST['new_phone'] ) ) : false;
			$password = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : '';
			if ( mb_strlen( $name ) < 2 || ! $phone || strlen( $password ) < 6 ) {
				$this->redirect( 'sdb-secretaries', 'برای ساخت کاربر جدید، نام، موبایل معتبر و رمز حداقل ۶ کاراکتری لازم است.', true );
			}
			if ( username_exists( $phone ) ) {
				$this->redirect( 'sdb-secretaries', 'این موبایل قبلاً ثبت شده است؛ آن را از لیست کاربران انتخاب کنید.', true );
			}
			$user_id = wp_create_user( $phone, $password );
			if ( is_wp_error( $user_id ) ) {
				$this->redirect( 'sdb-secretaries', 'خطا در ساخت کاربر.', true );
			}
			wp_update_user(
				array(
					'ID'           => $user_id,
					'display_name' => $name,
					'first_name'   => $name,
				)
			);
		}

		$user = new WP_User( $user_id );
		if ( ! $user->exists() ) {
			$this->redirect( 'sdb-secretaries', 'کاربر یافت نشد.', true );
		}
		$user->add_role( 'sdb_secretary' );
		update_user_meta( $user_id, 'sdb_doctor_id', $doctor_id );
		$this->redirect( 'sdb-secretaries', 'منشی به «' . $doctor->name . '» متصل شد.' );
	}

	/**
	 * قطع اتصال منشی.
	 */
	public function unassign_secretary() {
		$user_id = isset( $_GET['user_id'] ) ? (int) $_GET['user_id'] : 0;
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'sdb_unassign_' . $user_id ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}
		delete_user_meta( $user_id, 'sdb_doctor_id' );
		$user = new WP_User( $user_id );
		$user->remove_role( 'sdb_secretary' );
		$this->redirect( 'sdb-secretaries', 'اتصال منشی قطع شد.' );
	}

	/* -------------------------------------------------------------------------
	 * تنظیمات
	 * ---------------------------------------------------------------------- */

	/**
	 * صفحه‌ی تنظیمات.
	 */
	public function page_settings() {
		$s = sdb_get_settings();
		?>
		<div class="wrap sdb-admin" dir="rtl">
			<h1>تنظیمات نوبت‌دهی سینا</h1>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sdb-settings-form">
				<input type="hidden" name="action" value="sdb_save_settings">
				<?php wp_nonce_field( 'sdb_save_settings' ); ?>

				<h2 class="title">اطلاعات مطب</h2>
				<table class="form-table">
					<tr><th>نام مطب/کلینیک</th><td><input type="text" name="clinic_name" class="regular-text" value="<?php echo esc_attr( $s['clinic_name'] ); ?>"></td></tr>
					<tr><th>تلفن</th><td><input type="text" name="clinic_phone" class="regular-text" value="<?php echo esc_attr( $s['clinic_phone'] ); ?>"></td></tr>
					<tr><th>نشانی</th><td><input type="text" name="clinic_address" class="regular-text" value="<?php echo esc_attr( $s['clinic_address'] ); ?>"></td></tr>
					<tr><th>واحد پول</th><td><input type="text" name="currency" value="<?php echo esc_attr( $s['currency'] ); ?>" style="width:100px"></td></tr>
				</table>

				<h2 class="title">قوانین نوبت‌دهی</h2>
				<table class="form-table">
					<tr><th>هزینه‌ی رزرو پیش‌فرض (تومان)</th><td><input type="number" min="0" name="default_booking_fee" value="<?php echo esc_attr( (int) $s['default_booking_fee'] ); ?>"><p class="description">مبلغ ناچیزی که برای رزرو نوبت گرفته می‌شود (مثلاً ۵٬۰۰۰ تومان).</p></td></tr>
					<tr><th>نمایش نوبت‌ها تا چند روز آینده</th><td><input type="number" min="1" max="60" name="booking_horizon_days" value="<?php echo esc_attr( (int) $s['booking_horizon_days'] ); ?>"></td></tr>
					<tr><th>طول هر نوبت پیش‌فرض (دقیقه)</th><td><input type="number" min="5" max="120" name="default_slot_length" value="<?php echo esc_attr( (int) $s['default_slot_length'] ); ?>"></td></tr>
					<tr><th>مهلت پرداخت آنلاین (دقیقه)</th><td><input type="number" min="5" name="pending_ttl" value="<?php echo esc_attr( (int) $s['pending_ttl'] ); ?>"><p class="description">اگر پرداخت در این زمان انجام نشود، نوبت خودکار آزاد می‌شود.</p></td></tr>
					<tr><th>مهلت لغو توسط بیمار (ساعت قبل از نوبت)</th><td><input type="number" min="0" name="cancel_deadline_hours" value="<?php echo esc_attr( (int) $s['cancel_deadline_hours'] ); ?>"></td></tr>
					<tr><th>متن توضیحات رزرو</th><td><textarea name="booking_terms" rows="3" class="large-text"><?php echo esc_textarea( $s['booking_terms'] ); ?></textarea></td></tr>
				</table>

				<h2 class="title">پرداخت</h2>
				<table class="form-table">
					<tr><th>پرداخت در مطب</th><td><label><input type="checkbox" name="enable_clinic_payment" value="1" <?php checked( (int) $s['enable_clinic_payment'] ); ?>> بیمار بتواند هزینه‌ی رزرو را در مطب بپردازد</label></td></tr>
					<tr><th>پرداخت آنلاین (ووکامرس)</th><td>
						<label><input type="checkbox" name="enable_online_payment" value="1" <?php checked( (int) $s['enable_online_payment'] ); ?> <?php disabled( ! class_exists( 'WooCommerce' ) ); ?>> فعال‌سازی پرداخت آنلاین هزینه‌ی رزرو</label>
						<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
							<p class="description" style="color:#b32d2e">⚠️ برای پرداخت آنلاین، افزونه‌ی ووکامرس را نصب و فعال کنید و یک درگاه (زرین‌پال، زیبال و…) راه‌اندازی کنید.</p>
						<?php else : ?>
							<p class="description">ووکامرس فعال است ✅ — هزینه‌ی رزرو به‌صورت سفارش ووکامرس ثبت و از درگاه‌های شما پرداخت می‌شود.</p>
						<?php endif; ?>
					</td></tr>
				</table>

				<h2 class="title">چاپ فاکتور</h2>
				<table class="form-table">
					<tr><th>عرض کاغذ پرینتر حرارتی</th><td>
						<select name="paper_width">
							<option value="80" <?php selected( 80, (int) $s['paper_width'] ); ?>>۸۰ میلی‌متر</option>
							<option value="58" <?php selected( 58, (int) $s['paper_width'] ); ?>>۵۸ میلی‌متر</option>
						</select>
					</td></tr>
				</table>

				<h2 class="title">صفحات</h2>
				<table class="form-table">
					<tr><th>صفحه‌ی رزرو نوبت</th><td><?php wp_dropdown_pages( array( 'name' => 'booking_page_id', 'selected' => (int) $s['booking_page_id'], 'show_option_none' => '— انتخاب —', 'option_none_value' => 0 ) ); ?></td></tr>
					<tr><th>صفحه‌ی پنل بیمار</th><td><?php wp_dropdown_pages( array( 'name' => 'patient_page_id', 'selected' => (int) $s['patient_page_id'], 'show_option_none' => '— انتخاب —', 'option_none_value' => 0 ) ); ?></td></tr>
					<tr><th>صفحه‌ی پنل منشی</th><td><?php wp_dropdown_pages( array( 'name' => 'secretary_page_id', 'selected' => (int) $s['secretary_page_id'], 'show_option_none' => '— انتخاب —', 'option_none_value' => 0 ) ); ?></td></tr>
				</table>
				<?php submit_button( 'ذخیره تنظیمات' ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:8px">
				<input type="hidden" name="action" value="sdb_recreate_pages">
				<?php wp_nonce_field( 'sdb_recreate_pages' ); ?>
				<button class="button">ساخت خودکار صفحات در صورت نبودن</button>
			</form>
		</div>
		<?php
	}

	/**
	 * ذخیره‌ی تنظیمات.
	 */
	public function save_settings() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'sdb_save_settings' ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}
		$int = function ( $key, $min = 0 ) {
			return isset( $_POST[ $key ] ) ? max( $min, (int) $_POST[ $key ] ) : 0;
		};
		$txt = function ( $key ) {
			return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		};
		sdb_update_settings(
			array(
				'clinic_name'           => $txt( 'clinic_name' ),
				'clinic_phone'          => $txt( 'clinic_phone' ),
				'clinic_address'        => $txt( 'clinic_address' ),
				'currency'              => $txt( 'currency' ) ? $txt( 'currency' ) : 'تومان',
				'default_booking_fee'   => $int( 'default_booking_fee' ),
				'booking_horizon_days'  => min( 60, max( 1, $int( 'booking_horizon_days', 1 ) ) ),
				'default_slot_length'   => min( 120, max( 5, $int( 'default_slot_length', 5 ) ) ),
				'pending_ttl'           => max( 5, $int( 'pending_ttl' ) ),
				'cancel_deadline_hours' => $int( 'cancel_deadline_hours' ),
				'enable_clinic_payment' => ! empty( $_POST['enable_clinic_payment'] ) ? 1 : 0,
				'enable_online_payment' => ( ! empty( $_POST['enable_online_payment'] ) && class_exists( 'WooCommerce' ) ) ? 1 : 0,
				'paper_width'           => in_array( $int( 'paper_width' ), array( 58, 80 ), true ) ? $int( 'paper_width' ) : 80,
				'booking_terms'         => isset( $_POST['booking_terms'] ) ? sanitize_textarea_field( wp_unslash( $_POST['booking_terms'] ) ) : '',
				'booking_page_id'       => $int( 'booking_page_id' ),
				'patient_page_id'       => $int( 'patient_page_id' ),
				'secretary_page_id'     => $int( 'secretary_page_id' ),
			)
		);
		$this->redirect( 'sdb-settings', 'تنظیمات ذخیره شد.' );
	}

	/**
	 * ساخت مجدد صفحات.
	 */
	public function recreate_pages() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'sdb_recreate_pages' ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}
		sdb_ensure_pages();
		$this->redirect( 'sdb-settings', 'صفحات بررسی و در صورت نیاز ساخته شدند.' );
	}
}
