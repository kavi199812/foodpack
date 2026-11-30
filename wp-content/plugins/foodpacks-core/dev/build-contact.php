<?php
/**
 * DEV ONLY: (re)builds the Contact us page (/contact-us/) as an Elementor page.
 * Run: php -d memory_limit=1024M wp-content/plugins/foodpacks-core/dev/run.php build-contact.php
 *
 * Copied from the client's demo page (https://keminexports.mydemoview.com/contact-us): text, form fields, branches, Google
 * map query and the theme's own CSS values. Images: assets/img/contact/*.{jpg,png,webp} (see $files below); missing files
 * show generated placeholders. The inquiry form is an Elementor Pro Form saving to Elementor > Submissions.
 * Look: assets/css/contact.css, behaviour (branch cards switch the map): assets/js/contact.js. Idempotent.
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

require __DIR__ . '/lib-helpers.php';

$f          = static function ( $name ) {
	return '../../../assets/img/contact/' . $name; // $asset() looks inside dev/assets/about/.
};
$draw_icon  = static function ( $im, $w, $h ) {
	imagesetthickness( $im, 3 );
	imageellipse( $im, (int) ( $w / 2 ), (int) ( $h / 2 ), (int) ( $w * 0.6 ), (int) ( $h * 0.6 ), imagecolorallocate( $im, 74, 78, 67 ) );
};
$social_ic  = static function ( $icon, $url, $label ) use ( $widget ) { // c-insta.png / c-linkin.png return 404 on the demo site, so all three use Font Awesome glyphs.
	return $widget(
		'icon',
		array(
			'selected_icon' => array(
				'value'   => $icon,
				'library' => 'fa-brands',
			),
			'link'          => array(
				'url'               => $url,
				'is_external'       => '',
				'nofollow'          => '',
				'custom_attributes' => array(),
			),
			'_css_classes'  => 'fp-csocial__ic',
			'_title'        => $label,
		)
	);
};

// ---------------------------------------------------------------- banner
$banner_bg = $asset( 'c_banner', $f( 'contactbk.jpg' ), 1600, 400, 'Contact banner background', $fill_block( array( 46, 90, 66 ), '' ) );
$scroll    = $asset( 'c_scroll', $f( 'contactscroll.webp' ), 1600, 120, 'Torn paper edge', $fill_block( array( 255, 255, 255 ), '' ) );
$banner    = $section(
	'fp-sec--cbanner',
	array(
		$heading( 'Contact us', 'fp-cbanner__title', 'h1' ),
		$img( $scroll, 'fp-cscroll' ),
	),
	$bg_image( $banner_bg )
);

// ---------------------------------------------------------------- let's have a chat
$ic_call   = $asset( 'c_call', $f( 'c-call.png' ), 48, 48, 'Hotline', $draw_icon );
$ic_mail   = $asset( 'c_mail', $f( 'c-mail.png' ), 48, 48, 'Email', $draw_icon );
$products  = $asset( 'c_products', $f( 'contactimg.png' ), 1100, 380, 'Packaging products', $fill_block( array( 200, 170, 130 ), 'Photo: packaging products' ) );
$bar_item  = static function ( array $icon, $label, $value ) use ( $col, $img, $heading ) {
	return $col(
		'fp-citem',
		array(
			$img( $icon, 'fp-citem__icon' ),
			$heading( $label, 'fp-clabel' ),
			$heading( $value, 'fp-cvalue' ),
		)
	);
};
$chat      = $section(
	'fp-sec--cbody',
	array(
		$inner(
			'fp-crich',
			array(
				$heading( 'Let’s have a chat', 'fp-crich__title', 'h2' ),
				$text( '<p>Have questions about our products or need custom packaging? Our team is ready to help. Contact us today.</p>', 'fp-crich__text' ),
			),
			'column'
		),
		$inner(
			'fp-cbar',
			array(
				$bar_item( $ic_call, 'Hotline', '+94 777 320 184' ),
				$bar_item( $ic_mail, 'Email Address', 'info@foodpacks.lk' ),
				$col(
					'fp-citem fp-citem--social',
					array(
						$inner(
							'fp-csocial',
							array(
								$social_ic( 'fab fa-facebook-f', '#', 'Facebook' ),
								$social_ic( 'fab fa-instagram', '#', 'Instagram' ),
								$social_ic( 'fab fa-linkedin-in', '#', 'LinkedIn' ),
							)
						),
						$heading( 'Get the latest', 'fp-clabel' ),
						$heading( 'Follow for updates', 'fp-cvalue' ),
					)
				),
			)
		),
		$inner( 'fp-cimage', array( $img( $products, 'fp-cimage__img' ) ) ),
		$inner(
			'fp-caddr',
			array(
				$col(
					'fp-caddr__main',
					array(
						$heading( 'Address', 'fp-clabel' ),
						$heading( '12, Dharmashrama Road<br>Borupana Rathmalana<br>Sri Lanka', 'fp-cvalue' ),
					)
				),
				$inner(
					'fp-caddr__phones',
					array(
						$col( 'fp-cphone', array( $heading( 'Corporate orders', 'fp-clabel' ), $heading( '+94&nbsp; 777 121 822', 'fp-cvalue' ) ) ),
						$col( 'fp-cphone', array( $heading( 'Delivery', 'fp-clabel' ), $heading( '+94&nbsp; 777 121 822', 'fp-cvalue' ) ) ),
						$col( 'fp-cphone', array( $heading( 'Service Center', 'fp-clabel' ), $heading( '+94&nbsp; 777 121 822', 'fp-cvalue' ) ) ),
						$col( 'fp-cphone', array( $heading( 'Sales', 'fp-clabel' ), $heading( '+94&nbsp; 777 121 822', 'fp-cvalue' ) ) ),
					)
				),
			)
		),
	)
);

// ---------------------------------------------------------------- inquiry form
$form_photo = $asset( 'c_form_photo', $f( 'cimg1.jpg' ), 1280, 1390, 'Packaging on green paper', $fill_block( array( 90, 130, 90 ), 'Photo: packaging on green' ) );
$form       = $widget(
	'form',
	array(
		'form_name'       => 'Inquiries',
		'form_fields'     => array(
			array(
				'_id'         => 'name',
				'custom_id'   => 'name',
				'field_type'  => 'text',
				'field_label' => 'Name',
				'placeholder' => '',
				'required'    => 'true',
				'width'       => '100',
			),
			array(
				'_id'         => 'email',
				'custom_id'   => 'email',
				'field_type'  => 'email',
				'field_label' => 'Email Address',
				'placeholder' => '',
				'required'    => 'true',
				'width'       => '50',
			),
			array(
				'_id'         => 'phone',
				'custom_id'   => 'phone',
				'field_type'  => 'tel',
				'field_label' => 'Contact Number',
				'placeholder' => '',
				'required'    => 'true',
				'width'       => '50',
			),
			array(
				'_id'            => 'type',
				'custom_id'      => 'type',
				'field_type'     => 'select',
				'field_label'    => 'Your Inquiry type',
				'field_options'  => "General Enquiry\nSales Inquiry",
				'required'       => 'true',
				'width'          => '100',
			),
			array(
				'_id'         => 'message',
				'custom_id'   => 'message',
				'field_type'  => 'textarea',
				'field_label' => 'Your Inquiry',
				'placeholder' => '',
				'rows'        => 4,
				'required'    => 'true',
				'width'       => '100',
			),
		),
		'show_labels'     => 'true',
		'button_text'     => 'Submit Inquiry',
		'submit_actions'  => array( 'save-to-database' ), // Inquiries are kept in Elementor > Submissions (add an e-mail action when a mail server exists).
		'success_message' => 'Thank you! Your inquiry has been sent. Our team will get back to you shortly.',
		'_css_classes'    => 'fp-cform',
	)
);
$form_sec   = $section(
	'fp-sec--cform',
	array(
		$inner(
			'fp-cform__wrap',
			array(
				$col(
					'fp-cform__card',
					array(
						$heading( 'Send your Inquiries', 'fp-cform__title', 'h2' ),
						$text( '<p>Get in touch with our team for expert advice, product recommendations, wholesale pricing, or custom packaging solutions.</p>', 'fp-cform__sub' ),
						$form,
					)
				),
				$img( $form_photo, 'fp-cform__photo' ),
			)
		),
	)
);

// ---------------------------------------------------------------- branches
$branches = array(
	array( 'Main Showroom', 'Kemin Group of Companies, Dharmashrama Road, Ratmalana, Sri Lanka' ),
	array( 'Galle Showroom', 'Galle Fort, Galle, Sri Lanka' ),
	array( 'Dehiwala Showroom', 'Dehiwala, Colombo, Sri Lanka' ),
);
$cards    = '';
foreach ( $branches as $i => $b ) {
	$cards .= '<button type="button" class="branch-card' . ( 0 === $i ? ' active' : '' ) . '" data-location="' . esc_attr( $b[1] ) . '"><h3>' . esc_html( $b[0] ) . '</h3><p>12, Dharmashrama Road<br>Borupana Rathmalana<br>Sri Lanka</p><p class="branch-gap"></p><p>Phone : +94 777 121 822<br>Email : info@foodpacks.lk</p></button>';
}
$map_html = '<div class="fp-bmap"><iframe id="fp-branch-map" title="Branch map" src="https://www.google.com/maps?q=Kemin+Group+of+Companies,Ratmalana&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe><div class="branch-cards">' . $cards . '</div></div>';
$branches = $section(
	'fp-sec--cbranches',
	array(
		$inner(
			'fp-cbr',
			array(
				$heading( 'Our Branches', 'fp-cbr__title', 'h2' ),
				$widget( 'html', array( 'html' => $map_html, '_css_classes' => 'fp-cbr__map' ) ),
			),
			'column'
		),
	)
);

$elements = array( $banner, $chat, $form_sec, $branches );

// ---------------------------------------------------------------- create / replace the page
$old = (int) get_option( 'fp_contact_page_id' );
if ( $old && get_post( $old ) ) {
	wp_delete_post( $old, true );
}
$existing = get_page_by_path( 'contact-us' );
if ( $existing ) {
	wp_delete_post( $existing->ID, true );
}
$doc     = Plugin::$instance->documents->create(
	'wp-page',
	array(
		'post_title'  => 'Contact us',
		'post_name'   => 'contact-us',
		'post_status' => 'publish',
		'post_type'   => 'page',
	)
);
$page_id = $doc->get_main_id();
update_post_meta( $page_id, '_wp_page_template', 'elementor_header_footer' );
update_post_meta( $page_id, '_woodmart_title_off', '1' );
if ( ! $doc->save( array( 'elements' => $elements, 'settings' => array() ) ) ) {
	WP_CLI::error( 'Elementor could not save the Contact us page.' );
}
update_option( 'fp_contact_page_id', $page_id );
Plugin::$instance->files_manager->clear_cache();

WP_CLI::success( 'Contact us page #' . $page_id . ' created at ' . get_permalink( $page_id ) );
