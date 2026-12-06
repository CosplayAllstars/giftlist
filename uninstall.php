<?php
/**
 * Uninstall handler.
 *
 * Data is retained by default. An administrator must explicitly enable
 * deletion in Settings > Family Gift Registry before uninstalling.
 *
 * @package FamilyGiftRegistry
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings = get_option( 'fgr_settings', array() );

if ( ! empty( $settings['delete_data_on_uninstall'] ) ) {
	global $wpdb;
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}family_gift_claims" );
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}family_gifts" );
	delete_option( 'fgr_db_version' );
	delete_option( 'fgr_settings' );
}
