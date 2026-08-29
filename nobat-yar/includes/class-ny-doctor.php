<?php
/**
 * نوع محتوای «پزشک» + فرم ثبت مشخصات (روزها، ساعات، خدمات، منشی).
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NY_Doctor
 */
class NY_Doctor {

	/**
	 * راه‌اندازی هوک‌ها.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_ny_doctor', array( __CLASS__, 'save_meta' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}

	/**
	 * ثبت نوع محتوا.
	 */
	public static function register_post_type() {
		register_post_type(
			'ny_doctor',
			array(
				'labels'        => array(
					'name'               => __( 'پزشکان', 'nobat-yar' ),
					'singular_name'      => __( 'پزشک', 'nobat-yar' ),
					'add_new'            => __( 'افزودن پزشک', 'nobat-yar' ),
					'add_new_item'       => __( 'افزودن پزشک جدید', 'nobat-yar' ),
					'edit_item'          => __( 'ویرایش پزشک', 'nobat-yar' ),
					'new_item'           => __( 'پزشک جدید', 'nobat-yar' ),
					'view_item'          => __( 'مشاهده پزشک', 'nobat-yar' ),
					'search_items'       => __( 'جستجوی پزشک', 'nobat-yar' ),
					'not_found'          => __( 'پزشکی یافت نشد', 'nobat-yar' ),
					'menu_name'          => __( 'پزشکان', 'nobat-yar' ),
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
			'ny_specialty'      => 'string',
			'ny_price'          => 'string',
			'ny_days'           => 'string',
			'ny_hours'          => 'string',
			'ny_duration'       => 'string',
			'ny_services'       => 'string',
			'ny_receptionists'  => 'string',
			'ny_address'        => 'string',
			'ny_phone'          => 'string',
			'ny_announcement'   => 'string',
		);
		foreach ( $meta as $key => $type ) {
			register_post_meta(
				'ny_doctor',
				'_ny_' . $key,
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
			'ny_doctor_info',
			__( 'مشخصات نوبت‌دهی', 'nobat-yar' ),
			array( __CLASS__, 'render_meta_box' ),
			'ny_doctor',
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
		wp_nonce_field( 'ny_doctor_meta', 'ny_doctor_meta_nonce' );

		$specialty   = get_post_meta( $post->ID, '_ny_specialty', true );
		$price       = get_post_meta( $post->ID, '_ny_price', true );
		$days        = get_post_meta( $post->ID, '_ny_days', true );
		$days_arr    = $days ? array_map( 'intval', explode( ',', $days ) ) : array();
		$hours       = get_post_meta( $post->ID, '_ny_hours', true );
		$duration    = get_post_meta( $post->ID, '_ny_duration', true );
		$duration    = $duration !== '' ? (int) $duration : (int) NY_U::settings()['duration'];
		$services    = get_post_meta( $post->ID, '_ny_services', true );
		$services    = $services ? json_decode( $services, true ) : array();
		if ( ! is_array( $services ) ) {
			$services = array();
		}
		$receptionists = get_post_meta( $post->ID, '_ny_receptionists', true );
		$rec_arr       = $receptionists ? array_map( 'intval', explode( ',', $receptionists ) ) : array();
		$address       = get_post_meta( $post->ID, '_ny_address', true );
		$phone         = get_post_meta( $post->ID, '_ny_phone', true );
		$announcement  = get_post_meta( $post->ID, '_ny_announcement', true );

		$rec_users = get_users(
			array(
				'role__in' => array( 'ny_receptionist', 'administrator' ),
			)
		);

		$weekdays = NY_U::weekday_list();
		?>
		<style>
			.ny-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 20px; }
			.ny-meta-grid .ny-full { grid-column: 1 / -1; }
			.ny-days { display: flex; flex-wrap: wrap; gap: 6px 14px; margin: 6px 0; }
			.ny-svc-row { display: grid; grid-template-columns: 1fr 140px 36px; gap: 8px; margin-bottom: 6px; }
			.ny-svc-row .dashicons { cursor: pointer; color: #b32d2e; }
		</style>
		<div class="ny-meta-grid">
			<p>
				<label for="ny_specialty"><strong><?php esc_html_e( 'تخصص', 'nobat-yar' ); ?></strong></label><br>
				<input type="text" id="ny_specialty" name="ny_specialty" class="widefat" value="<?php echo esc_attr( $specialty ); ?>" placeholder="<?php esc_attr_e( 'مثلاً: متخصص قلب و عروق', 'nobat-yar' ); ?>">
			</p>
			<p>
				<label for="ny_price"><strong><?php esc_html_e( 'مبلغ ویزیت (تومان)', 'nobat-yar' ); ?></strong></label><br>
				<input type="number" id="ny_price" name="ny_price" class="widefat" min="0" step="1000" value="<?php echo esc_attr( $price ); ?>">
			</p>
			<p class="ny-full">
				<strong><?php esc_html_e( 'روزهای کاری (نوبت‌دهی)', 'nobat-yar' ); ?></strong>
				<div class="ny-days">
					<?php foreach ( $weekdays as $num => $label ) : ?>
						<label>
							<input type="checkbox" name="ny_days[]" value="<?php echo (int) $num; ?>" <?php checked( in_array( (int) $num, $days_arr, true ) ); ?>>
							<?php echo esc_html( $label ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</p>
			<p>
				<label for="ny_hours"><strong><?php esc_html_e( 'ساعات نوبت‌دهی', 'nobat-yar' ); ?></strong></label><br>
				<input type="text" id="ny_hours" name="ny_hours" class="widefat" value="<?php echo esc_attr( $hours ); ?>" placeholder="09:00-12:00, 15:00-18:00" dir="ltr">
				<span class="description"><?php esc_html_e( 'هر بازه را با ویرگول جدا کنید. مثال: 09:00-12:00, 15:00-18:00', 'nobat-yar' ); ?></span>
			</p>
			<p>
				<label for="ny_duration"><strong><?php esc_html_e( 'مدت هر نوبت (دقیقه)', 'nobat-yar' ); ?></strong></label><br>
				<input type="number" id="ny_duration" name="ny_duration" class="widefat" min="5" max="240" step="5" value="<?php echo esc_attr( $duration ); ?>">
			</p>
			<p class="ny-full">
				<strong><?php esc_html_e( 'خدمات و قیمت‌ها', 'nobat-yar' ); ?></strong>
				<span class="description"><?php esc_html_e( 'منشی هنگام تسویه بعد از ویزیت این خدمات را انتخاب می‌کند.', 'nobat-yar' ); ?></span>
				<div id="ny_services">
					<?php
					if ( empty( $services ) ) {
						echo '<div class="ny-svc-row"><input type="text" name="ny_services[][name]" placeholder="' . esc_attr__( 'نام خدمت (مثلاً: سونوگرافی)', 'nobat-yar' ) . '" value=""><input type="number" name="ny_services[][price]" min="0" step="1000" placeholder="' . esc_attr__( 'قیمت', 'nobat-yar' ) . '" value=""><button type="button" class="button-link ny-svc-remove" title="' . esc_attr__( 'حذف', 'nobat-yar' ) . '"><span class="dashicons dashicons-no-alt"></span></button></div>';
					}
					foreach ( $services as $svc ) :
						$svc_name  = isset( $svc['name'] ) ? $svc['name'] : '';
						$svc_price = isset( $svc['price'] ) ? $svc['price'] : '';
						?>
						<div class="ny-svc-row">
							<input type="text" name="ny_services[][name]" placeholder="<?php esc_attr_e( 'نام خدمت (مثلاً: سونوگرافی)', 'nobat-yar' ); ?>" value="<?php echo esc_attr( $svc_name ); ?>">
							<input type="number" name="ny_services[][price]" min="0" step="1000" placeholder="<?php esc_attr_e( 'قیمت', 'nobat-yar' ); ?>" value="<?php echo esc_attr( $svc_price ); ?>">
							<button type="button" class="button-link ny-svc-remove" title="<?php esc_attr_e( 'حذف', 'nobat-yar' ); ?>"><span class="dashicons dashicons-no-alt"></span></button>
						</div>
						<?php
					endforeach;
					?>
				</div>
				<button type="button" class="button" id="ny-svc-add"><?php esc_html_e( '+ افزودن خدمت', 'nobat-yar' ); ?></button>
			</p>
			<p class="ny-full">
				<strong><?php esc_html_e( 'منشی/منشی‌های مسئول این پزشک', 'nobat-yar' ); ?></strong>
				<span class="description"><?php esc_html_e( 'این کاربران فقط نوبت‌های همین پزشک را در پنل منشی می‌بینند.', 'nobat-yar' ); ?></span>
				<div class="ny-days">
					<?php if ( empty( $rec_users ) ) : ?>
						<span class="description"><?php esc_html_e( 'کاربری با نقش «منشی» ثبت نشده است. از بخش «کاربران» یک منشی بسازید.', 'nobat-yar' ); ?></span>
					<?php endif; ?>
					<?php foreach ( $rec_users as $u ) : ?>
						<label>
							<input type="checkbox" name="ny_receptionists[]" value="<?php echo (int) $u->ID; ?>" <?php checked( in_array( (int) $u->ID, $rec_arr, true ) ); ?>>
							<?php echo esc_html( $u->display_name ); ?>
						</label>
					<?php endforeach; ?>
				</div>
			</p>
			<p>
				<label for="ny_address"><strong><?php esc_html_e( 'آدرس مطب', 'nobat-yar' ); ?></strong></label><br>
				<input type="text" id="ny_address" name="ny_address" class="widefat" value="<?php echo esc_attr( $address ); ?>">
			</p>
			<p>
				<label for="ny_phone"><strong><?php esc_html_e( 'تلفن مطب', 'nobat-yar' ); ?></strong></label><br>
				<input type="text" id="ny_phone" name="ny_phone" class="widefat" value="<?php echo esc_attr( $phone ); ?>" dir="ltr">
			</p>
			<p class="ny-full">
				<label for="ny_announcement"><strong><?php esc_html_e( 'اطلاعیه مخصوص این پزشک', 'nobat-yar' ); ?></strong></label><br>
				<textarea id="ny_announcement" name="ny_announcement" class="widefat" rows="3" placeholder="<?php esc_attr_e( 'مثلاً: دکتر از ۱۵ تیر تا ۲۰ تیر مرخصی است', 'nobat-yar' ); ?>"><?php echo esc_textarea( $announcement ); ?></textarea>
				<span class="description"><?php esc_html_e( 'این متن در صفحه‌ی پزشک و در جریان رزرو نمایش داده می‌شود.', 'nobat-yar' ); ?></span>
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
		if ( ! isset( $_POST['ny_doctor_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['ny_doctor_meta_nonce'] ) ), 'ny_doctor_meta' ) ) {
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
			if ( isset( $_POST[ 'ny_' . $f ] ) ) {
				update_post_meta( $post_id, '_ny_' . $f, sanitize_text_field( wp_unslash( $_POST[ 'ny_' . $f ] ) ) );
			}
		}

		if ( isset( $_POST['ny_days'] ) && is_array( $_POST['ny_days'] ) ) {
			$days = array_map( 'intval', wp_unslash( $_POST['ny_days'] ) );
			sort( $days );
			update_post_meta( $post_id, '_ny_days', implode( ',', $days ) );
		}

		if ( isset( $_POST['ny_duration'] ) ) {
			update_post_meta( $post_id, '_ny_duration', (int) $_POST['ny_duration'] );
		}

		if ( isset( $_POST['ny_receptionists'] ) && is_array( $_POST['ny_receptionists'] ) ) {
			$recs = array_map( 'intval', wp_unslash( $_POST['ny_receptionists'] ) );
			update_post_meta( $post_id, '_ny_receptionists', implode( ',', array_filter( $recs ) ) );
		}

		// خدمات: آرایه‌ای از name/price.
		$services = array();
		if ( isset( $_POST['ny_services'] ) && is_array( $_POST['ny_services'] ) ) {
			$rows = wp_unslash( $_POST['ny_services'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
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
		update_post_meta( $post_id, '_ny_services', wp_json_encode( $services ) );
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
		if ( ! $screen || 'ny_doctor' !== $screen->post_type ) {
			return;
		}
		wp_enqueue_script(
			'ny-admin',
			NY_PLUGIN_URL . 'assets/js/ny-admin.js',
			array( 'jquery' ),
			NY_VERSION,
			true
		);
		wp_enqueue_style( 'ny-admin', NY_PLUGIN_URL . 'assets/css/ny-admin.css', array(), NY_VERSION );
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
				'post_type'   => 'ny_doctor',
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
		$days = get_post_meta( $doctor_id, '_ny_days', true );
		return $days ? array_map( 'intval', explode( ',', $days ) ) : array();
	}

	/**
	 * برنامه کاری پزشک: روزها + ساعات + مدت نوبت.
	 *
	 * @param int $doctor_id شناسه.
	 * @return array {days:int[], hours:string, duration:int}
	 */
	public static function schedule( $doctor_id ) {
		$s   = NY_U::settings();
		$hours  = get_post_meta( $doctor_id, '_ny_hours', true );
		$duration = get_post_meta( $doctor_id, '_ny_duration', true );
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
		$raw = get_post_meta( $doctor_id, '_ny_services', true );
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
		$raw = get_post_meta( $doctor_id, '_ny_receptionists', true );
		return $raw ? array_map( 'intval', explode( ',', $raw ) ) : array();
	}

	/**
	 * مبلغ ویزیت.
	 *
	 * @param int $doctor_id شناسه.
	 * @return int
	 */
	public static function price( $doctor_id ) {
		$p = get_post_meta( $doctor_id, '_ny_price', true );
		return (int) $p;
	}

	/**
	 * تخصص.
	 *
	 * @param int $doctor_id شناسه.
	 * @return string
	 */
	public static function specialty( $doctor_id ) {
		return (string) get_post_meta( $doctor_id, '_ny_specialty', true );
	}
}
