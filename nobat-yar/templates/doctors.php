<?php
/**
 * مرحله‌ی اول: انتخاب پزشک.
 *
 * @var WP_Post[] $doctors لیست پزشکان.
 * @var array     $settings تنظیمات.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;
?>
<h2 class="ny-title"><?php esc_html_e( 'انتخاب پزشک', 'nobat-yar' ); ?></h2>
<p class="ny-subtitle"><?php esc_html_e( 'پزشک مورد نظر خود را برای رزرو نوبت انتخاب کنید.', 'nobat-yar' ); ?></p>

<?php NY_Shortcodes::template( 'announcements', array( 'list' => NY_U::announcements_for( 0 ), 'compact' => true ) ); ?>

<?php if ( empty( $doctors ) ) : ?>
	<p class="ny-empty"><?php esc_html_e( 'پزشکی ثبت نشده است. از پنل مدیریت پزشکان را اضافه کنید.', 'nobat-yar' ); ?></p>
<?php else : ?>
	<div class="ny-doctors-grid">
		<?php foreach ( $doctors as $doctor ) :
			$photo  = get_the_post_thumbnail( $doctor, 'medium' );
			$price  = NY_Doctor::price( $doctor->ID );
			$spec   = NY_Doctor::specialty( $doctor->ID );
			$days   = NY_Doctor::working_days( $doctor->ID );
			$week   = array();
			$names  = NY_U::weekday_list();
			foreach ( $names as $num => $label ) {
				if ( in_array( (int) $num, $days, true ) ) {
					$week[] = $label;
				}
			}
			?>
			<a class="ny-doctor-card" href="<?php echo esc_url( NY_U::flow_url( array( 'ny_doctor' => (int) $doctor->ID ) ) ); ?>">
				<div class="ny-doctor-photo">
					<?php if ( $photo ) : ?>
						<?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php else : ?>
						<span class="ny-doctor-avatar" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="52" height="52" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><line x1="12" y1="11" x2="12" y2="15"/><line x1="10" y1="13" x2="14" y2="13"/></svg>
						</span>
					<?php endif; ?>
				</div>
				<h3 class="ny-doctor-name"><?php echo esc_html( get_the_title( $doctor ) ); ?></h3>
				<?php if ( $spec !== '' ) : ?>
					<div class="ny-doctor-spec"><?php echo esc_html( $spec ); ?></div>
				<?php endif; ?>
				<div class="ny-doctor-days">
					<?php
					printf(
						/* translators: %s: روزهای هفته */
						esc_html__( 'نوبت‌دهی: %s', 'nobat-yar' ),
						esc_html( $week ? implode( '، ', $week ) : __( 'به‌زودی', 'nobat-yar' ) )
					);
					?>
				</div>
				<?php if ( $price > 0 ) : ?>
					<div class="ny-doctor-price">
						<?php
						printf(
							/* translators: 1: مبلغ 2: واحد پول */
							esc_html__( 'ویزیت: %1$s %2$s', 'nobat-yar' ),
							esc_html( NY_U::fa_price( $price ) ),
							esc_html( $settings['currency'] )
						);
						?>
					</div>
				<?php endif; ?>
				<span class="ny-doctor-cta"><?php esc_html_e( 'رزرو نوبت', 'nobat-yar' ); ?> ←</span>
			</a>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
