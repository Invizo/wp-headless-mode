<?php
/**
 * Draft preview handler.
 *
 * @package AdvanceHeadlessMode
 */

namespace AdvanceHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Generates secure preview links for draft posts.
 */
class Preview {

	/**
	 * Query var used for preview tokens.
	 *
	 * @var string
	 */
	const PREVIEW_QUERY_VAR = 'ahm_preview';

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		$enabled = get_option( 'advance_headless_mode_enable_preview', true );
		if ( ! $enabled ) {
			return;
		}

		add_filter( 'query_vars', array( __CLASS__, 'add_query_var' ) );
		add_action( 'init', array( __CLASS__, 'maybe_handle_preview' ), 0 );

		// Modify the preview link in the editor.
		add_filter( 'preview_post_link', array( __CLASS__, 'filter_preview_link' ), 10, 2 );
		add_filter( 'post_preview_url', array( __CLASS__, 'filter_post_preview_url' ), 10, 2 );

		// Add a preview button to the edit screen.
		add_action( 'post_submitbox_misc_actions', array( __CLASS__, 'render_preview_button' ) );
	}

	/**
	 * Register the preview query var.
	 *
	 * @param array $vars Existing query vars.
	 * @return array
	 */
	public static function add_query_var( $vars ) {
		$vars[] = self::PREVIEW_QUERY_VAR;
		return $vars;
	}

	/**
	 * Handle an incoming preview request.
	 */
	public static function maybe_handle_preview() {
		$token = get_query_var( self::PREVIEW_QUERY_VAR );
		if ( empty( $token ) ) {
			return;
		}

		$payload = self::verify_token( $token );
		if ( ! $payload ) {
			wp_die(
				esc_html__( 'Invalid or expired preview token.', 'advance-headless-mode' ),
				'',
				array( 'response' => 403 )
			);
		}

		$post_id = absint( $payload['post_id'] );

		// If the user is logged in and can edit, redirect to WP preview.
		if ( current_user_can( 'edit_post', $post_id ) ) {
			$wp_preview_url = get_preview_post_link( $post_id );
			if ( $wp_preview_url ) {
				wp_safe_redirect( $wp_preview_url );
				exit;
			}
		}

		// Redirect to the headless front-end with the post ID and token.
		$front_end_url = get_option( 'advance_headless_mode_front_end_url', '' );
		if ( empty( $front_end_url ) ) {
			wp_die(
				esc_html__( 'No front-end URL configured.', 'advance-headless-mode' ),
				'',
				array( 'response' => 500 )
			);
		}

		$preview_url = add_query_arg(
			array(
				'preview_id'    => $post_id,
				'preview_token' => $token,
				'preview_nonce' => wp_create_nonce( 'wp_rest' ),
			),
			untrailingslashit( $front_end_url ) . '/api/preview'
		);

		self::allow_front_end_redirect_host( $front_end_url );
		wp_safe_redirect( $preview_url );
		exit;
	}

	/**
	 * Filter the preview link shown in the post editor.
	 *
	 * @param string  $link    The original preview link.
	 * @param WP_Post $post    The post object.
	 * @return string
	 */
	public static function filter_preview_link( $link, $post ) {
		$front_end_url = get_option( 'advance_headless_mode_front_end_url', '' );
		if ( empty( $front_end_url ) ) {
			return $link;
		}

		$token  = self::generate_token( $post->ID );
		$preview_url = add_query_arg(
			self::PREVIEW_QUERY_VAR,
			urlencode( $token ),
			home_url( '/' )
		);

		return $preview_url;
	}

	/**
	 * Filter the preview URL shown in block editor panels (e.g., Revisions).
	 *
	 * @param string  $url  The original preview URL.
	 * @param WP_Post $post The post object.
	 * @return string
	 */
	public static function filter_post_preview_url( $url, $post ) {
		return self::filter_preview_link( $url, $post );
	}

	/**
	 * Render the "Preview on Front-End" button in the publish metabox.
	 */
	public static function render_preview_button() {
		global $post;
		if ( ! $post || ! in_array( $post->post_status, array( 'draft', 'pending', 'auto-draft' ), true ) ) {
			return;
		}

		$front_end_url = get_option( 'advance_headless_mode_front_end_url', '' );
		if ( empty( $front_end_url ) ) {
			return;
		}

		$token       = self::generate_token( $post->ID );
		$preview_url = add_query_arg(
			self::PREVIEW_QUERY_VAR,
			urlencode( $token ),
			home_url( '/' )
		);
		?>
		<div class="misc-pub-section">
			<a href="<?php echo esc_url( $preview_url ); ?>" target="_blank" class="button">
				<?php esc_html_e( 'Preview on Front-End', 'advance-headless-mode' ); ?>
			</a>
		</div>
		<?php
	}

	/**
	 * Generate a signed preview token.
	 *
	 * @param int $post_id The post ID.
	 * @return string
	 */
	private static function generate_token( $post_id ) {
		$secret  = self::get_preview_secret();
		$expires = time() + DAY_IN_SECONDS;
		$payload = base64_encode( wp_json_encode( array(
			'post_id'  => $post_id,
			'exp'      => $expires,
		) ) );

		$signature = hash_hmac( 'sha256', $payload, $secret );

		return $payload . '.' . $signature;
	}

	/**
	 * Verify a preview token.
	 *
	 * @param string $token The token string.
	 * @return array|false Decoded payload or false on failure.
	 */
	private static function verify_token( $token ) {
		$parts = explode( '.', $token );
		if ( count( $parts ) !== 2 ) {
			return false;
		}

		list( $payload, $signature ) = $parts;

		$secret = self::get_preview_secret();
		$expected_signature = hash_hmac( 'sha256', $payload, $secret );

		if ( ! hash_equals( $expected_signature, $signature ) ) {
			return false;
		}

		$data = json_decode( base64_decode( $payload, true ), true );
		if ( ! $data || ! isset( $data['post_id'], $data['exp'] ) ) {
			return false;
		}

		if ( $data['exp'] < time() ) {
			return false;
		}

		return $data;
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

	/**
	 * Get or create the preview signing secret.
	 *
	 * @return string
	 */
	private static function get_preview_secret() {
		$secret = get_option( 'advance_headless_mode_preview_secret', '' );
		if ( ! empty( $secret ) ) {
			return $secret;
		}

		$secret = wp_generate_password( 32, false );
		update_option( 'advance_headless_mode_preview_secret', $secret );

		return $secret;
	}
}
