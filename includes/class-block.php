<?php
/**
 * Gutenberg block + shortcode.
 *
 * @package Tlloancy_Review_QR
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SRQR_Block {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		wp_register_script(
			'srqr-editor',
			SRQR_URL . 'blocks/review-qr/edit.js',
			array(
				'wp-blocks',
				'wp-element',
				'wp-block-editor',
				'wp-components',
				'wp-i18n',
				'wp-api-fetch',
			),
			SRQR_VERSION,
			true
		);

		wp_register_style(
			'srqr-editor',
			SRQR_URL . 'blocks/review-qr/editor.css',
			array( 'wp-edit-blocks' ),
			SRQR_VERSION
		);

		wp_register_style(
			'srqr-style',
			SRQR_URL . 'blocks/review-qr/style.css',
			array(),
			SRQR_VERSION
		);

		wp_localize_script(
			'srqr-editor',
			'srqrBlock',
			array(
				'defaultHeading' => SRQR_Settings::heading(),
				'defaultSize'    => SRQR_Settings::size(),
				'defaultNewTab'  => SRQR_Settings::new_tab(),
				'settingsUrl'    => admin_url( 'options-general.php?page=tlloancy-review-qr' ),
				'i18n'           => array(
					'Let us know what you think of us!' => __( 'Let us know what you think of us!', 'tlloancy-review-qr' ),
					'Search with the magnifying glass' => __( 'Search with the magnifying glass', 'tlloancy-review-qr' ),
					'Type a business name or paste any review URL…' => __( 'Type a business name or paste any review URL…', 'tlloancy-review-qr' ),
					'Any review link' => __( 'Any review link', 'tlloancy-review-qr' ),
					'Search failed.' => __( 'Search failed.', 'tlloancy-review-qr' ),
					'Could not build the QR code.' => __( 'Could not build the QR code.', 'tlloancy-review-qr' ),
					'Review destination' => __( 'Review destination', 'tlloancy-review-qr' ),
					'Change destination' => __( 'Change destination', 'tlloancy-review-qr' ),
					'Use the search field in the block, or paste a URL below.' => __( 'Use the search field in the block, or paste a URL below.', 'tlloancy-review-qr' ),
					'Review URL' => __( 'Review URL', 'tlloancy-review-qr' ),
					'Google, Facebook, Trustpilot, TripAdvisor, a form on your site — any https link works.' => __( 'Google, Facebook, Trustpilot, TripAdvisor, a form on your site — any https link works.', 'tlloancy-review-qr' ),
					'Display' => __( 'Display', 'tlloancy-review-qr' ),
					'QR size' => __( 'QR size', 'tlloancy-review-qr' ),
					'Show the place or link name under the QR' => __( 'Show the place or link name under the QR', 'tlloancy-review-qr' ),
					'Open the link in a new tab on the website' => __( 'Open the link in a new tab on the website', 'tlloancy-review-qr' ),
					'Pick a Google listing or paste any review link. A QR code is created automatically.' => __( 'Pick a Google listing or paste any review link. A QR code is created automatically.', 'tlloancy-review-qr' ),
				),
			)
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( 'srqr-editor', 'tlloancy-review-qr', SRQR_DIR . 'languages' );
		}

		$block_dir = SRQR_DIR . 'blocks/review-qr';
		if ( file_exists( $block_dir . '/block.json' ) ) {
			register_block_type(
				$block_dir,
				array(
					'render_callback' => array( 'SRQR_Render', 'html' ),
				)
			);
		}

		add_shortcode( 'tlloancy_review_qr', array( 'SRQR_Render', 'shortcode' ) );
	}
}
