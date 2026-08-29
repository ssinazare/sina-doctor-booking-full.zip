<?php
/**
 * ویجت‌های المنتور (در صورت فعال بودن).
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SDB_Elementor
 */
class SDB_Elementor {

	/**
	 * راه‌اندازی.
	 */
	public static function init() {
		if ( ! did_action( 'elementor/loaded' ) && ! class_exists( '\Elementor\Plugin' ) ) {
			add_action( 'plugins_loaded', array( __CLASS__, 'maybe_init' ), 20 );
			return;
		}
		self::maybe_init();
	}

	/**
	 * ثبت وقتی المنتور بارگذاری شد.
	 */
	public static function maybe_init() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return;
		}
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
	}

	/**
	 * دسته‌ی ویجت‌ها.
	 *
	 * @param \Elementor\Elements_Manager $manager مدیر المان‌ها.
	 */
	public static function register_category( $manager ) {
		$manager->add_category(
			'sdb',
			array(
				'title' => __( 'نوبت‌دهی سینا', 'sdb' ),
				'icon'  => 'fas fa-user-md',
			)
		);
	}

	/**
	 * ثبت ویجت‌ها.
	 *
	 * @param \Elementor\Widgets_Manager $manager مدیر ویجت‌ها.
	 */
	public static function register_widgets( $manager ) {
		$manager->register_widget_type( new SDB_Widget_Booking() );
		$manager->register_widget_type( new SDB_Widget_Doctors() );
		$manager->register_widget_type( new SDB_Widget_Track() );
		$manager->register_widget_type( new SDB_Widget_My_Appointments() );
	}
}

/**
 * ویجت جریان کامل رزرو.
 */
class SDB_Widget_Booking extends \Elementor\Widget_Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'sdb_booking';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'جریان رزرو نوبت', 'sdb' );
	}

	/**
	 * دسته‌بندی.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'sdb' );
	}

	/**
	 * آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-calendar';
	}

	/**
	 * کنترل‌ها.
	 */
	protected function register_controls() {
		$this->start_controls_section(
			'sdb_section',
			array(
				'label' => __( 'تنظیمات', 'sdb' ),
			)
		);
		$this->add_control(
			'sdb_doctor_id',
			array(
				'label'   => __( 'شروع از پزشک (اختیاری)', 'sdb' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'default' => 0,
			)
		);
		$this->end_controls_section();
	}

	/**
	 * رندر.
	 */
	protected function render() {
		$id = (int) $this->get_settings( 'sdb_doctor_id' );
		echo do_shortcode( '[sdb_booking doctor="' . $id . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * ویجت لیست پزشکان.
 */
class SDB_Widget_Doctors extends \Elementor\Widget_Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'sdb_doctors';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'لیست پزشکان', 'sdb' );
	}

	/**
	 * دسته‌بندی.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'sdb' );
	}

	/**
	 * آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-grid';
	}

	/**
	 * رندر.
	 */
	protected function render() {
		echo do_shortcode( '[sdb_doctors]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * ویجت پیگیری.
 */
class SDB_Widget_Track extends \Elementor\Widget_Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'sdb_track';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'پیگیری نوبت', 'sdb' );
	}

	/**
	 * دسته‌بندی.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'sdb' );
	}

	/**
	 * آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-search';
	}

	/**
	 * رندر.
	 */
	protected function render() {
		echo do_shortcode( '[sdb_track]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * ویجت نوبت‌های من.
 */
class SDB_Widget_My_Appointments extends \Elementor\Widget_Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'sdb_my_appointments';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'نوبت‌های من (پنل بیمار)', 'sdb' );
	}

	/**
	 * دسته‌بندی.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'sdb' );
	}

	/**
	 * آیکون.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-user';
	}

	/**
	 * رندر.
	 */
	protected function render() {
		echo do_shortcode( '[sdb_my_appointments]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
