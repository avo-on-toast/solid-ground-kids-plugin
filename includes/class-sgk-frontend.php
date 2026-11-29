<?php
/**
 * Front end: picks the template, loads scripts, sets titles and body classes.
 *
 * Themes can override the markup by copying templates/*.php from this plugin
 * into {theme}/sgk/.
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

final class SGK_Frontend {

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'template_include' ), 99 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'document_title_parts', array( __CLASS__, 'document_title' ) );
	}

	public static function template_include( $template ) {
		$view = sgk_get_view();
		if ( ! $view ) {
			return $template;
		}
		$file  = 'resource' === $view['type'] ? 'resource.php' : 'view.php';
		$theme = locate_template( array( 'sgk/' . $file ) );
		return $theme ? $theme : SGK_DIR . 'templates/' . $file;
	}

	public static function enqueue() {
		$view = sgk_get_view();
		if ( ! $view ) {
			return;
		}

		wp_enqueue_style( 'sgk-viewer', SGK_URL . 'assets/css/viewer.css', array(), SGK_VERSION );
		wp_enqueue_script(
			'sgk-tv-nav',
			SGK_URL . 'assets/js/tv-nav.js',
			array(),
			SGK_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		if ( 'resource' !== $view['type'] || empty( $view['resource']['ready'] ) ) {
			return;
		}

		if ( 'video' === $view['resource']['type'] ) {
			wp_enqueue_script(
				'sgk-video',
				SGK_URL . 'assets/js/video.js',
				array(),
				SGK_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		} else {
			wp_enqueue_script_module( 'sgk-slides', SGK_URL . 'assets/js/slides.js', array(), SGK_VERSION );
		}
	}

	public static function body_class( $classes ) {
		$view = sgk_get_view();
		if ( $view ) {
			$classes[] = 'sgk-view';
			$classes[] = 'sgk-type-' . sanitize_html_class( $view['type'] );
			$classes[] = 'sgk-scene-' . sanitize_html_class( $view['scene'] );
			if ( 'resource' === $view['type'] ) {
				$classes[] = 'sgk-resource-' . sanitize_html_class( $view['resource']['type'] );
			}
		}
		return $classes;
	}

	public static function document_title( $parts ) {
		$view = sgk_get_view();
		if ( $view && 'home' !== $view['type'] ) {
			$parts['title'] = $view['title'];
		}
		return $parts;
	}

	/**
	 * Data attributes the slide viewer needs (all same-origin URLs).
	 *
	 * @param array $resource Resource data.
	 * @return array
	 */
	public static function slides_config( array $resource ) {
		$vendor = SGK_URL . 'assets/vendor/pdfjs/';
		return array(
			'data-pdf'    => $resource['pdf_url'],
			'data-lib'    => add_query_arg( 'ver', SGK_VERSION, $vendor . 'pdf.min.js' ),
			'data-worker' => add_query_arg( 'ver', SGK_VERSION, $vendor . 'pdf.worker.min.js' ),
			'data-fonts'  => $vendor . 'standard_fonts/',
			'data-wasm'   => $vendor . 'wasm/',
			'data-icc'    => $vendor . 'iccs/',
		);
	}
}
