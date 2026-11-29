<?php
/**
 * Home, classroom and category pages: a title and grids of cards.
 *
 * Override by copying to {your-theme}/sgk/view.php.
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

$view = sgk_get_view();

get_header();

if ( ! current_theme_supports( 'sgk' ) ) {
	include SGK_DIR . 'templates/parts/nav.php';
}
?>
<main id="main" class="sgk-main sgk-main--<?php echo esc_attr( $view['type'] ); ?>">
	<header class="sgk-hero">
		<h1 class="sgk-hero__title"><?php echo esc_html( $view['title'] ); ?></h1>
		<?php if ( $view['intro'] ) : ?>
			<p class="sgk-hero__intro"><?php echo esc_html( $view['intro'] ); ?></p>
		<?php endif; ?>
	</header>

	<?php
	$has_items = false;
	foreach ( $view['groups'] as $group ) {
		if ( $group['items'] ) {
			$has_items = true;
		}
	}
	?>

	<?php if ( ! $has_items ) : ?>
		<p class="sgk-empty"><?php echo esc_html( $view['empty'] ); ?></p>
	<?php endif; ?>

	<?php foreach ( $view['groups'] as $group ) : ?>
		<?php
		if ( ! $group['items'] ) {
			continue;
		}
		$count = count( $group['items'] );
		?>
		<section class="sgk-group">
			<?php if ( ! empty( $group['heading'] ) ) : ?>
				<header class="sgk-group__header">
					<h2 class="sgk-group__title"><?php echo esc_html( $group['heading'] ); ?></h2>
					<?php if ( ! empty( $group['subheading'] ) ) : ?>
						<p class="sgk-group__text"><?php echo esc_html( $group['subheading'] ); ?></p>
					<?php endif; ?>
				</header>
			<?php endif; ?>

			<ul class="sgk-grid sgk-grid--<?php echo esc_attr( 'list' === $view['type'] ? 'resources' : 'links' ); ?>" style="--sgk-count: <?php echo (int) min( $count, 4 ); ?>" role="list">
				<?php foreach ( $group['items'] as $item ) : ?>
					<li class="sgk-grid__item">
						<?php if ( 'scene' === $item['kind'] ) : ?>
							<a class="sgk-card sgk-card--scene sgk-card--scene-<?php echo esc_attr( $item['scene'] ); ?>" href="<?php echo esc_url( $item['url'] ); ?>" data-sgk-card>
								<span class="sgk-card__art" aria-hidden="true"></span>
								<span class="sgk-card__body">
									<span class="sgk-card__title"><?php echo esc_html( $item['title'] ); ?></span>
									<?php if ( $item['text'] ) : ?>
										<span class="sgk-card__text"><?php echo esc_html( $item['text'] ); ?></span>
									<?php endif; ?>
								</span>
							</a>

						<?php elseif ( 'link' === $item['kind'] ) : ?>
							<a class="sgk-card sgk-card--link" href="<?php echo esc_url( $item['url'] ); ?>" data-sgk-card>
								<span class="sgk-card__deco" aria-hidden="true"></span>
								<span class="sgk-card__body">
									<span class="sgk-card__title"><?php echo esc_html( $item['title'] ); ?></span>
									<?php if ( $item['text'] ) : ?>
										<span class="sgk-card__text"><?php echo esc_html( $item['text'] ); ?></span>
									<?php endif; ?>
								</span>
							</a>

						<?php else : ?>
							<a class="sgk-card sgk-card--resource sgk-card--<?php echo esc_attr( $item['kind'] ); ?>" href="<?php echo esc_url( $item['url'] ); ?>" data-sgk-card>
								<span class="sgk-card__media">
									<?php if ( $item['image'] ) : ?>
										<img src="<?php echo esc_url( $item['image'] ); ?>" alt="" loading="lazy" decoding="async">
									<?php else : ?>
										<span class="sgk-card__placeholder"><?php echo sgk_icon( 'slides' === $item['kind'] ? 'slides' : 'video' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
									<?php endif; ?>
									<span class="sgk-card__kind">
										<?php echo sgk_icon( 'slides' === $item['kind'] ? 'slides' : 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
										<?php echo esc_html( 'slides' === $item['kind'] ? __( 'Slides', 'sgk' ) : __( 'Video', 'sgk' ) ); ?>
									</span>
								</span>
								<span class="sgk-card__body">
									<?php if ( $item['badge'] ) : ?>
										<span class="sgk-card__badge"><?php echo esc_html( $item['badge'] ); ?></span>
									<?php endif; ?>
									<span class="sgk-card__title"><?php echo esc_html( $item['title'] ); ?></span>
									<?php if ( $item['text'] ) : ?>
										<span class="sgk-card__text"><?php echo esc_html( $item['text'] ); ?></span>
									<?php endif; ?>
								</span>
							</a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endforeach; ?>
</main>
<?php
if ( ! current_theme_supports( 'sgk' ) ) {
	echo '<p class="sgk-hint">' . esc_html( $view['hint'] ) . '</p>';
}
get_footer();
