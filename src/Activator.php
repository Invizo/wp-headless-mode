<?php
/**
 * Plugin activation and deactivation handler.
 *
 * @package AdvanceHeadlessMode
 */

namespace AdvanceHeadlessMode;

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
			'advance_headless_mode_front_end_url'            => '',
			'advance_headless_mode_custom_admin_slug'        => '',
			'advance_headless_mode_enable_cors'              => '1',
			'advance_headless_mode_allowed_origins'          => '',
			'advance_headless_mode_enable_preview'           => '1',
			'advance_headless_mode_preview_secret'           => wp_generate_password( 32, false ),
			'advance_headless_mode_disable_xmlrpc'           => '1',
			'advance_headless_mode_hide_wp_version'          => '1',
			'advance_headless_mode_disable_user_enum'        => '1',
			'advance_headless_mode_disable_feeds'            => '1',
			'advance_headless_mode_disable_discovery'        => '1',
			'advance_headless_mode_redirect_login'           => '1',
			'advance_headless_mode_redirect_logout'          => '1',
			'advance_headless_mode_restructure_permalinks'   => '0',
			'advance_headless_mode_login_logo_url'           => '',
			'advance_headless_mode_login_logo_width'         => 0,
			'advance_headless_mode_login_logo_height'        => 0,
			'advance_headless_mode_login_primary_color'      => '',
			'advance_headless_mode_login_button_text_color'  => '',
			'advance_headless_mode_login_background_color'   => '',
			'advance_headless_mode_login_background_image'   => '',
			'advance_headless_mode_login_hide_back_link'     => false,
			'advance_headless_mode_login_custom_css'         => '',
		);

		foreach ( $defaults as $option => $default ) {
			if ( false === get_option( $option ) ) {
				add_option( $option, $default );
			}
		}

		update_option( 'advance_headless_mode_version', ADVANCE_HEADLESS_MODE_VERSION );

		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
