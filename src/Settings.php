<?php
/**
 * Admin settings page with tabbed navigation and live login preview.
 *
 * @package AdvanceHeadlessMode
 */

namespace AdvanceHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings page registered under Settings menu.
 *
 * Two tabs:
 *  - General:           Front-end URL, CORS, preview, security, feeds, login redirects, permalinks.
 *  - Login Design:      Logo (media picker), colours, custom CSS, and a live preview panel.
 */
class Settings {

	const OPTION_GROUP = 'advance_headless_mode_settings';
	const PAGE_SLUG    = 'advance-headless-mode';

	private static function get_tab_sections() {
		return array(
			'general'      => array(
				'ahm_general',
				'ahm_cors',
				'ahm_preview',
				'ahm_security',
				'ahm_discovery',
				'ahm_login',
				'ahm_permalinks',
			),
			'login-design' => array(
				'ahm_login_design',
			),
		);
	}

	private static function get_tab_options() {
		return array(
			'general'      => array(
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
			),
			'login-design' => array(
				'advance_headless_mode_login_logo_url',
				'advance_headless_mode_login_logo_width',
				'advance_headless_mode_login_logo_height',
				'advance_headless_mode_login_primary_color',
				'advance_headless_mode_login_button_text_color',
				'advance_headless_mode_login_background_color',
				'advance_headless_mode_login_background_image',
				'advance_headless_mode_login_hide_back_link',
				'advance_headless_mode_login_custom_css',
			),
		);
	}

	private static function get_boolean_options() {
		return array(
			'advance_headless_mode_enable_cors',
			'advance_headless_mode_enable_preview',
			'advance_headless_mode_disable_xmlrpc',
			'advance_headless_mode_hide_wp_version',
			'advance_headless_mode_disable_user_enum',
			'advance_headless_mode_disable_feeds',
			'advance_headless_mode_disable_discovery',
			'advance_headless_mode_redirect_login',
			'advance_headless_mode_redirect_logout',
			'advance_headless_mode_restructure_permalinks',
			'advance_headless_mode_login_hide_back_link',
		);
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_scripts' ) );
	}

