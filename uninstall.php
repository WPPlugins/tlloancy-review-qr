<?php
/**
 * Remove settings on uninstall. Blocks already saved in content are left as-is.
 *
 * @package Tlloancy_Review_QR
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'srqr_google_api_key' );
delete_option( 'srqr_default_heading' );
delete_option( 'srqr_default_size' );
delete_option( 'srqr_new_tab' );
delete_option( 'srqr_saved' );
