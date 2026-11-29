<?php
/**
 * Admin screens: the resource edit form, classroom / category settings,
 * list-table columns and filters, and a short "how to" on the dashboard.
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

final class SGK_Admin {

	const NONCE = 'sgk_resource_nonce';

	public static function init() {
		add_action( 'add_meta_boxes_' . SGK_Content::POST_TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . SGK_Content::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'incomplete_notice' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
		add_filter( 'admin_post_thumbnail_html', array( __CLASS__, 'thumbnail_help' ), 10, 2 );

		// List table.
		add_filter( 'manage_' . SGK_Content::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . SGK_Content::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'filters' ) );

		// Term fields.
		foreach ( array( SGK_Content::CLASSROOM, SGK_Content::CATEGORY ) as $tax ) {
			add_action( $tax . '_add_form_fields', array( __CLASS__, 'term_fields_add' ) );
			add_action( $tax . '_edit_form_fields', array( __CLASS__, 'term_fields_edit' ), 10, 2 );
			add_action( 'created_' . $tax, array( __CLASS__, 'save_term' ), 10, 1 );
			add_action( 'edited_' . $tax, array( __CLASS__, 'save_term' ), 10, 1 );
		}

		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard_widget' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Edit screen                                                          */
	/* ------------------------------------------------------------------ */

	public static function title_placeholder( $text, $post ) {
		return SGK_Content::POST_TYPE === $post->post_type ? __( 'Title, e.g. “David and Goliath” or “Our God Is So Big”', 'sgk' ) : $text;
	}

	public static function messages( $messages ) {
		$post = get_post();
		$view = $post ? ' <a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html__( 'View it', 'sgk' ) . '</a>' : '';
		$messages[ SGK_Content::POST_TYPE ] = array(
			1  => __( 'Resource updated.', 'sgk' ) . $view,
			4  => __( 'Resource updated.', 'sgk' ),
			6  => __( 'Resource published.', 'sgk' ) . $view,
			7  => __( 'Resource saved.', 'sgk' ),
			8  => __( 'Resource submitted.', 'sgk' ),
			9  => __( 'Resource scheduled.', 'sgk' ),
			10 => __( 'Draft saved.', 'sgk' ),
		);
		return $messages;
	}

	public static function thumbnail_help( $html, $post_id ) {
		if ( SGK_Content::POST_TYPE !== get_post_type( $post_id ) ) {
			return $html;
		}
		return $html . '<p class="description">' . esc_html__( 'The picture on this resource’s card. Best as a wide (16:9) image, e.g. the first slide exported as a PNG/JPG from Canva. Videos use their YouTube thumbnail if you leave this empty.', 'sgk' ) . '</p>';
	}

	public static function meta_boxes() {
		add_meta_box( 'sgk-content', __( 'Video or slides', 'sgk' ), array( __CLASS__, 'box_content' ), null, 'normal', 'high' );
		// Card picture: moved from the sidebar to under the video/PDF so it's easy to find.
		remove_meta_box( 'postimagediv', SGK_Content::POST_TYPE, 'side' );
		add_meta_box( 'postimagediv', __( 'Card picture (optional)', 'sgk' ), 'post_thumbnail_meta_box', null, 'normal', 'high' );
		add_meta_box( 'sgk-place', __( 'Where should it appear?', 'sgk' ), array( __CLASS__, 'box_place' ), null, 'normal', 'high' );
		add_meta_box( 'sgk-series', __( 'Series', 'sgk' ), array( __CLASS__, 'box_series' ), null, 'side', 'default' );
	}

	public static function box_content( WP_Post $post ) {
		$data = SGK_Content::resource_data( $post );
		$url  = (string) get_post_meta( $post->ID, '_sgk_youtube_url', true );
		wp_nonce_field( 'sgk_save_resource', self::NONCE );
		?>
		<fieldset class="sgk-field">
			<legend class="sgk-label"><?php esc_html_e( 'What is it?', 'sgk' ); ?></legend>
			<label class="sgk-choice"><input type="radio" name="sgk_type" value="video" <?php checked( 'video', $data['type'] ); ?>> <?php esc_html_e( 'A YouTube video or song', 'sgk' ); ?></label>
			<label class="sgk-choice"><input type="radio" name="sgk_type" value="slides" <?php checked( 'slides', $data['type'] ); ?>> <?php esc_html_e( 'Slides (PDF)', 'sgk' ); ?></label>
		</fieldset>

		<div class="sgk-field" data-sgk-show="video">
			<label class="sgk-label" for="sgk_youtube_url"><?php esc_html_e( 'YouTube link', 'sgk' ); ?></label>
			<input type="url" class="large-text" id="sgk_youtube_url" name="sgk_youtube_url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://www.youtube.com/watch?v=…">
			<p class="description"><?php esc_html_e( 'On YouTube, press Share → Copy, then paste here.', 'sgk' ); ?></p>
			<?php if ( $url && ! $data['youtube_id'] ) : ?>
				<p class="sgk-error"><?php esc_html_e( 'That doesn’t look like a YouTube video link. Please check it.', 'sgk' ); ?></p>
			<?php elseif ( $data['youtube_id'] ) : ?>
				<img class="sgk-yt-preview" src="<?php echo esc_url( 'https://i.ytimg.com/vi/' . rawurlencode( $data['youtube_id'] ) . '/mqdefault.jpg' ); ?>" alt="" width="240" height="135">
			<?php endif; ?>
		</div>

		<div class="sgk-field" data-sgk-show="slides">
			<span class="sgk-label"><?php esc_html_e( 'PDF file', 'sgk' ); ?></span>
			<input type="hidden" name="sgk_pdf_id" id="sgk_pdf_id" value="<?php echo esc_attr( $data['pdf_id'] ? $data['pdf_id'] : '' ); ?>">
			<p>
				<strong id="sgk_pdf_name"><?php echo $data['pdf_id'] ? esc_html( wp_basename( (string) get_attached_file( $data['pdf_id'] ) ) ) : esc_html__( 'No PDF chosen yet.', 'sgk' ); ?></strong>
			</p>
			<p>
				<button type="button" class="button button-secondary" id="sgk_pdf_choose"><?php esc_html_e( 'Upload or choose PDF', 'sgk' ); ?></button>
				<button type="button" class="button-link sgk-remove" id="sgk_pdf_remove" <?php echo $data['pdf_id'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove', 'sgk' ); ?></button>
			</p>
			<p class="description"><?php esc_html_e( 'In Canva: Share → Download → PDF Standard. In PowerPoint/Keynote: File → Export → PDF.', 'sgk' ); ?></p>
		</div>

		<div class="sgk-field">
			<label class="sgk-label" for="sgk_summary"><?php esc_html_e( 'Short description (optional)', 'sgk' ); ?></label>
			<textarea class="large-text" rows="2" maxlength="200" id="sgk_summary" name="sgk_summary"><?php echo esc_textarea( $data['summary'] ); ?></textarea>
			<p class="description"><?php esc_html_e( 'Shown under the title on the card.', 'sgk' ); ?></p>
		</div>
		<?php
	}

	public static function box_place( WP_Post $post ) {
		$chosen_rooms = wp_get_object_terms( $post->ID, SGK_Content::CLASSROOM, array( 'fields' => 'ids' ) );
		$chosen_cats  = wp_get_object_terms( $post->ID, SGK_Content::CATEGORY, array( 'fields' => 'ids' ) );
		$chosen_rooms = is_wp_error( $chosen_rooms ) ? array() : array_map( 'intval', $chosen_rooms );
		$chosen_cat   = ( ! is_wp_error( $chosen_cats ) && $chosen_cats ) ? (int) $chosen_cats[0] : 0;
		?>
		<div class="sgk-place">
			<fieldset class="sgk-field">
				<legend class="sgk-label"><?php esc_html_e( 'Classroom(s)', 'sgk' ); ?></legend>
				<p class="description"><?php esc_html_e( 'Tick every classroom that should see it. Ticking a group (e.g. Downtown) shows it in all of its classrooms.', 'sgk' ); ?></p>
				<?php self::room_checkboxes( 0, $chosen_rooms ); ?>
			</fieldset>

			<fieldset class="sgk-field">
				<legend class="sgk-label"><?php esc_html_e( 'Category', 'sgk' ); ?></legend>
				<p class="description"><?php esc_html_e( 'Choose one.', 'sgk' ); ?></p>
				<?php self::category_radios( 0, $chosen_cat ); ?>
			</fieldset>
		</div>
		<?php
	}

	private static function room_checkboxes( $parent, array $chosen ) {
		$rooms = sgk_child_terms( SGK_Content::CLASSROOM, $parent );
		if ( ! $rooms ) {
			if ( 0 === $parent ) {
				echo '<p>' . esc_html__( 'No classrooms exist yet.', 'sgk' ) . '</p>';
			}
			return;
		}
		echo '<ul class="sgk-tree">';
		foreach ( $rooms as $room ) {
			$has_children = (bool) sgk_child_terms( SGK_Content::CLASSROOM, $room->term_id );
			echo '<li><label class="sgk-choice"><input type="checkbox" name="sgk_classrooms[]" value="' . esc_attr( $room->term_id ) . '" ' . checked( in_array( $room->term_id, $chosen, true ), true, false ) . '> ' . esc_html( $room->name );
			if ( $has_children ) {
				echo ' <span class="sgk-muted">' . esc_html__( '(all)', 'sgk' ) . '</span>';
			}
			echo '</label>';
			self::room_checkboxes( $room->term_id, $chosen );
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Only the last level of categories can be chosen (that is where cards
	 * are listed); parents are shown as headings.
	 */
	private static function category_radios( $parent, $chosen ) {
		$cats = sgk_child_terms( SGK_Content::CATEGORY, $parent );
		if ( ! $cats ) {
			if ( 0 === $parent ) {
				echo '<p>' . esc_html__( 'No categories exist yet.', 'sgk' ) . '</p>';
			}
			return;
		}
		echo '<ul class="sgk-tree">';
		foreach ( $cats as $cat ) {
			echo '<li>';
			if ( sgk_child_terms( SGK_Content::CATEGORY, $cat->term_id ) ) {
				echo '<span class="sgk-tree__heading">' . esc_html( $cat->name ) . '</span>';
				self::category_radios( $cat->term_id, $chosen );
			} else {
				echo '<label class="sgk-choice"><input type="radio" name="sgk_category" value="' . esc_attr( $cat->term_id ) . '" ' . checked( $chosen, $cat->term_id, false ) . '> ' . esc_html( $cat->name ) . '</label>';
			}
			echo '</li>';
		}
		echo '</ul>';
	}

	public static function box_series( WP_Post $post ) {
		$data    = SGK_Content::resource_data( $post );
		$current = $data['series'] ? $data['series']->term_id : 0;
		$all     = get_terms(
			array(
				'taxonomy'   => SGK_Content::SERIES,
				'hide_empty' => false,
				'orderby'    => 'term_id',
				'order'      => 'DESC',
			)
		);
		$all     = is_wp_error( $all ) ? array() : $all;
		?>
		<p class="description"><?php esc_html_e( 'Optional. Lessons in the same series are shown together, in lesson order. Songs usually don’t need a series.', 'sgk' ); ?></p>
		<p>
			<label class="sgk-label" for="sgk_series"><?php esc_html_e( 'Series', 'sgk' ); ?></label>
			<select id="sgk_series" name="sgk_series" class="widefat">
				<option value="0"><?php esc_html_e( '— No series —', 'sgk' ); ?></option>
				<?php foreach ( $all as $series ) : ?>
					<option value="<?php echo esc_attr( $series->term_id ); ?>" <?php selected( $current, $series->term_id ); ?>><?php echo esc_html( $series->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php if ( current_user_can( SGK_Content::CAP_SERIES ) ) : ?>
			<p>
				<label class="sgk-label" for="sgk_series_new"><?php esc_html_e( '…or start a new series', 'sgk' ); ?></label>
				<input type="text" id="sgk_series_new" name="sgk_series_new" class="widefat" placeholder="<?php esc_attr_e( 'e.g. Heroes of the Bible', 'sgk' ); ?>">
			</p>
		<?php endif; ?>
		<p>
			<label class="sgk-label" for="sgk_lesson"><?php esc_html_e( 'Lesson number', 'sgk' ); ?></label>
			<input type="number" min="0" max="999" step="1" id="sgk_lesson" name="sgk_lesson" class="small-text" value="<?php echo esc_attr( $data['lesson'] ? $data['lesson'] : '' ); ?>">
		</p>
		<?php
	}

	/**
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), 'sgk_save_resource' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Type.
		$type = isset( $_POST['sgk_type'] ) ? sanitize_key( wp_unslash( $_POST['sgk_type'] ) ) : 'video';
		update_post_meta( $post_id, '_sgk_type', in_array( $type, array( 'video', 'slides' ), true ) ? $type : 'video' );

		// YouTube.
		$url = isset( $_POST['sgk_youtube_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['sgk_youtube_url'] ) ) ) : '';
		$yid = sgk_youtube_id( $url );
		update_post_meta( $post_id, '_sgk_youtube_url', $yid ? esc_url_raw( $url ) : substr( $url, 0, 300 ) );
		update_post_meta( $post_id, '_sgk_youtube_id', $yid );

		// PDF: must be an existing PDF attachment.
		$pdf_id = isset( $_POST['sgk_pdf_id'] ) ? absint( $_POST['sgk_pdf_id'] ) : 0;
		if ( $pdf_id && 'application/pdf' !== get_post_mime_type( $pdf_id ) ) {
			$pdf_id = 0;
		}
		update_post_meta( $post_id, '_sgk_pdf_id', $pdf_id );

		// Description + lesson.
		$summary = isset( $_POST['sgk_summary'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sgk_summary'] ) ) : '';
		update_post_meta( $post_id, '_sgk_summary', mb_substr( $summary, 0, 200 ) );
		update_post_meta( $post_id, '_sgk_lesson', isset( $_POST['sgk_lesson'] ) ? min( 999, absint( $_POST['sgk_lesson'] ) ) : 0 );

		if ( ! current_user_can( 'edit_sgk_resources' ) ) {
			return;
		}

		// Classrooms.
		$rooms = isset( $_POST['sgk_classrooms'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['sgk_classrooms'] ) ) : array();
		$rooms = array_values(
			array_filter(
				$rooms,
				static function ( $id ) {
					return $id && term_exists( $id, SGK_Content::CLASSROOM );
				}
			)
		);
		wp_set_object_terms( $post_id, $rooms, SGK_Content::CLASSROOM );

		// Category: one, and only a last-level one.
		$cat = isset( $_POST['sgk_category'] ) ? absint( $_POST['sgk_category'] ) : 0;
		if ( $cat && ( ! term_exists( $cat, SGK_Content::CATEGORY ) || sgk_child_terms( SGK_Content::CATEGORY, $cat ) ) ) {
			$cat = 0;
		}
		wp_set_object_terms( $post_id, $cat ? array( $cat ) : array(), SGK_Content::CATEGORY );

		// Series: new name wins over the dropdown.
		$series_id = isset( $_POST['sgk_series'] ) ? absint( $_POST['sgk_series'] ) : 0;
		$new_name  = isset( $_POST['sgk_series_new'] ) ? sanitize_text_field( wp_unslash( $_POST['sgk_series_new'] ) ) : '';
		if ( '' !== $new_name && current_user_can( SGK_Content::CAP_SERIES ) ) {
			$existing = term_exists( $new_name, SGK_Content::SERIES );
			if ( $existing ) {
				$series_id = (int) $existing['term_id'];
			} else {
				$created   = wp_insert_term( mb_substr( $new_name, 0, 100 ), SGK_Content::SERIES );
				$series_id = is_wp_error( $created ) ? 0 : (int) $created['term_id'];
			}
		}
		if ( $series_id && ! term_exists( $series_id, SGK_Content::SERIES ) ) {
			$series_id = 0;
		}
		wp_set_object_terms( $post_id, $series_id ? array( $series_id ) : array(), SGK_Content::SERIES );
	}

	/**
	 * Warn when a resource won't show up anywhere.
	 */
	public static function incomplete_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || SGK_Content::POST_TYPE !== $screen->post_type ) {
			return;
		}
		$post = get_post();
		if ( ! $post || 'auto-draft' === $post->post_status ) {
			return;
		}

		$data    = SGK_Content::resource_data( $post );
		$missing = array();
		if ( ! $data['ready'] ) {
			$missing[] = 'video' === $data['type'] ? __( 'a YouTube link', 'sgk' ) : __( 'a PDF', 'sgk' );
		}
		if ( ! has_term( '', SGK_Content::CLASSROOM, $post ) ) {
			$missing[] = __( 'a classroom', 'sgk' );
		}
		if ( ! has_term( '', SGK_Content::CATEGORY, $post ) ) {
			$missing[] = __( 'a category', 'sgk' );
		}
		if ( ! $missing ) {
			return;
		}
		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			/* translators: %s: list of missing things. */
			esc_html( sprintf( __( 'This resource still needs %s before teachers can use it.', 'sgk' ), implode( ', ', $missing ) ) )
		);
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}
		$is_resource = SGK_Content::POST_TYPE === $screen->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true );
		if ( ! $is_resource && 'dashboard' !== $screen->base ) {
			return;
		}
		wp_enqueue_style( 'sgk-admin', SGK_URL . 'assets/css/admin.css', array(), SGK_VERSION );
		if ( $is_resource ) {
			wp_enqueue_media();
			wp_enqueue_script( 'sgk-admin', SGK_URL . 'assets/js/admin.js', array( 'jquery' ), SGK_VERSION, true );
			wp_localize_script(
				'sgk-admin',
				'sgkAdmin',
				array(
					'chooseTitle'  => __( 'Choose a PDF', 'sgk' ),
					'chooseButton' => __( 'Use this PDF', 'sgk' ),
					'nonePicked'   => __( 'No PDF chosen yet.', 'sgk' ),
					'notPdf'       => __( 'Please choose a PDF file.', 'sgk' ),
				)
			);
		}
	}

	/* ------------------------------------------------------------------ */
	/* List table                                                           */
	/* ------------------------------------------------------------------ */

	public static function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['sgk_type']   = __( 'Type', 'sgk' );
				$new['sgk_lesson'] = __( 'Lesson', 'sgk' );
			}
		}
		return $new;
	}

	public static function column( $column, $post_id ) {
		if ( 'sgk_type' === $column ) {
			$data = SGK_Content::resource_data( $post_id );
			echo esc_html( 'slides' === $data['type'] ? __( 'Slides', 'sgk' ) : __( 'Video', 'sgk' ) );
			if ( ! $data['ready'] ) {
				echo ' <span class="sgk-muted">' . esc_html__( '(missing file/link)', 'sgk' ) . '</span>';
			}
		} elseif ( 'sgk_lesson' === $column ) {
			$lesson = (int) get_post_meta( $post_id, '_sgk_lesson', true );
			echo $lesson ? esc_html( (string) $lesson ) : '—';
		}
	}

	public static function filters( $post_type ) {
		if ( SGK_Content::POST_TYPE !== $post_type ) {
			return;
		}
		foreach ( array(
			SGK_Content::CLASSROOM => __( 'All classrooms', 'sgk' ),
			SGK_Content::CATEGORY  => __( 'All categories', 'sgk' ),
			SGK_Content::SERIES    => __( 'All series', 'sgk' ),
		) as $tax => $all_label ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- list filter.
			$selected = isset( $_GET[ $tax ] ) ? sanitize_title( wp_unslash( $_GET[ $tax ] ) ) : '';
			wp_dropdown_categories(
				array(
					'taxonomy'        => $tax,
					'name'            => $tax,
					'value_field'     => 'slug',
					'selected'        => $selected,
					'show_option_all' => $all_label,
					'hierarchical'    => true,
					'hide_empty'      => false,
					'hide_if_empty'   => true,
				)
			);
		}
	}

	/* ------------------------------------------------------------------ */
	/* Classroom / category fields                                          */
	/* ------------------------------------------------------------------ */

	public static function term_fields_add( $taxonomy ) {
		wp_nonce_field( 'sgk_save_term', 'sgk_term_nonce' );
		?>
		<div class="form-field">
			<label for="sgk_order"><?php esc_html_e( 'Order', 'sgk' ); ?></label>
			<input type="number" name="sgk_order" id="sgk_order" value="10" min="0" step="1">
			<p><?php esc_html_e( 'Lower numbers show first.', 'sgk' ); ?></p>
		</div>
		<div class="form-field">
			<label for="sgk_intro"><?php esc_html_e( 'Page subtitle (optional)', 'sgk' ); ?></label>
			<input type="text" name="sgk_intro" id="sgk_intro" value="">
			<p><?php esc_html_e( 'The line under the big title on this page. The Description above is shown on the card that links here.', 'sgk' ); ?></p>
		</div>
		<?php if ( SGK_Content::CLASSROOM === $taxonomy ) : ?>
			<div class="form-field">
				<label for="sgk_scene"><?php esc_html_e( 'Picture (top-level classrooms)', 'sgk' ); ?></label>
				<?php self::scene_select( 'plain' ); ?>
			</div>
		<?php endif; ?>
		<?php
	}

	public static function term_fields_edit( $term, $taxonomy ) {
		wp_nonce_field( 'sgk_save_term', 'sgk_term_nonce' );
		?>
		<tr class="form-field">
			<th scope="row"><label for="sgk_order"><?php esc_html_e( 'Order', 'sgk' ); ?></label></th>
			<td>
				<input type="number" name="sgk_order" id="sgk_order" value="<?php echo esc_attr( (string) (int) get_term_meta( $term->term_id, 'sgk_order', true ) ); ?>" min="0" step="1">
				<p class="description"><?php esc_html_e( 'Lower numbers show first.', 'sgk' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="sgk_intro"><?php esc_html_e( 'Page subtitle', 'sgk' ); ?></label></th>
			<td>
				<input type="text" name="sgk_intro" id="sgk_intro" value="<?php echo esc_attr( (string) get_term_meta( $term->term_id, 'sgk_intro', true ) ); ?>">
				<p class="description"><?php esc_html_e( 'The line under the big title on this page. The Description above is shown on the card that links here.', 'sgk' ); ?></p>
			</td>
		</tr>
		<?php if ( SGK_Content::CLASSROOM === $taxonomy ) : ?>
			<tr class="form-field">
				<th scope="row"><label for="sgk_scene"><?php esc_html_e( 'Picture', 'sgk' ); ?></label></th>
				<td>
					<?php self::scene_select( (string) get_term_meta( $term->term_id, 'sgk_scene', true ) ); ?>
					<p class="description"><?php esc_html_e( 'Used on the home page card and for the colours of every page inside this classroom. Only top-level classrooms use it.', 'sgk' ); ?></p>
				</td>
			</tr>
		<?php endif; ?>
		<?php
	}

	private static function scene_select( $current ) {
		$options = array(
			'plain' => __( 'Plain', 'sgk' ),
			'park'  => __( 'Park (rainbow, green)', 'sgk' ),
			'city'  => __( 'City (skyline, blue)', 'sgk' ),
		);
		echo '<select name="sgk_scene" id="sgk_scene">';
		foreach ( $options as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( $current, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	public static function save_term( $term_id ) {
		if ( ! isset( $_POST['sgk_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['sgk_term_nonce'] ) ), 'sgk_save_term' ) ) {
			return;
		}
		if ( ! current_user_can( SGK_Content::CAP_STRUCTURE ) ) {
			return;
		}
		if ( isset( $_POST['sgk_order'] ) ) {
			update_term_meta( $term_id, 'sgk_order', absint( $_POST['sgk_order'] ) );
		}
		if ( isset( $_POST['sgk_intro'] ) ) {
			update_term_meta( $term_id, 'sgk_intro', sanitize_text_field( wp_unslash( $_POST['sgk_intro'] ) ) );
		}
		if ( isset( $_POST['sgk_scene'] ) ) {
			$scene = sanitize_key( wp_unslash( $_POST['sgk_scene'] ) );
			update_term_meta( $term_id, 'sgk_scene', in_array( $scene, array( 'plain', 'park', 'city' ), true ) ? $scene : 'plain' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Dashboard                                                            */
	/* ------------------------------------------------------------------ */

	public static function dashboard_widget() {
		if ( current_user_can( 'edit_sgk_resources' ) ) {
			wp_add_dashboard_widget( 'sgk-howto', __( 'Adding a resource', 'sgk' ), array( __CLASS__, 'dashboard_howto' ) );
		}
	}

	public static function dashboard_howto() {
		?>
		<ol class="sgk-howto">
			<li><?php esc_html_e( 'Go to Resources → Add New Resource.', 'sgk' ); ?></li>
			<li><?php esc_html_e( 'Type a title, e.g. “David and Goliath”.', 'sgk' ); ?></li>
			<li><?php esc_html_e( 'Choose “YouTube video” and paste the link, or “Slides” and upload the PDF.', 'sgk' ); ?></li>
			<li><?php esc_html_e( 'Tick the classroom(s) and choose one category.', 'sgk' ); ?></li>
			<li><?php esc_html_e( 'For lessons, pick (or start) a series and type the lesson number.', 'sgk' ); ?></li>
			<li><?php esc_html_e( 'Press Publish.', 'sgk' ); ?></li>
		</ol>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . SGK_Content::POST_TYPE ) ); ?>"><?php esc_html_e( 'Add a resource', 'sgk' ); ?></a>
			<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View the site', 'sgk' ); ?></a>
		</p>
		<?php
	}
}
