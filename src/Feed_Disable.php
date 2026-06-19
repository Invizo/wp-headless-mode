<?php
/**
 * Front-end discovery disabler.
 *
 * @package AdvanceHeadlessMode
 */

namespace AdvanceHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Disables RSS feeds, RSD links, wlwmanifest, adjacent rel links, and
 * other front-end discovery mechanisms.
 */
class Feed_Disable {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		if ( self::option_enabled( 'advance_headless_mode_disable_feeds' ) ) {
			add_action( 'init', array( __CLASS__, 'maybe_disable_feed_request' ), 0 );
			add_action( 'do_feed', array( __CLASS__, 'disable_feeds' ), -1 );
			add_action( 'do_feed_rdf', array( __CLASS__, 'disable_feeds' ), -1 );
			add_action( 'do_feed_rss', array( __CLASS__, 'disable_feeds' ), -1 );
			add_action( 'do_feed_rss2', array( __CLASS__, 'disable_feeds' ), -1 );
			add_action( 'do_feed_atom', array( __CLASS__, 'disable_feeds' ), -1 );

			// Remove feed links from head.
			remove_action( 'wp_head', 'feed_links', 2 );
			remove_action( 'wp_head', 'feed_links_extra', 3 );
		}

		if ( self::option_enabled( 'advance_headless_mode_disable_discovery' ) ) {
			remove_action( 'wp_head', 'rsd_link' );
			remove_action( 'wp_head', 'wlwmanifest_link' );
			remove_action( 'wp_head', 'rest_output_link_wp_head' );
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
			remove_action( 'wp_head', 'wp_oembed_add_host_js' );
			remove_action( 'wp_head', 'wp_shortlink_wp_head' );
			remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );
			remove_action( 'wp_head', 'rel_canonical' );
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
			remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		}
	}

	/**
	 * Kill feed requests with a 404.
	 */
	public static function disable_feeds() {
		status_header( 404 );
		nocache_headers();
		wp_die( esc_html__( 'No feeds available.', 'advance-headless-mode' ), '', array( 'response' => 404 ) );
	}

	/**
	 * Block feed URLs early, including HEAD requests.
	 */
	public static function maybe_disable_feed_request() {
		if ( ! self::is_feed_request() ) {
			return;
		}

		self::disable_feeds();
	}

	/**
	 * Determine whether the current request targets a feed.
	 *
	 * @return bool
	 */
	private static function is_feed_request() {
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$parsed      = wp_parse_url( $request_uri );
		$path        = trim( $parsed['path'] ?? '', '/' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Feed query detection is read-only request routing.
		if ( isset( $_GET['feed'] ) ) {
			return true;
		}

		if ( preg_match( '#(^|/)feed/?$#', $path ) ) {
			return true;
		}

		return (bool) preg_match( '#(^|/)(rdf|rss|rss2|atom)/?$#', $path );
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
