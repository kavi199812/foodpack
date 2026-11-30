<?php
/**
 * Deterministic logo colour counter for print pricing (no AI).
 *
 * Printing rules this implements:
 *  - Transparent pixels and white canvas/background are empty/unprinted (no white underbase; CMYK printing only).
 *  - 1 to cap distinct solid colours are priced as that many spot colours.
 *  - More than cap colours or photographic artwork is priced as the full-colour process at the cap (4 = CMYK).
 *  - Anti-aliasing and JPEG artefacts must not create extra colours: shades are clustered in Lab space and shades
 *    that lie on the line between two stronger colours or against the white canvas are discarded.
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Counts the print colours of a logo.
 */
class FP_Logo_Detector {

	/** Longest side (px) the raster is scaled down to before analysis. */
	const MAX_SIDE = 300;
	/** GD alpha (0 opaque .. 127 transparent) above which a pixel counts as empty. */
	const ALPHA_EMPTY = 64;
	/** Lab distance (deltaE) under which two shades are the same ink. */
	const MERGE_DELTA = 14.0;
	/** Lab distance from the line between two inks within which a shade is an edge blend. */
	const BLEND_TOLERANCE = 10.0;
	/** A colour covering less than this share of the artwork is noise. */
	const MIN_SHARE = 0.01;
	/** Side (px) of the small copy used to measure gradients (averaging removes JPEG noise). */
	const SMOOTH_SIDE = 64;
	/** Share of "soft" neighbouring pixel pairs above which the artwork is a gradient / photo. */
	const SMOOTH_LIMIT = 0.12;

	/**
	 * Analyse a logo file.
	 *
	 * @param string $path File path.
	 * @param string $ext  Lower-case extension (png, jpg, jpeg, gif, webp, svg).
	 * @param int    $cap  Highest colour tier that can be priced (the full-colour process tier, default 4 = CMYK).
	 * @return array{count:int,found:int,hex:string[],confidence:string,reason:string,process:bool}
	 *               count: tier to price (1..cap); found: distinct inks seen; process: priced as full colour;
	 *               reason: '' | 'full_colour' | 'none' | 'unreadable'.
	 */
	public static function detect( $path, $ext, $cap ) {
		$cap    = max( 2, (int) $cap );
		$result = 'svg' === $ext ? self::detect_svg( $path ) : self::detect_raster( $path );

		$inks     = $result['inks'];
		$found    = count( $inks );
		$gradient = $result['gradient'];
		$hex      = array_slice( array_map( array( __CLASS__, 'to_hex' ), $inks ), 0, 8 );

		if ( 'unreadable' === $result['error'] ) {
			return self::outcome( 0, 0, array(), 'low', 'unreadable', false );
		}
		if ( 0 === $found && ! $gradient ) {
			return self::outcome( 0, 0, array(), 'low', 'none', false ); // Fully transparent / empty.
		}
		if ( $found > $cap || ( $gradient && $found > 3 ) ) {
			return self::outcome( $cap, $found, $hex, 'high', 'full_colour', true );
		}
		return self::outcome( $found, $found, $hex, 'high', '', false );
	}

	/**
	 * Result array.
	 *
	 * @param int      $count      Tier.
	 * @param int      $found      Inks found.
	 * @param string[] $hex        Sample colours.
	 * @param string   $confidence high|low.
	 * @param string   $reason     Reason code.
	 * @param bool     $process    Full-colour process.
	 * @return array
	 */
	private static function outcome( $count, $found, $hex, $confidence, $reason, $process ) {
		return array(
			'count'      => $count,
			'found'      => $found,
			'hex'        => $hex,
			'confidence' => $confidence,
			'reason'     => $reason,
			'process'    => $process,
		);
	}

