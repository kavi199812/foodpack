<?php
/**
 * DEV ONLY: gives product categories their banner image from dev/assets/shop/category-<slug>.(jpg|png) (term thumbnail).
 * Run: php -d memory_limit=512M wp-content/plugins/foodpacks-core/dev/run.php set-category-images.php
 *
 * @package foodpacks-core
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}
require_once ABSPATH . 'wp-admin/includes/image.php';
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
if ( $admins ) {
	wp_set_current_user( $admins[0]->ID );
}
foreach ( glob( FP_CORE_DIR . 'dev/assets/shop/category-*.{jpg,png}', GLOB_BRACE ) as $src ) {
	$ext  = strtolower( pathinfo( $src, PATHINFO_EXTENSION ) );
	$slug = preg_replace( '/^category-(.+)\.(jpg|png)$/', '$1', basename( $src ) );
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $term ) {
		WP_CLI::success( 'No category "' . $slug . '", skipped.' );
		continue;
	}
	$hash = md5_file( $src );
	$cur  = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $cur && get_post_meta( $cur, '_fp_asset_hash', true ) === $hash ) {
		WP_CLI::success( $term->name . ': already set.' );
		continue;
	}
	$up   = wp_upload_dir();
	$dest = trailingslashit( $up['path'] ) . 'fp-cat-' . $slug . '-' . substr( $hash, 0, 6 ) . '.' . $ext;
	copy( $src, $dest );
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => 'png' === $ext ? 'image/png' : 'image/jpeg',
			'post_title'     => $term->name . ' banner',
			'post_status'    => 'inherit',
		),
		$dest
	);
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dest ) );
	update_post_meta( $id, '_fp_asset_hash', $hash );
	update_term_meta( $term->term_id, 'thumbnail_id', $id );
	WP_CLI::success( $term->name . ': banner image #' . $id );
}
