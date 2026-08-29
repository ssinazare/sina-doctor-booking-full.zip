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
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

$deposit = max( 0, (int) $settings['deposit'] );
$online  = sdb_woo_enabled() && $deposit > 0;
$user    = wp_get_current_user();
// آدرس برگشت با پارامترهای فعلی (تا بعد از ورود/ثبت‌نام همان گام نمایش داده شود).
$return_url = SDB_U::flow_url(
	array(
		'sdb_doctor' => (int) $doctor_id,
		'sdb_date'   => $date,
		'sdb_time'   => $time,
	)
);
?>
<nav class="sdb-steps">
	<a class="sdb-step" href="<?php echo esc_url( SDB_U::flow_url( array() ) ); ?>"><?php esc_html_e( 'پزشکان', 'sdb' ); ?></a>
	<a class="sdb-step" href="<?php echo esc_url( SDB_U::flow_url( array( 'sdb_doctor' => (int) $doctor_id ) ) ); ?>">
		<?php echo esc_html( get_the_title( $doctor_id ) ); ?>
	</a>
	<span class="sdb-step sdb-step-active"><?php echo esc_html( SDB_U::fa_date( $date, true ) ); ?></span>
</nav>

<div class="sdb-summary">
	<div class="sdb-summary-item">
		<span class="sdb-summary-label"><?php esc_html_e( 'پزشک', 'sdb' ); ?></span>
		<span class="sdb-summary-value"><?php echo esc_html( get_the_title( $doctor_id ) ); ?></span>
	</div>
	<div class="sdb-summary-item">
		<span class="sdb-summary-label"><?php esc_html_e( 'تاریخ', 'sdb' ); ?></span>
		<span class="sdb-summary-value"><?php echo esc_html( SDB_U::fa_date( $date, true ) ); ?></span>
	</div>
	<div class="sdb-summary-item">
		<span class="sdb-summary-label"><?php esc_html_e( 'ساعت', 'sdb' ); ?></span>
		<span class="sdb-summary-value" dir="ltr"><?php echo esc_html( SDB_U::fa_time( $time ) ); ?></span>
	</div>
	<div class="sdb-summary-item">
		<span class="sdb-summary-label"><?php esc_html_e( 'پیش‌پرداخت رزرو', 'sdb' ); ?></span>
		<span class="sdb-summary-value">
			<?php
			if ( $deposit > 0 ) {
				printf(
					/* translators: 1: مبلغ 2: واحد پول */
					esc_html__( '%1$s %2$s', 'sdb' ),
					esc_html( SDB_U::fa_price( $deposit ) ),
					esc_html( $settings['currency'] )
				);
			} else {
				esc_html_e( 'بدون پیش‌پرداخت', 'sdb' );
			}
			?>
		</span>
	</div>
</div>

<?php if ( is_user_logged_in() ) : ?>

	<?php if ( $online ) : ?>
		<div class="sdb-announce sdb-announce-info">
			<?php esc_html_e( 'پس از تکمیل فرم، به درگاه پرداخت برای پرداخت پیش‌پرداخت هدایت می‌شوید. نوبت شما پس از پرداخت نهایی تأیید می‌شود.', 'sdb' ); ?>
		</div>
	<?php elseif ( $deposit > 0 ) : ?>
		<div class="sdb-announce sdb-announce-info">
			<?php echo esc_html( $settings['payment_note'] ); ?>
		</div>
	<?php endif; ?>

	<form class="sdb-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="sdb_book">
		<?php wp_nonce_field( 'sdb_book' ); ?>
		<input type="hidden" name="doctor_id" value="<?php echo (int) $doctor_id; ?>">
		<input type="hidden" name="appointment_date" value="<?php echo esc_attr( $date ); ?>">
		<input type="hidden" name="appointment_time" value="<?php echo esc_attr( $time ); ?>">
		<input type="hidden" name="sdb_page_url" value="<?php echo esc_attr( $return_url ); ?>">

		<div class="sdb-field">
			<label for="sdb_name"><?php esc_html_e( 'نام و نام خانوادگی *', 'sdb' ); ?></label>
			<input type="text" id="sdb_name" name="patient_name" required
				value="<?php echo esc_attr( trim( $user->first_name . ' ' . $user->last_name ) ); ?>">
		</div>
		<div class="sdb-field">
			<label for="sdb_phone"><?php esc_html_e( 'شماره تماس *', 'sdb' ); ?></label>
			<input type="tel" id="sdb_phone" name="patient_phone" required dir="rtl"
				value="<?php echo esc_attr( get_user_meta( (int) $user->ID, 'sdb_phone', true ) ); ?>"
				placeholder="09121234567">
		</div>
		<div class="sdb-field">
			<label for="sdb_notes"><?php esc_html_e( 'توضیحات (اختیاری)', 'sdb' ); ?></label>
			<textarea id="sdb_notes" name="notes" rows="3" placeholder="<?php esc_attr_e( 'شکایت یا توضیح کوتاه برای پزشک', 'sdb' ); ?>"></textarea>
		</div>
		<p class="sdb-consent">
			<?php
			if ( $online ) {
				printf(
					/* translators: 1: مبلغ 2: واحد پول */
					esc_html__( 'با رزرو، %1$s %2$s به‌عنوان پیش‌پرداخت از شما دریافت می‌شود و نوبت شما ثبت می‌گردد.', 'sdb' ),
					esc_html( SDB_U::fa_price( $deposit ) ),
					esc_html( $settings['currency'] )
				);
			} else {
				esc_html_e( 'با رزرو، نوبت شما ثبت و کد رهگیری دریافت می‌کنید.', 'sdb' );
			}
			?>
		</p>
		<button type="submit" class="sdb-btn sdb-btn-primary sdb-btn-lg">
			<?php
			echo $online ? esc_html__( 'ثبت نوبت و پرداخت', 'sdb' ) : esc_html__( 'ثبت نوبت', 'sdb' );
			?>
		</button>
	</form>

<?php else : ?>

	<?php
	SDB_Shortcodes::template(
		'auth',
		array(
			'tab'  => ( in_array( $tab, array( 'register', 'login' ), true ) ) ? $tab : 'register',
		)
	);
	?>

<?php endif; ?>
