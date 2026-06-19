<?php
/**
 * CORS header handler.
 *
 * @package AdvanceHeadlessMode
 */

namespace AdvanceHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds CORS headers to REST API and GraphQL responses.
 */
class CORS {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		$enabled = get_option( 'advance_headless_mode_enable_cors', '1' );
		if ( in_array( $enabled, array( false, 0, '0' ), true ) ) {
			return;
		}

		add_action( 'rest_api_init', array( __CLASS__, 'add_cors_headers' ), 15 );
		add_action( 'init', array( __CLASS__, 'maybe_add_graphql_cors' ), 15 );
	}

	/**
	 * Add CORS headers for REST API requests.
	 */
	public static function add_cors_headers() {
		remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );

		$origin = self::get_origin();
		if ( ! $origin ) {
			return;
		}

		add_filter(
			'rest_pre_serve_request',
			function ( $served ) use ( $origin ) {
				self::send_headers( $origin );
				return $served;
			},
			15
		);
	}

	/**
	 * Add CORS headers for WPGraphQL requests.
	 */
	public static function maybe_add_graphql_cors() {
		if ( ! defined( 'GRAPHQL_HTTP_REQUEST' ) || ! GRAPHQL_HTTP_REQUEST ) {
			return;
		}

		$origin = self::get_origin();
		if ( ! $origin ) {
			return;
		}

		self::send_headers( $origin );
	}

	/**
	 * Send CORS headers.
	 *
	 * @param string $origin The allowed origin.
	 */
	private static function send_headers( $origin ) {
		if ( ! self::is_valid_header_value( $origin ) ) {
			return;
		}

		header( 'Access-Control-Allow-Origin: ' . $origin );
		header( 'Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS' );
		header( 'Access-Control-Allow-Credentials: true' );
		header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce' );
		header( 'Access-Control-Expose-Headers: X-WP-Total, X-WP-TotalPages, Link' );

		// Handle preflight requests.
		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'OPTIONS' === $_SERVER['REQUEST_METHOD'] ) {
			header( 'Access-Control-Max-Age: 86400' );
			status_header( 204 );
			exit;
		}
	}

	/**
	 * Check a value is safe for use in an HTTP header.
	 *
	 * @param string $value The header value to validate.
	 * @return bool
	 */
	private static function is_valid_header_value( $value ) {
		// CRLF injection guard.
		if ( false !== strpbrk( $value, "\r\n" ) ) {
			return false;
		}

		return ! empty( $value );
	}

	/**
	 * Determine the allowed origin.
	 *
	 * @return string Empty string if no valid origin configured.
	 */
	private static function get_origin() {
		$front_end_url = get_option( 'advance_headless_mode_front_end_url', '' );
		$custom_origins = get_option( 'advance_headless_mode_allowed_origins', '' );

		$request_origin = '';
		if ( isset( $_SERVER['HTTP_ORIGIN'] ) ) {
			$raw = esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) );
			if ( self::is_valid_header_value( $raw ) ) {
				$request_origin = $raw;
			}
		}

		if ( ! empty( $custom_origins ) ) {
			$origins = array_filter( array_map( 'trim', explode( "\n", $custom_origins ) ) );
			$origins = array_map( 'untrailingslashit', $origins );

			if ( in_array( $request_origin, $origins, true ) ) {
				return $request_origin;
			}

			return '';
		}

		// Fall back to the configured front-end URL.
		if ( ! empty( $front_end_url ) && $request_origin === untrailingslashit( $front_end_url ) ) {
			return $request_origin;
		}

		// No matching origin configured — deny.
		return '';
	}
}
