<?php
/**
 * Logo upload endpoint and storage. The file input lives outside the cart form: the upload is a separate REST
 * request that returns a token; only the token and the confirmed colour count travel with add-to-cart.
 *
 * @package foodpacks-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customer logo uploads.
 */
class FP_Logo {

	const NS         = 'foodpacks/v1';
	const MAX_BYTES  = 5242880; // 5 MB.
	const MAX_PIXELS = 36000000;
	const KEEP_DAYS  = 30;
	const EXTENSIONS = array( 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg' );

	/**
	 * Hook everything.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * REST routes.
	 */
	public static function register_routes() {
		register_rest_route(
			self::NS,
			'/logo',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_upload' ),
				'permission_callback' => '__return_true', // Guests may upload; protected by file validation + rate limit below.
			)
		);
	}

	/**
	 * Directory that holds uploaded logos (created on demand, not browsable).
	 *
	 * @return string
	 */
	public static function dir() {
		$dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'fp-logos';
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
			file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			file_put_contents( $dir . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar)$\">\nRequire all denied\n</FilesMatch>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		return $dir;
	}

	/**
	 * Look up an upload by token.
	 *
	 * @param string $token Token returned by the upload.
	 * @return array|null Record with an absolute 'path', or null when unknown / expired / file missing.
	 */
	public static function get( $token ) {
		if ( ! is_string( $token ) || ! preg_match( '/^[a-f0-9]{32}$/', $token ) ) {
			return null;
		}
		$record = get_transient( 'fp_logo_' . $token );
		if ( ! is_array( $record ) || empty( $record['file'] ) ) {
			return null;
		}
		$record['path'] = trailingslashit( self::dir() ) . $record['file'];
		return is_file( $record['path'] ) ? $record : null;
	}

	/**
	 * Public URL of a stored logo (random file name; for the shop admin).
	 *
	 * @param array $record Record from self::get().
	 * @return string
	 */
	public static function url( array $record ) {
		return trailingslashit( wp_upload_dir()['baseurl'] ) . 'fp-logos/' . rawurlencode( $record['file'] );
	}

	/**
	 * POST /foodpacks/v1/logo
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_upload( WP_REST_Request $request ) {
		// Logged-in users are authenticated by WordPress' own REST nonce (X-WP-Nonce header); guests need no nonce.
		if ( self::rate_limited() ) {
			return new WP_Error( 'fp_rate', __( 'Too many uploads. Please try again later.', 'foodpacks-core' ), array( 'status' => 429 ) );
		}

		$files = $request->get_file_params();
		$file  = isset( $files['logo'] ) ? $files['logo'] : null;
		if ( ! $file || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'fp_file', __( 'The upload failed. Please choose the file again.', 'foodpacks-core' ), array( 'status' => 400 ) );
		}
		if ( $file['size'] > self::MAX_BYTES ) {
			return new WP_Error( 'fp_size', __( 'The file is larger than 5 MB.', 'foodpacks-core' ), array( 'status' => 413 ) );
		}

		$name = sanitize_file_name( wp_unslash( $file['name'] ) );
		$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, self::EXTENSIONS, true ) ) {
			return new WP_Error( 'fp_type', __( 'Please upload a PNG, JPG, GIF, WebP or SVG file.', 'foodpacks-core' ), array( 'status' => 415 ) );
		}
		$problem = 'svg' === $ext ? self::check_svg( $file['tmp_name'] ) : self::check_raster( $file['tmp_name'], $ext );
		if ( $problem ) {
			return new WP_Error( 'fp_type', $problem, array( 'status' => 415 ) );
		}

		$token = bin2hex( random_bytes( 16 ) );
		$store = self::dir() . '/' . $token . '.' . $ext;
		if ( ! move_uploaded_file( $file['tmp_name'], $store ) ) {
			return new WP_Error( 'fp_store', __( 'The file could not be saved.', 'foodpacks-core' ), array( 'status' => 500 ) );
		}

		$max    = FP_Pricing::max_colors();
		$result = FP_Logo_Detector::detect( $store, $ext, $max );
		if ( 'unreadable' === $result['reason'] ) {
			wp_delete_file( $store );
			return new WP_Error( 'fp_read', __( 'We could not read this image. Please try another file.', 'foodpacks-core' ), array( 'status' => 422 ) );
		}

		$record = array(
			'file'       => $token . '.' . $ext,
			'orig_name'  => $name,
			'size'       => (int) $file['size'],
			'detected'   => $result['count'],
			'hex'        => $result['hex'],
			'confidence' => $result['confidence'],
			'reason'     => $result['reason'],
			'process'    => $result['process'],
			'found'      => $result['found'],
			'created'    => time(),
		);
		set_transient( 'fp_logo_' . $token, $record, self::KEEP_DAYS * DAY_IN_SECONDS );

		return rest_ensure_response(
			array(
				'token'      => $token,
				'count'      => $result['count'],
				'hex'        => $result['hex'],
				'confidence' => $result['confidence'],
				'reason'     => $result['reason'],
				'process'    => $result['process'],
				'found'      => $result['found'],
				'max'        => $max,
			)
		);
	}

	/**
	 * Raster files: real image type and sane dimensions (GD decodes the whole bitmap into memory).
	 *
	 * @param string $tmp Temp path.
	 * @param string $ext Extension.
	 * @return string Error message or ''.
	 */
	private static function check_raster( $tmp, $ext ) {
		$info = @getimagesize( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$map  = array(
			IMAGETYPE_PNG  => array( 'png' ),
			IMAGETYPE_JPEG => array( 'jpg', 'jpeg' ),
			IMAGETYPE_GIF  => array( 'gif' ),
			IMAGETYPE_WEBP => array( 'webp' ),
		);
		if ( ! $info || ! isset( $map[ $info[2] ] ) || ! in_array( $ext, $map[ $info[2] ], true ) ) {
			return __( 'This file is not a valid image.', 'foodpacks-core' );
		}
		if ( $info[0] * $info[1] > self::MAX_PIXELS ) {
			return __( 'This image is too large to analyse. Please upload a smaller version.', 'foodpacks-core' );
		}
		return '';
	}

	/**
	 * SVG files: must be well-formed XML and free of anything executable or external.
	 *
	 * @param string $tmp Temp path.
	 * @return string Error message or ''.
	 */
	private static function check_svg( $tmp ) {
		$body = file_get_contents( $tmp, false, null, 0, 1048577 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $body || strlen( $body ) > 1048576 ) {
			return __( 'The SVG file is too large (maximum 1 MB).', 'foodpacks-core' );
		}
		if ( ! preg_match( '/<svg[\s>]/i', $body ) ) {
			return __( 'This file is not a valid SVG image.', 'foodpacks-core' );
		}
		$unsafe = '/<script|<foreignObject|<iframe|<embed|<object|<!ENTITY|<!DOCTYPE[^>]*\[|\son[a-z]+\s*=|javascript:|(?:xlink:)?href\s*=\s*["\']\s*(?:https?:|\/\/|data:text)/i';
		if ( preg_match( $unsafe, $body ) ) {
			return __( 'This SVG contains elements that are not allowed. Please export a plain SVG.', 'foodpacks-core' );
		}
		return '';
	}

	/**
	 * At most 30 uploads per hour per IP.
	 *
	 * @return bool
	 */
	private static function rate_limited() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'fp_logo_rate_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 30 ) {
			return true;
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return false;
	}
}
