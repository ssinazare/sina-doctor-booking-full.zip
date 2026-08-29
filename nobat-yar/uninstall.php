<?php
/**
 * حذف کامل افزونه هنگام uninstall.
 *
 * @package NY
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// جدول نوبت‌ها.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ny_appointments" ); // phpcs:ignore WordPress.DB

// صفحه‌های ساخته‌شده (پیش از حذف option).
$pages = (array) get_option( 'ny_pages', array() );
foreach ( $pages as $post_id ) {
	wp_delete_post( (int) $post_id, true );
}

// گزینه‌ها.
delete_option( 'ny_settings' );
delete_option( 'ny_announcements' );
delete_option( 'ny_pages' );
delete_option( 'ny_db_version' );

// نقش‌ها.
remove_role( 'ny_receptionist' );
remove_role( 'ny_patient' );

// قابلیت از مدیر.
$admin = get_role( 'administrator' );
if ( $admin ) {
	$admin->remove_cap( 'ny_manage_all' );
}
