<?php
/**
 * Front-end redirect handler.
 *
 * @package InvizoHeadlessMode
 */

namespace InvizoHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirects non-admin, non-API front-end traffic to the headless front-end URL.
 *
 * When a custom admin slug is configured, direct access to wp-admin and
 * wp-login.php is blocked with a JSON error response for unauthenticated
 * users — only the custom slug serves the login page.
 */
class Redirect {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'block_direct_admin_access' ), 0 );
		add_action( 'admin_init', array( __CLASS__, 'block_direct_admin_access' ), 0 );
		add_action( 'login_init', array( __CLASS__, 'block_direct_login_access' ), 0 );
		add_action( 'parse_request', array( __CLASS__, 'handle_redirect' ), 99 );
	}

	/**
	 * Block unauthenticated direct wp-admin access when a custom admin slug exists.
	 */
	public static function block_direct_admin_access() {
		if ( is_user_logged_in() || wp_doing_ajax() ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$parsed      = wp_parse_url( $request_uri );
		$path        = trim( $parsed['path'] ?? '', '/' );

		if ( 'wp-admin' !== $path && 0 !== strpos( $path, 'wp-admin/' ) ) {
			return;
		}

		$custom_slug = get_option( 'invizo_headless_mode_custom_admin_slug', '' );
		if ( empty( $custom_slug ) ) {
			return;
		}

		self::send_json_error(
			400,
			'bad_request',
			__( 'Direct wp-admin access is disabled.', 'invizo-headless-mode' )
		);
		exit;
	}

	/**
	 * Block unauthenticated direct wp-login.php access when a custom admin slug exists.
	 */
	public static function block_direct_login_access() {
		if ( is_user_logged_in() || defined( 'INVIZO_HEADLESS_MODE_CUSTOM_LOGIN_ROUTE' ) ) {
			return;
		}

		$custom_slug = get_option( 'invizo_headless_mode_custom_admin_slug', '' );
		if ( empty( $custom_slug ) ) {
			return;
		}

		self::send_json_error(
			400,
			'bad_request',
			__( 'Direct wp-login.php access is disabled.', 'invizo-headless-mode' )
		);
		exit;
	}

	/**
	 * Check the request and redirect if needed.
	 */
	public static function handle_redirect() {
		$front_end_url = get_option( 'invizo_headless_mode_front_end_url', '' );

		if ( empty( $front_end_url ) ) {
			error_log( '[Invizo Headless] handle_redirect called but front_end_url is empty — bailing.' );
			return;
		}

		// Logged-in users with edit_posts can always see the front-end.
		// The "Disable Front-End" option acts as a master switch.
		$disable_option  = get_option( 'invizo_headless_mode_disable_front_end', true );
		$option_enabled  = ! in_array( $disable_option, array( false, 0, '0' ), true );
		$disable_front_end = apply_filters( 'invizo_headless_mode_disable_front_end', $option_enabled && ! current_user_can( 'edit_posts' ) );

		if ( false === $disable_front_end ) {
			error_log( '[Invizo Headless] Front-end not disabled (option=' . var_export( $disable_option, true ) . ', can_edit_posts=' . var_export( current_user_can( 'edit_posts' ), true ) . ') — bailing.' );
			return;
		}

		global $wp;

		// Always let these request types through.
		if (
			defined( 'DOING_CRON' )
			|| defined( 'REST_REQUEST' )
			|| defined( 'GRAPHQL_HTTP_REQUEST' )
			|| defined( 'WP_CLI' )
			|| wp_doing_ajax()
			|| self::is_static_file_request()
			|| self::is_disabled_feed_request()
		) {
			error_log( '[Invizo Headless] Request matched exception (cron/rest/graphql/cli/ajax/static/feed) — bailing.' );
			return;
		}

		$custom_slug = get_option( 'invizo_headless_mode_custom_admin_slug', '' );

		// Custom slug — the only valid gateway to the login page.
		if ( ! empty( $custom_slug ) && ( $custom_slug === $wp->request || 0 === strpos( $wp->request, $custom_slug . '/' ) ) ) {
			error_log( '[Invizo Headless] Request matched custom slug "' . $custom_slug . '" — bailing.' );
			return;
		}

		// Block direct wp-admin / wp-login.php when a custom slug is active.
		if ( ! empty( $custom_slug ) && ( is_admin() || strpos( $wp->request, 'wp-login' ) === 0 ) ) {
			self::send_json_error( 401, 'rest_forbidden', __( 'Direct admin access is disabled. Please use the designated login URL.', 'invizo-headless-mode' ) );
			exit;
		}

		// No custom slug — let standard admin routes through normally.
		if ( empty( $custom_slug ) && ( is_admin() || strpos( $wp->request, 'wp-login' ) === 0 ) ) {
			error_log( '[Invizo Headless] Request is admin/wp-login without custom slug — bailing.' );
			return;
		}

		// Everything else → redirect to the headless front-end.
		$new_url = trailingslashit( $front_end_url ) . $wp->request;

		if ( ! empty( $_SERVER['QUERY_STRING'] ) ) {
			$new_url .= '?' . sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) );
		}

		/**
		 * Filter whether the redirect should happen.
		 *
		 * @param bool   $will_redirect Whether the redirect should proceed.
		 * @param string $new_url       The target URL.
		 */
		if ( apply_filters( 'invizo_headless_mode_will_redirect', true, $new_url ) ) {
			self::allow_front_end_redirect_host( $front_end_url );

			/**
			 * Filter the redirect status code.
			 *
			 * Defaults to 302 (temporary) to avoid browser caching.
			 * Use 301 only when the redirect target is permanently fixed.
			 *
			 * @param int $status_code HTTP status code for the redirect.
			 */
			$status_code = apply_filters( 'invizo_headless_mode_redirect_status_code', 302 );

			error_log( '[Invizo Headless] Redirecting to ' . $new_url . ' with status ' . $status_code );
			wp_safe_redirect( $new_url, $status_code );
			exit;
		}

		error_log( '[Invizo Headless] invizo_headless_mode_will_redirect filter returned false — not redirecting.' );
	}

	/**
	 * Send a JSON error response — similar to a Node / REST API error.
	 *
	 * @param int    $status  HTTP status code.
	 * @param string $code    Machine-readable error code.
	 * @param string $message Human-readable error message.
	 */
	private static function send_json_error( $status, $code, $message ) {
		status_header( $status );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		echo wp_json_encode(
			array(
				'error' => array(
					'code'    => $code,
					'message' => $message,
					'status'  => $status,
				),
			)
		);
	}

	/**
	 * Check if this is a request for a static file (CSS, JS, images, etc.).
	 *
	 * @return bool
	 */
	private static function is_static_file_request() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

		$extensions = array( '.css', '.js', '.png', '.jpg', '.jpeg', '.gif', '.svg', '.ico', '.woff', '.woff2', '.ttf', '.eot', '.webp', '.avif', '.xml', '.txt', '.map' );

		foreach ( $extensions as $ext ) {
			if ( substr( $uri, -strlen( $ext ) ) === $ext ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if this is a disabled feed request so the feed blocker can handle it.
	 *
	 * @return bool
	 */
	private static function is_disabled_feed_request() {
		if ( in_array( get_option( 'invizo_headless_mode_disable_feeds', '1' ), array( false, 0, '0' ), true ) ) {
			return false;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$parsed      = wp_parse_url( $request_uri );
		$path        = trim( $parsed['path'] ?? '', '/' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Feed query detection is read-only request routing.
		if ( isset( $_GET['feed'] ) ) {
			return true;
		}

		if ( preg_match( '#(^|/)feed/?$#', $path ) ) {
			return true;
		}

		return (bool) preg_match( '#(^|/)(rdf|rss|rss2|atom)/?$#', $path );
	}

	/**
	 * Allow the configured front-end host for safe redirects.
	 *
	 * @param string $front_end_url Configured front-end URL.
	 */
	private static function allow_front_end_redirect_host( $front_end_url ) {
		add_filter(
			'allowed_redirect_hosts',
			function ( $hosts ) use ( $front_end_url ) {
				$host = wp_parse_url( $front_end_url, PHP_URL_HOST );
				if ( ! empty( $host ) ) {
					$hosts[] = $host;
				}

				return array_unique( $hosts );
			}
		);
	}
}