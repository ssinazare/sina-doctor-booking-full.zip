<?php
/**
 * مرحله‌ی سوم: انتخاب ساعت.
 *
 * @var int   $doctor_id شناسه پزشک.
 * @var string $date     Y-m-d.
 * @var array $slots     آرایه {time, free, taken, block, past}.
 * @var array $settings  تنظیمات.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;
?>
<nav class="sdb-steps">
	<a class="sdb-step" href="<?php echo esc_url( SDB_U::flow_url( array() ) ); ?>"><?php esc_html_e( 'پزشکان', 'sdb' ); ?></a>
	<a class="sdb-step" href="<?php echo esc_url( SDB_U::flow_url( array( 'sdb_doctor' => (int) $doctor_id ) ) ); ?>">
		<?php echo esc_html( get_the_title( $doctor_id ) ); ?>
	</a>
	<span class="sdb-step sdb-step-active"><?php echo esc_html( SDB_U::fa_date( $date, true ) ); ?></span>
</nav>

<h3 class="sdb-subtitle">
	<?php
	printf(
		/* translators: %s: نام پزشک */
		esc_html__( 'ساعت‌های نوبت‌دهی %s', 'sdb' ),
		esc_html( get_the_title( $doctor_id ) )
	);
	?>
</h3>

<?php
$day_blocks = array();
foreach ( SDB_U::announcements() as $a ) {
	if ( (int) $a['doctor_id'] === (int) $doctor_id && ! empty( $a['date'] ) && $a['date'] === $date ) {
		$day_blocks[] = $a;
	}
}
?>
<?php if ( ! empty( $day_blocks ) ) : ?>
	<div class="sdb-announce">
		<?php foreach ( $day_blocks as $b ) : ?>
			<div>
				<strong><?php echo esc_html( ! empty( $b['time'] ) ? SDB_U::fa_time( $b['time'] ) . ' — ' : '' ); ?></strong>
				<?php echo esc_html( ! empty( $b['title'] ) ? $b['title'] . ': ' : '' ); ?><?php echo esc_html( $b['text'] ); ?>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php if ( empty( $slots ) ) : ?>
	<p class="sdb-empty"><?php esc_html_e( 'برای این روز ساعت نوبت تعریف نشده است.', 'sdb' ); ?></p>
<?php else : ?>
	<div class="sdb-slots-grid">
		<?php foreach ( $slots as $slot ) :
			$url    = SDB_U::flow_url(
				array(
					'sdb_doctor' => (int) $doctor_id,
					'sdb_date'   => $date,
					'sdb_time'   => $slot['time'],
				)
			);
			$cls    = 'sdb-slot';
			$reason = '';
			if ( ! empty( $slot['block'] ) ) {
				$cls    .= ' sdb-slot-blocked';
				$reason  = ! empty( $slot['block']['title'] ) ? $slot['block']['title'] : __( 'غیرفعال', 'sdb' );
			} elseif ( $slot['taken'] ) {
				$cls    .= ' sdb-slot-taken';
				$reason  = __( 'پر شده', 'sdb' );
			} elseif ( ! empty( $slot['past'] ) ) {
				$cls    .= ' sdb-slot-past';
				$reason  = __( 'گذشته', 'sdb' );
			} elseif ( ! $slot['free'] ) {
				$cls    .= ' sdb-slot-taken';
				$reason  = __( 'در دسترس نیست', 'sdb' );
			}
			?>
			<?php if ( $slot['free'] ) : ?>
				<a class="<?php echo esc_attr( $cls ); ?>" href="<?php echo esc_url( $url ); ?>">
					<span class="sdb-slot-time" dir="ltr"><?php echo esc_html( SDB_U::fa_time( $slot['time'] ) ); ?></span>
				</a>
			<?php else : ?>
				<span class="<?php echo esc_attr( $cls ); ?>" title="<?php echo esc_attr( $reason ); ?>">
					<span class="sdb-slot-time" dir="ltr"><?php echo esc_html( SDB_U::fa_time( $slot['time'] ) ); ?></span>
					<span class="sdb-slot-reason"><?php echo esc_html( $reason ); ?></span>
				</span>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<p class="sdb-slots-legend">
		<span><i class="sdb-dot sdb-dot-free"></i> <?php esc_html_e( 'خالی', 'sdb' ); ?></span>
		<span><i class="sdb-dot sdb-dot-taken"></i> <?php esc_html_e( 'پر شده', 'sdb' ); ?></span>
		<span><i class="sdb-dot sdb-dot-blocked"></i> <?php esc_html_e( 'اطلاعیه (غیرفعال)', 'sdb' ); ?></span>
	</p>
<?php endif; ?>
