<?php
/**
 * Site footer styling (the footer itself is an Elementor Pro Theme Builder template).
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Footer assets.
 */
class FP_Footer {

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 30 );
	}

	/**
	 * Footer stylesheet on every front-end page.
	 */
	public static function assets() {
		wp_enqueue_style( 'fp-footer', FP_CORE_URL . 'assets/css/footer.css', array(), filemtime( FP_CORE_DIR . 'assets/css/footer.css' ) );
	}
}
