<?php
/**
 * لیست نوبت‌های یک روز (چاپ حرارتی ۵۸mm).
 *
 * @var array  $appointments نوبت‌های روز.
 * @var string $date         Y-m-d.
 * @var array  $settings     تنظیمات.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

$today = date( 'Y-m-d', current_time( 'timestamp' ) );
?>
<div class="th-receipt dl-list">
	<div class="th-center th-bold th-lg"><?php echo esc_html( $settings['receipt_header'] ); ?></div>
	<div class="th-center"><?php esc_html_e( 'لیست نوبت‌های روز', 'nobat-yar' ); ?></div>
	<div class="th-center th-bold"><?php echo esc_html( NY_U::fa_date( $date, true ) ); ?></div>

	<div class="th-sep"></div>

	<?php if ( empty( $appointments ) ) : ?>
		<div class="th-center"><?php esc_html_e( 'نوبتی ثبت نشده است', 'nobat-yar' ); ?></div>
	<?php else : ?>
		<?php $last_doctor = 0; ?>
		<?php foreach ( $appointments as $apt ) :
			$doctor = get_the_title( (int) $apt->doctor_id );
			$show_doctor = ( (int) $apt->doctor_id !== (int) $last_doctor );
			$last_doctor = (int) $apt->doctor_id;
			?>
			<div class="dl-row">
				<span class="dl-time" dir="ltr"><?php echo esc_html( NY_U::fa_time( $apt->appointment_time ) ); ?></span>
				<span class="dl-name"><?php echo esc_html( $apt->patient_name ); ?></span>
				<?php if ( $show_doctor ) : ?>
					<span class="dl-doc"><?php echo esc_html( $doctor ); ?></span>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	<?php endif; ?>

	<div class="th-sep"></div>
	<div class="th-row">
		<span><?php esc_html_e( 'تعداد نوبت:', 'nobat-yar' ); ?></span>
		<span><?php echo esc_html( NY_U::fa_num( count( (array) $appointments ) ) ); ?></span>
	</div>
	<div class="th-row">
		<span><?php esc_html_e( 'تاریخ چاپ:', 'nobat-yar' ); ?></span>
		<span><?php echo esc_html( NY_U::fa_date( $today ) ); ?></span>
	</div>
</div>
