<?php
/**
 * DEV ONLY: (re)builds the Home page as an Elementor page and makes it the front page.
 * Run: php wp-cli.phar --path=<site> eval-file wp-content/plugins/foodpacks-core/dev/build-home.php
 *
 * First draft from the design screenshot: structure, colours and the readable copy are real; every image is a generated
 * placeholder (replace in Elementor) and copy marked "Placeholder" still needs the client's text. Look is in
 * assets/css/home.css (classes fp-sec--*). Idempotent: removes the page it created before.
 *
 * @package foodpacks-core
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}
if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\ElementorPro\Plugin' ) ) {
	WP_CLI::error( 'Elementor and Elementor Pro must be active.' );
}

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
$link      = static function ( $url ) {
	return array(
		'url'               => $url,
		'is_external'       => '',
		'nofollow'          => '',
		'custom_attributes' => '',
	);
};
$gap       = static function ( $px ) {
	return array(
		'column'   => (string) $px,
		'row'      => (string) $px,
		'isLinked' => true,
		'unit'     => 'px',
		'size'     => $px,
	);
};
$shop_url  = wc_get_page_permalink( 'shop' );
$cat_url   = static function ( $slug ) use ( $shop_url ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	return $term && ! is_wp_error( $term ) ? get_term_link( $term ) : $shop_url;
};

/**
 * Generated placeholder image (kept once per key) -> array( url, id ).
 */
$placeholder = static function ( $key, $w, $h, array $rgb, $label, $draw_label = true ) {
	$opt = 'fp_ph_' . $key;
	$id  = (int) get_option( $opt );
	if ( ! $id || ! get_post( $id ) ) {
		$im = imagecreatetruecolor( $w, $h );
		$bg = imagecolorallocate( $im, $rgb[0], $rgb[1], $rgb[2] );
		imagefill( $im, 0, 0, $bg );
		$light = imagecolorallocatealpha( $im, 255, 255, 255, 105 );
		for ( $x = -$h; $x < $w; $x += 36 ) {
			imageline( $im, $x, $h, $x + $h, 0, $light );
		}
		$ink = imagecolorallocate( $im, 255, 255, 255 );
		if ( $draw_label ) {
			imagestring( $im, 5, max( 6, (int) ( ( $w - 9 * strlen( $label ) ) / 2 ) ), (int) ( $h / 2 - 8 ), $label, $ink );
		}
		$up   = wp_upload_dir();
		$file = trailingslashit( $up['path'] ) . 'fp-ph-' . $key . '.png';
		imagepng( $im, $file );
		imagedestroy( $im );
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/png',
				'post_title'     => 'Placeholder: ' . $label,
				'post_status'    => 'inherit',
			),
			$file
		);
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
		update_post_meta( $id, '_wp_attachment_image_alt', $label );
		update_option( $opt, $id );
	}
	return array( wp_get_attachment_url( $id ), $id );
};
/**
 * Imports a file from dev/assets into the media library (re-imported when the file changes) -> array( url, id ).
 */
