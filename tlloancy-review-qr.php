<?php
/**
 * Plugin Name: tlloancy Review QR
 * Description: Search a Google listing or paste any review link, then drop an editable heading and a QR code on the page.
 * Version: 1.0.0
 * Author: tlloancy
 * Text Domain: tlloancy-review-qr
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Tlloancy_Review_QR
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SRQR_VERSION', '1.0.0' );
define( 'SRQR_FILE', __FILE__ );
define( 'SRQR_DIR', plugin_dir_path( __FILE__ ) );
define( 'SRQR_URL', plugin_dir_url( __FILE__ ) );

require_once SRQR_DIR . 'includes/class-qr.php';
require_once SRQR_DIR . 'includes/class-places.php';
require_once SRQR_DIR . 'includes/class-settings.php';
require_once SRQR_DIR . 'includes/class-render.php';
require_once SRQR_DIR . 'includes/class-library.php';
require_once SRQR_DIR . 'includes/class-rest.php';
require_once SRQR_DIR . 'includes/class-block.php';

/**
 * Settings shortcut on the plugins list.
 *
 * @param string[] $links Links.
 * @return string[]
 */
function srqr_plugin_links( $links ) {
	$url     = admin_url( 'options-general.php?page=tlloancy-review-qr' );
	$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'tlloancy-review-qr' ) . '</a>';
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( SRQR_FILE ), 'srqr_plugin_links' );

SRQR_Settings::init();
SRQR_REST::init();
SRQR_Block::init();
