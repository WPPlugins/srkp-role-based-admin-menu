<?php

/**
 * Fired when the plugin is uninstalled.
 *
 * @link       https://github.com/keshavsharma262001-ops
 * @since      1.0.0
 *
 * @package    Srkp_Role_Based_Admin_Menu
 */

// If uninstall not called from WordPress, then exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete plugin options from the database.
delete_option( 'srkp_rbam_rules' );
delete_option( 'srkp_rbam_settings' );
delete_option( 'srkp_rbam_full_menu_cache' );
delete_option( 'srkp_rbam_geoip_last_update' );
delete_site_option( 'srkp_rbam_rules' );
delete_site_option( 'srkp_rbam_settings' );
delete_site_option( 'srkp_rbam_full_menu_cache' );

// Clear scheduled crons.
wp_clear_scheduled_hook( 'srkp_rbam_geoip_update_cron' );
wp_clear_scheduled_hook( 'srkp_rbam_ip_maintenance_cron' );

// Remove IP Security custom database tables and options.
global $wpdb;
$srkp_tables = array(
	$wpdb->prefix . 'srkp_rbam_ip_rules',
	$wpdb->prefix . 'srkp_rbam_geo_rules',
	$wpdb->prefix . 'srkp_rbam_ip_logs',
	$wpdb->prefix . 'srkp_rbam_geoip_cache',
);
foreach ( $srkp_tables as $srkp_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS `{$srkp_table}`" );
}
delete_option( 'srkp_rbam_ip_db_version' );
delete_option( 'srkp_rbam_ip_security_settings' );
delete_transient( 'srkp_rbam_ip_sec_stats' );

if ( is_multisite() ) {
	$srkp_site_ids = get_sites( array( 'fields' => 'ids' ) );
	foreach ( $srkp_site_ids as $srkp_site_id ) {
		switch_to_blog( (int) $srkp_site_id );
		foreach ( array( 'srkp_rbam_ip_rules', 'srkp_rbam_geo_rules', 'srkp_rbam_ip_logs', 'srkp_rbam_geoip_cache' ) as $srkp_suffix ) {
			$srkp_site_table = $wpdb->prefix . $srkp_suffix;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "DROP TABLE IF EXISTS `{$srkp_site_table}`" );
		}
		delete_option( 'srkp_rbam_ip_db_version' );
		delete_option( 'srkp_rbam_ip_security_settings' );
		delete_option( 'srkp_rbam_geoip_last_update' );
		restore_current_blog();
	}
}
