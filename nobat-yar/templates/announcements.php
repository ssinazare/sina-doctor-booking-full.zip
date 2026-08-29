<?php
/**
 * لیست اطلاعیه‌ها.
 *
 * @var array $list    اطلاعیه‌ها.
 * @var bool  $compact نمایش جمع‌وجور.
 *
 * @package NY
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
<div class="ny-announcements <?php echo $compact ? 'ny-announcements-compact' : ''; ?>">
	<?php foreach ( $visible as $a ) : ?>
		<?php
		$who = '';
		if ( ! empty( $a['doctor_id'] ) ) {
			$who = get_the_title( (int) $a['doctor_id'] );
		}
		$when = array();
		if ( ! empty( $a['date'] ) ) {
			$when[] = NY_U::fa_date( $a['date'], true );
		}
		if ( ! empty( $a['time'] ) ) {
			$when[] = NY_U::fa_time( $a['time'] );
		}
		?>
		<div class="ny-announce-item">
			<?php if ( ! empty( $a['title'] ) ) : ?>
				<strong><?php echo esc_html( $a['title'] ); ?></strong>
			<?php endif; ?>
			<?php if ( $who !== '' ) : ?>
				<span class="ny-announce-doctor"><?php echo esc_html( $who ); ?></span>
			<?php endif; ?>
			<?php if ( $when ) : ?>
				<span class="ny-announce-when"><?php echo esc_html( implode( ' - ', $when ) ); ?></span>
			<?php endif; ?>
			<?php if ( ! empty( $a['text'] ) ) : ?>
				<span class="ny-announce-text"><?php echo esc_html( $a['text'] ); ?></span>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>
<?php
