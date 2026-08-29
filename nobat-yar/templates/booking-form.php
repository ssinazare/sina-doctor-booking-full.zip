<?php
/**
 * مرحله‌ی چهارم: ثبت اطلاعات بیمار (یا ورود/ثبت‌نام).
 *
 * @var int    $doctor_id شناسه پزشک.
 * @var string $date      Y-m-d.
 * @var string $time      H:i.
 * @var array  $settings  تنظیمات.
 * @var string $tab       تب فعال (book|register|login).
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

$deposit = max( 0, (int) $settings['deposit'] );
$online  = ny_woo_enabled() && $deposit > 0;
$user    = wp_get_current_user();
// آدرس برگشت با پارامترهای فعلی (تا بعد از ورود/ثبت‌نام همان گام نمایش داده شود).
$return_url = NY_U::flow_url(
	array(
		'ny_doctor' => (int) $doctor_id,
		'ny_date'   => $date,
		'ny_time'   => $time,
	)
);
?>
<nav class="ny-steps">
	<a class="ny-step" href="<?php echo esc_url( NY_U::flow_url( array() ) ); ?>"><?php esc_html_e( 'پزشکان', 'nobat-yar' ); ?></a>
	<a class="ny-step" href="<?php echo esc_url( NY_U::flow_url( array( 'ny_doctor' => (int) $doctor_id ) ) ); ?>">
		<?php echo esc_html( get_the_title( $doctor_id ) ); ?>
	</a>
	<span class="ny-step ny-step-active"><?php echo esc_html( NY_U::fa_date( $date, true ) ); ?></span>
</nav>

<div class="ny-summary">
	<div class="ny-summary-item">
		<span class="ny-summary-label"><?php esc_html_e( 'پزشک', 'nobat-yar' ); ?></span>
		<span class="ny-summary-value"><?php echo esc_html( get_the_title( $doctor_id ) ); ?></span>
	</div>
	<div class="ny-summary-item">
		<span class="ny-summary-label"><?php esc_html_e( 'تاریخ', 'nobat-yar' ); ?></span>
		<span class="ny-summary-value"><?php echo esc_html( NY_U::fa_date( $date, true ) ); ?></span>
	</div>
	<div class="ny-summary-item">
		<span class="ny-summary-label"><?php esc_html_e( 'ساعت', 'nobat-yar' ); ?></span>
		<span class="ny-summary-value" dir="ltr"><?php echo esc_html( NY_U::fa_time( $time ) ); ?></span>
	</div>
	<div class="ny-summary-item">
		<span class="ny-summary-label"><?php esc_html_e( 'پیش‌پرداخت رزرو', 'nobat-yar' ); ?></span>
		<span class="ny-summary-value">
			<?php
			if ( $deposit > 0 ) {
				printf(
					/* translators: 1: مبلغ 2: واحد پول */
					esc_html__( '%1$s %2$s', 'nobat-yar' ),
					esc_html( NY_U::fa_price( $deposit ) ),
					esc_html( $settings['currency'] )
				);
			} else {
				esc_html_e( 'بدون پیش‌پرداخت', 'nobat-yar' );
			}
			?>
		</span>
	</div>
</div>

<?php if ( is_user_logged_in() ) : ?>

	<?php if ( $online ) : ?>
		<div class="ny-announce ny-announce-info">
			<?php esc_html_e( 'پس از تکمیل فرم، به درگاه پرداخت برای پرداخت پیش‌پرداخت هدایت می‌شوید. نوبت شما پس از پرداخت نهایی تأیید می‌شود.', 'nobat-yar' ); ?>
		</div>
	<?php elseif ( $deposit > 0 ) : ?>
		<div class="ny-announce ny-announce-info">
			<?php echo esc_html( $settings['payment_note'] ); ?>
		</div>
	<?php endif; ?>

	<form class="ny-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="ny_book">
		<?php wp_nonce_field( 'ny_book' ); ?>
		<input type="hidden" name="doctor_id" value="<?php echo (int) $doctor_id; ?>">
		<input type="hidden" name="appointment_date" value="<?php echo esc_attr( $date ); ?>">
		<input type="hidden" name="appointment_time" value="<?php echo esc_attr( $time ); ?>">
		<input type="hidden" name="ny_page_url" value="<?php echo esc_attr( $return_url ); ?>">

		<div class="ny-field">
			<label for="ny_name"><?php esc_html_e( 'نام و نام خانوادگی *', 'nobat-yar' ); ?></label>
			<input type="text" id="ny_name" name="patient_name" required
				value="<?php echo esc_attr( trim( $user->first_name . ' ' . $user->last_name ) ); ?>">
		</div>
		<div class="ny-field">
			<label for="ny_phone"><?php esc_html_e( 'شماره تماس *', 'nobat-yar' ); ?></label>
			<input type="tel" id="ny_phone" name="patient_phone" required dir="rtl"
				value="<?php echo esc_attr( get_user_meta( (int) $user->ID, 'ny_phone', true ) ); ?>"
				placeholder="09121234567">
		</div>
		<div class="ny-field">
			<label for="ny_notes"><?php esc_html_e( 'توضیحات (اختیاری)', 'nobat-yar' ); ?></label>
			<textarea id="ny_notes" name="notes" rows="3" placeholder="<?php esc_attr_e( 'شکایت یا توضیح کوتاه برای پزشک', 'nobat-yar' ); ?>"></textarea>
		</div>
		<p class="ny-consent">
			<?php
			if ( $online ) {
				printf(
					/* translators: 1: مبلغ 2: واحد پول */
					esc_html__( 'با رزرو، %1$s %2$s به‌عنوان پیش‌پرداخت از شما دریافت می‌شود و نوبت شما ثبت می‌گردد.', 'nobat-yar' ),
					esc_html( NY_U::fa_price( $deposit ) ),
					esc_html( $settings['currency'] )
				);
			} else {
				esc_html_e( 'با رزرو، نوبت شما ثبت و کد رهگیری دریافت می‌کنید.', 'nobat-yar' );
			}
			?>
		</p>
		<button type="submit" class="ny-btn ny-btn-primary ny-btn-lg">
			<?php
			echo $online ? esc_html__( 'ثبت نوبت و پرداخت', 'nobat-yar' ) : esc_html__( 'ثبت نوبت', 'nobat-yar' );
			?>
		</button>
	</form>

<?php else : ?>

	<?php
	NY_Shortcodes::template(
		'auth',
		array(
			'tab'  => ( in_array( $tab, array( 'register', 'login' ), true ) ) ? $tab : 'register',
		)
	);
	?>

<?php endif; ?>
