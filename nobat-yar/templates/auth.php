<?php
/**
 * فرم ورود / ثبت‌نام بیمار.
 *
 * @var string $tab تب فعال: register|login.
 *
 * @package NY
 */

defined( 'ABSPATH' ) || exit;

// اگر در جریان رزرو هستیم، همان پارامترها را حفظ می‌کنیم.
$page_url = isset( $return_url ) ? $return_url : NY_U::flow_url();
?>
<div class="ny-auth" id="ny-auth">
	<p class="ny-auth-lead"><?php esc_html_e( 'برای ادامه‌ی رزرو، وارد حساب خود شوید یا ثبت‌نام کنید.', 'nobat-yar' ); ?></p>
	<div class="ny-auth-tabs">
		<a class="ny-auth-tab <?php echo 'register' === $tab ? 'is-active' : ''; ?>"
			href="<?php echo esc_url( add_query_arg( array( 'ny_tab' => 'register' ), $page_url ) ); ?>">
			<?php esc_html_e( 'ثبت‌نام', 'nobat-yar' ); ?>
		</a>
		<a class="ny-auth-tab <?php echo 'login' === $tab ? 'is-active' : ''; ?>"
			href="<?php echo esc_url( add_query_arg( array( 'ny_tab' => 'login' ), $page_url ) ); ?>">
			<?php esc_html_e( 'ورود', 'nobat-yar' ); ?>
		</a>
	</div>

	<?php if ( 'login' === $tab ) : ?>
		<form class="ny-form ny-form-narrow" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ny_login">
			<?php wp_nonce_field( 'ny_login' ); ?>
			<input type="hidden" name="ny_page_url" value="<?php echo esc_attr( $page_url ); ?>">
			<div class="ny-field">
				<label for="ny_login_user"><?php esc_html_e( 'نام کاربری یا ایمیل', 'nobat-yar' ); ?></label>
				<input type="text" id="ny_login_user" name="username" required autocomplete="username">
			</div>
			<div class="ny-field">
				<label for="ny_login_pass"><?php esc_html_e( 'رمز عبور', 'nobat-yar' ); ?></label>
				<input type="password" id="ny_login_pass" name="password" required autocomplete="current-password">
			</div>
			<button type="submit" class="ny-btn ny-btn-primary ny-btn-lg"><?php esc_html_e( 'ورود', 'nobat-yar' ); ?></button>
		</form>
	<?php else : ?>
		<form class="ny-form ny-form-narrow" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ny_register">
			<?php wp_nonce_field( 'ny_register' ); ?>
			<input type="hidden" name="ny_page_url" value="<?php echo esc_attr( $page_url ); ?>">
			<div class="ny-field">
				<label for="ny_reg_first"><?php esc_html_e( 'نام', 'nobat-yar' ); ?></label>
				<input type="text" id="ny_reg_first" name="first_name" required>
			</div>
			<div class="ny-field">
				<label for="ny_reg_last"><?php esc_html_e( 'نام خانوادگی', 'nobat-yar' ); ?></label>
				<input type="text" id="ny_reg_last" name="last_name">
			</div>
			<div class="ny-field">
				<label for="ny_reg_user"><?php esc_html_e( 'نام کاربری', 'nobat-yar' ); ?></label>
				<input type="text" id="ny_reg_user" name="username" required dir="ltr" autocomplete="username">
			</div>
			<div class="ny-field">
				<label for="ny_reg_email"><?php esc_html_e( 'ایمیل', 'nobat-yar' ); ?></label>
				<input type="email" id="ny_reg_email" name="email" required dir="ltr" autocomplete="email">
			</div>
			<div class="ny-field">
				<label for="ny_reg_phone"><?php esc_html_e( 'شماره تماس', 'nobat-yar' ); ?></label>
				<input type="tel" id="ny_reg_phone" name="phone" placeholder="09121234567">
			</div>
			<div class="ny-field">
				<label for="ny_reg_pass"><?php esc_html_e( 'رمز عبور (حداقل ۶ کاراکتر)', 'nobat-yar' ); ?></label>
				<input type="password" id="ny_reg_pass" name="password" required minlength="6" dir="ltr" autocomplete="new-password">
			</div>
			<div class="ny-field">
				<label for="ny_reg_pass2"><?php esc_html_e( 'تکرار رمز عبور', 'nobat-yar' ); ?></label>
				<input type="password" id="ny_reg_pass2" name="password2" required dir="ltr" autocomplete="new-password">
			</div>
			<button type="submit" class="ny-btn ny-btn-primary ny-btn-lg"><?php esc_html_e( 'ثبت‌نام', 'nobat-yar' ); ?></button>
		</form>
	<?php endif; ?>
</div>
