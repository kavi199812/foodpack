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
		add_action( 'wp_head', array( __CLASS__, 'critical_home_header_styles' ), 99999 );
		add_shortcode( 'fp_search', array( __CLASS__, 'search_form' ) );
		add_shortcode( 'fp_cart', array( __CLASS__, 'cart_button' ) );
		// Woodmart prints the cart sidebar only when its own header builder has a side-cart header; ours is an Elementor header.
		add_action( 'woodmart_before_wp_footer', array( __CLASS__, 'side_cart' ), 140 );
		add_filter( 'woocommerce_cart_fragment_name', array( __CLASS__, 'fragment_version' ) );
		add_filter( 'woocommerce_cart_hash_key', array( __CLASS__, 'fragment_version' ) );

		// Ensure crisp brand logo and accurate home/live URLs across all pages, header, footer & login.
		add_filter( 'elementor/frontend/the_content', array( __CLASS__, 'normalize_elementor_urls_and_logo' ), 20 );
		add_filter( 'wp_get_attachment_image_src', array( __CLASS__, 'filter_logo_image_src' ), 10, 4 );
		add_action( 'login_head', array( __CLASS__, 'login_logo_css' ) );
		add_filter( 'login_headerurl', array( __CLASS__, 'login_logo_url' ) );
	}

	/**
	 * Crisp plugin-hosted FoodPacks logo URL with cache-busting timestamp.
	 *
	 * @return string
	 */
	public static function site_logo_url() {
		$rel  = 'assets/img/foodpacks-logo.png';
		$file = FP_CORE_DIR . $rel;
		if ( file_exists( $file ) ) {
			return FP_CORE_URL . $rel . '?v=' . filemtime( $file );
		}
		return '';
	}

	/**
	 * Rewrite stale localhost URLs and enforce the crisp logo + Home link in Elementor templates.
	 *
	 * @param string $content Rendered Elementor HTML.
	 * @return string
	 */
	public static function normalize_elementor_urls_and_logo( $content ) {
		if ( ! is_string( $content ) || '' === $content ) {
			return $content;
		}

		$live_root  = untrailingslashit( home_url( '/' ) );
		$live_slash = trailingslashit( $live_root );

		// When deployed on a non-localhost domain (e.g. Hostinger), rewrite any legacy localhost URLs in Elementor data/HTML.
		if ( false === stripos( $live_root, '//localhost/foodpacks' ) ) {
			$escaped_live_slash = str_replace( '/', '\/', $live_slash );
			$escaped_live_root  = str_replace( '/', '\/', $live_root );
			$content            = str_replace(
				array(
					'https://localhost/foodpacks/',
					'http://localhost/foodpacks/',
					'https://localhost/foodpacks',
					'http://localhost/foodpacks',
					'https:\/\/localhost\/foodpacks\/',
					'http:\/\/localhost\/foodpacks\/',
					'https:\/\/localhost\/foodpacks',
					'http:\/\/localhost\/foodpacks',
				),
				array(
					$live_slash,
					$live_slash,
					$live_root,
					$live_root,
					$escaped_live_slash,
					$escaped_live_slash,
					$escaped_live_root,
					$escaped_live_root,
				),
				$content
			);
		}

		$logo_url = self::site_logo_url();
		if ( $logo_url ) {
			// Replace legacy logo file URLs anywhere in rendered Elementor markup.
			$content = preg_replace(
				'#https?://[^"\'\s>]+/wp-content/uploads/[^"\'\s>]*foodpacks-logo(?:-transparent)?\.png(?:\?[^"\'\s>]*)?#i',
				esc_url( $logo_url ),
				$content
			);
		}

		// Replace legacy Latin placeholder text in the mega menu promo card with real packaging copy.
		$content = str_replace(
			'Duis autem vel eum iriure dolor in hendrerit in vulputate velit esse',
			__( 'Sustainable paper, areca and biodegradable packaging crafted for modern hospitality.', 'foodpacks-core' ),
			$content
		);

		// Force header and footer logo links to point cleanly to the website home page, and align intrinsic dimensions.
		$home_href = esc_url( home_url( '/' ) );
		$content   = preg_replace_callback(
			'/(<div\b[^>]*class="[^"]*\b(?:fp-logo|fp-footer__logo)\b[^"]*"[^>]*>[\s\S]*?<a\b[^>]*href=")[^"]*("[\s\S]*?<img\b[^>]*)>/i',
			static function ( $m ) use ( $home_href ) {
				$img_part = str_replace( 'width="141" height="48"', 'width="640" height="251"', $m[2] );
				return $m[1] . $home_href . $img_part . '>';
			},
			$content
		);

		return $content;
	}

	/**
	 * Serve the updated crisp logo dimensions for attachment IDs 33, 51, or custom_logo.
	 *
	 * @param array|false  $image         Image data or false.
	 * @param int          $attachment_id Attachment ID.
	 * @param string|int[] $size          Requested size.
	 * @param bool         $icon          Whether icon.
	 * @return array|false
	 */
	public static function filter_logo_image_src( $image, $attachment_id, $size, $icon ) {
		if ( $icon ) {
			return $image;
		}
		$logo_ids = array_filter(
			array(
				33,
				51,
				(int) get_option( 'fp_logo_attachment_id' ),
				(int) get_theme_mod( 'custom_logo' ),
			)
		);
		if ( in_array( (int) $attachment_id, $logo_ids, true ) ) {
			$url = self::site_logo_url();
			if ( $url ) {
				return array( $url, 640, 251, false );
			}
		}
		return $image;
	}

	/**
	 * Use FoodPacks logo on the WordPress login screen.
	 */
	public static function login_logo_css() {
		$url = self::site_logo_url();
		if ( ! $url ) {
			return;
		}
		?>
		<style>
			.login h1 a {
				background-image: url("<?php echo esc_url( $url ); ?>") !important;
				background-size: contain !important;
				background-position: center center !important;
				width: 240px !important;
				height: 94px !important;
			}
		</style>
		<?php
	}

	/**
	 * Link the login logo back to the website home page.
	 *
	 * @return string
	 */
	public static function login_logo_url() {
		return home_url( '/' );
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
		wp_enqueue_style(
			'fp-header-fonts',
			'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,500&display=swap',
			array(),
			null
		);
		wp_enqueue_style( 'fp-header', FP_CORE_URL . 'assets/css/header.css', array(), filemtime( FP_CORE_DIR . 'assets/css/header.css' ) );
	}

	/**
	 * High-priority Home page header & above-the-fold styles (ensures transparent overlay header and top hero alignment beat theme/Elementor/optimizer CSS across Desktop, Tablet, and Mobile).
	 */
	public static function critical_home_header_styles() {
		if ( ! is_front_page() ) {
			return;
		}
		?>
		<style id="fp-home-transparent-header">
		html body.home .main-page-wrapper,
		html body.home .wd-content-layout,
		html body.home .site-content,
		html body.home .elementor-location-header {
			margin-top: 0 !important;
			padding-top: 0 !important;
		}
		html body.home .fp-header,
		html body.home .e-con.fp-header,
		html body.home header.fp-header {
			position: absolute !important;
			top: 0 !important;
			left: 0 !important;
			right: 0 !important;
			z-index: 60 !important;
			background: transparent !important;
			background-color: transparent !important;
			background-image: none !important;
			border-top: 0 !important;
			padding-bottom: 0 !important;
			box-shadow: none !important;
		}
		html body.home.admin-bar .fp-header {
			top: 32px !important;
		}
		html body.home .fp-header::after,
		html body.home .e-con.fp-header::after {
			display: none !important;
			content: none !important;
		}
		html body.home .fp-header .fp-search .elementor-search-form__container,
		html body.home .fp-header .fp-search form.searchform input[type="text"] {
			background: rgba(255, 255, 255, 0.8) !important;
			backdrop-filter: blur(6px) !important;
			border-color: rgba(61, 39, 18, 0.18) !important;
		}
		html body.home .fp-header .fp-header__bar > .fp-header__icons {
			background: rgba(255, 255, 255, 0.8) !important;
			backdrop-filter: blur(6px) !important;
			border: 1px solid rgba(61, 39, 18, 0.16) !important;
			border-radius: 30px !important;
			padding: 0 14px !important;
			align-items: center !important;
			box-sizing: border-box !important;
		}
		@media (max-width: 1024px) {
			html body.home .fp-header .fp-header__bar {
				padding: 10px 16px 4px !important;
				gap: 8px 10px !important;
			}
			html body.home .fp-header .fp-header__bar > .fp-logo {
				flex: 0 0 98px !important;
				width: 98px !important;
			}
			html body.home .fp-header .fp-header__bar > .fp-header__icons {
				height: 36px !important;
				padding: 0 12px !important;
				gap: 14px !important;
			}
			html body.home .fp-header .fp-menu .e-n-menu-toggle {
				width: 36px !important;
				min-width: 36px !important;
				max-width: 36px !important;
				height: 36px !important;
				min-height: 36px !important;
				max-height: 36px !important;
				aspect-ratio: 1 / 1 !important;
				flex: 0 0 36px !important;
				box-sizing: border-box !important;
				border-radius: 50% !important;
				background: rgba(255, 255, 255, 0.8) !important;
				backdrop-filter: blur(6px) !important;
				border: 1px solid rgba(61, 39, 18, 0.16) !important;
				color: #3d2712 !important;
				display: inline-flex !important;
				align-items: center !important;
				justify-content: center !important;
				padding: 0 !important;
				line-height: 1 !important;
			}
			html body.home .fp-header .fp-search form.searchform input[type="text"] {
				height: 34px !important;
			}
		}
		@media (max-width: 782px) {
			html body.home.admin-bar .fp-header {
				top: 46px !important;
			}
		}
		@media (max-width: 767px) {
			html body.home .fp-hs {
				margin-top: 0 !important;
				min-height: calc(100vh - 116px) !important;
				min-height: calc(100dvh - 116px) !important;
				display: flex !important;
				flex-direction: column !important;
			}
			html body.home .fp-hs__track {
				flex: 1 1 auto !important;
				min-height: calc(100vh - 116px) !important;
				min-height: calc(100dvh - 116px) !important;
			}
			html body.home .fp-hs__slide {
				min-height: 100% !important;
				justify-content: flex-start !important;
			}
			html body.home .fp-hs__inner {
				padding: 146px 20px 14px !important;
				flex: 0 0 auto !important;
			}
			html body.home.admin-bar .fp-hs {
				min-height: calc(100vh - 162px) !important;
				min-height: calc(100dvh - 162px) !important;
			}
			html body.home.admin-bar .fp-hs__track {
				min-height: calc(100vh - 162px) !important;
				min-height: calc(100dvh - 162px) !important;
			}
			html body.home.admin-bar .fp-hs__inner {
				padding-top: 182px !important;
			}
			html body.home .fp-hs__mobile-media {
				flex: 1 1 auto !important;
				height: auto !important;
				min-height: 120px !important;
			}
			html body.home .fp-cs-wrap {
				padding: 10px 12px 12px !important;
			}
		}
		</style>
		<?php
	}
}
