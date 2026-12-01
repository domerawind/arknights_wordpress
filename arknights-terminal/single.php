<?php
/**
 * Single post template: telemetry header, reading layout with sticky TOC rail,
 * tags/like/reward bar, next/prev navigation, author card, and comments.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$post_id     = get_the_ID();
	$cat         = ak_get_primary_category( $post_id );
	$tier        = $cat ? ak_get_category_tier( (int) $cat->term_id ) : 3;
	$views       = ak_get_post_views( $post_id );
	$likes       = ak_get_post_likes( $post_id );
	$is_liked    = ak_is_post_liked( $post_id );
	$read_mins   = ak_reading_time( $post_id );
	$thumb_url   = '';
	if ( has_post_thumbnail( $post_id ) ) {
		$thumb_meta = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $post_id ), 'full' );
		if ( is_array( $thumb_meta ) && ! empty( $thumb_meta[0] ) && ( (int) ( $thumb_meta[1] ?? 0 ) >= 640 ) ) {
			$thumb_url = (string) $thumb_meta[0];
		}
	}
	$toc_enabled = ak_opt_bool( 'enable_toc', true );
	$has_reward  = '' !== trim( (string) ak_opt( 'wechat_code', '' ) ) || '' !== trim( (string) ak_opt( 'alipay_code', '' ) );
	$layout_cls  = $toc_enabled ? 'ak-single-layout' : 'ak-single-layout ak-single-layout--no-toc';
	?>
	<div id="ak-single-layout" class="<?php echo esc_attr( $layout_cls ); ?>">
		<div class="ak-single-main">
			<article id="post-<?php echo (int) $post_id; ?>" <?php post_class( 'ak-article-panel ak-plate ak-tier-' . (int) $tier ); ?>>
				<div class="ak-article-filebar ak-dock-top">
					<div class="ak-article-filebar-left">
						<span class="ak-card-tier-bar" aria-hidden="true"></span>
						<span class="ak-article-file-code">INTELLIGENCE FILE // REC-<?php echo esc_html( sprintf( '%04d', $post_id ) ); ?></span>
					</div>
					<div class="ak-article-filebar-right">
						<?php if ( $cat ) : ?>
							<a class="ak-cat-tag ak-tier-<?php echo (int) $tier; ?>" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
								<?php echo esc_html( $cat->name ); ?>
							</a>
						<?php endif; ?>
						<?php if ( is_sticky( $post_id ) ) : ?>
							<span class="ak-sticky-badge"><?php echo ak_icon( 'pin', 'ak-icon-xs' ); ?>置顶</span>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( $thumb_url ) : ?>
					<div class="ak-article-hero">
						<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php the_title_attribute(); ?>" decoding="async" />
					</div>
				<?php endif; ?>

				<header class="ak-article-header">
					<h1 class="ak-article-title"><?php the_title(); ?></h1>

					<div class="ak-article-stats">
						<div class="ak-article-stat-cell">
							<span class="ak-article-stat-key">PUBLISHED</span>
							<span class="ak-article-stat-val">
								<?php echo ak_icon( 'clock', 'ak-icon-xs' ); ?>
								<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'Y-m-d H:i' ) ); ?></time>
							</span>
						</div>
						<div class="ak-article-stat-cell">
							<span class="ak-article-stat-key">EST. READ</span>
							<span class="ak-article-stat-val"><?php echo (int) $read_mins; ?> MIN</span>
						</div>
						<div class="ak-article-stat-cell">
							<span class="ak-article-stat-key">ACCESS VIEWS</span>
							<span class="ak-article-stat-val ak-metric--blue">
								<?php echo ak_icon( 'eye', 'ak-icon-xs' ); ?>
								<span data-ak-view-count><?php echo esc_html( ak_format_count( $views ) ); ?></span>
							</span>
						</div>
						<div class="ak-article-stat-cell">
							<span class="ak-article-stat-key">COMMS</span>
							<span class="ak-article-stat-val">
								<?php echo ak_icon( 'comment', 'ak-icon-xs' ); ?>
								<?php echo (int) get_comments_number( $post_id ); ?>
							</span>
						</div>
					</div>
				</header>

				<?php if ( $toc_enabled ) : ?>
					<details id="ak-mobile-toc" class="ak-mobile-toc">
						<summary>目录导航 // TABLE OF CONTENTS</summary>
						<ul id="ak-mobile-toc-list" class="ak-toc-list" style="margin-top:10px;"></ul>
					</details>
				<?php endif; ?>

				<div class="ak-entry-content entry-content">
					<?php
					the_content();
					wp_link_pages(
						array(
							'before' => '<div class="ak-nav-links" style="margin-top:20px;">',
							'after'  => '</div>',
						)
					);
					?>
				</div>

				<footer class="ak-article-footer">
					<div class="ak-post-tags">
						<?php if ( has_tag() ) : ?>
							<span class="ak-chip" style="margin-right:4px;"><?php echo ak_icon( 'tag', 'ak-icon-xs' ); ?>TAGS</span>
							<?php the_tags( '', '', '' ); ?>
						<?php endif; ?>
					</div>

					<div class="ak-article-actions">
						<?php if ( ak_opt_bool( 'post_like', true ) ) : ?>
							<button
								type="button"
								class="ak-btn ak-btn--secondary ak-btn--compact ak-like-btn<?php echo $is_liked ? ' is-liked' : ''; ?>"
								data-ak-like-btn
								data-post-id="<?php echo (int) $post_id; ?>"
								data-state="<?php echo $is_liked ? 'on' : 'normal'; ?>"
							>
								<?php echo ak_icon( 'heart', 'ak-icon-xs' ); ?>
								<span>赞赏</span>
								<span class="ak-like-count ak-tech"><?php echo (int) $likes; ?></span>
							</button>
						<?php endif; ?>

						<?php if ( $has_reward ) : ?>
							<button type="button" class="ak-btn ak-btn--confirm ak-btn--compact" data-ak-modal-open="ak-reward-modal">
								<?php echo ak_icon( 'reward', 'ak-icon-xs' ); ?>
								<span>物资补给</span>
							</button>
						<?php endif; ?>

						<button type="button" class="ak-btn ak-btn--secondary ak-btn--compact" data-ak-copy-link data-copy-url="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
							<?php echo ak_icon( 'copy', 'ak-icon-xs' ); ?>
							<span>复制链接</span>
						</button>
					</div>
				</footer>
			</article>

			<?php
			get_template_part( 'template-parts/post-nextprev' );
			get_template_part( 'template-parts/author-card' );
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>

		<?php if ( $toc_enabled ) : ?>
			<aside id="ak-toc-rail" class="ak-toc-rail" aria-label="文章目录导航">
				<h2 class="ak-toc-title">
					<?php echo ak_icon( 'toc', 'ak-icon-xs' ); ?>
					<span>INDEX // 目录</span>
				</h2>
				<div class="ak-toc-progress-wrap">
					<div class="ak-toc-progress-meta">
						<span>PROGRESS</span>
						<span id="ak-toc-pct">0%</span>
					</div>
					<div class="ak-toc-progress-track" aria-hidden="true">
						<div id="ak-toc-progress-fill" class="ak-toc-progress-fill"></div>
					</div>
				</div>
				<ul id="ak-toc-list" class="ak-toc-list"></ul>
			</aside>
		<?php endif; ?>
	</div>
	<?php
endwhile;

get_footer();