	/**
	 * Raster logos (GD): inks, gradient flag.
	 *
	 * @param string $path File path.
	 * @return array{inks:array[],gradient:bool,error:string}
	 */
	private static function detect_raster( $path ) {
		$fail = array(
			'inks'     => array(),
			'gradient' => false,
			'error'    => 'unreadable',
		);
		if ( ! function_exists( 'imagecreatefromstring' ) ) {
			return $fail;
		}
		$data = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$src  = $data ? @imagecreatefromstring( $data ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! $src ) {
			return $fail;
		}

		$w0 = imagesx( $src );
		$h0 = imagesy( $src );
		$k  = min( 1, self::MAX_SIDE / max( $w0, $h0 ) );
		$w  = max( 1, (int) round( $w0 * $k ) );
		$h  = max( 1, (int) round( $h0 * $k ) );
		$im = imagecreatetruecolor( $w, $h );
		imagealphablending( $im, false );
		imagesavealpha( $im, true );
		imagefill( $im, 0, 0, imagecolorallocatealpha( $im, 0, 0, 0, 127 ) );
		imagecopyresampled( $im, $src, 0, 0, 0, 0, $w, $h, $w0, $h0 );
		imagedestroy( $src );

		// Histogram of opaque pixels (32 levels per channel), excluding white canvas (no white underbase).
		$bins   = array(); // key => [n, r, g, b] sums.
		$opaque = 0;
		for ( $y = 0; $y < $h; $y++ ) {
			for ( $x = 0; $x < $w; $x++ ) {
				$c = imagecolorat( $im, $x, $y );
				if ( ( ( $c >> 24 ) & 127 ) > self::ALPHA_EMPTY ) {
					continue; // Transparent: empty canvas.
				}
				$r = ( $c >> 16 ) & 255;
				$g = ( $c >> 8 ) & 255;
				$b = $c & 255;
				if ( $r >= 240 && $g >= 240 && $b >= 240 ) {
					continue; // Near-white: unprinted canvas (no white underbase in CMYK).
				}
				$key = ( ( $r >> 3 ) << 10 ) | ( ( $g >> 3 ) << 5 ) | ( $b >> 3 );
				if ( ! isset( $bins[ $key ] ) ) {
					$bins[ $key ] = array( 0, 0, 0, 0 );
				}
				++$bins[ $key ][0];
				$bins[ $key ][1] += $r;
				$bins[ $key ][2] += $g;
				$bins[ $key ][3] += $b;
				++$opaque;
			}
		}
		$gradient = $opaque > 0 && self::smooth_ratio( $im, $w, $h ) > self::SMOOTH_LIMIT;
		imagedestroy( $im );

		if ( 0 === $opaque ) {
			return array(
				'inks'     => array(),
				'gradient' => false,
				'error'    => '',
			);
		}

		return array(
			'inks'     => self::inks_from_bins( $bins, $opaque ),
			'gradient' => $gradient,
			'error'    => '',
		);
	}

	/**
	 * Share of neighbouring opaque pixel pairs with a soft (not flat, not hard-edged) colour change, measured on a small
	 * averaged copy: ~0 for flat artwork, high for gradients and photographs.
	 *
	 * @param GdImage $im Image (alpha channel kept).
	 * @param int     $w  Width.
	 * @param int     $h  Height.
	 * @return float
	 */
	private static function smooth_ratio( $im, $w, $h ) {
		$k  = min( 1, self::SMOOTH_SIDE / max( $w, $h ) );
		$sw = max( 2, (int) round( $w * $k ) );
		$sh = max( 2, (int) round( $h * $k ) );
		$sm = imagecreatetruecolor( $sw, $sh );
		imagealphablending( $sm, false );
		imagesavealpha( $sm, true );
		imagefill( $sm, 0, 0, imagecolorallocatealpha( $sm, 0, 0, 0, 127 ) );
		imagecopyresampled( $sm, $im, 0, 0, 0, 0, $sw, $sh, $w, $h );

		$labs  = array();
		$soft  = 0;
		$pairs = 0;
		for ( $y = 0; $y < $sh; $y++ ) {
			for ( $x = 0; $x < $sw; $x++ ) {
				$c = imagecolorat( $sm, $x, $y );
				if ( ( ( $c >> 24 ) & 127 ) > self::ALPHA_EMPTY ) {
					continue;
				}
				$r = ( $c >> 16 ) & 255;
				$g = ( $c >> 8 ) & 255;
				$b = $c & 255;
				if ( $r >= 240 && $g >= 240 && $b >= 240 ) {
					continue; // Skip white background in gradient analysis.
				}
				$labs[ $y ][ $x ] = self::lab( $r, $g, $b );
				foreach ( array( array( $x - 1, $y ), array( $x, $y - 1 ) ) as $n ) {
					if ( ! isset( $labs[ $n[1] ][ $n[0] ] ) ) {
						continue;
					}
					++$pairs;
					$d = self::delta( $labs[ $y ][ $x ], $labs[ $n[1] ][ $n[0] ] );
					if ( $d > 0.8 && $d < 8 ) {
						++$soft;
					}
				}
			}
		}
		imagedestroy( $sm );
		return $pairs > 0 ? $soft / $pairs : 0.0;
	}

