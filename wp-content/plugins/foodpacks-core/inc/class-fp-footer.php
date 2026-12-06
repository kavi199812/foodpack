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
		add_filter( 'elementor/frontend/widget/should_render', array( __CLASS__, 'hide_customer_care_title' ), 10, 2 );
		add_filter( 'elementor/widget/render_content', array( __CLASS__, 'link_credit_in_widget' ), 10, 2 );
		add_filter( 'elementor/frontend/the_content', array( __CLASS__, 'link_credit_in_content' ), 25 );
	}

	/**
	 * Suppress the legacy "Customer Care" heading inside the footer care column.
	 *
	 * @param bool   $should_render Current flag.
	 * @param object $widget        Elementor widget instance.
	 * @return bool
	 */
	public static function hide_customer_care_title( $should_render, $widget ) {
		if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_settings' ) ) {
			return $should_render;
		}
		$cls = (string) $widget->get_settings( '_css_classes' );
		if ( false !== strpos( $cls, 'fp-footer__care-title' ) ) {
			return false;
		}
		return $should_render;
	}

	/**
	 * Link "NetSpace Global (PVT) Ltd" to https://netspacedev.com/ (new tab) in footer credit widget.
	 *
	 * @param string $content Widget HTML.
	 * @param object $widget  Elementor widget instance.
	 * @return string
	 */
	public static function link_credit_in_widget( $content, $widget ) {
		if ( ! is_string( $content ) || false === strpos( $content, 'NetSpace Global (PVT) Ltd' ) ) {
			return $content;
		}
		return self::link_credit_in_content( $content );
	}

	/**
	 * Ensure "NetSpace Global (PVT) Ltd" links to https://netspacedev.com/ in a new tab.
	 *
	 * @param string $content Rendered HTML.
	 * @return string
	 */
	public static function link_credit_in_content( $content ) {
		if ( ! is_string( $content ) || false === strpos( $content, 'NetSpace Global (PVT) Ltd' ) ) {
			return $content;
		}
		if ( preg_match( '#<a\b[^>]*>[^<]*NetSpace Global \(PVT\) Ltd[^<]*</a>#i', $content ) ) {
			return $content;
		}
		return str_replace(
			'NetSpace Global (PVT) Ltd',
			'<a href="https://netspacedev.com/" target="_blank" rel="noopener noreferrer">NetSpace Global (PVT) Ltd</a>',
			$content
		);
	}

	/**
	 * Footer stylesheet on every front-end page.
	 */
	public static function assets() {
		wp_enqueue_style( 'fp-footer', FP_CORE_URL . 'assets/css/footer.css', array(), filemtime( FP_CORE_DIR . 'assets/css/footer.css' ) );
	}
}
