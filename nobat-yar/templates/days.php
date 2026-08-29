<?php
/**
 * مرحله‌ی دوم: انتخاب روز.
 *
 * @var int   $doctor_id شناسه پزشک.
 * @var array $days      آرایه‌ی Y-m-d روزهای کاری.
 * @var array $settings  تنظیمات.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

$doctor    = get_post( $doctor_id );
$specialty = NY_Doctor::specialty( $doctor_id );
$price     = NY_Doctor::price( $doctor_id );
$address   = get_post_meta( $doctor_id, '_ny_address', true );
$phone     = get_post_meta( $doctor_id, '_ny_phone', true );
$announce  = get_post_meta( $doctor_id, '_ny_announcement', true );
?>
<nav class="ny-steps">
	<a class="ny-step" href="<?php echo esc_url( NY_U::flow_url( array() ) ); ?>"><?php esc_html_e( 'پزشکان', 'nobat-yar' ); ?></a>
	<span class="ny-step ny-step-active"><?php echo esc_html( get_the_title( $doctor ) ); ?></span>
</nav>

<div class="ny-doctor-head">
	<div class="ny-doctor-head-photo">
		<?php
		$photo = get_the_post_thumbnail( $doctor, 'thumbnail' );
		if ( $photo ) {
			echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<span class="ny-doctor-avatar">🩺</span>';
		}
		?>
	</div>
	<div class="ny-doctor-head-info">
		<h2 class="ny-title"><?php echo esc_html( get_the_title( $doctor ) ); ?></h2>
		<?php if ( $specialty !== '' ) : ?>
			<div class="ny-doctor-spec"><?php echo esc_html( $specialty ); ?></div>
		<?php endif; ?>
		<?php if ( $price > 0 ) : ?>
			<div class="ny-doctor-price">
				<?php
				printf(
					/* translators: 1: مبلغ 2: واحد پول */
					esc_html__( 'مبلغ ویزیت: %1$s %2$s', 'nobat-yar' ),
					esc_html( NY_U::fa_price( $price ) ),
					esc_html( $settings['currency'] )
				);
				?>
			</div>
		<?php endif; ?>
		<?php if ( $address !== '' ) : ?>
			<div class="ny-doctor-meta"><?php echo esc_html( $address ); ?></div>
		<?php endif; ?>
		<?php if ( $phone !== '' ) : ?>
			<div class="ny-doctor-meta" dir="ltr"><?php echo esc_html( $phone ); ?></div>
		<?php endif; ?>
	</div>
</div>

<?php if ( $announce !== '' ) : ?>
	<div class="ny-announce ny-announce-doctor">
		<strong><?php esc_html_e( 'اطلاعیه:', 'nobat-yar' ); ?></strong> <?php echo nl2br( esc_html( $announce ) ); ?>
	</div>
<?php endif; ?>

<?php NY_Shortcodes::template( 'announcements', array( 'list' => NY_U::announcements_for( 0 ), 'compact' => true ) ); ?>

<h3 class="ny-subtitle"><?php esc_html_e( 'روزهای نوبت‌دهی — روز مورد نظر را انتخاب کنید:', 'nobat-yar' ); ?></h3>

<?php if ( empty( $days ) ) : ?>
	<p class="ny-empty"><?php esc_html_e( 'برای روزهای آینده نوبتی ثبت نشده است. لطفاً با مطب تماس بگیرید.', 'nobat-yar' ); ?></p>
<?php else : ?>
	<div class="ny-days-grid">
		<?php foreach ( $days as $day ) :
			$ts       = strtotime( $day . ' 12:00:00' );
			$is_today = ( $day === date( 'Y-m-d', current_time( 'timestamp' ) ) );
			$free     = count( NY_Appointment::available_slots( $doctor_id, $day ) );
			?>
			<a class="ny-day-card <?php echo $is_today ? 'ny-day-today' : ''; ?>"
				href="<?php echo esc_url( NY_U::flow_url( array( 'ny_doctor' => (int) $doctor_id, 'ny_date' => $day ) ) ); ?>">
				<span class="ny-day-name"><?php echo esc_html( NY_U::weekday_name( (int) date( 'w', $ts ) ) ); ?></span>
				<span class="ny-day-date"><?php echo esc_html( NY_U::fa_date( $day ) ); ?></span>
				<span class="ny-day-free">
					<?php
					if ( $free > 0 ) {
						printf(
							/* translators: %s: تعداد */
							esc_html__( '%s ساعت خالی', 'nobat-yar' ),
							esc_html( NY_U::fa_num( $free ) )
						);
					} else {
						esc_html_e( 'تکمیل', 'nobat-yar' );
					}
					?>
				</span>
			</a>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