	/**
	 * Cluster histogram bins into inks and drop noise and edge blends.
	 *
	 * @param array $bins   key => [count, sumR, sumG, sumB].
	 * @param int   $opaque Number of opaque pixels.
	 * @return array[] Inks, strongest first: [r, g, b, share, lab].
	 */
	private static function inks_from_bins( array $bins, $opaque ) {
		uasort(
			$bins,
			static function ( $a, $b ) {
				return $b[0] <=> $a[0];
			}
		);

		// Greedy clustering, strongest bins first so real inks seed the clusters.
		$clusters = array();
		foreach ( $bins as $bin ) {
			$r   = $bin[1] / $bin[0];
			$g   = $bin[2] / $bin[0];
			$b   = $bin[3] / $bin[0];
			$lab = self::lab( $r, $g, $b );
			$hit = -1;
			$min = self::MERGE_DELTA;
			foreach ( $clusters as $i => $cl ) {
				$d = self::delta( $lab, $cl['lab'] );
				if ( $d < $min ) {
					$min = $d;
					$hit = $i;
				}
			}
			if ( $hit < 0 ) {
				$clusters[] = array(
					'n'   => $bin[0],
					'sum' => array( $bin[1], $bin[2], $bin[3] ),
					'lab' => $lab,
				);
			} else {
				$cl             = &$clusters[ $hit ];
				$cl['n']       += $bin[0];
				$cl['sum'][0]  += $bin[1];
				$cl['sum'][1]  += $bin[2];
				$cl['sum'][2]  += $bin[3];
				$cl['lab']      = self::lab( $cl['sum'][0] / $cl['n'], $cl['sum'][1] / $cl['n'], $cl['sum'][2] / $cl['n'] );
				unset( $cl );
			}
		}

		$cands = array();
		foreach ( $clusters as $cl ) {
			$share = $cl['n'] / $opaque;
			if ( $share >= self::MIN_SHARE ) {
				$cands[] = array(
					'r'     => (int) round( $cl['sum'][0] / $cl['n'] ),
					'g'     => (int) round( $cl['sum'][1] / $cl['n'] ),
					'b'     => (int) round( $cl['sum'][2] / $cl['n'] ),
					'share' => $share,
					'lab'   => $cl['lab'],
				);
			}
		}
		usort(
			$cands,
			static function ( $a, $b ) {
				return $b['share'] <=> $a['share'];
			}
		);

		// An edge blend sits on the line between two stronger inks (or against the white canvas): drop it.
		$whiteLab = self::lab( 255, 255, 255 );
		$inks     = array();
		foreach ( $cands as $i => $c ) {
			$blend = false;
			for ( $a = 0; $a < $i && ! $blend; $a++ ) {
				for ( $b = $a + 1; $b < $i; $b++ ) {
					if ( self::is_blend( $c['lab'], $cands[ $a ]['lab'], $cands[ $b ]['lab'] ) ) {
						$blend = true;
						break;
					}
				}
				// Also check if the candidate is an anti-aliasing blend between an ink and the white background
				if ( ! $blend && self::is_blend( $c['lab'], $cands[ $a ]['lab'], $whiteLab ) ) {
					$blend = true;
					break;
				}
			}
			if ( ! $blend ) {
				$inks[] = $c;
			}
		}
		return $inks;
	}

