<?php
/**
 * A single resource: a YouTube player or the PDF slide viewer.
 *
 * Override by copying to {your-theme}/sgk/resource.php.
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

$view     = sgk_get_view();
$resource = $view['resource'];

get_header();

if ( ! current_theme_supports( 'sgk' ) ) {
	include SGK_DIR . 'templates/parts/nav.php';
}
?>
<main id="main" class="sgk-main sgk-main--resource">
	<header class="sgk-hero sgk-hero--compact">
		<h1 class="sgk-hero__title"><?php echo esc_html( $view['title'] ); ?></h1>
		<?php if ( $view['intro'] ) : ?>
			<p class="sgk-hero__intro"><?php echo esc_html( $view['intro'] ); ?></p>
		<?php endif; ?>
	</header>

	<?php if ( ! $resource['ready'] ) : ?>
		<p class="sgk-empty"><?php esc_html_e( 'This resource doesn’t have a video or PDF yet.', 'sgk' ); ?></p>

	<?php elseif ( 'video' === $resource['type'] ) : ?>
		<?php
		$origin = wp_parse_url( home_url(), PHP_URL_SCHEME ) . '://' . wp_parse_url( home_url(), PHP_URL_HOST );
		$port   = wp_parse_url( home_url(), PHP_URL_PORT );
		if ( $port ) {
			$origin .= ':' . $port;
		}
		$src = add_query_arg(
			array(
				'rel'            => 0,
				'playsinline'    => 1,
				'iv_load_policy' => 3,
				'enablejsapi'    => 1,
				'origin'         => rawurlencode( $origin ),
			),
			'https://www.youtube-nocookie.com/embed/' . rawurlencode( $resource['youtube_id'] )
		);
		?>
		<section class="sgk-viewer sgk-viewer--video" data-sgk-video>
			<div class="sgk-stage sgk-stage--video" data-sgk-stage>
				<iframe id="sgk-player" src="<?php echo esc_url( $src ); ?>" title="<?php echo esc_attr( $view['title'] ); ?>" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
			</div>
			<div class="sgk-controls">
				<button type="button" class="sgk-btn sgk-btn--primary" data-sgk-action="toggle" data-sgk-autofocus>
					<span data-sgk-when="paused"><?php echo sgk_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Play', 'sgk' ); ?></span>
					<span data-sgk-when="playing" hidden><?php echo sgk_icon( 'pause' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Pause', 'sgk' ); ?></span>
				</button>
				<button type="button" class="sgk-btn" data-sgk-action="restart"><?php echo sgk_icon( 'restart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Start again', 'sgk' ); ?></button>
				<button type="button" class="sgk-btn" data-sgk-action="fullscreen"><?php echo sgk_icon( 'fullscreen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Full screen', 'sgk' ); ?></button>
			</div>
		</section>

	<?php else : ?>
		<?php $attrs = SGK_Frontend::slides_config( $resource ); ?>
		<section class="sgk-viewer sgk-viewer--slides" data-sgk-slides
			<?php
			foreach ( $attrs as $name => $value ) {
				echo ' ' . esc_attr( $name ) . '="' . esc_url( $value ) . '"';
			}
			?>
		>
			<div class="sgk-stage sgk-stage--slides" data-sgk-stage tabindex="-1">
				<canvas class="sgk-slide" aria-label="<?php esc_attr_e( 'Slide', 'sgk' ); ?>"></canvas>
				<p class="sgk-stage__status" data-sgk-status role="status"><?php esc_html_e( 'Loading slides…', 'sgk' ); ?></p>
			</div>
			<div class="sgk-controls">
				<button type="button" class="sgk-btn sgk-btn--round" data-sgk-action="prev" aria-label="<?php esc_attr_e( 'Previous slide', 'sgk' ); ?>"><?php echo sgk_icon( 'prev' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<span class="sgk-counter" data-sgk-counter aria-live="polite">– / –</span>
				<button type="button" class="sgk-btn sgk-btn--round sgk-btn--primary" data-sgk-action="next" aria-label="<?php esc_attr_e( 'Next slide', 'sgk' ); ?>" data-sgk-autofocus><?php echo sgk_icon( 'next' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
				<button type="button" class="sgk-btn" data-sgk-action="fullscreen"><?php echo sgk_icon( 'fullscreen' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Full screen', 'sgk' ); ?></button>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $resource['summary'] ) : ?>
		<p class="sgk-summary"><?php echo esc_html( $resource['summary'] ); ?></p>
	<?php endif; ?>
</main>
<?php
if ( ! current_theme_supports( 'sgk' ) ) {
	echo '<p class="sgk-hint">' . esc_html( $view['hint'] ) . '</p>';
}
get_footer();
