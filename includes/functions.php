<?php
/**
 * Public helper functions. Themes may call these.
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

/**
 * The view model for the current request, or null when the request is not
 * one of ours (e.g. an ordinary page).
 *
 * @return array|null
 */
function sgk_get_view() {
	return SGK_Views::current();
}

/**
 * Extract an 11-character YouTube video ID from a URL (or a bare ID).
 *
 * Accepts watch, youtu.be, shorts, live and embed URLs. Returns '' when the
 * value is not a YouTube link.
 *
 * @param string $url URL or ID.
 * @return string
 */
function sgk_youtube_id( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( preg_match( '~^[A-Za-z0-9_-]{11}$~', $url ) ) {
		return $url;
	}

	$parts = wp_parse_url( $url );
	if ( empty( $parts['host'] ) ) {
		return '';
	}

	$host = strtolower( preg_replace( '/^(www\.|m\.|music\.)/i', '', $parts['host'] ) );
	$path = isset( $parts['path'] ) ? $parts['path'] : '';
	$id   = '';

	if ( 'youtu.be' === $host ) {
		$segments = explode( '/', trim( $path, '/' ) );
		$id       = $segments[0];
	} elseif ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com' ), true ) ) {
		$query = array();
		if ( ! empty( $parts['query'] ) ) {
			parse_str( $parts['query'], $query );
		}
		if ( ! empty( $query['v'] ) && is_string( $query['v'] ) ) {
			$id = $query['v'];
		} elseif ( preg_match( '~^/(?:embed|shorts|live|v)/([^/?#]+)~', $path, $m ) ) {
			$id = $m[1];
		}
	}

	return preg_match( '~^[A-Za-z0-9_-]{11}$~', $id ) ? $id : '';
}

/**
 * Child terms of a parent, sorted by the "Order" field then name.
 *
 * @param string $taxonomy Taxonomy.
 * @param int    $parent   Parent term ID (0 for top level).
 * @return WP_Term[]
 */
function sgk_child_terms( $taxonomy, $parent = 0 ) {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'parent'     => (int) $parent,
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort(
		$terms,
		static function ( $a, $b ) {
			$oa = (int) get_term_meta( $a->term_id, 'sgk_order', true );
			$ob = (int) get_term_meta( $b->term_id, 'sgk_order', true );
			if ( $oa !== $ob ) {
				return $oa - $ob;
			}
			return strnatcasecmp( $a->name, $b->name );
		}
	);
	return $terms;
}

/**
 * Terms from the top-level ancestor down to (and including) the given term.
 *
 * @param WP_Term $term Term.
 * @return WP_Term[]
 */
function sgk_term_chain( $term ) {
	$chain = array( $term );
	foreach ( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) as $ancestor_id ) {
		$ancestor = get_term( $ancestor_id, $term->taxonomy );
		if ( $ancestor instanceof WP_Term ) {
			array_unshift( $chain, $ancestor );
		}
	}
	return $chain;
}

/**
 * Small inline SVG icons used by the templates.
 *
 * @param string $name Icon name.
 * @return string SVG markup (trusted, static).
 */
function sgk_icon( $name ) {
	$paths = array(
		'back'       => '<path d="M19 12H5M11 18l-6-6 6-6"/>',
		'home'       => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 9.5V20h13V9.5"/><path d="M10 20v-5h4v5"/>',
		'play'       => '<path d="M8 5.5v13l11-6.5z" fill="currentColor"/>',
		'pause'      => '<path d="M8 5h3v14H8zM13 5h3v14h-3z" fill="currentColor"/>',
		'restart'    => '<path d="M4 12a8 8 0 1 0 2.5-5.8"/><path d="M4 4v4h4"/>',
		'fullscreen' => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
		'prev'       => '<path d="M15 5l-7 7 7 7"/>',
		'next'       => '<path d="M9 5l7 7-7 7"/>',
		'slides'     => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M12 17v3M8 20h8"/>',
		'video'      => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10 9.5v5l4.5-2.5z" fill="currentColor"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="sgk-icon sgk-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}
