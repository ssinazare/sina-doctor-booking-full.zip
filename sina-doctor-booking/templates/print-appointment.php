<?php
/**
 * کارت نوبت بیمار (چاپ).
 *
 * @var object $apt       نوبت.
 * @var array  $settings  تنظیمات.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

$doctor    = get_post( (int) $apt->doctor_id );
$spec      = SDB_Doctor::specialty( $apt->doctor_id );
$address   = get_post_meta( (int) $apt->doctor_id, '_sdb_address', true );
$phone     = get_post_meta( (int) $apt->doctor_id, '_sdb_phone', true );
?>
<div class="pa-card">
	<div class="pa-header">
		<div class="pa-clinic"><?php echo esc_html( $settings['receipt_header'] ); ?></div>
		<div class="pa-doctor">
			<div class="pa-doctor-name"><?php echo esc_html( get_the_title( $doctor ) ); ?></div>
			<?php if ( $spec !== '' ) : ?>
				<div class="pa-doctor-spec"><?php echo esc_html( $spec ); ?></div>
			<?php endif; ?>
		</div>
	</div>

	<div class="pa-title"><?php esc_html_e( 'کارت نوبت', 'sdb' ); ?></div>

	<div class="pa-grid">
		<div class="pa-row">
			<span class="pa-label"><?php esc_html_e( 'بیمار', 'sdb' ); ?></span>
			<span class="pa-value"><?php echo esc_html( $apt->patient_name ); ?></span>
		</div>
		<div class="pa-row">
			<span class="pa-label"><?php esc_html_e( 'تلفن', 'sdb' ); ?></span>
			<span class="pa-value" dir="ltr"><?php echo esc_html( $apt->patient_phone ); ?></span>
		</div>
		<div class="pa-row pa-row-lg">
			<span class="pa-label"><?php esc_html_e( 'تاریخ', 'sdb' ); ?></span>
			<span class="pa-value"><?php echo esc_html( SDB_U::fa_date( $apt->appointment_date, true ) ); ?></span>
		</div>
		<div class="pa-row pa-row-lg">
			<span class="pa-label"><?php esc_html_e( 'ساعت', 'sdb' ); ?></span>
			<span class="pa-value" dir="ltr"><?php echo esc_html( SDB_U::fa_time( $apt->appointment_time ) ); ?></span>
		</div>
	</div>

	<div class="pa-code">
		<span class="pa-label"><?php esc_html_e( 'کد رهگیری', 'sdb' ); ?></span>
		<span class="pa-code-value" dir="ltr"><?php echo esc_html( $apt->tracking_code ); ?></span>
	</div>

	<?php if ( $apt->notes ) : ?>
		<div class="pa-notes">
			<span class="pa-label"><?php esc_html_e( 'توضیحات', 'sdb' ); ?></span>
			<?php echo esc_html( $apt->notes ); ?>
		</div>
	<?php endif; ?>

	<div class="pa-footer">
		<?php if ( $address !== '' ) : ?>
			<div><?php echo esc_html( $address ); ?></div>
		<?php endif; ?>
		<?php if ( $phone !== '' ) : ?>
			<div dir="ltr"><?php echo esc_html( $phone ); ?></div>
		<?php endif; ?>
		<div class="pa-tip"><?php esc_html_e( 'لطفاً ۱۵ دقیقه قبل از ساعت نوبت، با این کارت به مطب مراجعه کنید.', 'sdb' ); ?></div>
	</div>
</div>
