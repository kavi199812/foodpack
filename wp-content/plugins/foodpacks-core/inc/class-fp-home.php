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
		add_action( 'wp_ajax_fp_bycat_products', array( __CLASS__, 'ajax_bycat_products' ) );
		add_action( 'wp_ajax_nopriv_fp_bycat_products', array( __CLASS__, 'ajax_bycat_products' ) );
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
			$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
			wp_localize_script(
				'fp-home',
				'fpHomeByCat',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'fp_bycat_products' ),
					'shopUrl' => $shop_url ? $shop_url : home_url( '/shop/' ),
				)
			);
		}
	}

	/**
	 * Resolve a category chip slug or label to a matching WooCommerce product_cat term.
	 *
	 * @param string $slug  Hinted category slug.
	 * @param string $label Human label from chip.
	 * @return WP_Term|null
	 */
	public static function resolve_category_term( $slug, $label ) {
		$slug  = sanitize_title( (string) $slug );
		$label = trim( html_entity_decode( wp_strip_all_tags( (string) $label ), ENT_QUOTES, 'UTF-8' ) );

		if ( '' !== $slug ) {
			$by_slug = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $by_slug && ! is_wp_error( $by_slug ) && 'uncategorized' !== $by_slug->slug ) {
				return $by_slug;
			}
		}

		if ( '' !== $label ) {
			$by_name = get_term_by( 'name', $label, 'product_cat' );
			if ( $by_name && ! is_wp_error( $by_name ) && 'uncategorized' !== $by_name->slug ) {
				return $by_name;
			}
			$label_slug = sanitize_title( $label );
			if ( '' !== $label_slug && $label_slug !== $slug ) {
				$by_lslug = get_term_by( 'slug', $label_slug, 'product_cat' );
				if ( $by_lslug && ! is_wp_error( $by_lslug ) && 'uncategorized' !== $by_lslug->slug ) {
					return $by_lslug;
				}
			}
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			)
		);
		if ( ! is_array( $terms ) || empty( $terms ) || '' === $label ) {
			return null;
		}

		$stop       = array( 'and', 'for', 'the', 'with', 'all', 'items', 'products' );
		$raw_tokens = preg_split( '/[^a-z0-9]+/', strtolower( $label ), -1, PREG_SPLIT_NO_EMPTY );
		$tokens     = array_values(
			array_filter(
				is_array( $raw_tokens ) ? $raw_tokens : array(),
				static function ( $tok ) use ( $stop ) {
					return strlen( $tok ) >= 3 && ! in_array( $tok, $stop, true );
				}
			)
		);
		if ( empty( $tokens ) ) {
			return null;
		}

		$best       = null;
		$best_score = 0;
		$lower      = strtolower( $label );
		foreach ( $terms as $term ) {
			if ( 'uncategorized' === $term->slug ) {
				continue;
			}
			$tname = strtolower( html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ) );
			$score = 0;
			if ( $tname === $lower ) {
				$score = 100;
			} elseif ( false !== strpos( $tname, $lower ) || false !== strpos( $lower, $tname ) ) {
				$score = 70;
			} else {
				$hits = 0;
				foreach ( $tokens as $tok ) {
					if ( false !== strpos( $tname, $tok ) || false !== strpos( $term->slug, $tok ) ) {
						++$hits;
					}
				}
				if ( $hits > 0 && ( $hits === count( $tokens ) || $hits / count( $tokens ) >= 0.5 ) ) {
					$score = 40 + ( 20 * $hits );
				}
			}
			if ( $score > 0 && (int) $term->count > 0 ) {
				$score += 15;
			}
			if ( $score > $best_score ) {
				$best_score = $score;
				$best       = $term;
			}
		}

		return $best;
	}

	/**
	 * AJAX handler for Home page "Browse by Category" tabs.
	 */
	public static function ajax_bycat_products() {
		check_ajax_referer( 'fp_bycat_products', 'nonce' );

		$label    = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
		$slug     = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
		$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
		if ( ! $shop_url ) {
			$shop_url = home_url( '/shop/' );
		}

		$term = self::resolve_category_term( $slug, $label );
		$html = '';
		$url  = $shop_url;

		if ( $term ) {
			$term_link = get_term_link( $term );
			if ( ! is_wp_error( $term_link ) ) {
				$url = $term_link;
			}
			if ( function_exists( 'woodmart_set_loop_prop' ) ) {
				woodmart_set_loop_prop( 'products_columns', 6 );
				woodmart_set_loop_prop( 'products_columns_tablet', 3 );
				woodmart_set_loop_prop( 'products_columns_mobile', 2 );
				woodmart_set_loop_prop( 'products_spacing', 20 );
				woodmart_set_loop_prop( 'product_hover', 'fw-button' );
			}
			$shortcode_html = do_shortcode( '[products limit="6" columns="6" category="' . esc_attr( $term->slug ) . '"]' );
			$shortcode_html = preg_replace( '#<link\b[^>]*>#i', '', (string) $shortcode_html );
			if ( false !== strpos( $shortcode_html, 'wd-product' ) || false !== strpos( $shortcode_html, 'class="product' ) ) {
				$html = $shortcode_html;
			}
		}

		if ( '' === $html ) {
			$heading = '' !== $label
				? sprintf(
					/* translators: %s: category name */
					__( 'No products in %s yet', 'foodpacks-core' ),
					$label
				)
				: __( 'No products in this category yet', 'foodpacks-core' );

			$html = '<div class="fp-bycat-empty">'
				. '<p class="fp-bycat-empty__title">' . esc_html( $heading ) . '</p>'
				. '<p class="fp-bycat-empty__desc">' . esc_html__( 'Browse our full packaging range using the button below.', 'foodpacks-core' ) . '</p>'
				. '</div>';
			$url  = $shop_url;
		}

		wp_send_json_success(
			array(
				'html' => $html,
				'url'  => $url,
			)
		);
	}
}
