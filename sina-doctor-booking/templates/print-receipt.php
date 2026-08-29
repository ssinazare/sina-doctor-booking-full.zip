<?php
/**
 * فاکتور / رسید نوبت برای دستگاه حرارتی (۵۸ میلی‌متر).
 *
 * @var object $apt       نوبت.
 * @var array  $settings  تنظیمات.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

$doctor     = get_post( (int) $apt->doctor_id );
$services   = $apt->services ? json_decode( (string) $apt->services, true ) : array();
if ( ! is_array( $services ) ) {
	$services = array();
}
$now_fa     = SDB_U::fa_date( date( 'Y-m-d', current_time( 'timestamp' ) ), true );
$now_time   = SDB_U::fa_time( date( 'H:i', current_time( 'timestamp' ) ) );
?>
<div class="th-receipt">
	<div class="th-center th-bold th-lg"><?php echo esc_html( $settings['receipt_header'] ); ?></div>
	<div class="th-center"><?php echo esc_html( get_the_title( $doctor ) ); ?></div>
	<div class="th-center"><?php echo esc_html( SDB_Doctor::specialty( $apt->doctor_id ) ); ?></div>

	<div class="th-sep"></div>

	<div class="th-row">
		<span><?php esc_html_e( 'فاکتور نوبت', 'sdb' ); ?></span>
		<span dir="ltr"><?php echo esc_html( SDB_U::fa_num( $apt->id ) ); ?></span>
	</div>
	<div class="th-row">
		<span><?php esc_html_e( 'تاریخ:', 'sdb' ); ?></span>
		<span><?php echo esc_html( $now_fa . ' ' . $now_time ); ?></span>
	</div>
	<div class="th-row">
		<span><?php esc_html_e( 'کد رهگیری:', 'sdb' ); ?></span>
		<span dir="ltr"><?php echo esc_html( $apt->tracking_code ); ?></span>
	</div>
	<div class="th-row">
		<span><?php esc_html_e( 'بیمار:', 'sdb' ); ?></span>
		<span><?php echo esc_html( $apt->patient_name ); ?></span>
	</div>
	<div class="th-row">
		<span><?php esc_html_e( 'تلفن:', 'sdb' ); ?></span>
		<span dir="ltr"><?php echo esc_html( $apt->patient_phone ); ?></span>
	</div>
	<div class="th-row">
		<span><?php esc_html_e( 'نوبت:', 'sdb' ); ?></span>
		<span><?php echo esc_html( SDB_U::fa_date( $apt->appointment_date ) . ' ' . SDB_U::fa_time( $apt->appointment_time ) ); ?></span>
	</div>

	<div class="th-sep"></div>

	<?php if ( ! empty( $services ) ) : ?>
		<?php foreach ( $services as $svc ) :
			$name  = isset( $svc['name'] ) ? $svc['name'] : '';
			$price = isset( $svc['price'] ) ? (int) $svc['price'] : 0;
			$qty   = isset( $svc['qty'] ) ? (int) $svc['qty'] : 1;
			if ( $qty < 1 ) {
				$qty = 1;
			}
			?>
			<div class="th-row">
				<span class="th-svc-name">
					<?php echo esc_html( $name ); ?>
					<?php if ( $qty > 1 ) : ?>
						<?php echo esc_html( ' × ' . SDB_U::fa_num( $qty ) ); ?>
					<?php endif; ?>
				</span>
				<span class="th-svc-price" dir="ltr"><?php echo esc_html( SDB_U::fa_price( $price * $qty ) ); ?></span>
			</div>
		<?php endforeach; ?>
	<?php else : ?>
		<div class="th-row">
			<span><?php esc_html_e( 'ویزیت', 'sdb' ); ?></span>
			<span class="th-svc-price" dir="ltr"><?php echo esc_html( SDB_U::fa_price( (int) $apt->total_amount ) ); ?></span>
		</div>
	<?php endif; ?>

	<div class="th-sep"></div>
	<div class="th-row th-total">
		<span><?php esc_html_e( 'مجموع', 'sdb' ); ?></span>
		<span dir="ltr"><?php echo esc_html( SDB_U::fa_price( (int) $apt->total_amount ) ); ?> <?php echo esc_html( $settings['currency'] ); ?></span>
	</div>
	<div class="th-row">
		<span><?php esc_html_e( 'وضعیت:', 'sdb' ); ?></span>
		<span><?php echo esc_html( SDB_U::status_label( $apt->status ) ); ?></span>
	</div>

	<div class="th-sep"></div>
	<div class="th-center"><?php echo esc_html( $settings['receipt_footer'] ); ?></div>
	<div class="th-center th-small"><?php echo esc_html( $now_fa ); ?></div>
</div>