	/**
	 * Is colour $c a mix of $a and $b (anti-aliasing / compression blend)?
	 *
	 * @param float[] $c Lab.
	 * @param float[] $a Lab.
	 * @param float[] $b Lab.
	 * @return bool
	 */
	private static function is_blend( array $c, array $a, array $b ) {
		$ab  = array( $b[0] - $a[0], $b[1] - $a[1], $b[2] - $a[2] );
		$len = $ab[0] * $ab[0] + $ab[1] * $ab[1] + $ab[2] * $ab[2];
		if ( $len < 1 ) {
			return false;
		}
		$t = ( ( $c[0] - $a[0] ) * $ab[0] + ( $c[1] - $a[1] ) * $ab[1] + ( $c[2] - $a[2] ) * $ab[2] ) / $len;
		if ( $t < 0.05 || $t > 0.95 ) {
			return false;
		}
		$p = array( $a[0] + $t * $ab[0], $a[1] + $t * $ab[1], $a[2] + $t * $ab[2] );
		return self::delta( $c, $p ) < self::BLEND_TOLERANCE;
	}

	/**
	 * SVG logos: every painted fill / stroke is an ink (white included); gradients mean full colour.
	 *
	 * @param string $path File path.
	 * @return array{inks:array[],gradient:bool,error:string}
	 */
	private static function detect_svg( $path ) {
		$fail = array(
			'inks'     => array(),
			'gradient' => false,
			'error'    => 'unreadable',
		);
		$xml  = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! $xml || ! class_exists( 'DOMDocument' ) ) {
			return $fail;
		}
		$dom  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$ok   = $dom->loadXML( $xml, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		if ( ! $ok || ! $dom->documentElement ) {
			return $fail;
		}

		$gradient = false;
		$paints   = array();
		$shapes   = array( 'path', 'rect', 'circle', 'ellipse', 'polygon', 'polyline', 'line', 'text' );
		foreach ( $dom->getElementsByTagName( '*' ) as $el ) {
			$tag = $el->localName;
			if ( in_array( $tag, array( 'linearGradient', 'radialGradient' ), true ) ) {
				$gradient = true;
			}
			if ( ! in_array( $tag, $shapes, true ) ) {
				continue;
			}
			foreach ( array( self::svg_paint( $el, 'fill', 'black' ), self::svg_paint( $el, 'stroke', 'none' ) ) as $paint ) {
				if ( 'gradient' === $paint ) {
					$gradient = true;
				} elseif ( null !== $paint ) {
					$paints[] = $paint;
				}
			}
		}

		// Cluster the paints; share = how many shapes use the ink.
		$inks = array();
		foreach ( $paints as $p ) {
			if ( $p[0] >= 240 && $p[1] >= 240 && $p[2] >= 240 ) {
				continue; // White canvas / unprinted.
			}
			$lab = self::lab( $p[0], $p[1], $p[2] );
			$hit = -1;
			foreach ( $inks as $i => $ink ) {
				if ( self::delta( $lab, $ink['lab'] ) < self::MERGE_DELTA ) {
					$hit = $i;
					break;
				}
			}
			if ( $hit < 0 ) {
				$inks[] = array(
					'r'     => $p[0],
					'g'     => $p[1],
					'b'     => $p[2],
					'share' => 1,
					'lab'   => $lab,
				);
			} else {
				++$inks[ $hit ]['share'];
			}
		}
		usort(
			$inks,
			static function ( $a, $b ) {
				return $b['share'] <=> $a['share'];
			}
		);
		return array(
			'inks'     => $inks,
			'gradient' => $gradient,
			'error'    => '',
		);
	}

