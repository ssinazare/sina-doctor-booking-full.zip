<?php
/**
 * فرم ورود / ثبت‌نام بیمار.
 *
 * @var string $tab تب فعال: register|login.
 *
 * @package SDB
 */

defined( 'ABSPATH' ) || exit;

// اگر در جریان رزرو هستیم، همان پارامترها را حفظ می‌کنیم.
$page_url = isset( $return_url ) ? $return_url : SDB_U::flow_url();
?>
<div class="sdb-auth" id="sdb-auth">
	<p class="sdb-auth-lead"><?php esc_html_e( 'برای ادامه‌ی رزرو، وارد حساب خود شوید یا ثبت‌نام کنید.', 'sdb' ); ?></p>
	<div class="sdb-auth-tabs">
		<a class="sdb-auth-tab <?php echo 'register' === $tab ? 'is-active' : ''; ?>"
			href="<?php echo esc_url( add_query_arg( array( 'sdb_tab' => 'register' ), $page_url ) ); ?>">
			<?php esc_html_e( 'ثبت‌نام', 'sdb' ); ?>
		</a>
		<a class="sdb-auth-tab <?php echo 'login' === $tab ? 'is-active' : ''; ?>"
			href="<?php echo esc_url( add_query_arg( array( 'sdb_tab' => 'login' ), $page_url ) ); ?>">
			<?php esc_html_e( 'ورود', 'sdb' ); ?>
		</a>
	</div>

	<?php if ( 'login' === $tab ) : ?>
		<form class="sdb-form sdb-form-narrow" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sdb_login">
			<?php wp_nonce_field( 'sdb_login' ); ?>
			<input type="hidden" name="sdb_page_url" value="<?php echo esc_attr( $page_url ); ?>">
			<div class="sdb-field">
				<label for="sdb_login_user"><?php esc_html_e( 'نام کاربری یا ایمیل', 'sdb' ); ?></label>
				<input type="text" id="sdb_login_user" name="username" required autocomplete="username">
			</div>
			<div class="sdb-field">
				<label for="sdb_login_pass"><?php esc_html_e( 'رمز عبور', 'sdb' ); ?></label>
				<input type="password" id="sdb_login_pass" name="password" required autocomplete="current-password">
			</div>
			<button type="submit" class="sdb-btn sdb-btn-primary sdb-btn-lg"><?php esc_html_e( 'ورود', 'sdb' ); ?></button>
		</form>
	<?php else : ?>
		<form class="sdb-form sdb-form-narrow" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="sdb_register">
			<?php wp_nonce_field( 'sdb_register' ); ?>
			<input type="hidden" name="sdb_page_url" value="<?php echo esc_attr( $page_url ); ?>">
			<div class="sdb-field">
				<label for="sdb_reg_first"><?php esc_html_e( 'نام', 'sdb' ); ?></label>
				<input type="text" id="sdb_reg_first" name="first_name" required>
			</div>
			<div class="sdb-field">
				<label for="sdb_reg_last"><?php esc_html_e( 'نام خانوادگی', 'sdb' ); ?></label>
				<input type="text" id="sdb_reg_last" name="last_name">
			</div>
			<div class="sdb-field">
				<label for="sdb_reg_user"><?php esc_html_e( 'نام کاربری', 'sdb' ); ?></label>
				<input type="text" id="sdb_reg_user" name="username" required dir="ltr" autocomplete="username">
			</div>
			<div class="sdb-field">
				<label for="sdb_reg_email"><?php esc_html_e( 'ایمیل', 'sdb' ); ?></label>
				<input type="email" id="sdb_reg_email" name="email" required dir="ltr" autocomplete="email">
			</div>
			<div class="sdb-field">
				<label for="sdb_reg_phone"><?php esc_html_e( 'شماره تماس', 'sdb' ); ?></label>
				<input type="tel" id="sdb_reg_phone" name="phone" placeholder="09121234567">
			</div>
			<div class="sdb-field">
				<label for="sdb_reg_pass"><?php esc_html_e( 'رمز عبور (حداقل ۶ کاراکتر)', 'sdb' ); ?></label>
				<input type="password" id="sdb_reg_pass" name="password" required minlength="6" dir="ltr" autocomplete="new-password">
			</div>
			<div class="sdb-field">
				<label for="sdb_reg_pass2"><?php esc_html_e( 'تکرار رمز عبور', 'sdb' ); ?></label>
				<input type="password" id="sdb_reg_pass2" name="password2" required dir="ltr" autocomplete="new-password">
			</div>
			<button type="submit" class="sdb-btn sdb-btn-primary sdb-btn-lg"><?php esc_html_e( 'ثبت‌نام', 'sdb' ); ?></button>
		</form>
	<?php endif; ?>
</div>
