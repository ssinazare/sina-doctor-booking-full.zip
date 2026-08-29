<?php
/**
 * کلاس‌های ویجت المنتور.
 *
 * ⚠️ این فایل هرگز به‌طور مستقیم require نمی‌شود؛ فقط در
 * NY_Elementor::register_widgets() (وقتی المنتور فعال است) بارگذاری می‌شود.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

/**
 * ویجت جریان کامل رزرو.
 */
class NY_Widget_Booking extends \Elementor\Widget_Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'ny_booking';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'جریان رزرو نوبت', 'nobat-yar' );
	}

	/**
	 * دسته‌بندی.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'nobat-yar' );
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
			'ny_section',
			array(
				'label' => __( 'تنظیمات', 'nobat-yar' ),
			)
		);
		$this->add_control(
			'ny_doctor_id',
			array(
				'label'   => __( 'شروع از پزشک (اختیاری)', 'nobat-yar' ),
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
		$id = (int) $this->get_settings( 'ny_doctor_id' );
		echo do_shortcode( '[ny_booking doctor="' . $id . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * ویجت لیست پزشکان.
 */
class NY_Widget_Doctors extends \Elementor\Widget_Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'ny_doctors';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'لیست پزشکان', 'nobat-yar' );
	}

	/**
	 * دسته‌بندی.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'nobat-yar' );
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
		echo do_shortcode( '[ny_doctors]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * ویجت پیگیری.
 */
class NY_Widget_Track extends \Elementor\Widget_Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'ny_track';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'پیگیری نوبت', 'nobat-yar' );
	}

	/**
	 * دسته‌بندی.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'nobat-yar' );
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
		echo do_shortcode( '[ny_track]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * ویجت نوبت‌های من.
 */
class NY_Widget_My_Appointments extends \Elementor\Widget_Base {

	/**
	 * شناسه.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'ny_my_appointments';
	}

	/**
	 * عنوان.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'نوبت‌های من (پنل بیمار)', 'nobat-yar' );
	}

	/**
	 * دسته‌بندی.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'nobat-yar' );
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
		echo do_shortcode( '[ny_my_appointments]' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}
