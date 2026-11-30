<?php
/**
 * DEV ONLY: seeds demo catalogue data (placeholder images, sample prices) so the single product page can be reviewed.
 * Run:  php wp-cli.phar --path=<site> eval-file wp-content/plugins/foodpacks-core/dev/seed-demo.php
 * Everything created here is SAMPLE data and must be replaced with the client's real products.
 *
 * @package foodpacks-core
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

if ( wc_get_product_id_by_sku( '308' ) ) {
	WP_CLI::warning( 'Demo product (SKU 308) already exists, nothing to do.' );
	return;
}

// ---------------------------------------------------------------- store settings
update_option( 'woocommerce_currency', 'LKR' );
update_option( 'woocommerce_default_country', 'LK' );
update_option( 'woocommerce_currency_pos', 'left_space' );
update_option( 'woocommerce_price_num_decimals', 2 );
update_option( 'woocommerce_enable_reviews', 'yes' );
update_option( 'fp_screen_cost', '1000' );
update_option( 'fp_impression_cost', '3' );
update_option( 'fp_paperbag_multiplier', '2' );

// ---------------------------------------------------------------- placeholder images (GD)
function fp_seed_canvas() {
	$im = imagecreatetruecolor( 1600, 1600 );
	imagefill( $im, 0, 0, imagecolorallocate( $im, 247, 247, 247 ) );
	return $im;
}

function fp_seed_bag( $im, $x, $y, $w, $h, array $rgb, $handle = true ) {
	$body  = imagecolorallocate( $im, ...$rgb );
	$shade = imagecolorallocate( $im, max( 0, $rgb[0] - 28 ), max( 0, $rgb[1] - 28 ), max( 0, $rgb[2] - 28 ) );
	$dark  = imagecolorallocate( $im, max( 0, $rgb[0] - 60 ), max( 0, $rgb[1] - 60 ), max( 0, $rgb[2] - 60 ) );
	if ( $handle ) {
		imagesetthickness( $im, 14 );
		imagearc( $im, $x + (int) ( $w * 0.33 ), $y, (int) ( $w * 0.2 ), (int) ( $h * 0.34 ), 180, 360, $dark );
		imagearc( $im, $x + (int) ( $w * 0.67 ), $y, (int) ( $w * 0.2 ), (int) ( $h * 0.34 ), 180, 360, $dark );
		imagesetthickness( $im, 1 );
	}
	imagefilledrectangle( $im, $x, $y, $x + $w, $y + $h, $body );
	imagefilledpolygon( $im, array( $x + $w, $y, $x + $w + (int) ( $w * 0.18 ), $y + 30, $x + $w + (int) ( $w * 0.18 ), $y + $h - 10, $x + $w, $y + $h ), $shade );
	imagefilledrectangle( $im, $x, $y, $x + $w, $y + 26, $shade );
}

function fp_seed_cup( $im, $cx, $y, $w, $h, array $rgb ) {
	$body = imagecolorallocate( $im, ...$rgb );
	$lid  = imagecolorallocate( $im, 60, 45, 38 );
	imagefilledpolygon( $im, array( $cx - $w / 2, $y, $cx + $w / 2, $y, $cx + (int) ( $w * 0.36 ), $y + $h, $cx - (int) ( $w * 0.36 ), $y + $h ), $body );
	imagefilledrectangle( $im, $cx - (int) ( $w * 0.55 ), $y - 36, $cx + (int) ( $w * 0.55 ), $y, $lid );
}

function fp_seed_box( $im, $x, $y, $w, $h, array $rgb ) {
	$face  = imagecolorallocate( $im, ...$rgb );
	$top   = imagecolorallocate( $im, min( 255, $rgb[0] + 30 ), min( 255, $rgb[1] + 30 ), min( 255, $rgb[2] + 30 ) );
	$side  = imagecolorallocate( $im, max( 0, $rgb[0] - 35 ), max( 0, $rgb[1] - 35 ), max( 0, $rgb[2] - 35 ) );
	imagefilledrectangle( $im, $x, $y, $x + $w, $y + $h, $face );
	imagefilledpolygon( $im, array( $x, $y, $x + 90, $y - 80, $x + $w + 90, $y - 80, $x + $w, $y ), $top );
	imagefilledpolygon( $im, array( $x + $w, $y, $x + $w + 90, $y - 80, $x + $w + 90, $y + $h - 80, $x + $w, $y + $h ), $side );
}

function fp_seed_save( $im, $name ) {
	$small = imagecreatetruecolor( 800, 800 );
	imagecopyresampled( $small, $im, 0, 0, 0, 0, 800, 800, 1600, 1600 );
	$path = get_temp_dir() . $name . '.png';
	imagepng( $small, $path );
	return $path;
}

function fp_seed_image_kraft() {
	$im = fp_seed_canvas();
	fp_seed_bag( $im, 300, 420, 420, 600, array( 188, 140, 92 ) );
	fp_seed_bag( $im, 780, 560, 320, 460, array( 204, 158, 108 ) );
	fp_seed_bag( $im, 1180, 800, 140, 220, array( 176, 130, 84 ), true );
	return fp_seed_save( $im, 'fp-kraft-bags' );
}
function fp_seed_image_gift() {
	$im      = fp_seed_canvas();
	$palette = array( array( 255, 120, 30 ), array( 235, 190, 30 ), array( 60, 160, 70 ), array( 200, 40, 50 ), array( 40, 80, 200 ) );
	foreach ( $palette as $i => $c ) {
		fp_seed_bag( $im, 220 + $i * 230, 500 + $i * 70, 260, 420, $c );
	}
	return fp_seed_save( $im, 'fp-gift-bags' );
}
function fp_seed_image_box() {
	$im = fp_seed_canvas();
	fp_seed_box( $im, 380, 700, 560, 420, array( 150, 154, 160 ) );
	fp_seed_box( $im, 760, 980, 360, 260, array( 120, 124, 130 ) );
	return fp_seed_save( $im, 'fp-silver-box' );
}
function fp_seed_image_coffee() {
	$im = fp_seed_canvas();
	fp_seed_cup( $im, 600, 560, 420, 640, array( 176, 130, 84 ) );
	fp_seed_cup( $im, 1060, 700, 340, 520, array( 204, 158, 108 ) );
	return fp_seed_save( $im, 'fp-kraft-coffee' );
}
function fp_seed_image_white() {
	$im = fp_seed_canvas();
	foreach ( array( 420, 800, 1180 ) as $cx ) {
		fp_seed_cup( $im, $cx, 640, 300, 480, array( 245, 245, 245 ) );
	}
	return fp_seed_save( $im, 'fp-white-cups' );
}

function fp_seed_attach( $path, $title ) {
	$id = media_handle_sideload( array( 'name' => basename( $path ), 'tmp_name' => $path ), 0, $title );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return $id;
}

// ---------------------------------------------------------------- categories
function fp_seed_term( $name, $parent = 0 ) {
	$t = term_exists( $name, 'product_cat' );
	if ( ! $t ) {
		$t = wp_insert_term( $name, 'product_cat', array( 'parent' => $parent ) );
	}
	return (int) ( is_array( $t ) ? $t['term_id'] : $t );
}
$cat_parent = fp_seed_term( 'Custom Packaging' );
$cat_bags   = fp_seed_term( 'Paper Bags', $cat_parent );
$cat_boxes  = fp_seed_term( 'Gift Boxes', $cat_parent );
$cat_cups   = fp_seed_term( 'Cups', $cat_parent );

// ---------------------------------------------------------------- global attributes
function fp_seed_attribute( $label, $slug, array $terms ) {
	$id = wc_attribute_taxonomy_id_by_name( $slug );
	if ( ! $id ) {
		$id = wc_create_attribute( array( 'name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order', 'has_archives' => false ) );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id->get_error_message() );
		}
	}
	$tax = wc_attribute_taxonomy_name( $slug );
	if ( ! taxonomy_exists( $tax ) ) {
		register_taxonomy( $tax, 'product', array( 'hierarchical' => false, 'label' => $label ) );
	}
	$ids = array();
	foreach ( $terms as $term ) {
		$t = term_exists( $term, $tax );
		if ( ! $t ) {
			$t = wp_insert_term( $term, $tax );
		}
		$ids[ $term ] = (int) ( is_array( $t ) ? $t['term_id'] : $t );
	}
	return array( 'id' => (int) $id, 'tax' => $tax, 'terms' => $ids );
}
$sizes = array( 'Small - 5X8X3', 'Medium - 7X11X4.75', 'Large - 9X13X5' );
$mats  = array( 'Kraft', 'Cardboard' );
$attr_size = fp_seed_attribute( 'Paper Bag Sizes', 'paper-bag-sizes', $sizes );
$attr_mat  = fp_seed_attribute( 'Material', 'material', $mats );

// ---------------------------------------------------------------- the main variable product (SKU 308)
$main = new WC_Product_Variable();
$main->set_name( 'Kraft Takeaway Paper Bags with Twisted Handle' );
$main->set_sku( '308' );
$main->set_short_description( '70gsm' );
$main->set_description( 'Strong kraft takeaway paper bags with twisted paper handles. Ideal for restaurants, bakeries and retail. Custom logo printing available.' );
$main->set_category_ids( array( $cat_bags ) );
// Stock is managed per variation (set on each variation below), not on the parent.
$main->set_manage_stock( false );
$main->set_stock_status( 'instock' );
$main->set_image_id( fp_seed_attach( fp_seed_image_kraft(), 'Kraft Takeaway Paper Bags with Twisted Handle' ) );

$attrs = array();
foreach ( array( array( $attr_size, 0 ), array( $attr_mat, 1 ) ) as list( $a, $pos ) ) {
	$attrs[ $pos ] = new WC_Product_Attribute();
	$attrs[ $pos ]->set_id( $a['id'] );
	$attrs[ $pos ]->set_name( $a['tax'] );
	$attrs[ $pos ]->set_options( array_values( $a['terms'] ) );
	$attrs[ $pos ]->set_position( $pos );
	$attrs[ $pos ]->set_visible( true );
	$attrs[ $pos ]->set_variation( true );
}
$main->set_attributes( $attrs );
$main_id = $main->save();
wp_set_object_terms( $main_id, array_values( $attr_size['terms'] ), $attr_size['tax'] );
wp_set_object_terms( $main_id, array_values( $attr_mat['terms'] ), $attr_mat['tax'] );

// Sample base prices (tier 1). Replace with the client's price list.
// Sample stock per variation (placeholder numbers).
$stock = array(
	'Small - 5X8X3'      => array( 'Kraft' => 5000, 'Cardboard' => 3000 ),
	'Medium - 7X11X4.75' => array( 'Kraft' => 2000, 'Cardboard' => 1500 ),
	'Large - 9X13X5'     => array( 'Kraft' => 1000, 'Cardboard' => 800 ),
);
$base = array(
	'Small - 5X8X3'      => array( 'Kraft' => 33, 'Cardboard' => 45 ),
	'Medium - 7X11X4.75' => array( 'Kraft' => 38, 'Cardboard' => 52 ),
	'Large - 9X13X5'     => array( 'Kraft' => 46, 'Cardboard' => 61 ),
);
foreach ( $sizes as $size ) {
	foreach ( $mats as $mat ) {
		$v = new WC_Product_Variation();
		$v->set_parent_id( $main_id );
		$v->set_attributes(
			array(
				$attr_size['tax'] => get_term( $attr_size['terms'][ $size ] )->slug,
				$attr_mat['tax']  => get_term( $attr_mat['terms'][ $mat ] )->slug,
			)
		);
		$v->set_regular_price( $base[ $size ][ $mat ] );
		$v->set_manage_stock( true );
		$v->set_stock_quantity( $stock[ $size ][ $mat ] );
		$v->set_stock_status( 'instock' );
		$v->save();
	}
}
WC_Product_Variable::sync( $main_id );

// Pre-select Medium / Kraft, as in the approved design.
$main = wc_get_product( $main_id );
$main->set_default_attributes(
	array(
		$attr_size['tax'] => get_term( $attr_size['terms']['Medium - 7X11X4.75'] )->slug,
		$attr_mat['tax']  => get_term( $attr_mat['terms']['Kraft'] )->slug,
	)
);
$main->save();

// Quantity tiers (percent off tier-1 price) from the approved CR example: 100/90/80/70/60.
update_post_meta(
	$main_id,
	'_fp_tiers',
	wp_json_encode(
		array(
			array( 'min' => 1, 'max' => 10, 'pct' => 0 ),
			array( 'min' => 11, 'max' => 100, 'pct' => 10 ),
			array( 'min' => 101, 'max' => 250, 'pct' => 20 ),
			array( 'min' => 251, 'max' => 500, 'pct' => 30 ),
			array( 'min' => 501, 'max' => 1000, 'pct' => 40 ),
		)
	)
);
update_post_meta( $main_id, '_fp_print_enabled', 'yes' );
update_post_meta( $main_id, '_fp_print_sides', '2' ); // Bags print on two sides.

// ---------------------------------------------------------------- related / upsell products (simple)
$others = array(
	array( 'Gift Bags', 55, $cat_bags, 'fp_seed_image_gift', '401' ),
	array( 'Gloss Laminated Silver Color Boxes', 39, $cat_boxes, 'fp_seed_image_box', '402' ),
	array( 'Kraft Coffee Cup with Lid', 36, $cat_cups, 'fp_seed_image_coffee', '403' ),
	array( 'Paper Drink Cups', 5, $cat_cups, 'fp_seed_image_white', '404' ),
);
$upsells = array();
foreach ( $others as list( $name, $price, $cat, $img_fn, $sku ) ) {
	$p = new WC_Product_Simple();
	$p->set_name( $name );
	$p->set_sku( $sku );
	$p->set_regular_price( $price );
	$p->set_category_ids( array( $cat ) );
	$p->set_manage_stock( true );
	$p->set_stock_quantity( 999 );
	$p->set_image_id( fp_seed_attach( $img_fn(), $name ) );
	$pid = $p->save();
	update_post_meta( $pid, '_fp_print_enabled', 'yes' );
	update_post_meta( $pid, '_fp_print_sides', 'Gift Bags' === $name ? '2' : '1' );
	$upsells[] = $pid;
}
$main = wc_get_product( $main_id );
$main->set_upsell_ids( $upsells );
$main->save();

// ---------------------------------------------------------------- three demo reviews
foreach ( array( array( 'Demo Reviewer 1', 5 ), array( 'Demo Reviewer 2', 4 ), array( 'Demo Reviewer 3', 4 ) ) as list( $author, $rating ) ) {
	$cid = wp_insert_comment(
		array(
			'comment_post_ID'      => $main_id,
			'comment_author'       => $author,
			'comment_author_email' => 'demo@example.invalid',
			'comment_content'      => 'Demo review text (placeholder).',
			'comment_type'         => 'review',
			'comment_approved'     => 1,
		)
	);
	add_comment_meta( $cid, 'rating', $rating );
	add_comment_meta( $cid, 'verified', 0 );
}
WC_Comments::clear_transients( $main_id );

wc_delete_product_transients( $main_id );
WP_CLI::success( "Demo catalogue created. Main product ID: $main_id" );
