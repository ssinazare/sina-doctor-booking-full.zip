<?php
/**
 * لیست اطلاعیه‌ها.
 *
 * @var array $list    اطلاعیه‌ها.
 * @var bool  $compact نمایش جمع‌وجور.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

$visible = array();
foreach ( (array) $list as $a ) {
	if ( empty( $a['text'] ) && empty( $a['title'] ) ) {
		continue;
	}
	$visible[] = $a;
}
if ( empty( $visible ) ) {
	return;
}
?>
<div class="sdb-announcements <?php echo $compact ? 'sdb-announcements-compact' : ''; ?>">
	<?php foreach ( $visible as $a ) : ?>
		<?php
		$who = '';
		if ( ! empty( $a['doctor_id'] ) ) {
			$who = get_the_title( (int) $a['doctor_id'] );
		}
		$when = array();
		if ( ! empty( $a['date'] ) ) {
			$when[] = SDB_U::fa_date( $a['date'], true );
		}
		if ( ! empty( $a['time'] ) ) {
			$when[] = SDB_U::fa_time( $a['time'] );
		}
		?>
		<div class="sdb-announce-item">
			<?php if ( ! empty( $a['title'] ) ) : ?>
				<strong><?php echo esc_html( $a['title'] ); ?></strong>
			<?php endif; ?>
			<?php if ( $who !== '' ) : ?>
				<span class="sdb-announce-doctor"><?php echo esc_html( $who ); ?></span>
			<?php endif; ?>
			<?php if ( $when ) : ?>
				<span class="sdb-announce-when"><?php echo esc_html( implode( ' - ', $when ) ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $a['text'] ) ) : ?>
				<span class="sdb-announce-text"><?php echo esc_html( $a['text'] ); ?></span>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>
<?php
