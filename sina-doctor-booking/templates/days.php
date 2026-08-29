<?php
/**
 * مرحله‌ی دوم: انتخاب روز.
 *
 * @var int   $doctor_id شناسه پزشک.
 * @var array $days      آرایه‌ی Y-m-d روزهای کاری.
 * @var array $settings  تنظیمات.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

$doctor    = get_post( $doctor_id );
$specialty = SDB_Doctor::specialty( $doctor_id );
$price     = SDB_Doctor::price( $doctor_id );
$address   = get_post_meta( $doctor_id, '_sdb_address', true );
$phone     = get_post_meta( $doctor_id, '_sdb_phone', true );
$announce  = get_post_meta( $doctor_id, '_sdb_announcement', true );
?>
<nav class="sdb-steps">
	<a class="sdb-step" href="<?php echo esc_url( SDB_U::flow_url( array() ) ); ?>"><?php esc_html_e( 'پزشکان', 'sdb' ); ?></a>
	<span class="sdb-step sdb-step-active"><?php echo esc_html( get_the_title( $doctor ) ); ?></span>
</nav>

<div class="sdb-doctor-head">
	<div class="sdb-doctor-head-photo">
		<?php
		$photo = get_the_post_thumbnail( $doctor, 'thumbnail' );
		if ( $photo ) {
			echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			echo '<span class="sdb-doctor-avatar">🩺</span>';
		}
		?>
	</div>
	<div class="sdb-doctor-head-info">
		<h2 class="sdb-title"><?php echo esc_html( get_the_title( $doctor ) ); ?></h2>
		<?php if ( $specialty !== '' ) : ?>
			<div class="sdb-doctor-spec"><?php echo esc_html( $specialty ); ?></div>
		<?php endif; ?>
		<?php if ( $price > 0 ) : ?>
			<div class="sdb-doctor-price">
				<?php
				printf(
					/* translators: 1: مبلغ 2: واحد پول */
					esc_html__( 'مبلغ ویزیت: %1$s %2$s', 'sdb' ),
					esc_html( SDB_U::fa_price( $price ) ),
					esc_html( $settings['currency'] )
				);
				?>
			</div>
		<?php endif; ?>
		<?php if ( $address !== '' ) : ?>
			<div class="sdb-doctor-meta"><?php echo esc_html( $address ); ?></div>
		<?php endif; ?>
		<?php if ( $phone !== '' ) : ?>
			<div class="sdb-doctor-meta" dir="ltr"><?php echo esc_html( $phone ); ?></div>
		<?php endif; ?>
	</div>
</div>

<?php if ( $announce !== '' ) : ?>
	<div class="sdb-announce sdb-announce-doctor">
		<strong><?php esc_html_e( 'اطلاعیه:', 'sdb' ); ?></strong> <?php echo nl2br( esc_html( $announce ) ); ?>
	</div>
<?php endif; ?>

<?php SDB_Shortcodes::template( 'announcements', array( 'list' => SDB_U::announcements_for( 0 ), 'compact' => true ) ); ?>

<h3 class="sdb-subtitle"><?php esc_html_e( 'روزهای نوبت‌دهی — روز مورد نظر را انتخاب کنید:', 'sdb' ); ?></h3>

<?php if ( empty( $days ) ) : ?>
	<p class="sdb-empty"><?php esc_html_e( 'برای روزهای آینده نوبتی ثبت نشده است. لطفاً با مطب تماس بگیرید.', 'sdb' ); ?></p>
<?php else : ?>
	<div class="sdb-days-grid">
		<?php foreach ( $days as $day ) :
			$ts       = strtotime( $day . ' 12:00:00' );
			$is_today = ( $day === date( 'Y-m-d', current_time( 'timestamp' ) ) );
			$free     = count( SDB_Appointment::available_slots( $doctor_id, $day ) );
			?>
			<a class="sdb-day-card <?php echo $is_today ? 'sdb-day-today' : ''; ?>"
				href="<?php echo esc_url( SDB_U::flow_url( array( 'sdb_doctor' => (int) $doctor_id, 'sdb_date' => $day ) ) ); ?>">
				<span class="sdb-day-name"><?php echo esc_html( SDB_U::weekday_name( (int) date( 'w', $ts ) ) ); ?></span>
				<span class="sdb-day-date"><?php echo esc_html( SDB_U::fa_date( $day ) ); ?></span>
				<span class="sdb-day-free">
					<?php
					if ( $free > 0 ) {
						printf(
							/* translators: %s: تعداد */
							esc_html__( '%s ساعت خالی', 'sdb' ),
							esc_html( SDB_U::fa_num( $free ) )
						);
					} else {
						esc_html_e( 'تکمیل', 'sdb' );
					}
					?>
				</span>
			</a>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
