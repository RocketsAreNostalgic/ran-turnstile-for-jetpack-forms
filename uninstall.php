<?php
/**
 * Remove this plugin's saved settings, including the Turnstile secret key.
 *
 * WordPress runs this once when the plugin is deleted, so a network needs every
 * site cleared here. Settings from the former RAN Octopus Forms plugin and keys
 * set in wp-config.php don't belong to this file and stay in place.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	$ran_turnstile_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $ran_turnstile_site_ids as $ran_turnstile_site_id ) {
		switch_to_blog( $ran_turnstile_site_id );
		delete_option( 'ran_turnstile_for_jetpack_forms_settings' );
		restore_current_blog();
	}
} else {
	delete_option( 'ran_turnstile_for_jetpack_forms_settings' );
}
