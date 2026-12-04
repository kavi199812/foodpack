<?php
/**
 * DEV ONLY: merges Food Packs defaults into the Woodmart theme options (xts-woodmart-options).
 * Run: php wp-cli.phar --path=<site> eval-file wp-content/plugins/foodpacks-core/dev/apply-theme-options.php
 *
 * @package foodpacks-core
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

$opts = get_option( 'xts-woodmart-options', array() );
if ( ! is_array( $opts ) ) {
	$opts = array();
}

$wanted = array(
	// Single product page.
	'product_tabs_layout'                          => 'accordion',
	'product_tabs_location'                        => 'standard',
	'product_accordion_state'                      => 'first',
	'legacy_product_tabs_enabled'                  => '0',
	'enable_additional_info_tab'                   => '0',
	'enable_description_tab'                       => '0',
	'product_page_breadcrumbs'                     => '0',
	'products_nav'                                 => '0',
	'product_share'                                => '0',
	'product_show_meta'                            => '0',
	'single_ajax_add_to_cart'                      => '1',
	'upsells_position'                             => 'standard',
	'related_product_view'                         => 'grid',
	'related_product_columns'                      => 4,
	'related_product_count'                        => 4,
	// Printable products must be configured on the product page (logo + colours), never from a listing.
	'quick_view'                                   => '0',
	'quick_shop_variable'                          => '0',
	// Sticky add to cart bar: switched off (product.js still supports it if it is ever turned back on).
	'single_sticky_add_to_cart'                   => '0',
	'mobile_single_sticky_add_to_cart'            => '0',
	// Mobile navbar without the wishlist button (no wishlist in this shop).
	'sticky_toolbar_fields'                      => array( 'shop', 'sidebar', 'cart', 'account' ),
	// Free shipping progress bar: removed (not wanted by the client).
	'shipping_progress_bar_enabled'                => '0',
);

foreach ( $wanted as $key => $value ) {
	$opts[ $key ] = $value;
}
update_option( 'xts-woodmart-options', $opts );

// Elementor Pro would replace the mini-cart template with its own (unstyled without its Menu Cart widget); keep Woodmart's.
update_option( 'elementor_use_mini_cart_template', 'no' );

// Woodmart caches generated CSS/options; drop its stored styles so changes show up.
delete_transient( 'woodmart-theme-settings-cache' );
if ( function_exists( 'woodmart_clear_cache' ) ) {
	woodmart_clear_cache();
}

WP_CLI::success( 'Applied ' . count( $wanted ) . ' theme options.' );
