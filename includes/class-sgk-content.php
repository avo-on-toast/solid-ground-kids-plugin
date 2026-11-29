<?php
/**
 * Content model: the Resource post type, the Classroom / Category / Series
 * taxonomies, the Teacher role and the starter structure.
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

final class SGK_Content {

	const POST_TYPE = 'sgk_resource';
	const CLASSROOM = 'sgk_classroom';
	const CATEGORY  = 'sgk_category';
	const SERIES    = 'sgk_series';
	const ROLE      = 'sgk_teacher';

	/** Capability for editing the classroom / category structure. */
	const CAP_STRUCTURE = 'manage_sgk_structure';

	/** Capability for creating and editing series. */
	const CAP_SERIES = 'manage_sgk_series';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 20 );
	}

	/**
	 * After a plugin update (which does not re-run activation), refresh roles
	 * and rewrite rules once.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'sgk_db_version' ) === SGK_VERSION ) {
			return;
		}
		self::setup_roles();
		flush_rewrite_rules();
		update_option( 'sgk_db_version', SGK_VERSION );
	}

	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'                  => __( 'Resources', 'sgk' ),
					'singular_name'         => __( 'Resource', 'sgk' ),
					'menu_name'             => __( 'Resources', 'sgk' ),
					'all_items'             => __( 'All Resources', 'sgk' ),
					'add_new'               => __( 'Add New Resource', 'sgk' ),
					'add_new_item'          => __( 'Add New Resource', 'sgk' ),
					'edit_item'             => __( 'Edit Resource', 'sgk' ),
					'new_item'              => __( 'New Resource', 'sgk' ),
					'view_item'             => __( 'View Resource', 'sgk' ),
					'search_items'          => __( 'Search Resources', 'sgk' ),
					'not_found'             => __( 'No resources yet.', 'sgk' ),
					'not_found_in_trash'    => __( 'No resources in the bin.', 'sgk' ),
					'featured_image'        => __( 'Card picture (optional)', 'sgk' ),
					'set_featured_image'    => __( 'Choose a card picture', 'sgk' ),
					'remove_featured_image' => __( 'Remove card picture', 'sgk' ),
					'use_featured_image'    => __( 'Use as card picture', 'sgk' ),
				),
				'public'              => true,
				'exclude_from_search' => true,
				'show_in_rest'        => false, // Classic edit screen: simpler for teachers, smaller API surface.
				'show_in_nav_menus'   => false,
				'has_archive'         => false,
				'menu_position'       => 5,
				'menu_icon'           => 'dashicons-welcome-learn-more',
				'supports'            => array( 'title', 'thumbnail' ),
				'rewrite'             => array(
					'slug'       => 'resource',
					'with_front' => false,
				),
				'capability_type'     => array( 'sgk_resource', 'sgk_resources' ),
				'map_meta_cap'        => true,
			)
		);

		$structure_caps = array(
			'manage_terms' => self::CAP_STRUCTURE,
			'edit_terms'   => self::CAP_STRUCTURE,
			'delete_terms' => self::CAP_STRUCTURE,
			'assign_terms' => 'edit_sgk_resources',
		);

		$private_tax = array(
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_nav_menus'  => false,
			'show_in_rest'       => false,
			'show_tagcloud'      => false,
			'show_admin_column'  => true,
			'query_var'          => true, // Admin list filtering only (publicly_queryable is false).
			'rewrite'            => false,
			'meta_box_cb'        => false, // We provide friendlier boxes in SGK_Admin.
		);

		register_taxonomy(
			self::CLASSROOM,
			self::POST_TYPE,
			array_merge(
				$private_tax,
				array(
					'hierarchical' => true,
					'capabilities' => $structure_caps,
					'labels'       => array(
						'name'              => __( 'Classrooms', 'sgk' ),
						'singular_name'     => __( 'Classroom', 'sgk' ),
						'all_items'         => __( 'All Classrooms', 'sgk' ),
						'edit_item'         => __( 'Edit Classroom', 'sgk' ),
						'add_new_item'      => __( 'Add New Classroom', 'sgk' ),
						'parent_item'       => __( 'Parent Classroom', 'sgk' ),
						'parent_item_colon' => __( 'Parent Classroom:', 'sgk' ),
						'search_items'      => __( 'Search Classrooms', 'sgk' ),
						'not_found'         => __( 'No classrooms found.', 'sgk' ),
					),
				)
			)
		);

		register_taxonomy(
			self::CATEGORY,
			self::POST_TYPE,
			array_merge(
				$private_tax,
				array(
					'hierarchical' => true,
					'capabilities' => $structure_caps,
					'labels'       => array(
						'name'              => __( 'Categories', 'sgk' ),
						'singular_name'     => __( 'Category', 'sgk' ),
						'all_items'         => __( 'All Categories', 'sgk' ),
						'edit_item'         => __( 'Edit Category', 'sgk' ),
						'add_new_item'      => __( 'Add New Category', 'sgk' ),
						'parent_item'       => __( 'Parent Category', 'sgk' ),
						'parent_item_colon' => __( 'Parent Category:', 'sgk' ),
						'search_items'      => __( 'Search Categories', 'sgk' ),
						'not_found'         => __( 'No categories found.', 'sgk' ),
					),
				)
			)
		);

		register_taxonomy(
			self::SERIES,
			self::POST_TYPE,
			array_merge(
				$private_tax,
				array(
					'hierarchical' => false,
					'capabilities' => array(
						'manage_terms' => self::CAP_SERIES,
						'edit_terms'   => self::CAP_SERIES,
						'delete_terms' => self::CAP_SERIES,
						'assign_terms' => 'edit_sgk_resources',
					),
					'labels'       => array(
						'name'          => __( 'Series', 'sgk' ),
						'singular_name' => __( 'Series', 'sgk' ),
						'all_items'     => __( 'All Series', 'sgk' ),
						'edit_item'     => __( 'Edit Series', 'sgk' ),
						'add_new_item'  => __( 'Add New Series', 'sgk' ),
						'search_items'  => __( 'Search Series', 'sgk' ),
						'not_found'     => __( 'No series yet.', 'sgk' ),
						'back_to_items' => __( '← Back to Series', 'sgk' ),
					),
				)
			)
		);
	}

	/**
	 * Primitive capabilities generated by capability_type sgk_resource(s).
	 *
	 * @return string[]
	 */
	public static function resource_caps() {
		return array(
			'edit_sgk_resources',
			'edit_others_sgk_resources',
			'edit_private_sgk_resources',
			'edit_published_sgk_resources',
			'publish_sgk_resources',
			'read_private_sgk_resources',
			'delete_sgk_resources',
			'delete_others_sgk_resources',
			'delete_private_sgk_resources',
			'delete_published_sgk_resources',
		);
	}

	public static function setup_roles() {
		$teacher_caps = array(
			'read'           => true,
			'upload_files'   => true,
			self::CAP_SERIES => true,
		);
		foreach ( self::resource_caps() as $cap ) {
			$teacher_caps[ $cap ] = true;
		}

		remove_role( self::ROLE );
		add_role( self::ROLE, __( 'Kids Teacher', 'sgk' ), $teacher_caps );

		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			foreach ( array_keys( $teacher_caps ) as $cap ) {
				$role->add_cap( $cap );
			}
			$role->add_cap( self::CAP_STRUCTURE );
		}
	}

	public static function activate() {
		self::register();
		self::setup_roles();
		self::seed_structure();
		SGK_Router::add_rewrite_rules();
		flush_rewrite_rules();
		update_option( 'sgk_db_version', SGK_VERSION );
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	/**
	 * Create the starter classrooms and categories, but only on a site that
	 * has none yet, so re-activating never duplicates or overwrites anything.
	 */
	public static function seed_structure() {
		$tree = array(
			self::CLASSROOM => array(
				array(
					'name'  => 'Noah’s Park',
					'slug'  => 'noahs-park',
					'desc'  => 'Resources for ages 3–5',
					'scene' => 'park',
					'intro' => 'Choose the resource your Noah’s Park team needs today.',
				),
				array(
					'name'     => 'Downtown',
					'slug'     => 'downtown',
					'desc'     => 'Main Service • Grade 1–3 • Grade 4–5 • Grade 6–7',
					'scene'    => 'city',
					'intro'    => 'Choose the classroom you are serving in today.',
					'children' => array(
						array(
							'name' => 'Main Service',
							'slug' => 'main-service',
							'desc' => 'Open classroom resources',
						),
						array(
							'name' => 'Grade 1–3',
							'slug' => 'grade-1-3',
							'desc' => 'Open classroom resources',
						),
						array(
							'name' => 'Grade 4–5',
							'slug' => 'grade-4-5',
							'desc' => 'Open classroom resources',
						),
						array(
							'name' => 'Grade 6–7',
							'slug' => 'grade-6-7',
							'desc' => 'Open classroom resources',
						),
					),
				),
			),
			self::CATEGORY  => array(
				array(
					'name'     => 'Slides',
					'slug'     => 'slides',
					'desc'     => 'Welcome and Bible story presentations',
					'intro'    => 'Choose the presentation you need for today’s class.',
					'children' => array(
						array(
							'name' => 'Welcome Slides',
							'slug' => 'welcome-slides',
							'desc' => 'Weekly welcome presentation.',
							'intro' => 'Choose this week’s welcome slides.',
						),
						array(
							'name' => 'Bible Verse / Story Slides',
							'slug' => 'bible-verse-story-slides',
							'desc' => 'Weekly memory verse or Bible story presentation.',
							'intro' => 'Choose a lesson to present.',
						),
					),
				),
				array(
					'name'     => 'Worship',
					'slug'     => 'worship',
					'desc'     => 'Ready-to-play music for every moment',
					'intro'    => 'Choose a ready-to-play music folder for your classroom.',
					'children' => array(
						array(
							'name' => 'Sunday Worship',
							'slug' => 'sunday-worship',
							'desc' => 'Ready-to-play praise and worship songs',
							'intro' => 'Tap a song to play it.',
						),
						array(
							'name' => 'Background Music',
							'slug' => 'background-music',
							'desc' => 'Gentle music for welcome time and activities',
							'intro' => 'Tap a track to play it.',
						),
						array(
							'name' => 'Clean-Up Music',
							'slug' => 'clean-up-music',
							'desc' => 'Happy songs for packing away together',
							'intro' => 'Tap a song to play it.',
						),
					),
				),
				array(
					'name'  => 'Bible Story',
					'slug'  => 'bible-story',
					'desc'  => 'Watch the Bible story together',
					'intro' => 'Choose a lesson to watch.',
				),
			),
		);

		foreach ( $tree as $taxonomy => $items ) {
			$existing = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'number'     => 1,
					'fields'     => 'ids',
				)
			);
			if ( ! empty( $existing ) && ! is_wp_error( $existing ) ) {
				continue;
			}
			self::insert_terms( $taxonomy, $items, 0 );
		}
	}

	private static function insert_terms( $taxonomy, $items, $parent ) {
		foreach ( array_values( $items ) as $index => $item ) {
			$result = wp_insert_term(
				$item['name'],
				$taxonomy,
				array(
					'slug'        => $item['slug'],
					'description' => $item['desc'],
					'parent'      => $parent,
				)
			);
			if ( is_wp_error( $result ) ) {
				continue;
			}
			$term_id = (int) $result['term_id'];
			update_term_meta( $term_id, 'sgk_order', $index + 1 );
			if ( ! empty( $item['scene'] ) ) {
				update_term_meta( $term_id, 'sgk_scene', $item['scene'] );
			}
			if ( ! empty( $item['intro'] ) ) {
				update_term_meta( $term_id, 'sgk_intro', $item['intro'] );
			}
			if ( ! empty( $item['children'] ) ) {
				self::insert_terms( $taxonomy, $item['children'], $term_id );
			}
		}
	}

	/**
	 * Resource details in one place.
	 *
	 * @param int|WP_Post $post Post.
	 * @return array
	 */
	public static function resource_data( $post ) {
		$post = get_post( $post );
		$id   = $post->ID;
		$type = get_post_meta( $id, '_sgk_type', true );

		$data = array(
			'type'       => in_array( $type, array( 'video', 'slides' ), true ) ? $type : 'video',
			'youtube_id' => (string) get_post_meta( $id, '_sgk_youtube_id', true ),
			'pdf_id'     => (int) get_post_meta( $id, '_sgk_pdf_id', true ),
			'lesson'     => (int) get_post_meta( $id, '_sgk_lesson', true ),
			'summary'    => (string) get_post_meta( $id, '_sgk_summary', true ),
			'series'     => null,
		);

		$series = get_the_terms( $id, self::SERIES );
		if ( $series && ! is_wp_error( $series ) ) {
			$data['series'] = $series[0];
		}

		$data['pdf_url'] = $data['pdf_id'] ? (string) wp_get_attachment_url( $data['pdf_id'] ) : '';
		$data['ready']   = ( 'video' === $data['type'] && $data['youtube_id'] ) || ( 'slides' === $data['type'] && $data['pdf_url'] );

		return $data;
	}
}
