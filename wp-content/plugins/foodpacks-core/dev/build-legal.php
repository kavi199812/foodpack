<?php
/**
 * DEV ONLY: (re)builds the four content pages: Return & exchange policy, Privacy Policy, Terms and conditions of use, FAQ.
 * Run: php -d memory_limit=1024M wp-content/plugins/foodpacks-core/dev/run.php build-legal.php
 *
 * Text is copied verbatim from the client's demo pages (dev/assets/legal/content.json), sizes from their page CSS
 * (keminexports.mydemoview.com/content/3, 7, 8, 9). The Return page photo: dev/assets/about/return-policy.jpg (placeholder
 * until present). Look: assets/css/legal.css. Footer links already point at these slugs. Idempotent.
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

$content = json_decode( file_get_contents( FP_CORE_DIR . 'dev/assets/legal/content.json' ), true );
if ( ! is_array( $content ) ) {
	WP_CLI::error( 'content.json is missing or invalid.' );
}

/**
 * Title block of every page: small "Home  >  page" line + the page title.
 */
$head = static function ( $crumb, $title ) use ( $section, $inner, $heading ) {
	return $section(
		'fp-sec--lhead',
		array(
			$inner(
				'fp-lhead__inner',
				array(
					$heading( 'Home &nbsp; &nbsp; &nbsp; ' . $crumb, 'fp-lhead__crumb' ),
					$heading( $title, 'fp-lhead__title', 'h1' ),
				),
				'column'
			),
		)
	);
};
/**
 * Heading / text widgets from content items (headings may get an anchor id).
 */
$anchors = array(
	'Cookies'               => 'cookies',
	'License'               => 'license',
	'Reservation of Rights' => 'reservation',
	'Disclaimer'            => 'disclaimer',
);
$render  = static function ( array $items ) use ( $widget, $anchors ) {
	$out = array();
	foreach ( $items as $it ) {
		if ( 'rte' === $it['t'] ) {
			$out[] = $widget(
				'text-editor',
				array(
					'editor'       => $it['h'],
					'_css_classes' => 'fp-lbody',
				)
			);
		} elseif ( 'h2' === $it['t'] || 'h3' === $it['t'] ) {
			$s = array(
				'title'        => $it['h'],
				'header_size'  => $it['t'],
				'_css_classes' => 'h3' === $it['t'] ? 'fp-lh3' : 'fp-lh2',
			);
			if ( isset( $anchors[ $it['h'] ] ) ) {
				$s['_element_id'] = $anchors[ $it['h'] ];
			}
			$out[] = $widget( 'heading', $s );
		}
	}
	return $out;
};
/** Items after the two title headings. */
$body = static function ( $key ) use ( $content ) {
	return array_slice( $content[ $key ], 2 );
};

// ---------------------------------------------------------------- Return & exchange policy
$ret_photo = $asset( 'legal_return', 'return-policy.jpg', 766, 1326, 'Return policy photo', $fill_block( array( 70, 70, 80 ), 'Photo: return policy' ) );
$ret_items = array_values(
	array_filter(
		$body( 'return' ),
		static function ( $i ) {
			return 'img' !== $i['t'];
		}
	)
);
$return    = array(
	$head( 'Return & exchange policy', 'Return & exchange policy' ),
	$section(
		'fp-sec--lbody',
		array(
			$inner(
				'fp-lrow',
				array(
					$img( $ret_photo, 'fp-lphoto' ),
					$col( 'fp-lcol', $render( $ret_items ) ),
				)
			),
		)
	),
);

// ---------------------------------------------------------------- Privacy Policy
$privacy = array(
	$head( 'Privacy Policy', 'Privacy Policy' ),
	$section(
		'fp-sec--lbody',
		array( $col( 'fp-lcol fp-lcol--wide', $render( $body( 'privacy' ) ) ) )
	),
);

// ---------------------------------------------------------------- Terms and conditions
$terms_items = $body( 'terms' );
$toc         = array_shift( $terms_items ); // "Browse" heading
$toc_links   = array_shift( $terms_items ); // the four anchor links
$terms       = array(
	$head( 'Terms & conditions', 'Terms & conditions' ),
	$section(
		'fp-sec--lbody',
		array(
			$inner(
				'fp-lrow fp-lrow--terms',
				array(
					$col(
						'fp-ltoc',
						array(
							$col(
								'fp-ltoc__card',
								array(
									$heading( 'Browse', 'fp-ltoc__title' ),
									$widget(
										'text-editor',
										array(
											'editor'       => $toc_links['h'],
											'_css_classes' => 'fp-ltoc__links',
										)
									),
								)
							),
						)
					),
					$col( 'fp-lcol', $render( $terms_items ) ),
				)
			),
		)
	),
);

// ---------------------------------------------------------------- FAQ
$faq_tabs = array();
foreach ( $content['faq'] as $it ) {
	if ( 'acc' === $it['t'] ) {
		$faq_tabs[] = array(
			'_id'         => substr( md5( $it['q'] ), 0, 7 ),
			'tab_title'   => $it['q'],
			'tab_content' => $it['a'],
		);
	}
}
$faq = array(
	$head( 'Frequently Asked Questions', 'Frequently Asked Questions' ),
	$section(
		'fp-sec--lbody fp-sec--lfaq',
		array(
			$col(
				'fp-lfaq',
				array(
					$widget(
						'accordion',
						array(
							'tabs'                 => $faq_tabs,
							'selected_icon'        => array(
								'value'   => 'fas fa-chevron-down',
								'library' => 'fa-solid',
							),
							'selected_active_icon' => array(
								'value'   => 'fas fa-chevron-up',
								'library' => 'fa-solid',
							),
							'icon_align'           => 'right',
							'_css_classes'         => 'fp-faq',
						)
					),
				)
			),
		)
	),
);

// ---------------------------------------------------------------- create / replace the pages
$pages = array(
	'return'  => array( 'Return & exchange policy', 'return-exchange-policy', $return ),
	'privacy' => array( 'Privacy Policy', 'privacy-policy', $privacy ),
	'terms'   => array( 'Terms and conditions of use', 'terms-and-conditions-of-use', $terms ),
	'faq'     => array( 'FAQ', 'faq', $faq ),
);
$ids   = array();
foreach ( $pages as $key => $p ) {
	$old = get_page_by_path( $p[1] );
	if ( $old ) {
		wp_delete_post( $old->ID, true );
	}
	$doc = Plugin::$instance->documents->create(
		'wp-page',
		array(
			'post_title'  => $p[0],
			'post_name'   => $p[1],
			'post_status' => 'publish',
			'post_type'   => 'page',
		)
	);
	$id  = $doc->get_main_id();
	update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
	update_post_meta( $id, '_woodmart_title_off', '1' );
	if ( ! $doc->save( array( 'elements' => $p[2], 'settings' => array() ) ) ) {
		WP_CLI::error( 'Elementor could not save ' . $p[0] );
	}
	$ids[ $key ] = $id;
	WP_CLI::success( $p[0] . ' #' . $id . ' -> ' . get_permalink( $id ) );
}
update_option( 'fp_legal_page_ids', array_values( $ids ) );
Plugin::$instance->files_manager->clear_cache();
