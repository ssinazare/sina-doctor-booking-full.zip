<?php
/**
 * مرحله‌ی پنجم: موفقیت + کد رهگیری.
 *
 * @var object|null $apt      نوبت.
 * @var bool        $can_view آیا کاربر مجاز به مشاهده است.
 * @var array       $settings تنظیمات.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ny-success">
	<div class="ny-success-icon" aria-hidden="true">✓</div>
	<h2 class="ny-title"><?php esc_html_e( 'نوبت شما با موفقیت ثبت شد', 'nobat-yar' ); ?></h2>

	<?php if ( ! $apt || ! $can_view ) : ?>
		<p class="ny-empty"><?php esc_html_e( 'نوبتی با این کد یافت نشد. در صورت نیاز با کد رهگیری از بخش پیگیری جست‌وجو کنید.', 'nobat-yar' ); ?></p>
	<?php else :
		$online = ny_woo_enabled() && (int) $settings['deposit'] > 0;
		?>
		<div class="ny-success-code">
			<span class="ny-success-code-label"><?php esc_html_e( 'کد رهگیری شما', 'nobat-yar' ); ?></span>
			<span class="ny-success-code-value" dir="ltr"><?php echo esc_html( $apt->tracking_code ); ?></span>
			<span class="ny-success-code-hint"><?php esc_html_e( 'این کد را یادداشت کنید؛ برای پیگیری و در مطب به آن نیاز دارید.', 'nobat-yar' ); ?></span>
		</div>

		<div class="ny-summary ny-success-summary">
			<div class="ny-summary-item">
				<span class="ny-summary-label"><?php esc_html_e( 'پزشک', 'nobat-yar' ); ?></span>
				<span class="ny-summary-value"><?php echo esc_html( get_the_title( (int) $apt->doctor_id ) ); ?></span>
			</div>
			<div class="ny-summary-item">
				<span class="ny-summary-label"><?php esc_html_e( 'تاریخ', 'nobat-yar' ); ?></span>
				<span class="ny-summary-value"><?php echo esc_html( NY_U::fa_date( $apt->appointment_date, true ) ); ?></span>
			</div>
			<div class="ny-summary-item">
				<span class="ny-summary-label"><?php esc_html_e( 'ساعت', 'nobat-yar' ); ?></span>
				<span class="ny-summary-value" dir="ltr"><?php echo esc_html( NY_U::fa_time( $apt->appointment_time ) ); ?></span>
			</div>
			<div class="ny-summary-item">
				<span class="ny-summary-label"><?php esc_html_e( 'بیمار', 'nobat-yar' ); ?></span>
				<span class="ny-summary-value"><?php echo esc_html( $apt->patient_name ); ?></span>
			</div>
			<div class="ny-summary-item">
				<span class="ny-summary-label"><?php esc_html_e( 'وضعیت', 'nobat-yar' ); ?></span>
				<span class="ny-summary-value ny-status ny-status-<?php echo esc_attr( $apt->status ); ?>">
					<?php echo esc_html( NY_U::status_label( $apt->status ) ); ?>
				</span>
			</div>
		</div>

		<?php if ( 'pending' === $apt->status && $online ) : ?>
			<div class="ny-announce ny-announce-info">
				<?php esc_html_e( 'پیش‌پرداخت شما در حال پردازش است. پس از پرداخت، نوبت نهایی می‌شود.', 'nobat-yar' ); ?>
			</div>
		<?php elseif ( (int) $settings['deposit'] > 0 && 'pending' !== $apt->status ) : ?>
			<div class="ny-announce ny-announce-info">
				<?php echo esc_html( $settings['payment_note'] ); ?>
			</div>
		<?php endif; ?>

		<div class="ny-success-actions">
			<a class="ny-btn ny-btn-primary" href="<?php echo esc_url( ny_print_url( 'appointment', (int) $apt->id ) ); ?>" target="_blank" rel="noopener">
				🖨 <?php esc_html_e( 'چاپ کارت نوبت', 'nobat-yar' ); ?>
			</a>
			<a class="ny-btn" href="<?php echo esc_url( ny_page_url( 'ny_my_appointments' ) ); ?>">
				<?php esc_html_e( 'نوبت‌های من', 'nobat-yar' ); ?>
			</a>
			<a class="ny-btn" href="<?php echo esc_url( NY_U::flow_url( array( 'ny_doctor' => (int) $apt->doctor_id ) ) ); ?>">
				<?php esc_html_e( 'رزرو نوبت جدید', 'nobat-yar' ); ?>
			</a>
		</div>
	<?php endif; ?>
</div>
