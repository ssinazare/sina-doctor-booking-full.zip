<?php
/**
 * پیگیری نوبت با کد رهگیری یا تلفن.
 *
 * @var array  $appointments نوبت‌های یافت‌شده.
 * @var bool   $found        آیا چیزی پیدا شد.
 * @var string $code         کد واردشده.
 * @var string $phone        تلفن واردشده.
 * @var bool   $can_view_all کاربر منشی/مدیر.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

$mine_id = is_user_logged_in() ? get_current_user_id() : 0;
?>
<div class="ny-wrap" dir="rtl">
	<h2 class="ny-title"><?php esc_html_e( 'پیگیری نوبت', 'nobat-yar' ); ?></h2>
	<p class="ny-subtitle"><?php esc_html_e( 'کد رهگیری یا شماره‌ی تماس خود را وارد کنید.', 'nobat-yar' ); ?></p>

	<form class="ny-form ny-form-track" method="post">
		<?php wp_nonce_field( 'ny_track' ); ?>
		<input type="hidden" name="ny_track_action" value="search">
		<div class="ny-field">
			<label for="ny_track_code"><?php esc_html_e( 'کد رهگیری', 'nobat-yar' ); ?></label>
			<input type="text" id="ny_track_code" name="ny_track_code" dir="ltr" value="<?php echo esc_attr( $code ); ?>" placeholder="1234567890">
		</div>
		<div class="ny-field">
			<label for="ny_track_phone"><?php esc_html_e( 'یا شماره تماس', 'nobat-yar' ); ?></label>
			<input type="tel" id="ny_track_phone" name="ny_track_phone" value="<?php echo esc_attr( $phone ); ?>" placeholder="09121234567">
		</div>
		<button type="submit" class="ny-btn ny-btn-primary"><?php esc_html_e( 'جست‌وجو', 'nobat-yar' ); ?></button>
	</form>

	<?php if ( $found && $appointments ) : ?>
		<div class="ny-track-results">
			<?php foreach ( $appointments as $apt ) :
				$is_mine = $mine_id > 0 && (int) $apt->patient_id === (int) $mine_id;
				$show    = $can_view_all || $is_mine;
				?>
				<div class="ny-track-card">
					<div class="ny-track-row">
						<span><?php esc_html_e( 'پزشک:', 'nobat-yar' ); ?> <strong><?php echo esc_html( get_the_title( (int) $apt->doctor_id ) ); ?></strong></span>
						<span class="ny-status ny-status-<?php echo esc_attr( $apt->status ); ?>"><?php echo esc_html( NY_U::status_label( $apt->status ) ); ?></span>
					</div>
					<div class="ny-track-row">
						<span><?php echo esc_html( NY_U::fa_date( $apt->appointment_date, true ) ); ?></span>
						<span dir="ltr"><?php echo esc_html( NY_U::fa_time( $apt->appointment_time ) ); ?></span>
					</div>
					<?php if ( $show ) : ?>
						<div class="ny-track-row">
							<span><?php esc_html_e( 'کد رهگیری:', 'nobat-yar' ); ?> <code dir="ltr"><?php echo esc_html( $apt->tracking_code ); ?></code></span>
							<?php if ( $can_view_all ) : ?>
								<a class="ny-link" href="<?php echo esc_url( ny_print_url( 'appointment', (int) $apt->id ) ); ?>" target="_blank" rel="noopener">
									<?php esc_html_e( 'چاپ', 'nobat-yar' ); ?>
								</a>
							<?php endif; ?>
						</div>
					<?php else : ?>
						<div class="ny-track-row ny-track-private">
							<?php esc_html_e( 'جزئیات بیشتر را با کد رهگیری از بخش «نوبت‌های من» مشاهده کنید.', 'nobat-yar' ); ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php elseif ( $code !== '' || $phone !== '' ) : ?>
		<p class="ny-empty"><?php esc_html_e( 'نوبتی با این اطلاعات یافت نشد. اطمینان حاصل کنید کد یا شماره درست وارد شده است.', 'nobat-yar' ); ?></p>
	<?php endif; ?>
</div>
