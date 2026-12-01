<?php
/**
 * Main index template: hero terminal, category filter bar, dossier/compact feed, and AJAX pagination.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( ! is_paged() ) {
	get_template_part( 'template-parts/hero' );
}

$list_style = ( 'compact' === ak_opt( 'post_list_style', 'dossier' ) ) ? 'compact' : 'dossier';
$feed_class = ( 'compact' === $list_style ) ? 'ak-feed-compact' : 'ak-feed-grid';
$top_cats   = get_categories(
	array(
		'parent'     => 0,
		'hide_empty' => true,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);
?>

<section aria-label="文章档案列表">
	<div class="ak-feed-bar ak-dock-top">
		<h2 class="ak-section-heading">
			<span class="ak-section-code">ARCHIVE LOG //</span>
			<span>最新档案</span>
		</h2>

		<div class="ak-feed-controls">
			<?php if ( ! empty( $top_cats ) && ! is_wp_error( $top_cats ) ) : ?>
				<nav class="ak-filter-chips" aria-label="分类筛选">
					<a class="ak-filter-chip" href="<?php echo esc_url( home_url( '/' ) ); ?>" data-state="selected">全部</a>
					<?php foreach ( $top_cats as $cat_item ) : ?>
						<?php if ( 'uncategorized' === $cat_item->slug ) { continue; } ?>
						<a class="ak-filter-chip" href="<?php echo esc_url( get_category_link( $cat_item->term_id ) ); ?>" data-state="normal">
							<span><?php echo esc_html( $cat_item->name ); ?></span>
							<span class="ak-tech" style="font-size:11px;opacity:0.75;"><?php echo (int) $cat_item->count; ?></span>
						</a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>

			<?php if ( 'dossier' === $list_style ) : ?>
				<div class="ak-view-toggle" role="group" aria-label="档案显示模式">
					<button type="button" class="ak-view-btn" data-ak-view-toggle="grid" data-state="selected" title="战术卡片视图">
						<?php echo ak_icon( 'grid', 'ak-icon-xs' ); ?>
						<span>GRID</span>
					</button>
					<button type="button" class="ak-view-btn" data-ak-view-toggle="log" data-state="normal" title="横向目录视图">
						<?php echo ak_icon( 'list', 'ak-icon-xs' ); ?>
						<span>LOG</span>
					</button>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( have_posts() ) : ?>
		<div id="ak-feed-container" class="<?php echo esc_attr( $feed_class ); ?>">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/card', $list_style );
			endwhile;
			?>
		</div>

		<div class="ak-pagination-wrap">
			<?php if ( 'ajax' === ak_opt( 'pagenav_style', 'ajax' ) ) : ?>
				<?php if ( $GLOBALS['wp_query']->max_num_pages > 1 ) : ?>
					<button
						type="button"
						id="ak-load-more"
						class="ak-btn ak-btn--confirm"
						data-state="normal"
						data-next-page="2"
					>
						加载更多档案 // LOAD MORE
					</button>
				<?php endif; ?>
			<?php else : ?>
				<nav class="ak-nav-links" aria-label="文章分页">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'prev_text' => '上一页',
								'next_text' => '下一页',
							)
						)
					);
					?>
				</nav>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="ak-article-panel ak-plate" style="padding:30px;">
			<p style="margin:0;">当前暂未检索到已发布的档案记录。</p>
		</div>
	<?php endif; ?>
</section>

<?php
get_footer();
