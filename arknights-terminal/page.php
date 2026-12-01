<?php
/**
 * Standard page template: widens automatically for Maika gallery pages.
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
	$raw_content = (string) get_post_field( 'post_content', $post_id );
	$is_gallery  = ( false !== strpos( $raw_content, '[fat_maika' ) );
	$views       = ak_get_post_views( $post_id );
	$toc_enabled = ak_opt_bool( 'enable_toc', true ) && ! $is_gallery;
	$layout_cls  = $is_gallery
		? 'ak-single-layout ak-single-layout--wide'
		: ( $toc_enabled ? 'ak-single-layout' : 'ak-single-layout ak-single-layout--no-toc' );
	?>
	<div id="ak-single-layout" class="<?php echo esc_attr( $layout_cls ); ?>">
		<div class="ak-single-main">
			<article id="post-<?php echo (int) $post_id; ?>" <?php post_class( 'ak-article-panel ak-plate ak-tier-3' ); ?>>
				<div class="ak-article-filebar ak-dock-top">
					<div class="ak-article-filebar-left">
						<span class="ak-card-tier-bar" aria-hidden="true"></span>
						<span class="ak-article-file-code">TERMINAL PAGE // PAGE-<?php echo esc_html( sprintf( '%03d', $post_id ) ); ?></span>
					</div>
					<div class="ak-article-filebar-right">
						<span class="ak-chip"><?php echo esc_html( ak_format_count( $views ) ); ?> 访问</span>
					</div>
				</div>

				<header class="ak-article-header">
					<h1 class="ak-article-title"><?php the_title(); ?></h1>
					<div class="ak-article-telemetry">
						<span class="ak-metric ak-metric--blue">
							<?php echo ak_icon( 'eye', 'ak-icon-xs' ); ?>
							<span data-ak-view-count><?php echo esc_html( ak_format_count( $views ) ); ?></span> 次访问
						</span>
						<?php if ( comments_open() || get_comments_number() ) : ?>
							<span class="ak-metric">
								<?php echo ak_icon( 'comment', 'ak-icon-xs' ); ?>
								<?php echo (int) get_comments_number( $post_id ); ?> 条通讯
							</span>
						<?php endif; ?>
					</div>
				</header>

				<?php if ( $toc_enabled ) : ?>
					<details id="ak-mobile-toc" class="ak-mobile-toc">
						<summary>目录导航 // TABLE OF CONTENTS</summary>
						<ul id="ak-mobile-toc-list" class="ak-toc-list" style="margin-top:10px;"></ul>
					</details>
				<?php endif; ?>

				<div class="ak-entry-content entry-content">
					<?php the_content(); ?>
				</div>
			</article>

			<?php
			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</div>

		<?php if ( $toc_enabled ) : ?>
			<aside id="ak-toc-rail" class="ak-toc-rail" aria-label="页面目录导航">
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
