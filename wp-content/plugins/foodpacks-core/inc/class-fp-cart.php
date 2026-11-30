<?php
/**
 * Cart and order integration: validates the logo request, prices every cart line on the server and stores the
 * pricing snapshot on the order.
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart pricing.
 */
class FP_Cart {

	/** @var array<int,float> Per-request cache of catalogue (tier-1) prices. */
	private static $base_cache = array();

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate' ), 10, 3 );
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'cart_item_data' ), 10, 2 );
		// After Woodmart's own price rules (priority 10); we always price from the catalogue price, never compound.
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'price_lines' ), 99 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_item_meta' ), 10, 3 );
		add_filter( 'woocommerce_loop_add_to_cart_link', array( __CLASS__, 'loop_button' ), 20, 2 );
	}

	/**
	 * Parse and verify the logo fields posted with add-to-cart.
	 *
	 * @param int $product_id Parent product ID.
	 * @return array|WP_Error|null null = customer did not ask for printing.
	 */
	private static function read_request( $product_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies add-to-cart requests; values are validated below.
		if ( empty( $_POST['fp_print'] ) || '1' !== $_POST['fp_print'] ) {
			return null;
		}
		if ( ! FP_Pricing::print_enabled( $product_id ) ) {
			return new WP_Error( 'fp_print', __( 'Logo printing is not available for this product.', 'foodpacks-core' ) );
		}
		$token  = isset( $_POST['fp_logo_token'] ) ? sanitize_text_field( wp_unslash( $_POST['fp_logo_token'] ) ) : '';
		$colors = isset( $_POST['fp_logo_colors'] ) ? absint( $_POST['fp_logo_colors'] ) : 0;
		// phpcs:enable

		$record = FP_Logo::get( $token );
		if ( ! $record ) {
			return new WP_Error( 'fp_logo', __( 'Please upload your logo and confirm the number of colours before adding to the cart.', 'foodpacks-core' ) );
		}
		if ( $colors < 1 || $colors > FP_Pricing::max_colors() ) {
			return new WP_Error( 'fp_colors', __( 'Please confirm the number of printing colours.', 'foodpacks-core' ) );
		}
		// Reliable detection: the customer confirms the detected number, they do not pick their own.
		if ( 'high' === $record['confidence'] && $colors !== (int) $record['detected'] ) {
			return new WP_Error( 'fp_colors', __( 'The confirmed colours do not match your logo. Please upload it again.', 'foodpacks-core' ) );
		}
		return array(
			'token'    => $token,
			'colors'   => $colors,
			'detected' => (int) $record['detected'],
			'process'  => ! empty( $record['process'] ),
			'manual'   => 'high' !== $record['confidence'],
		);
	}

	/**
	 * Reject add-to-cart with invalid logo data.
	 *
	 * @param bool $passed     Validation so far.
	 * @param int  $product_id Product ID.
	 * @param int  $quantity   Quantity.
	 * @return bool
	 */
	public static function validate( $passed, $product_id, $quantity = 1 ) {
		$request = self::read_request( (int) $product_id );
		if ( is_wp_error( $request ) ) {
			wc_add_notice( $request->get_error_message(), 'error' );
			return false;
		}
		return $passed;
	}

	/**
	 * Attach the verified logo data to the cart line. Different logos / colour counts become separate lines.
	 *
	 * @param array $data       Cart item data.
	 * @param int   $product_id Product ID.
	 * @return array
	 */
	public static function cart_item_data( $data, $product_id ) {
		$request = self::read_request( (int) $product_id );
		if ( is_array( $request ) ) {
			$data['fp_print'] = $request;
		}
		return $data;
	}

	/**
	 * Catalogue price (tier-1 unit price) of a product or variation, independent of anything set on the cart object.
	 *
	 * @param WC_Product $product Cart product.
	 * @return float
	 */
	private static function base_price( $product ) {
		$id = $product->get_id();
		if ( ! isset( self::$base_cache[ $id ] ) ) {
			$fresh                   = wc_get_product( $id );
			self::$base_cache[ $id ] = $fresh ? (float) $fresh->get_price( 'edit' ) : (float) $product->get_price( 'edit' );
		}
		return self::$base_cache[ $id ];
	}

	/**
	 * Price a cart line: R from the quantity tier, plus printing when a logo was confirmed.
	 *
	 * @param array $item Cart item.
	 * @return array|null R, unit price, colours, two-sided flag; null if this plugin does not price the line.
	 */
	public static function line_pricing( array $item ) {
		$product_id = (int) $item['product_id'];
		$tiers      = FP_Pricing::tiers( $product_id );
		$print      = isset( $item['fp_print'] ) ? $item['fp_print'] : null;
		if ( ! $tiers && ! $print ) {
			return null;
		}
		$qty       = max( 1, (int) $item['quantity'] );
		$r         = FP_Pricing::tier_unit_price( self::base_price( $item['data'] ), $tiers, $qty );
		$colors    = $print ? (int) $print['colors'] : 0;
		$two_sided = FP_Pricing::two_sided( $product_id );
		return array(
			'R'         => $r,
			'unit'      => FP_Pricing::unit_price( $r, $colors, $qty, $two_sided, $product_id ),
			'colors'    => $colors,
			'two_sided' => $two_sided,
		);
	}

	/**
	 * Set every priced line's unit price.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function price_lines( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			$pricing = self::line_pricing( $item );
			if ( $pricing ) {
				$item['data']->set_price( $pricing['unit'] );
			}
		}
	}

	/**
	 * Show the printing details under the product name in cart, mini cart and checkout.
	 *
	 * @param array $data Item data.
	 * @param array $item Cart item.
	 * @return array
	 */
	public static function item_data( $data, $item ) {
		if ( empty( $item['fp_print'] ) ) {
			return $data;
		}
		$record = FP_Logo::get( $item['fp_print']['token'] );
		$data[] = array(
			'key'   => __( 'Logo printing', 'foodpacks-core' ),
			/* translators: %d: number of printing colours */
			'value' => self::colours_label( $item['fp_print'] ),
		);
		if ( $record ) {
			$data[] = array(
				'key'   => __( 'Logo file', 'foodpacks-core' ),
				'value' => $record['orig_name'],
			);
		}
		return $data;
	}

	/**
	 * Order line snapshot: the logo, the colour counts and the exact inputs of the price. Later changes to S, I or the
	 * tiers must not alter existing orders.
	 *
	 * @param WC_Order_Item_Product $order_item Order item.
	 * @param string                $cart_key   Cart item key.
	 * @param array                 $values     Cart item.
	 */
	public static function order_item_meta( $order_item, $cart_key, $values ) {
		$pricing = self::line_pricing( $values );
		if ( ! $pricing ) {
			return;
		}
		$order_item->add_meta_data( '_fp_unit_price_r', $pricing['R'], true );
		$order_item->add_meta_data( '_fp_unit_price_final', $pricing['unit'], true );

		if ( empty( $values['fp_print'] ) ) {
			return;
		}
		$print  = $values['fp_print'];
		$record = FP_Logo::get( $print['token'] );

		$order_item->add_meta_data( __( 'Logo printing', 'foodpacks-core' ), self::colours_label( $print ), true );
		$order_item->add_meta_data( '_fp_logo_full_colour', ! empty( $print['process'] ) ? 'yes' : 'no', true );
		if ( $record ) {
			$order_item->add_meta_data( __( 'Logo file', 'foodpacks-core' ), FP_Logo::url( $record ), true );
		}
		$order_item->add_meta_data( '_fp_logo_token', $print['token'], true );
		$order_item->add_meta_data( '_fp_logo_colors_detected', $print['detected'], true );
		$order_item->add_meta_data( '_fp_logo_colors_confirmed', $print['colors'], true );
		$order_item->add_meta_data( '_fp_logo_colors_manual', $print['manual'] ? 'yes' : 'no', true );
		$order_item->add_meta_data( '_fp_screen_cost', FP_Pricing::screen_cost( (int) $values['product_id'] ), true );
		$order_item->add_meta_data( '_fp_impression_cost', FP_Pricing::impression_cost( (int) $values['product_id'] ), true );
		$order_item->add_meta_data( '_fp_two_sided', $pricing['two_sided'] ? 'yes' : 'no', true );
	}

	/**
	 * "3 colours" / "5 colours (full-colour process)".
	 *
	 * @param array $print Cart item print data.
	 * @return string
	 */
	private static function colours_label( array $print ) {
		$label = sprintf( _n( '%d colour', '%d colours', $print['colors'], 'foodpacks-core' ), $print['colors'] );
		return empty( $print['process'] ) ? $label : $label . ' ' . __( '(full-colour process)', 'foodpacks-core' );
	}

	/**
	 * Printable products are configured on their own page (logo + colours); a listing must not add them blind.
	 *
	 * @param string     $html    Button HTML.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public static function loop_button( $html, $product ) {
		if ( ! FP_Pricing::print_enabled( $product->get_id() ) ) {
			return $html;
		}
		return sprintf(
			'<a href="%1$s" class="button product_type_variable">%2$s</a>',
			esc_url( $product->get_permalink() ),
			esc_html__( 'Select options', 'foodpacks-core' )
		);
	}
}
