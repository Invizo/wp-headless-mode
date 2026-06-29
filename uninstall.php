<?php
/**
 * Uninstall handler.
 *
 * @package InvizoHeadlessMode
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$invizo_headless_mode_options = array(
	'invizo_headless_mode_front_end_url',
	'invizo_headless_mode_disable_front_end',
	'invizo_headless_mode_custom_admin_slug',
	'invizo_headless_mode_webhook_secret',
	'invizo_headless_mode_revalidation_cooldown',
	'invizo_headless_mode_revalidation_max_retries',
	'invizo_headless_mode_revalidation_debug_mode',
	'invizo_headless_mode_revalidation_activity_log',
	'invizo_headless_mode_revalidation_last_request',
	'invizo_headless_mode_enable_cors',
	'invizo_headless_mode_allowed_origins',
	'invizo_headless_mode_enable_preview',
	'invizo_headless_mode_preview_secret',
	'invizo_headless_mode_disable_xmlrpc',
	'invizo_headless_mode_hide_wp_version',
	'invizo_headless_mode_disable_user_enum',
	'invizo_headless_mode_disable_feeds',
	'invizo_headless_mode_disable_discovery',
	'invizo_headless_mode_redirect_login',
	'invizo_headless_mode_redirect_logout',
	'invizo_headless_mode_restructure_permalinks',
	'invizo_headless_mode_login_logo_url',
	'invizo_headless_mode_login_logo_width',
	'invizo_headless_mode_login_logo_height',
	'invizo_headless_mode_login_primary_color',
	'invizo_headless_mode_login_button_text_color',
	'invizo_headless_mode_login_background_color',
	'invizo_headless_mode_login_background_image',
	'invizo_headless_mode_login_hide_back_link',
	'invizo_headless_mode_version',
);

foreach ( $invizo_headless_mode_options as $invizo_headless_mode_option ) {
	delete_option( $invizo_headless_mode_option );
}
