<?php
/**
 * Editor REST: search listings and preview QR codes.
 *
 * @package Tlloancy_Review_QR
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SRQR_REST {

	const NS = 'tlloancy-review-qr/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		register_rest_route(
			self::NS,
			'/search',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'search' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
				'args'                => array(
					'q'    => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'lang' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => array( 'SRQR_Places', 'sanitize_lang' ),
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/qr',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'qr' ),
				'permission_callback' => array( __CLASS__, 'can_edit' ),
				'args'                => array(
					'url'  => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'esc_url_raw',
					),
					'size' => array(
						'type'              => 'integer',
						'default'           => 220,
						'sanitize_callback' => array( 'SRQR_Settings', 'sanitize_size' ),
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/saved',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'saved_list' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'saved_add' ),
					'permission_callback' => array( __CLASS__, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/saved/(?P<id>[a-z0-9]+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( __CLASS__, 'saved_delete' ),
				'permission_callback' => array( __CLASS__, 'can_manage' ),
				'args'                => array(
					'id' => array(
						'type'              => 'string',
						'sanitize_callback' => array( 'SRQR_Library', 'sanitize_id' ),
					),
				),
			)
		);

	}

	/**
	 * @return bool
	 */
	public static function can_edit() {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( 'manage_options' );
	}

	/**
	 * @return WP_REST_Response
	 */
	public static function saved_list() {
		$items = array();
		foreach ( SRQR_Library::all() as $item ) {
			$items[] = SRQR_Library::payload( $item );
		}
		return rest_ensure_response( array( 'items' => $items ) );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function saved_add( WP_REST_Request $request ) {
		$item = SRQR_Library::add( $request->get_json_params() );
		if ( is_wp_error( $item ) ) {
			$item->add_data( array( 'status' => 400 ) );
			return $item;
		}
		return rest_ensure_response( SRQR_Library::payload( $item ) );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function saved_delete( WP_REST_Request $request ) {
		$id = (string) $request->get_param( 'id' );
		if ( ! SRQR_Library::delete( $id ) ) {
			return new WP_Error( 'srqr_missing', __( 'That saved QR was not found.', 'tlloancy-review-qr' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( array( 'deleted' => true, 'id' => $id ) );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function search( WP_REST_Request $request ) {
		$data = SRQR_Places::search(
			(string) $request->get_param( 'q' ),
			(string) $request->get_param( 'lang' )
		);
		return rest_ensure_response( $data );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function qr( WP_REST_Request $request ) {
		$url = (string) $request->get_param( 'url' );
		if ( ! SRQR_Render::is_http_url( $url ) ) {
			return new WP_Error( 'srqr_bad_url', __( 'Enter a valid http(s) URL.', 'tlloancy-review-qr' ), array( 'status' => 400 ) );
		}
		$size = SRQR_Settings::sanitize_size( $request->get_param( 'size' ) );
		try {
			$svg = SRQR_QR::svg( $url, $size );
		} catch ( Exception $e ) {
			return new WP_Error( 'srqr_qr', $e->getMessage(), array( 'status' => 400 ) );
		}
		return rest_ensure_response(
			array(
				'svg' => $svg,
			)
		);
	}

}
