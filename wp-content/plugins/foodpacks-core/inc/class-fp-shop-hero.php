<?php
/**
 * Shop / product category pages: the green banner with the category name + description (replaces Woodmart's title bar).
 * Values from the client's demo (keminexports.mydemoview.com/11-paper-bags): 445px high, h1 67px/600, text 20px.
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Category banner.
 */
class FP_Shop_Hero {

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_action( 'wp', array( __CLASS__, 'swap_title' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 30 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	/**
	 * Shop page or product category archive?
	 */
	public static function active() {
		return function_exists( 'is_shop' ) && ( is_shop() || is_product_category() );
	}

	/**
	 * Cart / checkout / order-received / my account: Woodmart's own title bar (the steps) gets the same photo (CSS only).
	 */
	public static function cart_active() {
		return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
	}

	/**
	 * Use our banner instead of Woodmart's title bar.
	 */
	public static function swap_title() {
		if ( ! self::active() ) {
			return;
		}
		remove_action( 'woodmart_after_header', 'woodmart_page_title', 20 );
		add_action( 'woodmart_after_header', array( __CLASS__, 'render' ), 20 );
	}

	/**
	 * Body class.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::active() ) {
			$classes[] = 'fp-shophero';
		}
		if ( self::cart_active() ) {
			$classes[] = 'fp-cartbanner';
		}
		return $classes;
	}

	/**
	 * Stylesheet.
	 */
	public static function assets() {
		if ( self::active() || self::cart_active() ) {
			wp_enqueue_style( 'fp-shop-hero', FP_CORE_URL . 'assets/css/shop-hero.css', array(), filemtime( FP_CORE_DIR . 'assets/css/shop-hero.css' ) );
		}
	}

	/**
	 * Banner image: the same photo on every shop / category page (assets/img/shop/hero-default.png).
	 *
	 * @return string URL or ''.
	 */
	protected static function image_url() {
		$file = FP_CORE_DIR . 'assets/img/shop/hero-default.png';
		return file_exists( $file ) ? FP_CORE_URL . 'assets/img/shop/hero-default.png?v=' . filemtime( $file ) : '';
	}

	/**
	 * Print the banner.
	 */
	public static function render() {
		if ( is_product_category() ) {
			$term  = get_queried_object();
			$title = $term ? $term->name : '';
			$desc  = $term ? term_description( $term->term_id, 'product_cat' ) : '';
		} else {
			$title = woocommerce_page_title( false );
			$desc  = '';
		}
		$img   = self::image_url();
		$style = $img ? ' style="background-image:url(' . esc_url( $img ) . ')"' : '';
		?>
		<div class="fp-cathero"<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<div class="fp-cathero__in">
				<h1 class="fp-cathero__title"><?php echo esc_html( $title ); ?></h1>
				<?php if ( $desc ) : ?>
					<div class="fp-cathero__desc"><?php echo wp_kses_post( $desc ); ?></div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
