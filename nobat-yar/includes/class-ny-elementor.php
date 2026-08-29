<?php
/**
 * اتصال به المنتور.
 *
 * نکته‌ی مهم: کلاس‌های ویجت در class-ny-widgets.php هستند و فقط در لحظه‌ی
 * ثبت ویجت (وقتی المنتور فعال است و کلاس‌های آن بارگذاری شده‌اند) require می‌شوند.
 * این‌طور اگر المنتور نصب/فعال نباشد، خطای «Class ... cannot extend from
 * Elementor\Widget_Base» رخ نمی‌دهد.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class NY_Elementor
 */
class NY_Elementor {

	/**
	 * راه‌اندازی.
	 *
	 * هوک‌های elementor/* فقط زمانی آتش می‌زنند که افزونه‌ی المنتور فعال باشد،
	 * بنابراین این کد در سایت‌های بدون المنتور هیچ‌وقت اجرا نمی‌شود.
	 */
	public static function init() {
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
			'nobat-yar',
			array(
				'title' => __( 'نوبت یار', 'nobat-yar' ),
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
		// در این لحظه‌ی زمانی المنتور فعال است و Widget_Base در دسترس است.
		require_once __DIR__ . '/class-ny-widgets.php';

		$manager->register_widget_type( new NY_Widget_Booking() );
		$manager->register_widget_type( new NY_Widget_Doctors() );
		$manager->register_widget_type( new NY_Widget_Track() );
		$manager->register_widget_type( new NY_Widget_My_Appointments() );
	}
}
