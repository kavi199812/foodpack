<?php
/**
 * Pricing engine: quantity tiers (R) and logo printing cost (CR KE260801).
 *
 * Two-sided products (bags): ((S x NC) / Q) + ((NC x I) x 2) + R
 * One-sided products:        ((S x NC) / Q) + (NC x I) + R
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pricing maths and settings. The only place where prices are calculated; the product page JS mirrors it for display
 * and the cart recalculates through this class, so the server stays authoritative.
 */
class FP_Pricing {

	const TIERS_META = '_fp_tiers';
	const PRINT_META = '_fp_print_enabled';
	const SIDES_META = '_fp_print_sides';

	const SCREEN_META     = '_fp_screen_cost_override';
	const IMPRESSION_META = '_fp_impression_cost_override';

	/**
	 * A per-product override, or null when the product has none (blank field = use the global value).
	 *
	 * @param int    $product_id Parent product ID (0 = global only).
	 * @param string $meta_key   Override meta key.
	 * @return float|null
	 */
	private static function override( $product_id, $meta_key ) {
		if ( ! $product_id ) {
			return null;
		}
		$value = get_post_meta( $product_id, $meta_key, true );
		return ( '' === $value || ! is_numeric( $value ) ) ? null : max( 0.0, (float) $value );
	}

	/**
	 * Screen cost (S): the product's own value if set, otherwise the global one.
	 *
	 * @param int $product_id Parent product ID (0 = global).
	 * @return float
	 */
	public static function screen_cost( $product_id = 0 ) {
		$own = self::override( $product_id, self::SCREEN_META );
		return null !== $own ? $own : (float) get_option( 'fp_screen_cost', 1000 );
	}

	/**
	 * Impression cost (I): the product's own value if set, otherwise the global one.
	 *
	 * @param int $product_id Parent product ID (0 = global).
	 * @return float
	 */
	public static function impression_cost( $product_id = 0 ) {
		$own = self::override( $product_id, self::IMPRESSION_META );
		return null !== $own ? $own : (float) get_option( 'fp_impression_cost', 3 );
	}

	/**
	 * Multiplier applied to NC x I on two-sided products (the "x 2" in the CR formula).
	 *
	 * @return float
	 */
	public static function two_sided_multiplier() {
		return (float) get_option( 'fp_two_sided_multiplier', 2 );
	}

	/**
	 * Highest number of printing colours that can be priced.
	 *
	 * @return int
	 */
	public static function max_colors() {
		return max( 1, (int) get_option( 'fp_max_colors', 4 ) );
	}

	/**
	 * Does this product print on two sides (impression cost multiplied)? Set per product; one side by default.
	 *
	 * @param int $product_id Parent product ID.
	 * @return bool
	 */
	public static function two_sided( $product_id ) {
		return '2' === (string) get_post_meta( $product_id, self::SIDES_META, true );
	}

	/**
	 * Does this product offer logo printing?
	 *
	 * @param int $product_id Parent product ID.
	 * @return bool
	 */
	public static function print_enabled( $product_id ) {
		return 'yes' === get_post_meta( $product_id, self::PRINT_META, true );
	}

	/**
	 * Quantity tiers of a product, ascending by min quantity. Each: min, max (0 = open ended), pct (% off tier-1 price).
	 *
	 * @param int $product_id Parent product ID.
	 * @return array[]
	 */
	public static function tiers( $product_id ) {
		$raw   = get_post_meta( $product_id, self::TIERS_META, true );
		$tiers = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		if ( ! is_array( $tiers ) ) {
			return array();
		}
		$out = array();
		foreach ( $tiers as $tier ) {
			if ( ! isset( $tier['min'], $tier['pct'] ) ) {
				continue;
			}
			$out[] = array(
				'min' => max( 1, (int) $tier['min'] ),
				'max' => isset( $tier['max'] ) ? (int) $tier['max'] : 0,
				'pct' => min( 100, max( 0, (float) $tier['pct'] ) ),
			);
		}
		usort(
			$out,
			static function ( $a, $b ) {
				return $a['min'] <=> $b['min'];
			}
		);
		return $out;
	}

	/**
	 * Discount percentage for a quantity: the tier with the highest min that does not exceed it.
	 *
	 * @param array $tiers Tiers from self::tiers().
	 * @param int   $qty   Quantity.
	 * @return float
	 */
	public static function tier_pct( array $tiers, $qty ) {
		$pct = 0.0;
		foreach ( $tiers as $tier ) {
			if ( $qty >= $tier['min'] ) {
				$pct = $tier['pct'];
			}
		}
		return $pct;
	}

	/**
	 * R: unit price after the quantity discount.
	 *
	 * @param float $base_price Tier-1 unit price of the selected variation.
	 * @param array $tiers      Tiers.
	 * @param int   $qty        Quantity.
	 * @return float
	 */
	public static function tier_unit_price( $base_price, array $tiers, $qty ) {
		return round( $base_price * ( 1 - self::tier_pct( $tiers, $qty ) / 100 ), 2 );
	}

	/**
	 * Printing cost added to each unit.
	 *
	 * @param int   $colors     NC.
	 * @param int   $qty        Q.
	 * @param bool  $two_sided  Two-sided printing (impression multiplier).
	 * @param int   $product_id Parent product ID, for per-product S / I.
	 * @return float
	 */
	public static function print_cost_per_unit( $colors, $qty, $two_sided, $product_id = 0 ) {
		if ( $colors < 1 || $qty < 1 ) {
			return 0.0;
		}
		$mult = $two_sided ? self::two_sided_multiplier() : 1;
		return ( self::screen_cost( $product_id ) * $colors ) / $qty + ( $colors * self::impression_cost( $product_id ) ) * $mult;
	}

	/**
	 * Final unit price: R plus printing, rounded to 2 decimals (rounding rule to be confirmed with the client).
	 *
	 * @param float $r         R.
	 * @param int   $colors    NC (0 = no logo).
	 * @param int   $qty       Q.
	 * @param bool  $two_sided Two-sided printing (impression multiplier).
	 * @param int   $product_id Parent product ID, for per-product S / I.
	 * @return float
	 */
	public static function unit_price( $r, $colors, $qty, $two_sided, $product_id = 0 ) {
		return round( $r + self::print_cost_per_unit( $colors, $qty, $two_sided, $product_id ), 2 );
	}

	/**
	 * Everything the product page script needs; kept in one place so JS and PHP cannot drift apart.
	 *
	 * @param WC_Product $product Parent product.
	 * @return array
	 */
	public static function front_config( $product ) {
		$id = $product->get_id();
		return array(
			'productId' => $id,
			'tiers'     => self::tiers( $id ),
			'printable' => self::print_enabled( $id ),
			'twoSided'  => self::two_sided( $id ),
			'S'         => self::screen_cost( $id ),
			'I'         => self::impression_cost( $id ),
			'mult'      => self::two_sided_multiplier(),
			'maxColors' => self::max_colors(),
		);
	}
}
