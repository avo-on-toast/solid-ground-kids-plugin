<?php
/**
 * Back / Home buttons and breadcrumbs. Only used when the active theme does
 * not provide its own (themes declare add_theme_support( 'sgk' )).
 *
 * @package SolidGroundKids
 */

defined( 'ABSPATH' ) || exit;

$view = sgk_get_view();
?>
<nav class="sgk-fallback-nav" aria-label="<?php esc_attr_e( 'Page', 'sgk' ); ?>">
	<?php if ( $view['back_url'] ) : ?>
		<a class="sgk-btn" href="<?php echo esc_url( $view['back_url'] ); ?>" data-sgk-back><?php echo sgk_icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Back', 'sgk' ); ?></a>
	<?php endif; ?>
	<a class="sgk-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>" data-sgk-home><?php echo sgk_icon( 'home' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php esc_html_e( 'Home', 'sgk' ); ?></a>
	<ol class="sgk-crumbs">
		<?php foreach ( $view['breadcrumbs'] as $crumb ) : ?>
			<li>
				<?php if ( $crumb['url'] ) : ?>
					<a href="<?php echo esc_url( $crumb['url'] ); ?>"><?php echo esc_html( $crumb['label'] ); ?></a>
				<?php else : ?>
					<span aria-current="page"><?php echo esc_html( $crumb['label'] ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
