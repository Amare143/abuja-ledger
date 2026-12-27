<?php
// Runs only when the plugin is deleted from the Plugins screen, not when it is deactivated.
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
foreach ( array( 'nominations', 'businesses', 'categories' ) as $ledger_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ledger_{$ledger_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}
delete_option( 'ledger_db_version' );
delete_option( 'ledger_cache_version' );
