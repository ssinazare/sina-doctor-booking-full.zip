<?php
/**
 * پنل بیمار: نوبت‌های من.
 *
 * @var array $appointments نوبت‌های کاربر.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

$settings = NY_U::settings();
$page_url = NY_U::flow_url();
?>
<div class="ny-wrap" dir="rtl">
	<div class="ny-my-head">
		<h2 class="ny-title"><?php esc_html_e( 'نوبت‌های من', 'nobat-yar' ); ?></h2>
		<a class="ny-btn ny-btn-primary" href="<?php echo esc_url( ny_page_url( 'ny_booking' ) ); ?>">
			+ <?php esc_html_e( 'رزرو نوبت جدید', 'nobat-yar' ); ?>
		</a>
	</div>

	<?php if ( empty( $appointments ) ) : ?>
		<p class="ny-empty"><?php esc_html_e( 'هنوز نوبتی ثبت نکرده‌اید.', 'nobat-yar' ); ?></p>
	<?php else : ?>
		<div class="ny-table-wrap">
			<table class="ny-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'پزشک', 'nobat-yar' ); ?></th>
						<th><?php esc_html_e( 'تاریخ', 'nobat-yar' ); ?></th>
						<th><?php esc_html_e( 'ساعت', 'nobat-yar' ); ?></th>
						<th><?php esc_html_e( 'کد رهگیری', 'nobat-yar' ); ?></th>
						<th><?php esc_html_e( 'پیش‌پرداخت', 'nobat-yar' ); ?></th>
						<th><?php esc_html_e( 'وضعیت', 'nobat-yar' ); ?></th>
						<th><?php esc_html_e( 'عملیات', 'nobat-yar' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $appointments as $apt ) : ?>
						<tr class="ny-row-<?php echo esc_attr( $apt->status ); ?>">
							<td><?php echo esc_html( get_the_title( (int) $apt->doctor_id ) ); ?></td>
							<td><?php echo esc_html( NY_U::fa_date( $apt->appointment_date, true ) ); ?></td>
							<td dir="ltr"><?php echo esc_html( NY_U::fa_time( $apt->appointment_time ) ); ?></td>
							<td><code dir="ltr"><?php echo esc_html( $apt->tracking_code ); ?></code></td>
							<td>
								<?php
								if ( $apt->paid ) {
									esc_html_e( 'پرداخت شده', 'nobat-yar' );
								} elseif ( (int) $apt->deposit_amount > 0 ) {
									echo esc_html( NY_U::fa_price( $apt->deposit_amount ) ) . ' ' . esc_html( $settings['currency'] );
								} else {
									echo '—';
								}
								?>
							</td>
							<td><span class="ny-status ny-status-<?php echo esc_attr( $apt->status ); ?>"><?php echo esc_html( NY_U::status_label( $apt->status ) ); ?></span></td>
							<td class="ny-actions">
								<a class="ny-btn ny-btn-sm" href="<?php echo esc_url( ny_print_url( 'appointment', (int) $apt->id ) ); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e( 'چاپ کارت نوبت', 'nobat-yar' ); ?>">
									🖨 <?php esc_html_e( 'چاپ', 'nobat-yar' ); ?>
								</a>
								<?php if ( 'completed' === $apt->status && (int) $apt->total_amount > 0 ) : ?>
									<a class="ny-btn ny-btn-sm" href="<?php echo esc_url( ny_print_url( 'receipt', (int) $apt->id ) ); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e( 'چاپ فاکتور', 'nobat-yar' ); ?>">
										<?php esc_html_e( 'فاکتور', 'nobat-yar' ); ?>
									</a>
								<?php endif; ?>
								<?php if ( NY_Appointment::patient_can_cancel( $apt ) ) : ?>
									<form class="ny-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="ny_cancel">
										<input type="hidden" name="apt_id" value="<?php echo (int) $apt->id; ?>">
										<input type="hidden" name="ny_page_url" value="<?php echo esc_attr( $page_url ); ?>">
										<?php wp_nonce_field( 'ny_cancel' ); ?>
										<button type="submit" class="ny-btn ny-btn-sm ny-btn-danger" onclick="return confirm('<?php echo esc_js( __( 'نوبت لغو شود؟', 'nobat-yar' ) ); ?>');">
											<?php esc_html_e( 'لغو', 'nobat-yar' ); ?>
										</button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
