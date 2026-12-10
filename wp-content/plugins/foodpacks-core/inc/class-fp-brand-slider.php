<?php
/**
 * Customer Brand Logo Marquee Slider with WordPress Dashboard management.
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customer Brand Slider module.
 */
class FP_Brand_Slider {

	const OPTION_ITEMS    = 'fp_brand_slider_items';
	const OPTION_SETTINGS = 'fp_brand_slider_settings';
	const MENU_SLUG       = 'fp-brand-slider';
	const NONCE_ACTION    = 'fp_brand_slider_save';
	const NONCE_NAME      = 'fp_brand_slider_nonce';

	/**
	 * Track whether Home page injection already rendered once.
	 *
	 * @var bool
	 */
	private static $rendered_on_home = false;

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_shortcode( 'fp_brand_slider', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'frontend_assets' ), 37 );

		// Print right below the "Why should you choose us" section on the Home page.
		add_action( 'elementor/frontend/container/after_render', array( __CLASS__, 'inject_on_home' ), 15, 1 );

		// Admin dashboard menu & handlers.
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_post_fp_save_brand_slider', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_fp_reset_brand_slider', array( __CLASS__, 'handle_reset' ) );
	}

	/**
	 * Default sample partner brand items using assets bundled with the plugin.
	 *
	 * @return array[]
	 */
	public static function default_items() {
		$defaults = array(
			array(
				'name' => 'Ekko',
				'file' => 'ekko.png',
			),
			array(
				'name' => 'Le Meridien',
				'file' => 'le_meridien.png',
			),
			array(
				'name' => 'FedEx',
				'file' => 'fedex.png',
			),
			array(
				'name' => 'Sena Gems',
				'file' => 'sena_gems.png',
			),
			array(
				'name' => 'Ysanne',
				'file' => 'ysanne.png',
			),
			array(
				'name' => 'Crest',
				'file' => 'crest_monogram_r.png',
			),
			array(
				'name' => 'Greenware',
				'file' => 'greenware.png',
			),
		);

		$items = array();
		foreach ( $defaults as $row ) {
			$rel_path = 'dev/assets/brands/' . $row['file'];
			if ( ! file_exists( FP_CORE_DIR . $rel_path ) ) {
				continue;
			}
			$items[] = array(
				'name'    => $row['name'],
				'url'     => '',
				'img_id'  => 0,
				'img_url' => FP_CORE_URL . $rel_path,
			);
		}
		return $items;
	}

	/**
	 * Default section copy & marquee settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'enabled'     => 1,
			'title'       => __( 'Trusted by Leading Hospitality & Dining Brands', 'foodpacks-core' ),
			'subtitle'    => __( "We take pride in being the preferred packaging partner for Sri Lanka's top-tier hotels and international restaurants", 'foodpacks-core' ),
			'speed'       => 28,
			'logo_height' => 62,
			'pause_hover' => 1,
			'grayscale'   => 0,
		);
	}

	/**
	 * Get saved brand items (falling back to defaults on first install).
	 *
	 * @return array[]
	 */
	public static function get_items() {
		$items = get_option( self::OPTION_ITEMS, null );
		if ( ! is_array( $items ) ) {
			return self::default_items();
		}
		return array_values( $items );
	}

	/**
	 * Get saved slider settings merged with defaults.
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
	 * Resolve attachment ID first, falling back to stored URL.
	 *
	 * @param int    $img_id  Attachment ID.
	 * @param string $img_url Fallback image URL.
	 * @return string
	 */
	public static function resolve_image_url( $img_id, $img_url ) {
		$img_id = absint( $img_id );
		if ( $img_id > 0 ) {
			$src = wp_get_attachment_image_url( $img_id, 'medium_large' );
			if ( ! $src ) {
				$src = wp_get_attachment_image_url( $img_id, 'full' );
			}
			if ( $src ) {
				return $src;
			}
		}
		return is_string( $img_url ) ? trim( $img_url ) : '';
	}

	/**
	 * Automatically render Customer Brand Slider after `.fp-sec--why` on the front page.
	 *
	 * @param object $element Elementor container instance.
	 */
	public static function inject_on_home( $element ) {
		if ( self::$rendered_on_home || ! is_front_page() || is_admin() || ! is_object( $element ) || ! method_exists( $element, 'get_settings' ) ) {
			return;
		}
		if ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return;
		}
		$settings = self::get_settings();
		if ( empty( $settings['enabled'] ) ) {
			return;
		}
		$classes = (string) $element->get_settings( 'css_classes' );
		if ( false !== strpos( $classes, 'fp-sec--why' ) ) {
			self::$rendered_on_home = true;
			echo self::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * Enqueue frontend CSS and JS when needed.
	 */
	public static function frontend_assets() {
		$settings   = self::get_settings();
		$is_home_ok = is_front_page() && ! empty( $settings['enabled'] );
		if ( ! $is_home_ok ) {
			global $post;
			if ( ! $post || ! has_shortcode( (string) $post->post_content, 'fp_brand_slider' ) ) {
				return;
			}
		}

		$css = FP_CORE_DIR . 'assets/css/brand-slider.css';
		$js  = FP_CORE_DIR . 'assets/js/brand-slider.js';

		if ( file_exists( $css ) ) {
			wp_enqueue_style( 'fp-brand-slider', FP_CORE_URL . 'assets/css/brand-slider.css', array(), filemtime( $css ) );
		}
		if ( file_exists( $js ) ) {
			wp_enqueue_script( 'fp-brand-slider', FP_CORE_URL . 'assets/js/brand-slider.js', array(), filemtime( $js ), true );
		}
	}

	/**
	 * Shortcode callback `[fp_brand_slider]`.
	 *
	 * @return string
	 */
	public static function shortcode() {
		return self::render();
	}

	/**
	 * Render Customer Brand Slider HTML.
	 *
	 * @return string
	 */
	public static function render() {
		$items    = self::get_items();
		$settings = self::get_settings();

		$logos = array();
		foreach ( $items as $item ) {
			$src = self::resolve_image_url( isset( $item['img_id'] ) ? $item['img_id'] : 0, isset( $item['img_url'] ) ? $item['img_url'] : '' );
			if ( '' === $src ) {
				continue;
			}
			$logos[] = array(
				'src'  => $src,
				'name' => isset( $item['name'] ) ? trim( (string) $item['name'] ) : '',
				'url'  => isset( $item['url'] ) ? trim( (string) $item['url'] ) : '',
			);
		}

		if ( empty( $logos ) ) {
			return '';
		}

		$speed       = max( 10, min( 80, (int) $settings['speed'] ) );
		$logo_height = max( 32, min( 110, (int) $settings['logo_height'] ) );
		$pause_hover = ! empty( $settings['pause_hover'] );
		$grayscale   = ! empty( $settings['grayscale'] );
		$title       = isset( $settings['title'] ) ? trim( (string) $settings['title'] ) : '';
		$subtitle    = isset( $settings['subtitle'] ) ? trim( (string) $settings['subtitle'] ) : '';

		$wrap_classes = array( 'fp-bs' );
		if ( $pause_hover ) {
			$wrap_classes[] = 'fp-bs--pause-hover';
		}
		if ( $grayscale ) {
			$wrap_classes[] = 'fp-bs--grayscale';
		}

		ob_start();
		?>
		<section
			class="<?php echo esc_attr( implode( ' ', $wrap_classes ) ); ?>"
			style="--fp-bs-duration: <?php echo esc_attr( (string) $speed ); ?>s; --fp-bs-logo-h: <?php echo esc_attr( (string) $logo_height ); ?>px;"
			aria-label="<?php echo esc_attr( $title ? $title : __( 'Customer Brands', 'foodpacks-core' ) ); ?>"
		>
			<div class="fp-bs__inner">
				<?php if ( '' !== $title || '' !== $subtitle ) : ?>
					<header class="fp-bs__head">
						<?php if ( '' !== $title ) : ?>
							<h2 class="fp-bs__title"><?php echo esc_html( $title ); ?></h2>
						<?php endif; ?>
						<?php if ( '' !== $subtitle ) : ?>
							<p class="fp-bs__sub"><?php echo esc_html( $subtitle ); ?></p>
						<?php endif; ?>
					</header>
				<?php endif; ?>

				<div class="fp-bs__viewport">
					<div class="fp-bs__track">
						<ul class="fp-bs__group" data-fp-bs-primary="1">
							<?php foreach ( $logos as $logo ) : ?>
								<li class="fp-bs__item">
									<?php if ( '' !== $logo['url'] ) : ?>
										<a class="fp-bs__link" href="<?php echo esc_url( $logo['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $logo['name'] ? $logo['name'] : __( 'Customer brand', 'foodpacks-core' ) ); ?>">
											<img class="fp-bs__img" src="<?php echo esc_url( $logo['src'] ); ?>" alt="<?php echo esc_attr( $logo['name'] ); ?>" loading="lazy">
										</a>
									<?php else : ?>
										<span class="fp-bs__card">
											<img class="fp-bs__img" src="<?php echo esc_url( $logo['src'] ); ?>" alt="<?php echo esc_attr( $logo['name'] ); ?>" loading="lazy">
										</span>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}

	/**
	 * Register Dashboard menu page right beneath Category Slider.
	 */
	public static function admin_menu() {
		add_menu_page(
			__( 'Customer Brands', 'foodpacks-core' ),
			__( 'Customer Brands', 'foodpacks-core' ),
			'manage_options',
			self::MENU_SLUG,
			array( __CLASS__, 'render_admin_page' ),
			'dashicons-awards',
			28
		);
	}

	/**
	 * Enqueue WP Media Library uploader and admin UI assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function admin_assets( $hook ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook ) {
			return;
		}
		wp_enqueue_media();

		$css = FP_CORE_DIR . 'assets/css/admin-brand-slider.css';
		$js  = FP_CORE_DIR . 'assets/js/admin-brand-slider.js';

		if ( file_exists( $css ) ) {
			wp_enqueue_style( 'fp-admin-brand-slider', FP_CORE_URL . 'assets/css/admin-brand-slider.css', array(), filemtime( $css ) );
		}
		if ( file_exists( $js ) ) {
			wp_enqueue_script( 'fp-admin-brand-slider', FP_CORE_URL . 'assets/js/admin-brand-slider.js', array( 'jquery' ), filemtime( $js ), true );
			wp_localize_script(
				'fp-admin-brand-slider',
				'fpBrandAdmin',
				array(
					'mediaMultiTitle'  => __( 'Upload or Select Customer Brand Logos', 'foodpacks-core' ),
					'mediaMultiButton' => __( 'Add Selected Logos', 'foodpacks-core' ),
					'mediaOneTitle'    => __( 'Replace Customer Brand Logo', 'foodpacks-core' ),
					'mediaOneButton'   => __( 'Use This Logo', 'foodpacks-core' ),
					'confirmReset'     => __( 'Restore sample brand logos and default heading?', 'foodpacks-core' ),
					'confirmDel'       => __( 'Remove this brand logo?', 'foodpacks-core' ),
					'defaultLabel'     => __( 'Brand Logo', 'foodpacks-core' ),
				)
			);
		}
	}

	/**
	 * Handle admin form save.
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'foodpacks-core' ) );
		}
		check_admin_referer( self::NONCE_ACTION, self::NONCE_NAME );

		$raw_items = isset( $_POST['fp_brand_items'] ) && is_array( $_POST['fp_brand_items'] ) ? wp_unslash( $_POST['fp_brand_items'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean     = array();

		foreach ( $raw_items as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$name    = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
			$url     = isset( $row['url'] ) ? esc_url_raw( trim( (string) $row['url'] ) ) : '';
			$img_id  = isset( $row['img_id'] ) ? absint( $row['img_id'] ) : 0;
			$img_url = isset( $row['img_url'] ) ? esc_url_raw( trim( (string) $row['img_url'] ) ) : '';

			if ( 0 === $img_id && '' === $img_url ) {
				continue;
			}

			$clean[] = array(
				'name'    => $name,
				'url'     => $url,
				'img_id'  => $img_id,
				'img_url' => $img_url,
			);
		}

		update_option( self::OPTION_ITEMS, $clean );

		$raw_settings = isset( $_POST['fp_brand_settings'] ) && is_array( $_POST['fp_brand_settings'] ) ? wp_unslash( $_POST['fp_brand_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$settings     = array(
			'enabled'     => ! empty( $raw_settings['enabled'] ) ? 1 : 0,
			'title'       => isset( $raw_settings['title'] ) ? sanitize_text_field( $raw_settings['title'] ) : '',
			'subtitle'    => isset( $raw_settings['subtitle'] ) ? sanitize_textarea_field( $raw_settings['subtitle'] ) : '',
			'speed'       => isset( $raw_settings['speed'] ) ? max( 10, min( 80, (int) $raw_settings['speed'] ) ) : 28,
			'logo_height' => isset( $raw_settings['logo_height'] ) ? max( 32, min( 110, (int) $raw_settings['logo_height'] ) ) : 62,
			'pause_hover' => ! empty( $raw_settings['pause_hover'] ) ? 1 : 0,
			'grayscale'   => ! empty( $raw_settings['grayscale'] ) ? 1 : 0,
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
	 * Handle admin form reset to defaults.
	 */
	public static function handle_reset() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'foodpacks-core' ) );
		}
		check_admin_referer( 'fp_brand_slider_reset', 'fp_brand_reset_nonce' );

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
	 * Render a single brand logo admin card.
	 *
	 * @param int|string $index Card index or `__INDEX__`.
	 * @param array      $item  Item data.
	 */
	protected static function render_item_card( $index, array $item ) {
		$is_tpl  = ( '__INDEX__' === (string) $index );
		$num     = $is_tpl ? '#' : ( (int) $index + 1 );
		$name    = isset( $item['name'] ) ? (string) $item['name'] : '';
		$url     = isset( $item['url'] ) ? (string) $item['url'] : '';
		$img_id  = isset( $item['img_id'] ) ? (int) $item['img_id'] : 0;
		$img_url = isset( $item['img_url'] ) ? (string) $item['img_url'] : '';
		$src     = self::resolve_image_url( $img_id, $img_url );
		?>
		<div class="fp-badm-card" data-index="<?php echo esc_attr( (string) $index ); ?>">
			<div class="fp-badm-card__head">
				<div class="fp-badm-card__titlebar">
					<span class="fp-badm-badge">#<span class="fp-badm-num"><?php echo esc_html( (string) $num ); ?></span></span>
					<strong class="fp-badm-preview-name"><?php echo esc_html( '' !== $name ? $name : __( 'Brand Logo', 'foodpacks-core' ) ); ?></strong>
				</div>
				<div class="fp-badm-actions">
					<button type="button" class="button button-small fp-badm-up" title="<?php esc_attr_e( 'Move Up', 'foodpacks-core' ); ?>">&#8593;</button>
					<button type="button" class="button button-small fp-badm-down" title="<?php esc_attr_e( 'Move Down', 'foodpacks-core' ); ?>">&#8595;</button>
					<button type="button" class="button button-small button-link-delete fp-badm-del"><?php esc_html_e( 'Remove', 'foodpacks-core' ); ?></button>
				</div>
			</div>

			<div class="fp-badm-card__body">
				<div class="fp-badm-thumb <?php echo $src ? '' : 'is-empty'; ?>">
					<?php if ( $src ) : ?>
						<img src="<?php echo esc_url( $src ); ?>" alt="<?php echo esc_attr( $name ); ?>">
					<?php else : ?>
						<span><?php esc_html_e( 'No logo selected', 'foodpacks-core' ); ?></span>
					<?php endif; ?>
				</div>

				<input type="hidden" class="fp-badm-img-id" name="fp_brand_items[<?php echo esc_attr( (string) $index ); ?>][img_id]" value="<?php echo esc_attr( (string) $img_id ); ?>">
				<input type="hidden" class="fp-badm-img-url" name="fp_brand_items[<?php echo esc_attr( (string) $index ); ?>][img_url]" value="<?php echo esc_attr( $img_url ); ?>">

				<div class="fp-badm-field fp-badm-img-btns">
					<button type="button" class="button fp-badm-pick-one"><?php esc_html_e( 'Upload / Change Logo', 'foodpacks-core' ); ?></button>
				</div>

				<div class="fp-badm-field">
					<label><?php esc_html_e( 'Brand Name (Alt Text)', 'foodpacks-core' ); ?></label>
					<input type="text" class="fp-badm-name-input" name="fp_brand_items[<?php echo esc_attr( (string) $index ); ?>][name]" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( 'e.g. Hilton Hotels & Resorts', 'foodpacks-core' ); ?>">
				</div>

				<div class="fp-badm-field">
					<label><?php esc_html_e( 'Optional Website Link', 'foodpacks-core' ); ?></label>
					<input type="url" name="fp_brand_items[<?php echo esc_attr( (string) $index ); ?>][url]" value="<?php echo esc_attr( $url ); ?>" placeholder="https://...">
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render WordPress Dashboard Admin Page.
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$items    = self::get_items();
		$settings = self::get_settings();
		?>
		<div class="wrap fp-badm-wrap">
			<h1><?php esc_html_e( 'Customer Brand Slider', 'foodpacks-core' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Upload partner and hospitality brand logos here. They glide seamlessly in the "Trusted by Leading Hospitality & Dining Brands" slider on the Home page (or anywhere via shortcode [fp_brand_slider]).', 'foodpacks-core' ); ?>
			</p>

			<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Customer brand slider updated successfully.', 'foodpacks-core' ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $_GET['reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'Restored default sample brands and heading.', 'foodpacks-core' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="fp-brand-admin-form">
				<input type="hidden" name="action" value="fp_save_brand_slider">
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

				<div class="fp-badm-settings">
					<h2><?php esc_html_e( 'Section Copy & Marquee Behaviour', 'foodpacks-core' ); ?></h2>

					<div class="fp-badm-settings-grid">
						<div class="fp-badm-field">
							<label for="fp_bs_title"><?php esc_html_e( 'Heading', 'foodpacks-core' ); ?></label>
							<input type="text" id="fp_bs_title" name="fp_brand_settings[title]" value="<?php echo esc_attr( (string) $settings['title'] ); ?>">
						</div>

						<div class="fp-badm-field">
							<label for="fp_bs_sub"><?php esc_html_e( 'Subheading', 'foodpacks-core' ); ?></label>
							<input type="text" id="fp_bs_sub" name="fp_brand_settings[subtitle]" value="<?php echo esc_attr( (string) $settings['subtitle'] ); ?>">
						</div>
					</div>

					<div class="fp-badm-settings-row">
						<label class="fp-badm-check">
							<input type="checkbox" name="fp_brand_settings[enabled]" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?>>
							<span><?php esc_html_e( 'Show on Home page', 'foodpacks-core' ); ?></span>
						</label>

						<label class="fp-badm-inline">
							<span><?php esc_html_e( 'Loop speed (sec):', 'foodpacks-core' ); ?></span>
							<input type="number" min="10" max="80" name="fp_brand_settings[speed]" value="<?php echo esc_attr( (string) $settings['speed'] ); ?>" style="width:70px">
						</label>

						<label class="fp-badm-inline">
							<span><?php esc_html_e( 'Logo height (px):', 'foodpacks-core' ); ?></span>
							<input type="number" min="32" max="110" name="fp_brand_settings[logo_height]" value="<?php echo esc_attr( (string) $settings['logo_height'] ); ?>" style="width:70px">
						</label>

						<label class="fp-badm-check">
							<input type="checkbox" name="fp_brand_settings[pause_hover]" value="1" <?php checked( ! empty( $settings['pause_hover'] ) ); ?>>
							<span><?php esc_html_e( 'Pause when hovered', 'foodpacks-core' ); ?></span>
						</label>

						<label class="fp-badm-check">
							<input type="checkbox" name="fp_brand_settings[grayscale]" value="1" <?php checked( ! empty( $settings['grayscale'] ) ); ?>>
							<span><?php esc_html_e( 'Subtle muted logos (colour on hover)', 'foodpacks-core' ); ?></span>
						</label>
					</div>
				</div>

				<div class="fp-badm-toolbar">
					<button type="button" class="button button-primary button-large" id="fp-badm-add-multi">
						+ <?php esc_html_e( 'Upload / Add Brand Logos (Select Multiple)', 'foodpacks-core' ); ?>
					</button>
					<button type="button" class="button button-secondary button-large" id="fp-badm-add-blank">
						+ <?php esc_html_e( 'Add Single Empty Card', 'foodpacks-core' ); ?>
					</button>
				</div>

				<div id="fp-badm-list">
					<?php foreach ( $items as $idx => $item ) : ?>
						<?php self::render_item_card( $idx, $item ); ?>
					<?php endforeach; ?>
				</div>

				<div class="fp-badm-footer">
					<button type="submit" class="button button-primary button-large">
						<?php esc_html_e( 'Save Brand Slider', 'foodpacks-core' ); ?>
					</button>
				</div>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="fp-badm-reset-form">
				<input type="hidden" name="action" value="fp_reset_brand_slider">
				<?php wp_nonce_field( 'fp_brand_slider_reset', 'fp_brand_reset_nonce' ); ?>
				<button type="submit" class="button button-link-delete" id="fp-badm-reset">
					<?php esc_html_e( 'Restore Default Sample Brands', 'foodpacks-core' ); ?>
				</button>
			</form>

			<script type="text/template" id="fp-badm-tpl">
				<?php
				self::render_item_card(
					'__INDEX__',
					array(
						'name'    => '',
						'url'     => '',
						'img_id'  => 0,
						'img_url' => '',
					)
				);
				?>
			</script>
		</div>
		<?php
	}
}
