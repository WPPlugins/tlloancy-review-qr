<?php
/**
 * Find a destination and build a review link. No Google API key.
 *
 * @package Tlloancy_Review_QR
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SRQR_Places {

	/**
	 * @param string $query Name, Place ID, Maps URL, or any review URL.
	 * @param string $lang  Optional language for the public place search.
	 * @return array{results: array<int, array<string, string>>, error?: string}
	 */
	public static function search( $query, $lang = '' ) {
		$query = trim( (string) $query );
		$lang  = self::sanitize_lang( $lang );
		if ( '' === $query ) {
			return array( 'results' => array() );
		}

		$from_url = self::parse_destination( $query );
		if ( $from_url ) {
			return array( 'results' => array( $from_url ) );
		}

		$cache_key = 'srqr_s_' . md5( strtolower( $query ) . '|' . $lang );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && isset( $cached['results'] ) ) {
			return $cached;
		}

		// At most one live lookup every 2 seconds per user (Nominatim asks for 1 request/second at most).
		$throttle = 'srqr_t_' . get_current_user_id();
		if ( get_transient( $throttle ) ) {
			return array(
				'results' => array( self::maps_query_result( $query ) ),
			);
		}
		set_transient( $throttle, 1, 2 );

		if ( self::looks_like_place_id( $query ) ) {
			return array(
				'results' => array(
					self::result( $query, $query, '', self::google_review_url( $query ), 'google' ),
				),
			);
		}

		$places = array();
		foreach ( self::query_variants( $query ) as $variant ) {
			$hit = self::photon( $variant, $lang );
			if ( is_wp_error( $hit ) ) {
				$hit = array();
			}
			$places = self::merge_results( $places, $hit );
			if ( count( $places ) >= 8 ) {
				break;
			}
			$hit = self::nominatim( $variant, $lang );
			if ( is_wp_error( $hit ) ) {
				$hit = array();
			}
			$places = self::merge_results( $places, $hit );
			if ( count( $places ) >= 8 ) {
				break;
			}
		}

		if ( empty( $places ) ) {
			return array(
				'results' => array(
					self::maps_query_result( $query ),
				),
			);
		}

		$out = array( 'results' => array_slice( $places, 0, 8 ) );
		set_transient( $cache_key, $out, DAY_IN_SECONDS );
		return $out;
	}

	/**
	 * Official write-a-review URL. Only needs the Place ID, not an API key.
	 *
	 * @param string $place_id Place ID.
	 * @return string
	 */
	public static function google_review_url( $place_id ) {
		$place_id = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $place_id );
		if ( '' === $place_id ) {
			return '';
		}
		return 'https://search.google.com/local/writereview?placeid=' . rawurlencode( $place_id );
	}

	/**
	 * @param string $name Name.
	 * @param string $address Address.
	 * @return string
	 */
	public static function google_maps_search_url( $name, $address = '' ) {
		$query = trim( $name . ' ' . $address );
		return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $query );
	}

	/**
	 * @param string $input Raw input.
	 * @return array<string, string>|null
	 */
	public static function parse_destination( $input ) {
		$input = trim( $input );

		if ( preg_match( '/(?:placeid|query_place_id)=([A-Za-z0-9_-]+)/i', $input, $m ) ) {
			return self::result( $m[1], '', '', self::google_review_url( $m[1] ), 'google' );
		}

		if ( preg_match( '/!1s(ChIJ[A-Za-z0-9_-]+)/', $input, $m ) ) {
			return self::result( $m[1], '', '', self::google_review_url( $m[1] ), 'google' );
		}

		if ( 0 !== stripos( $input, 'http://' ) && 0 !== stripos( $input, 'https://' ) ) {
			return null;
		}

		$url = esc_url_raw( $input );
		if ( '' === $url ) {
			return null;
		}

		$resolved = self::follow_maps_shortlink( $url );
		if ( $resolved && $resolved !== $url ) {
			$from_resolved = self::parse_destination( $resolved );
			if ( $from_resolved ) {
				return $from_resolved;
			}
		}

		return self::result( '', '', '', $url, 'custom' );
	}

	/**
	 * @param string $value Candidate.
	 * @return bool
	 */
	public static function looks_like_place_id( $value ) {
		return (bool) preg_match( '/^(ChIJ|GhIJ)[A-Za-z0-9_-]+$/', $value );
	}

	/**
	 * @param string $lang Language.
	 * @return string
	 */
	public static function sanitize_lang( $lang ) {
		$lang = str_replace( '_', '-', strtolower( trim( (string) $lang ) ) );
		if ( ! preg_match( '/^[a-z]{2}(-[a-z]{2})?$/', $lang ) ) {
			return '';
		}
		return $lang;
	}

	/**
	 * @param string $query Raw query.
	 * @return string[]
	 */
	private static function query_variants( $query ) {
		$variants = array( $query );
		$spaced   = trim( preg_replace( '/([a-z])([A-Z])/', '$1 $2', $query ) );
		if ( $spaced !== $query ) {
			$variants[] = $spaced;
		}
		if ( false === strpos( $query, ' ' ) && strlen( $query ) >= 8 ) {
			$variants[] = preg_replace( '/^(.+)(.{4})$/u', '$1 $2', $query );
		}
		return array_values( array_unique( array_filter( $variants ) ) );
	}

	/**
	 * @param array<int, array<string, string>> $base Existing.
	 * @param array<int, array<string, string>> $extra New rows.
	 * @return array<int, array<string, string>>
	 */
	private static function merge_results( array $base, array $extra ) {
		$seen = array();
		foreach ( $base as $row ) {
			$seen[ strtolower( $row['name'] . '|' . $row['address'] ) ] = true;
		}
		foreach ( $extra as $row ) {
			$key = strtolower( $row['name'] . '|' . $row['address'] );
			if ( isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$base[]       = $row;
		}
		return $base;
	}

	/**
	 * Photon (Komoot) — autocomplete-style, finds "cotedeco" as Côté Déco.
	 *
	 * @param string $query Query.
	 * @param string $lang Language.
	 * @return array<int, array<string, string>>|WP_Error
	 */
	private static function photon( $query, $lang ) {
		$args = array(
			'q'     => $query,
			'limit' => 10,
		);
		if ( '' !== $lang ) {
			$args['lang'] = substr( $lang, 0, 2 );
		}

		$response = wp_remote_get(
			add_query_arg( $args, 'https://photon.komoot.io/api/' ),
			array(
				'timeout'    => 8,
				'user-agent' => 'TlloancyReviewQR/' . SRQR_VERSION . '; ' . home_url( '/' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 400 || ! is_array( $body ) || empty( $body['features'] ) || ! is_array( $body['features'] ) ) {
			return array();
		}

		$out = array();
		foreach ( $body['features'] as $feature ) {
			if ( empty( $feature['properties'] ) || ! is_array( $feature['properties'] ) ) {
				continue;
			}
			$props = $feature['properties'];
			$name  = isset( $props['name'] ) ? trim( (string) $props['name'] ) : '';
			if ( '' === $name ) {
				continue;
			}
			$street = trim(
				( isset( $props['housenumber'] ) ? (string) $props['housenumber'] : '' ) . ' ' .
				( isset( $props['street'] ) ? (string) $props['street'] : '' )
			);
			$address = self::join_address(
				array(
					$street,
					isset( $props['city'] ) ? $props['city'] : '',
					isset( $props['country'] ) ? $props['country'] : '',
				)
			);
			$out[] = self::result( '', $name, $address, self::google_maps_search_url( $name, $address ), 'maps' );
		}

		return $out;
	}

	/**
	 * @param string[] $parts Address bits.
	 * @return string
	 */
	private static function join_address( array $parts ) {
		$clean = array();
		foreach ( $parts as $part ) {
			$part = trim( (string) $part );
			if ( '' !== $part && ! in_array( $part, $clean, true ) ) {
				$clean[] = $part;
			}
		}
		return implode( ', ', $clean );
	}

	/**
	 * @param string $query Query.
	 * @param string $lang Language.
	 * @return array<int, array<string, string>>|WP_Error
	 */
	private static function nominatim( $query, $lang ) {
		$args = array(
			'q'               => $query,
			'format'          => 'jsonv2',
			'addressdetails'  => 1,
			'limit'           => 8,
		);

		$url = add_query_arg( $args, 'https://nominatim.openstreetmap.org/search' );

		$headers = array(
			'User-Agent' => 'TlloancyReviewQR/' . SRQR_VERSION . '; ' . home_url( '/' ),
		);
		if ( '' !== $lang ) {
			$headers['Accept-Language'] = $lang;
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'user-agent'  => $headers['User-Agent'],
				'headers'     => $headers,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 400 || ! is_array( $body ) ) {
			return new WP_Error( 'srqr_nominatim', __( 'Place search is unavailable right now.', 'tlloancy-review-qr' ) );
		}

		$out = array();
		foreach ( $body as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$name    = '';
			$address = '';
			if ( ! empty( $row['name'] ) ) {
				$name = (string) $row['name'];
			}
			if ( ! empty( $row['display_name'] ) ) {
				$display = (string) $row['display_name'];
				if ( '' === $name ) {
					$parts   = explode( ',', $display, 2 );
					$name    = trim( $parts[0] );
					$address = isset( $parts[1] ) ? trim( $parts[1] ) : '';
				} else {
					$address = trim( str_replace( $name . ',', '', $display ) );
				}
			}
			if ( '' === $name ) {
				continue;
			}
			$out[] = self::result(
				'',
				$name,
				$address,
				self::google_maps_search_url( $name, $address ),
				'maps'
			);
		}

		return $out;
	}

	/**
	 * @param string $query Query.
	 * @return array<string, string>
	 */
	private static function maps_query_result( $query ) {
		return self::result( '', $query, '', self::google_maps_search_url( $query ), 'maps' );
	}

	/**
	 * @param string $place_id Place ID.
	 * @param string $name Name.
	 * @param string $address Address.
	 * @param string $url URL.
	 * @param string $source Source.
	 * @return array<string, string>
	 */
	private static function result( $place_id, $name, $address, $url, $source ) {
		return array(
			'place_id' => $place_id,
			'name'     => $name,
			'address'  => $address,
			'url'      => $url,
			'source'   => $source,
		);
	}

	/**
	 * @param string $url Short Maps URL.
	 * @return string
	 */
	private static function follow_maps_shortlink( $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! is_string( $host ) ) {
			return $url;
		}
		$host = strtolower( $host );
		if ( ! in_array( $host, array( 'maps.app.goo.gl', 'goo.gl' ), true ) ) {
			return $url;
		}

		// Read the Location header only: the redirect target is never requested.
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 0,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $url;
		}

		$final = wp_remote_retrieve_header( $response, 'location' );
		if ( is_string( $final ) && '' !== $final ) {
			return $final;
		}

		return $url;
	}
}
