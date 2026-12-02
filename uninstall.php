<?php
/**
 * Remove settings and cached data on uninstall. Blocks already saved in content are left as-is.
 *
 * @package Tlloancy_Review_QR
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Clean the current site.
 */
function srqr_uninstall_site() {
	global $wpdb;
	foreach ( array( 'srqr_google_api_key', 'srqr_default_heading', 'srqr_default_size', 'srqr_new_tab', 'srqr_saved' ) as $option ) {
		delete_option( $option );
	}
	// Cached SVGs, search results and throttles (transients and their timeouts).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_srqr_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_srqr_' ) . '%',
			$wpdb->esc_like( '_site_transient_srqr_' ) . '%',
			$wpdb->esc_like( '_site_transient_timeout_srqr_' ) . '%'
		)
	);
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $srqr_blog_id ) {
		switch_to_blog( (int) $srqr_blog_id );
		srqr_uninstall_site();
		restore_current_blog();
	}
} else {
	srqr_uninstall_site();
}
