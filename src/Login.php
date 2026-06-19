<?php
/**
 * Login and logout redirect handler.
 *
 * @package AdvanceHeadlessMode
 */

namespace AdvanceHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirects users after login (to admin) and logout (to headless front-end).
 *
 * When a custom admin slug is configured, this class intercepts requests
 * to that slug and serves wp-login.php behind the scenes, while blocking
 * direct access to wp-login.php.
 *
 * Also handles login page branding: custom logo, colors, and CSS.
 */
class Login {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		// Login / logout redirects.
		if ( get_option( 'advance_headless_mode_redirect_login', true ) ) {
			add_filter( 'login_redirect', array( __CLASS__, 'redirect_login' ), 99, 3 );
		}

		if ( get_option( 'advance_headless_mode_redirect_logout', true ) ) {
			add_action( 'wp_logout', array( __CLASS__, 'redirect_logout' ) );
		}

		// Login page branding (always active when configured).
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'enqueue_login_styles' ) );
		add_filter( 'login_headerurl', array( __CLASS__, 'filter_login_header_url' ) );
		add_filter( 'login_headertext', array( __CLASS__, 'filter_login_header_title' ) );

		// Custom admin slug routing.
		$custom_slug = get_option( 'advance_headless_mode_custom_admin_slug', '' );
		if ( ! empty( $custom_slug ) ) {
			add_filter( 'login_url', array( __CLASS__, 'filter_login_url' ), 99, 3 );
			add_filter( 'site_url', array( __CLASS__, 'filter_site_url' ), 99, 4 );
			add_filter( 'network_site_url', array( __CLASS__, 'filter_site_url' ), 99, 4 );
			add_action( 'init', array( __CLASS__, 'handle_custom_admin_route' ), 0 );
		}
	}

	// -------------------------------------------------------------------------
	// Custom admin slug routing
	// -------------------------------------------------------------------------

	/**
	 * Intercept requests to the custom admin slug.
	 *
	 * Serves wp-login.php for unauthenticated users. Redirects
	 * authenticated users to the real wp-admin area.
	 */
	public static function handle_custom_admin_route() {
		$custom_slug = get_option( 'advance_headless_mode_custom_admin_slug', '' );
		if ( empty( $custom_slug ) ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$parsed      = wp_parse_url( $request_uri );
		$path        = trim( $parsed['path'] ?? '', '/' );

		if ( $path !== $custom_slug && strpos( $path, $custom_slug . '/' ) !== 0 ) {
			return;
		}

		$query_args = array();
		if ( ! empty( $parsed['query'] ) ) {
			wp_parse_str( $parsed['query'], $query_args );
		}

		if ( isset( $query_args['action'] ) && 'logout' === $query_args['action'] ) {
			self::serve_login_request( $parsed );
		}

		// Logged-in users don't need the login page — send them to wp-admin.
		if ( is_user_logged_in() ) {
			$sub_path = '';
			if ( $path !== $custom_slug ) {
				$sub_path = substr( $path, strlen( $custom_slug ) + 1 );
			}

			$admin_url = admin_url( $sub_path );
			if ( ! empty( $parsed['query'] ) ) {
				$admin_url .= ( strpos( $admin_url, '?' ) === false ? '?' : '&' ) . $parsed['query'];
			}

			wp_safe_redirect( $admin_url );
			exit;
		}

		// Not logged in — serve the login form behind the custom slug.
		self::serve_login_request( $parsed );
	}

	/**
	 * Serve wp-login.php behind the configured custom slug.
	 *
	 * @param array $parsed Parsed request URI.
	 */
	private static function serve_login_request( $parsed ) {
		if ( ! empty( $parsed['query'] ) ) {
			$_SERVER['QUERY_STRING'] = $parsed['query'];
			$_SERVER['REQUEST_URI']  = '/wp-login.php?' . $parsed['query'];
		} else {
			$_SERVER['QUERY_STRING'] = '';
			$_SERVER['REQUEST_URI']  = '/wp-login.php';
		}

		// wp-login.php expects these globals. Set them so WordPress
		// treats this request as if it loaded wp-login.php natively.
		global $pagenow;
		$pagenow = 'wp-login.php';

		// Some versions of wp-login.php may not initialise these in
		// every code path. Define them here to prevent PHP warnings.
		$user_login    = '';
		$error         = '';
		$interim_login = false;

		if ( ! defined( 'ADVANCE_HEADLESS_MODE_CUSTOM_LOGIN_ROUTE' ) ) {
			define( 'ADVANCE_HEADLESS_MODE_CUSTOM_LOGIN_ROUTE', true );
		}

		require ABSPATH . 'wp-login.php';
		exit;
	}

	/**
	 * Redirect to admin after login.
	 *
	 * @param string            $redirect_to           The original redirect destination.
	 * @param string            $requested_redirect_to The requested redirect destination.
	 * @param \WP_User|\WP_Error $user                Logged-in user or error.
	 * @return string
	 */
	public static function redirect_login( $redirect_to, $requested_redirect_to, $user ) {
		if ( is_wp_error( $user ) ) {
			return $redirect_to;
		}

		if ( ! empty( $requested_redirect_to ) ) {
			return $requested_redirect_to;
		}

		return admin_url();
	}

	/**
	 * Redirect to headless front-end after logout.
	 */
	public static function redirect_logout() {
		$front_end_url = get_option( 'advance_headless_mode_front_end_url', '' );
		if ( ! empty( $front_end_url ) ) {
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
			wp_safe_redirect( $front_end_url );
			exit;
		}
	}

	/**
	 * Filter the login URL to use the custom admin slug.
	 *
	 * @param string $login_url    The login URL.
	 * @param string $redirect     Path to redirect to on login.
	 * @param bool   $force_reauth Whether to force reauthorization.
	 * @return string
	 */
	public static function filter_login_url( $login_url, $redirect, $force_reauth ) {
		$custom_slug = get_option( 'advance_headless_mode_custom_admin_slug', '' );
		if ( empty( $custom_slug ) ) {
			return $login_url;
		}

		$base = home_url( '/' . $custom_slug . '/' );

		if ( $force_reauth ) {
			$base = add_query_arg( 'force_reauth', '1', $base );
		}

		if ( ! empty( $redirect ) ) {
			$base = add_query_arg( 'redirect_to', urlencode( $redirect ), $base );
		}

		return $base;
	}

	/**
	 * Rewrite site_url('wp-login.php', ...) calls to use the custom slug.
	 *
	 * This catches internal wp-login.php references (form actions, links
	 * within the login page) that don't go through the login_url filter.
	 *
	 * @param string $url     The complete site URL including scheme and path.
	 * @param string $path    Path relative to the site URL.
	 * @param string $scheme  Scheme to use.
	 * @param int    $blog_id Blog ID.
	 * @return string
	 */
	public static function filter_site_url( $url, $path, $scheme, $blog_id ) {
		$custom_slug = get_option( 'advance_headless_mode_custom_admin_slug', '' );
		if ( empty( $custom_slug ) ) {
			return $url;
		}

		// Only rewrite when the path starts with wp-login.php.
		if ( 0 !== strpos( $path, 'wp-login.php' ) ) {
			return $url;
		}

		$parsed = wp_parse_url( $url );
		$base   = $parsed['scheme'] . '://' . $parsed['host'];
		if ( isset( $parsed['port'] ) ) {
			$base .= ':' . $parsed['port'];
		}

		// Preserve anything after wp-login.php (e.g. ?action=logout).
		$rest    = substr( $path, strlen( 'wp-login.php' ) );
		$new_url = $base . '/' . $custom_slug . '/' . $rest;

		return $new_url;
	}

	// -------------------------------------------------------------------------
	// Login page branding
	// -------------------------------------------------------------------------

	/**
	 * Enqueue custom styles on the login page.
	 */
	public static function enqueue_login_styles() {
		$logo_url          = get_option( 'advance_headless_mode_login_logo_url', '' );
		$logo_width        = absint( get_option( 'advance_headless_mode_login_logo_width', 0 ) );
		$logo_height       = absint( get_option( 'advance_headless_mode_login_logo_height', 0 ) );
		$primary_color     = get_option( 'advance_headless_mode_login_primary_color', '' );
		$bg_color          = get_option( 'advance_headless_mode_login_background_color', '' );
		$custom_css        = get_option( 'advance_headless_mode_login_custom_css', '' );
		$button_text_color = get_option( 'advance_headless_mode_login_button_text_color', '' );

		// Ignore #000000 — it is a browser default, not an intentional choice.
		if ( '#000000' === $primary_color ) {
			$primary_color = '';
		}
		if ( '#000000' === $bg_color ) {
			$bg_color = '';
		}
		if ( '#000000' === $button_text_color ) {
			$button_text_color = '';
		}

		$css = '';

		// Logo.
		if ( ! empty( $logo_url ) ) {
			$css .= '.login h1 a {';
			$css .= 'background-image: url(' . esc_url( $logo_url ) . ');';
			if ( $logo_width > 0 ) {
				$css .= 'width: ' . $logo_width . 'px;';
			}
			if ( $logo_height > 0 ) {
				$css .= 'height: ' . $logo_height . 'px;';
			}
			$css .= 'background-size: contain;';
			$css .= '}';
		}

		// Primary color — used for the login button and links.
		if ( ! empty( $primary_color ) ) {
			$css .= '.wp-core-ui .button-primary, .wp-core-ui .button-primary:hover, .wp-core-ui .button-primary:focus {';
			$css .= 'background: ' . esc_attr( $primary_color ) . ';';
			$css .= 'border-color: ' . esc_attr( self::adjust_brightness( $primary_color, -20 ) ) . ';';
			$css .= '}';
			$css .= '.login #backtoblog a, .login #nav a, .privacy-policy-link {';
			$css .= 'color: ' . esc_attr( $primary_color ) . ';';
			$css .= '}';
			$css .= '.login #backtoblog a:hover, .login #nav a:hover, .privacy-policy-link:hover {';
			$css .= 'color: ' . esc_attr( self::adjust_brightness( $primary_color, -30 ) ) . ';';
			$css .= '}';
		}

		// Button text color.
		if ( ! empty( $button_text_color ) ) {
			$css .= '.wp-core-ui .button-primary { color: ' . esc_attr( $button_text_color ) . '; }';
		}

		// Background color.
		if ( ! empty( $bg_color ) ) {
			$css .= 'body.login { background-color: ' . esc_attr( $bg_color ) . '; }';
		}

		// Background image.
		$bg_image = get_option( 'advance_headless_mode_login_background_image', '' );
		if ( ! empty( $bg_image ) ) {
			$css .= 'body.login { background-image:url(' . esc_url( $bg_image ) . ');background-size:cover;background-position:center;background-repeat:no-repeat; }';
		}

		// Output inline styles if we have any generated CSS.
		if ( ! empty( $css ) ) {
			wp_add_inline_style( 'login', $css );
		}

		// Custom CSS — output raw (admin-supplied, sanitised on save).
		if ( ! empty( $custom_css ) ) {
			wp_add_inline_style( 'login', $custom_css );
		}

		// Hide "Back to site" link when configured.
		if ( get_option( 'advance_headless_mode_login_hide_back_link', false ) ) {
			wp_add_inline_style( 'login', '#backtoblog{display:none!important}' );
		}
	}

	/**
	 * Filter the login header logo link.
	 *
	 * @return string
	 */
	public static function filter_login_header_url() {
		$front_end_url = get_option( 'advance_headless_mode_front_end_url', '' );
		if ( ! empty( $front_end_url ) ) {
			return esc_url( $front_end_url );
		}

		return home_url( '/' );
	}

	/**
	 * Filter the login header logo title attribute.
	 *
	 * @return string
	 */
	public static function filter_login_header_title() {
		return get_bloginfo( 'name', 'display' );
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Lighten or darken a hex colour.
	 *
	 * @param string $hex   Hex colour string (with or without #).
	 * @param int    $steps Positive to lighten, negative to darken.
	 * @return string Hex colour with #.
	 */
	private static function adjust_brightness( $hex, $steps ) {
		$hex = ltrim( $hex, '#' );

		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		$r = max( 0, min( 255, hexdec( substr( $hex, 0, 2 ) ) + $steps ) );
		$g = max( 0, min( 255, hexdec( substr( $hex, 2, 2 ) ) + $steps ) );
		$b = max( 0, min( 255, hexdec( substr( $hex, 4, 2 ) ) + $steps ) );

		return sprintf( '#%02x%02x%02x', $r, $g, $b );
	}
}