	/**
	 * Effective paint of an SVG element, inheriting from its ancestors.
	 *
	 * @param DOMElement $el      Element.
	 * @param string     $prop    fill or stroke.
	 * @param string     $default Value when nothing is set.
	 * @return array|string|null [r,g,b], 'gradient' or null (none / unknown).
	 */
	private static function svg_paint( DOMElement $el, $prop, $default ) {
		$node  = $el;
		$value = '';
		while ( $node instanceof DOMElement ) {
			$value = '';
			if ( $node->hasAttribute( 'style' ) && preg_match( '/(?:^|;)\s*' . $prop . '\s*:\s*([^;]+)/i', $node->getAttribute( 'style' ), $m ) ) {
				$value = trim( $m[1] );
			} elseif ( $node->hasAttribute( $prop ) ) {
				$value = trim( $node->getAttribute( $prop ) );
			}
			if ( '' !== $value && 'inherit' !== strtolower( $value ) ) {
				break;
			}
			$value = '';
			$node  = $node->parentNode;
		}
		if ( '' === $value ) {
			$value = $default;
		}
		$value = strtolower( $value );
		if ( 'none' === $value || 'transparent' === $value || 'currentcolor' === $value ) {
			return null;
		}
		if ( 0 === strpos( $value, 'url(' ) ) {
			return 'gradient';
		}
		return self::parse_colour( $value );
	}

	/**
	 * Parse #rgb, #rrggbb, rgb() and the few named colours logos use.
	 *
	 * @param string $value CSS colour.
	 * @return int[]|null
	 */
	private static function parse_colour( $value ) {
		$named = array(
			'black'  => array( 0, 0, 0 ),
			'white'  => array( 255, 255, 255 ),
			'red'    => array( 255, 0, 0 ),
			'green'  => array( 0, 128, 0 ),
			'blue'   => array( 0, 0, 255 ),
			'yellow' => array( 255, 255, 0 ),
			'orange' => array( 255, 165, 0 ),
			'gray'   => array( 128, 128, 128 ),
			'grey'   => array( 128, 128, 128 ),
		);
		if ( isset( $named[ $value ] ) ) {
			return $named[ $value ];
		}
		if ( preg_match( '/^#([0-9a-f]{3})$/', $value, $m ) ) {
			return array( hexdec( $m[1][0] . $m[1][0] ), hexdec( $m[1][1] . $m[1][1] ), hexdec( $m[1][2] . $m[1][2] ) );
		}
		if ( preg_match( '/^#([0-9a-f]{6})/', $value, $m ) ) {
			return array( hexdec( substr( $m[1], 0, 2 ) ), hexdec( substr( $m[1], 2, 2 ) ), hexdec( substr( $m[1], 4, 2 ) ) );
		}
		if ( preg_match( '/^rgb\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/', $value, $m ) ) {
			return array( min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
		}
		return null;
	}

	/**
	 * Ink as #rrggbb.
	 *
	 * @param array $ink Ink with r, g, b.
	 * @return string
	 */
	private static function to_hex( array $ink ) {
		return sprintf( '#%02x%02x%02x', $ink['r'], $ink['g'], $ink['b'] );
	}

	/**
	 * sRGB to CIE Lab (D65).
	 *
	 * @param float $r Red 0-255.
	 * @param float $g Green 0-255.
	 * @param float $b Blue 0-255.
	 * @return float[]
	 */
	private static function lab( $r, $g, $b ) {
		$lin = static function ( $c ) {
			$c /= 255;
			return $c <= 0.04045 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		};
		$r   = $lin( $r );
		$g   = $lin( $g );
		$b   = $lin( $b );
		$x   = ( $r * 0.4124 + $g * 0.3576 + $b * 0.1805 ) / 0.95047;
		$y   = $r * 0.2126 + $g * 0.7152 + $b * 0.0722;
		$z   = ( $r * 0.0193 + $g * 0.1192 + $b * 0.9505 ) / 1.08883;
		$f   = static function ( $v ) {
			return $v > 0.008856 ? pow( $v, 1 / 3 ) : 7.787 * $v + 16 / 116;
		};
		$x   = $f( $x );
		$y   = $f( $y );
		$z   = $f( $z );
		return array( 116 * $y - 16, 500 * ( $x - $y ), 200 * ( $y - $z ) );
	}

	/**
	 * Euclidean distance between two Lab colours (deltaE 76).
	 *
	 * @param float[] $a Lab.
	 * @param float[] $b Lab.
	 * @return float
	 */
	private static function delta( array $a, array $b ) {
		return sqrt( ( $a[0] - $b[0] ) ** 2 + ( $a[1] - $b[1] ) ** 2 + ( $a[2] - $b[2] ) ** 2 );
	}
}
