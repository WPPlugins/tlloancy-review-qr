<?php
/**
 * Front HTML for the block and the shortcode.
 *
 * @package Tlloancy_Review_QR
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SRQR_Render {

	/**
	 * @param array<string, mixed> $attributes Attributes.
	 * @return string
	 */
	public static function html( $attributes ) {
		$attrs = self::normalize( $attributes );
		if ( '' === $attrs['url'] ) {
			return '';
		}

		// The block loads its stylesheet by itself; the shortcode does not.
		wp_enqueue_style( 'srqr-style' );

		try {
			$svg = self::cached_svg( $attrs['url'], $attrs['size'] );
		} catch ( Exception $e ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<p class="srqr-error">' . esc_html( $e->getMessage() ) . '</p>';
			}
			return '';
		}

		$align = $attrs['align'];
		$class = array( 'srqr', 'srqr--align-' . $align );
		if ( ! empty( $attributes['className'] ) ) {
			$class[] = (string) $attributes['className'];
		}

		$style = '--srqr-size:' . (int) $attrs['size'] . 'px;';
		$plain = trim( wp_strip_all_tags( $attrs['heading'] ) );
		$label = '' !== $plain ? $plain : __( 'Review QR code', 'tlloancy-review-qr' );

		$target = '';
		$rel    = '';
		if ( $attrs['new_tab'] ) {
			$target = ' target="_blank"';
			$rel    = ' rel="noopener noreferrer"';
		}

		ob_start();
		?>
		<figure class="<?php echo esc_attr( implode( ' ', $class ) ); ?>" style="<?php echo esc_attr( $style ); ?>">
			<?php if ( '' !== wp_strip_all_tags( $attrs['heading'] ) ) : ?>
				<figcaption class="srqr__heading"><?php echo wp_kses_post( $attrs['heading'] ); ?></figcaption>
			<?php endif; ?>
			<a class="srqr__link" href="<?php echo esc_url( $attrs['url'] ); ?>"<?php echo $target . $rel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
				<span class="srqr__qr" role="img" aria-label="<?php echo esc_attr( $label ); ?>">
					<?php echo self::kses_svg( $svg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
			</a>
			<?php if ( '' !== $attrs['name'] ) : ?>
				<p class="srqr__meta"><?php echo esc_html( $attrs['name'] ); ?></p>
			<?php endif; ?>
		</figure>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * QR SVG for the front end, cached: building a QR in PHP is not free.
	 *
	 * @param string $url  URL.
	 * @param int    $size Size.
	 * @return string
	 * @throws Exception When the URL cannot be encoded.
	 */
	public static function cached_svg( $url, $size ) {
		$key = 'srqr_svg_' . md5( $url . '|' . (int) $size );
		$hit = get_transient( $key );
		if ( is_string( $hit ) && '' !== $hit ) {
			return $hit;
		}
		$svg = SRQR_QR::svg( $url, $size );
		set_transient( $key, $svg, WEEK_IN_SECONDS );
		return $svg;
	}

	/**
	 * @param array<string, mixed> $attributes Raw attributes.
	 * @return array{heading:string,url:string,name:string,size:int,align:string,new_tab:bool,place_id:string}
	 */
	public static function normalize( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		$heading = isset( $attributes['heading'] ) ? wp_kses_post( (string) $attributes['heading'] ) : '';
		if ( '' === wp_strip_all_tags( $heading ) && empty( $attributes['url'] ) && empty( $attributes['placeId'] ) ) {
			$heading = esc_html( SRQR_Settings::heading() );
		}

		$place_id = isset( $attributes['placeId'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $attributes['placeId'] ) : '';
		$url      = isset( $attributes['url'] ) ? esc_url_raw( (string) $attributes['url'] ) : '';
		if ( '' === $url && '' !== $place_id ) {
			$url = SRQR_Places::google_review_url( $place_id );
		}
		if ( ! self::is_http_url( $url ) ) {
			$url = '';
		}

		$align = isset( $attributes['align'] ) ? (string) $attributes['align'] : 'center';
		if ( ! in_array( $align, array( 'left', 'center', 'right', 'wide', 'full' ), true ) ) {
			$align = 'center';
		}

		$new_tab = array_key_exists( 'newTab', $attributes ) ? (bool) $attributes['newTab'] : SRQR_Settings::new_tab();

		$show_name = ! array_key_exists( 'showName', $attributes ) || (bool) $attributes['showName'];
		$name      = isset( $attributes['placeName'] ) ? sanitize_text_field( (string) $attributes['placeName'] ) : '';
		if ( ! $show_name ) {
			$name = '';
		}

		return array(
			'heading'  => $heading,
			'url'      => $url,
			'name'     => $name,
			'size'     => SRQR_Settings::sanitize_size( isset( $attributes['size'] ) ? $attributes['size'] : SRQR_Settings::size() ),
			'align'    => $align,
			'new_tab'  => $new_tab,
			'place_id' => $place_id,
		);
	}

	/**
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_http_url( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return false;
		}
		$parts = wp_parse_url( $url );
		return is_array( $parts ) && ! empty( $parts['scheme'] ) && in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true ) && ! empty( $parts['host'] );
	}

	/**
	 * @param string $svg SVG.
	 * @return string
	 */
	public static function kses_svg( $svg ) {
		if ( ! is_string( $svg ) || 0 !== strpos( $svg, '<svg ' ) ) {
			return '';
		}
		return $svg;
	}

	/**
	 * @param array<string, string> $atts Shortcode atts.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'       => '',
				'url'      => '',
				'place_id' => '',
				'heading'  => SRQR_Settings::heading(),
				'name'     => '',
				'size'     => (string) SRQR_Settings::size(),
				'align'    => 'center',
			),
			$atts,
			'tlloancy_review_qr'
		);

		if ( '' !== $atts['id'] ) {
			$saved = SRQR_Library::get( $atts['id'] );
			if ( $saved ) {
				if ( '' === $atts['url'] ) {
					$atts['url'] = $saved['url'];
				}
				if ( '' === $atts['place_id'] ) {
					$atts['place_id'] = $saved['place_id'];
				}
				if ( '' === $atts['name'] ) {
					$atts['name'] = $saved['name'];
				}
			}
		}

		return self::html(
			array(
				'url'       => $atts['url'],
				'placeId'   => $atts['place_id'],
				'heading'   => $atts['heading'],
				'placeName' => $atts['name'],
				'size'      => (int) $atts['size'],
				'align'     => $atts['align'],
			)
		);
	}
}