$import_asset = static function ( $file, $key, $title ) {
	$src = FP_CORE_DIR . 'dev/assets/' . $file;
	if ( ! file_exists( $src ) ) {
		WP_CLI::error( 'Missing asset: ' . $file );
	}
	$opt  = 'fp_asset_' . $key;
	$id   = (int) get_option( $opt );
	$hash = md5_file( $src );
	if ( ! $id || ! get_post( $id ) || get_post_meta( $id, '_fp_asset_hash', true ) !== $hash ) {
		if ( $id && get_post( $id ) ) {
			wp_delete_attachment( $id, true );
		}
		$up   = wp_upload_dir();
		$name = 'fp-' . $key . '-' . substr( $hash, 0, 6 ) . '.' . pathinfo( $file, PATHINFO_EXTENSION );
		$dest = trailingslashit( $up['path'] ) . $name;
		copy( $src, $dest );
		$id = wp_insert_attachment(
			array(
				'post_mime_type' => wp_check_filetype( $name )['type'],
				'post_title'     => $title,
				'post_status'    => 'inherit',
			),
			$dest
		);
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dest ) );
		update_post_meta( $id, '_wp_attachment_image_alt', $title );
		update_post_meta( $id, '_fp_asset_hash', $hash );
		update_option( $opt, $id );
	}
	return array( wp_get_attachment_url( $id ), $id );
};
$img       = static function ( array $ph, $class, $width = 0 ) use ( $widget ) {
	$s = array(
		'image'        => array(
			'url' => $ph[0],
			'id'  => $ph[1],
		),
		'image_size'   => 'full',
		'_css_classes' => $class,
	);
	if ( $width ) {
		$s['width'] = array(
			'unit' => 'px',
			'size' => $width,
		);
	}
	return $widget( 'image', $s );
};
$bg_image  = static function ( array $ph ) {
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
$heading   = static function ( $text, $class, $tag = 'div' ) use ( $widget ) {
	return $widget(
		'heading',
		array(
			'title'        => $text,
			'header_size'  => $tag,
			'_css_classes' => $class,
		)
	);
};
$text      = static function ( $html, $class ) use ( $widget ) {
	return $widget(
		'text-editor',
		array(
			'editor'       => $html,
			'_css_classes' => $class,
		)
	);
};
$button    = static function ( $label, $url, $class ) use ( $widget, $link ) {
	return $widget(
		'button',
		array(
			'text'         => $label,
			'link'         => $link( $url ),
			'_css_classes' => $class,
		)
	);
};
$section   = static function ( $class, array $children, array $extra = array() ) use ( $container ) {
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
$inner     = static function ( $class, array $children, $dir = 'row' ) use ( $container ) {
	return $container(
		array(
			'content_width'  => 'full',
			'flex_direction' => $dir,
			'css_classes'    => 'fp-inner ' . $class,
		),
		$children
	);
};
$icon_box  = static function ( $icon, $title, $desc, $class, $url = '', array $extra = array() ) use ( $widget, $link ) {
	$s = array(
		'selected_icon' => array(
			'value'   => is_array( $icon ) ? array( 'url' => $icon[0], 'id' => $icon[1] ) : $icon,
			'library' => is_array( $icon ) ? 'svg' : 'fa-solid',
		),
		'title_text'    => $title,
		'description_text' => $desc, // Always set: an empty value stops the widget falling back to its lorem ipsum.
		'_css_classes'  => $class,
	);
	if ( $url ) {
		$s['link'] = $link( $url );
	}
	return $widget( 'icon-box', array_merge( $s, $extra ) );
};
$image_box = static function ( array $ph, $title, $class ) use ( $widget ) {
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
$products  = static function ( $columns, $rows, $class ) use ( $widget ) {
	return $widget(
		'woocommerce-products',
		array(
			'columns'          => $columns,
			'columns_tablet'   => 3,
			'columns_mobile'   => 2,
			'rows'             => $rows,
			'paginate'         => '',
			'allow_order'      => '',
			'show_result_count' => '',
			'_css_classes'     => $class,
		)
	);
};

// ---------------------------------------------------------------- sections
// Hero slider (from the client's screen recording): ONE photo behind everything; the slides are the content layer
// (title, product cut-out, "17+" stat) which fades out and re-enters staggered on every change. The select, the
// arrows and the photo stay put. Slides are identical copies for now (edit each in Elementor). Photo + cut-out were
// extracted from the recording (dev/assets/hero-*), replace them with the client's originals when available.
$hero_bg = $import_asset( 'hero-bg.jpg', 'hero_bg', 'Hero background: hands holding packaging' );
$hero_fg = $import_asset( 'hero-fg.png', 'hero_fg', 'Hero image: packaging group' );
$cats    = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
$items   = '<li role="presentation"><a role="option" class="fp-dd__item" href="' . esc_url( $shop_url ) . '"><span>All Products</span></a></li>';
foreach ( is_array( $cats ) ? $cats : array() as $term ) {
	if ( 'uncategorized' === $term->slug ) {
		continue;
	}
	$items .= '<li role="presentation"><a role="option" class="fp-dd__item" href="' . esc_url( get_term_link( $term ) ) . '"><span>' . esc_html( $term->name ) . '</span>' . ( $term->count ? '<small>' . (int) $term->count . '</small>' : '' ) . '</a></li>';
}
$chevron     = '<svg class="fp-dd__chev" width="14" height="8" viewBox="0 0 14 8" aria-hidden="true"><path d="M1 1l6 6 6-6" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
$select_html = '<span class="fp-hero__label" id="fp-hero-cat-label">Browse by Category</span>'
	. '<div class="fp-dd" data-fp-dd>'
	. '<button type="button" class="fp-dd__btn" id="fp-hero-cat" aria-haspopup="listbox" aria-expanded="false" aria-labelledby="fp-hero-cat-label fp-hero-cat"><span class="fp-dd__value">Select a category</span>' . $chevron . '</button>'
	. '<ul class="fp-dd__list" role="listbox" aria-labelledby="fp-hero-cat-label">' . $items . '</ul>'
	. '</div>';
$arrows_html = '<button type="button" class="fp-hero__arrow fp-hero__arrow--prev" aria-label="Previous slide"><svg width="10" height="16" viewBox="0 0 10 16" aria-hidden="true"><path d="M8.5 1.5 2 8l6.5 6.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></button><button type="button" class="fp-hero__arrow fp-hero__arrow--next" aria-label="Next slide"><svg width="10" height="16" viewBox="0 0 10 16" aria-hidden="true"><path d="M1.5 1.5 8 8l-6.5 6.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></button>';

$hero_slide = static function ( $first ) use ( $container, $inner, $img, $heading, $hero_fg ) {
	return $container(
		array(
			'content_width'  => 'full',
			'flex_direction' => 'column',
			'css_classes'    => 'fp-hero__slide',
		),
		array(
			$inner(
				'fp-hero__slidein',
				array(
					$heading( 'Your Complete Food Packaging Partner', 'fp-hero__title', $first ? 'h1' : 'h2' ),
					$img( $hero_fg, 'fp-hero__photo' ),
					$container(
						array(
							'content_width'  => 'full',
							'flex_direction' => 'column',
							'css_classes'    => 'fp-hero__stat',
						),
						array(
							$heading( '17+', 'fp-hero__num' ),
							$heading( 'Years of Manufacturing Excellence', 'fp-hero__numlabel' ),
						)
					),
				)
			),
		)
	);
};

$hero = $section(
	'fp-sec--hero',
	array(
		$container(
			array(
				'content_width'  => 'full',
				'flex_direction' => 'column',
				'css_classes'    => 'fp-hero__slides',
			),
			array( $hero_slide( true ), $hero_slide( false ), $hero_slide( false ) )
		),
		$inner(
			'fp-hero__inner',
			array(
				$widget( 'html', array( 'html' => $select_html, '_css_classes' => 'fp-hero__browse' ) ),
			)
		),
		$widget( 'html', array( 'html' => $arrows_html, '_css_classes' => 'fp-hero__nav' ) ),
	),
	$bg_image( $hero_bg )
);

// Partner logos supplied by the client (dev/assets/brands/*.png, ~63px high originals).
$brand_files = array(
	'ekko'        => 'Ekko',
	'sena_gems'   => 'Sena Gems',
	'ysanne'      => 'Ysanne',
	'crest'       => 'Crest',
	'le_meridien' => 'Le Meridien',
	'fedex'       => 'FedEx',
	'greenware'   => 'Greenware',
);
$brand_logos = array();
foreach ( $brand_files as $slug => $label ) {
	$file          = ( 'crest' === $slug ? 'crest_monogram_r' : $slug ) . '.png';
	$brand_logos[] = $img( $import_asset( 'brands/' . $file, 'brand_' . $slug, 'Partner brand: ' . $label ), 'fp-brands__logo' );
}
$brands = $section(
	'fp-sec--brands',
	array(
		$inner(
			'fp-brands__inner',
			array_merge(
				array( $heading( 'With more than <strong>1000+</strong> partner brands', 'fp-brands__title' ) ),
				$brand_logos
			)
		),
	)
);

$tiles = array(
	array( 'paper-bags', 'Paper Bags', $cat_url( 'paper-bags' ) ),
	array( 'offset-printing', 'Offset Printing', $shop_url ),
	array( 'packaging', 'Packaging', $shop_url ),
	array( 'hotel-supplies', 'Hotel Supplies', $shop_url ),
	array( 'vehicle-shop-branding', 'Vehicle & Shop Branding', $shop_url ),
	array( 'hoardings', 'Hoardings & Dealer Boards', $shop_url ),
	array( 'promotional', 'Promotional Materials', $shop_url ),
	array( 'plates-cutlery', 'Plates & Cutlery', $shop_url ),
);
$tile_widgets = array();
foreach ( $tiles as $t ) {
	$tile_widgets[] = $icon_box( $import_asset( 'icons/' . $t[0] . '.svg', 'icon_' . $t[0], 'Category icon: ' . $t[1] ), $t[1], '', 'fp-cat-tile', $t[2] );
}
$browse = $section(
	'fp-sec--browse',
	array(
		$inner(
			'fp-browse__inner',
			array_merge( array( $heading( 'Browse by Category', 'fp-sec__title fp-sec__title--small' ) ), array( $inner( 'fp-browse__tiles', $tile_widgets ) ) ),
			'column'
		),
	)
);

$premium_bg = $import_asset( 'premium-bg.jpg', 'premium_bg', 'Premium banner background' );
$premium    = $section(
	'fp-sec--premium',
	array(
		$inner(
			'fp-premium__inner',
			array(
				$heading( 'PREMIUM', 'fp-premium__big' ),
				$heading( 'Premium Packaging and Custom Printing That Elevates Your Brand', 'fp-premium__sub' ),
				$text( '<p>Placeholder copy: replace with the approved text about premium paper bags, custom-printed packaging and printing solutions.</p>', 'fp-premium__text' ),
				$button( 'More Details', home_url( '/about-us/' ), 'fp-btn-light' ),
			),
			'column'
		),
	),
	$bg_image( $premium_bg )
);

$whats_new = $section(
	'fp-sec--products fp-sec--new',
	array(
		$inner(
			'fp-products__inner',
			array(
				$heading( "What's New", 'fp-sec__title' ),
				$products( 6, 1, 'fp-products__grid' ),
			),
			'column'
		),
	)
);

$brand_banner_bg = $import_asset( 'banner-brand.jpg', 'banner_brand', 'Banner: Bringing your brand to life' );
$banner          = $section(
	'fp-sec--banner',
	array(
		$container(
			array_merge(
				array(
					'content_width'  => 'full',
					'flex_direction' => 'column',
					'css_classes'    => 'fp-inner fp-banner__box',
				),
				$bg_image( $brand_banner_bg )
			),
			array(
				$heading( 'Bringing Your Brand to Life', 'fp-banner__title' ),
				$button( 'View All Products', $shop_url, 'fp-btn-light fp-btn-light--small' ),
			)
		),
	)
);

$reasons = array(
	array( 'protecting-wildlife', 'Protecting Wildlife & Ocean', 'Reduces the nearly 8 million tons of plastic entering oceans annually, preventing animal entanglement and ingestion.' ),
	array( 'cleaner-environments', 'Cleaner Environments', 'Reduces landfill volume and reduces plastic litter in urban and natural landscapes' ),
	array( 'carbon-footprint', 'Lowering Carbon Footprint', 'Decreases plastic production and incineration, which contribute to global greenhouse gas emissions.' ),
	array( 'recycling-rates', 'Combatting Low Recycling Rates', 'Highlights that a vast majority of plastics are not recycled, encouraging a shift toward a circular economy' ),
);
$reason_widgets = array();
foreach ( $reasons as $r ) {
	$reason_widgets[] = $icon_box( $import_asset( 'reasons/' . $r[0] . '.svg', 'reason_' . $r[0], 'Reason icon: ' . $r[1] ), $r[1], $r[2], 'fp-reason', '', array( 'position' => 'left', 'content_vertical_alignment' => 'top' ) );
}
$reasons_photo = $import_asset( 'reasons-photo.webp', 'reasons_photo', 'Photo: kraft bag still life' );
$plastic       = $section(
	'fp-sec--reasons',
	array(
		$inner(
			'fp-reasons__top',
			array(
				$container(
					array(
						'content_width'  => 'full',
						'flex_direction' => 'column',
						'css_classes'    => 'fp-reasons__copy',
					),
					array(
						$heading( '4', 'fp-reasons__num' ),
						$heading( 'Reasons', 'fp-reasons__word' ),
						$heading( 'Why you should reduce Plastic', 'fp-reasons__why' ),
					)
				),
				$img( $reasons_photo, 'fp-reasons__photo' ),
			)
		),
		$inner( 'fp-reasons__grid', $reason_widgets ),
	)
);

$chips = array( 'Paper Bags', 'Offset Printing', 'Packaging', 'Hotel Supplies', 'Vehicle & Shop Branding', 'Hoardings & Dealer Boards', 'Promotional Materials', 'Plates & Cutlery' );
$chips_html = '<ul class="fp-chips">';
foreach ( $chips as $i => $c ) {
	$chips_html .= '<li><a class="fp-chip' . ( 0 === $i ? ' is-active' : '' ) . '" href="' . esc_url( $shop_url ) . '">' . esc_html( $c ) . '</a></li>';
}
$chips_html .= '</ul>';
$category_products = $section(
	'fp-sec--products fp-sec--bycat',
	array(
		$inner(
			'fp-products__inner',
			array(
				$heading( 'Browse by Category', 'fp-sec__title fp-sec__title--small' ),
				$widget( 'html', array( 'html' => $chips_html ) ),
				$products( 6, 1, 'fp-products__grid' ),
				$button( 'View All Products', $shop_url, 'fp-btn-dark fp-btn-center' ),
			),
			'column'
		),
	)
);

$why_items = array(
	array( 'advanced-printing.svg', 'Advanced Printing' ),
	array( 'quality-craftsmanship.svg', 'Quality Craftsmanship' ),
	array( 'custom-solutions.svg', 'Custom Solutions' ),
	array( 'reliable-services.png', 'Reliable Services' ),
);
$why_widgets = array();
foreach ( $why_items as $w ) {
	$why_widgets[] = $image_box( $import_asset( 'why/' . $w[0], 'why_' . sanitize_title( $w[1] ), 'Why icon: ' . $w[1] ), $w[1], 'fp-why-item' );
}
$map = $import_asset( 'why/world-map.png', 'why_map', 'World map' );
$why = $section(
	'fp-sec--why',
	array(
		$inner(
			'fp-why__top',
			array_merge( array( $heading( 'Why should you choose us', 'fp-why__title' ) ), $why_widgets )
		),
		$inner(
			'fp-why__bottom',
			array(
				$container(
					array(
						'content_width'  => 'full',
						'flex_direction' => 'column',
						'css_classes'    => 'fp-why__box',
					),
					array(
						$heading( 'Packaging Beyond Borders', 'fp-why__boxtitle' ),
						$text( '<p>Kemin Exports specialises in premium paper bag production and offset printing, using Heidelberg German technology alongside advanced laminating, pasting and die-cutting systems. With over 30 years of experience, we deliver customised packaging and printing solutions to clients across multiple markets.</p>', 'fp-why__boxtext' ),
						$button( 'Contact us', home_url( '/contact-us/' ), 'fp-btn-outline' ),
					)
				),
				$img( $map, 'fp-why__map' ),
			)
		),
	)
);

$may_like = $section(
	'fp-sec--products fp-sec--like',
	array(
		$inner(
			'fp-products__inner',
			array(
				$heading( 'Products you may like', 'fp-sec__title fp-sec__title--small' ),
				$products( 6, 2, 'fp-products__grid' ),
				$button( 'View All Products', $shop_url, 'fp-btn-dark fp-btn-center' ),
			),
			'column'
		),
	)
);

$elements = array( $hero, $brands, $browse, $premium, $whats_new, $banner, $plastic, $category_products, $why, $may_like );

// ---------------------------------------------------------------- create / replace the page
$old = (int) get_option( 'fp_home_page_id' );
if ( $old && get_post( $old ) ) {
	wp_delete_post( $old, true );
}

$doc = Plugin::$instance->documents->create(
	'wp-page',
	array(
		'post_title'  => 'Home',
		'post_name'   => 'home',
		'post_status' => 'publish',
		'post_type'   => 'page',
	)
);
$page_id = $doc->get_main_id();
update_post_meta( $page_id, '_wp_page_template', 'elementor_header_footer' );
update_post_meta( $page_id, '_woodmart_title_off', '1' ); // No "Home" title bar.
if ( ! $doc->save( array( 'elements' => $elements, 'settings' => array() ) ) ) {
	WP_CLI::error( 'Elementor could not save the Home page.' );
}
update_option( 'fp_home_page_id', $page_id );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $page_id );
Plugin::$instance->files_manager->clear_cache();

WP_CLI::success( 'Home page #' . $page_id . ' created and set as the front page.' );
