<?php

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wmds_settings' );
delete_option( 'wmds_last_run' );
delete_option( 'wmds_last_test' );
delete_option( 'wmds_watermark' );
delete_option( 'wmds_mapping_version' );
delete_option( 'wmds_log' );
delete_option( 'wmds_dashboard' );
delete_option( 'wmds_last_alert' );
delete_option( 'wmds_mail_failure' );
delete_option( 'wmds_facet_version' );
delete_option( 'wmds_challenge_key' );

wp_clear_scheduled_hook( 'wmds_import_event' );
wp_clear_scheduled_hook( 'wmds_import_followup' );
wp_clear_scheduled_hook( 'wmds_full_sync_event' );
wp_clear_scheduled_hook( 'wmds_alert_event' );
wp_clear_scheduled_hook( 'wmds_alert_weekly_event' );

delete_transient( 'wmds_import_lock' );
delete_transient( 'wmds_makes' );
delete_transient( 'wmds_merchant' );
delete_site_transient( 'wmds_release' );

delete_metadata( 'user', 0, 'wmds_dismissed', '', true );

global $wpdb;
foreach ( array(
	'_transient_wmds_refdata_',
	'_transient_timeout_wmds_refdata_',
	'_transient_wmds_notices_',
	'_transient_timeout_wmds_notices_',
	'_transient_wmds_facet_',
	'_transient_timeout_wmds_facet_',
	'_transient_wmds_lead_',
	'_transient_timeout_wmds_lead_',
	'_transient_wmds_pow_used_',
	'_transient_timeout_wmds_pow_used_',
) as $prefix ) {
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
			$wpdb->esc_like( $prefix ) . '%'
		)
	);
}
