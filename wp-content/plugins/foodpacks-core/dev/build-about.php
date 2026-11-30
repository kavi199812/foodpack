<?php
/**
 * DEV ONLY: (re)builds the About Us page (/about-us/) as an Elementor page.
 * Run: php -d memory_limit=1024M wp-cli.phar --path=<site> eval-file wp-content/plugins/foodpacks-core/dev/build-about.php
 *
 * Built from the client's design screenshot (https://keminexports.mydemoview.com/content/4-about-us). Text was typed
 * from the screenshot (check it against the final copy). Images are in dev/assets/about/: files named like the
 * design's assets replace the generated placeholders (hero-bg.jpg, who-we-are.png, quote-cup.png, vision-box.png,
 * mission-cup.png, precision.jpg). Look is in assets/css/about.css. Idempotent: removes the page it made before.
 *
 * @package foodpacks-core
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}
if ( ! did_action( 'elementor/loaded' ) ) {
	WP_CLI::error( 'Elementor must be active.' );
}

use Elementor\Plugin;

require __DIR__ . '/lib-helpers.php';

// ---------------------------------------------------------------- hero
$hero_bg = $asset( 'hero_bg', 'hero-bg.jpg', 1600, 700, 'About hero background (factory photo)', $fill_block( array( 42, 78, 62 ), '' ) );
$hero    = $section(
	'fp-sec--ahero',
	array(
		$inner(
			'fp-ahero__inner',
			array(
				$heading( 'About Kemin Exports', 'fp-ahero__title', 'h1' ),
				$heading( 'Crafting Quality. Creating Lasting Impressions.', 'fp-ahero__sub' ),
				$inner(
					'fp-ahero__stats',
					array(
						$counter( 17, '+', 'years in <br> business', 'fp-stat fp-stat--box' ),
						$counter( 126, '+', 'Clients', 'fp-stat' ),
						$counter( 502, 'K', 'Products Manufactured', 'fp-stat' ),
					)
				),
			),
			'column'
		),
	),
	$bg_image( $hero_bg )
);

// ---------------------------------------------------------------- who we are
$who_photo = $asset( 'who', 'who-we-are.png', 976, 1068, 'Photo: paper tableware, cups and bags on grass', $fill_block( array( 96, 128, 78 ), 'Photo: Who we are' ) );
$who       = $section(
	'fp-sec--who',
	array(
		$inner(
			'fp-who__inner',
			array(
				$col(
					'fp-who__copy',
					array(
						$heading( 'WHO WE ARE', 'fp-label' ),
						$heading( 'Packaging Excellence Through Innovation and Craftsmanship', 'fp-ahead', 'h2' ),
						$text( '<p>At Kemin Exports, we specialise in premium paper bags, customised packaging and offset printing, serving businesses across diverse industries with a focus on quality and precision.</p><p>Our production capabilities include printing, laminating, pasting and die-cutting, complemented by skilled hand-finishing. Our range includes retail paper bags, food packaging, hotel supplies, printed menus and promotional materials.</p><p>We believe packaging is an extension of a brand\'s identity. Through thoughtful craftsmanship, reliable production and customer-focused service, we deliver solutions that balance visual appeal, functionality and consistent quality.</p>', 'fp-abody' ),
					)
				),
				$img( $who_photo, 'fp-who__photo' ),
			)
		),
	)
);

// ---------------------------------------------------------------- green quote
$quote_cup = $asset( 'quote_cup', 'quote-cup.png', 400, 520, 'Decor: coffee cup', $draw_cup );
$quote     = $section(
	'fp-sec--quote',
	array(
		$inner(
			'fp-quote__inner',
			array(
				$widget(
					'text-editor',
					array(
						'editor'       => '<p>At Kemin Exports, we promote responsible packaging through thoughtful material choices and efficient production processes. By combining advanced technology with skilled craftsmanship, we strive to deliver packaging solutions while encouraging a more sustainable approach to packaging.</p>',
						'_css_classes' => 'fp-quote__text',
					)
				),
				$img( $quote_cup, 'fp-quote__cup' ),
			)
		),
	)
);

// ---------------------------------------------------------------- why choose our products
$a_icons = array(
	array( $asset( 'ic_eco', 'icon-eco.png', 172, 175, 'Eco Friendly Products' ), 'Eco Friendly Products' ),
	array( $asset( 'ic_delivery', 'icon-delivery.png', 172, 175, 'Reliable, Fast Delivery' ), 'Reliable, Fast Delivery' ),
	array( $asset( 'ic_bio', 'icon-bio.png', 172, 175, 'Bio Degradable' ), 'Bio Degradable' ),
	array( $asset( 'ic_secure', 'icon-secure.png', 172, 175, 'Secure Payments' ), 'Secure Payments' ),
);
$awhy_items = array();
foreach ( $a_icons as $i ) {
	$awhy_items[] = $image_box( $i[0], $i[1], 'fp-aicon' );
}
$awhy = $section(
	'fp-sec--awhy',
	array(
		$inner(
			'fp-awhy__inner',
			array(
				$heading( 'Why choose our products', 'fp-awhy__title' ),
				$inner( 'fp-awhy__items', $awhy_items ),
			),
			'column'
		),
	)
);

// ---------------------------------------------------------------- vision / mission
$vm_box = $asset( 'vm_box', 'vision-box.png', 460, 380, 'Decor: kraft box', $draw_box );
$vm_cup = $asset( 'vm_cup', 'mission-cup.png', 380, 460, 'Decor: coffee cup', $draw_cup );
$vm     = $section(
	'fp-sec--vm',
	array(
		$inner(
			'fp-vm__inner',
			array(
				$col(
					'fp-vm__col fp-vm__col--v',
					array(
						$img( $vm_box, 'fp-vm__box' ),
						$col(
							'fp-vm__card fp-vm__card--vision',
							array(
								$heading( 'Vision', 'fp-vm__title', 'h2' ),
								$text( '<p>To be a globally trusted Sri Lankan exporter of high-quality, sustainable paper packaging, supporting brands worldwide in their move towards responsible alternatives to plastic.</p>', 'fp-vm__text' ),
							)
						),
					)
				),
				$col(
					'fp-vm__col fp-vm__col--m',
					array(
						$col(
							'fp-vm__card fp-vm__card--mission',
							array(
								$heading( 'Mission', 'fp-vm__title', 'h2' ),
								$text( '<p>To manufacture and export premium printed paper packaging through fully in-house production, combining modern printing technology, skilled craftsmanship, and responsible practices to deliver consistent quality, reliable supply, and long-term value for our customers and partners.</p>', 'fp-vm__text' ),
							)
						),
						$img( $vm_cup, 'fp-vm__cup' ),
					)
				),
			)
		),
	)
);

// ---------------------------------------------------------------- precision meets craftsmanship
$prec_photo = $asset( 'prec', 'precision.jpg', 964, 704, 'Photo: hands holding a kraft gift box', $fill_block( array( 120, 96, 70 ), 'Photo: Precision' ) );
$prec       = $section(
	'fp-sec--prec',
	array(
		$inner(
			'fp-prec__inner',
			array(
				$img( $prec_photo, 'fp-prec__photo' ),
				$col(
					'fp-prec__copy',
					array(
						$heading( 'Precision Meets Craftsmanship', 'fp-ahead', 'h2' ),
						$text( '<p>At Kemin Exports, quality comes from combining advanced printing technology with skilled craftsmanship. Our printing, laminating, pasting and die-cutting capabilities ensure precision and consistency throughout production.</p><p>From handle attachment to reinforcement, every finishing detail is carefully completed to deliver packaging that reflects our commitment to quality, reliability and customer satisfaction.</p>', 'fp-abody' ),
					)
				),
			)
		),
	)
);

$elements = array( $hero, $who, $quote, $awhy, $vm, $prec );

// ---------------------------------------------------------------- create / replace the page
$old = (int) get_option( 'fp_about_page_id' );
if ( $old && get_post( $old ) ) {
	wp_delete_post( $old, true );
}
$existing = get_page_by_path( 'about-us' );
if ( $existing ) {
	wp_delete_post( $existing->ID, true );
}
$doc     = Plugin::$instance->documents->create(
	'wp-page',
	array(
		'post_title'  => 'About Us',
		'post_name'   => 'about-us',
		'post_status' => 'publish',
		'post_type'   => 'page',
	)
);
$page_id = $doc->get_main_id();
update_post_meta( $page_id, '_wp_page_template', 'elementor_header_footer' );
update_post_meta( $page_id, '_woodmart_title_off', '1' );
if ( ! $doc->save( array( 'elements' => $elements, 'settings' => array() ) ) ) {
	WP_CLI::error( 'Elementor could not save the About Us page.' );
}
update_option( 'fp_about_page_id', $page_id );
Plugin::$instance->files_manager->clear_cache();

WP_CLI::success( 'About Us page #' . $page_id . ' created at ' . get_permalink( $page_id ) );
