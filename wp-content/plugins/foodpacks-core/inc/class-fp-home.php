<?php
/**
 * Home page styling (the page itself is built with Elementor, see dev/build-home.php).
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Home page assets.
 */
class FP_Home {

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 30 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'elementor/frontend/container/should_render', array( __CLASS__, 'suppress_removed_sections' ), 10, 2 );
	}

	/**
	 * Hide legacy Partner Brands and Browse by Category sections across Desktop, Tablet, and Mobile.
	 *
	 * @param bool   $should_render Current render state.
	 * @param object $element       Elementor element instance.
	 * @return bool
	 */
	public static function suppress_removed_sections( $should_render, $element ) {
		if ( ! is_front_page() || ! is_object( $element ) || ! method_exists( $element, 'get_settings' ) ) {
			return $should_render;
		}
		if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return $should_render;
		}
		$classes = (string) $element->get_settings( 'css_classes' );
		if ( false !== strpos( $classes, 'fp-sec--brands' ) || false !== strpos( $classes, 'fp-sec--browse' ) ) {
			return false;
		}
		return $should_render;
	}

	/**
	 * Is this the About Us or Subsidiaries page (dev/build-about.php, dev/build-subsidiaries.php)?
	 */
	public static function is_about() {
		foreach ( array( 'fp_about_page_id', 'fp_subs_page_id' ) as $opt ) {
			$id = (int) get_option( $opt );
			if ( $id && is_page( $id ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Is this the Contact us page built by dev/build-contact.php?
	 */
	public static function is_contact() {
		$id = (int) get_option( 'fp_contact_page_id' );
		return $id && is_page( $id );
	}

	/**
	 * Is this one of the content pages built by dev/build-legal.php (Return, Privacy, Terms, FAQ)?
	 */
	public static function is_legal() {
		$ids = get_option( 'fp_legal_page_ids' );
		return is_array( $ids ) && $ids && is_page( $ids );
	}

	/**
	 * Body class for About Us page styling.
	 *
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( self::is_about() ) {
			$classes[] = 'fp-about';
		}
		if ( self::is_contact() ) {
			$classes[] = 'fp-contact';
		}
		if ( self::is_legal() ) {
			$classes[] = 'fp-legal';
		}
		return $classes;
	}

	/**
	 * Stylesheet on the front page only.
	 */
	public static function assets() {
		if ( self::is_about() ) {
			wp_enqueue_style( 'fp-home', FP_CORE_URL . 'assets/css/home.css', array(), filemtime( FP_CORE_DIR . 'assets/css/home.css' ) );
			wp_enqueue_style( 'fp-about', FP_CORE_URL . 'assets/css/about.css', array( 'fp-home' ), filemtime( FP_CORE_DIR . 'assets/css/about.css' ) );
		}
		if ( self::is_legal() ) {
			wp_enqueue_style( 'fp-home', FP_CORE_URL . 'assets/css/home.css', array(), filemtime( FP_CORE_DIR . 'assets/css/home.css' ) );
			wp_enqueue_style( 'fp-legal', FP_CORE_URL . 'assets/css/legal.css', array( 'fp-home' ), filemtime( FP_CORE_DIR . 'assets/css/legal.css' ) );
		}
		if ( self::is_contact() ) {
			wp_enqueue_style( 'fp-home', FP_CORE_URL . 'assets/css/home.css', array(), filemtime( FP_CORE_DIR . 'assets/css/home.css' ) );
			wp_enqueue_style( 'fp-contact', FP_CORE_URL . 'assets/css/contact.css', array( 'fp-home' ), filemtime( FP_CORE_DIR . 'assets/css/contact.css' ) );
			wp_enqueue_script( 'fp-contact', FP_CORE_URL . 'assets/js/contact.js', array(), filemtime( FP_CORE_DIR . 'assets/js/contact.js' ), true );
		}
		if ( is_front_page() ) {
			wp_enqueue_style( 'fp-home', FP_CORE_URL . 'assets/css/home.css', array(), filemtime( FP_CORE_DIR . 'assets/css/home.css' ) );
			wp_enqueue_script( 'fp-home', FP_CORE_URL . 'assets/js/home.js', array(), filemtime( FP_CORE_DIR . 'assets/js/home.js' ), true );
		}
	}
}
