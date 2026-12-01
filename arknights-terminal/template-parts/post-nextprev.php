<?php
/**
 * Previous / Next post navigation cards.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) || ! ak_opt_bool( 'post_nepre', true ) ) {
	return;
}

$prev_post = get_previous_post();
$next_post = get_next_post();
if ( ! $prev_post && ! $next_post ) {
	return;
}
?>
<nav class="ak-nextprev-grid" aria-label="相邻文章导航">
	<?php if ( $prev_post instanceof \WP_Post ) : ?>
		<?php $prev_thumb = ak_get_post_thumbnail_url( (int) $prev_post->ID, 'medium' ); ?>
		<a class="ak-nextprev-card ak-nextprev-card--prev" href="<?php echo esc_url( get_permalink( $prev_post ) ); ?>">
			<?php if ( '' !== $prev_thumb ) : ?>
				<div class="ak-nextprev-thumb" aria-hidden="true">
					<img src="<?php echo esc_url( $prev_thumb ); ?>" alt="" loading="lazy" decoding="async" />
				</div>
			<?php endif; ?>
			<div class="ak-nextprev-body">
				<span class="ak-nextprev-label"><?php echo ak_icon( 'arrow-left', 'ak-icon-xs' ); ?> PREV // REC-<?php echo esc_html( sprintf( '%04d', (int) $prev_post->ID ) ); ?></span>
				<h3 class="ak-nextprev-title"><?php echo esc_html( get_the_title( $prev_post ) ); ?></h3>
			</div>
		</a>
	<?php else : ?>
		<div></div>
	<?php endif; ?>

	<?php if ( $next_post instanceof \WP_Post ) : ?>
		<?php $next_thumb = ak_get_post_thumbnail_url( (int) $next_post->ID, 'medium' ); ?>
		<a class="ak-nextprev-card ak-nextprev-card--next" href="<?php echo esc_url( get_permalink( $next_post ) ); ?>">
			<div class="ak-nextprev-body" style="text-align:right;">
				<span class="ak-nextprev-label">REC-<?php echo esc_html( sprintf( '%04d', (int) $next_post->ID ) ); ?> // NEXT <?php echo ak_icon( 'arrow-right', 'ak-icon-xs' ); ?></span>
				<h3 class="ak-nextprev-title"><?php echo esc_html( get_the_title( $next_post ) ); ?></h3>
			</div>
			<?php if ( '' !== $next_thumb ) : ?>
				<div class="ak-nextprev-thumb ak-nextprev-thumb--right" aria-hidden="true">
					<img src="<?php echo esc_url( $next_thumb ); ?>" alt="" loading="lazy" decoding="async" />
				</div>
			<?php endif; ?>
		</a>
	<?php endif; ?>
</nav>
