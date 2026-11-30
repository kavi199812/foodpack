<?php
/**
 * Currency display: LKR shown as "Rs 33.00" to match the approved design.
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Currency tweaks.
 */
class FP_Currency {

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_filter( 'woocommerce_currency_symbol', array( __CLASS__, 'symbol' ), 10, 2 );
		add_filter( 'woocommerce_price_format', array( __CLASS__, 'price_format' ), 10, 2 );
	}

	/**
	 * Use "Rs" for Sri Lankan rupee.
	 *
	 * @param string $symbol   Currency symbol.
	 * @param string $currency Currency code.
	 * @return string
	 */
	public static function symbol( $symbol, $currency ) {
		return 'LKR' === $currency ? 'Rs' : $symbol;
	}

	/**
	 * "Rs 33.00" (symbol, space, amount).
	 *
	 * @param string $format   Price format.
	 * @param string $position Currency position option.
	 * @return string
	 */
	public static function price_format( $format, $position ) {
		if ( 'LKR' === get_woocommerce_currency() ) {
			return '%1$s&nbsp;%2$s';
		}
		return $format;
	}
}
