<?php
/**
 * Removes the rename log, settings and user data stored by SmartUsername.
 *
 * @package SmartUsername
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	$smartusername_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $smartusername_site_ids as $smartusername_site_id ) {
		switch_to_blog( $smartusername_site_id );
		delete_option( 'smartusername_rename_log' );
		delete_option( 'smartusername_settings' );
		delete_option( 'smartusername_traps' );
		delete_option( 'smartusername_trap_stats' );
		restore_current_blog();
	}
} else {
	delete_option( 'smartusername_rename_log' );
	delete_option( 'smartusername_settings' );
	delete_option( 'smartusername_traps' );
	delete_option( 'smartusername_trap_stats' );
}

// Users are network wide, so this runs once.
delete_metadata( 'user', 0, '_smartusername_old_slug', '', true );
delete_metadata( 'user', 0, 'smartusername_last_self_rename', '', true );
delete_metadata( 'user', 0, 'smartusername_dismissed_risky', '', true );
delete_metadata( 'user', 0, 'smartusername_hide_pro_card', '', true );
delete_metadata( 'user', 0, 'smartusername_hide_review', '', true );
