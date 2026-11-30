<?php
/**
 * Site header styling (the header itself is an Elementor Pro Theme Builder template).
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Header assets.
 */
class FP_Header {

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 30 );
		add_shortcode( 'fp_search', array( __CLASS__, 'search_form' ) );
		add_shortcode( 'fp_cart', array( __CLASS__, 'cart_button' ) );
		// Woodmart prints the cart sidebar only when its own header builder has a side-cart header; ours is an Elementor header.
		add_action( 'woodmart_before_wp_footer', array( __CLASS__, 'side_cart' ), 140 );
		add_filter( 'woocommerce_cart_fragment_name', array( __CLASS__, 'fragment_version' ) );
		add_filter( 'woocommerce_cart_hash_key', array( __CLASS__, 'fragment_version' ) );
	}

	/**
	 * Browsers keep the mini-cart HTML in sessionStorage and reuse it while the cart is unchanged, so a change to the
	 * mini-cart markup (e.g. dropping Elementor Pro's template) would otherwise show stale, unstyled HTML. Bump the
	 * suffix whenever that markup changes.
	 *
	 * @param string $key Storage key.
	 * @return string
	 */
	public static function fragment_version( $key ) {
		return $key . '_fp2';
	}

	/**
	 * Woodmart's own header cart (icon + item count) that opens the cart sidebar: [fp_cart].
	 *
	 * @return string
	 */
	public static function cart_button() {
		$template = get_template_directory() . '/header-elements/cart.php';
		if ( ! function_exists( 'woodmart_woocommerce_installed' ) || ! is_readable( $template ) ) {
			return '';
		}
		$params = array(
			'icon_type'   => 'default',
			'position'    => 'side',
			'style'       => '2', // Icon with the item-count bubble.
			'design'      => 'icon',
			'text_design' => '1',
			'wrap_type'   => 'icon_and_text',
			'bg_overlay'  => false,
			'custom_icon' => '',
		);
		ob_start();
		include $template;
		return ob_get_clean();
	}

	/**
	 * The slide-in cart sidebar (same markup as Woodmart's woodmart_cart_side_widget()).
	 */
	public static function side_cart() {
		if ( ! function_exists( 'woodmart_woocommerce_installed' ) || ! woodmart_woocommerce_installed() ) {
			return;
		}
		if ( function_exists( 'whb_is_side_cart' ) && whb_is_side_cart() ) {
			return; // Woodmart prints it already.
		}
		if ( ! is_user_logged_in() && woodmart_get_opt( 'login_prices' ) ) {
			return;
		}

		if ( woodmart_get_opt( 'mini_cart_quantity' ) ) {
			woodmart_enqueue_inline_style( 'woo-mod-quantity' );
			woodmart_enqueue_js_script( 'mini-cart-quantity' );
			woodmart_enqueue_js_script( 'woocommerce-quantity' );
		}
		woodmart_enqueue_js_script( 'cart-widget' );
		woodmart_enqueue_inline_style( 'header-cart-side' );
		woodmart_enqueue_inline_style( 'widget-general' );
		woodmart_enqueue_inline_style( 'widget-shopping-cart' );
		woodmart_enqueue_inline_style( 'widget-product-list', true );
		?>
		<div class="cart-widget-side wd-side-hidden wd-<?php echo is_rtl() ? 'left' : 'right'; ?>" role="complementary" aria-label="<?php esc_attr_e( 'Shopping cart sidebar', 'woodmart' ); ?>">
			<div class="wd-heading">
				<span class="title"><?php esc_html_e( 'Shopping cart', 'woodmart' ); ?></span>
				<div class="close-side-widget wd-action-btn wd-style-text wd-cross-icon">
					<a href="#" rel="nofollow">
						<span class="wd-action-icon"></span>
						<span class="wd-action-text"><?php esc_html_e( 'Close', 'woodmart' ); ?></span>
					</a>
				</div>
			</div>
			<?php the_widget( 'WC_Widget_Cart', 'title=' ); ?>
		</div>
		<?php
	}

	/**
	 * Product search with Woodmart's live (AJAX) results, for the header: [fp_search].
	 *
	 * @return string
	 */
	public static function search_form() {
		if ( ! function_exists( 'woodmart_search_form' ) ) {
			return get_search_form( array( 'echo' => false ) );
		}
		ob_start();
		woodmart_search_form(
			array(
				'ajax'            => true,
				'post_type'       => 'product',
				'thumbnail'       => true,
				'price'           => true,
				'count'           => 6,
				'show_categories' => false,
				'search_style'    => 'default',
			)
		);
		return ob_get_clean();
	}

	/**
	 * Header stylesheet on every front-end page.
	 */
	public static function assets() {
		wp_enqueue_style( 'fp-header', FP_CORE_URL . 'assets/css/header.css', array(), filemtime( FP_CORE_DIR . 'assets/css/header.css' ) );
	}
}
