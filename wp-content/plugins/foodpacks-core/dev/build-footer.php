<?php
/**
 * DEV ONLY: (re)builds the site footer ("Stay Updated" band + dark footer) as an Elementor Pro Theme Builder template.
 * Run: php wp-cli.phar --path=<site> eval-file wp-content/plugins/foodpacks-core/dev/build-footer.php
 *
 * Idempotent: removes the previous "Food Packs Footer" template first. Look (colours, grid, torn edge) is in
 * assets/css/footer.css; the template carries structure and content only. Run build-header.php first (logo import).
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

$title = 'Food Packs Footer';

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
$col       = static function ( $class, array $children ) use ( $container ) {
	return $container(
		array(
			'content_width'  => 'full',
			'flex_direction' => 'column',
			'css_classes'    => $class,
		),
		$children
	);
};
$heading   = static function ( $text, $class ) use ( $widget ) {
	return $widget(
		'heading',
		array(
			'title'        => $text,
			'header_size'  => 'div',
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
$list      = static function ( array $items, $class ) use ( $widget, $uid, $link ) {
	$rows = array();
	foreach ( $items as $item ) {
		$rows[] = array(
			'_id'           => $uid(),
			'text'          => $item[0],
			'link'          => $link( $item[1] ),
			'selected_icon' => array(
				'value'   => '',
				'library' => '',
			),
		);
	}
	return $widget(
		'icon-list',
		array(
			'icon_list'    => $rows,
			'_css_classes' => $class,
		)
	);
};
$social    = static function ( $class ) use ( $widget, $uid, $link ) {
	$rows = array();
	foreach ( array(
		array( 'fab fa-facebook-f', 'Facebook' ),
		array( 'fab fa-instagram', 'Instagram' ),
		array( 'fab fa-linkedin-in', 'LinkedIn' ),
	) as $network ) {
		$rows[] = array(
			'_id'         => $uid(),
			'social_icon' => array(
				'value'   => $network[0],
				'library' => 'fa-brands',
			),
			'link'        => $link( '#' ), // Client's social profile URLs still to be supplied.
		);
	}
	return $widget(
		'social-icons',
		array(
			'social_icon_list' => $rows,
			'_css_classes'     => $class,
		)
	);
};
$url       = static function ( $path ) {
	return home_url( $path );
};
// Category link when the category exists, otherwise "#" (client's catalogue structure is still to be confirmed).
$cat_url   = static function ( $slug ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	return $term && ! is_wp_error( $term ) ? get_term_link( $term ) : '#';
};

// Logo with a transparent background for the dark footer (imported once).
$logo_id = (int) get_option( 'fp_logo_dark_attachment_id' );
if ( ! $logo_id || ! get_post( $logo_id ) ) {
	$up  = wp_upload_dir();
	$dst = trailingslashit( $up['path'] ) . 'foodpacks-logo-transparent.png';
	copy( FP_CORE_DIR . 'dev/assets/foodpacks-logo-transparent.png', $dst );
	$logo_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_title'     => 'Food Packs logo (transparent)',
			'post_status'    => 'inherit',
		),
		$dst
	);
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $logo_id, wp_generate_attachment_metadata( $logo_id, $dst ) );
	update_post_meta( $logo_id, '_wp_attachment_image_alt', 'Food Packs' );
	update_option( 'fp_logo_dark_attachment_id', $logo_id );
}
$logo_url = wp_get_attachment_url( $logo_id );

// ---------------------------------------------------------------- "Stay Updated" band
$band = $container(
	array(
		'content_width'  => 'full',
		'flex_direction' => 'column',
		'css_classes'    => 'fp-band',
	),
	array(
		$container(
			array(
				'content_width' => 'full',
				'css_classes'   => 'fp-band__inner',
			),
			array(
				$col(
					'fp-band__intro',
					array(
						$heading( 'Stay Updated', 'fp-band__title' ),
						$text( '<p>Subscribe to receive our latest products, exclusive offers, and sustainable food packaging solutions.</p>', 'fp-band__text' ),
					)
				),
				$widget(
					'form',
					array(
						'form_name'       => 'Newsletter',
						'form_fields'     => array(
							array(
								'_id'         => 'email',
								'custom_id'   => 'email',
								'field_type'  => 'email',
								'field_label' => 'Email',
								'placeholder' => '',
								'required'    => 'true',
								'width'       => '100',
							),
						),
						'show_labels'     => '',
						'button_text'     => 'Subscribe',
						'submit_actions'  => array( 'save-to-database' ), // Subscribers are kept in Elementor > Submissions (no mail server needed).
						'success_message' => 'Thank you for subscribing!',
						'_css_classes'    => 'fp-subscribe',
					)
				),
				$col(
					'fp-band__join',
					array(
						$heading( 'Join the Community', 'fp-band__join-title' ),
						$social( 'fp-social fp-social--ring' ),
					)
				),
			)
		),
	),
	false
);

// ---------------------------------------------------------------- dark footer
$care = $col(
	'fp-footer__care',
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
					'size' => 264,
				),
				'link_to'      => 'custom',
				'link'         => $link( home_url( '/' ) ),
				'_css_classes' => 'fp-footer__logo',
			)
		),
		$text( '<p>Hotline</p>', 'fp-footer__label' ),
		$heading( '+94 777 320 184', 'fp-footer__big' ),
		$text( '<p>Email Address</p>', 'fp-footer__label' ),
		$heading( 'digital@foodpacks.lk', 'fp-footer__big' ),
		$social( 'fp-social fp-social--plain' ),
	)
);

$offices = $col(
	'fp-footer__offices',
	array(
		$heading( 'Sri Lanka', 'fp-footer__office-title' ),
		$text( '<p>No.12, Dharmashrama road,</p><p>borupana,</p><p>Rathmalana</p><p>T : 077 909 7000</p><p>E : digital@keminexports.lk</p>', 'fp-footer__address' ),
		$heading( 'Maldives', 'fp-footer__office-title' ),
		$text( '<p>No.12, Dharmashrama road,</p><p>borupana,</p><p>Rathmalana</p><p>T :077 909 7000</p><p>E : digital@keminexports.lk</p>', 'fp-footer__address' ),
	)
);

$categories = $col(
	'fp-footer__cats',
	array(
		$heading( 'Categories', 'fp-footer__col-title' ),
		$list(
			array(
				array( 'Paper Bags', $cat_url( 'paper-bags' ) ),
				array( 'Offset Printing', '#' ),
				array( 'Packaging', '#' ),
				array( 'Hotel Supplies', '#' ),
				array( 'Vehicle & Shop Branding', '#' ),
				array( 'Hoardings & Dealer Boards', '#' ),
				array( 'Promotional Materials', '#' ),
				array( 'Plates & Cutlery', '#' ),
				array( 'Material', '#' ),
				array( 'Gift Boxes', $cat_url( 'gift-boxes' ) ),
				array( 'Cups', $cat_url( 'cups' ) ),
				array( 'Food Packaging', '#' ),
				array( 'Cake Accessories', '#' ),
				array( 'Spice Packs', '#' ),
			),
			'fp-footer__list'
		),
	)
);

$service = $col(
	'fp-footer__service',
	array(
		$heading( 'Customer Service', 'fp-footer__col-title' ),
		$list(
			array(
				array( 'Return & exchange policy', $url( '/return-exchange-policy/' ) ),
				array( 'Privacy Policy', $url( '/privacy-policy/' ) ),
				array( 'Terms and conditions of use', $url( '/terms-and-conditions-of-use/' ) ),
				array( 'FAQ', $url( '/faq/' ) ),
			),
			'fp-footer__list'
		),
		$heading( 'About Us', 'fp-footer__col-title fp-footer__col-title--second' ),
		$list(
			array(
				array( 'About us', $url( '/about-us/' ) ),
				array( 'Subsidiaries', $url( '/subsidiaries/' ) ),
				array( 'Contact us', $url( '/contact-us/' ) ),
			),
			'fp-footer__list'
		),
	)
);

$dark = $container(
	array(
		'content_width'  => 'full',
		'flex_direction' => 'column',
		'css_classes'    => 'fp-footer__dark',
	),
	array(
		$container(
			array(
				'content_width' => 'full',
				'css_classes'   => 'fp-footer__main',
			),
			array( $care, $offices, $categories, $service )
		),
		$text( '<p>© 2023 Kemin Exports. All Rights Reserved.Web Design By <a href="https://netspacedev.com/" target="_blank" rel="noopener noreferrer">NetSpace Global (PVT) Ltd</a></p>', 'fp-footer__copy' ),
	),
	false
);

$footer = $container(
	array(
		'content_width'  => 'full',
		'flex_direction' => 'column',
		'css_classes'    => 'fp-footer',
	),
	array( $band, $dark ),
	false
);

// ---------------------------------------------------------------- create the template
foreach ( get_posts( array( 'post_type' => 'elementor_library', 'title' => $title, 'post_status' => 'any', 'numberposts' => -1 ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}

$doc = Plugin::$instance->documents->create(
	'footer',
	array(
		'post_title'  => $title,
		'post_status' => 'publish',
	)
);
if ( ! $doc->save( array( 'elements' => array( $footer ), 'settings' => array() ) ) ) {
	WP_CLI::error( 'Elementor could not save the footer document.' );
}
$doc->update_meta( '_elementor_conditions', array( 'include/general' ) );
\ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager()->get_cache()->regenerate();
Plugin::$instance->files_manager->clear_cache();

WP_CLI::success( 'Footer template #' . $doc->get_main_id() . ' created and set to display site-wide.' );
