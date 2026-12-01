<?php
/**
 * Compact operational log row (for 'compact' list layout mode).
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id = get_the_ID();
$cat     = ak_get_primary_category( $post_id );
$tier    = $cat ? ak_get_category_tier( (int) $cat->term_id ) : 3;
$views   = ak_get_post_views( $post_id );
?>
<article id="post-<?php echo (int) $post_id; ?>" <?php post_class( 'ak-compact-row ak-tier-' . (int) $tier ); ?>>
	<time class="ak-compact-date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
		<?php echo esc_html( get_the_date( 'Y-m-d' ) ); ?>
	</time>

	<h2 class="ak-compact-title">
		<?php if ( is_sticky( $post_id ) ) : ?>
			<span class="ak-sticky-badge" style="margin-right:6px;">置顶</span>
		<?php endif; ?>
		<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
	</h2>

	<div class="ak-compact-meta">
		<?php if ( $cat ) : ?>
			<a class="ak-cat-tag ak-tier-<?php echo (int) $tier; ?>" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
				<?php echo esc_html( $cat->name ); ?>
			</a>
		<?php endif; ?>
		<span class="ak-metric ak-metric--blue ak-tech">
			<?php echo ak_icon( 'eye', 'ak-icon-xs' ); ?>
			<?php echo esc_html( ak_format_count( $views ) ); ?>
		</span>
		<span class="ak-metric ak-tech">
			<?php echo ak_icon( 'comment', 'ak-icon-xs' ); ?>
			<?php echo (int) get_comments_number( $post_id ); ?>
		</span>
	</div>
</article>
