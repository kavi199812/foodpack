<?php
/**
 * Single product page: Volume Discounts cards, "I need to print my logo" panel and the live price line.
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end markup and assets for tier pricing and logo printing.
 */
class FP_Product_Options {

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_action( 'woocommerce_before_add_to_cart_form', array( __CLASS__, 'volume_cards' ), 5 );
		// Variable products: after the variations table. Simple products: before the quantity.
		add_action( 'woocommerce_after_variations_table', array( __CLASS__, 'print_toggle' ), 4 );
		add_action( 'woocommerce_after_variations_table', array( __CLASS__, 'print_upload' ), 6 );
		add_action( 'woocommerce_after_variations_table', array( __CLASS__, 'print_panel' ), 10 );
		add_action( 'woocommerce_before_add_to_cart_quantity', array( __CLASS__, 'print_toggle_simple' ), 0 );
		add_action( 'woocommerce_before_add_to_cart_quantity', array( __CLASS__, 'print_upload_simple' ), 1 );
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'print_panel_simple' ), 5 );
		add_action( 'woocommerce_before_add_to_cart_quantity', array( __CLASS__, 'quantity_label' ), 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
	}

	/**
	 * "Quantity" heading above the quantity box and button, as designed.
	 */
	public static function quantity_label() {
		if ( is_product() ) {
			echo '<span class="fp-qty-label">' . esc_html__( 'Quantity', 'foodpacks-core' ) . '</span>';
		}
	}

	/**
	 * Does this page need the tier / print UI?
	 *
	 * @param WC_Product|false $product Product.
	 * @return bool
	 */
	private static function applies( $product ) {
		return $product && ( FP_Pricing::tiers( $product->get_id() ) || FP_Pricing::print_enabled( $product->get_id() ) );
	}

	/**
	 * Price used for the cards before a variation is chosen: the lowest one, as in the "Rs 33.00" headline.
	 *
	 * @param WC_Product $product Product.
	 * @return float
	 */
	private static function start_price( $product ) {
		return $product->is_type( 'variable' ) ? (float) $product->get_variation_price( 'min', true ) : (float) wc_get_price_to_display( $product );
	}

	/**
	 * Enqueue script and style on product pages that use them.
	 */
	public static function assets() {
		if ( ! is_product() ) {
			return;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product ) {
			return;
		}

		wp_enqueue_style( 'fp-product', FP_CORE_URL . 'assets/css/product.css', array(), filemtime( FP_CORE_DIR . 'assets/css/product.css' ) );
		wp_enqueue_script( 'fp-product', FP_CORE_URL . 'assets/js/product.js', array( 'jquery' ), filemtime( FP_CORE_DIR . 'assets/js/product.js' ), true );

		$config             = FP_Pricing::front_config( $product );
		$config['minBase']  = self::start_price( $product );
		$config['variable'] = $product->is_type( 'variable' );
		wp_localize_script(
			'fp-product',
			'fpProduct',
			array(
				'config'   => $config,
				'stock'    => FP_Stock::front_config( $product ),
				'rest'     => esc_url_raw( rest_url( FP_Logo::NS . '/logo' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'maxBytes' => FP_Logo::MAX_BYTES,
				'money'    => array(
					'symbol'   => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
					'decimals' => wc_get_price_decimals(),
					'thousand' => wc_get_price_thousand_separator(),
					'decimal'  => wc_get_price_decimal_separator(),
				),
				'i18n'     => array(
					'items'         => __( 'Items', 'foodpacks-core' ),
					'viewMore'      => __( 'View More', 'foodpacks-core' ),
					'viewLess'      => __( 'View Less', 'foodpacks-core' ),
					'selectOptions' => __( 'Choose your options to see the price.', 'foodpacks-core' ),
					'confirmFirst'  => __( 'Confirm your logo colours to include printing in the price.', 'foodpacks-core' ),
					'analysing'     => __( 'Analysing your logo…', 'foodpacks-core' ),
					'badType'       => __( 'Please upload a PNG, JPG, GIF, WebP or SVG file.', 'foodpacks-core' ),
					'tooBig'        => __( 'The file is larger than 5 MB.', 'foodpacks-core' ),
					'failed'        => __( 'The upload failed. Please try again.', 'foodpacks-core' ),
					'onlyHave'      => __( 'Sorry, we currently have only %d available.', 'foodpacks-core' ),
					'noneLeft'      => __( 'Sorry, this item is currently unavailable.', 'foodpacks-core' ),
					'askWhatsapp'   => __( 'Need more? Ask us on WhatsApp', 'foodpacks-core' ),
					'selectOptionsBtn' => __( 'Select options', 'foodpacks-core' ),
					'addToCart'     => __( 'Add to cart', 'foodpacks-core' ),
					'removeLogo'    => __( 'Remove logo', 'foodpacks-core' ),
					'addLogo'       => __( 'Add your logo', 'foodpacks-core' ),
					'needConfirm'   => __( 'Please press the "Confirm" button under your logo before adding to the cart.', 'foodpacks-core' ),
					'needLogo'      => __( 'Please upload your logo and confirm its colours, or untick "I need to print my logo".', 'foodpacks-core' ),
				),
			)
		);
	}

	/**
	 * "Volume Discounts" cards: clean 3-column table inside a rounded cream card.
	 * Columns: [Quantity Range] [XX% OFF Badge] [Discounted Unit Price]
	 */
	public static function volume_cards() {
		global $product;
		if ( ! $product || ! FP_Pricing::tiers( $product->get_id() ) ) {
			return;
		}
		$tiers = array_filter(
			array_reverse( FP_Pricing::tiers( $product->get_id() ) ),
			static function ( $tier ) {
				return $tier['pct'] > 0;
			}
		);
		if ( ! $tiers ) {
			return;
		}
		$start = self::start_price( $product );
		?>
		<div class="fp-volume" data-fp-volume>
			<h4 class="fp-volume__title">
				<span class="fp-volume__bullet">•</span>
				<?php esc_html_e( 'Volume Discounts', 'foodpacks-core' ); ?>
			</h4>
			<div class="fp-volume__card">
				<div class="fp-volume__list">
					<?php
					foreach ( $tiers as $tier ) :
						$unit = FP_Pricing::tier_unit_price( $start, array( $tier ), $tier['min'] );
						$min_fmt = number_format_i18n( $tier['min'] );
						if ( ! empty( $tier['max'] ) && $tier['max'] > 0 ) {
							$label = sprintf( '%s – %s', $min_fmt, number_format_i18n( $tier['max'] ) );
						} else {
							$label = sprintf( '%s and above', $min_fmt );
						}
						$pct_clean = rtrim( rtrim( number_format( $tier['pct'], 1, '.', '' ), '0' ), '.' );
						?>
						<div class="fp-tier" data-min="<?php echo esc_attr( $tier['min'] ); ?>" data-pct="<?php echo esc_attr( $tier['pct'] ); ?>">
							<span class="fp-tier__range"><?php echo esc_html( $label ); ?></span>
							<span class="fp-tier__badge"><?php echo esc_html( $pct_clean ); ?>% OFF</span>
							<span class="fp-tier__price">
								<strong data-fp-unit><?php echo wp_kses_post( wc_price( $unit ) ); ?></strong>
							</span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Print panel for simple products (variable products use the variations hook).
	 */
	public static function print_panel_simple() {
		global $product;
		if ( $product && ! $product->is_type( 'variable' ) ) {
			self::print_panel();
		}
	}

	/**
	 * Hidden fields that travel with add-to-cart, plus the live price line.
	 */
	public static function print_panel() {
		global $product;
		if ( ! self::applies( $product ) ) {
			return;
		}
		?>
		<div class="fp-print" data-fp-print>
			<?php if ( FP_Pricing::print_enabled( $product->get_id() ) ) : ?>
				<input type="hidden" name="fp_print" value="0" data-fp-field="print">
				<input type="hidden" name="fp_logo_token" value="" data-fp-field="token">
				<input type="hidden" name="fp_logo_colors" value="" data-fp-field="colors">
			<?php endif; ?>
			<div class="fp-live" data-fp-live aria-live="polite"></div>
		</div>
		<?php
	}

	/**
	 * Logo toggle & Live Cart Value row:
	 * Left: [ ] I need to print my logo
	 * Right: [ 🛒 Cart Value: Rs 33.00 ]
	 */
	public static function print_toggle() {
		global $product;
		if ( ! $product || ! is_product() ) {
			return;
		}
		$printable = FP_Pricing::print_enabled( $product->get_id() );
		$start     = self::start_price( $product );
		?>
		<div class="fp-action-bar">
			<div class="fp-action-bar__left">
				<?php if ( $printable ) : ?>
					<label class="fp-print__toggle">
						<input type="checkbox" class="fp-print__check" data-fp-print-check>
						<span><?php esc_html_e( 'I need to print my logo', 'foodpacks-core' ); ?></span>
					</label>
				<?php endif; ?>
			</div>
			<div class="fp-action-bar__right">
				<div class="fp-cart-value-pill" data-fp-cart-val-pill>
					<svg class="fp-cart-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/>
						<path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
					</svg>
					<div class="fp-cart-val-info">
						<span class="fp-cart-val-label"><?php esc_html_e( 'Cart Value:', 'foodpacks-core' ); ?></span>
						<span class="fp-cart-val-amount" data-fp-cart-val-amount><?php echo wp_kses_post( wc_price( $start ) ); ?></span>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Logo upload, colour result and confirmation: a full-width row under the variations row, shown when the checkbox is
	 * ticked.
	 */
	public static function print_upload() {
		global $product;
		if ( ! $product || ! is_product() || ! FP_Pricing::print_enabled( $product->get_id() ) ) {
			return;
		}
		?>
		<div class="fp-print__panel" data-fp-print-panel hidden>
			<p class="fp-print__hint"><?php esc_html_e( 'Upload your logo (PNG, JPG, GIF, WebP or SVG, up to 5 MB). We count its colours for you.', 'foodpacks-core' ); ?></p>
			<label class="fp-print__upload">
				<input type="file" class="fp-print__file" data-fp-file accept=".png,.jpg,.jpeg,.gif,.webp,.svg,image/png,image/jpeg,image/gif,image/webp,image/svg+xml">
				<span class="fp-print__upload-btn"><?php esc_html_e( 'Choose logo file', 'foodpacks-core' ); ?></span>
			</label>
			<div class="fp-print__preview" data-fp-preview hidden></div>
			<div class="fp-print__status" data-fp-status role="status" aria-live="polite"></div>
			<div class="fp-print__result" data-fp-result hidden></div>
		</div>
		<?php
	}

	/**
	 * Checkbox for simple products (variable products use the variations hook).
	 */
	public static function print_toggle_simple() {
		global $product;
		if ( $product && ! $product->is_type( 'variable' ) ) {
			self::print_toggle();
		}
	}

	/**
	 * Upload row for simple products (variable products use the variations hook).
	 */
	public static function print_upload_simple() {
		global $product;
		if ( $product && ! $product->is_type( 'variable' ) ) {
			self::print_upload();
		}
	}
}
