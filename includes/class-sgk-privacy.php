<?php
/**
 * Keep the site out of search engines (it is for the teaching team, not the
 * public). Belt and braces on top of Settings → Reading → "Discourage search
 * engines from indexing this site".
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

final class SGK_Privacy {

	public static function init() {
		add_filter( 'wp_robots', array( __CLASS__, 'robots_meta' ), 99 );
		add_action( 'send_headers', array( __CLASS__, 'robots_header' ) );
		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), 99 );
		add_filter( 'wp_sitemaps_enabled', '__return_false' );
	}

	public static function robots_meta( $robots ) {
		unset( $robots['max-image-preview'] );
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
		return $robots;
	}

	public static function robots_header() {
		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
	}

	public static function robots_txt() {
		return "User-agent: *\nDisallow: /\n";
	}
}
