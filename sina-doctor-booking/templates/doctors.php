<?php
/**
 * مرحله‌ی اول: انتخاب پزشک.
 *
 * @var WP_Post[] $doctors لیست پزشکان.
 * @var array     $settings تنظیمات.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;
?>
<h2 class="sdb-title"><?php esc_html_e( 'انتخاب پزشک', 'sdb' ); ?></h2>
<p class="sdb-subtitle"><?php esc_html_e( 'پزشک مورد نظر خود را برای رزرو نوبت انتخاب کنید.', 'sdb' ); ?></p>

<?php SDB_Shortcodes::template( 'announcements', array( 'list' => SDB_U::announcements_for( 0 ), 'compact' => true ) ); ?>

<?php if ( empty( $doctors ) ) : ?>
	<p class="sdb-empty"><?php esc_html_e( 'پزشکی ثبت نشده است. از پنل مدیریت پزشکان را اضافه کنید.', 'sdb' ); ?></p>
<?php else : ?>
	<div class="sdb-doctors-grid">
		<?php foreach ( $doctors as $doctor ) :
			$photo  = get_the_post_thumbnail( $doctor, 'medium' );
			$price  = SDB_Doctor::price( $doctor->ID );
			$spec   = SDB_Doctor::specialty( $doctor->ID );
			$days   = SDB_Doctor::working_days( $doctor->ID );
			$week   = array();
			$names  = SDB_U::weekday_list();
			foreach ( $names as $num => $label ) {
				if ( in_array( (int) $num, $days, true ) ) {
					$week[] = $label;
				}
			}
			?>
			<a class="sdb-doctor-card" href="<?php echo esc_url( SDB_U::flow_url( array( 'sdb_doctor' => (int) $doctor->ID ) ) ); ?>">
				<div class="sdb-doctor-photo">
					<?php if ( $photo ) : ?>
						<?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php else : ?>
						<span class="sdb-doctor-avatar" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="52" height="52" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><line x1="12" y1="11" x2="12" y2="15"/><line x1="10" y1="13" x2="14" y2="13"/></svg>
						</span>
					<?php endif; ?>
				</div>
				<h3 class="sdb-doctor-name"><?php echo esc_html( get_the_title( $doctor ) ); ?></h3>
				<?php if ( $spec !== '' ) : ?>
					<div class="sdb-doctor-spec"><?php echo esc_html( $spec ); ?></div>
				<?php endif; ?>
				<div class="sdb-doctor-days">
					<?php
					printf(
						/* translators: %s: روزهای هفته */
						esc_html__( 'نوبت‌دهی: %s', 'sdb' ),
						esc_html( $week ? implode( '، ', $week ) : __( 'به‌زودی', 'sdb' ) )
					);
					?>
				</div>
				<?php if ( $price > 0 ) : ?>
					<div class="sdb-doctor-price">
						<?php
						printf(
							/* translators: 1: مبلغ 2: واحد پول */
							esc_html__( 'ویزیت: %1$s %2$s', 'sdb' ),
							esc_html( SDB_U::fa_price( $price ) ),
							esc_html( $settings['currency'] )
						);
						?>
					</div>
				<?php endif; ?>
				<span class="sdb-doctor-cta"><?php esc_html_e( 'رزرو نوبت', 'sdb' ); ?> ←</span>
			</a>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
