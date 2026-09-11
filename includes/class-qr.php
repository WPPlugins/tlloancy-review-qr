<?php
/**
 * Local QR Code (byte mode, ECC M) to SVG. No remote generator.
 *
 * @package Tlloancy_Review_QR
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SRQR_QR {

	const ECC_M = 0;

	/**
	 * @var int[]
	 */
	private static $exp = array();

	/**
	 * @var int[]
	 */
	private static $log = array();

	/**
	 * Total codewords per version (ISO/IEC 18004).
	 *
	 * @var array<int, int>
	 */
	private static $total_cw = array(
		1 => 26, 2 => 44, 3 => 70, 4 => 100, 5 => 134,
		6 => 172, 7 => 196, 8 => 242, 9 => 292, 10 => 346,
		11 => 404, 12 => 466, 13 => 532, 14 => 581, 15 => 655,
		16 => 733, 17 => 815, 18 => 901, 19 => 991, 20 => 1085,
	);

	/**
	 * ECC M: [ ecc_codewords_per_block, number_of_blocks ]
	 *
	 * @var array<int, array{0:int,1:int}>
	 */
	private static $ecc_m = array(
		1 => array( 10, 1 ), 2 => array( 16, 1 ), 3 => array( 26, 1 ), 4 => array( 18, 2 ), 5 => array( 24, 2 ),
		6 => array( 16, 4 ), 7 => array( 18, 4 ), 8 => array( 22, 4 ), 9 => array( 22, 5 ), 10 => array( 26, 5 ),
		11 => array( 30, 5 ), 12 => array( 22, 8 ), 13 => array( 22, 9 ), 14 => array( 24, 9 ), 15 => array( 24, 10 ),
		16 => array( 28, 10 ), 17 => array( 28, 11 ), 18 => array( 26, 13 ), 19 => array( 26, 14 ), 20 => array( 26, 16 ),
	);

	/**
	 * Alignment pattern centers.
	 *
	 * @var array<int, int[]>
	 */
	private static $align = array(
		1  => array(),
		2  => array( 6, 18 ),
		3  => array( 6, 22 ),
		4  => array( 6, 26 ),
		5  => array( 6, 30 ),
		6  => array( 6, 34 ),
		7  => array( 6, 22, 38 ),
		8  => array( 6, 24, 42 ),
		9  => array( 6, 26, 46 ),
		10 => array( 6, 28, 50 ),
		11 => array( 6, 30, 54 ),
		12 => array( 6, 32, 58 ),
		13 => array( 6, 34, 62 ),
		14 => array( 6, 26, 46, 66 ),
		15 => array( 6, 26, 48, 70 ),
		16 => array( 6, 26, 50, 74 ),
		17 => array( 6, 30, 54, 78 ),
		18 => array( 6, 30, 56, 82 ),
		19 => array( 6, 30, 58, 86 ),
		20 => array( 6, 34, 62, 90 ),
	);

	/**
	 * Remainder bits after interleaved codewords.
	 *
	 * @var array<int, int>
	 */
	private static $remainders = array(
		1 => 0, 2 => 7, 3 => 7, 4 => 7, 5 => 7, 6 => 7, 7 => 0,
		8 => 0, 9 => 0, 10 => 0, 11 => 0, 12 => 0, 13 => 0,
		14 => 3, 15 => 3, 16 => 3, 17 => 3, 18 => 3, 19 => 3, 20 => 3,
	);

	/**
	 * @param string $text Payload (URL or any UTF-8 string).
	 * @param int    $px   CSS pixel hint for width/height attributes.
	 * @return string SVG markup.
	 */
	public static function svg( $text, $px = 220 ) {
		$matrix = self::matrix( (string) $text );
		$size   = count( $matrix );
		$quiet  = 4;
		$dim    = $size + ( $quiet * 2 );
		$px     = max( 80, min( 2048, (int) $px ) );

		$parts = array();
		for ( $r = 0; $r < $size; $r++ ) {
			for ( $c = 0; $c < $size; $c++ ) {
				if ( ! empty( $matrix[ $r ][ $c ] ) ) {
					$parts[] = 'M' . ( $c + $quiet ) . ' ' . ( $r + $quiet ) . 'h1v1h-1z';
				}
			}
		}

		return sprintf(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" role="img" class="srqr-svg"><rect width="100%%" height="100%%" fill="#ffffff"/><path fill="#000000" d="%3$s"/></svg>',
			$dim,
			$px,
			implode( '', $parts )
		);
	}

	/**
	 * Print-ready PNG (black modules on white). Needs GD.
	 *
	 * @param string $text Payload.
	 * @param int    $px   Target width.
	 * @return string PNG bytes.
	 */
	public static function png( $text, $px = 1024 ) {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			throw new Exception( esc_html__( 'PNG download needs the PHP GD extension.', 'tlloancy-review-qr' ) );
		}

		$matrix = self::matrix( (string) $text );
		$size   = count( $matrix );
		$quiet  = 4;
		$dim    = $size + ( $quiet * 2 );
		$px     = max( 256, min( 2048, (int) $px ) );
		$mod    = max( 1, (int) floor( $px / $dim ) );
		$img    = $dim * $mod;

		$im    = imagecreatetruecolor( $img, $img );
		$white = imagecolorallocate( $im, 255, 255, 255 );
		$black = imagecolorallocate( $im, 0, 0, 0 );
		imagefill( $im, 0, 0, $white );

		for ( $r = 0; $r < $size; $r++ ) {
			for ( $c = 0; $c < $size; $c++ ) {
				if ( empty( $matrix[ $r ][ $c ] ) ) {
					continue;
				}
				$x = ( $c + $quiet ) * $mod;
				$y = ( $r + $quiet ) * $mod;
				imagefilledrectangle( $im, $x, $y, $x + $mod - 1, $y + $mod - 1, $black );
			}
		}

		ob_start();
		imagepng( $im );
		$png = (string) ob_get_clean();
		imagedestroy( $im );

		if ( '' === $png ) {
			throw new Exception( esc_html__( 'Could not build the PNG.', 'tlloancy-review-qr' ) );
		}

		return $png;
	}

	/**
	 * @return bool
	 */
	public static function can_png() {
		return function_exists( 'imagecreatetruecolor' );
	}

	/**
	 * @param string $text Text to encode.
	 * @return array<int, array<int, int>>
	 */
	public static function matrix( $text ) {
		self::init_gf();
		$bytes   = self::to_bytes( $text );
		$version = self::pick_version( count( $bytes ) );
		$bits    = self::data_bits( $bytes, $version );
		$code    = self::add_ecc( $bits, $version );
		$built   = self::build_matrix( $code, $version );
		return $built['matrix'];
	}

	/**
	 * @param string $text Text.
	 * @return int[]
	 */
	private static function to_bytes( $text ) {
		$raw = $text;
		if ( function_exists( 'mb_convert_encoding' ) ) {
			$utf8 = mb_convert_encoding( $text, 'UTF-8', 'UTF-8' );
			if ( is_string( $utf8 ) ) {
				$raw = $utf8;
			}
		}
		$out = array();
		$len = strlen( $raw );
		for ( $i = 0; $i < $len; $i++ ) {
			$out[] = ord( $raw[ $i ] );
		}
		return $out;
	}

	/**
	 * @param int $count Byte count.
	 * @return int
	 */
	/**
	 * @param int $version Version.
	 * @return array{0:int,1:int,2:int,3:int,4:int} ecc, g1_blocks, g1_data, g2_blocks, g2_data
	 */
	private static function block_spec( $version ) {
		$ecc_n      = self::$ecc_m[ $version ][0];
		$num_blocks = self::$ecc_m[ $version ][1];
		$total_data = self::$total_cw[ $version ] - ( $ecc_n * $num_blocks );
		$g2         = $total_data % $num_blocks;
		$g1         = $num_blocks - $g2;
		$g1_data    = (int) floor( $total_data / $num_blocks );
		$g2_data    = $g2 ? $g1_data + 1 : 0;
		return array( $ecc_n, $g1, $g1_data, $g2, $g2_data );
	}

	/**
	 * @param int $version Version.
	 * @return int
	 */
	private static function data_codewords( $version ) {
		$spec = self::block_spec( $version );
		return ( $spec[1] * $spec[2] ) + ( $spec[3] * $spec[4] );
	}

	private static function pick_version( $count ) {
		foreach ( self::$ecc_m as $version => $unused ) {
			unset( $unused );
			$count_bits = ( $version >= 10 ) ? 16 : 8;
			$needed     = (int) ceil( ( 4 + $count_bits + ( $count * 8 ) + 4 ) / 8 );
			if ( $needed <= self::data_codewords( $version ) ) {
				return (int) $version;
			}
		}
		throw new InvalidArgumentException( 'Payload is too long for a review QR code.' );
	}

	/**
	 * @param int[] $bytes Bytes.
	 * @param int   $version QR version.
	 * @return int[] 0/1 bits.
	 */
	private static function data_bits( array $bytes, $version ) {
		$spec           = self::block_spec( $version );
		$data_codewords = self::data_codewords( $version );
		$count_bits     = ( $version >= 10 ) ? 16 : 8;
		$bits           = array();

		self::push_bits( $bits, 0x4, 4 );
		self::push_bits( $bits, count( $bytes ), $count_bits );
		foreach ( $bytes as $b ) {
			self::push_bits( $bits, $b, 8 );
		}

		$capacity = $data_codewords * 8;
		$term     = min( 4, $capacity - count( $bits ) );
		self::push_bits( $bits, 0, $term );

		while ( count( $bits ) % 8 !== 0 ) {
			$bits[] = 0;
		}

		$pad = array( 0xEC, 0x11 );
		$i   = 0;
		while ( count( $bits ) < $capacity ) {
			self::push_bits( $bits, $pad[ $i % 2 ], 8 );
			$i++;
		}

		return array_slice( $bits, 0, $capacity );
	}

	/**
	 * @param int[] $bits Bits.
	 * @param int   $value Integer.
	 * @param int   $n Bit count.
	 */
	private static function push_bits( array &$bits, $value, $n ) {
		for ( $i = $n - 1; $i >= 0; $i-- ) {
			$bits[] = ( $value >> $i ) & 1;
		}
	}

	/**
	 * @param int[] $bits Data bits.
	 * @param int   $version Version.
	 * @return int[] Interleaved codeword bits plus remainder zeros.
	 */
	private static function add_ecc( array $bits, $version ) {
		$bytes = array();
		for ( $i = 0; $i < count( $bits ); $i += 8 ) {
			$v = 0;
			for ( $j = 0; $j < 8; $j++ ) {
				$v = ( $v << 1 ) | $bits[ $i + $j ];
			}
			$bytes[] = $v;
		}

		$spec     = self::block_spec( $version );
		$ecc_len  = $spec[0];
		$blocks   = array();
		$offset   = 0;
		$groups   = array(
			array( $spec[1], $spec[2] ),
			array( $spec[3], $spec[4] ),
		);

		foreach ( $groups as $group ) {
			for ( $b = 0; $b < $group[0]; $b++ ) {
				$data         = array_slice( $bytes, $offset, $group[1] );
				$offset      += $group[1];
				$blocks[]     = array(
					'data' => $data,
					'ecc'  => self::rs_encode( $data, $ecc_len ),
				);
			}
		}

		$out        = array();
		$max_data   = 0;
		$max_ecc    = $ecc_len;
		foreach ( $blocks as $block ) {
			$max_data = max( $max_data, count( $block['data'] ) );
		}
		for ( $i = 0; $i < $max_data; $i++ ) {
			foreach ( $blocks as $block ) {
				if ( isset( $block['data'][ $i ] ) ) {
					$out[] = $block['data'][ $i ];
				}
			}
		}
		for ( $i = 0; $i < $max_ecc; $i++ ) {
			foreach ( $blocks as $block ) {
				$out[] = $block['ecc'][ $i ];
			}
		}

		$final = array();
		foreach ( $out as $byte ) {
			self::push_bits( $final, $byte, 8 );
		}
		$rem = isset( self::$remainders[ $version ] ) ? self::$remainders[ $version ] : 0;
		for ( $i = 0; $i < $rem; $i++ ) {
			$final[] = 0;
		}
		return $final;
	}

	/**
	 * @param int[] $data Data bytes.
	 * @param int   $ecc_len ECC byte count.
	 * @return int[]
	 */
	private static function rs_encode( array $data, $ecc_len ) {
		$gen = array( 1 );
		for ( $i = 0; $i < $ecc_len; $i++ ) {
			$next = array_fill( 0, count( $gen ) + 1, 0 );
			$coef = self::$exp[ $i ];
			for ( $j = 0; $j < count( $gen ); $j++ ) {
				$next[ $j ]     ^= $gen[ $j ];
				$next[ $j + 1 ] ^= self::gf_mul( $gen[ $j ], $coef );
			}
			$gen = $next;
		}

		$ecc = array_fill( 0, $ecc_len, 0 );
		foreach ( $data as $byte ) {
			$factor = $byte ^ $ecc[0];
			array_shift( $ecc );
			$ecc[] = 0;
			if ( 0 === $factor ) {
				continue;
			}
			for ( $i = 0; $i < $ecc_len; $i++ ) {
				$ecc[ $i ] ^= self::gf_mul( $gen[ $i + 1 ], $factor );
			}
		}
		return $ecc;
	}

	private static function init_gf() {
		if ( ! empty( self::$exp ) ) {
			return;
		}
		self::$exp = array_fill( 0, 512, 0 );
		self::$log = array_fill( 0, 256, 0 );
		$x         = 1;
		for ( $i = 0; $i < 255; $i++ ) {
			self::$exp[ $i ] = $x;
			self::$log[ $x ] = $i;
			$x             <<= 1;
			if ( $x & 0x100 ) {
				$x ^= 0x11d;
			}
		}
		for ( $i = 255; $i < 512; $i++ ) {
			self::$exp[ $i ] = self::$exp[ $i - 255 ];
		}
	}

	/**
	 * @param int $a Factor.
	 * @param int $b Factor.
	 * @return int
	 */
	private static function gf_mul( $a, $b ) {
		if ( 0 === $a || 0 === $b ) {
			return 0;
		}
		return self::$exp[ self::$log[ $a ] + self::$log[ $b ] ];
	}

	/**
	 * @param int[] $codebits Interleaved bits.
	 * @param int   $version Version.
	 * @return array{matrix: array<int, array<int, int>>}
	 */
	private static function build_matrix( array $codebits, $version ) {
		$size   = $version * 4 + 17;
		$grid   = array();
		$locked = array();
		for ( $r = 0; $r < $size; $r++ ) {
			$grid[ $r ]   = array_fill( 0, $size, 0 );
			$locked[ $r ] = array_fill( 0, $size, false );
		}

		self::place_finders( $grid, $locked, $size );
		self::place_timing( $grid, $locked, $size );
		self::place_alignments( $grid, $locked, $version );
		self::reserve_format( $locked, $size );
		if ( $version >= 7 ) {
			self::reserve_version( $locked, $size );
		}
		$grid[ ( 4 * $version ) + 9 ][8] = 1;
		$locked[ ( 4 * $version ) + 9 ][8] = true;

		self::place_data( $grid, $locked, $codebits, $size );

		$best       = null;
		$best_score = PHP_INT_MAX;
		$best_mask  = 0;
		for ( $mask = 0; $mask < 8; $mask++ ) {
			$candidate = self::apply_mask( $grid, $locked, $mask, $size );
			self::paint_format( $candidate, $mask, $size );
			if ( $version >= 7 ) {
				self::paint_version( $candidate, $version, $size );
			}
			$score = self::penalty( $candidate, $size );
			if ( $score < $best_score ) {
				$best_score = $score;
				$best       = $candidate;
				$best_mask  = $mask;
			}
		}

		unset( $best_mask );
		return array( 'matrix' => $best );
	}

	/**
	 * @param array<int, array<int, int>>  $grid Grid.
	 * @param array<int, array<int, bool>> $locked Locked cells.
	 * @param int                          $size Size.
	 */
	private static function place_finders( array &$grid, array &$locked, $size ) {
		$origins = array( array( 0, 0 ), array( $size - 7, 0 ), array( 0, $size - 7 ) );
		foreach ( $origins as $origin ) {
			$r0 = $origin[0];
			$c0 = $origin[1];
			for ( $r = -1; $r <= 7; $r++ ) {
				for ( $c = -1; $c <= 7; $c++ ) {
					$rr = $r0 + $r;
					$cc = $c0 + $c;
					if ( $rr < 0 || $cc < 0 || $rr >= $size || $cc >= $size ) {
						continue;
					}
					$on = ( $r >= 0 && $r <= 6 && $c >= 0 && $c <= 6 )
						&& ( 0 === $r || 6 === $r || 0 === $c || 6 === $c || ( $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4 ) );
					$grid[ $rr ][ $cc ]   = $on ? 1 : 0;
					$locked[ $rr ][ $cc ] = true;
				}
			}
		}
	}

	/**
	 * @param array<int, array<int, int>>  $grid Grid.
	 * @param array<int, array<int, bool>> $locked Locked.
	 * @param int                          $size Size.
	 */
	private static function place_timing( array &$grid, array &$locked, $size ) {
		for ( $i = 8; $i < $size - 8; $i++ ) {
			$bit                  = ( $i % 2 === 0 ) ? 1 : 0;
			$grid[6][ $i ]        = $bit;
			$grid[ $i ][6]        = $bit;
			$locked[6][ $i ]      = true;
			$locked[ $i ][6]      = true;
		}
	}

	/**
	 * @param array<int, array<int, int>>  $grid Grid.
	 * @param array<int, array<int, bool>> $locked Locked.
	 * @param int                          $version Version.
	 */
	private static function place_alignments( array &$grid, array &$locked, $version ) {
		$pos = self::$align[ $version ];
		foreach ( $pos as $r ) {
			foreach ( $pos as $c ) {
				if ( self::overlaps_finder( $r, $c, $version ) ) {
					continue;
				}
				for ( $dr = -2; $dr <= 2; $dr++ ) {
					for ( $dc = -2; $dc <= 2; $dc++ ) {
						$on = ( 2 === abs( $dr ) || 2 === abs( $dc ) || ( 0 === $dr && 0 === $dc ) );
						$grid[ $r + $dr ][ $c + $dc ]   = $on ? 1 : 0;
						$locked[ $r + $dr ][ $c + $dc ] = true;
					}
				}
			}
		}
	}

	/**
	 * @param int $r Center row.
	 * @param int $c Center col.
	 * @param int $version Version.
	 * @return bool
	 */
	private static function overlaps_finder( $r, $c, $version ) {
		$size = $version * 4 + 17;
		$finders = array( array( 3, 3 ), array( 3, $size - 4 ), array( $size - 4, 3 ) );
		foreach ( $finders as $f ) {
			if ( abs( $r - $f[0] ) <= 4 && abs( $c - $f[1] ) <= 4 ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param array<int, array<int, bool>> $locked Locked.
	 * @param int                          $size Size.
	 */
	private static function reserve_format( array &$locked, $size ) {
		for ( $i = 0; $i < 9; $i++ ) {
			$locked[8][ $i ] = true;
			$locked[ $i ][8] = true;
		}
		for ( $i = 0; $i < 8; $i++ ) {
			$locked[8][ $size - 1 - $i ] = true;
			$locked[ $size - 1 - $i ][8] = true;
		}
	}

	/**
	 * @param array<int, array<int, bool>> $locked Locked.
	 * @param int                          $size Size.
	 */
	private static function reserve_version( array &$locked, $size ) {
		for ( $i = 0; $i < 6; $i++ ) {
			for ( $j = 0; $j < 3; $j++ ) {
				$locked[ $i ][ $size - 11 + $j ]     = true;
				$locked[ $size - 11 + $j ][ $i ]     = true;
			}
		}
	}

	/**
	 * @param array<int, array<int, int>>  $grid Grid.
	 * @param array<int, array<int, bool>> $locked Locked.
	 * @param int[]                        $bits Data bits.
	 * @param int                          $size Size.
	 */
	private static function place_data( array &$grid, array $locked, array $bits, $size ) {
		$i      = 0;
		$n      = count( $bits );
		$up     = true;
		for ( $col = $size - 1; $col > 0; $col -= 2 ) {
			if ( 6 === $col ) {
				$col--;
			}
			for ( $row_i = 0; $row_i < $size; $row_i++ ) {
				$row = $up ? ( $size - 1 - $row_i ) : $row_i;
				for ( $k = 0; $k < 2; $k++ ) {
					$c = $col - $k;
					if ( $locked[ $row ][ $c ] ) {
						continue;
					}
					$grid[ $row ][ $c ] = ( $i < $n ) ? $bits[ $i ] : 0;
					$i++;
				}
			}
			$up = ! $up;
		}
	}

	/**
	 * @param array<int, array<int, int>>  $grid Grid.
	 * @param array<int, array<int, bool>> $locked Locked.
	 * @param int                          $mask Mask id.
	 * @param int                          $size Size.
	 * @return array<int, array<int, int>>
	 */
	private static function apply_mask( array $grid, array $locked, $mask, $size ) {
		$out = $grid;
		for ( $r = 0; $r < $size; $r++ ) {
			for ( $c = 0; $c < $size; $c++ ) {
				if ( $locked[ $r ][ $c ] ) {
					continue;
				}
				if ( self::mask_bit( $mask, $r, $c ) ) {
					$out[ $r ][ $c ] = $out[ $r ][ $c ] ? 0 : 1;
				}
			}
		}
		return $out;
	}

	/**
	 * @param int $mask Mask.
	 * @param int $r Row.
	 * @param int $c Col.
	 * @return bool
	 */
	private static function mask_bit( $mask, $r, $c ) {
		switch ( $mask ) {
			case 0:
				return 0 === ( ( $r + $c ) % 2 );
			case 1:
				return 0 === ( $r % 2 );
			case 2:
				return 0 === ( $c % 3 );
			case 3:
				return 0 === ( ( $r + $c ) % 3 );
			case 4:
				return 0 === ( ( (int) floor( $r / 2 ) + (int) floor( $c / 3 ) ) % 2 );
			case 5:
				return 0 === ( ( $r * $c ) % 2 + ( $r * $c ) % 3 );
			case 6:
				return 0 === ( ( ( $r * $c ) % 2 + ( $r * $c ) % 3 ) % 2 );
			case 7:
				return 0 === ( ( ( $r + $c ) % 2 + ( $r * $c ) % 3 ) % 2 );
		}
		return false;
	}

	/**
	 * @param array<int, array<int, int>> $grid Grid.
	 * @param int                         $mask Mask.
	 * @param int                         $size Size.
	 */
	private static function paint_format( array &$grid, $mask, $size ) {
		$bits = self::format_bits( $mask );
		$map  = array(
			array( 8, 0 ), array( 8, 1 ), array( 8, 2 ), array( 8, 3 ), array( 8, 4 ), array( 8, 5 ), array( 8, 7 ), array( 8, 8 ),
			array( 7, 8 ), array( 5, 8 ), array( 4, 8 ), array( 3, 8 ), array( 2, 8 ), array( 1, 8 ), array( 0, 8 ),
		);
		$map2 = array(
			array( $size - 1, 8 ), array( $size - 2, 8 ), array( $size - 3, 8 ), array( $size - 4, 8 ),
			array( $size - 5, 8 ), array( $size - 6, 8 ), array( $size - 7, 8 ),
			array( 8, $size - 8 ), array( 8, $size - 7 ), array( 8, $size - 6 ), array( 8, $size - 5 ),
			array( 8, $size - 4 ), array( 8, $size - 3 ), array( 8, $size - 2 ), array( 8, $size - 1 ),
		);
		for ( $i = 0; $i < 15; $i++ ) {
			$bit                       = $bits[ $i ];
			$grid[ $map[ $i ][0] ][ $map[ $i ][1] ]   = $bit;
			$grid[ $map2[ $i ][0] ][ $map2[ $i ][1] ] = $bit;
		}
	}

	/**
	 * @param int $mask Mask 0-7.
	 * @return int[] 15 bits, MSB first (bit 14 … bit 0).
	 */
	private static function format_bits( $mask ) {
		$data = ( self::ECC_M << 3 ) | $mask;
		$d    = $data << 10;
		$poly = 0x537;
		for ( $i = 14; $i >= 10; $i-- ) {
			if ( $d & ( 1 << $i ) ) {
				$d ^= $poly << ( $i - 10 );
			}
		}
		$bits_int = ( ( $data << 10 ) | $d ) ^ 0x5412;
		$out      = array();
		for ( $i = 14; $i >= 0; $i-- ) {
			$out[] = ( $bits_int >> $i ) & 1;
		}
		return $out;
	}

	/**
	 * @param array<int, array<int, int>> $grid Grid.
	 * @param int                         $version Version.
	 * @param int                         $size Size.
	 */
	private static function paint_version( array &$grid, $version, $size ) {
		$bits_int = self::version_bits( $version );
		$k        = 0;
		for ( $i = 0; $i < 6; $i++ ) {
			for ( $j = 0; $j < 3; $j++ ) {
				$bit = ( $bits_int >> $k ) & 1;
				$grid[ $i ][ $size - 11 + $j ] = $bit;
				$grid[ $size - 11 + $j ][ $i ] = $bit;
				$k++;
			}
		}
	}

	/**
	 * @param int $version Version.
	 * @return int 18-bit version info, LSB = bit 0 of BCH (placed first).
	 */
	private static function version_bits( $version ) {
		$d    = $version << 12;
		$poly = 0x1f25;
		for ( $i = 17; $i >= 12; $i-- ) {
			if ( $d & ( 1 << $i ) ) {
				$d ^= $poly << ( $i - 12 );
			}
		}
		return ( $version << 12 ) | $d;
	}

	/**
	 * @param array<int, array<int, int>> $grid Grid.
	 * @param int                         $size Size.
	 * @return int
	 */
	private static function penalty( array $grid, $size ) {
		$score = 0;
		for ( $r = 0; $r < $size; $r++ ) {
			$score += self::run_penalty_line( $grid[ $r ] );
			$col    = array();
			for ( $c = 0; $c < $size; $c++ ) {
				$col[] = $grid[ $c ][ $r ];
			}
			$score += self::run_penalty_line( $col );
		}
		for ( $r = 0; $r < $size - 1; $r++ ) {
			for ( $c = 0; $c < $size - 1; $c++ ) {
				if ( $grid[ $r ][ $c ] === $grid[ $r ][ $c + 1 ] && $grid[ $r ][ $c ] === $grid[ $r + 1 ][ $c ] && $grid[ $r ][ $c ] === $grid[ $r + 1 ][ $c + 1 ] ) {
					$score += 3;
				}
			}
		}
		$finder = array( 1, 0, 1, 1, 1, 0, 1 );
		for ( $r = 0; $r < $size; $r++ ) {
			$score += self::finder_like( $grid[ $r ], $finder );
			$col    = array();
			for ( $c = 0; $c < $size; $c++ ) {
				$col[] = $grid[ $c ][ $r ];
			}
			$score += self::finder_like( $col, $finder );
		}
		$dark = 0;
		foreach ( $grid as $row ) {
			$dark += array_sum( $row );
		}
		$percent = (int) ( ( $dark * 100 ) / ( $size * $size ) );
		$score  += (int) ( abs( $percent - 50 ) / 5 ) * 10;
		return $score;
	}

	/**
	 * @param int[] $line Line.
	 * @return int
	 */
	private static function run_penalty_line( array $line ) {
		$score = 0;
		$n     = count( $line );
		$run   = 1;
		for ( $i = 1; $i < $n; $i++ ) {
			if ( $line[ $i ] === $line[ $i - 1 ] ) {
				$run++;
			} else {
				if ( $run >= 5 ) {
					$score += 3 + ( $run - 5 );
				}
				$run = 1;
			}
		}
		if ( $run >= 5 ) {
			$score += 3 + ( $run - 5 );
		}
		return $score;
	}

	/**
	 * @param int[] $line Line.
	 * @param int[] $pat Pattern.
	 * @return int
	 */
	private static function finder_like( array $line, array $pat ) {
		$score = 0;
		$n     = count( $line );
		$p     = count( $pat );
		for ( $i = 0; $i <= $n - $p; $i++ ) {
			$ok = true;
			for ( $j = 0; $j < $p; $j++ ) {
				if ( $line[ $i + $j ] !== $pat[ $j ] ) {
					$ok = false;
					break;
				}
			}
			if ( ! $ok ) {
				continue;
			}
			$left  = ( $i >= 4 && 0 === $line[ $i - 1 ] && 0 === $line[ $i - 2 ] && 0 === $line[ $i - 3 ] && 0 === $line[ $i - 4 ] );
			$right = ( $i + $p + 3 < $n && 0 === $line[ $i + $p ] && 0 === $line[ $i + $p + 1 ] && 0 === $line[ $i + $p + 2 ] && 0 === $line[ $i + $p + 3 ] );
			if ( $left || $right ) {
				$score += 40;
			}
		}
		return $score;
	}
}
