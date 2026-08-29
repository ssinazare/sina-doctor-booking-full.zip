<?php
/**
 * مرحله‌ی سوم: انتخاب ساعت.
 *
 * @var int   $doctor_id شناسه پزشک.
 * @var string $date     Y-m-d.
 * @var array $slots     آرایه {time, free, taken, block, past}.
 * @var array $settings  تنظیمات.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;
?>
<nav class="ny-steps">
	<a class="ny-step" href="<?php echo esc_url( NY_U::flow_url( array() ) ); ?>"><?php esc_html_e( 'پزشکان', 'nobat-yar' ); ?></a>
	<a class="ny-step" href="<?php echo esc_url( NY_U::flow_url( array( 'ny_doctor' => (int) $doctor_id ) ) ); ?>">
		<?php echo esc_html( get_the_title( $doctor_id ) ); ?>
	</a>
	<span class="ny-step ny-step-active"><?php echo esc_html( NY_U::fa_date( $date, true ) ); ?></span>
</nav>

<h3 class="ny-subtitle">
	<?php
	printf(
		/* translators: %s: نام پزشک */
		esc_html__( 'ساعت‌های نوبت‌دهی %s', 'nobat-yar' ),
		esc_html( get_the_title( $doctor_id ) )
	);
	?>
</h3>

<?php
$day_blocks = array();
foreach ( NY_U::announcements() as $a ) {
	if ( (int) $a['doctor_id'] === (int) $doctor_id && ! empty( $a['date'] ) && $a['date'] === $date ) {
		$day_blocks[] = $a;
	}
}
?>
<?php if ( ! empty( $day_blocks ) ) : ?>
	<div class="ny-announce">
		<?php foreach ( $day_blocks as $b ) : ?>
			<div>
				<strong><?php echo esc_html( ! empty( $b['time'] ) ? NY_U::fa_time( $b['time'] ) . ' — ' : '' ); ?></strong>
				<?php echo esc_html( ! empty( $b['title'] ) ? $b['title'] . ': ' : '' ); ?><?php echo esc_html( $b['text'] ); ?>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php if ( empty( $slots ) ) : ?>
	<p class="ny-empty"><?php esc_html_e( 'برای این روز ساعت نوبت تعریف نشده است.', 'nobat-yar' ); ?></p>
<?php else : ?>
	<div class="ny-slots-grid">
		<?php foreach ( $slots as $slot ) :
			$url    = NY_U::flow_url(
				array(
					'ny_doctor' => (int) $doctor_id,
					'ny_date'   => $date,
					'ny_time'   => $slot['time'],
				)
			);
			$cls    = 'ny-slot';
			$reason = '';
			if ( ! empty( $slot['block'] ) ) {
				$cls    .= ' ny-slot-blocked';
				$reason  = ! empty( $slot['block']['title'] ) ? $slot['block']['title'] : __( 'غیرفعال', 'nobat-yar' );
			} elseif ( $slot['taken'] ) {
				$cls    .= ' ny-slot-taken';
				$reason  = __( 'پر شده', 'nobat-yar' );
			} elseif ( ! empty( $slot['past'] ) ) {
				$cls    .= ' ny-slot-past';
				$reason  = __( 'گذشته', 'nobat-yar' );
			} elseif ( ! $slot['free'] ) {
				$cls    .= ' ny-slot-taken';
				$reason  = __( 'در دسترس نیست', 'nobat-yar' );
			}
			?>
			<?php if ( $slot['free'] ) : ?>
				<a class="<?php echo esc_attr( $cls ); ?>" href="<?php echo esc_url( $url ); ?>">
					<span class="ny-slot-time" dir="ltr"><?php echo esc_html( NY_U::fa_time( $slot['time'] ) ); ?></span>
				</a>
			<?php else : ?>
				<span class="<?php echo esc_attr( $cls ); ?>" title="<?php echo esc_attr( $reason ); ?>">
					<span class="ny-slot-time" dir="ltr"><?php echo esc_html( NY_U::fa_time( $slot['time'] ) ); ?></span>
					<span class="ny-slot-reason"><?php echo esc_html( $reason ); ?></span>
				</span>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<p class="ny-slots-legend">
		<span><i class="ny-dot ny-dot-free"></i> <?php esc_html_e( 'خالی', 'nobat-yar' ); ?></span>
		<span><i class="ny-dot ny-dot-taken"></i> <?php esc_html_e( 'پر شده', 'nobat-yar' ); ?></span>
		<span><i class="ny-dot ny-dot-blocked"></i> <?php esc_html_e( 'اطلاعیه (غیرفعال)', 'nobat-yar' ); ?></span>
	</p>
<?php endif; ?>
