<?php
/**
 * Uninstall Simple Math CAPTCHA.
 *
 * Removes all plugin data from the database when the plugin is deleted.
 *
 * @package SimpleMathCaptcha
 */

// Exit if accessed directly or not in uninstall context.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete plugin options.
 *
 * Removes all settings and data associated with Simple Math CAPTCHA.
 */
function smc_uninstall_plugin() {
	// Check if this is a multisite installation.
	if ( is_multisite() ) {
		smc_uninstall_multisite();
	} else {
		smc_uninstall_single_site();
	}
}

/**
 * Uninstall for single site.
 */
function smc_uninstall_single_site() {
	// Delete plugin options.
	delete_option( 'simple_math_captcha_settings' );

	// Clear any transients.
	delete_transient( 'smc_captcha_data' );

	// Clear any scheduled events (if any were created).
	wp_clear_scheduled_hook( 'smc_cleanup_sessions' );
}

/**
 * Uninstall for multisite.
 */
function smc_uninstall_multisite() {
	global $wpdb;

	// Get all blog IDs.
	$blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );

	foreach ( $blog_ids as $blog_id ) {
		switch_to_blog( $blog_id );
		smc_uninstall_single_site();
		restore_current_blog();
	}

	// Delete network-wide options if any.
	delete_site_option( 'simple_math_captcha_settings' );
}

// Run uninstall.
smc_uninstall_plugin();
