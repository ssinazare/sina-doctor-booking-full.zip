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
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

$mine_id = is_user_logged_in() ? get_current_user_id() : 0;
?>
<div class="sdb-wrap" dir="rtl">
	<h2 class="sdb-title"><?php esc_html_e( 'پیگیری نوبت', 'sdb' ); ?></h2>
	<p class="sdb-subtitle"><?php esc_html_e( 'کد رهگیری یا شماره‌ی تماس خود را وارد کنید.', 'sdb' ); ?></p>

	<form class="sdb-form sdb-form-track" method="post">
		<?php wp_nonce_field( 'sdb_track' ); ?>
		<input type="hidden" name="sdb_track_action" value="search">
		<div class="sdb-field">
			<label for="sdb_track_code"><?php esc_html_e( 'کد رهگیری', 'sdb' ); ?></label>
			<input type="text" id="sdb_track_code" name="sdb_track_code" dir="ltr" value="<?php echo esc_attr( $code ); ?>" placeholder="1234567890">
		</div>
		<div class="sdb-field">
			<label for="sdb_track_phone"><?php esc_html_e( 'یا شماره تماس', 'sdb' ); ?></label>
			<input type="tel" id="sdb_track_phone" name="sdb_track_phone" value="<?php echo esc_attr( $phone ); ?>" placeholder="09121234567">
		</div>
		<button type="submit" class="sdb-btn sdb-btn-primary"><?php esc_html_e( 'جست‌وجو', 'sdb' ); ?></button>
	</form>

	<?php if ( $found && $appointments ) : ?>
		<div class="sdb-track-results">
			<?php foreach ( $appointments as $apt ) :
				$is_mine = $mine_id > 0 && (int) $apt->patient_id === (int) $mine_id;
				$show    = $can_view_all || $is_mine;
				?>
				<div class="sdb-track-card">
					<div class="sdb-track-row">
						<span><?php esc_html_e( 'پزشک:', 'sdb' ); ?> <strong><?php echo esc_html( get_the_title( (int) $apt->doctor_id ) ); ?></strong></span>
						<span class="sdb-status sdb-status-<?php echo esc_attr( $apt->status ); ?>"><?php echo esc_html( SDB_U::status_label( $apt->status ) ); ?></span>
					</div>
					<div class="sdb-track-row">
						<span><?php echo esc_html( SDB_U::fa_date( $apt->appointment_date, true ) ); ?></span>
						<span dir="ltr"><?php echo esc_html( SDB_U::fa_time( $apt->appointment_time ) ); ?></span>
					</div>
					<?php if ( $show ) : ?>
						<div class="sdb-track-row">
							<span><?php esc_html_e( 'کد رهگیری:', 'sdb' ); ?> <code dir="ltr"><?php echo esc_html( $apt->tracking_code ); ?></code></span>
							<?php if ( $can_view_all ) : ?>
								<a class="sdb-link" href="<?php echo esc_url( sdb_print_url( 'appointment', (int) $apt->id ) ); ?>" target="_blank" rel="noopener">
									<?php esc_html_e( 'چاپ', 'sdb' ); ?>
								</a>
							<?php endif; ?>
						</div>
					<?php else : ?>
						<div class="sdb-track-row sdb-track-private">
							<?php esc_html_e( 'جزئیات بیشتر را با کد رهگیری از بخش «نوبت‌های من» مشاهده کنید.', 'sdb' ); ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	<?php elseif ( $code !== '' || $phone !== '' ) : ?>
		<p class="sdb-empty"><?php esc_html_e( 'نوبتی با این اطلاعات یافت نشد. اطمینان حاصل کنید کد یا شماره درست وارد شده است.', 'sdb' ); ?></p>
	<?php endif; ?>
</div>
