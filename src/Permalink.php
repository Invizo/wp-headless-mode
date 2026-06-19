<?php
/**
 * Permalink restructuring handler.
 *
 * @package AdvanceHeadlessMode
 */

namespace AdvanceHeadlessMode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rewrites post/page permalinks to point at the headless front-end.
 */
class Permalink {

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		$enabled = get_option( 'advance_headless_mode_restructure_permalinks', false );
		if ( ! $enabled ) {
			return;
		}

		add_filter( 'post_link', array( __CLASS__, 'rewrite_permalink' ), 99, 3 );
		add_filter( 'page_link', array( __CLASS__, 'rewrite_permalink' ), 99, 3 );
		add_filter( 'post_type_link', array( __CLASS__, 'rewrite_permalink' ), 99, 3 );
		add_filter( 'term_link', array( __CLASS__, 'rewrite_term_link' ), 99, 3 );
		add_filter( 'home_url', array( __CLASS__, 'rewrite_home_url' ), 99, 2 );
	}

	/**
	 * Rewrite a post permalink to use the headless front-end URL.
	 *
	 * @param string  $url     The original permalink.
	 * @param WP_Post $post    The post object.
	 * @param bool    $leavename Whether to leave the post name placeholder.
	 * @return string
	 */
	public static function rewrite_permalink( $url, $post, $leavename ) {
		$front_end_url = get_option( 'advance_headless_mode_front_end_url', '' );
		if ( empty( $front_end_url ) ) {
			return $url;
		}

		$home_url = home_url();

		return str_replace( $home_url, untrailingslashit( $front_end_url ), $url );
	}

	/**
	 * Rewrite a term link to use the headless front-end URL.
	 *
	 * @param string $url     The original term link.
	 * @param object $term    The term object.
	 * @param string $taxonomy The taxonomy slug.
	 * @return string
	 */
	public static function rewrite_term_link( $url, $term, $taxonomy ) {
		$front_end_url = get_option( 'advance_headless_mode_front_end_url', '' );
		if ( empty( $front_end_url ) ) {
			return $url;
		}

		$home_url = home_url();

		return str_replace( $home_url, untrailingslashit( $front_end_url ), $url );
	}

	/**
	 * Rewrite home_url() to point to the headless front-end on the front-end.
	 *
	 * @param string $url  The home URL.
	 * @param string $path The path relative to the home URL.
	 * @return string
	 */
	public static function rewrite_home_url( $url, $path ) {
		// Only rewrite on the front-end, not in admin.
		if ( is_admin() || defined( 'REST_REQUEST' ) || defined( 'GRAPHQL_HTTP_REQUEST' ) ) {
			return $url;
		}

		$front_end_url = get_option( 'advance_headless_mode_front_end_url', '' );
		if ( empty( $front_end_url ) ) {
			return $url;
		}

		if ( '' === $path || '/' === $path || is_null( $path ) ) {
			return untrailingslashit( $front_end_url );
		}

		return untrailingslashit( $front_end_url ) . '/' . ltrim( $path, '/' );
	}
}
