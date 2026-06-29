<?php
/**
 * Webhook-based content revalidation handler.
 *
 * @package InvizoHeadlessMode
 */

namespace InvizoHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides a REST API endpoint for headless front-ends to trigger
 * content revalidation. Includes cooldown rate-limiting, activity
 * logging, debug mode, and an admin test-connection tool.
 */
class Revalidation {

	const REST_NAMESPACE  = 'invizo-headless/v1';
	const REST_ROUTE      = 'revalidate';
	const MAX_LOG_ENTRIES = 50;

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_route' ) );
		add_action( 'wp_ajax_invizo_headless_mode_test_revalidation', array( __CLASS__, 'test_connection_handler' ) );
		add_action( 'wp_ajax_invizo_headless_mode_clear_revalidation_log', array( __CLASS__, 'clear_log_handler' ) );
	}

	// -------------------------------------------------------------------------
	// REST API
	// -------------------------------------------------------------------------

	/**
	 * Register the revalidation REST endpoint.
	 */
	public static function register_rest_route() {
		register_rest_route(
			self::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_revalidation_request' ),
				'permission_callback' => array( __CLASS__, 'check_webhook_secret' ),
				'args'                => array(
					'url'     => array(
						'required'          => true,
						'sanitize_callback' => 'esc_url_raw',
						'validate_callback' => function ( $value ) {
							return ! empty( $value ) && false !== wp_http_validate_url( $value );
						},
					),
					'type'    => array(
						'required'          => false,
						'sanitize_callback' => 'sanitize_key',
						'default'           => 'page',
					),
					'post_id' => array(
						'required'          => false,
						'sanitize_callback' => 'absint',
						'default'           => 0,
					),
				),
			)
		);
	}

	/**
	 * Validate the webhook secret from the request header.
	 *
	 * @param \WP_REST_Request $request The incoming request.
	 * @return true|\WP_Error
	 */
	public static function check_webhook_secret( $request ) {
		$stored  = get_option( 'invizo_headless_mode_webhook_secret', '' );
		$incoming = $request->get_header( 'x-webhook-secret' );

		if ( empty( $stored ) || empty( $incoming ) || ! hash_equals( $stored, $incoming ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'Invalid webhook secret.', 'invizo-headless-mode' ),
				array( 'status' => 401 )
			);
		}

		return true;
	}

	/**
	 * Handle an incoming revalidation request.
	 *
	 * @param \WP_REST_Request $request The incoming request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function handle_revalidation_request( $request ) {
		$url     = $request->get_param( 'url' );
		$type    = $request->get_param( 'type' );
		$post_id = $request->get_param( 'post_id' );

		if ( self::is_cooldown_active() ) {
			self::log_activity(
				array(
					'url'     => $url,
					'type'    => $type,
					'status'  => 'skipped',
					'message' => __( 'Cooldown active — request skipped.', 'invizo-headless-mode' ),
				)
			);

			return new \WP_Error(
				'cooldown_active',
				__( 'Please wait before revalidating again.', 'invizo-headless-mode' ),
				array( 'status' => 429 )
			);
		}

		update_option( 'invizo_headless_mode_revalidation_last_request', time() );

		self::debug_log( sprintf( 'Revalidation triggered for %s (type: %s, post_id: %d)', $url, $type, $post_id ) );

		self::log_activity(
			array(
				'url'     => $url,
				'type'    => $type,
				'status'  => 'success',
				'message' => sprintf(
					/* translators: %s: revalidated URL */
					__( 'Revalidation triggered for %s.', 'invizo-headless-mode' ),
					$url
				),
			)
		);

		return new \WP_REST_Response(
			array(
				'success' => true,
				'message' => sprintf(
					/* translators: %s: revalidated URL */
					__( 'Revalidation triggered for %s.', 'invizo-headless-mode' ),
					$url
				),
			),
			200
		);
	}

	// -------------------------------------------------------------------------
	// Cooldown
	// -------------------------------------------------------------------------

	/**
	 * Check whether the cooldown period is active.
	 *
	 * @return bool
	 */
	private static function is_cooldown_active() {
		$cooldown = (int) get_option( 'invizo_headless_mode_revalidation_cooldown', 2 );
		$last_req = (int) get_option( 'invizo_headless_mode_revalidation_last_request', 0 );

		if ( $cooldown > 0 && $last_req > 0 && ( time() - $last_req ) < $cooldown ) {
			return true;
		}

		return false;
	}

	// -------------------------------------------------------------------------
	// Activity log
	// -------------------------------------------------------------------------

	/**
	 * Record a revalidation activity entry.
	 *
	 * @param array $data Activity data (url, type, status, message).
	 */
	private static function log_activity( $data ) {
		$entry = array_merge(
			array(
				'time'      => current_time( 'mysql' ),
				'timestamp' => time(),
				'url'       => '',
				'type'      => '',
				'status'    => '',
				'message'   => '',
			),
			$data
		);

		$log   = get_option( 'invizo_headless_mode_revalidation_activity_log', array() );
		array_unshift( $log, $entry );
		$log = array_slice( $log, 0, self::MAX_LOG_ENTRIES );

		update_option( 'invizo_headless_mode_revalidation_activity_log', $log );
	}

	/**
	 * Get the full activity log.
	 *
	 * @return array
	 */
	public static function get_activity_log() {
		return get_option( 'invizo_headless_mode_revalidation_activity_log', array() );
	}

	// -------------------------------------------------------------------------
	// Admin AJAX handlers
	// -------------------------------------------------------------------------

	/**
	 * Handle the "Test Connection" AJAX request.
	 */
	public static function test_connection_handler() {
		check_ajax_referer( 'invizo_headless_mode_test_revalidation', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'invizo-headless-mode' ) ) );
		}

		$secret = get_option( 'invizo_headless_mode_webhook_secret', '' );
		$url    = get_option( 'invizo_headless_mode_front_end_url', '' );

		$response = wp_remote_post(
			rest_url( 'invizo-headless/v1/revalidate' ),
			array(
				'headers' => array(
					'X-Webhook-Secret' => $secret,
					'Content-Type'     => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'url'  => ! empty( $url ) ? trailingslashit( $url ) : home_url( '/' ),
						'type' => 'test',
					)
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		wp_send_json(
			array(
				'status' => ( $code >= 200 && $code < 300 && ! empty( $body['success'] ) ) ? 'success' : 'error',
				'code'   => $code,
				'data'   => $body,
			)
		);
	}

	/**
	 * Handle the "Clear Log" AJAX request.
	 */
	public static function clear_log_handler() {
		check_ajax_referer( 'invizo_headless_mode_clear_revalidation_log', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'invizo-headless-mode' ) ) );
		}

		delete_option( 'invizo_headless_mode_revalidation_activity_log' );

		wp_send_json_success( array( 'message' => __( 'Activity log cleared.', 'invizo-headless-mode' ) ) );
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Log a debug message when debug mode is enabled.
	 *
	 * @param string $message The debug message.
	 */
	private static function debug_log( $message ) {
		$debug = get_option( 'invizo_headless_mode_revalidation_debug_mode', false );

		if ( $debug ) {
			error_log( '[Invizo Headless] Revalidation: ' . $message );
		}
	}
}
