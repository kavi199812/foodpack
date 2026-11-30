<?php
/**
 * DEV ONLY: (re)builds the Subsidiaries page (/subsidiaries/) as an Elementor page.
 * Run: php -d memory_limit=1024M wp-content/plugins/foodpacks-core/dev/run.php build-subsidiaries.php
 *
 * Text and sizes come from the client's demo page (https://keminexports.mydemoview.com/content/6-subsidiaries, the three
 * rows are lorem ipsum there too). Images: dev/assets/about/subs-hero-bg.jpg, subs-1.jpg, subs-2.jpg, subs-3.jpg replace
 * the generated placeholders. Look: assets/css/about.css (shared with the About page). Idempotent.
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

$button = static function ( $label, $url ) use ( $widget ) {
	return $widget(
		'button',
		array(
			'text'          => $label,
			'link'          => array(
				'url'               => $url,
				'is_external'       => 'on',
				'nofollow'          => '',
				'custom_attributes' => '',
			),
			'selected_icon' => array(
				'value'   => 'fas fa-external-link-alt',
				'library' => 'fa-solid',
			),
			'icon_align'    => 'right',
			'_css_classes'  => 'fp-sbtn',
		)
	);
};

// ---------------------------------------------------------------- hero
$hero_bg = $asset( 'subs_hero', 'subs-hero-bg.jpg', 1600, 700, 'Subsidiaries hero background', $fill_block( array( 48, 92, 64 ), '' ) );
$hero    = $section(
	'fp-sec--ahero fp-sec--shero',
	array(
		$inner(
			'fp-ahero__inner',
			array(
				$heading( 'Subsidiaries', 'fp-ahero__title', 'h1' ),
				$heading( 'Our subsidiaries play a vital role in strengthening our market presence, expanding our capabilities, and delivering specialized services across industries. Each subsidiary operates with operational independence while aligning with our group’s vision, values, and long-term strategy.', 'fp-ahero__sub fp-shero__text' ),
			),
			'column'
		),
	),
	$bg_image( $hero_bg )
);

// ---------------------------------------------------------------- the three rows
$lorem_title = 'Duis autem vel eum iriure<br>dolor in hendrerit in<br>vulputate';
$lorem_text  = '<p>Consetetur sadipscing elitr,&nbsp; sed diam nonumy eirmod tempor invidunt ut labore et dolore magna aliquyam erat, sed diam voluptua. At vero eos et accusam et justo duo dolores et ea rebum. Stet clita kasd gubergren, no sea akimata sanctus est Lorem ipsum dolor sit amet.</p>';
$photos      = array(
	$asset( 'subs_1', 'subs-1.jpg', 1352, 962, 'Subsidiary 1', $fill_block( array( 150, 120, 80 ), 'Photo: subsidiary 1' ) ),
	$asset( 'subs_2', 'subs-2.jpg', 1352, 962, 'Subsidiary 2', $fill_block( array( 70, 80, 90 ), 'Photo: subsidiary 2' ) ),
	$asset( 'subs_3', 'subs-3.jpg', 1352, 962, 'Subsidiary 3', $fill_block( array( 100, 130, 90 ), 'Photo: subsidiary 3' ) ),
);
$row = static function ( $i, $photo_first ) use ( $inner, $col, $heading, $text, $button, $img, $photos, $lorem_title, $lorem_text ) {
	$copy  = $col(
		'fp-srow__copy',
		array(
			$heading( $lorem_title, 'fp-ahead fp-srow__title', 'h2' ),
			$text( $lorem_text, 'fp-abody' ),
			$button( 'Visit Website', '#' ),
		)
	);
	$photo = $img( $photos[ $i ], 'fp-srow__photo' );
	return $inner( 'fp-srow fp-srow--' . ( $i + 1 ), $photo_first ? array( $photo, $copy ) : array( $copy, $photo ) );
};
$rows = $section(
	'fp-sec--srows',
	array(
		$row( 0, false ),
		$row( 1, true ),
		$row( 2, false ),
	)
);

$elements = array( $hero, $rows );

// ---------------------------------------------------------------- create / replace the page
$old = (int) get_option( 'fp_subs_page_id' );
if ( $old && get_post( $old ) ) {
	wp_delete_post( $old, true );
}
$existing = get_page_by_path( 'subsidiaries' );
if ( $existing ) {
	wp_delete_post( $existing->ID, true );
}
$doc     = Plugin::$instance->documents->create(
	'wp-page',
	array(
		'post_title'  => 'Subsidiaries',
		'post_name'   => 'subsidiaries',
		'post_status' => 'publish',
		'post_type'   => 'page',
	)
);
$page_id = $doc->get_main_id();
update_post_meta( $page_id, '_wp_page_template', 'elementor_header_footer' );
update_post_meta( $page_id, '_woodmart_title_off', '1' );
if ( ! $doc->save( array( 'elements' => $elements, 'settings' => array() ) ) ) {
	WP_CLI::error( 'Elementor could not save the Subsidiaries page.' );
}
update_option( 'fp_subs_page_id', $page_id );
Plugin::$instance->files_manager->clear_cache();

WP_CLI::success( 'Subsidiaries page #' . $page_id . ' created at ' . get_permalink( $page_id ) );
