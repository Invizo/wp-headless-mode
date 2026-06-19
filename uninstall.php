<?php
/**
 * Uninstall handler.
 *
 * @package AdvanceHeadlessMode
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$advance_headless_mode_options = array(
	'advance_headless_mode_front_end_url',
	'advance_headless_mode_custom_admin_slug',
	'advance_headless_mode_enable_cors',
	'advance_headless_mode_allowed_origins',
	'advance_headless_mode_enable_preview',
	'advance_headless_mode_preview_secret',
	'advance_headless_mode_disable_xmlrpc',
	'advance_headless_mode_hide_wp_version',
	'advance_headless_mode_disable_user_enum',
	'advance_headless_mode_disable_feeds',
	'advance_headless_mode_disable_discovery',
	'advance_headless_mode_redirect_login',
	'advance_headless_mode_redirect_logout',
	'advance_headless_mode_restructure_permalinks',
	'advance_headless_mode_login_logo_url',
	'advance_headless_mode_login_logo_width',
	'advance_headless_mode_login_logo_height',
	'advance_headless_mode_login_primary_color',
	'advance_headless_mode_login_button_text_color',
	'advance_headless_mode_login_background_color',
	'advance_headless_mode_login_background_image',
	'advance_headless_mode_login_hide_back_link',
	'advance_headless_mode_login_custom_css',
	'advance_headless_mode_version',
);

foreach ( $advance_headless_mode_options as $advance_headless_mode_option ) {
	delete_option( $advance_headless_mode_option );
}
