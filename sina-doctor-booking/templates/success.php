<?php
/**
 * مرحله‌ی پنجم: موفقیت + کد رهگیری.
 *
 * @var object|null $apt      نوبت.
 * @var bool        $can_view آیا کاربر مجاز به مشاهده است.
 * @var array       $settings تنظیمات.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="sdb-success">
	<div class="sdb-success-icon" aria-hidden="true">✓</div>
	<h2 class="sdb-title"><?php esc_html_e( 'نوبت شما با موفقیت ثبت شد', 'sdb' ); ?></h2>

	<?php if ( ! $apt || ! $can_view ) : ?>
		<p class="sdb-empty"><?php esc_html_e( 'نوبتی با این کد یافت نشد. در صورت نیاز با کد رهگیری از بخش پیگیری جست‌وجو کنید.', 'sdb' ); ?></p>
	<?php else :
		$online = sdb_woo_enabled() && (int) $settings['deposit'] > 0;
		?>
		<div class="sdb-success-code">
			<span class="sdb-success-code-label"><?php esc_html_e( 'کد رهگیری شما', 'sdb' ); ?></span>
			<span class="sdb-success-code-value" dir="ltr"><?php echo esc_html( $apt->tracking_code ); ?></span>
			<span class="sdb-success-code-hint"><?php esc_html_e( 'این کد را یادداشت کنید؛ برای پیگیری و در مطب به آن نیاز دارید.', 'sdb' ); ?></span>
		</div>

		<div class="sdb-summary sdb-success-summary">
			<div class="sdb-summary-item">
				<span class="sdb-summary-label"><?php esc_html_e( 'پزشک', 'sdb' ); ?></span>
				<span class="sdb-summary-value"><?php echo esc_html( get_the_title( (int) $apt->doctor_id ) ); ?></span>
			</div>
			<div class="sdb-summary-item">
				<span class="sdb-summary-label"><?php esc_html_e( 'تاریخ', 'sdb' ); ?></span>
				<span class="sdb-summary-value"><?php echo esc_html( SDB_U::fa_date( $apt->appointment_date, true ) ); ?></span>
			</div>
			<div class="sdb-summary-item">
				<span class="sdb-summary-label"><?php esc_html_e( 'ساعت', 'sdb' ); ?></span>
				<span class="sdb-summary-value" dir="ltr"><?php echo esc_html( SDB_U::fa_time( $apt->appointment_time ) ); ?></span>
			</div>
			<div class="sdb-summary-item">
				<span class="sdb-summary-label"><?php esc_html_e( 'بیمار', 'sdb' ); ?></span>
				<span class="sdb-summary-value"><?php echo esc_html( $apt->patient_name ); ?></span>
			</div>
			<div class="sdb-summary-item">
				<span class="sdb-summary-label"><?php esc_html_e( 'وضعیت', 'sdb' ); ?></span>
				<span class="sdb-summary-value sdb-status sdb-status-<?php echo esc_attr( $apt->status ); ?>">
					<?php echo esc_html( SDB_U::status_label( $apt->status ) ); ?>
				</span>
			</div>
		</div>

		<?php if ( 'pending' === $apt->status && $online ) : ?>
			<div class="sdb-announce sdb-announce-info">
				<?php esc_html_e( 'پیش‌پرداخت شما در حال پردازش است. پس از پرداخت، نوبت نهایی می‌شود.', 'sdb' ); ?>
			</div>
		<?php elseif ( (int) $settings['deposit'] > 0 && 'pending' !== $apt->status ) : ?>
			<div class="sdb-announce sdb-announce-info">
				<?php echo esc_html( $settings['payment_note'] ); ?>
			</div>
		<?php endif; ?>

		<div class="sdb-success-actions">
			<a class="sdb-btn sdb-btn-primary" href="<?php echo esc_url( sdb_print_url( 'appointment', (int) $apt->id ) ); ?>" target="_blank" rel="noopener">
				🖨 <?php esc_html_e( 'چاپ کارت نوبت', 'sdb' ); ?>
			</a>
			<a class="sdb-btn" href="<?php echo esc_url( sdb_page_url( 'sdb_my_appointments' ) ); ?>">
				<?php esc_html_e( 'نوبت‌های من', 'sdb' ); ?>
			</a>
			<a class="sdb-btn" href="<?php echo esc_url( SDB_U::flow_url( array( 'sdb_doctor' => (int) $apt->doctor_id ) ) ); ?>">
				<?php esc_html_e( 'رزرو نوبت جدید', 'sdb' ); ?>
			</a>
		</div>
	<?php endif; ?>
</div>
