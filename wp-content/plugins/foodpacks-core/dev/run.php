<?php
/**
 * DEV ONLY: runs a dev/build-*.php script without WP-CLI.
 * Usage: php -d memory_limit=1024M wp-content/plugins/foodpacks-core/dev/run.php build-about.php
 */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}
$_SERVER['HTTP_HOST'] = 'localhost';
require dirname( __DIR__, 4 ) . '/wp-load.php';
// Defined after WordPress booted so WooCommerce / Elementor do not mistake this for a WP-CLI run.
define( 'WP_CLI', true );
if ( ! class_exists( 'WP_CLI' ) ) {
	class WP_CLI {
		public static function error( $m ) {
			fwrite( STDERR, 'Error: ' . $m . "\n" );
			exit( 1 );
		}
		public static function success( $m ) {
			echo 'Success: ' . $m . "\n";
		}
	}
}
$script = __DIR__ . '/' . basename( $argv[1] ?? '' );
if ( ! is_file( $script ) ) {
	fwrite( STDERR, "Script not found\n" );
	exit( 1 );
}
require $script;
