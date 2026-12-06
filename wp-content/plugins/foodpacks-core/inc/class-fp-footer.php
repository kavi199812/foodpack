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
		add_action( 'wp_head', array( __CLASS__, 'critical_footer_styles' ), 99999 );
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

	/**
	 * High-priority footer CSS ensuring white mobile phone links and left-aligned social icons beat Elementor/optimizer overrides.
	 */
	public static function critical_footer_styles() {
		?>
		<style id="fp-footer-critical">
		html body .fp-footer .fp-footer__big,
		html body .fp-footer .fp-footer__big .elementor-heading-title,
		html body .fp-footer .fp-footer__big a,
		html body .fp-footer .fp-footer__address,
		html body .fp-footer .fp-footer__address p,
		html body .fp-footer .fp-footer__address a,
		html body .fp-footer .fp-footer__dark a[href^="tel:"],
		html body .fp-footer .fp-footer__dark a[href^="mailto:"],
		html body .fp-footer a[x-apple-data-detectors] {
			color: #ffffff !important;
			-webkit-text-fill-color: #ffffff !important;
			text-decoration: none !important;
		}
		html body .fp-footer .fp-social,
		html body .fp-footer .fp-social .elementor-widget-container,
		html body .fp-footer .fp-social .elementor-social-icons-wrapper,
		html body .fp-footer .fp-social .elementor-grid {
			--e-social-icons-justify-content: flex-start !important;
			justify-content: flex-start !important;
			text-align: left !important;
			margin-left: 0 !important;
			align-self: flex-start !important;
		}
		html body .fp-footer .fp-social--plain .elementor-grid-item,
		html body .fp-footer .fp-social--plain .elementor-social-icon {
			justify-content: flex-start !important;
		}
		@media (max-width: 640px) {
			html body .fp-footer .fp-band__join {
				flex-direction: column !important;
				align-items: flex-start !important;
				justify-content: flex-start !important;
				gap: 12px !important;
			}
			html body .fp-footer .fp-band__join-title .elementor-heading-title {
				max-width: none !important;
				text-align: left !important;
			}
			html body .fp-footer .fp-footer__care {
				align-items: flex-start !important;
				text-align: left !important;
			}
		}
		</style>
		<?php
	}
}
