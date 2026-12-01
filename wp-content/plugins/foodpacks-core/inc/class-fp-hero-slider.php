<?php
/**
 * Dynamic responsive Hero Slider with WordPress Dashboard management.
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hero Slider module.
 */
class FP_Hero_Slider {

	const OPTION_SLIDES   = 'fp_hero_slides';
	const OPTION_SETTINGS = 'fp_hero_settings';
	const MENU_SLUG       = 'fp-hero-slider';
	const NONCE_ACTION    = 'fp_hero_slider_save';
	const NONCE_NAME      = 'fp_hero_slider_nonce';

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_shortcode( 'fp_hero_slider', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'frontend_assets' ), 35 );

		// Replace the legacy Elementor hero container seamlessly on the front page.
		add_filter( 'get_post_metadata', array( __CLASS__, 'bypass_front_page_element_cache' ), 10, 4 );
		add_filter( 'elementor/frontend/container/should_render', array( __CLASS__, 'suppress_legacy_hero' ), 10, 2 );
		add_action( 'elementor/frontend/container/after_render', array( __CLASS__, 'inject_hero_slider' ), 10, 1 );

		// Admin dashboard menu & handlers.
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_post_fp_save_hero_slider', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_fp_reset_hero_slider', array( __CLASS__, 'handle_reset' ) );
	}

	/**
	 * Default 3 slides matching the FoodPacks product lines.
	 *
	 * @return array[]
	 */
	public static function default_slides() {
		return array(
			array(
				'eyebrow'          => 'SEASONAL • HOSPITALITY • HYGIENE',
				'title'            => "Seasonal, Resort &\nHygiene Essentials",
				'subtitle'         => 'Complete Supply Solutions for Hotels, Resorts, Events and Healthcare',
				'btn_text'         => 'Explore Our Range',
				'btn_url'          => '/shop/',
				'image_id'         => 0,
				'image_url'        => 'assets/img/hero/slide-1.jpg',
				'mobile_image_id'  => 0,
				'mobile_image_url' => '',
				'theme'            => 'light',
			),
			array(
				'eyebrow'          => 'FOOD PACKAGING SOLUTIONS',
				'title'            => "Food Boxes,\nTakeaway Boxes,\nCups & Containers",
				'subtitle'         => 'Including Aluminium Foil Containers, Cake & Confectionery Supplies and Food Wrapping',
				'btn_text'         => 'Explore Our Range',
				'btn_url'          => '/product-category/custom-packaging/',
				'image_id'         => 0,
				'image_url'        => 'assets/img/hero/slide-2.jpg',
				'mobile_image_id'  => 0,
				'mobile_image_url' => '',
				'theme'            => 'light',
			),
			array(
				'eyebrow'          => 'EXCLUSIVE',
				'title'            => "Paper Bags,\nGift Boxes &\nWrapping Papers",
				'subtitle'         => 'Premium Packaging for Brands, Gifts and Special Occasions',
				'btn_text'         => 'Explore the Collection',
				'btn_url'          => '/product-category/gift-boxes/',
				'image_id'         => 0,
				'image_url'        => 'assets/img/hero/slide-3.jpg',
				'mobile_image_id'  => 0,
				'mobile_image_url' => '',
				'theme'            => 'light',
			),
		);
	}

	/**
	 * Default slider settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'autoplay'    => 1,
			'interval'    => 5,
			'show_arrows' => 1,
			'show_dots'   => 1,
		);
	}

	/**
	 * Get slides from option or fall back to defaults.
	 *
	 * @return array[]
	 */
	public static function get_slides() {
		$saved = get_option( self::OPTION_SLIDES, null );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return self::default_slides();
		}
		return array_values( $saved );
	}

	/**
	 * Get global settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_SETTINGS, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::default_settings() );
	}

	/**
	 * Resolve image URL from attachment ID or relative/absolute URL.
	 *
	 * @param int    $id  Attachment ID.
	 * @param string $url Fallback URL or plugin-relative path.
	 * @return string
	 */
	public static function resolve_image_url( $id, $url ) {
		$id = (int) $id;
		if ( $id > 0 ) {
			$src = wp_get_attachment_image_url( $id, 'full' );
			if ( $src ) {
				return $src;
			}
		}
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		if ( 0 === strpos( $url, 'assets/' ) ) {
			return FP_CORE_URL . $url;
		}
		if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
			return home_url( $url );
		}
		return $url;
	}

	/**
	 * Resolve link URL (supports site-relative paths like /shop/ safely across localhost and production).
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	public static function resolve_link_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
		}
		if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
			return home_url( $url );
		}
		return $url;
	}

	/**
	 * Bypass Elementor's cached element HTML on the front page so Hero Slider edits & hook take effect immediately.
	 *
	 * @param mixed  $value     Null to proceed normally.
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @param bool   $single    Whether single value requested.
	 * @return mixed
	 */
	public static function bypass_front_page_element_cache( $value, $object_id, $meta_key, $single ) {
		if ( '_elementor_element_cache' === $meta_key && (int) $object_id === (int) get_option( 'page_on_front' ) ) {
			return $single ? array( '' ) : array( array( '' ) );
		}
		return $value;
	}

	/**
	 * Check whether Elementor element is the legacy front-page hero container.
	 *
	 * @param object $element Elementor element instance.
	 * @return bool
	 */
	protected static function is_legacy_hero_element( $element ) {
		if ( ! is_front_page() || ! is_object( $element ) || ! method_exists( $element, 'get_settings' ) ) {
			return false;
		}
		if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return false;
		}
		$classes = (string) $element->get_settings( 'css_classes' );
		return false !== strpos( $classes, 'fp-sec--hero' );
	}

	/**
	 * Suppress the legacy Elementor hero container output.
	 *
	 * @param bool   $should_render Current flag.
	 * @param object $element       Elementor element.
	 * @return bool
	 */
	public static function suppress_legacy_hero( $should_render, $element ) {
		if ( self::is_legacy_hero_element( $element ) ) {
			return false;
		}
		return $should_render;
	}

	/**
	 * Inject the new Hero Slider right where the legacy hero container was.
	 *
	 * @param object $element Elementor element.
	 */
	public static function inject_hero_slider( $element ) {
		if ( self::is_legacy_hero_element( $element ) ) {
			echo self::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Enqueue frontend CSS/JS and Google Fonts.
	 */
	public static function frontend_assets() {
		if ( ! is_front_page() ) {
			global $post;
			if ( ! $post || ! has_shortcode( (string) $post->post_content, 'fp_hero_slider' ) ) {
				return;
			}
		}

		wp_enqueue_style(
			'fp-hero-fonts',
			'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,500&display=swap',
			array(),
			null
		);

		$css = FP_CORE_DIR . 'assets/css/hero-slider.css';
		$js  = FP_CORE_DIR . 'assets/js/hero-slider.js';

		if ( file_exists( $css ) ) {
			wp_enqueue_style( 'fp-hero-slider', FP_CORE_URL . 'assets/css/hero-slider.css', array(), filemtime( $css ) );
		}
		if ( file_exists( $js ) ) {
			wp_enqueue_script( 'fp-hero-slider', FP_CORE_URL . 'assets/js/hero-slider.js', array(), filemtime( $js ), true );
		}
	}

	/**
	 * Shortcode callback.
	 *
	 * @return string
	 */
	public static function shortcode() {
		return self::render();
	}

	/**
	 * Render Hero Slider HTML.
	 *
	 * @return string
	 */
	public static function render() {
		$slides   = self::get_slides();
		$settings = self::get_settings();
		if ( empty( $slides ) ) {
			return '';
		}

		$count       = count( $slides );
		$autoplay    = ! empty( $settings['autoplay'] ) && $count > 1;
		$interval    = max( 2, min( 15, (int) $settings['interval'] ) ) * 1000;
		$show_arrows = ! empty( $settings['show_arrows'] ) && $count > 1;
		$show_dots   = ! empty( $settings['show_dots'] ) && $count > 1;

		ob_start();
		?>
		<section
			class="fp-hs"
			aria-roledescription="carousel"
			aria-label="<?php esc_attr_e( 'Featured Collections', 'foodpacks-core' ); ?>"
			data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>"
			data-interval="<?php echo esc_attr( (string) $interval ); ?>"
		>
			<div class="fp-hs__track">
				<?php foreach ( $slides as $index => $slide ) : ?>
					<?php
					$is_first    = ( 0 === $index );
					$eyebrow     = isset( $slide['eyebrow'] ) ? trim( (string) $slide['eyebrow'] ) : '';
					$title       = isset( $slide['title'] ) ? trim( (string) $slide['title'] ) : '';
					$subtitle    = isset( $slide['subtitle'] ) ? trim( (string) $slide['subtitle'] ) : '';
					$btn_text    = isset( $slide['btn_text'] ) ? trim( (string) $slide['btn_text'] ) : '';
					$btn_url     = self::resolve_link_url( isset( $slide['btn_url'] ) ? $slide['btn_url'] : '' );
					$theme       = ( isset( $slide['theme'] ) && 'dark' === $slide['theme'] ) ? 'dark' : 'light';
					$desktop_img = self::resolve_image_url( isset( $slide['image_id'] ) ? $slide['image_id'] : 0, isset( $slide['image_url'] ) ? $slide['image_url'] : '' );
					$mobile_img  = self::resolve_image_url( isset( $slide['mobile_image_id'] ) ? $slide['mobile_image_id'] : 0, isset( $slide['mobile_image_url'] ) ? $slide['mobile_image_url'] : '' );
					$has_custom_mobile = ( '' !== $mobile_img );
					if ( ! $has_custom_mobile ) {
						$mobile_img = $desktop_img;
					}
					$heading_tag = $is_first ? 'h1' : 'h2';
					?>
					<article
						class="fp-hs__slide fp-hs__slide--<?php echo esc_attr( $theme ); ?><?php echo $is_first ? ' is-active' : ''; ?>"
						data-slide-index="<?php echo esc_attr( (string) $index ); ?>"
						aria-hidden="<?php echo $is_first ? 'false' : 'true'; ?>"
					>
						<?php if ( $desktop_img ) : ?>
							<div class="fp-hs__bg-wrap" aria-hidden="true">
								<img
									class="fp-hs__bg fp-hs__bg--desktop"
									src="<?php echo esc_url( $desktop_img ); ?>"
									alt="<?php echo esc_attr( wp_strip_all_tags( str_replace( "\n", ' ', $title ) ) ); ?>"
									<?php echo $is_first ? 'fetchpriority="high" decoding="sync"' : 'loading="lazy" decoding="async"'; ?>
								>
							</div>
						<?php endif; ?>

						<div class="fp-hs__inner">
							<div class="fp-hs__content">
								<?php if ( '' !== $eyebrow ) : ?>
									<div class="fp-hs__eyebrow">
										<span><?php echo esc_html( $eyebrow ); ?></span>
										<i class="fp-hs__line" aria-hidden="true"></i>
									</div>
								<?php endif; ?>

								<?php if ( '' !== $title ) : ?>
									<<?php echo $heading_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="fp-hs__title">
										<?php echo nl2br( esc_html( $title ) ); ?>
									</<?php echo $heading_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
								<?php endif; ?>

								<?php if ( '' !== $subtitle ) : ?>
									<p class="fp-hs__subtitle"><?php echo nl2br( esc_html( $subtitle ) ); ?></p>
								<?php endif; ?>

								<?php if ( '' !== $btn_text ) : ?>
									<div class="fp-hs__cta">
										<a class="fp-hs__btn" href="<?php echo esc_url( $btn_url ); ?>">
											<span><?php echo esc_html( $btn_text ); ?></span>
											<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
												<path d="M3 8h10M9.5 4.5L13 8l-3.5 3.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
											</svg>
										</a>
									</div>
								<?php endif; ?>
							</div>
						</div>

						<?php if ( $mobile_img ) : ?>
							<div class="fp-hs__mobile-media<?php echo $has_custom_mobile ? ' is-custom-mobile' : ''; ?>" aria-hidden="true">
								<img
									src="<?php echo esc_url( $mobile_img ); ?>"
									alt="<?php echo esc_attr( wp_strip_all_tags( str_replace( "\n", ' ', $title ) ) ); ?>"
									<?php echo $is_first ? 'fetchpriority="high"' : 'loading="lazy"'; ?>
								>
							</div>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>

			<?php if ( $show_arrows ) : ?>
				<button type="button" class="fp-hs__arrow fp-hs__arrow--prev" aria-label="<?php esc_attr_e( 'Previous slide', 'foodpacks-core' ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
						<path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</button>
				<button type="button" class="fp-hs__arrow fp-hs__arrow--next" aria-label="<?php esc_attr_e( 'Next slide', 'foodpacks-core' ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
						<path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</button>
			<?php endif; ?>

			<?php if ( $show_dots ) : ?>
				<div class="fp-hs__dots" role="tablist" aria-label="<?php esc_attr_e( 'Slide pagination', 'foodpacks-core' ); ?>">
					<?php foreach ( $slides as $index => $slide ) : ?>
						<button
							type="button"
							class="fp-hs__dot<?php echo 0 === $index ? ' is-active' : ''; ?>"
							role="tab"
							aria-selected="<?php echo 0 === $index ? 'true' : 'false'; ?>"
							aria-label="<?php echo esc_attr( sprintf( __( 'Go to slide %d', 'foodpacks-core' ), $index + 1 ) ); ?>"
							data-slide-to="<?php echo esc_attr( (string) $index ); ?>"
						></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * Register Hero Slider admin menu item in Dashboard.
	 */
	public static function admin_menu() {
		add_menu_page(
			__( 'Hero Slider', 'foodpacks-core' ),
			__( 'Hero Slider', 'foodpacks-core' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render_admin_page' ),
			'dashicons-images-alt2',
			26
		);
	}

	/**
	 * Enqueue media uploader and admin UI CSS/JS.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function admin_assets( $hook ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook ) {
			return;
		}
		wp_enqueue_media();

		$css = FP_CORE_DIR . 'assets/css/admin-hero-slider.css';
		$js  = FP_CORE_DIR . 'assets/js/admin-hero-slider.js';

		if ( file_exists( $css ) ) {
			wp_enqueue_style( 'fp-admin-hero-slider', FP_CORE_URL . 'assets/css/admin-hero-slider.css', array(), filemtime( $css ) );
		}
		if ( file_exists( $js ) ) {
			wp_enqueue_script( 'fp-admin-hero-slider', FP_CORE_URL . 'assets/js/admin-hero-slider.js', array( 'jquery' ), filemtime( $js ), true );
			wp_localize_script(
				'fp-admin-hero-slider',
				'fpHeroAdmin',
				array(
					'mediaTitle'   => __( 'Select Slide Image', 'foodpacks-core' ),
					'mediaButton'  => __( 'Use this image', 'foodpacks-core' ),
					'confirmReset' => __( 'Reset all slides back to the 3 default designs?', 'foodpacks-core' ),
					'confirmDel'   => __( 'Remove this slide?', 'foodpacks-core' ),
					'minSlides'    => __( 'At least one slide is required.', 'foodpacks-core' ),
				)
			);
		}
	}

	/**
	 * Save slides and settings from Dashboard form.
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'foodpacks-core' ) );
		}
		check_admin_referer( self::NONCE_ACTION, self::NONCE_NAME );

		$raw_slides = isset( $_POST['fp_slides'] ) && is_array( $_POST['fp_slides'] ) ? wp_unslash( $_POST['fp_slides'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean      = array();

		foreach ( $raw_slides as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$eyebrow = isset( $row['eyebrow'] ) ? sanitize_text_field( $row['eyebrow'] ) : '';
			$title   = isset( $row['title'] ) ? sanitize_textarea_field( $row['title'] ) : '';
			$sub     = isset( $row['subtitle'] ) ? sanitize_textarea_field( $row['subtitle'] ) : '';
			$btext   = isset( $row['btn_text'] ) ? sanitize_text_field( $row['btn_text'] ) : '';
			$burl    = isset( $row['btn_url'] ) ? sanitize_text_field( $row['btn_url'] ) : '';
			$img_id  = isset( $row['image_id'] ) ? absint( $row['image_id'] ) : 0;
			$img_url = isset( $row['image_url'] ) ? sanitize_text_field( $row['image_url'] ) : '';
			$mob_id  = isset( $row['mobile_image_id'] ) ? absint( $row['mobile_image_id'] ) : 0;
			$mob_url = isset( $row['mobile_image_url'] ) ? sanitize_text_field( $row['mobile_image_url'] ) : '';
			$theme   = ( isset( $row['theme'] ) && 'dark' === $row['theme'] ) ? 'dark' : 'light';

			if ( '' === $title && '' === $img_url && 0 === $img_id ) {
				continue;
			}

			$clean[] = array(
				'eyebrow'          => $eyebrow,
				'title'            => $title,
				'subtitle'         => $sub,
				'btn_text'         => $btext,
				'btn_url'          => $burl,
				'image_id'         => $img_id,
				'image_url'        => $img_url,
				'mobile_image_id'  => $mob_id,
				'mobile_image_url' => $mob_url,
				'theme'            => $theme,
			);
		}

		if ( ! empty( $clean ) ) {
			update_option( self::OPTION_SLIDES, $clean );
		}

		$raw_settings = isset( $_POST['fp_settings'] ) && is_array( $_POST['fp_settings'] ) ? wp_unslash( $_POST['fp_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$settings     = array(
			'autoplay'    => ! empty( $raw_settings['autoplay'] ) ? 1 : 0,
			'interval'    => isset( $raw_settings['interval'] ) ? max( 2, min( 15, (int) $raw_settings['interval'] ) ) : 5,
			'show_arrows' => ! empty( $raw_settings['show_arrows'] ) ? 1 : 0,
			'show_dots'   => ! empty( $raw_settings['show_dots'] ) ? 1 : 0,
		);
		update_option( self::OPTION_SETTINGS, $settings );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => self::MENU_SLUG,
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Reset slides back to the 3 defaults.
	 */
	public static function handle_reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'foodpacks-core' ) );
		}
		check_admin_referer( 'fp_hero_slider_reset', 'fp_reset_nonce' );

		delete_option( self::OPTION_SLIDES );
		delete_option( self::OPTION_SETTINGS );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => self::MENU_SLUG,
					'reset' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Render a single slide editor card.
	 *
	 * @param int|string $index Slide index or `__INDEX__` template placeholder.
	 * @param array      $slide Slide data.
	 * @param array      $quick_links Suggested URLs.
	 */
	protected static function render_slide_card( $index, array $slide, array $quick_links ) {
		$is_tpl      = ( '__INDEX__' === (string) $index );
		$num_label   = $is_tpl ? '#' : ( (int) $index + 1 );
		$eyebrow     = isset( $slide['eyebrow'] ) ? $slide['eyebrow'] : '';
		$title       = isset( $slide['title'] ) ? $slide['title'] : '';
		$subtitle    = isset( $slide['subtitle'] ) ? $slide['subtitle'] : '';
		$btn_text    = isset( $slide['btn_text'] ) ? $slide['btn_text'] : '';
		$btn_url     = isset( $slide['btn_url'] ) ? $slide['btn_url'] : '';
		$image_id    = isset( $slide['image_id'] ) ? (int) $slide['image_id'] : 0;
		$image_url   = isset( $slide['image_url'] ) ? (string) $slide['image_url'] : '';
		$mob_id      = isset( $slide['mobile_image_id'] ) ? (int) $slide['mobile_image_id'] : 0;
		$mob_url     = isset( $slide['mobile_image_url'] ) ? (string) $slide['mobile_image_url'] : '';
		$theme       = ( isset( $slide['theme'] ) && 'dark' === $slide['theme'] ) ? 'dark' : 'light';
		$preview_src = self::resolve_image_url( $image_id, $image_url );
		$mob_src     = self::resolve_image_url( $mob_id, $mob_url );
		$title_flat  = wp_strip_all_tags( str_replace( "\n", ' ', (string) $title ) );
		?>
		<div class="fp-adm-slide" data-index="<?php echo esc_attr( (string) $index ); ?>">
			<div class="fp-adm-slide__head">
				<div class="fp-adm-slide__titlebar">
					<span class="fp-adm-slide__badge">Slide <span class="fp-adm-slide__num"><?php echo esc_html( (string) $num_label ); ?></span></span>
					<strong class="fp-adm-slide__preview-title"><?php echo esc_html( $title_flat ? $title_flat : __( 'New Slide', 'foodpacks-core' ) ); ?></strong>
				</div>
				<div class="fp-adm-slide__actions">
					<button type="button" class="button button-small fp-adm-move-up" title="<?php esc_attr_e( 'Move Up', 'foodpacks-core' ); ?>">↑</button>
					<button type="button" class="button button-small fp-adm-move-down" title="<?php esc_attr_e( 'Move Down', 'foodpacks-core' ); ?>">↓</button>
					<button type="button" class="button button-small button-link-delete fp-adm-remove"><?php esc_html_e( 'Remove', 'foodpacks-core' ); ?></button>
				</div>
			</div>

			<div class="fp-adm-slide__body">
				<div class="fp-adm-col">
					<div class="fp-adm-field">
						<label><?php esc_html_e( 'Top Eyebrow Tagline', 'foodpacks-core' ); ?></label>
						<input type="text" class="regular-text" name="fp_slides[<?php echo esc_attr( (string) $index ); ?>][eyebrow]" value="<?php echo esc_attr( $eyebrow ); ?>" placeholder="e.g. FOOD PACKAGING SOLUTIONS">
					</div>

					<div class="fp-adm-field">
						<label><?php esc_html_e( 'Headline (press Enter for line breaks)', 'foodpacks-core' ); ?></label>
						<textarea class="large-text fp-adm-title-input" rows="3" name="fp_slides[<?php echo esc_attr( (string) $index ); ?>][title]" placeholder="Enter main slide heading"><?php echo esc_textarea( $title ); ?></textarea>
					</div>

					<div class="fp-adm-field">
						<label><?php esc_html_e( 'Subtitle / Description', 'foodpacks-core' ); ?></label>
						<textarea class="large-text" rows="2" name="fp_slides[<?php echo esc_attr( (string) $index ); ?>][subtitle]" placeholder="Short description below heading"><?php echo esc_textarea( $subtitle ); ?></textarea>
					</div>

					<div class="fp-adm-row2">
						<div class="fp-adm-field">
							<label><?php esc_html_e( 'Button Text (leave blank to hide)', 'foodpacks-core' ); ?></label>
							<input type="text" class="regular-text" name="fp_slides[<?php echo esc_attr( (string) $index ); ?>][btn_text]" value="<?php echo esc_attr( $btn_text ); ?>" placeholder="Explore Our Range">
						</div>
						<div class="fp-adm-field">
							<label><?php esc_html_e( 'Button Link URL', 'foodpacks-core' ); ?></label>
							<input type="text" class="regular-text" list="fp-hero-quick-links" name="fp_slides[<?php echo esc_attr( (string) $index ); ?>][btn_url]" value="<?php echo esc_attr( $btn_url ); ?>" placeholder="/shop/">
						</div>
					</div>

					<div class="fp-adm-field">
						<label><?php esc_html_e( 'Text Contrast Style', 'foodpacks-core' ); ?></label>
						<select name="fp_slides[<?php echo esc_attr( (string) $index ); ?>][theme]">
							<option value="light" <?php selected( $theme, 'light' ); ?>><?php esc_html_e( 'Light Banner (Warm cream background + Dark brown text)', 'foodpacks-core' ); ?></option>
							<option value="dark" <?php selected( $theme, 'dark' ); ?>><?php esc_html_e( 'Dark Banner (Dark gradient overlay + White text)', 'foodpacks-core' ); ?></option>
						</select>
					</div>
				</div>

				<div class="fp-adm-col fp-adm-col--media">
					<div class="fp-adm-media-box">
						<label><?php esc_html_e( 'Desktop Banner Image (Recommended: 1600×580 or 16:9 with products on right)', 'foodpacks-core' ); ?></label>
						<div class="fp-adm-preview<?php echo $preview_src ? ' has-img' : ''; ?>">
							<?php if ( $preview_src ) : ?>
								<img src="<?php echo esc_url( $preview_src ); ?>" alt="">
							<?php else : ?>
								<span><?php esc_html_e( 'No image selected', 'foodpacks-core' ); ?></span>
							<?php endif; ?>
						</div>
						<input type="hidden" class="fp-adm-img-id" name="fp_slides[<?php echo esc_attr( (string) $index ); ?>][image_id]" value="<?php echo esc_attr( (string) $image_id ); ?>">
						<input type="hidden" class="fp-adm-img-url" name="fp_slides[<?php echo esc_attr( (string) $index ); ?>][image_url]" value="<?php echo esc_attr( $image_url ); ?>">
						<div class="fp-adm-media-btns">
							<button type="button" class="button fp-adm-pick-img"><?php esc_html_e( 'Choose / Upload Image', 'foodpacks-core' ); ?></button>
							<button type="button" class="button button-link-delete fp-adm-clear-img"><?php esc_html_e( 'Clear', 'foodpacks-core' ); ?></button>
						</div>
					</div>

					<div class="fp-adm-media-box">
						<label><?php esc_html_e( 'Mobile Image (Optional)', 'foodpacks-core' ); ?></label>
						<p class="description"><?php esc_html_e( 'If left blank, the desktop image products are automatically cropped & centered cleanly for mobile.', 'foodpacks-core' ); ?></p>
						<div class="fp-adm-preview fp-adm-preview--sm<?php echo $mob_src ? ' has-img' : ''; ?>">
							<?php if ( $mob_src ) : ?>
								<img src="<?php echo esc_url( $mob_src ); ?>" alt="">
							<?php else : ?>
								<span><?php esc_html_e( 'Auto from desktop image', 'foodpacks-core' ); ?></span>
							<?php endif; ?>
						</div>
						<input type="hidden" class="fp-adm-img-id" name="fp_slides[<?php echo esc_attr( (string) $index ); ?>][mobile_image_id]" value="<?php echo esc_attr( (string) $mob_id ); ?>">
						<input type="hidden" class="fp-adm-img-url" name="fp_slides[<?php echo esc_attr( (string) $index ); ?>][mobile_image_url]" value="<?php echo esc_attr( $mob_url ); ?>">
						<div class="fp-adm-media-btns">
							<button type="button" class="button fp-adm-pick-img"><?php esc_html_e( 'Choose Mobile Image', 'foodpacks-core' ); ?></button>
							<button type="button" class="button button-link-delete fp-adm-clear-img"><?php esc_html_e( 'Clear', 'foodpacks-core' ); ?></button>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Dashboard page.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$slides   = self::get_slides();
		$settings = self::get_settings();

		$quick_links = array( '/shop/' => __( 'All Products (/shop/)', 'foodpacks-core' ) );
		$cats        = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
		if ( is_array( $cats ) ) {
			foreach ( $cats as $term ) {
				if ( 'uncategorized' === $term->slug ) {
					continue;
				}
				$quick_links[ '/product-category/' . $term->slug . '/' ] = $term->name;
			}
		}
		?>
		<div class="wrap fp-adm-wrap">
			<h1><?php esc_html_e( 'Hero Banner Slider', 'foodpacks-core' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Manage the homepage hero banner slides, images, text, and button links. Changes appear automatically on desktop and mobile.', 'foodpacks-core' ); ?>
			</p>

			<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Hero slider updated successfully.', 'foodpacks-core' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'Slides restored to default settings.', 'foodpacks-core' ); ?></p></div>
			<?php endif; ?>

			<datalist id="fp-hero-quick-links">
				<?php foreach ( $quick_links as $path => $label ) : ?>
					<option value="<?php echo esc_attr( $path ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</datalist>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fp-hero-admin-form">
				<input type="hidden" name="action" value="fp_save_hero_slider">
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

				<div class="fp-adm-settings-card">
					<h2><?php esc_html_e( 'Slider Behaviour', 'foodpacks-core' ); ?></h2>
					<div class="fp-adm-settings-row">
						<label class="fp-adm-check">
							<input type="checkbox" name="fp_settings[autoplay]" value="1" <?php checked( ! empty( $settings['autoplay'] ) ); ?>>
							<span><?php esc_html_e( 'Auto-rotate slides', 'foodpacks-core' ); ?></span>
						</label>
						<label class="fp-adm-inline">
							<span><?php esc_html_e( 'Slide interval (seconds):', 'foodpacks-core' ); ?></span>
							<input type="number" min="2" max="15" name="fp_settings[interval]" value="<?php echo esc_attr( (string) $settings['interval'] ); ?>" style="width:70px">
						</label>
						<label class="fp-adm-check">
							<input type="checkbox" name="fp_settings[show_arrows]" value="1" <?php checked( ! empty( $settings['show_arrows'] ) ); ?>>
							<span><?php esc_html_e( 'Show prev/next arrows', 'foodpacks-core' ); ?></span>
						</label>
						<label class="fp-adm-check">
							<input type="checkbox" name="fp_settings[show_dots]" value="1" <?php checked( ! empty( $settings['show_dots'] ) ); ?>>
							<span><?php esc_html_e( 'Show bottom dots', 'foodpacks-core' ); ?></span>
						</label>
					</div>
				</div>

				<div id="fp-adm-slides-list">
					<?php foreach ( $slides as $idx => $slide ) : ?>
						<?php self::render_slide_card( $idx, $slide, $quick_links ); ?>
					<?php endforeach; ?>
				</div>

				<div class="fp-adm-footer-bar">
					<button type="button" class="button button-secondary button-large" id="fp-adm-add-slide">
						+ <?php esc_html_e( 'Add New Slide', 'foodpacks-core' ); ?>
					</button>
					<button type="submit" class="button button-primary button-large">
						<?php esc_html_e( 'Save Slider Changes', 'foodpacks-core' ); ?>
					</button>
				</div>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fp-adm-reset-form">
				<input type="hidden" name="action" value="fp_reset_hero_slider">
				<?php wp_nonce_field( 'fp_hero_slider_reset', 'fp_reset_nonce' ); ?>
				<button type="submit" class="button button-link-delete" id="fp-adm-reset-btn">
					<?php esc_html_e( 'Restore Default 3 Slides', 'foodpacks-core' ); ?>
				</button>
			</form>

			<script type="text/template" id="fp-adm-slide-tpl">
				<?php
				self::render_slide_card(
					'__INDEX__',
					array(
						'eyebrow'          => 'FEATURED COLLECTION',
						'title'            => "New Collection\nHeadline",
						'subtitle'         => 'Describe this collection or promotional highlight.',
						'btn_text'         => 'Explore Our Range',
						'btn_url'          => '/shop/',
						'image_id'         => 0,
						'image_url'        => '',
						'mobile_image_id'  => 0,
						'mobile_image_url' => '',
						'theme'            => 'light',
					),
					$quick_links
				);
				?>
			</script>
		</div>
		<?php
	}
}
