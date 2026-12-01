<?php
/**
 * Category Icon Bar Slider (below Hero Banner) with WordPress Dashboard management.
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Category Strip Slider module.
 */
class FP_Category_Slider {

	const OPTION_ITEMS    = 'fp_category_slider_items';
	const OPTION_SETTINGS = 'fp_category_slider_settings';
	const MENU_SLUG       = 'fp-category-slider';
	const NONCE_ACTION    = 'fp_category_slider_save';
	const NONCE_NAME      = 'fp_category_slider_nonce';

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_shortcode( 'fp_category_slider', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'frontend_assets' ), 36 );

		// Print directly below the Hero Slider on the front page.
		add_action( 'elementor/frontend/container/after_render', array( __CLASS__, 'inject_below_hero' ), 15, 1 );

		// Admin dashboard menu & handlers.
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_post_fp_save_category_slider', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_fp_reset_category_slider', array( __CLASS__, 'handle_reset' ) );
	}

	/**
	 * Built-in crisp brown line-art SVG icons matching the FoodPacks aesthetic.
	 *
	 * @return array<string, array{label:string, svg:string}>
	 */
	public static function icons() {
		return array(
			'gift-box'       => array(
				'label' => 'Gift / Food Box',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="13" width="20" height="14" rx="1"/><rect x="4.5" y="9" width="23" height="4" rx="1"/><path d="M16 9v18M16 9c-2-3.5-6-3.5-6-1s3.5 1 6 1zm0 0c2-3.5 6-3.5 6-1s-3.5 1-6 1z"/></svg>',
			),
			'cup-saucer'     => array(
				'label' => 'Cups & Containers',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10h14v7a7 7 0 0 1-14 0v-7z"/><path d="M21 11.5h2.5a2.5 2.5 0 0 1 0 5H21"/><path d="M5 24.5h18"/><ellipse cx="14" cy="10" rx="7" ry="1.8"/></svg>',
			),
			'paper-bag'      => array(
				'label' => 'Paper Bags & Pouches',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M8 10h16l1.5 17h-19L8 10z"/><path d="M12 10V7.5a4 4 0 0 1 8 0V10"/><path d="M9.5 23h13"/></svg>',
			),
			'wrapping-roll'  => array(
				'label' => 'Wrapping & Accessories',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="21" cy="10.5" rx="3.5" ry="4.5" transform="rotate(-35 21 10.5)"/><path d="M17.5 8l-9 9a4 4 0 0 0 5.6 5.6l9-9"/><circle cx="21" cy="10.5" r="1.2"/><path d="M8.5 17l5.5 5.5M6.5 23.5l3-3"/></svg>',
			),
			'cake'           => array(
				'label' => 'Cake & Confectionery',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 5c1 1.5 1 2.8 0 3.5-1-.7-1-2 0-3.5z"/><path d="M16 8.5V12"/><rect x="7" y="12" width="18" height="10" rx="1.5"/><path d="M7 16.5c1.5 1.2 3 1.2 4.5 0s3-1.2 4.5 0 3 1.2 4.5 0 3-1.2 4.5 0"/><path d="M4.5 22h23M9 26h14M16 22v4"/></svg>',
			),
			'food-jar'       => array(
				'label' => 'Packed Food & Giftware',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="10.5" y="5.5" width="11" height="3" rx="1"/><path d="M11 8.5h10l1.5 3v13a2 2 0 0 1-2 2h-9a2 2 0 0 1-2-2v-13l1.5-3z"/><rect x="11.5" y="14.5" width="9" height="6.5" rx="0.5"/></svg>',
			),
			'sparkles'       => array(
				'label' => 'Seasonal Products',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12.5 6l1.3 4.2L18 11.5l-4.2 1.3L12.5 17l-1.3-4.2L7 11.5l4.2-1.3L12.5 6z"/><path d="M22.5 13l1 3 3 1-3 1-1 3-1-3-3-1 3-1 1-3z"/><path d="M14 20l.8 2.2 2.2.8-2.2.8L14 26l-.8-2.2-2.2-.8 2.2-.8L14 20z"/></svg>',
			),
			'hotel-bed'      => array(
				'label' => 'Hotel & Resort Supplies',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 15V9.5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2V15"/><rect x="4.5" y="15" width="23" height="7.5" rx="1.2"/><rect x="8.5" y="11" width="6" height="4" rx="1"/><rect x="17.5" y="11" width="6" height="4" rx="1"/><path d="M7 22.5v3M25 22.5v3"/></svg>',
			),
			'hygiene-shield' => array(
				'label' => 'Healthcare & Hygiene',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 4.5l9 3.5v7.5c0 6-3.8 10.6-9 12-5.2-1.4-9-6-9-12V8l9-3.5z"/><path d="M16 11.5v8M12 15.5h8"/></svg>',
			),
			'takeaway-box'   => array(
				'label' => 'Takeaway Box',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M7 12l9-5 9 5v11l-9 5-9-5V12z"/><path d="M7 12l9 5 9-5M16 17v11M11.5 9.5l9 5"/></svg>',
			),
			'cutlery'        => array(
				'label' => 'Plates & Cutlery',
				'svg'   => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10 5v7a3 3 0 0 0 6 0V5M13 5v22M22 5v22M22 5c2.5 2 3 5.5 3 9h-3"/></svg>',
			),
		);
	}

	/**
	 * Default 9 category strip items matching the user's design.
	 *
	 * @return array[]
	 */
	public static function default_items() {
		return array(
			array(
				'title'    => "Food Boxes &\nGift Boxes",
				'url'      => '/product-category/gift-boxes/',
				'icon'     => 'gift-box',
				'img_id'   => 0,
				'img_url'  => '',
			),
			array(
				'title'    => "Cups,\nContainers &\nTrays",
				'url'      => '/product-category/cups/',
				'icon'     => 'cup-saucer',
				'img_id'   => 0,
				'img_url'  => '',
			),
			array(
				'title'    => "Bags &\nPouches",
				'url'      => '/product-category/paper-bags/',
				'icon'     => 'paper-bag',
				'img_id'   => 0,
				'img_url'  => '',
			),
			array(
				'title'    => "Wrapping &\nAccessories",
				'url'      => '/product-category/custom-packaging/',
				'icon'     => 'wrapping-roll',
				'img_id'   => 0,
				'img_url'  => '',
			),
			array(
				'title'    => "Cake &\nConfectionery\nSupplies",
				'url'      => '/shop/',
				'icon'     => 'cake',
				'img_id'   => 0,
				'img_url'  => '',
			),
			array(
				'title'    => "Packed Food\n& Giftware",
				'url'      => '/shop/',
				'icon'     => 'food-jar',
				'img_id'   => 0,
				'img_url'  => '',
			),
			array(
				'title'    => "Seasonal\nProducts",
				'url'      => '/shop/',
				'icon'     => 'sparkles',
				'img_id'   => 0,
				'img_url'  => '',
			),
			array(
				'title'    => "Hotel &\nResort\nSupplies",
				'url'      => '/shop/',
				'icon'     => 'hotel-bed',
				'img_id'   => 0,
				'img_url'  => '',
			),
			array(
				'title'    => "Healthcare &\nHygiene\nProducts",
				'url'      => '/shop/',
				'icon'     => 'hygiene-shield',
				'img_id'   => 0,
				'img_url'  => '',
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
			'visible_desktop' => 9,
			'autoplay'        => 0,
			'interval'        => 4,
			'show_arrows'     => 'auto', // 'always' | 'auto' | 'none'
		);
	}

	/**
	 * Get saved or default items.
	 *
	 * @return array[]
	 */
	public static function get_items() {
		$saved = get_option( self::OPTION_ITEMS, null );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return self::default_items();
		}
		return array_values( $saved );
	}

	/**
	 * Get saved or default settings.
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
	 * Resolve image URL for custom icon.
	 *
	 * @param int    $id  Attachment ID.
	 * @param string $url Fallback URL.
	 * @return string
	 */
	public static function resolve_image_url( $id, $url ) {
		$id = (int) $id;
		if ( $id > 0 ) {
			$src = wp_get_attachment_image_url( $id, 'thumbnail' );
			if ( $src ) {
				return $src;
			}
		}
		return trim( (string) $url );
	}

	/**
	 * Resolve link URL cleanly across localhost & production.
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
	 * Inject Category Strip Slider right below the Hero Slider on the front page.
	 *
	 * @param object $element Elementor element.
	 */
	public static function inject_below_hero( $element ) {
		if ( ! is_front_page() || ! is_object( $element ) || ! method_exists( $element, 'get_settings' ) ) {
			return;
		}
		if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}
		$classes = (string) $element->get_settings( 'css_classes' );
		if ( false !== strpos( $classes, 'fp-sec--hero' ) ) {
			echo self::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Enqueue frontend CSS and JS.
	 */
	public static function frontend_assets() {
		if ( ! is_front_page() ) {
			global $post;
			if ( ! $post || ! has_shortcode( (string) $post->post_content, 'fp_category_slider' ) ) {
				return;
			}
		}

		$css = FP_CORE_DIR . 'assets/css/category-slider.css';
		$js  = FP_CORE_DIR . 'assets/js/category-slider.js';

		if ( file_exists( $css ) ) {
			wp_enqueue_style( 'fp-category-slider', FP_CORE_URL . 'assets/css/category-slider.css', array(), filemtime( $css ) );
		}
		if ( file_exists( $js ) ) {
			wp_enqueue_script( 'fp-category-slider', FP_CORE_URL . 'assets/js/category-slider.js', array(), filemtime( $js ), true );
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
	 * Render Category Strip Slider HTML.
	 *
	 * @return string
	 */
	public static function render() {
		$items    = self::get_items();
		$settings = self::get_settings();
		$icons    = self::icons();

		if ( empty( $items ) ) {
			return '';
		}

		$visible_desktop = max( 4, min( 12, (int) $settings['visible_desktop'] ) );
		$autoplay        = ! empty( $settings['autoplay'] ) ? '1' : '0';
		$interval        = max( 2, min( 12, (int) $settings['interval'] ) ) * 1000;
		$arrow_mode      = in_array( $settings['show_arrows'], array( 'always', 'auto', 'none' ), true ) ? $settings['show_arrows'] : 'auto';
		$has_overflow    = count( $items ) > $visible_desktop;

		ob_start();
		?>
		<section
			class="fp-cs-wrap"
			aria-label="<?php esc_attr_e( 'Product Categories', 'foodpacks-core' ); ?>"
		>
			<div
				class="fp-cs fp-cs--arrows-<?php echo esc_attr( $arrow_mode ); ?><?php echo $has_overflow ? ' has-desktop-overflow' : ''; ?>"
				style="--fp-cs-cols: <?php echo esc_attr( (string) min( $visible_desktop, count( $items ) ) ); ?>;"
				data-autoplay="<?php echo esc_attr( $autoplay ); ?>"
				data-interval="<?php echo esc_attr( (string) $interval ); ?>"
			>
				<button type="button" class="fp-cs__arrow fp-cs__arrow--prev" aria-label="<?php esc_attr_e( 'Previous categories', 'foodpacks-core' ); ?>">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
						<path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</button>

				<div class="fp-cs__viewport">
					<ul class="fp-cs__track">
						<?php foreach ( $items as $item ) : ?>
							<?php
							$title    = isset( $item['title'] ) ? trim( (string) $item['title'] ) : '';
							$url      = self::resolve_link_url( isset( $item['url'] ) ? $item['url'] : '' );
							$icon_key = isset( $item['icon'] ) && isset( $icons[ $item['icon'] ] ) ? $item['icon'] : 'gift-box';
							$img_src  = self::resolve_image_url( isset( $item['img_id'] ) ? $item['img_id'] : 0, isset( $item['img_url'] ) ? $item['img_url'] : '' );
							?>
							<li class="fp-cs__item">
								<a class="fp-cs__link" href="<?php echo esc_url( $url ); ?>">
									<span class="fp-cs__icon" aria-hidden="true">
										<?php if ( $img_src ) : ?>
											<img src="<?php echo esc_url( $img_src ); ?>" alt="" loading="lazy">
										<?php else : ?>
											<?php echo $icons[ $icon_key ]['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										<?php endif; ?>
									</span>
									<span class="fp-cs__label"><?php echo nl2br( esc_html( $title ) ); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>

				<button type="button" class="fp-cs__arrow fp-cs__arrow--next" aria-label="<?php esc_attr_e( 'Next categories', 'foodpacks-core' ); ?>">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
						<path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
					</svg>
				</button>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * Register Dashboard menu page right beneath Hero Slider.
	 */
	public static function admin_menu() {
		add_menu_page(
			__( 'Category Slider', 'foodpacks-core' ),
			__( 'Category Slider', 'foodpacks-core' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render_admin_page' ),
			'dashicons-grid-view',
			27
		);
	}

	/**
	 * Enqueue media uploader and admin UI assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function admin_assets( $hook ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook ) {
			return;
		}
		wp_enqueue_media();

		$css = FP_CORE_DIR . 'assets/css/admin-category-slider.css';
		$js  = FP_CORE_DIR . 'assets/js/admin-category-slider.js';

		if ( file_exists( $css ) ) {
			wp_enqueue_style( 'fp-admin-category-slider', FP_CORE_URL . 'assets/css/admin-category-slider.css', array(), filemtime( $css ) );
		}
		if ( file_exists( $js ) ) {
			wp_enqueue_script( 'fp-admin-category-slider', FP_CORE_URL . 'assets/js/admin-category-slider.js', array( 'jquery' ), filemtime( $js ), true );
			wp_localize_script(
				'fp-admin-category-slider',
				'fpCatAdmin',
				array(
					'mediaTitle'   => __( 'Select Category Icon Image', 'foodpacks-core' ),
					'mediaButton'  => __( 'Use this icon', 'foodpacks-core' ),
					'confirmReset' => __( 'Restore all 9 default categories?', 'foodpacks-core' ),
					'confirmDel'   => __( 'Remove this category item?', 'foodpacks-core' ),
					'minItems'     => __( 'At least one category item is required.', 'foodpacks-core' ),
				)
			);
		}
	}

	/**
	 * Save category slider items and settings.
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'foodpacks-core' ) );
		}
		check_admin_referer( self::NONCE_ACTION, self::NONCE_NAME );

		$icons     = self::icons();
		$raw_items = isset( $_POST['fp_cat_items'] ) && is_array( $_POST['fp_cat_items'] ) ? wp_unslash( $_POST['fp_cat_items'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean     = array();

		foreach ( $raw_items as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$title   = isset( $row['title'] ) ? sanitize_textarea_field( $row['title'] ) : '';
			$url     = isset( $row['url'] ) ? sanitize_text_field( $row['url'] ) : '';
			$icon    = isset( $row['icon'] ) && isset( $icons[ $row['icon'] ] ) ? $row['icon'] : 'gift-box';
			$img_id  = isset( $row['img_id'] ) ? absint( $row['img_id'] ) : 0;
			$img_url = isset( $row['img_url'] ) ? sanitize_text_field( $row['img_url'] ) : '';

			if ( '' === $title ) {
				continue;
			}

			$clean[] = array(
				'title'   => $title,
				'url'     => $url,
				'icon'    => $icon,
				'img_id'  => $img_id,
				'img_url' => $img_url,
			);
		}

		if ( ! empty( $clean ) ) {
			update_option( self::OPTION_ITEMS, $clean );
		}

		$raw_settings = isset( $_POST['fp_cat_settings'] ) && is_array( $_POST['fp_cat_settings'] ) ? wp_unslash( $_POST['fp_cat_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$arrow_mode   = isset( $raw_settings['show_arrows'] ) && in_array( $raw_settings['show_arrows'], array( 'always', 'auto', 'none' ), true ) ? $raw_settings['show_arrows'] : 'auto';
		$settings     = array(
			'visible_desktop' => isset( $raw_settings['visible_desktop'] ) ? max( 4, min( 12, (int) $raw_settings['visible_desktop'] ) ) : 9,
			'autoplay'        => ! empty( $raw_settings['autoplay'] ) ? 1 : 0,
			'interval'        => isset( $raw_settings['interval'] ) ? max( 2, min( 12, (int) $raw_settings['interval'] ) ) : 4,
			'show_arrows'     => $arrow_mode,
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
	 * Reset category slider to defaults.
	 */
	public static function handle_reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'foodpacks-core' ) );
		}
		check_admin_referer( 'fp_category_slider_reset', 'fp_cat_reset_nonce' );

		delete_option( self::OPTION_ITEMS );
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
	 * Render a single category item editor card.
	 *
	 * @param int|string $index Item index or `__INDEX__`.
	 * @param array      $item  Item data.
	 * @param array      $icons Built-in icon definitions.
	 */
	protected static function render_item_card( $index, array $item, array $icons ) {
		$is_tpl   = ( '__INDEX__' === (string) $index );
		$num      = $is_tpl ? '#' : ( (int) $index + 1 );
		$title    = isset( $item['title'] ) ? $item['title'] : '';
		$url      = isset( $item['url'] ) ? $item['url'] : '';
		$icon_key = isset( $item['icon'] ) && isset( $icons[ $item['icon'] ] ) ? $item['icon'] : 'gift-box';
		$img_id   = isset( $item['img_id'] ) ? (int) $item['img_id'] : 0;
		$img_url  = isset( $item['img_url'] ) ? (string) $item['img_url'] : '';
		$img_src  = self::resolve_image_url( $img_id, $img_url );
		$flat     = wp_strip_all_tags( str_replace( "\n", ' ', (string) $title ) );
		?>
		<div class="fp-cadm-card" data-index="<?php echo esc_attr( (string) $index ); ?>">
			<div class="fp-cadm-card__head">
				<div class="fp-cadm-card__titlebar">
					<span class="fp-cadm-badge">#<span class="fp-cadm-num"><?php echo esc_html( (string) $num ); ?></span></span>
					<span class="fp-cadm-mini-icon">
						<?php if ( $img_src ) : ?>
							<img src="<?php echo esc_url( $img_src ); ?>" alt="">
						<?php else : ?>
							<?php echo $icons[ $icon_key ]['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php endif; ?>
					</span>
					<strong class="fp-cadm-preview-title"><?php echo esc_html( $flat ? $flat : __( 'Category Item', 'foodpacks-core' ) ); ?></strong>
				</div>
				<div class="fp-cadm-actions">
					<button type="button" class="button button-small fp-cadm-up" title="<?php esc_attr_e( 'Move Up', 'foodpacks-core' ); ?>">↑</button>
					<button type="button" class="button button-small fp-cadm-down" title="<?php esc_attr_e( 'Move Down', 'foodpacks-core' ); ?>">↓</button>
					<button type="button" class="button button-small button-link-delete fp-cadm-del"><?php esc_html_e( 'Remove', 'foodpacks-core' ); ?></button>
				</div>
			</div>

			<div class="fp-cadm-card__body">
				<div class="fp-cadm-field">
					<label><?php esc_html_e( 'Label (press Enter for line breaks)', 'foodpacks-core' ); ?></label>
					<textarea class="fp-cadm-title-input" rows="2" name="fp_cat_items[<?php echo esc_attr( (string) $index ); ?>][title]"><?php echo esc_textarea( $title ); ?></textarea>
				</div>

				<div class="fp-cadm-field">
					<label><?php esc_html_e( 'Link URL (Category or Shop Page)', 'foodpacks-core' ); ?></label>
					<input type="text" list="fp-cat-quick-links" name="fp_cat_items[<?php echo esc_attr( (string) $index ); ?>][url]" value="<?php echo esc_attr( $url ); ?>" placeholder="/product-category/...">
				</div>

				<div class="fp-cadm-field">
					<label><?php esc_html_e( 'Built-in Line Icon', 'foodpacks-core' ); ?></label>
					<select class="fp-cadm-icon-select" name="fp_cat_items[<?php echo esc_attr( (string) $index ); ?>][icon]">
						<?php foreach ( $icons as $key => $info ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $icon_key, $key ); ?>><?php echo esc_html( $info['label'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="fp-cadm-field">
					<label><?php esc_html_e( 'Or Custom Icon Image (Optional)', 'foodpacks-core' ); ?></label>
					<input type="hidden" class="fp-cadm-img-id" name="fp_cat_items[<?php echo esc_attr( (string) $index ); ?>][img_id]" value="<?php echo esc_attr( (string) $img_id ); ?>">
					<input type="hidden" class="fp-cadm-img-url" name="fp_cat_items[<?php echo esc_attr( (string) $index ); ?>][img_url]" value="<?php echo esc_attr( $img_url ); ?>">
					<div class="fp-cadm-img-btns">
						<button type="button" class="button fp-cadm-pick-img"><?php esc_html_e( 'Upload / Pick Icon', 'foodpacks-core' ); ?></button>
						<button type="button" class="button button-link-delete fp-cadm-clear-img" <?php echo $img_src ? '' : 'style="display:none"'; ?>><?php esc_html_e( 'Use Line Icon Instead', 'foodpacks-core' ); ?></button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Dashboard Admin Page.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$items    = self::get_items();
		$settings = self::get_settings();
		$icons    = self::icons();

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
		$pages = get_pages( array( 'number' => 20 ) );
		foreach ( $pages as $p ) {
			$slug = get_page_uri( $p->ID );
			if ( $slug ) {
				$quick_links[ '/' . $slug . '/' ] = $p->post_title;
			}
		}
		?>
		<div class="wrap fp-cadm-wrap">
			<h1><?php esc_html_e( 'Category Bar Slider', 'foodpacks-core' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Edit the icon category slider displayed right beneath the hero banner. Update titles, links, icons, and slide behaviour.', 'foodpacks-core' ); ?>
			</p>

			<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Category slider updated successfully.', 'foodpacks-core' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'Restored default 9 categories.', 'foodpacks-core' ); ?></p></div>
			<?php endif; ?>

			<datalist id="fp-cat-quick-links">
				<?php foreach ( $quick_links as $path => $label ) : ?>
					<option value="<?php echo esc_attr( $path ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</datalist>

			<div id="fp-cadm-svg-map" style="display:none">
				<?php foreach ( $icons as $key => $info ) : ?>
					<div data-icon-key="<?php echo esc_attr( $key ); ?>"><?php echo $info['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php endforeach; ?>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fp-cat-admin-form">
				<input type="hidden" name="action" value="fp_save_category_slider">
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

				<div class="fp-cadm-settings">
					<h2><?php esc_html_e( 'Slider Behaviour', 'foodpacks-core' ); ?></h2>
					<div class="fp-cadm-settings-row">
						<label class="fp-cadm-inline">
							<span><?php esc_html_e( 'Columns visible on Desktop:', 'foodpacks-core' ); ?></span>
							<input type="number" min="4" max="12" name="fp_cat_settings[visible_desktop]" value="<?php echo esc_attr( (string) $settings['visible_desktop'] ); ?>" style="width:65px">
						</label>
						<label class="fp-cadm-inline">
							<span><?php esc_html_e( 'Navigation arrows:', 'foodpacks-core' ); ?></span>
							<select name="fp_cat_settings[show_arrows]">
								<option value="auto" <?php selected( $settings['show_arrows'], 'auto' ); ?>><?php esc_html_e( 'Auto (when scrollable / mobile)', 'foodpacks-core' ); ?></option>
								<option value="always" <?php selected( $settings['show_arrows'], 'always' ); ?>><?php esc_html_e( 'Always show', 'foodpacks-core' ); ?></option>
								<option value="none" <?php selected( $settings['show_arrows'], 'none' ); ?>><?php esc_html_e( 'Hide', 'foodpacks-core' ); ?></option>
							</select>
						</label>
						<label class="fp-cadm-check">
							<input type="checkbox" name="fp_cat_settings[autoplay]" value="1" <?php checked( ! empty( $settings['autoplay'] ) ); ?>>
							<span><?php esc_html_e( 'Auto-scroll when overflowing', 'foodpacks-core' ); ?></span>
						</label>
						<label class="fp-cadm-inline">
							<span><?php esc_html_e( 'Interval (sec):', 'foodpacks-core' ); ?></span>
							<input type="number" min="2" max="12" name="fp_cat_settings[interval]" value="<?php echo esc_attr( (string) $settings['interval'] ); ?>" style="width:65px">
						</label>
					</div>
				</div>

				<div id="fp-cadm-list">
					<?php foreach ( $items as $idx => $item ) : ?>
						<?php self::render_item_card( $idx, $item, $icons ); ?>
					<?php endforeach; ?>
				</div>

				<div class="fp-cadm-footer">
					<button type="button" class="button button-secondary button-large" id="fp-cadm-add">
						+ <?php esc_html_e( 'Add Category Item', 'foodpacks-core' ); ?>
					</button>
					<button type="submit" class="button button-primary button-large">
						<?php esc_html_e( 'Save Category Slider', 'foodpacks-core' ); ?>
					</button>
				</div>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fp-cadm-reset-form">
				<input type="hidden" name="action" value="fp_reset_category_slider">
				<?php wp_nonce_field( 'fp_category_slider_reset', 'fp_cat_reset_nonce' ); ?>
				<button type="submit" class="button button-link-delete" id="fp-cadm-reset">
					<?php esc_html_e( 'Restore Default 9 Categories', 'foodpacks-core' ); ?>
				</button>
			</form>

			<script type="text/template" id="fp-cadm-tpl">
				<?php
				self::render_item_card(
					'__INDEX__',
					array(
						'title'   => "New\nCategory",
						'url'     => '/shop/',
						'icon'    => 'gift-box',
						'img_id'  => 0,
						'img_url' => '',
					),
					$icons
				);
				?>
			</script>
		</div>
		<?php
	}
}