	public static function enqueue_admin_scripts( $hook ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_media();

		wp_add_inline_style(
			'wp-admin',
			'.ahm-two-column{display:flex;gap:24px;align-items:flex-start}'
			. '.ahm-settings-col{flex:0 0 66.66%;min-width:0}'
			. '.ahm-preview-col{flex:0 0 calc(33.33% - 24px);position:sticky;top:32px}'
			. '@media(max-width:1100px){.ahm-two-column{flex-direction:column}.ahm-settings-col,.ahm-preview-col{flex:1 1 auto;position:static}}'
			. '.ahm-preview-wrap{background:inherit;border:1px solid #c3c4c7;border-radius:4px;padding:20px 16px;text-align:center}'
			. '.ahm-preview-wrap .ahm-preview-logo{margin-bottom:16px}'
			. '.ahm-preview-wrap .ahm-preview-logo{text-align:center}'
			. '.ahm-preview-wrap .ahm-preview-logo img{max-width:320px;max-height:120px;object-fit:contain;display:block;margin:0 auto}'
			. '.ahm-upload-logo-btn,.ahm-upload-bg-btn{display:inline-flex!important;align-items:center;gap:4px}'
			. '.ahm-upload-logo-btn .dashicons,.ahm-upload-bg-btn .dashicons{display:inline-flex;align-items:center;justify-content:center;line-height:1}'
			. '.ahm-reset-color{display:inline-flex!important;align-items:center;justify-content:center;width:32px;height:30px;padding:0!important}'
			. '.ahm-reset-color .dashicons{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;font-size:18px;line-height:1}'
			. '.ahm-color-empty{opacity:.25}'
			. '.ahm-preview-form{background:#fff;padding:20px 16px;border-radius:4px;box-shadow:0 1px 3px rgba(0,0,0,.08);text-align:left}'
			. '.ahm-preview-form label{display:block;font-size:13px;font-weight:500;margin:0 0 4px}'
			. '.ahm-preview-form input[type=text],.ahm-preview-form input[type=password]{width:100%;padding:6px 8px;margin:0 0 12px;border:1px solid #8c8f94;border-radius:4px;font-size:14px;box-sizing:border-box}'
			. '.ahm-preview-btn{display:block;width:100%;padding:8px;border:none;border-radius:4px;color:#fff;font-size:14px;font-weight:500;cursor:default;margin:8px 0 16px}'
			. '.ahm-preview-links{text-align:center}'
			. '.ahm-preview-links a{font-size:12px;text-decoration:none}'
			. '.ahm-preview-links a:hover{text-decoration:underline}'
			. '.ahm-preview-back{margin-top:10px}'
		);

		wp_add_inline_script(
			'jquery',
			'(function(){'
			. 'document.addEventListener("DOMContentLoaded",function(){'

			// --- Media library uploader for logo ---
			. 'var frame;'
			. 'var btn=document.getElementById("ahm-upload-logo-btn");'
			. 'var field=document.getElementById("advance_headless_mode_login_logo_url");'
			. 'var imgPreview=document.getElementById("ahm-logo-preview");'
			. 'var removeBtn=document.getElementById("ahm-remove-logo-btn");'
			. 'if(btn&&field){'
			. 'btn.addEventListener("click",function(e){e.preventDefault();'
			. 'if(frame){frame.open();return;}'
			. 'frame=wp.media({title:"' . esc_js( __( 'Choose Login Logo', 'advance-headless-mode' ) ) . '",button:{text:"' . esc_js( __( 'Use this image', 'advance-headless-mode' ) ) . '"},multiple:false,library:{type:"image"}});'
			. 'frame.on("select",function(){var a=frame.state().get("selection").first().toJSON();field.value=a.url;if(imgPreview){imgPreview.src=a.url;imgPreview.style.display="inline-block"}if(removeBtn)removeBtn.style.display="inline-block";updatePreviewLogo(a.url)});'
			. 'frame.open()});'
			. 'if(removeBtn){removeBtn.addEventListener("click",function(e){e.preventDefault();field.value="";if(imgPreview){imgPreview.removeAttribute("src");imgPreview.style.display="none"}removeBtn.style.display="none";updatePreviewLogo("")})}'
			. 'if(!field.value&&removeBtn)removeBtn.style.display="none";'
			. 'if(imgPreview&&!field.value)imgPreview.style.display="none"'
			. '}'

			// --- Live preview bindings ---
			. 'var logoField=document.getElementById("advance_headless_mode_login_logo_url");'
			. 'var logoW=document.getElementById("advance_headless_mode_login_logo_width");'
			. 'var logoH=document.getElementById("advance_headless_mode_login_logo_height");'
			. 'var primary=document.getElementById("advance_headless_mode_login_primary_color");'
			. 'var btnText=document.getElementById("advance_headless_mode_login_button_text_color");'
			. 'var bg=document.getElementById("advance_headless_mode_login_background_color");'
			. 'var bgImg=document.getElementById("advance_headless_mode_login_background_image");'
			. 'var hideBack=document.getElementById("advance_headless_mode_login_hide_back_link");'
			. 'var cssField=document.getElementById("advance_headless_mode_login_custom_css");'

			. 'var defaultLogo=document.getElementById("ahm-pv-logo-img").getAttribute("src")||"";'
			. 'function updatePreviewLogo(url){'
			. 'var img=document.getElementById("ahm-pv-logo-img");'
			. 'var wrap=document.getElementById("ahm-pv-logo-wrap");'
			. 'img.src=url||defaultLogo;wrap.style.display="block"'
			. '}'
			. 'function updatePreviewLogoSize(){'
			. 'var img=document.getElementById("ahm-pv-logo-img");'
			. 'img.style.objectFit="contain";img.style.display="block";'
			. 'if(logoW&&logoW.value>0)img.style.width=logoW.value+"px";else img.style.width="";'
			. 'if(logoH&&logoH.value>0)img.style.height=logoH.value+"px";else img.style.height=""'
			. '}'
			. 'function updatePreviewBgImage(){'
			. 'var w=document.getElementById("ahm-preview-wrap");'
			. 'if(w&&bgImg){var u=bgImg.value;w.style.backgroundImage=u?"url("+u+")":"";w.style.backgroundSize=u?"cover":"";w.style.backgroundPosition=u?"center":""}'
			. '}'
			. 'function updatePreviewColors(){'
			. 'var pvBtn=document.getElementById("ahm-pv-btn");'
			. 'var pvLink=document.getElementById("ahm-pv-link");'
			. 'var pvBack=document.getElementById("ahm-pv-back");'
			. 'var pvWrap=document.getElementById("ahm-preview-wrap");'
			. 'if(primary){pvBtn.style.background=primary.value||"";pvLink.style.color=primary.value||"";pvBack.style.color=primary.value||""}'
			. 'if(btnText){pvBtn.style.color=btnText.value||""}'
			. 'if(bg){pvWrap.style.backgroundColor=bg.value||""}'
			. '}'
			. 'function updatePreviewCss(){'
			. 'var style=document.getElementById("ahm-pv-custom-css");'
			. 'if(!style){style=document.createElement("style");style.id="ahm-pv-custom-css";document.head.appendChild(style)}'
			. 'style.textContent=cssField?cssField.value:""'
			. '}'
			. 'function updatePreviewBackLink(){'
			. 'var backWrap=document.getElementById("ahm-pv-back-wrap");'
			. 'if(backWrap&&hideBack){backWrap.style.display=hideBack.checked?"none":""}'
			. '}'

			. 'if(logoField){logoField.addEventListener("input",function(){updatePreviewLogo(this.value)})}'
			. 'if(logoW){logoW.addEventListener("input",updatePreviewLogoSize)}'
			. 'if(logoH){logoH.addEventListener("input",updatePreviewLogoSize)}'
			. 'if(primary){primary.addEventListener("input",updatePreviewColors)}'
			. 'if(btnText){btnText.addEventListener("input",updatePreviewColors)}'
			. 'if(bg){bg.addEventListener("input",updatePreviewColors)}'
			. 'if(bgImg){bgImg.addEventListener("input",updatePreviewBgImage)}'
			. 'if(hideBack){hideBack.addEventListener("change",updatePreviewBackLink)}'
			. 'if(cssField){cssField.addEventListener("input",updatePreviewCss)}'

			. 'updatePreviewLogo(logoField?logoField.value:"");'
			. 'updatePreviewLogoSize();'
			. 'updatePreviewColors();'
			. 'updatePreviewBgImage();'
			. 'updatePreviewBackLink();'
			. 'updatePreviewCss();'
			. '})'
			. '})();'
		);
	}

