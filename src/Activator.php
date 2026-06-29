<?php
/**
 * Plugin activation and deactivation handler.
 *
 * @package InvizoHeadlessMode
 */

namespace InvizoHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activation/deactivation handler.
 */
class Activator {

	/**
	 * Plugin activation.
	 */
	public static function activate() {
		$defaults = array(
			'invizo_headless_mode_front_end_url'            => '',
			'invizo_headless_mode_disable_front_end'       => '1',
			'invizo_headless_mode_webhook_secret'               => wp_generate_password( 32, false ),
			'invizo_headless_mode_revalidation_cooldown'        => 2,
			'invizo_headless_mode_revalidation_max_retries'      => 3,
			'invizo_headless_mode_revalidation_debug_mode'       => false,
			'invizo_headless_mode_custom_admin_slug'        => '',
			'invizo_headless_mode_enable_cors'              => '1',
			'invizo_headless_mode_allowed_origins'          => '',
			'invizo_headless_mode_enable_preview'           => '1',
			'invizo_headless_mode_preview_secret'           => wp_generate_password( 32, false ),
			'invizo_headless_mode_disable_xmlrpc'           => '1',
			'invizo_headless_mode_hide_wp_version'          => '1',
			'invizo_headless_mode_disable_user_enum'        => '1',
			'invizo_headless_mode_disable_feeds'            => '1',
			'invizo_headless_mode_disable_discovery'        => '1',
			'invizo_headless_mode_redirect_login'           => '1',
			'invizo_headless_mode_redirect_logout'          => '1',
			'invizo_headless_mode_restructure_permalinks'   => '0',
			'invizo_headless_mode_login_logo_url'           => '',
			'invizo_headless_mode_login_logo_width'         => 0,
			'invizo_headless_mode_login_logo_height'        => 0,
			'invizo_headless_mode_login_primary_color'      => '',
			'invizo_headless_mode_login_button_text_color'  => '',
			'invizo_headless_mode_login_background_color'   => '',
			'invizo_headless_mode_login_background_image'   => '',
			'invizo_headless_mode_login_hide_back_link'     => false,
		);

		foreach ( $defaults as $option => $default ) {
			if ( false === get_option( $option ) ) {
				add_option( $option, $default );
			}
		}

		update_option( 'invizo_headless_mode_version', INVIZO_HEADLESS_MODE_VERSION );

		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
