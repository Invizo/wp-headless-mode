<?php
/**
 * Security hardening.
 *
 * @package AdvanceHeadlessMode
 */

namespace AdvanceHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hardens WordPress by disabling XML-RPC, hiding the WP version,
 * and blocking user enumeration.
 */
class Security {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		if ( self::option_enabled( 'advance_headless_mode_disable_xmlrpc' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false', 99 );
			add_filter( 'xmlrpc_methods', '__return_empty_array', 99 );
			add_action( 'init', array( __CLASS__, 'block_xmlrpc_requests' ), 0 );
		}

		if ( self::option_enabled( 'advance_headless_mode_hide_wp_version' ) ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string', 99 );
		}

		if ( self::option_enabled( 'advance_headless_mode_disable_user_enum' ) ) {
			add_action( 'init', array( __CLASS__, 'block_user_enumeration' ), 0 );
		}
	}

	/**
	 * Block direct XML-RPC requests.
	 */
	public static function block_xmlrpc_requests() {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$parsed      = wp_parse_url( $request_uri );
		$path        = trim( $parsed['path'] ?? '', '/' );

		if ( ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || 'xmlrpc.php' === $path ) {
			status_header( 403 );
			exit;
		}
	}

	/**
	 * Block user enumeration attempts via ?author=N and REST users endpoint.
	 */
	public static function block_user_enumeration() {
		// Block ?author=N queries.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Author query detection is read-only request routing.
		if ( ! is_admin() && isset( $_GET['author'] ) ) {
			wp_safe_redirect( home_url() );
			exit;
		}

		// Block oembed-based enumeration.
		add_filter( 'oembed_response_data', array( __CLASS__, 'remove_author_from_oembed' ), 99, 2 );

		// Block REST users endpoint for non-logged-in users.
		add_filter( 'rest_endpoints', array( __CLASS__, 'disable_rest_users_endpoint' ) );
		add_filter( 'rest_authentication_errors', array( __CLASS__, 'block_rest_users_endpoint' ) );
	}

	/**
	 * Remove author info from oEmbed responses.
	 *
	 * @param array  $data   The response data.
	 * @param object $post   The post object.
	 * @return array
	 */
	public static function remove_author_from_oembed( $data, $post ) {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}

	/**
	 * Disable the REST users endpoint for unauthenticated users.
	 *
	 * @param array $endpoints Registered REST endpoints.
	 * @return array
	 */
	public static function disable_rest_users_endpoint( $endpoints ) {
		if ( ! is_user_logged_in() ) {
			if ( isset( $endpoints['/wp/v2/users'] ) ) {
				unset( $endpoints['/wp/v2/users'] );
			}
			if ( isset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] ) ) {
				unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
			}
		}

		return $endpoints;
	}

	/**
	 * Block direct REST users requests for unauthenticated visitors.
	 *
	 * @param mixed $result Existing auth result.
	 * @return mixed
	 */
	public static function block_rest_users_endpoint( $result ) {
		if ( ! empty( $result ) || is_user_logged_in() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return $result;
		}

		$request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$path        = wp_parse_url( $request_uri, PHP_URL_PATH );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- REST route detection is read-only request routing.
		$rest_route = isset( $_GET['rest_route'] ) ? sanitize_text_field( wp_unslash( $_GET['rest_route'] ) ) : '';

		if (
			( is_string( $path ) && false !== strpos( $path, '/wp-json/wp/v2/users' ) )
			|| 0 === strpos( $rest_route, '/wp/v2/users' )
		) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'User enumeration is disabled.', 'advance-headless-mode' ),
				array( 'status' => 403 )
			);
		}

		return $result;
	}

	/**
	 * Read a boolean option, treating missing legacy empty values as enabled.
	 *
	 * @param string $option Option name.
	 * @return bool
	 */
	private static function option_enabled( $option ) {
		$value = get_option( $option, '1' );

		return ! in_array( $value, array( false, 0, '0' ), true );
	}
}
