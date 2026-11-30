<?php
/**
 * DEV ONLY: shared Elementor-building helpers for dev/build-about.php and dev/build-subsidiaries.php
 * (closures: $container, $widget, $asset, $img, $bg_image, $heading, $text, $section, $inner, $col, $image_box, $counter ...).
 *
 * @package foodpacks-core
 */

use Elementor\Plugin;

add_filter(
	'upload_mimes',
	static function ( $m ) {
		$m['svg'] = 'image/svg+xml';
		return $m;
	}
);
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
if ( $admins ) {
	wp_set_current_user( $admins[0]->ID );
}
require_once ABSPATH . 'wp-admin/includes/image.php';

// ---------------------------------------------------------------- helpers
$uid       = static function () {
	return substr( md5( uniqid( '', true ) ), 0, 7 );
};
$container = static function ( array $settings, array $children = array(), $inner = true ) use ( $uid ) {
	return array(
		'id'       => $uid(),
		'elType'   => 'container',
		'settings' => $settings,
		'elements' => $children,
		'isInner'  => $inner,
	);
};
$widget    = static function ( $type, array $settings ) use ( $uid ) {
	return array(
		'id'         => $uid(),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
};
$attach    = static function ( $file, $mime, $title, $key ) {
	$up   = wp_upload_dir();
	$id   = wp_insert_attachment(
		array(
			'post_mime_type' => $mime,
			'post_title'     => $title,
			'post_status'    => 'inherit',
		),
		$file
	);
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	update_option( 'fp_asset_' . $key, $id );
	return $id;
};
/**
 * Image for $key: dev/assets/about/$file when it exists (re-imported when it changes), otherwise a generated
 * placeholder drawn by $draw( $im, $w, $h ). Returns array( url, id ).
 */
$asset     = static function ( $key, $file, $w, $h, $label, $draw = null ) use ( $attach ) {
	$src  = FP_CORE_DIR . 'dev/assets/about/' . $file;
	$opt  = 'fp_asset_about_' . $key;
	$id   = (int) get_option( $opt );
	$up   = wp_upload_dir();
	$real = file_exists( $src );
	$hash = $real ? md5_file( $src ) : 'placeholder-' . $w . 'x' . $h;
	if ( ! $id || ! get_post( $id ) || get_post_meta( $id, '_fp_asset_hash', true ) !== $hash ) {
		if ( $id && get_post( $id ) ) {
			wp_delete_attachment( $id, true );
		}
		$ext = $real ? pathinfo( $file, PATHINFO_EXTENSION ) : 'png';
		$dst = trailingslashit( $up['path'] ) . 'fp-about-' . $key . '-' . substr( md5( $hash ), 0, 6 ) . '.' . $ext;
		if ( $real ) {
			copy( $src, $dst );
		} else {
			$im = imagecreatetruecolor( $w, $h );
			imagealphablending( $im, false );
			imagesavealpha( $im, true );
			imagefill( $im, 0, 0, imagecolorallocatealpha( $im, 0, 0, 0, 127 ) );
			imagealphablending( $im, true );
			$draw( $im, $w, $h );
			imagepng( $im, $dst );
			imagedestroy( $im );
		}
		$mime = wp_check_filetype( $dst )['type'];
		$id   = wp_insert_attachment(
			array(
				'post_mime_type' => $mime ? $mime : 'image/png',
				'post_title'     => $label,
				'post_status'    => 'inherit',
			),
			$dst
		);
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dst ) );
		update_post_meta( $id, '_wp_attachment_image_alt', $label );
		update_post_meta( $id, '_fp_asset_hash', $hash );
		update_option( $opt, $id );
	}
	return array( wp_get_attachment_url( $id ), $id );
};
$fill_block = static function ( array $rgb, $label ) {
	return static function ( $im, $w, $h ) use ( $rgb, $label ) {
		imagefilledrectangle( $im, 0, 0, $w, $h, imagecolorallocate( $im, $rgb[0], $rgb[1], $rgb[2] ) );
		$light = imagecolorallocatealpha( $im, 255, 255, 255, 105 );
		for ( $x = -$h; $x < $w; $x += 36 ) {
			imageline( $im, $x, $h, $x + $h, 0, $light );
		}
		if ( $label ) {
			imagestring( $im, 5, max( 6, (int) ( ( $w - 9 * strlen( $label ) ) / 2 ) ), (int) ( $h / 2 - 8 ), $label, imagecolorallocate( $im, 255, 255, 255 ) );
		}
	};
};
$draw_cup   = static function ( $im, $w, $h ) {
	$white = imagecolorallocate( $im, 244, 242, 238 );
	$kraft = imagecolorallocate( $im, 196, 150, 100 );
	imagefilledpolygon( $im, array( (int) ( $w * 0.18 ), (int) ( $h * 0.18 ), (int) ( $w * 0.82 ), (int) ( $h * 0.18 ), (int) ( $w * 0.7 ), (int) ( $h * 0.96 ), (int) ( $w * 0.3 ), (int) ( $h * 0.96 ) ), 4, $white );
	imagefilledpolygon( $im, array( (int) ( $w * 0.23 ), (int) ( $h * 0.42 ), (int) ( $w * 0.77 ), (int) ( $h * 0.42 ), (int) ( $w * 0.71 ), (int) ( $h * 0.74 ), (int) ( $w * 0.29 ), (int) ( $h * 0.74 ) ), 4, $kraft );
	imagefilledrectangle( $im, (int) ( $w * 0.14 ), (int) ( $h * 0.08 ), (int) ( $w * 0.86 ), (int) ( $h * 0.19 ), imagecolorallocate( $im, 252, 250, 246 ) );
};
$draw_box   = static function ( $im, $w, $h ) {
	imagefilledpolygon( $im, array( (int) ( $w * 0.1 ), (int) ( $h * 0.35 ), (int) ( $w * 0.62 ), (int) ( $h * 0.2 ), (int) ( $w * 0.95 ), (int) ( $h * 0.55 ), (int) ( $w * 0.4 ), (int) ( $h * 0.9 ) ), 4, imagecolorallocate( $im, 196, 120, 72 ) );
	imagefilledpolygon( $im, array( (int) ( $w * 0.1 ), (int) ( $h * 0.35 ), (int) ( $w * 0.4 ), (int) ( $h * 0.9 ), (int) ( $w * 0.4 ), (int) ( $h * 0.95 ), (int) ( $w * 0.1 ), (int) ( $h * 0.45 ) ), 4, imagecolorallocate( $im, 168, 98, 56 ) );
};
$img        = static function ( array $ph, $class ) use ( $widget ) {
	return $widget(
		'image',
		array(
			'image'        => array(
				'url' => $ph[0],
				'id'  => $ph[1],
			),
			'image_size'   => 'full',
			'_css_classes' => $class,
		)
	);
};
$bg_image   = static function ( array $ph ) {
	return array(
		'background_background' => 'classic',
		'background_image'      => array(
			'url' => $ph[0],
			'id'  => $ph[1],
		),
		'background_position'   => 'center center',
		'background_size'       => 'cover',
	);
};
$heading    = static function ( $text, $class, $tag = 'div' ) use ( $widget ) {
	return $widget(
		'heading',
		array(
			'title'        => $text,
			'header_size'  => $tag,
			'_css_classes' => $class,
		)
	);
};
$text       = static function ( $html, $class ) use ( $widget ) {
	return $widget(
		'text-editor',
		array(
			'editor'       => $html,
			'_css_classes' => $class,
		)
	);
};
$section    = static function ( $class, array $children, array $extra = array() ) use ( $container ) {
	return $container(
		array_merge(
			array(
				'content_width'  => 'full',
				'flex_direction' => 'column',
				'css_classes'    => 'fp-sec ' . $class,
			),
			$extra
		),
		$children,
		false
	);
};
$inner      = static function ( $class, array $children, $dir = 'row' ) use ( $container ) {
	return $container(
		array(
			'content_width'  => 'full',
			'flex_direction' => $dir,
			'css_classes'    => 'fp-inner ' . $class,
		),
		$children
	);
};
$col        = static function ( $class, array $children ) use ( $container ) {
	return $container(
		array(
			'content_width'  => 'full',
			'flex_direction' => 'column',
			'css_classes'    => $class,
		),
		$children
	);
};
$image_box  = static function ( array $ph, $title, $class ) use ( $widget ) {
	return $widget(
		'image-box',
		array(
			'image'            => array(
				'url' => $ph[0],
				'id'  => $ph[1],
			),
			'thumbnail_size'   => 'full',
			'title_text'       => $title,
			'description_text' => '',
			'image_position'   => 'top',
			'_css_classes'     => $class,
		)
	);
};
$counter    = static function ( $to, $suffix, $title, $class ) use ( $widget ) {
	return $widget(
		'counter',
		array(
			'starting_number' => 0,
			'ending_number'   => $to,
			'suffix'          => $suffix,
			'duration'        => 2200,
			'title'           => $title,
			'_css_classes'    => $class,
		)
	);
};

