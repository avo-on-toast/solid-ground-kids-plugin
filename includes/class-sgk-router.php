<?php
/**
 * URL routing for the classroom pages:
 *
 *   /class/{classroom}/{child-classroom}/{category}/{sub-category}/
 *
 * e.g. /class/downtown/grade-6-7/worship/clean-up-music/
 *
 * Works with plain permalinks too (?sgk_path=downtown/grade-6-7/worship).
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

final class SGK_Router {

	const QUERY_VAR = 'sgk_path';
	const BASE      = 'class';

	/** @var array<string, array|null> */
	private static $resolved = array();

	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'parse_query', array( __CLASS__, 'parse_query' ) );
		add_filter( 'posts_pre_query', array( __CLASS__, 'skip_main_query' ), 10, 2 );
		add_filter( 'pre_handle_404', array( __CLASS__, 'pre_handle_404' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_404' ), 1 );
		add_filter( 'redirect_canonical', array( __CLASS__, 'redirect_canonical' ) );
	}

	public static function add_rewrite_rules() {
		add_rewrite_rule( '^' . self::BASE . '/(.+?)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top' );
	}

	public static function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * The raw path for this request ('' when not a classroom page).
	 */
	public static function current_path() {
		$path = get_query_var( self::QUERY_VAR );
		return is_string( $path ) ? $path : '';
	}

	/**
	 * Stop WordPress treating our virtual pages as the blog home.
	 *
	 * @param WP_Query $query Query.
	 */
	public static function parse_query( $query ) {
		if ( $query->is_main_query() && '' !== (string) $query->get( self::QUERY_VAR ) ) {
			$query->is_home       = false;
			$query->is_front_page = false;
			$query->is_archive    = false;
		}
	}

	/**
	 * Our pages build their own queries; don't run the default posts query.
	 *
	 * @param array|null $posts Posts.
	 * @param WP_Query   $query Query.
	 */
	public static function skip_main_query( $posts, $query ) {
		if ( $query->is_main_query() && '' !== (string) $query->get( self::QUERY_VAR ) ) {
			$query->found_posts   = 0;
			$query->max_num_pages = 0;
			return array();
		}
		return $posts;
	}

	/**
	 * Our pages have no posts in the main query; don't let WordPress call
	 * that a 404 when the path is valid.
	 *
	 * @param bool     $preempt  Whether to short-circuit.
	 * @param WP_Query $wp_query Main query.
	 */
	public static function pre_handle_404( $preempt, $wp_query ) {
		$path = (string) $wp_query->get( self::QUERY_VAR );
		if ( '' !== $path && null !== self::resolve( $path ) ) {
			status_header( 200 );
			return true;
		}
		return $preempt;
	}

	public static function maybe_404() {
		$path = self::current_path();
		if ( '' !== $path && null === self::resolve( $path ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	public static function redirect_canonical( $redirect ) {
		return '' !== self::current_path() ? false : $redirect;
	}

	/**
	 * Turn a path into a classroom term and optional category term.
	 *
	 * @param string $path e.g. "downtown/grade-6-7/worship".
	 * @return array{classroom: WP_Term, category: WP_Term|null}|null
	 */
	public static function resolve( $path ) {
		$path = strtolower( trim( (string) $path, "/ \t\n" ) );
		if ( array_key_exists( $path, self::$resolved ) ) {
			return self::$resolved[ $path ];
		}

		$segments = array_values( array_filter( explode( '/', $path ), 'strlen' ) );
		$result   = null;

		$classroom = null;
		$parent    = 0;
		while ( $segments ) {
			$term = self::child_by_slug( SGK_Content::CLASSROOM, $segments[0], $parent );
			if ( ! $term ) {
				break;
			}
			$classroom = $term;
			$parent    = $term->term_id;
			array_shift( $segments );
		}

		if ( $classroom ) {
			$category = null;
			$parent   = 0;
			$ok       = true;
			foreach ( $segments as $segment ) {
				$term = self::child_by_slug( SGK_Content::CATEGORY, $segment, $parent );
				if ( ! $term ) {
					$ok = false;
					break;
				}
				$category = $term;
				$parent   = $term->term_id;
			}
			if ( $ok ) {
				$result = array(
					'classroom' => $classroom,
					'category'  => $category,
				);
			}
		}

		self::$resolved[ $path ] = $result;
		return $result;
	}

	private static function child_by_slug( $taxonomy, $slug, $parent ) {
		$slug = sanitize_title( $slug );
		if ( '' === $slug ) {
			return null;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'slug'       => $slug,
				'parent'     => (int) $parent,
				'hide_empty' => false,
				'number'     => 1,
			)
		);
		return ( ! is_wp_error( $terms ) && ! empty( $terms ) ) ? $terms[0] : null;
	}

	/**
	 * Path string for a classroom + optional category.
	 */
	public static function path_for( WP_Term $classroom, $category = null ) {
		$slugs = wp_list_pluck( sgk_term_chain( $classroom ), 'slug' );
		if ( $category instanceof WP_Term ) {
			$slugs = array_merge( $slugs, wp_list_pluck( sgk_term_chain( $category ), 'slug' ) );
		}
		return implode( '/', $slugs );
	}

	/**
	 * Public URL for a classroom + optional category.
	 */
	public static function url_for( WP_Term $classroom, $category = null ) {
		$path = self::path_for( $classroom, $category );
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( user_trailingslashit( self::BASE . '/' . $path ) );
		}
		return add_query_arg( self::QUERY_VAR, $path, home_url( '/' ) );
	}
}
