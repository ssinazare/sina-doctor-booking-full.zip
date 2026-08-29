<?php
/**
 * حذف کامل افزونه هنگام uninstall.
 *
 * @package SDB
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// جدول نوبت‌ها.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sdb_appointments" ); // phpcs:ignore WordPress.DB

// صفحه‌های ساخته‌شده (پیش از حذف option).
$pages = (array) get_option( 'sdb_pages', array() );
foreach ( $pages as $post_id ) {
	wp_delete_post( (int) $post_id, true );
}

// گزینه‌ها.
delete_option( 'sdb_settings' );
delete_option( 'sdb_announcements' );
delete_option( 'sdb_pages' );
delete_option( 'sdb_db_version' );

// نقش‌ها.
remove_role( 'sdb_receptionist' );
remove_role( 'sdb_patient' );

// قابلیت از مدیر.
$admin = get_role( 'administrator' );
if ( $admin ) {
	$admin->remove_cap( 'sdb_manage_all' );
}
