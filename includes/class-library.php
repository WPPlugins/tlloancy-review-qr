<?php
/**
 * Saved QR codes (settings library).
 *
 * @package Tlloancy_Review_QR
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SRQR_Library {

	const OPTION = 'srqr_saved';
	const MAX    = 50;

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			return array();
		}
		$out = array();
		foreach ( $saved as $row ) {
			$item = self::sanitize_item( $row );
			if ( $item ) {
				$out[] = $item;
			}
		}
		return $out;
	}

	/**
	 * @param string $id Id.
	 * @return array<string, mixed>|null
	 */
	public static function get( $id ) {
		$id = self::sanitize_id( $id );
		if ( '' === $id ) {
			return null;
		}
		foreach ( self::all() as $item ) {
			if ( $item['id'] === $id ) {
				return $item;
			}
		}
		return null;
	}

	/**
	 * @param array<string, mixed> $data Incoming.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function add( $data ) {
		$data = is_array( $data ) ? $data : array();
		$url  = isset( $data['url'] ) ? esc_url_raw( (string) $data['url'] ) : '';
		if ( ! SRQR_Render::is_http_url( $url ) ) {
			return new WP_Error( 'srqr_bad_url', __( 'Enter a valid http(s) URL.', 'tlloancy-review-qr' ) );
		}

		$existing = self::find_by_url( $url );
		if ( $existing ) {
			return $existing;
		}

		$item = self::sanitize_item(
			array(
				'id'       => self::new_id(),
				'name'     => isset( $data['name'] ) ? $data['name'] : '',
				'address'  => isset( $data['address'] ) ? $data['address'] : '',
				'place_id' => isset( $data['place_id'] ) ? $data['place_id'] : '',
				'url'      => $url,
				'created'  => time(),
			)
		);
		if ( ! $item ) {
			return new WP_Error( 'srqr_bad_item', __( 'Could not save this QR.', 'tlloancy-review-qr' ) );
		}

		$all   = self::all();
		$all[] = $item;
		usort(
			$all,
			function ( $a, $b ) {
				return (int) $b['created'] - (int) $a['created'];
			}
		);
		$all = array_slice( $all, 0, self::MAX );
		update_option( self::OPTION, $all, false );
		return $item;
	}

	/**
	 * @param string $id Id.
	 * @return bool
	 */
	public static function delete( $id ) {
		$id = self::sanitize_id( $id );
		if ( '' === $id ) {
			return false;
		}
		$all  = self::all();
		$keep = array();
		$gone = false;
		foreach ( $all as $item ) {
			if ( $item['id'] === $id ) {
				$gone = true;
				continue;
			}
			$keep[] = $item;
		}
		if ( ! $gone ) {
			return false;
		}
		update_option( self::OPTION, $keep, false );
		return true;
	}

	/**
	 * @param string $id Id.
	 * @return string
	 */
	public static function shortcode( $id ) {
		$id = self::sanitize_id( $id );
		if ( '' === $id ) {
			return '';
		}
		return '[tlloancy_review_qr id="' . $id . '"]';
	}

	/**
	 * Public payload for the settings list.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return array<string, mixed>
	 */
	public static function payload( $item ) {
		$svg = '';
		try {
			$svg = SRQR_QR::svg( $item['url'], 96 );
		} catch ( Exception $e ) {
			$svg = '';
		}
		return array(
			'id'           => $item['id'],
			'name'         => $item['name'],
			'address'      => $item['address'],
			'place_id'     => $item['place_id'],
			'url'          => $item['url'],
			'created'      => (int) $item['created'],
			'shortcode'    => self::shortcode( $item['id'] ),
			'svg'          => $svg,
			'download_png' => SRQR_QR::can_png() ? self::download_url( $item['id'], 'png' ) : '',
			'download_svg' => self::download_url( $item['id'], 'svg' ),
		);
	}

	/**
	 * @param string $id     Id.
	 * @param string $format png|svg.
	 * @return string
	 */
	public static function download_url( $id, $format ) {
		$id     = self::sanitize_id( $id );
		$format = 'svg' === $format ? 'svg' : 'png';
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=srqr_download&id=' . rawurlencode( $id ) . '&format=' . $format ),
			'srqr_download'
		);
	}

	/**
	 * admin-post.php?action=srqr_download
	 */
	public static function handle_download() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tlloancy-review-qr' ) );
		}
		check_admin_referer( 'srqr_download' );

		$raw_id = '';
		if ( isset( $_GET['id'] ) ) {
			$raw_id = sanitize_text_field( wp_unslash( $_GET['id'] ) );
		}
		$id   = self::sanitize_id( $raw_id );
		$item = self::get( $id );
		if ( ! $item ) {
			wp_die( esc_html__( 'That saved QR was not found.', 'tlloancy-review-qr' ) );
		}

		$format   = isset( $_GET['format'] ) ? sanitize_key( wp_unslash( $_GET['format'] ) ) : 'png';
		$filename = self::filename( $item, 'svg' === $format ? 'svg' : 'png' );

		try {
			if ( 'svg' === $format ) {
				$body = SRQR_QR::svg( $item['url'], 1024 );
				header( 'Content-Type: image/svg+xml; charset=utf-8' );
			} else {
				$body = SRQR_QR::png( $item['url'], 1024 );
				header( 'Content-Type: image/png' );
			}
		} catch ( Exception $e ) {
			wp_die( esc_html( $e->getMessage() ) );
		}

		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . (string) strlen( $body ) );
		header( 'Cache-Control: no-store' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * @param array<string, mixed> $item Item.
	 * @param string               $ext  Extension.
	 * @return string
	 */
	public static function filename( $item, $ext ) {
		$base = '';
		if ( ! empty( $item['name'] ) ) {
			$base = sanitize_file_name( sanitize_title( (string) $item['name'] ) );
		}
		if ( '' === $base ) {
			$base = 'review-qr-' . $item['id'];
		}
		$ext = 'svg' === $ext ? 'svg' : 'png';
		return $base . '.' . $ext;
	}

	/**
	 * @param string $id Id.
	 * @return string
	 */
	public static function sanitize_id( $id ) {
		return preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $id ) );
	}

	/**
	 * @param string $url URL.
	 * @return array<string, mixed>|null
	 */
	private static function find_by_url( $url ) {
		$needle = untrailingslashit( strtolower( $url ) );
		foreach ( self::all() as $item ) {
			if ( untrailingslashit( strtolower( $item['url'] ) ) === $needle ) {
				return $item;
			}
		}
		return null;
	}

	/**
	 * @return string
	 */
	private static function new_id() {
		$ids = array();
		foreach ( self::all() as $item ) {
			$ids[ $item['id'] ] = true;
		}
		for ( $i = 0; $i < 12; $i++ ) {
			$id = strtolower( wp_generate_password( 8, false, false ) );
			$id = self::sanitize_id( $id );
			if ( strlen( $id ) >= 6 && empty( $ids[ $id ] ) ) {
				return $id;
			}
		}
		return self::sanitize_id( substr( md5( uniqid( '', true ) ), 0, 8 ) );
	}

	/**
	 * @param mixed $row Raw.
	 * @return array<string, mixed>|null
	 */
	private static function sanitize_item( $row ) {
		if ( ! is_array( $row ) ) {
			return null;
		}
		$url = isset( $row['url'] ) ? esc_url_raw( (string) $row['url'] ) : '';
		if ( ! SRQR_Render::is_http_url( $url ) ) {
			return null;
		}
		$id = isset( $row['id'] ) ? self::sanitize_id( $row['id'] ) : '';
		if ( strlen( $id ) < 6 ) {
			return null;
		}
		$place_id = isset( $row['place_id'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $row['place_id'] ) : '';
		return array(
			'id'       => $id,
			'name'     => isset( $row['name'] ) ? sanitize_text_field( (string) $row['name'] ) : '',
			'address'  => isset( $row['address'] ) ? sanitize_text_field( (string) $row['address'] ) : '',
			'place_id' => $place_id,
			'url'      => $url,
			'created'  => isset( $row['created'] ) ? absint( $row['created'] ) : 0,
		);
	}
}
