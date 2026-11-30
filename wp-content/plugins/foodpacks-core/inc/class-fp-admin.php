<?php
/**
 * Admin: global printing costs (S, I, ...) and per-product tier / printing fields.
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Back-end settings.
 */
class FP_Admin {

	const PAGE       = 'fp-print-pricing';
	const TEXTS_PAGE = 'fp-product-texts';

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		// Own tab: the General tab does not exist on variable products, which are the main use here.
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'product_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'product_panel' ) );
		add_action( 'admin_head', array( __CLASS__, 'tab_icon' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_product_fields' ) );
	}

	/**
	 * WooCommerce > Print pricing.
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Print pricing', 'foodpacks-core' ),
			__( 'Print pricing', 'foodpacks-core' ),
			'manage_woocommerce',
			self::PAGE,
			array( __CLASS__, 'render_page' )
		);
		add_submenu_page(
			'woocommerce',
			__( 'Product page texts', 'foodpacks-core' ),
			__( 'Product page texts', 'foodpacks-core' ),
			'manage_woocommerce',
			self::TEXTS_PAGE,
			array( __CLASS__, 'render_texts_page' )
		);
	}

	/**
	 * WooCommerce > Product page texts: FAQ / Delivery / Terms shown in the product accordion.
	 */
	public static function render_texts_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Product page texts', 'foodpacks-core' ); ?></h1>
			<p><?php esc_html_e( 'FAQ, Delivery and Terms appear under "Add to cart" on every product page; a section with no text is hidden.', 'foodpacks-core' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( self::TEXTS_PAGE ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="<?php echo esc_attr( FP_Stock::WHATSAPP_OPTION ); ?>"><?php esc_html_e( 'WhatsApp number', 'foodpacks-core' ); ?></label></th>
						<td><input type="text" class="regular-text" id="<?php echo esc_attr( FP_Stock::WHATSAPP_OPTION ); ?>" name="<?php echo esc_attr( FP_Stock::WHATSAPP_OPTION ); ?>" value="<?php echo esc_attr( (string) get_option( FP_Stock::WHATSAPP_OPTION, '0771247849' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Customers who ask for more than the available stock get a WhatsApp enquiry button that messages this number. A leading 0 is treated as Sri Lanka (+94).', 'foodpacks-core' ); ?></p></td>
					</tr>
					<?php foreach ( FP_Product_Page::text_tabs() as $key => $tab ) : ?>
						<tr>
							<th scope="row"><label for="fp_tab_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $tab['title'] ); ?></label></th>
							<td><textarea class="large-text" rows="8" id="fp_tab_<?php echo esc_attr( $key ); ?>" name="fp_tab_<?php echo esc_attr( $key ); ?>"><?php echo esc_textarea( (string) get_option( 'fp_tab_' . $key, '' ) ); ?></textarea></td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Register the options.
	 */
	public static function register_settings() {
		$float = array(
			'type'              => 'number',
			'sanitize_callback' => static function ( $v ) {
				return max( 0, (float) $v );
			},
		);
		register_setting( self::PAGE, 'fp_screen_cost', $float );
		register_setting( self::PAGE, 'fp_impression_cost', $float );
		register_setting( self::PAGE, 'fp_paperbag_multiplier', $float );
		register_setting(
			self::PAGE,
			'fp_max_colors',
			array(
				'type'              => 'integer',
				'sanitize_callback' => static function ( $v ) {
					return min( 12, max( 1, (int) $v ) );
				},
			)
		);

		register_setting( self::TEXTS_PAGE, FP_Stock::WHATSAPP_OPTION, array( 'sanitize_callback' => 'sanitize_text_field' ) );
		foreach ( array_keys( FP_Product_Page::text_tabs() ) as $key ) {
			register_setting( self::TEXTS_PAGE, 'fp_tab_' . $key, array( 'sanitize_callback' => 'wp_kses_post' ) );
		}
	}

	/**
	 * Settings screen.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Print pricing', 'foodpacks-core' ); ?></h1>
			<p><?php esc_html_e( 'Logo printing adds ((S × NC) ÷ Q) + (NC × I) to the unit price; on products set to two-sided printing the impression part is multiplied again (default × 2; set per product on its "Print & volume pricing" tab). NC = number of colours, Q = quantity.', 'foodpacks-core' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="fp_screen_cost"><?php esc_html_e( 'Screen cost (S)', 'foodpacks-core' ); ?></label></th>
						<td><input type="number" step="0.01" min="0" id="fp_screen_cost" name="fp_screen_cost" value="<?php echo esc_attr( FP_Pricing::screen_cost() ); ?>"> <?php echo esc_html( get_woocommerce_currency_symbol() ); ?>
						<p class="description"><?php esc_html_e( 'Fixed cost per colour, shared by all products.', 'foodpacks-core' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="fp_impression_cost"><?php esc_html_e( 'Impression cost (I)', 'foodpacks-core' ); ?></label></th>
						<td><input type="number" step="0.01" min="0" id="fp_impression_cost" name="fp_impression_cost" value="<?php echo esc_attr( FP_Pricing::impression_cost() ); ?>"> <?php echo esc_html( get_woocommerce_currency_symbol() ); ?>
						<p class="description"><?php esc_html_e( 'Cost per colour per item, shared by all products.', 'foodpacks-core' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="fp_paperbag_multiplier"><?php esc_html_e( 'Two-sided multiplier', 'foodpacks-core' ); ?></label></th>
						<td><input type="number" step="0.1" min="0" id="fp_paperbag_multiplier" name="fp_paperbag_multiplier" value="<?php echo esc_attr( FP_Pricing::two_sided_multiplier() ); ?>">
						<p class="description"><?php esc_html_e( 'The "× 2" applied to NC × I on products whose printing sides is set to 2.', 'foodpacks-core' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="fp_max_colors"><?php esc_html_e( 'Maximum colours', 'foodpacks-core' ); ?></label></th>
						<td><input type="number" step="1" min="1" max="12" id="fp_max_colors" name="fp_max_colors" value="<?php echo esc_attr( FP_Pricing::max_colors() ); ?>">
						<p class="description"><?php esc_html_e( 'Logos with more colours are not priced online.', 'foodpacks-core' ); ?></p></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * "Print & volume pricing" tab in the Product data box (simple and variable products).
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function product_tab( $tabs ) {
		$tabs['fp_pricing'] = array(
			'label'    => __( 'Print & volume pricing', 'foodpacks-core' ),
			'target'   => 'fp_pricing_data',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 25,
		);
		return $tabs;
	}

	/**
	 * Icon for the tab.
	 */
	public static function tab_icon() {
		echo '<style>#woocommerce-product-data ul.wc-tabs li.fp_pricing_tab a::before{content:"\f174";font-family:Dashicons}</style>';
	}

	/**
	 * Panel of the "Print & volume pricing" tab.
	 */
	public static function product_panel() {
		echo '<div id="fp_pricing_data" class="panel woocommerce_options_panel hidden">';
		echo '<p class="form-field"><strong>' . esc_html__( 'Unit price (R)', 'foodpacks-core' ) . '</strong><br>' .
			esc_html__( 'Set the normal unit price of each size/material on the Variations tab (open a variation with "Edit" and fill "Regular price"). The volume discounts below are taken off that price.', 'foodpacks-core' ) . '</p>';
		self::product_fields();
		echo '</div>';
	}

	/**
	 * Printing switch, S / I overrides and the volume discount tiers.
	 */
	public static function product_fields() {
		global $post;
		$tiers = FP_Pricing::tiers( $post->ID );
		$lines = array();
		foreach ( $tiers as $tier ) {
			$lines[] = $tier['min'] . ':' . $tier['pct'];
		}
		echo '<div class="options_group">';
		woocommerce_wp_checkbox(
			array(
				'id'          => FP_Pricing::PRINT_META,
				'label'       => __( 'Logo printing', 'foodpacks-core' ),
				'description' => __( 'Customers can ask to print their logo on this product.', 'foodpacks-core' ),
				'value'       => FP_Pricing::print_enabled( $post->ID ) ? 'yes' : 'no',
			)
		);
		woocommerce_wp_select(
			array(
				'id'          => FP_Pricing::SIDES_META,
				'label'       => __( 'Printing sides', 'foodpacks-core' ),
				'description' => sprintf(
					/* translators: %s: impression multiplier */
					__( '2 sides multiplies the impression cost (NC × I) by %s, as for paper bags. Use 1 side for cups and similar items.', 'foodpacks-core' ),
					FP_Pricing::two_sided_multiplier()
				),
				'options'     => array(
					'1' => __( '1 side (impression × 1)', 'foodpacks-core' ),
					'2' => __( '2 sides (impression × multiplier)', 'foodpacks-core' ),
				),
				'value'       => FP_Pricing::two_sided( $post->ID ) ? '2' : '1',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => FP_Pricing::SCREEN_META,
				'label'       => __( 'Screen cost (S) override', 'foodpacks-core' ),
				'description' => sprintf(
					/* translators: %s: formatted global screen cost */
					__( 'Leave blank to use the global value (%s). Set a value to use it for this product only.', 'foodpacks-core' ),
					wp_strip_all_tags( wc_price( FP_Pricing::screen_cost() ) )
				),
				'data_type'   => 'price',
				'value'       => get_post_meta( $post->ID, FP_Pricing::SCREEN_META, true ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => FP_Pricing::IMPRESSION_META,
				'label'       => __( 'Impression cost (I) override', 'foodpacks-core' ),
				'description' => sprintf(
					/* translators: %s: formatted global impression cost */
					__( 'Leave blank to use the global value (%s). Set a value to use it for this product only.', 'foodpacks-core' ),
					wp_strip_all_tags( wc_price( FP_Pricing::impression_cost() ) )
				),
				'data_type'   => 'price',
				'value'       => get_post_meta( $post->ID, FP_Pricing::IMPRESSION_META, true ),
			)
		);
		woocommerce_wp_textarea_input(
			array(
				'id'          => 'fp_tiers_text',
				'label'       => __( 'Volume discounts', 'foodpacks-core' ),
				'description' => __( 'One tier per line as "minimum quantity:% off the regular price", e.g. 11:10. Start with 1:0.', 'foodpacks-core' ),
				'desc_tip'    => false,
				'value'       => implode( "\n", $lines ),
				'rows'        => 6,
			)
		);
		echo '</div>';
	}

	/**
	 * Save the product fields.
	 *
	 * @param WC_Product $product Product being saved.
	 */
	public static function save_product_fields( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the product edit nonce.
		$product->update_meta_data( FP_Pricing::PRINT_META, ! empty( $_POST[ FP_Pricing::PRINT_META ] ) ? 'yes' : 'no' );

		$product->update_meta_data( FP_Pricing::SIDES_META, ( isset( $_POST[ FP_Pricing::SIDES_META ] ) && '2' === $_POST[ FP_Pricing::SIDES_META ] ) ? '2' : '1' );

		foreach ( array( FP_Pricing::SCREEN_META, FP_Pricing::IMPRESSION_META ) as $key ) {
			$raw = isset( $_POST[ $key ] ) ? wc_format_decimal( wp_unslash( $_POST[ $key ] ) ) : '';
			$product->update_meta_data( $key, ( '' === $raw || $raw < 0 ) ? '' : $raw );
		}

		$text  = isset( $_POST['fp_tiers_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['fp_tiers_text'] ) ) : '';
		// phpcs:enable
		$tiers = array();
		foreach ( preg_split( '/\R/', $text ) as $line ) {
			if ( preg_match( '/^\s*(\d+)\s*[:=,]\s*(\d+(?:\.\d+)?)\s*%?\s*$/', $line, $m ) ) {
				$tiers[ (int) $m[1] ] = min( 100, (float) $m[2] );
			}
		}
		ksort( $tiers );
		$out  = array();
		$mins = array_keys( $tiers );
		foreach ( $mins as $i => $min ) {
			$out[] = array(
				'min' => $min,
				'max' => isset( $mins[ $i + 1 ] ) ? $mins[ $i + 1 ] - 1 : 0,
				'pct' => $tiers[ $min ],
			);
		}
		$product->update_meta_data( FP_Pricing::TIERS_META, $out ? wp_json_encode( $out ) : '' );
	}
}
