<?php
/**
 * Dossier post card (default tactical gallery/imageflow layout).
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$post_id   = get_the_ID();
$cat       = ak_get_primary_category( $post_id );
$tier      = $cat ? ak_get_category_tier( (int) $cat->term_id ) : 3;
$thumb_url = ak_get_post_thumbnail_url( $post_id, 'large' );
$views     = ak_get_post_views( $post_id );
$likes     = ak_get_post_likes( $post_id );
$read_min  = ak_reading_time( $post_id );
$img_count = substr_count( (string) get_post_field( 'post_content', $post_id ), '<img' );
$gmt_ts    = strtotime( get_post_field( 'post_date_gmt', $post_id ) . ' UTC' );
$code_id   = sprintf( 'REC-%04d', $post_id );
$num_id    = sprintf( '%04d', $post_id );
?>
<article id="post-<?php echo (int) $post_id; ?>" <?php post_class( 'ak-card ak-plate ak-tier-' . (int) $tier ); ?>>
	<div class="ak-card-strip">
		<div class="ak-card-strip-left">
			<span class="ak-card-tier-bar" aria-hidden="true"></span>
			<span class="ak-card-id"><?php echo esc_html( $code_id ); ?></span>
		</div>
		<div class="ak-card-strip-right">
			<?php if ( is_sticky( $post_id ) ) : ?>
				<span class="ak-sticky-badge"><?php echo ak_icon( 'pin', 'ak-icon-xs' ); ?>置顶</span>
			<?php endif; ?>
			<?php if ( $cat ) : ?>
				<a class="ak-cat-tag ak-tier-<?php echo (int) $tier; ?>" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
					<?php echo esc_html( $cat->name ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>

	<div class="ak-card-main">
		<a class="ak-card-media" href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
			<?php if ( '' !== $thumb_url ) : ?>
				<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" decoding="async" />
				<span class="ak-card-media-tag">
					<?php echo esc_html( $img_count >= 3 ? sprintf( 'PHOTO ×%d', $img_count ) : sprintf( '%d MIN', $read_min ) ); ?>
				</span>
			<?php else : ?>
				<div class="ak-card-fallback">
					<span class="ak-card-fallback-code"><?php echo esc_html( $code_id ); ?> // LOG · <?php echo (int) $read_min; ?> MIN</span>
				</div>
			<?php endif; ?>
		</a>

		<div class="ak-card-content">
			<div class="ak-card-body">
				<span class="ak-watermark ak-card-wm" aria-hidden="true"><?php echo esc_html( $num_id ); ?></span>
				<h2 class="ak-card-title">
					<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				</h2>

				<p class="ak-card-excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
			</div>

			<footer class="ak-card-footer">
				<div class="ak-card-metrics">
					<span class="ak-metric" title="发布时间">
						<?php echo ak_icon( 'clock', 'ak-icon-xs' ); ?>
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
							<?php echo esc_html( ak_relative_time( $gmt_ts ? $gmt_ts : time() ) ); ?>
						</time>
					</span>
					<span class="ak-metric ak-metric--blue" title="阅读量">
						<?php echo ak_icon( 'eye', 'ak-icon-xs' ); ?>
						<?php echo esc_html( ak_format_count( $views ) ); ?>
					</span>
					<span class="ak-metric" title="评论数">
						<?php echo ak_icon( 'comment', 'ak-icon-xs' ); ?>
						<?php echo (int) get_comments_number( $post_id ); ?>
					</span>
					<?php if ( $likes > 0 ) : ?>
						<span class="ak-metric" title="赞赏数">
							<?php echo ak_icon( 'heart', 'ak-icon-xs' ); ?>
							<?php echo (int) $likes; ?>
						</span>
					<?php endif; ?>
				</div>
				<a class="ak-card-readlink" href="<?php the_permalink(); ?>">
					<span>ACCESS</span>
					<?php echo ak_icon( 'arrow-right', 'ak-icon-xs' ); ?>
				</a>
			</footer>
		</div>
	</div>
</article>