	public static function register_page() {
		add_options_page(
			__( 'Advance Headless Mode', 'advance-headless-mode' ),
			__( 'Headless Mode', 'advance-headless-mode' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_settings() {
		// --- General Section ---
		add_settings_section( 'ahm_general', __( 'General', 'advance-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_front_end_url', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
		add_settings_field( 'advance_headless_mode_front_end_url', __( 'Front-End URL', 'advance-headless-mode' ), array( __CLASS__, 'render_url_field' ), self::PAGE_SLUG, 'ahm_general' );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_custom_admin_slug', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key', 'default' => '' ) );
		add_settings_field( 'advance_headless_mode_custom_admin_slug', __( 'Custom Admin Slug', 'advance-headless-mode' ), array( __CLASS__, 'render_admin_slug_field' ), self::PAGE_SLUG, 'ahm_general' );

		// --- CORS Section ---
		add_settings_section( 'ahm_cors', __( 'CORS', 'advance-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_enable_cors', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'advance_headless_mode_enable_cors', __( 'Enable CORS Headers', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_cors', array( 'label_for' => 'advance_headless_mode_enable_cors' ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_allowed_origins', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field', 'default' => '' ) );
		add_settings_field( 'advance_headless_mode_allowed_origins', __( 'Allowed Origins', 'advance-headless-mode' ), array( __CLASS__, 'render_textarea_field' ), self::PAGE_SLUG, 'ahm_cors', array( 'label_for' => 'advance_headless_mode_allowed_origins', 'description' => __( 'Additional origins (one per line). Leave empty to auto-allow the Front-End URL above.', 'advance-headless-mode' ) ) );

		// --- Preview Section ---
		add_settings_section( 'ahm_preview', __( 'Preview', 'advance-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_enable_preview', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'advance_headless_mode_enable_preview', __( 'Enable Draft Preview', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_preview', array( 'label_for' => 'advance_headless_mode_enable_preview', 'description' => __( 'Allows editors to preview drafts via a secure token-based URL.', 'advance-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_preview_secret', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );
		add_settings_field( 'advance_headless_mode_preview_secret', __( 'Preview Secret', 'advance-headless-mode' ), array( __CLASS__, 'render_preview_secret_field' ), self::PAGE_SLUG, 'ahm_preview', array( 'description' => __( 'Secret key used to sign preview tokens.', 'advance-headless-mode' ) ) );

		// --- Security Section ---
		add_settings_section( 'ahm_security', __( 'Security', 'advance-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_disable_xmlrpc', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'advance_headless_mode_disable_xmlrpc', __( 'Disable XML-RPC', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_security', array( 'label_for' => 'advance_headless_mode_disable_xmlrpc' ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_hide_wp_version', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'advance_headless_mode_hide_wp_version', __( 'Hide WordPress Version', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_security', array( 'label_for' => 'advance_headless_mode_hide_wp_version' ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_disable_user_enum', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'advance_headless_mode_disable_user_enum', __( 'Disable User Enumeration', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_security', array( 'label_for' => 'advance_headless_mode_disable_user_enum' ) );

		// --- Discovery Section ---
		add_settings_section( 'ahm_discovery', __( 'Front-End Discovery', 'advance-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_disable_feeds', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'advance_headless_mode_disable_feeds', __( 'Disable RSS/Atom Feeds', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_discovery', array( 'label_for' => 'advance_headless_mode_disable_feeds' ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_disable_discovery', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'advance_headless_mode_disable_discovery', __( 'Disable RSD/WLW Manifest', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_discovery', array( 'label_for' => 'advance_headless_mode_disable_discovery' ) );

		// --- Login/Logout Section ---
		add_settings_section( 'ahm_login', __( 'Login / Logout', 'advance-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_redirect_login', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'advance_headless_mode_redirect_login', __( 'Redirect Login to Admin', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_login', array( 'label_for' => 'advance_headless_mode_redirect_login', 'description' => __( 'After login, redirect users to the WordPress admin instead of the default profile page.', 'advance-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_redirect_logout', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'advance_headless_mode_redirect_logout', __( 'Redirect Logout to Front-End', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_login', array( 'label_for' => 'advance_headless_mode_redirect_logout', 'description' => __( 'After logout, redirect users to the headless front-end instead of the WP login screen.', 'advance-headless-mode' ) ) );

		// --- Permalinks Section ---
		add_settings_section( 'ahm_permalinks', __( 'Permalinks', 'advance-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_restructure_permalinks', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => false ) );
		add_settings_field( 'advance_headless_mode_restructure_permalinks', __( 'Restructure Permalinks', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_permalinks', array( 'label_for' => 'advance_headless_mode_restructure_permalinks', 'description' => __( 'Rewrite post permalinks to point at your headless front-end URL. Flush permalinks after changing.', 'advance-headless-mode' ) ) );

		// --- Login Page Design Section ---
		add_settings_section( 'ahm_login_design', __( 'Login Page Design', 'advance-headless-mode' ), array( __CLASS__, 'render_login_design_description' ), self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_login_logo_url', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
		add_settings_field( 'advance_headless_mode_login_logo_url', __( 'Login Logo', 'advance-headless-mode' ), array( __CLASS__, 'render_logo_uploader_field' ), self::PAGE_SLUG, 'ahm_login_design' );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_login_logo_width', array( 'type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 0 ) );
		add_settings_field( 'advance_headless_mode_login_logo_width', __( 'Logo Width (px)', 'advance-headless-mode' ), array( __CLASS__, 'render_number_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'advance_headless_mode_login_logo_width', 'description' => __( 'Set to 0 for auto.', 'advance-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_login_logo_height', array( 'type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 0 ) );
		add_settings_field( 'advance_headless_mode_login_logo_height', __( 'Logo Height (px)', 'advance-headless-mode' ), array( __CLASS__, 'render_number_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'advance_headless_mode_login_logo_height', 'description' => __( 'Set to 0 for auto.', 'advance-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_login_primary_color', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_hex_color', 'default' => '' ) );
		add_settings_field( 'advance_headless_mode_login_primary_color', __( 'Primary Color', 'advance-headless-mode' ), array( __CLASS__, 'render_color_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'advance_headless_mode_login_primary_color', 'description' => __( 'Used for the login button and links.', 'advance-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_login_button_text_color', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_hex_color', 'default' => '' ) );
		add_settings_field( 'advance_headless_mode_login_button_text_color', __( 'Button Text Color', 'advance-headless-mode' ), array( __CLASS__, 'render_color_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'advance_headless_mode_login_button_text_color', 'description' => __( 'Text color for the login button.', 'advance-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_login_background_color', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_hex_color', 'default' => '' ) );
		add_settings_field( 'advance_headless_mode_login_background_color', __( 'Background Color', 'advance-headless-mode' ), array( __CLASS__, 'render_color_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'advance_headless_mode_login_background_color', 'description' => __( 'Login page background color.', 'advance-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_login_background_image', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
		add_settings_field( 'advance_headless_mode_login_background_image', __( 'Background Image', 'advance-headless-mode' ), array( __CLASS__, 'render_bg_image_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'advance_headless_mode_login_background_image', 'description' => __( 'Optional background image for the login page body.', 'advance-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_login_hide_back_link', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => false ) );
		add_settings_field( 'advance_headless_mode_login_hide_back_link', __( 'Hide "Back to site" Link', 'advance-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'advance_headless_mode_login_hide_back_link', 'description' => __( 'Remove the "Go to site" link at the bottom of the login page.', 'advance-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'advance_headless_mode_login_custom_css', array( 'type' => 'string', 'sanitize_callback' => 'wp_strip_all_tags', 'default' => '' ) );
		add_settings_field( 'advance_headless_mode_login_custom_css', __( 'Custom CSS', 'advance-headless-mode' ), array( __CLASS__, 'render_textarea_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'advance_headless_mode_login_custom_css', 'description' => __( 'Additional CSS for the login page.', 'advance-headless-mode' ) ) );
	}

	// -------------------------------------------------------------------------
	// Page render
	// -------------------------------------------------------------------------

	public static function render_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab selection is a read-only admin view switch.
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';

		$tabs = array(
			'general'      => __( 'General', 'advance-headless-mode' ),
			'login-design' => __( 'Login Page Customization', 'advance-headless-mode' ),
		);
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<nav class="nav-tab-wrapper wp-clearfix">
				<?php foreach ( $tabs as $tab_id => $tab_label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( array( 'page' => self::PAGE_SLUG, 'tab' => $tab_id ), admin_url( 'options-general.php' ) ) ); ?>"
					   class="nav-tab <?php echo $active_tab === $tab_id ? 'nav-tab-active' : ''; ?>">
						<?php echo esc_html( $tab_label ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="options.php">
				<?php settings_fields( self::OPTION_GROUP ); ?>

				<?php if ( 'login-design' === $active_tab ) : ?>
					<div class="ahm-two-column">
						<div class="ahm-settings-col">
							<?php self::render_tab_sections( $active_tab ); ?>
						</div>
						<div class="ahm-preview-col">
							<?php self::render_login_preview_panel(); ?>
						</div>
					</div>
				<?php else : ?>
					<?php self::render_tab_sections( $active_tab ); ?>
				<?php endif; ?>

				<?php self::render_preserved_tab_fields( $active_tab ); ?>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	private static function render_preserved_tab_fields( $active_tab ) {
		$tab_options     = self::get_tab_options();
		$boolean_options = array_flip( self::get_boolean_options() );

		foreach ( $tab_options as $tab_id => $options ) {
			if ( $active_tab === $tab_id ) {
				continue;
			}

			foreach ( $options as $option_name ) {
				$value = get_option( $option_name, '' );

				if ( isset( $boolean_options[ $option_name ] ) ) {
					$value = in_array( $value, array( true, 1, '1' ), true ) ? '1' : '0';
				}

				printf(
					'<input type="hidden" name="%1$s" value="%2$s" />',
					esc_attr( $option_name ),
					esc_attr( $value )
				);
			}
		}
	}

	private static function render_tab_sections( $tab_id ) {
		global $wp_settings_sections;

		$all_sections = $wp_settings_sections[ self::PAGE_SLUG ] ?? array();
		$tab_sections = self::get_tab_sections()[ $tab_id ] ?? array();
		$allowed      = array_flip( $tab_sections );

		$wp_settings_sections[ self::PAGE_SLUG ] = array_intersect_key( $all_sections, $allowed );
		do_settings_sections( self::PAGE_SLUG );
		$wp_settings_sections[ self::PAGE_SLUG ] = $all_sections;
	}

	private static function render_login_preview_panel() {
		$logo_url    = get_option( 'advance_headless_mode_login_logo_url', '' );
		$logo_width  = absint( get_option( 'advance_headless_mode_login_logo_width', 0 ) );
		$logo_height = absint( get_option( 'advance_headless_mode_login_logo_height', 0 ) );
		$primary     = get_option( 'advance_headless_mode_login_primary_color', '' );
		$btn_text    = get_option( 'advance_headless_mode_login_button_text_color', '' );
		$bg          = get_option( 'advance_headless_mode_login_background_color', '' );
		$hide_back   = get_option( 'advance_headless_mode_login_hide_back_link', false );
		$site_name   = get_bloginfo( 'name', 'display' );
		$default_logo = admin_url( 'images/wordpress-logo.svg' );

		$display_logo = ! empty( $logo_url ) ? $logo_url : $default_logo;
		$img_style    = 'object-fit:contain;display:block;max-width:100%;margin:0 auto;';
		// Treat #000000 as "not set" — it is a browser default, not an intentional choice.
		$primary  = ( '#000000' === $primary ) ? '' : $primary;
		$btn_text = ( '#000000' === $btn_text ) ? '' : $btn_text;
		$bg       = ( '#000000' === $bg ) ? '' : $bg;
		if ( $logo_width > 0 ) {
			$img_style .= 'width:' . $logo_width . 'px;';
		}
		if ( $logo_height > 0 ) {
			$img_style .= 'height:' . $logo_height . 'px;';
		}
		?>
		<?php $bg_img = get_option( 'advance_headless_mode_login_background_image', '' ); ?>
		<div class="ahm-preview-wrap" id="ahm-preview-wrap"
			 style="<?php echo ! empty( $bg ) ? 'background-color:' . esc_attr( $bg ) . ';' : ''; ?><?php echo ! empty( $bg_img ) ? 'background-image:url(' . esc_url( $bg_img ) . ');background-size:cover;background-position:center;' : ''; ?>">
			<h4 style="margin:0 0 12px;font-size:13px;text-transform:uppercase;color:#3c434a;">
				<?php esc_html_e( 'Live Preview', 'advance-headless-mode' ); ?>
			</h4>

			<div class="ahm-preview-logo" id="ahm-pv-logo-wrap">
				<img id="ahm-pv-logo-img"
					 src="<?php echo esc_url( $display_logo ); ?>"
					 alt="<?php esc_attr_e( 'Logo preview', 'advance-headless-mode' ); ?>"
					 style="<?php echo esc_attr( $img_style ); ?>" />
			</div>

			<div class="ahm-preview-form">
				<label for="ahm-pv-user"><?php esc_html_e( 'Username or Email Address', 'advance-headless-mode' ); ?></label>
				<input type="text" id="ahm-pv-user" value="admin@example.com" readonly />

				<label for="ahm-pv-pass"><?php esc_html_e( 'Password', 'advance-headless-mode' ); ?></label>
				<input type="password" id="ahm-pv-pass" value="password" readonly />

				<button type="button" class="ahm-preview-btn" id="ahm-pv-btn"
						style="<?php echo ! empty( $primary ) ? 'background:' . esc_attr( $primary ) . ';' : ''; ?><?php echo ! empty( $btn_text ) ? 'color:' . esc_attr( $btn_text ) . ';' : ''; ?>">
					<?php esc_html_e( 'Log In', 'advance-headless-mode' ); ?>
				</button>

				<div class="ahm-preview-links">
					<a href="#" id="ahm-pv-link" style="<?php echo ! empty( $primary ) ? 'color:' . esc_attr( $primary ) . ';' : ''; ?>">
						<?php esc_html_e( 'Lost your password?', 'advance-headless-mode' ); ?>
					</a>
				</div>
				<div class="ahm-preview-links ahm-preview-back" id="ahm-pv-back-wrap" style="<?php echo ! empty( $hide_back ) ? 'display:none;' : ''; ?>">
					<a href="#" id="ahm-pv-back" style="<?php echo ! empty( $primary ) ? 'color:' . esc_attr( $primary ) . ';' : ''; ?>">
						&larr;
						<?php
						/* translators: %s: Site name. */
						echo esc_html( sprintf( __( 'Go to %s', 'advance-headless-mode' ), $site_name ) );
						?>
					</a>
				</div>
			</div>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Section descriptions
	// -------------------------------------------------------------------------

	public static function render_login_design_description() {
		echo '<p>' . esc_html__( 'Brand your WordPress login page. Changes appear live in the preview panel.', 'advance-headless-mode' ) . '</p>';
	}

	// -------------------------------------------------------------------------
	// Field renderers
	// -------------------------------------------------------------------------

	public static function render_url_field() {
		$value = get_option( 'advance_headless_mode_front_end_url', '' );
		printf( '<input type="url" name="advance_headless_mode_front_end_url" id="advance_headless_mode_front_end_url" value="%s" class="regular-text" placeholder="%s" />', esc_attr( $value ), esc_attr__( 'https://my-frontend.com', 'advance-headless-mode' ) );
		echo '<p class="description">' . esc_html__( 'All non-admin, non-API traffic will be redirected to this URL.', 'advance-headless-mode' ) . '</p>';
	}

	public static function render_admin_slug_field() {
		$value = get_option( 'advance_headless_mode_custom_admin_slug', '' );
		printf( '<input type="text" name="advance_headless_mode_custom_admin_slug" id="advance_headless_mode_custom_admin_slug" value="%s" class="regular-text" placeholder="%s" />', esc_attr( $value ), esc_attr__( 'manage', 'advance-headless-mode' ) );
		echo '<p class="description">' . esc_html__( 'Replace "wp-admin" with a custom slug (e.g., "manage"). Leave empty to keep the default. Flush permalinks after changing.', 'advance-headless-mode' ) . '</p>';
		if ( ! empty( $value ) ) {
			echo '<p class="description"><strong>' . esc_html__( 'Your admin URL:', 'advance-headless-mode' ) . '</strong> <code>' . esc_html( home_url( '/' . $value . '/' ) ) . '</code></p>';
		}
	}

	public static function render_checkbox_field( $args ) {
		$option_name = $args['label_for'];
		$value       = get_option( $option_name, false );
		printf( '<input type="hidden" name="%1$s" value="0" /><input type="checkbox" name="%1$s" id="%1$s" value="1" %2$s />', esc_attr( $option_name ), checked( $value, true, false ) );
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	public static function render_textarea_field( $args ) {
		$option_name = $args['label_for'];
		$value       = get_option( $option_name, '' );
		printf( '<textarea name="%1$s" id="%1$s" rows="4" class="large-text code">%2$s</textarea>', esc_attr( $option_name ), esc_textarea( $value ) );
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	public static function render_preview_secret_field( $args ) {
		$value = get_option( 'advance_headless_mode_preview_secret', '' );
		printf( '<input type="text" name="advance_headless_mode_preview_secret" id="advance_headless_mode_preview_secret" value="%s" class="large-text code" readonly />', esc_attr( $value ) );
		echo '<button type="button" class="button" id="ahm-regenerate-secret">' . esc_html__( 'Regenerate', 'advance-headless-mode' ) . '</button>';
		echo '<script>document.getElementById("ahm-regenerate-secret").addEventListener("click",function(){var c="ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789",s="";for(var i=0;i<32;i++)s+=c.charAt(Math.floor(Math.random()*c.length));document.getElementById("advance_headless_mode_preview_secret").value=s})</script>';
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	public static function render_logo_uploader_field() {
		$value = get_option( 'advance_headless_mode_login_logo_url', '' );
		?>
		<div>
			<input type="hidden" name="advance_headless_mode_login_logo_url" id="advance_headless_mode_login_logo_url" value="<?php echo esc_attr( $value ); ?>" />
			<button type="button" class="button ahm-upload-logo-btn" id="ahm-upload-logo-btn"><span class="dashicons dashicons-format-image"></span> <?php esc_html_e( 'Select Logo', 'advance-headless-mode' ); ?></button>
			<button type="button" class="button button-link-delete" id="ahm-remove-logo-btn"><?php esc_html_e( 'Remove', 'advance-headless-mode' ); ?></button>
			<p style="margin-top:10px"><img id="ahm-logo-preview" src="<?php echo esc_url( $value ); ?>" alt="<?php esc_attr_e( 'Login logo preview', 'advance-headless-mode' ); ?>" style="max-height:120px;max-width:320px;object-fit:contain;background:#f0f0f1;padding:8px;border-radius:4px" /></p>
		</div>
		<p class="description"><?php esc_html_e( 'Recommended size: 320 x 120 px or smaller. Leave empty to use the default WordPress logo.', 'advance-headless-mode' ); ?></p>
		<?php
	}

	public static function render_number_field( $args ) {
		$option_name = $args['label_for'];
		$value       = get_option( $option_name, 0 );
		printf( '<input type="number" name="%1$s" id="%1$s" value="%2$s" class="small-text" min="0" step="1" />', esc_attr( $option_name ), esc_attr( $value ) );
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	public static function render_bg_image_field( $args ) {
		$option_name = $args['label_for'];
		$value       = get_option( $option_name, '' );
		?>
		<div>
			<input type="hidden" name="<?php echo esc_attr( $option_name ); ?>" id="<?php echo esc_attr( $option_name ); ?>" value="<?php echo esc_attr( $value ); ?>" />
			<button type="button" class="button ahm-upload-bg-btn"><span class="dashicons dashicons-format-image"></span> <?php esc_html_e( 'Select Image', 'advance-headless-mode' ); ?></button>
			<button type="button" class="button button-link-delete ahm-remove-bg-btn"><?php esc_html_e( 'Remove', 'advance-headless-mode' ); ?></button>
		</div>
		<script>
			(function(){
				var frame;
				var btn=document.querySelector(".ahm-upload-bg-btn");
				var fld=document.getElementById(<?php echo wp_json_encode( $option_name ); ?>);
				var rmv=document.querySelector(".ahm-remove-bg-btn");
				if(btn&&fld){
					btn.addEventListener("click",function(e){e.preventDefault();
						if(frame){frame.open();return;}
						frame=wp.media({title:<?php echo wp_json_encode( __( 'Choose Background Image', 'advance-headless-mode' ) ); ?>,button:{text:<?php echo wp_json_encode( __( 'Use this image', 'advance-headless-mode' ) ); ?>},multiple:false,library:{type:"image"}});
						frame.on("select",function(){var a=frame.state().get("selection").first().toJSON();fld.value=a.url;fld.dispatchEvent(new Event("input",{bubbles:true}));if(rmv)rmv.style.display="inline-block"});
						frame.open()
					});
					if(rmv){rmv.addEventListener("click",function(e){e.preventDefault();fld.value="";fld.dispatchEvent(new Event("input",{bubbles:true}));rmv.style.display="none"});if(!fld.value)rmv.style.display="none"}
				}
			})();
		</script>
		<?php
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	public static function render_color_field( $args ) {
		$option_name = $args['label_for'];
		$value       = get_option( $option_name, '' );
		$value       = ( '#000000' === $value ) ? '' : $value;
		$picker_id   = $option_name . '_picker';
		$picker_value = ! empty( $value ) ? $value : '#ffffff';
		$empty_class = empty( $value ) ? ' ahm-color-empty' : '';
		?>
		<span class="ahm-color-control" style="display:inline-flex;align-items:center;gap:6px">
			<input type="hidden" name="<?php echo esc_attr( $option_name ); ?>" id="<?php echo esc_attr( $option_name ); ?>" value="<?php echo esc_attr( $value ); ?>" />
			<input type="color" id="<?php echo esc_attr( $picker_id ); ?>" value="<?php echo esc_attr( $picker_value ); ?>" class="ahm-color-input<?php echo esc_attr( $empty_class ); ?>" aria-label="<?php echo esc_attr( $args['label_for'] ); ?>" />
			<code class="ahm-color-value"><?php echo ! empty( $value ) ? esc_html( $value ) : esc_html__( 'None', 'advance-headless-mode' ); ?></code>
			<button type="button" class="button button-small ahm-reset-color" data-target="<?php echo esc_attr( $option_name ); ?>" title="<?php esc_attr_e( 'Reset color', 'advance-headless-mode' ); ?>">
				<span class="dashicons dashicons-undo"></span>
			</button>
		</span>
		<script>
			(function(){
				var field=document.getElementById(<?php echo wp_json_encode( $option_name ); ?>);
				var picker=document.getElementById(<?php echo wp_json_encode( $picker_id ); ?>);
				var reset=document.querySelector('.ahm-reset-color[data-target="<?php echo esc_js( $option_name ); ?>"]');
				var none=<?php echo wp_json_encode( __( 'None', 'advance-headless-mode' ) ); ?>;
				function updateDisplay(){
					var d=field.parentNode.querySelector(".ahm-color-value");
					if(d)d.textContent=field.value||none;
					if(picker)picker.classList.toggle("ahm-color-empty",!field.value);
				}
				if(field&&picker){
					picker.addEventListener("input",function(){
						field.value=this.value;
						field.dispatchEvent(new Event("input",{bubbles:true}));
						updateDisplay();
					});
					field.addEventListener("input",updateDisplay);
				}
				if(reset&&field&&picker){
					reset.addEventListener("click",function(){
						field.value="";
						picker.value="#ffffff";
						field.dispatchEvent(new Event("input",{bubbles:true}));
						updateDisplay();
					});
				}
			})();
		</script>
		<?php
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	public static function sanitize_checkbox( $value ) {
		return (bool) $value;
	}
}
