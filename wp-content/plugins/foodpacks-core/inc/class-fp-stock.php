<?php
/**
 * Stock handling on the product page: the quantity in stock is never displayed. A customer who asks for more than we
 * have gets a red notice with what is available and a WhatsApp enquiry button when they press "Add to cart".
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Over-stock enquiries.
 */
class FP_Stock {

	const WHATSAPP_OPTION = 'fp_whatsapp_number';

	/**
	 * Hook everything.
	 */
	public static function init() {
		// WooCommerce caps the quantity box at the stock level, which would stop the form before our notice can show.
		add_filter( 'woocommerce_available_variation', array( __CLASS__, 'variation_data' ), 20, 3 );
		add_filter( 'woocommerce_quantity_input_args', array( __CLASS__, 'quantity_args' ), 20, 2 );
		add_action( 'woocommerce_after_add_to_cart_button', array( __CLASS__, 'alert_markup' ), 20 );
	}

	/**
	 * WhatsApp number in international format without "+" (wa.me style). A leading 0 is read as Sri Lanka (94).
	 *
	 * @return string
	 */
	public static function whatsapp_number() {
		$digits = preg_replace( '/\D+/', '', (string) get_option( self::WHATSAPP_OPTION, '0771247849' ) );
		if ( 0 === strpos( $digits, '0' ) ) {
			$digits = '94' . substr( $digits, 1 );
		}
		return $digits;
	}

	/**
	 * Stock available for a purchasable product, or null when stock is not limited.
	 *
	 * @param WC_Product $product Product or variation.
	 * @return int|null
	 */
	public static function available( $product ) {
		if ( ! $product->managing_stock() || $product->backorders_allowed() ) {
			return null;
		}
		return max( 0, (int) $product->get_stock_quantity() );
	}

	/**
	 * Keep the stock level for our script, and lift WooCommerce's cap on the quantity box.
	 *
	 * @param array                $data      Variation data for the form.
	 * @param WC_Product_Variable  $product   Parent.
	 * @param WC_Product_Variation $variation Variation.
	 * @return array
	 */
	public static function variation_data( $data, $product, $variation ) {
		$data['fp_max_qty'] = self::available( $variation );
		$data['max_qty']    = '';
		$data['min_qty']    = 0;
		return $data;
	}

	/**
	 * Quantity box on the single product page: allow 0 to any quantity.
	 *
	 * @param array      $args    Input args.
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public static function quantity_args( $args, $product ) {
		if ( is_product() && $product && get_queried_object_id() === $product->get_id() ) {
			$args['max_value'] = '';
			$args['min_value'] = 0;
		}
		return $args;
	}

	/**
	 * Container the script fills with the red notice and the WhatsApp button.
	 */
	public static function alert_markup() {
		if ( is_product() ) {
			echo '<div class="fp-stock-alert" data-fp-stock-alert hidden></div>';
		}
	}

	/**
	 * Data for the product page script.
	 *
	 * @param WC_Product $product Parent product.
	 * @return array
	 */
	public static function front_config( $product ) {
		return array(
			'name'    => $product->get_name(),
			'number'  => self::whatsapp_number(),
			'maxQty'  => $product->is_type( 'variable' ) ? null : self::available( $product ),
		);
	}
}
