<?php
/**
 * DEV ONLY: (re)builds the site header as an Elementor Pro Theme Builder template.
 * Run: php wp-cli.phar --path=<site> eval-file wp-content/plugins/foodpacks-core/dev/build-header.php
 *
 * Idempotent: removes the previous "Food Packs Header" template first. Colours / fonts / the torn edge are in
 * assets/css/header.css (class names fp-header*, fp-mega*), so the template itself only carries structure and content.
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

// Elementor only saves documents for users who may edit them; WP-CLI runs without a user.
$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
if ( $admins ) {
	wp_set_current_user( $admins[0]->ID );
}

$title = 'Food Packs Header';

// ---------------------------------------------------------------- helpers
$uid = static function () {
	return substr( md5( uniqid( '', true ) ), 0, 7 );
};
$box = static function ( $top = 0, $right = 0, $bottom = 0, $left = 0, $unit = 'px' ) {
	return array(
		'unit'     => $unit,
		'top'      => (string) $top,
		'right'    => (string) $right,
		'bottom'   => (string) $bottom,
		'left'     => (string) $left,
		'isLinked' => false,
	);
};
$gap = static function ( $px ) {
	return array(
		'column'   => (string) $px,
		'row'      => (string) $px,
		'isLinked' => true,
		'unit'     => 'px',
		'size'     => $px,
	);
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
$widget = static function ( $type, array $settings ) use ( $uid ) {
	return array(
		'id'         => $uid(),
		'elType'     => 'widget',
		'widgetType' => $type,
		'settings'   => $settings,
		'elements'   => array(),
	);
};
$link = static function ( $url ) {
	return array(
		'url'               => $url,
		'is_external'       => '',
		'nofollow'          => '',
		'custom_attributes' => '',
	);
};
// Category link when the category exists, otherwise "#" (client's catalogue structure is still to be confirmed).
$cat_url = static function ( $slug ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	return $term && ! is_wp_error( $term ) ? get_term_link( $term ) : '#';
};

// ---------------------------------------------------------------- logo into the media library (once)
$logo_id = (int) get_option( 'fp_logo_attachment_id' );
if ( ! $logo_id || ! get_post( $logo_id ) ) {
	$src = FP_CORE_DIR . 'dev/assets/foodpacks-logo.png';
	$up  = wp_upload_dir();
	$dst = trailingslashit( $up['path'] ) . 'foodpacks-logo.png';
	copy( $src, $dst );
	$logo_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_title'     => 'Food Packs logo',
			'post_status'    => 'inherit',
		),
		$dst
	);
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $logo_id, wp_generate_attachment_metadata( $logo_id, $dst ) );
	update_post_meta( $logo_id, '_wp_attachment_image_alt', 'Food Packs' );
	update_option( 'fp_logo_attachment_id', $logo_id );
}
set_theme_mod( 'custom_logo', $logo_id );
$logo_url = wp_get_attachment_url( $logo_id );

// ---------------------------------------------------------------- mega menu: "Browse By Material"
$columns = array(
	'PAPER'     => array(
		array( 'Paper Bags', $cat_url( 'paper-bags' ) ),
		array( 'Gift Boxes', $cat_url( 'gift-boxes' ) ),
		array( 'Cups', $cat_url( 'cups' ) ),
		array( 'Food Packaging', '#' ),
		array( 'Cake Accessories', '#' ),
		array( 'Spice Packs', '#' ),
	),
	'PLASTIC'   => array(
		array( 'Drinking Cups', '#' ),
		array( 'Food Containers', '#' ),
		array( 'Food Trays', '#' ),
		array( 'Drinking Straws', '#' ),
	),
	'ALUMINIUM' => array(
		array( 'Plates', '#' ),
		array( 'Trays', '#' ),
		array( 'Cups', '#' ),
		array( 'Alufoil', '#' ),
	),
	'STYROFOAM' => array(
		array( 'Plates', '#' ),
		array( 'Trays', '#' ),
		array( 'Cups', '#' ),
	),
	'ARECA'     => array(
		array( 'Plates', '#' ),
		array( 'Trays', '#' ),
		array( 'Cups', '#' ),
	),
);

$column_containers = array();
foreach ( $columns as $name => $items ) {
	$list = array();
	foreach ( $items as $item ) {
		$list[] = array(
			'_id'           => $uid(),
			'text'          => $item[0],
			'link'          => $link( $item[1] ),
			'selected_icon' => array(
				'value'   => '',
				'library' => '',
			),
		);
	}
	$column_containers[] = $container(
		array(
			'content_width'  => 'full',
			'flex_direction' => 'column',
			'flex_gap'       => $gap( 14 ),
			'css_classes'    => 'fp-mega__col',
			'padding'        => $box( 0, 0, 0, 0 ),
		),
		array(
			$widget(
				'heading',
				array(
					'title'       => $name,
					'header_size' => 'div',
					'_css_classes' => 'fp-mega__col-title',
				)
			),
			$widget(
				'icon-list',
				array(
					'icon_list'    => $list,
					'_css_classes' => 'fp-mega__list',
				)
			),
		)
	);
}

$promo = $container(
	array(
		'content_width'  => 'full',
		'flex_direction' => 'column',
		'flex_justify_content' => 'flex-end',
		'flex_gap'       => $gap( 14 ),
		'css_classes'    => 'fp-mega__promo',
	),
	array(
		$widget(
			'heading',
			array(
				'title'        => 'Go Eco Friendly',
				'header_size'  => 'div',
				'_css_classes' => 'fp-mega__promo-title',
			)
		),
		$widget(
			'text-editor',
			array(
				'editor'       => '<p>Sustainable paper, areca and biodegradable packaging crafted for modern hospitality.</p>',
				'_css_classes' => 'fp-mega__promo-text',
			)
		),
		$widget(
			'button',
			array(
				'text'         => 'View All Products',
				'link'         => $link( wc_get_page_permalink( 'shop' ) ),
				'align'        => 'right',
				'_css_classes' => 'fp-mega__promo-btn',
			)
		),
	)
);

$mega_content = $container(
	array(
		'_title'         => 'Products dropdown',
		'content_width'  => 'full',
		'flex_direction' => 'row',
		'flex_gap'       => $gap( 36 ),
		'flex_align_items' => 'stretch',
		'css_classes'    => 'fp-mega',
	),
	array(
		$container(
			array(
				'content_width'  => 'full',
				'flex_direction' => 'column',
				'flex_gap'       => $gap( 26 ),
				'css_classes'    => 'fp-mega__main',
				'padding'        => $box( 0, 0, 0, 0 ),
			),
			array(
				$widget(
					'heading',
					array(
						'title'        => 'Browse By Material',
						'header_size'  => 'div',
						'_css_classes' => 'fp-mega__title',
					)
				),
				$container(
					array(
						'content_width'  => 'full',
						'flex_direction' => 'row',
						'flex_gap'       => $gap( 0 ),
						'css_classes'    => 'fp-mega__cols',
					'padding'        => $box( 0, 0, 0, 0 ),
					),
					$column_containers
				),
			)
		),
		$promo,
	)
);

$menu_items = array(
	array( 'Home', home_url( '/' ), 'no' ),
	array( 'Products', '', 'yes' ), // No link: it only opens the dropdown (a tap on a phone would otherwise leave the page).
	array( 'About Us', home_url( '/about-us/' ), 'no' ),
	array( 'Subsidiaries', home_url( '/subsidiaries/' ), 'no' ),
	array( 'Contact Us', home_url( '/contact-us/' ), 'no' ),
);
$items     = array();
$children  = array();
foreach ( $menu_items as $item ) {
	$items[]    = array(
		'_id'                   => $uid(),
		'item_title'            => $item[0],
		'item_link'             => $link( $item[1] ),
		'item_dropdown_content' => $item[2],
	);
	$children[] = 'yes' === $item[2] ? $mega_content : $container( array( '_title' => $item[0] ) );
}

$menu           = $widget(
	'mega-menu',
	array(
		'menu_name'           => 'Main menu',
		'menu_items'          => $items,
		'content_width'       => 'full_width',
		'breakpoint_selector' => 'tablet',
		'open_on'             => 'hover',
		'_css_classes'        => 'fp-menu',
		'_element_width'      => 'initial',
		'_flex_size'          => 'grow',
	)
);
$menu['elements'] = $children;

// ---------------------------------------------------------------- header bar
$user  = '<a class="fp-icon" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '" aria-label="My account"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20.5c0-4.1 3.6-6.5 8-6.5s8 2.4 8 6.5z"/></svg></a>';

$bar = $container(
	array(
		'content_width'        => 'full',
		'flex_direction'       => 'row',
		'flex_align_items'     => 'center',
		'flex_justify_content' => 'space-between',
		'flex_wrap'            => 'nowrap',
		'flex_gap'             => $gap( 38 ),
		'css_classes'          => 'fp-header__bar',
	),
	array(
		$widget(
			'image',
			array(
				'image'        => array(
					'url' => $logo_url,
					'id'  => $logo_id,
				),
				'image_size'   => 'full',
				'width'        => array(
					'unit' => 'px',
					'size' => 132,
				),
				'link_to'      => 'custom',
				'link'         => $link( home_url( '/' ) ),
				'_css_classes' => 'fp-logo',
				'_element_width' => 'initial',
			)
		),
		$menu,
		$widget(
			'shortcode',
			array(
				'shortcode'     => '[fp_search]', // Woodmart AJAX product search (see FP_Header::search_form()).
				'_css_classes'  => 'fp-search',
				'_element_width' => 'initial',
			)
		),
		$container(
			array(
				'content_width'    => 'full',
				'flex_direction'   => 'row',
				'flex_align_items' => 'center',
				'flex_gap'         => $gap( 18 ),
				'css_classes'      => 'fp-header__icons',
			),
			array(
				$widget( 'html', array( 'html' => $user, '_element_width' => 'initial' ) ),
				$widget(
					'shortcode',
					array(
						'shortcode'      => '[fp_cart]', // Woodmart cart icon + side cart (see FP_Header::cart_button()).
						'_css_classes'   => 'fp-cart',
						'_element_width' => 'initial',
					)
				),
			)
		),
	)
);

$header = $container(
	array(
		'content_width'    => 'full',
		'flex_direction'   => 'column',
		'flex_align_items' => 'center',
		'css_classes'      => 'fp-header',
	),
	array( $bar ),
	false
);

// ---------------------------------------------------------------- create the template
foreach ( get_posts( array( 'post_type' => 'elementor_library', 'title' => $title, 'post_status' => 'any', 'numberposts' => -1 ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}

$doc = Plugin::$instance->documents->create(
	'header',
	array(
		'post_title'  => $title,
		'post_status' => 'publish',
	)
);
if ( ! $doc->save( array( 'elements' => array( $header ), 'settings' => array() ) ) ) {
	WP_CLI::error( 'Elementor could not save the header document.' );
}
$doc->update_meta( '_elementor_conditions', array( 'include/general' ) );
\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->get_cache()->regenerate();
Plugin::$instance->files_manager->clear_cache();

WP_CLI::success( 'Header template #' . $doc->get_main_id() . ' created and set to display site-wide.' );
