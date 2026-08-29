<?php
/**
 * نوع محتوای «پزشک» + فرم ثبت مشخصات (روزها، ساعات، خدمات، منشی).
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SDB_Doctor
 */
class SDB_Doctor {

	/**
	 * راه‌اندازی هوک‌ها.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_sdb_doctor', array( __CLASS__, 'save_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}

	/**
	 * ثبت نوع محتوا.
	 */
	public static function register_post_type() {
		register_post_type(
			'sdb_doctor',
			array(
				'labels'        => array(
					'name'               => __( 'پزشکان', 'sdb' ),
					'singular_name'      => __( 'پزشک', 'sdb' ),
					'add_new'            => __( 'افزودن پزشک', 'sdb' ),
					'add_new_item'       => __( 'افزودن پزشک جدید', 'sdb' ),
					'edit_item'          => __( 'ویرایش پزشک', 'sdb' ),
					'new_item'           => __( 'پزشک جدید', 'sdb' ),
					'view_item'          => __( 'مشاهده پزشک', 'sdb' ),
					'search_items'       => __( 'جستجوی پزشک', 'sdb' ),
					'not_found'          => __( 'پزشکی یافت نشد', 'sdb' ),
					'menu_name'          => __( 'پزشکان', 'sdb' ),
				),
				'public'        => false,
				'show_ui'       => true,
				'show_in_menu'  => false, // زیر منوی «نوبت‌دهی» نمایش داده می‌شود.
				'show_in_rest'  => true,
				'supports'      => array( 'title', 'editor', 'thumbnail' ),
				'capability_type' => 'post',
				'map_meta_cap'  => true,
			)
		);

		$meta = array(
			'sdb_specialty'      => 'string',
			'sdb_price'          => 'string',
			'sdb_days'           => 'string',
			'sdb_hours'          => 'string',
			'sdb_duration'       => 'string',
			'sdb_services'       => 'string',
			'sdb_receptionists'  => 'string',
			'sdb_address'        => 'string',
			'sdb_phone'          => 'string',
			'sdb_announcement'   => 'string',
		);
		foreach ( $meta as $key => $type ) {
			register_post_meta(
				'sdb_doctor',
				'_sdb_' . $key,
				array(
					'type'              => $type,
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
		}
	}

	/**
	 * فرم مشخصات پزشک.
	 */
	public static function meta_boxes() {
		add_meta_box(
			'sdb_doctor_info',
			__( 'مشخصات نوبت‌دهی', 'sdb' ),
			array( __CLASS__, 'render_meta_box' ),
			'sdb_doctor',
			'normal',
			'high'
		);
	}

	/**
	 * نمایش فرم.
	 *
	 * @param WP_Post $post پست.
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( 'sdb_doctor_meta', 'sdb_doctor_meta_nonce' );

		$specialty   = get_post_meta( $post->ID, '_sdb_specialty', true );
		$price       = get_post_meta( $post->ID, '_sdb_price', true );
		$days        = get_post_meta( $post->ID, '_sdb_days', true );
		$days_arr    = $days ? array_map( 'intval', explode( ',', $days ) ) : array();
		$hours       = get_post_meta( $post->ID, '_sdb_hours', true );
		$duration    = get_post_meta( $post->ID, '_sdb_duration', true );
		$duration    = $duration !== '' ? (int) $duration : (int) SDB_U::settings()['duration'];
		$services    = get_post_meta( $post->ID, '_sdb_services', true );
		$services    = $services ? json_decode( $services, true ) : array();
		if ( ! is_array( $services ) ) {
			$services = array();
		}
		$receptionists = get_post_meta( $post->ID, '_sdb_receptionists', true );
		$rec_arr       = $receptionists ? array_map( 'intval', explode( ',', $receptionists ) ) : array();
		$address       = get_post_meta( $post->ID, '_sdb_address', true );
		$phone         = get_post_meta( $post->ID, '_sdb_phone', true );
		$announcement  = get_post_meta( $post->ID, '_sdb_announcement', true );

		$rec_users = get_users(
			array(
				'role__in' => array( 'sdb_receptionist', 'administrator' ),
			)
		);

		$weekdays = SDB_U::weekday_list();
		?>
		<style>
			.sdb-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 20px; }
			.sdb-meta-grid .sdb-full { grid-column: 1 / -1; }
			.sdb-days { display: flex; flex-wrap: wrap; gap: 6px 14px; margin: 6px 0; }
			.sdb-svc-row { display: grid; grid-template-columns: 1fr 140px 36px; gap: 8px; margin-bottom: 6px; }
			.sdb-svc-row .dashicons { cursor: pointer; color: #b32d2e; }
		</style>
		<div class="sdb-meta-grid">
			<p>
				<label for="sdb_specialty"><strong><?php esc_html_e( 'تخصص', 'sdb' ); ?></strong></label><br>
				<input type="text" id="sdb_specialty" name="sdb_specialty" class="widefat" value="<?php echo esc_attr( $specialty ); ?>" placeholder="<?php esc_attr_e( 'مثلاً: متخصص قلب و عروق', 'sdb' ); ?>">
			</p>
			<p>
				<label for="sdb_price"><strong><?php esc_html_e( 'مبلغ ویزیت (تومان)', 'sdb' ); ?></strong></label><br>
				<input type="number" id="sdb_price" name="sdb_price" class="widefat" min="0" step="1000" value="<?php echo esc_attr( $price ); ?>">
			</p>
			<p class="sdb-full">
				<strong><?php esc_html_e( 'روزهای کاری (نوبت‌دهی)', 'sdb' ); ?></strong>
				<div class="sdb-days">
					<?php foreach ( $weekdays as $num => $label ) : ?>
						<label>
							<input type="checkbox" name="sdb_days[]" value="<?php echo (int) $num; ?>" <?php checked( in_array( (int) $num, $days_arr, true ) ); ?>>
							<?php echo esc_html( $label ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</p>
			<p>
				<label for="sdb_hours"><strong><?php esc_html_e( 'ساعات نوبت‌دهی', 'sdb' ); ?></strong></label><br>
				<input type="text" id="sdb_hours" name="sdb_hours" class="widefat" value="<?php echo esc_attr( $hours ); ?>" placeholder="09:00-12:00, 15:00-18:00" dir="ltr">
				<span class="description"><?php esc_html_e( 'هر بازه را با ویرگول جدا کنید. مثال: 09:00-12:00, 15:00-18:00', 'sdb' ); ?></span>
			</p>
			<p>
				<label for="sdb_duration"><strong><?php esc_html_e( 'مدت هر نوبت (دقیقه)', 'sdb' ); ?></strong></label><br>
				<input type="number" id="sdb_duration" name="sdb_duration" class="widefat" min="5" max="240" step="5" value="<?php echo esc_attr( $duration ); ?>">
			</p>
			<p class="sdb-full">
				<strong><?php esc_html_e( 'خدمات و قیمت‌ها', 'sdb' ); ?></strong>
				<span class="description"><?php esc_html_e( 'منشی هنگام تسویه بعد از ویزیت این خدمات را انتخاب می‌کند.', 'sdb' ); ?></span>
				<div id="sdb_services">
					<?php
					if ( empty( $services ) ) {
						echo '<div class="sdb-svc-row"><input type="text" name="sdb_services[][name]" placeholder="' . esc_attr__( 'نام خدمت (مثلاً: سونوگرافی)', 'sdb' ) . '" value=""><input type="number" name="sdb_services[][price]" min="0" step="1000" placeholder="' . esc_attr__( 'قیمت', 'sdb' ) . '" value=""><button type="button" class="button-link sdb-svc-remove" title="' . esc_attr__( 'حذف', 'sdb' ) . '"><span class="dashicons dashicons-no-alt"></span></button></div>';
					}
					foreach ( $services as $svc ) :
						$svc_name  = isset( $svc['name'] ) ? $svc['name'] : '';
						$svc_price = isset( $svc['price'] ) ? $svc['price'] : '';
						?>
						<div class="sdb-svc-row">
							<input type="text" name="sdb_services[][name]" placeholder="<?php esc_attr_e( 'نام خدمت (مثلاً: سونوگرافی)', 'sdb' ); ?>" value="<?php echo esc_attr( $svc_name ); ?>">
							<input type="number" name="sdb_services[][price]" min="0" step="1000" placeholder="<?php esc_attr_e( 'قیمت', 'sdb' ); ?>" value="<?php echo esc_attr( $svc_price ); ?>">
							<button type="button" class="button-link sdb-svc-remove" title="<?php esc_attr_e( 'حذف', 'sdb' ); ?>"><span class="dashicons dashicons-no-alt"></span></button>
						</div>
						<?php
					endforeach;
					?>
				</div>
				<button type="button" class="button" id="sdb-svc-add"><?php esc_html_e( '+ افزودن خدمت', 'sdb' ); ?></button>
			</p>
			<p class="sdb-full">
				<strong><?php esc_html_e( 'منشی/منشی‌های مسئول این پزشک', 'sdb' ); ?></strong>
				<span class="description"><?php esc_html_e( 'این کاربران فقط نوبت‌های همین پزشک را در پنل منشی می‌بینند.', 'sdb' ); ?></span>
				<div class="sdb-days">
					<?php if ( empty( $rec_users ) ) : ?>
						<span class="description"><?php esc_html_e( 'کاربری با نقش «منشی» ثبت نشده است. از بخش «کاربران» یک منشی بسازید.', 'sdb' ); ?></span>
					<?php endif; ?>
					<?php foreach ( $rec_users as $u ) : ?>
						<label>
							<input type="checkbox" name="sdb_receptionists[]" value="<?php echo (int) $u->ID; ?>" <?php checked( in_array( (int) $u->ID, $rec_arr, true ) ); ?>>
							<?php echo esc_html( $u->display_name ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</p>
			<p>
				<label for="sdb_address"><strong><?php esc_html_e( 'آدرس مطب', 'sdb' ); ?></strong></label><br>
				<input type="text" id="sdb_address" name="sdb_address" class="widefat" value="<?php echo esc_attr( $address ); ?>">
			</p>
			<p>
				<label for="sdb_phone"><strong><?php esc_html_e( 'تلفن مطب', 'sdb' ); ?></strong></label><br>
				<input type="text" id="sdb_phone" name="sdb_phone" class="widefat" value="<?php echo esc_attr( $phone ); ?>" dir="ltr">
			</p>
			<p class="sdb-full">
				<label for="sdb_announcement"><strong><?php esc_html_e( 'اطلاعیه مخصوص این پزشک', 'sdb' ); ?></strong></label><br>
				<textarea id="sdb_announcement" name="sdb_announcement" class="widefat" rows="3" placeholder="<?php esc_attr_e( 'مثلاً: دکتر از ۱۵ تیر تا ۲۰ تیر مرخصی است', 'sdb' ); ?>"><?php echo esc_textarea( $announcement ); ?></textarea>
				<span class="description"><?php esc_html_e( 'این متن در صفحه‌ی پزشک و در جریان رزرو نمایش داده می‌شود.', 'sdb' ); ?></span>
			</p>
		</div>
		<?php
	}

	/**
	 * ذخیره‌ی فرم.
	 *
	 * @param int     $post_id شناسه پست.
	 * @param WP_Post $post     پست.
	 */
	public static function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST['sdb_doctor_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['sdb_doctor_meta_nonce'] ) ), 'sdb_doctor_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array( 'specialty', 'price', 'hours', 'address', 'phone', 'announcement' );
		foreach ( $fields as $f ) {
			if ( isset( $_POST[ 'sdb_' . $f ] ) ) {
				update_post_meta( $post_id, '_sdb_' . $f, sanitize_text_field( wp_unslash( $_POST[ 'sdb_' . $f ] ) ) );
			}
		}

		if ( isset( $_POST['sdb_days'] ) && is_array( $_POST['sdb_days'] ) ) {
			$days = array_map( 'intval', wp_unslash( $_POST['sdb_days'] ) );
			sort( $days );
			update_post_meta( $post_id, '_sdb_days', implode( ',', $days ) );
		}

		if ( isset( $_POST['sdb_duration'] ) ) {
			update_post_meta( $post_id, '_sdb_duration', (int) $_POST['sdb_duration'] );
		}

		if ( isset( $_POST['sdb_receptionists'] ) && is_array( $_POST['sdb_receptionists'] ) ) {
			$recs = array_map( 'intval', wp_unslash( $_POST['sdb_receptionists'] ) );
			update_post_meta( $post_id, '_sdb_receptionists', implode( ',', array_filter( $recs ) ) );
		}

		// خدمات: آرایه‌ای از name/price.
		$services = array();
		if ( isset( $_POST['sdb_services'] ) && is_array( $_POST['sdb_services'] ) ) {
			$rows = wp_unslash( $_POST['sdb_services'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			foreach ( $rows as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$name  = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
				$price = isset( $row['price'] ) ? (int) $row['price'] : 0;
				if ( $name !== '' ) {
					$services[] = array(
						'name'  => $name,
						'price' => $price,
					);
				}
			}
		}
		update_post_meta( $post_id, '_sdb_services', wp_json_encode( $services ) );
	}

	/**
	 * داربست‌های مدیریت برای صفحه‌ی ویرایش پزشک.
	 *
	 * @param string $hook شناسه صفحه.
	 */
	public static function admin_assets( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || 'sdb_doctor' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_script(
			'sdb-admin',
			SDB_PLUGIN_URL . 'assets/js/sdb-admin.js',
			array( 'jquery' ),
			SDB_VERSION,
			true
		);
		wp_enqueue_style( 'sdb-admin', SDB_PLUGIN_URL . 'assets/css/sdb-admin.css', array(), SDB_VERSION );
	}

	/* ---------------------------------------------------------------------
	 * دسترسی به داده‌ها
	 * ------------------------------------------------------------------ */

	/**
	 * لیست پزشکان منتشرشده.
	 *
	 * @param int $per_page تعداد.
	 * @return WP_Post[]
	 */
	public static function all( $per_page = 100 ) {
		return get_posts(
			array(
				'post_type'   => 'sdb_doctor',
				'posts_per_page' => $per_page,
				'post_status'   => 'publish',
				'orderby'       => 'menu_order title',
				'order'         => 'ASC',
			)
		);
	}

	/**
	 * روزهای کاری پزشک (شماره‌های date('w')).
	 *
	 * @param int $doctor_id شناسه.
	 * @return int[]
	 */
	public static function working_days( $doctor_id ) {
		$days = get_post_meta( $doctor_id, '_sdb_days', true );
		return $days ? array_map( 'intval', explode( ',', $days ) ) : array();
	}

	/**
	 * برنامه کاری پزشک: روزها + ساعات + مدت نوبت.
	 *
	 * @param int $doctor_id شناسه.
	 * @return array {days:int[], hours:string, duration:int}
	 */
	public static function schedule( $doctor_id ) {
		$s   = SDB_U::settings();
		$hours  = get_post_meta( $doctor_id, '_sdb_hours', true );
		$duration = get_post_meta( $doctor_id, '_sdb_duration', true );
		$duration = $duration !== '' ? (int) $duration : (int) $s['duration'];
		return array(
			'days'     => self::working_days( $doctor_id ),
			'hours'    => (string) $hours,
			'duration' => $duration,
		);
	}

	/**
	 * خدمات پزشک.
	 *
	 * @param int $doctor_id شناسه.
	 * @return array {name, price}[]
	 */
	public static function services( $doctor_id ) {
		$raw = get_post_meta( $doctor_id, '_sdb_services', true );
		$svc = $raw ? json_decode( $raw, true ) : array();
		return is_array( $svc ) ? $svc : array();
	}

	/**
	 * منشی‌های مسئول.
	 *
	 * @param int $doctor_id شناسه.
	 * @return int[]
	 */
	public static function receptionists( $doctor_id ) {
		$raw = get_post_meta( $doctor_id, '_sdb_receptionists', true );
		return $raw ? array_map( 'intval', explode( ',', $raw ) ) : array();
	}

	/**
	 * مبلغ ویزیت.
	 *
	 * @param int $doctor_id شناسه.
	 * @return int
	 */
	public static function price( $doctor_id ) {
		$p = get_post_meta( $doctor_id, '_sdb_price', true );
		return (int) $p;
	}

	/**
	 * تخصص.
	 *
	 * @param int $doctor_id شناسه.
	 * @return string
	 */
	public static function specialty( $doctor_id ) {
		return (string) get_post_meta( $doctor_id, '_sdb_specialty', true );
	}
}
