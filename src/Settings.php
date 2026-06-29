<?php
/**
 * Admin settings page with tabbed navigation and live login preview.
 *
 * @package InvizoHeadlessMode
 */

namespace InvizoHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings page registered under Settings menu.
 *
 * Two tabs:
 *  - General:           Front-end URL, CORS, preview, security, feeds, login redirects, permalinks.
 *  - Login Design:      Logo (media picker), colours, background image, and a live preview panel.
 */
class Settings {

	const OPTION_GROUP = 'invizo_headless_mode_settings';
	const PAGE_SLUG    = 'invizo-headless-mode';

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
			'revalidation' => array(
				'ahm_revalidation',
			),
			'login-design' => array(
				'ahm_login_design',
			),
		);
	}

	private static function get_tab_options() {
		return array(
			'general'      => array(
				'invizo_headless_mode_front_end_url',
				'invizo_headless_mode_custom_admin_slug',
				'invizo_headless_mode_disable_front_end',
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
			),
			'revalidation' => array(
				'invizo_headless_mode_webhook_secret',
				'invizo_headless_mode_revalidation_cooldown',
				'invizo_headless_mode_revalidation_max_retries',
				'invizo_headless_mode_revalidation_debug_mode',
			),
			'login-design' => array(
				'invizo_headless_mode_login_logo_url',
				'invizo_headless_mode_login_logo_width',
				'invizo_headless_mode_login_logo_height',
				'invizo_headless_mode_login_primary_color',
				'invizo_headless_mode_login_button_text_color',
				'invizo_headless_mode_login_background_color',
				'invizo_headless_mode_login_background_image',
				'invizo_headless_mode_login_hide_back_link',
			),
		);
	}

	private static function get_boolean_options() {
		return array(
			'invizo_headless_mode_disable_front_end',
			'invizo_headless_mode_enable_cors',
			'invizo_headless_mode_enable_preview',
			'invizo_headless_mode_disable_xmlrpc',
			'invizo_headless_mode_hide_wp_version',
			'invizo_headless_mode_disable_user_enum',
			'invizo_headless_mode_disable_feeds',
			'invizo_headless_mode_disable_discovery',
			'invizo_headless_mode_redirect_login',
			'invizo_headless_mode_redirect_logout',
			'invizo_headless_mode_revalidation_debug_mode',
			'invizo_headless_mode_restructure_permalinks',
			'invizo_headless_mode_login_hide_back_link',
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
		wp_enqueue_script( 'jquery' );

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
			. 'var field=document.getElementById("invizo_headless_mode_login_logo_url");'
			. 'var imgPreview=document.getElementById("ahm-logo-preview");'
			. 'var removeBtn=document.getElementById("ahm-remove-logo-btn");'
			. 'if(btn&&field){'
			. 'btn.addEventListener("click",function(e){e.preventDefault();'
			. 'if(frame){frame.open();return;}'
			. 'frame=wp.media({title:"' . esc_js( __( 'Choose Login Logo', 'invizo-headless-mode' ) ) . '",button:{text:"' . esc_js( __( 'Use this image', 'invizo-headless-mode' ) ) . '"},multiple:false,library:{type:"image"}});'
			. 'frame.on("select",function(){var a=frame.state().get("selection").first().toJSON();field.value=a.url;if(imgPreview){imgPreview.src=a.url;imgPreview.style.display="inline-block"}if(removeBtn)removeBtn.style.display="inline-block";updatePreviewLogo(a.url)});'
			. 'frame.open()});'
			. 'if(removeBtn){removeBtn.addEventListener("click",function(e){e.preventDefault();field.value="";if(imgPreview){imgPreview.removeAttribute("src");imgPreview.style.display="none"}removeBtn.style.display="none";updatePreviewLogo("")})}'
			. 'if(!field.value&&removeBtn)removeBtn.style.display="none";'
			. 'if(imgPreview&&!field.value)imgPreview.style.display="none"'
			. '}'

			// --- Preview secret generator ---
			. 'var secretBtn=document.getElementById("ahm-regenerate-secret");'
			. 'var secretField=document.getElementById("invizo_headless_mode_preview_secret");'
			. 'if(secretBtn&&secretField){secretBtn.addEventListener("click",function(){var c="ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789",s="";for(var i=0;i<32;i++){s+=c.charAt(Math.floor(Math.random()*c.length))}secretField.value=s})}'

			// --- Background image uploader ---
			. 'var bgFrame;'
			. 'var bgBtn=document.querySelector(".ahm-upload-bg-btn");'
			. 'var bgField=document.getElementById("invizo_headless_mode_login_background_image");'
			. 'var bgRemove=document.querySelector(".ahm-remove-bg-btn");'
			. 'if(bgBtn&&bgField){'
			. 'bgBtn.addEventListener("click",function(e){e.preventDefault();'
			. 'if(bgFrame){bgFrame.open();return;}'
			. 'bgFrame=wp.media({title:"' . esc_js( __( 'Choose Background Image', 'invizo-headless-mode' ) ) . '",button:{text:"' . esc_js( __( 'Use this image', 'invizo-headless-mode' ) ) . '"},multiple:false,library:{type:"image"}});'
			. 'bgFrame.on("select",function(){var a=bgFrame.state().get("selection").first().toJSON();bgField.value=a.url;bgField.dispatchEvent(new Event("input",{bubbles:true}));if(bgRemove)bgRemove.style.display="inline-block"});'
			. 'bgFrame.open()});'
			. 'if(bgRemove){bgRemove.addEventListener("click",function(e){e.preventDefault();bgField.value="";bgField.dispatchEvent(new Event("input",{bubbles:true}));bgRemove.style.display="none"});if(!bgField.value)bgRemove.style.display="none"}'
			. '}'

			// --- Color controls ---
			. 'var noColorText="' . esc_js( __( 'None', 'invizo-headless-mode' ) ) . '";'
			. 'document.querySelectorAll(".ahm-color-control").forEach(function(control){'
			. 'var colorField=control.querySelector("input[type=hidden]");'
			. 'var picker=control.querySelector("input[type=color]");'
			. 'var reset=control.querySelector(".ahm-reset-color");'
			. 'var display=control.querySelector(".ahm-color-value");'
			. 'function updateDisplay(){if(display)display.textContent=colorField.value||noColorText;if(picker)picker.classList.toggle("ahm-color-empty",!colorField.value)}'
			. 'if(colorField&&picker){picker.addEventListener("input",function(){colorField.value=this.value;colorField.dispatchEvent(new Event("input",{bubbles:true}));updateDisplay()});colorField.addEventListener("input",updateDisplay)}'
			. 'if(reset&&colorField&&picker){reset.addEventListener("click",function(){colorField.value="";picker.value="#ffffff";colorField.dispatchEvent(new Event("input",{bubbles:true}));updateDisplay()})}'
			. '});'

			// --- Live preview bindings ---
			. 'var logoField=document.getElementById("invizo_headless_mode_login_logo_url");'
			. 'var logoW=document.getElementById("invizo_headless_mode_login_logo_width");'
			. 'var logoH=document.getElementById("invizo_headless_mode_login_logo_height");'
			. 'var primary=document.getElementById("invizo_headless_mode_login_primary_color");'
			. 'var btnText=document.getElementById("invizo_headless_mode_login_button_text_color");'
			. 'var bg=document.getElementById("invizo_headless_mode_login_background_color");'
			. 'var bgImg=document.getElementById("invizo_headless_mode_login_background_image");'
			. 'var hideBack=document.getElementById("invizo_headless_mode_login_hide_back_link");'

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

			. 'updatePreviewLogo(logoField?logoField.value:"");'
			. 'updatePreviewLogoSize();'
			. 'updatePreviewColors();'
			. 'updatePreviewBgImage();'
			. 'updatePreviewBackLink();'
			. '})'
			. '})();'
		);

		// --- Revalidation tab JavaScript ---
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		if ( 'revalidation' === $active_tab ) {
			$test_nonce   = wp_create_nonce( 'invizo_headless_mode_test_revalidation' );
			$clear_nonce  = wp_create_nonce( 'invizo_headless_mode_clear_revalidation_log' );
			$confirm_text = __( 'Are you sure you want to clear the revalidation activity log?', 'invizo-headless-mode' );

			wp_add_inline_script(
				'jquery',
				'(function(){'
				. 'document.addEventListener("DOMContentLoaded",function(){'

				// --- Regenerate webhook secret ---
				. 'var whBtn=document.getElementById("ahm-regenerate-webhook-secret");'
				. 'var whField=document.getElementById("invizo_headless_mode_webhook_secret");'
				. 'if(whBtn&&whField){'
				. 'whBtn.addEventListener("click",function(){'
				. 'var c="ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789",s="";'
				. 'for(var i=0;i<32;i++){s+=c.charAt(Math.floor(Math.random()*c.length))}'
				. 'whField.value=s'
				. '})'
				. '}'

				// --- Test connection ---
				. 'var testBtn=document.getElementById("ahm-test-revalidation");'
				. 'var testResult=document.getElementById("ahm-test-result");'
				. 'if(testBtn){'
				. 'testBtn.addEventListener("click",function(){'
				. 'testResult.innerHTML=\'<span class="spinner" style="display:inline-block;float:none;margin:0 6px 0 0;visibility:visible"></span>\';'
				. 'testBtn.disabled=true;'
				. 'jQuery.post(ajaxurl,{'
				. 'action:"invizo_headless_mode_test_revalidation",'
				. 'nonce:"' . esc_js( $test_nonce ) . '"'
				. '},function(r){'
				. 'var icon=r.status==="success"?"\u2705":"\u274c";'
				. 'var msg=r.data&&r.data.data&&r.data.data.message?r.data.data.message:(r.data&&r.data.message?r.data.message:"");'
				. 'testResult.innerHTML=\'<span style="display:inline-flex;align-items:center;gap:4px">\'+icon+\' HTTP \'+r.code+\' - \'+msg.replace(/</g,"&lt;")+\'</span>\''
				. '}).fail(function(xhr,status,err){'
				. 'testResult.innerHTML=\'<span style="color:#dc3232">\u274c \'+err+\'</span>\''
				. '}).always(function(){testBtn.disabled=false})'
				. '})'
				. '}'

				// --- Clear log ---
				. 'var clearBtn=document.getElementById("ahm-clear-revalidation-log");'
				. 'if(clearBtn){'
				. 'clearBtn.addEventListener("click",function(){'
				. 'if(!confirm("' . esc_js( $confirm_text ) . '"))return;'
				. 'clearBtn.disabled=true;'
				. 'jQuery.post(ajaxurl,{'
				. 'action:"invizo_headless_mode_clear_revalidation_log",'
				. 'nonce:"' . esc_js( $clear_nonce ) . '"'
				. '},function(){location.reload()})'
				. '.fail(function(){clearBtn.disabled=false})'
				. '})'
				. '}'

				. '})'
				. '})();'
			);
		}
	}

	public static function register_page() {
		add_options_page(
			__( 'Invizo Headless Mode', 'invizo-headless-mode' ),
			__( 'Headless Mode', 'invizo-headless-mode' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function register_settings() {
		// --- General Section ---
		add_settings_section( 'ahm_general', __( 'General', 'invizo-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_front_end_url', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
		add_settings_field( 'invizo_headless_mode_front_end_url', __( 'Front-End URL', 'invizo-headless-mode' ), array( __CLASS__, 'render_url_field' ), self::PAGE_SLUG, 'ahm_general' );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_custom_admin_slug', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_key', 'default' => '' ) );
		add_settings_field( 'invizo_headless_mode_custom_admin_slug', __( 'Custom Admin Slug', 'invizo-headless-mode' ), array( __CLASS__, 'render_admin_slug_field' ), self::PAGE_SLUG, 'ahm_general' );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_disable_front_end', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'invizo_headless_mode_disable_front_end', __( 'Disable Front-End', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_general', array( 'label_for' => 'invizo_headless_mode_disable_front_end', 'description' => __( 'Redirect non-admin, non-API front-end traffic to the headless front-end URL.', 'invizo-headless-mode' ) ) );

		// --- CORS Section ---
		add_settings_section( 'ahm_cors', __( 'CORS', 'invizo-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_enable_cors', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'invizo_headless_mode_enable_cors', __( 'Enable CORS Headers', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_cors', array( 'label_for' => 'invizo_headless_mode_enable_cors' ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_allowed_origins', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field', 'default' => '' ) );
		add_settings_field( 'invizo_headless_mode_allowed_origins', __( 'Allowed Origins', 'invizo-headless-mode' ), array( __CLASS__, 'render_textarea_field' ), self::PAGE_SLUG, 'ahm_cors', array( 'label_for' => 'invizo_headless_mode_allowed_origins', 'description' => __( 'Additional origins (one per line). Leave empty to auto-allow the Front-End URL above.', 'invizo-headless-mode' ) ) );

		// --- Preview Section ---
		add_settings_section( 'ahm_preview', __( 'Preview', 'invizo-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_enable_preview', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'invizo_headless_mode_enable_preview', __( 'Enable Draft Preview', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_preview', array( 'label_for' => 'invizo_headless_mode_enable_preview', 'description' => __( 'Allows editors to preview drafts via a secure token-based URL.', 'invizo-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_preview_secret', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );
		add_settings_field( 'invizo_headless_mode_preview_secret', __( 'Preview Secret', 'invizo-headless-mode' ), array( __CLASS__, 'render_preview_secret_field' ), self::PAGE_SLUG, 'ahm_preview', array( 'description' => __( 'Secret key used to sign preview tokens.', 'invizo-headless-mode' ) ) );

		// --- Security Section ---
		add_settings_section( 'ahm_security', __( 'Security', 'invizo-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_disable_xmlrpc', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'invizo_headless_mode_disable_xmlrpc', __( 'Disable XML-RPC', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_security', array( 'label_for' => 'invizo_headless_mode_disable_xmlrpc' ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_hide_wp_version', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'invizo_headless_mode_hide_wp_version', __( 'Hide WordPress Version', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_security', array( 'label_for' => 'invizo_headless_mode_hide_wp_version' ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_disable_user_enum', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'invizo_headless_mode_disable_user_enum', __( 'Disable User Enumeration', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_security', array( 'label_for' => 'invizo_headless_mode_disable_user_enum' ) );

		// --- Discovery Section ---
		add_settings_section( 'ahm_discovery', __( 'Front-End Discovery', 'invizo-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_disable_feeds', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'invizo_headless_mode_disable_feeds', __( 'Disable RSS/Atom Feeds', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_discovery', array( 'label_for' => 'invizo_headless_mode_disable_feeds' ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_disable_discovery', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'invizo_headless_mode_disable_discovery', __( 'Disable RSD/WLW Manifest', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_discovery', array( 'label_for' => 'invizo_headless_mode_disable_discovery' ) );

		// --- Login/Logout Section ---
		add_settings_section( 'ahm_login', __( 'Login / Logout', 'invizo-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_redirect_login', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'invizo_headless_mode_redirect_login', __( 'Redirect Login to Admin', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_login', array( 'label_for' => 'invizo_headless_mode_redirect_login', 'description' => __( 'After login, redirect users to the WordPress admin instead of the default profile page.', 'invizo-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_redirect_logout', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => true ) );
		add_settings_field( 'invizo_headless_mode_redirect_logout', __( 'Redirect Logout to Front-End', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_login', array( 'label_for' => 'invizo_headless_mode_redirect_logout', 'description' => __( 'After logout, redirect users to the headless front-end instead of the WP login screen.', 'invizo-headless-mode' ) ) );

		// --- Permalinks Section ---
		add_settings_section( 'ahm_permalinks', __( 'Permalinks', 'invizo-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_restructure_permalinks', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => false ) );
		add_settings_field( 'invizo_headless_mode_restructure_permalinks', __( 'Restructure Permalinks', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_permalinks', array( 'label_for' => 'invizo_headless_mode_restructure_permalinks', 'description' => __( 'Rewrite post permalinks to point at your headless front-end URL. Flush permalinks after changing.', 'invizo-headless-mode' ) ) );

		// --- Revalidation Section ---
		add_settings_section( 'ahm_revalidation', __( 'Revalidation', 'invizo-headless-mode' ), '__return_empty_string', self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_webhook_secret', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );
		add_settings_field( 'invizo_headless_mode_webhook_secret', __( 'Webhook Secret', 'invizo-headless-mode' ), array( __CLASS__, 'render_webhook_secret_field' ), self::PAGE_SLUG, 'ahm_revalidation' );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_revalidation_cooldown', array( 'type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 2 ) );
		add_settings_field( 'invizo_headless_mode_revalidation_cooldown', __( 'Cooldown (seconds)', 'invizo-headless-mode' ), array( __CLASS__, 'render_number_field' ), self::PAGE_SLUG, 'ahm_revalidation', array( 'label_for' => 'invizo_headless_mode_revalidation_cooldown', 'description' => __( 'Minimum time between revalidation requests (prevents spam).', 'invizo-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_revalidation_max_retries', array( 'type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 3 ) );
		add_settings_field( 'invizo_headless_mode_revalidation_max_retries', __( 'Max Retries', 'invizo-headless-mode' ), array( __CLASS__, 'render_number_field' ), self::PAGE_SLUG, 'ahm_revalidation', array( 'label_for' => 'invizo_headless_mode_revalidation_max_retries', 'description' => __( 'Number of retry attempts for failed requests (with exponential backoff).', 'invizo-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_revalidation_debug_mode', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => false ) );
		add_settings_field( 'invizo_headless_mode_revalidation_debug_mode', __( 'Debug Mode', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_revalidation', array( 'label_for' => 'invizo_headless_mode_revalidation_debug_mode', 'description' => __( 'Logs detailed request/response info to PHP error log.', 'invizo-headless-mode' ) ) );

		add_settings_field( 'invizo_headless_mode_revalidation_test_connection', __( 'Test Connection', 'invizo-headless-mode' ), array( __CLASS__, 'render_test_connection_field' ), self::PAGE_SLUG, 'ahm_revalidation' );

		// --- Login Page Design Section ---
		add_settings_section( 'ahm_login_design', __( 'Login Page Design', 'invizo-headless-mode' ), array( __CLASS__, 'render_login_design_description' ), self::PAGE_SLUG );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_login_logo_url', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
		add_settings_field( 'invizo_headless_mode_login_logo_url', __( 'Login Logo', 'invizo-headless-mode' ), array( __CLASS__, 'render_logo_uploader_field' ), self::PAGE_SLUG, 'ahm_login_design' );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_login_logo_width', array( 'type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 0 ) );
		add_settings_field( 'invizo_headless_mode_login_logo_width', __( 'Logo Width (px)', 'invizo-headless-mode' ), array( __CLASS__, 'render_number_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'invizo_headless_mode_login_logo_width', 'description' => __( 'Set to 0 for auto.', 'invizo-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_login_logo_height', array( 'type' => 'integer', 'sanitize_callback' => 'absint', 'default' => 0 ) );
		add_settings_field( 'invizo_headless_mode_login_logo_height', __( 'Logo Height (px)', 'invizo-headless-mode' ), array( __CLASS__, 'render_number_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'invizo_headless_mode_login_logo_height', 'description' => __( 'Set to 0 for auto.', 'invizo-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_login_primary_color', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_hex_color', 'default' => '' ) );
		add_settings_field( 'invizo_headless_mode_login_primary_color', __( 'Primary Color', 'invizo-headless-mode' ), array( __CLASS__, 'render_color_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'invizo_headless_mode_login_primary_color', 'description' => __( 'Used for the login button and links.', 'invizo-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_login_button_text_color', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_hex_color', 'default' => '' ) );
		add_settings_field( 'invizo_headless_mode_login_button_text_color', __( 'Button Text Color', 'invizo-headless-mode' ), array( __CLASS__, 'render_color_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'invizo_headless_mode_login_button_text_color', 'description' => __( 'Text color for the login button.', 'invizo-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_login_background_color', array( 'type' => 'string', 'sanitize_callback' => 'sanitize_hex_color', 'default' => '' ) );
		add_settings_field( 'invizo_headless_mode_login_background_color', __( 'Background Color', 'invizo-headless-mode' ), array( __CLASS__, 'render_color_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'invizo_headless_mode_login_background_color', 'description' => __( 'Login page background color.', 'invizo-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_login_background_image', array( 'type' => 'string', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
		add_settings_field( 'invizo_headless_mode_login_background_image', __( 'Background Image', 'invizo-headless-mode' ), array( __CLASS__, 'render_bg_image_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'invizo_headless_mode_login_background_image', 'description' => __( 'Optional background image for the login page body.', 'invizo-headless-mode' ) ) );

		register_setting( self::OPTION_GROUP, 'invizo_headless_mode_login_hide_back_link', array( 'type' => 'boolean', 'sanitize_callback' => array( __CLASS__, 'sanitize_checkbox' ), 'default' => false ) );
		add_settings_field( 'invizo_headless_mode_login_hide_back_link', __( 'Hide "Back to site" Link', 'invizo-headless-mode' ), array( __CLASS__, 'render_checkbox_field' ), self::PAGE_SLUG, 'ahm_login_design', array( 'label_for' => 'invizo_headless_mode_login_hide_back_link', 'description' => __( 'Remove the "Go to site" link at the bottom of the login page.', 'invizo-headless-mode' ) ) );
	}

	// -------------------------------------------------------------------------
	// Page render
	// -------------------------------------------------------------------------

	public static function render_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Tab selection is a read-only admin view switch.
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';

		$tabs = array(
			'general'      => __( 'General', 'invizo-headless-mode' ),
			'login-design' => __( 'Login Page Customization', 'invizo-headless-mode' ),
			'revalidation' => __( 'Revalidation', 'invizo-headless-mode' ),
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

			<?php if ( 'revalidation' === $active_tab ) : ?>
				<div style="margin-top: 30px;">
					<h2><?php esc_html_e( 'Recent Activity', 'invizo-headless-mode' ); ?></h2>
					<?php self::render_revalidation_activity_log(); ?>
				</div>
			<?php endif; ?>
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
				$value = get_option( $option_name );

				if ( false === $value ) {
					$value = '';
				}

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
		$logo_url    = get_option( 'invizo_headless_mode_login_logo_url', '' );
		$logo_width  = absint( get_option( 'invizo_headless_mode_login_logo_width', 0 ) );
		$logo_height = absint( get_option( 'invizo_headless_mode_login_logo_height', 0 ) );
		$primary     = get_option( 'invizo_headless_mode_login_primary_color', '' );
		$btn_text    = get_option( 'invizo_headless_mode_login_button_text_color', '' );
		$bg          = get_option( 'invizo_headless_mode_login_background_color', '' );
		$hide_back   = get_option( 'invizo_headless_mode_login_hide_back_link', false );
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
		<?php $bg_img = get_option( 'invizo_headless_mode_login_background_image', '' ); ?>
		<div class="ahm-preview-wrap" id="ahm-preview-wrap"
			 style="<?php echo ! empty( $bg ) ? 'background-color:' . esc_attr( $bg ) . ';' : ''; ?><?php echo ! empty( $bg_img ) ? 'background-image:url(' . esc_url( $bg_img ) . ');background-size:cover;background-position:center;' : ''; ?>">
			<h4 style="margin:0 0 12px;font-size:13px;text-transform:uppercase;color:#3c434a;">
				<?php esc_html_e( 'Live Preview', 'invizo-headless-mode' ); ?>
			</h4>

			<div class="ahm-preview-logo" id="ahm-pv-logo-wrap">
				<img id="ahm-pv-logo-img"
					 src="<?php echo esc_url( $display_logo ); ?>"
					 alt="<?php esc_attr_e( 'Logo preview', 'invizo-headless-mode' ); ?>"
					 style="<?php echo esc_attr( $img_style ); ?>" />
			</div>

			<div class="ahm-preview-form">
				<label for="ahm-pv-user"><?php esc_html_e( 'Username or Email Address', 'invizo-headless-mode' ); ?></label>
				<input type="text" id="ahm-pv-user" value="admin@example.com" readonly />

				<label for="ahm-pv-pass"><?php esc_html_e( 'Password', 'invizo-headless-mode' ); ?></label>
				<input type="password" id="ahm-pv-pass" value="password" readonly />

				<button type="button" class="ahm-preview-btn" id="ahm-pv-btn"
						style="<?php echo ! empty( $primary ) ? 'background:' . esc_attr( $primary ) . ';' : ''; ?><?php echo ! empty( $btn_text ) ? 'color:' . esc_attr( $btn_text ) . ';' : ''; ?>">
					<?php esc_html_e( 'Log In', 'invizo-headless-mode' ); ?>
				</button>

				<div class="ahm-preview-links">
					<a href="#" id="ahm-pv-link" style="<?php echo ! empty( $primary ) ? 'color:' . esc_attr( $primary ) . ';' : ''; ?>">
						<?php esc_html_e( 'Lost your password?', 'invizo-headless-mode' ); ?>
					</a>
				</div>
				<div class="ahm-preview-links ahm-preview-back" id="ahm-pv-back-wrap" style="<?php echo ! empty( $hide_back ) ? 'display:none;' : ''; ?>">
					<a href="#" id="ahm-pv-back" style="<?php echo ! empty( $primary ) ? 'color:' . esc_attr( $primary ) . ';' : ''; ?>">
						&larr;
						<?php
						/* translators: %s: Site name. */
						echo esc_html( sprintf( __( 'Go to %s', 'invizo-headless-mode' ), $site_name ) );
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
		echo '<p>' . esc_html__( 'Brand your WordPress login page. Changes appear live in the preview panel.', 'invizo-headless-mode' ) . '</p>';
	}

	// -------------------------------------------------------------------------
	// Field renderers
	// -------------------------------------------------------------------------

	public static function render_url_field() {
		$value = get_option( 'invizo_headless_mode_front_end_url', '' );
		printf( '<input type="url" name="invizo_headless_mode_front_end_url" id="invizo_headless_mode_front_end_url" value="%s" class="regular-text" placeholder="%s" />', esc_attr( $value ), esc_attr__( 'https://my-frontend.com', 'invizo-headless-mode' ) );
		echo '<p class="description">' . esc_html__( 'All non-admin, non-API traffic will be redirected to this URL.', 'invizo-headless-mode' ) . '</p>';
	}

	public static function render_admin_slug_field() {
		$value = get_option( 'invizo_headless_mode_custom_admin_slug', '' );
		printf( '<input type="text" name="invizo_headless_mode_custom_admin_slug" id="invizo_headless_mode_custom_admin_slug" value="%s" class="regular-text" placeholder="%s" />', esc_attr( $value ), esc_attr__( 'manage', 'invizo-headless-mode' ) );
		echo '<p class="description">' . esc_html__( 'Replace "wp-admin" with a custom slug (e.g., "manage"). Leave empty to keep the default. Flush permalinks after changing.', 'invizo-headless-mode' ) . '</p>';
		if ( ! empty( $value ) ) {
			echo '<p class="description"><strong>' . esc_html__( 'Your admin URL:', 'invizo-headless-mode' ) . '</strong> <code>' . esc_html( home_url( '/' . $value . '/' ) ) . '</code></p>';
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
		$value = get_option( 'invizo_headless_mode_preview_secret', '' );
		printf( '<input type="text" name="invizo_headless_mode_preview_secret" id="invizo_headless_mode_preview_secret" value="%s" class="large-text code" readonly />', esc_attr( $value ) );
		echo '<button type="button" class="button" id="ahm-regenerate-secret">' . esc_html__( 'Regenerate', 'invizo-headless-mode' ) . '</button>';
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	public static function render_logo_uploader_field() {
		$value = get_option( 'invizo_headless_mode_login_logo_url', '' );
		?>
		<div>
			<input type="hidden" name="invizo_headless_mode_login_logo_url" id="invizo_headless_mode_login_logo_url" value="<?php echo esc_attr( $value ); ?>" />
			<button type="button" class="button ahm-upload-logo-btn" id="ahm-upload-logo-btn"><span class="dashicons dashicons-format-image"></span> <?php esc_html_e( 'Select Logo', 'invizo-headless-mode' ); ?></button>
			<button type="button" class="button button-link-delete" id="ahm-remove-logo-btn"><?php esc_html_e( 'Remove', 'invizo-headless-mode' ); ?></button>
			<p style="margin-top:10px"><img id="ahm-logo-preview" src="<?php echo esc_url( $value ); ?>" alt="<?php esc_attr_e( 'Login logo preview', 'invizo-headless-mode' ); ?>" style="max-height:120px;max-width:320px;object-fit:contain;background:#f0f0f1;padding:8px;border-radius:4px" /></p>
		</div>
		<p class="description"><?php esc_html_e( 'Recommended size: 320 x 120 px or smaller. Leave empty to use the default WordPress logo.', 'invizo-headless-mode' ); ?></p>
		<?php
	}

	public static function render_number_field( $args ) {
		$option_name = $args['label_for'];
		$value       = get_option( $option_name );
		if ( false === $value ) {
			$value = 0;
		}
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
			<button type="button" class="button ahm-upload-bg-btn"><span class="dashicons dashicons-format-image"></span> <?php esc_html_e( 'Select Image', 'invizo-headless-mode' ); ?></button>
			<button type="button" class="button button-link-delete ahm-remove-bg-btn"><?php esc_html_e( 'Remove', 'invizo-headless-mode' ); ?></button>
		</div>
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
			<code class="ahm-color-value"><?php echo ! empty( $value ) ? esc_html( $value ) : esc_html__( 'None', 'invizo-headless-mode' ); ?></code>
			<button type="button" class="button button-small ahm-reset-color" data-target="<?php echo esc_attr( $option_name ); ?>" title="<?php esc_attr_e( 'Reset color', 'invizo-headless-mode' ); ?>">
				<span class="dashicons dashicons-undo"></span>
			</button>
		</span>
		<?php
		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	public static function render_webhook_secret_field( $args ) {
		$value = get_option( 'invizo_headless_mode_webhook_secret', '' );
		if ( empty( $value ) ) {
			$value = wp_generate_password( 32, false );
			update_option( 'invizo_headless_mode_webhook_secret', $value );
		}
		printf( '<input type="text" name="invizo_headless_mode_webhook_secret" id="invizo_headless_mode_webhook_secret" value="%s" class="large-text code" readonly />', esc_attr( $value ) );
		echo '<button type="button" class="button" id="ahm-regenerate-webhook-secret">' . esc_html__( 'Regenerate', 'invizo-headless-mode' ) . '</button>';
		echo '<p class="description">' . esc_html__( 'Must match WORDPRESS_WEBHOOK_SECRET in your Next.js environment.', 'invizo-headless-mode' ) . '</p>';
	}

	public static function render_test_connection_field() {
		?>
		<button type="button" class="button" id="ahm-test-revalidation">
			<?php esc_html_e( 'Send Test Request', 'invizo-headless-mode' ); ?>
		</button>
		<span id="ahm-test-result" style="display:inline-flex;align-items:center;gap:6px;margin-left:8px;"></span>
		<?php
	}

	public static function render_revalidation_activity_log() {
		$log = \InvizoHeadlessMode\Revalidation::get_activity_log();
		if ( empty( $log ) ) {
			echo '<p><em>' . esc_html__( 'No revalidation activity recorded yet.', 'invizo-headless-mode' ) . '</em></p>';
		} else {
			?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Time', 'invizo-headless-mode' ); ?></th>
						<th><?php esc_html_e( 'URL', 'invizo-headless-mode' ); ?></th>
						<th><?php esc_html_e( 'Type', 'invizo-headless-mode' ); ?></th>
						<th><?php esc_html_e( 'Status', 'invizo-headless-mode' ); ?></th>
						<th><?php esc_html_e( 'Message', 'invizo-headless-mode' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $log as $entry ) : ?>
						<tr>
							<td><?php echo esc_html( $entry['time'] ?? '' ); ?></td>
							<td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo esc_html( $entry['url'] ?? '' ); ?></td>
							<td><?php echo esc_html( $entry['type'] ?? '' ); ?></td>
							<td><?php echo esc_html( $entry['status'] ?? '' ); ?></td>
							<td><?php echo esc_html( $entry['message'] ?? '' ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php
		}
		?>
		<p>
			<button type="button" class="button" id="ahm-clear-revalidation-log">
				<?php esc_html_e( 'Clear Log', 'invizo-headless-mode' ); ?>
			</button>
		</p>
		<?php
	}
	public static function sanitize_checkbox( $value ) {
		return (bool) $value;
	}
}
