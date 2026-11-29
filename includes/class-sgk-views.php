<?php
/**
 * Builds the "view model" each template renders: title, intro, breadcrumbs,
 * back link and groups of cards. Templates contain no queries.
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

final class SGK_Views {

	/** @var array|null|false False = not computed yet. */
	private static $current = false;

	/**
	 * @return array|null
	 */
	public static function current() {
		if ( false !== self::$current ) {
			return self::$current;
		}
		if ( ! did_action( 'wp' ) ) {
			return null; // Too early: the main query has not run.
		}

		$view = null;
		$path = SGK_Router::current_path();

		if ( '' !== $path ) {
			$resolved = SGK_Router::resolve( $path );
			if ( $resolved ) {
				$view = self::hub( $resolved['classroom'], $resolved['category'] );
			}
		} elseif ( is_singular( SGK_Content::POST_TYPE ) ) {
			$view = self::resource( get_queried_object() );
		} elseif ( is_front_page() && ! is_paged() ) {
			$view = self::home();
		}

		/**
		 * Filter the view model before rendering.
		 *
		 * @param array|null $view View.
		 */
		self::$current = apply_filters( 'sgk_view', $view );
		return self::$current;
	}

	private static function base( $type ) {
		return array(
			'type'        => $type,
			'title'       => '',
			'intro'       => '',
			'hint'        => __( 'Use the Home button at any time, or tap a card to open a resource.', 'sgk' ),
			'scene'       => 'plain',
			'breadcrumbs' => array(
				array(
					'label' => __( 'Home', 'sgk' ),
					'url'   => home_url( '/' ),
				),
			),
			'back_url'    => '',
			'groups'      => array(),
			'resource'    => null,
			'empty'       => '',
		);
	}

	/* ------------------------------------------------------------------ */

	private static function home() {
		$view          = self::base( 'home' );
		$view['title'] = get_bloginfo( 'name' );
		$view['intro'] = get_bloginfo( 'description' );

		$items = array();
		foreach ( sgk_child_terms( SGK_Content::CLASSROOM, 0 ) as $classroom ) {
			$items[] = array(
				'kind'  => 'scene',
				'scene' => self::scene_of( $classroom ),
				'title' => $classroom->name,
				'text'  => $classroom->description,
				'url'   => SGK_Router::url_for( $classroom ),
			);
		}
		$view['groups'][] = array(
			'heading' => '',
			'items'   => $items,
		);
		$view['empty'] = __( 'No classrooms yet. Add one under Resources → Classrooms.', 'sgk' );

		return $view;
	}

	/* ------------------------------------------------------------------ */

	private static function hub( WP_Term $classroom, $category ) {
		$view          = self::base( $category && ! sgk_child_terms( SGK_Content::CATEGORY, $category->term_id ) ? 'list' : 'hub' );
		$view['scene'] = self::scene_of( $classroom );
		self::add_crumbs( $view, $classroom, $category );

		$intro_term    = $category ? $category : $classroom;
		$view['intro'] = (string) get_term_meta( $intro_term->term_id, 'sgk_intro', true );

		if ( ! $category ) {
			$view['title'] = $classroom->name;
		} elseif ( 0 === (int) $category->parent ) {
			/* translators: 1: classroom, 2: category. e.g. "Grade 6–7 Worship". */
			$view['title'] = sprintf( _x( '%1$s %2$s', 'classroom + category page title', 'sgk' ), $classroom->name, $category->name );
		} else {
			$view['title'] = $category->name;
		}

		$child_rooms = $category ? array() : sgk_child_terms( SGK_Content::CLASSROOM, $classroom->term_id );

		if ( $child_rooms ) {
			// Downtown → Main Service, Grade 1–3, ...
			$view['intro'] = $view['intro'] ? $view['intro'] : __( 'Choose the classroom you are serving in today.', 'sgk' );
			$view['groups'][] = array(
				'heading' => '',
				'items'   => array_map(
					static function ( $room ) {
						return array(
							'kind'  => 'link',
							'title' => $room->name,
							'text'  => $room->description,
							'url'   => SGK_Router::url_for( $room ),
						);
					},
					$child_rooms
				),
			);
			return $view;
		}

		$child_categories = sgk_child_terms( SGK_Content::CATEGORY, $category ? $category->term_id : 0 );

		if ( $child_categories ) {
			// Slides / Worship / Bible Story, or Sunday Worship / Background Music / ...
			$view['intro'] = $view['intro'] ? $view['intro'] : __( 'Choose what you need for today’s class.', 'sgk' );
			$view['groups'][] = array(
				'heading' => '',
				'items'   => array_map(
					static function ( $cat ) use ( $classroom ) {
						return array(
							'kind'  => 'link',
							'title' => $cat->name,
							'text'  => $cat->description,
							'url'   => SGK_Router::url_for( $classroom, $cat ),
						);
					},
					$child_categories
				),
			);
			$view['empty'] = __( 'No categories yet. Add one under Resources → Categories.', 'sgk' );
			return $view;
		}

		if ( ! $category ) {
			$view['empty'] = __( 'No categories yet. Add one under Resources → Categories.', 'sgk' );
			return $view;
		}

		// Last level: the actual lessons / songs / videos.
		$view['intro']  = $view['intro'] ? $view['intro'] : __( 'Choose one to open.', 'sgk' );
		$view['groups'] = self::resource_groups( $classroom, $category );
		$view['empty']  = __( 'Nothing here yet. Resources added in WordPress will appear here.', 'sgk' );

		return $view;
	}

	/**
	 * Resources for a classroom + leaf category, grouped by series.
	 *
	 * A resource ticked for a parent classroom (e.g. "Downtown") shows in
	 * every child classroom too.
	 */
	private static function resource_groups( WP_Term $classroom, WP_Term $category ) {
		$classroom_ids = array_merge(
			array( $classroom->term_id ),
			array_map( 'intval', get_ancestors( $classroom->term_id, SGK_Content::CLASSROOM, 'taxonomy' ) )
		);

		$query = new WP_Query(
			array(
				'post_type'              => SGK_Content::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => 500,
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => true,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					'relation' => 'AND',
					array(
						'taxonomy'         => SGK_Content::CLASSROOM,
						'field'            => 'term_id',
						'terms'            => $classroom_ids,
						'include_children' => false,
					),
					array(
						'taxonomy'         => SGK_Content::CATEGORY,
						'field'            => 'term_id',
						'terms'            => array( $category->term_id ),
						'include_children' => false,
					),
				),
			)
		);

		$from    = SGK_Router::path_for( $classroom, $category );
		$series  = array(); // term_id => group, in order of newest lesson first.
		$loose   = array();

		foreach ( $query->posts as $post ) {
			$data = SGK_Content::resource_data( $post );
			$card = self::resource_card( $post, $data, $from );

			if ( $data['series'] ) {
				$sid = $data['series']->term_id;
				if ( ! isset( $series[ $sid ] ) ) {
					$series[ $sid ] = array(
						'heading'    => $data['series']->name,
						'subheading' => $data['series']->description,
						'items'      => array(),
					);
				}
				$series[ $sid ]['items'][] = $card;
			} else {
				$loose[] = $card;
			}
		}

		// Within a series: Lesson 1, 2, 3 … (unnumbered last, oldest first).
		foreach ( $series as &$group ) {
			usort(
				$group['items'],
				static function ( $a, $b ) {
					$la = $a['lesson'] ? $a['lesson'] : PHP_INT_MAX;
					$lb = $b['lesson'] ? $b['lesson'] : PHP_INT_MAX;
					if ( $la !== $lb ) {
						return $la < $lb ? -1 : 1;
					}
					return strcmp( $a['date'], $b['date'] );
				}
			);
		}
		unset( $group );

		$groups = array_values( $series );
		if ( $loose ) {
			// No series (e.g. songs): numbered ones first, then A–Z.
			usort(
				$loose,
				static function ( $a, $b ) {
					$la = $a['lesson'] ? $a['lesson'] : PHP_INT_MAX;
					$lb = $b['lesson'] ? $b['lesson'] : PHP_INT_MAX;
					if ( $la !== $lb ) {
						return $la < $lb ? -1 : 1;
					}
					return strnatcasecmp( $a['title'], $b['title'] );
				}
			);
			$groups[] = array(
				'heading'    => $groups ? __( 'More', 'sgk' ) : '',
				'subheading' => '',
				'items'      => $loose,
			);
		}
		return $groups;
	}

	private static function resource_card( WP_Post $post, array $data, $from ) {
		$image = '';
		if ( has_post_thumbnail( $post ) ) {
			$image = (string) get_the_post_thumbnail_url( $post, 'medium_large' );
		} elseif ( 'video' === $data['type'] && $data['youtube_id'] ) {
			$image = 'https://i.ytimg.com/vi/' . rawurlencode( $data['youtube_id'] ) . '/hqdefault.jpg';
		} elseif ( 'slides' === $data['type'] && $data['pdf_id'] ) {
			// WordPress makes a preview image of PDFs when the host supports it.
			$src = wp_get_attachment_image_src( $data['pdf_id'], 'medium_large' );
			if ( $src ) {
				$image = $src[0];
			}
		}

		return array(
			'kind'   => $data['type'],
			'title'  => get_the_title( $post ),
			'text'   => $data['summary'],
			'url'    => add_query_arg( 'from', $from, get_permalink( $post ) ),
			'image'  => $image,
			'lesson' => $data['lesson'],
			/* translators: %d: lesson number. */
			'badge'  => $data['lesson'] ? sprintf( __( 'Lesson %d', 'sgk' ), $data['lesson'] ) : '',
			'date'   => $post->post_date_gmt,
		);
	}

	/* ------------------------------------------------------------------ */

	private static function resource( WP_Post $post ) {
		$data = SGK_Content::resource_data( $post );
		$view = self::base( 'resource' );

		list( $classroom, $category ) = self::resource_context( $post );

		if ( $classroom ) {
			$view['scene'] = self::scene_of( $classroom );
			self::add_crumbs( $view, $classroom, $category, true );
		}
		$view['breadcrumbs'][] = array(
			'label' => get_the_title( $post ),
			'url'   => '',
		);

		$view['title'] = get_the_title( $post );

		$meta = array();
		if ( $data['series'] ) {
			$meta[] = $data['series']->name;
		}
		if ( $data['lesson'] ) {
			/* translators: %d: lesson number. */
			$meta[] = sprintf( __( 'Lesson %d', 'sgk' ), $data['lesson'] );
		}
		$view['intro'] = implode( ' · ', $meta );

		if ( 'slides' === $data['type'] ) {
			$view['hint'] = __( 'Use the arrow buttons (or ◀ ▶ on the keyboard or remote) to move through the slides. Press F for full screen.', 'sgk' );
		} else {
			$view['hint'] = __( 'Press Play, then Full screen. On a remote, OK plays and pauses.', 'sgk' );
		}

		$view['resource'] = $data;
		return $view;
	}

	/**
	 * Which classroom + category to show in the breadcrumb for a resource.
	 * Uses ?from= (set by the card that was clicked) when it is valid.
	 *
	 * @return array{0: WP_Term|null, 1: WP_Term|null}
	 */
	private static function resource_context( WP_Post $post ) {
		$rooms = get_the_terms( $post, SGK_Content::CLASSROOM );
		$cats  = get_the_terms( $post, SGK_Content::CATEGORY );
		$rooms = ( $rooms && ! is_wp_error( $rooms ) ) ? $rooms : array();
		$cats  = ( $cats && ! is_wp_error( $cats ) ) ? $cats : array();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation hint.
		$from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		if ( $from ) {
			$resolved = SGK_Router::resolve( $from );
			if ( $resolved && $resolved['category'] ) {
				$allowed_rooms = array_merge(
					array( $resolved['classroom']->term_id ),
					array_map( 'intval', get_ancestors( $resolved['classroom']->term_id, SGK_Content::CLASSROOM, 'taxonomy' ) )
				);
				$in_room = (bool) array_intersect( $allowed_rooms, wp_list_pluck( $rooms, 'term_id' ) );
				$in_cat  = in_array( $resolved['category']->term_id, wp_list_pluck( $cats, 'term_id' ), true );
				if ( $in_room && $in_cat ) {
					return array( $resolved['classroom'], $resolved['category'] );
				}
			}
		}

		// Fallback: the most specific classroom it is in.
		$room = null;
		foreach ( $rooms as $candidate ) {
			if ( ! $room || count( get_ancestors( $candidate->term_id, SGK_Content::CLASSROOM, 'taxonomy' ) ) > count( get_ancestors( $room->term_id, SGK_Content::CLASSROOM, 'taxonomy' ) ) ) {
				$room = $candidate;
			}
		}
		return array( $room, $cats ? $cats[0] : null );
	}

	/* ------------------------------------------------------------------ */

	/**
	 * Breadcrumbs: Home › Downtown › Grade 6–7 › Worship › Clean-Up Music.
	 * Also sets the Back button to the previous crumb.
	 */
	private static function add_crumbs( array &$view, WP_Term $classroom, $category, $all_linked = false ) {
		foreach ( sgk_term_chain( $classroom ) as $room ) {
			$view['breadcrumbs'][] = array(
				'label' => $room->name,
				'url'   => SGK_Router::url_for( $room ),
			);
		}
		if ( $category instanceof WP_Term ) {
			foreach ( sgk_term_chain( $category ) as $cat ) {
				$view['breadcrumbs'][] = array(
					'label' => $cat->name,
					'url'   => SGK_Router::url_for( $classroom, $cat ),
				);
			}
		}

		$count = count( $view['breadcrumbs'] );
		if ( $all_linked ) {
			$view['back_url'] = $view['breadcrumbs'][ $count - 1 ]['url'];
		} else {
			$view['back_url']                            = $view['breadcrumbs'][ $count - 2 ]['url'];
			$view['breadcrumbs'][ $count - 1 ]['url']    = ''; // Current page.
		}
	}

	/**
	 * Visual scene of a classroom (inherited from its top-level classroom).
	 */
	private static function scene_of( WP_Term $classroom ) {
		$chain = sgk_term_chain( $classroom );
		$scene = (string) get_term_meta( $chain[0]->term_id, 'sgk_scene', true );
		return in_array( $scene, array( 'park', 'city', 'plain' ), true ) ? $scene : 'plain';
	}
}
