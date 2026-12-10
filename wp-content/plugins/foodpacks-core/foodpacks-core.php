<?php
/**
 * Plugin Name: Food Packs Core
 * Description: Food Packs custom functionality: quantity-tier pricing, logo printing options and WooCommerce tweaks.
 * Version:     0.1.0
 * Requires PHP: 7.4
 * Text Domain: foodpacks-core
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

define( 'FP_CORE_VERSION', '0.1.0' );
define( 'FP_CORE_FILE', __FILE__ );
define( 'FP_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'FP_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once FP_CORE_DIR . 'inc/class-fp-currency.php';
require_once FP_CORE_DIR . 'inc/class-fp-product-page.php';
require_once FP_CORE_DIR . 'inc/class-fp-pricing.php';
require_once FP_CORE_DIR . 'inc/class-fp-logo-detector.php';
require_once FP_CORE_DIR . 'inc/class-fp-logo.php';
require_once FP_CORE_DIR . 'inc/class-fp-cart.php';
require_once FP_CORE_DIR . 'inc/class-fp-stock.php';
require_once FP_CORE_DIR . 'inc/class-fp-product-options.php';
require_once FP_CORE_DIR . 'inc/class-fp-admin.php';
require_once FP_CORE_DIR . 'inc/class-fp-header.php';
require_once FP_CORE_DIR . 'inc/class-fp-footer.php';
require_once FP_CORE_DIR . 'inc/class-fp-home.php';
require_once FP_CORE_DIR . 'inc/class-fp-hero-slider.php';
require_once FP_CORE_DIR . 'inc/class-fp-category-slider.php';
require_once FP_CORE_DIR . 'inc/class-fp-brand-slider.php';
require_once FP_CORE_DIR . 'inc/class-fp-shop-hero.php';

add_action(
	'plugins_loaded',
	static function () {
		FP_Currency::init();
		FP_Hero_Slider::init();
		FP_Category_Slider::init();
		FP_Brand_Slider::init();
		if ( class_exists( 'WooCommerce' ) ) {
			FP_Product_Page::init();
			FP_Logo::init();
			FP_Cart::init();
			FP_Stock::init();
			FP_Product_Options::init();
			FP_Admin::init();
			FP_Header::init();
			FP_Footer::init();
			FP_Home::init();
			FP_Shop_Hero::init();
		}
	}
);
