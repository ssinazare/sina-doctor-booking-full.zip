<?php
/**
 * پنل بیمار: نوبت‌های من.
 *
 * @var array $appointments نوبت‌های کاربر.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

$settings = SDB_U::settings();
$page_url = SDB_U::flow_url();
?>
<div class="sdb-wrap" dir="rtl">
	<div class="sdb-my-head">
		<h2 class="sdb-title"><?php esc_html_e( 'نوبت‌های من', 'sdb' ); ?></h2>
		<a class="sdb-btn sdb-btn-primary" href="<?php echo esc_url( sdb_page_url( 'sdb_booking' ) ); ?>">
			+ <?php esc_html_e( 'رزرو نوبت جدید', 'sdb' ); ?>
		</a>
	</div>

	<?php if ( empty( $appointments ) ) : ?>
		<p class="sdb-empty"><?php esc_html_e( 'هنوز نوبتی ثبت نکرده‌اید.', 'sdb' ); ?></p>
	<?php else : ?>
		<div class="sdb-table-wrap">
			<table class="sdb-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'پزشک', 'sdb' ); ?></th>
						<th><?php esc_html_e( 'تاریخ', 'sdb' ); ?></th>
						<th><?php esc_html_e( 'ساعت', 'sdb' ); ?></th>
						<th><?php esc_html_e( 'کد رهگیری', 'sdb' ); ?></th>
						<th><?php esc_html_e( 'پیش‌پرداخت', 'sdb' ); ?></th>
						<th><?php esc_html_e( 'وضعیت', 'sdb' ); ?></th>
						<th><?php esc_html_e( 'عملیات', 'sdb' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $appointments as $apt ) : ?>
						<tr class="sdb-row-<?php echo esc_attr( $apt->status ); ?>">
							<td><?php echo esc_html( get_the_title( (int) $apt->doctor_id ) ); ?></td>
							<td><?php echo esc_html( SDB_U::fa_date( $apt->appointment_date, true ) ); ?></td>
							<td dir="ltr"><?php echo esc_html( SDB_U::fa_time( $apt->appointment_time ) ); ?></td>
							<td><code dir="ltr"><?php echo esc_html( $apt->tracking_code ); ?></code></td>
							<td>
								<?php
								if ( $apt->paid ) {
									esc_html_e( 'پرداخت شده', 'sdb' );
								} elseif ( (int) $apt->deposit_amount > 0 ) {
									echo esc_html( SDB_U::fa_price( $apt->deposit_amount ) ) . ' ' . esc_html( $settings['currency'] );
								} else {
									echo '—';
								}
								?>
							</td>
							<td><span class="sdb-status sdb-status-<?php echo esc_attr( $apt->status ); ?>"><?php echo esc_html( SDB_U::status_label( $apt->status ) ); ?></span></td>
							<td class="sdb-actions">
								<a class="sdb-btn sdb-btn-sm" href="<?php echo esc_url( sdb_print_url( 'appointment', (int) $apt->id ) ); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e( 'چاپ کارت نوبت', 'sdb' ); ?>">
									🖨 <?php esc_html_e( 'چاپ', 'sdb' ); ?>
								</a>
								<?php if ( 'completed' === $apt->status && (int) $apt->total_amount > 0 ) : ?>
									<a class="sdb-btn sdb-btn-sm" href="<?php echo esc_url( sdb_print_url( 'receipt', (int) $apt->id ) ); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e( 'چاپ فاکتور', 'sdb' ); ?>">
										<?php esc_html_e( 'فاکتور', 'sdb' ); ?>
									</a>
								<?php endif; ?>
								<?php if ( SDB_Appointment::patient_can_cancel( $apt ) ) : ?>
									<form class="sdb-inline-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
										<input type="hidden" name="action" value="sdb_cancel">
										<input type="hidden" name="apt_id" value="<?php echo (int) $apt->id; ?>">
										<input type="hidden" name="sdb_page_url" value="<?php echo esc_attr( $page_url ); ?>">
										<?php wp_nonce_field( 'sdb_cancel' ); ?>
										<button type="submit" class="sdb-btn sdb-btn-sm sdb-btn-danger" onclick="return confirm('<?php echo esc_js( __( 'نوبت لغو شود؟', 'sdb' ) ); ?>');">
											<?php esc_html_e( 'لغو', 'sdb' ); ?>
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
