<?php
/**
 * Archive template (category, tag, date archives) with taxonomy banner & AJAX load more.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$list_style = ( 'compact' === ak_opt( 'post_list_style', 'dossier' ) ) ? 'compact' : 'dossier';
$feed_class = ( 'compact' === $list_style ) ? 'ak-feed-compact' : 'ak-feed-grid';
$tax_bg     = ( is_category() || is_tag() ) ? ak_get_taxonomy_image_url() : '';
$term_obj   = get_queried_object();
$cat_id     = is_category() && isset( $term_obj->term_id ) ? (int) $term_obj->term_id : 0;
$tag_slug   = is_tag() && isset( $term_obj->slug ) ? (string) $term_obj->slug : '';
$tier       = $cat_id ? ak_get_category_tier( $cat_id ) : 3;
$top_cats   = get_categories(
	array(
		'parent'     => 0,
		'hide_empty' => true,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);
?>

<header class="ak-archive-banner ak-plate ak-tier-<?php echo (int) $tier; ?>" style="border-left:4px solid var(--ak-tier-color, var(--ak-primary));">
	<?php if ( '' !== $tax_bg ) : ?>
		<div class="ak-archive-banner-bg" style="background-image:url('<?php echo esc_url( $tax_bg ); ?>');"></div>
	<?php endif; ?>
	<div class="ak-archive-banner-inner">
		<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:8px;">
			<span class="ak-chip ak-chip--telemetry">ARCHIVE SECTOR</span>
			<span class="ak-chip"><?php echo (int) $GLOBALS['wp_query']->found_posts; ?> 篇匹配档案</span>
		</div>
		<h1 class="ak-archive-title"><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
		<?php if ( get_the_archive_description() ) : ?>
			<div class="ak-archive-desc"><?php echo wp_kses_post( get_the_archive_description() ); ?></div>
		<?php endif; ?>
	</div>
</header>

<?php if ( ( ! empty( $top_cats ) && ! is_wp_error( $top_cats ) ) || 'dossier' === $list_style ) : ?>
	<div class="ak-feed-bar ak-dock-top">
		<span class="ak-section-code">CLASSIFICATION // 分类切换</span>
		<div class="ak-feed-controls">
			<?php if ( ! empty( $top_cats ) && ! is_wp_error( $top_cats ) ) : ?>
				<nav class="ak-filter-chips" aria-label="分类快速切换">
					<a class="ak-filter-chip" href="<?php echo esc_url( home_url( '/' ) ); ?>" data-state="normal">全部</a>
					<?php foreach ( $top_cats as $cat_item ) : ?>
						<?php if ( 'uncategorized' === $cat_item->slug ) { continue; } ?>
						<a
							class="ak-filter-chip"
							href="<?php echo esc_url( get_category_link( $cat_item->term_id ) ); ?>"
							data-state="<?php echo ( $cat_id === (int) $cat_item->term_id ) ? 'selected' : 'normal'; ?>"
						>
							<span><?php echo esc_html( $cat_item->name ); ?></span>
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
<?php endif; ?>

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
					<?php echo $cat_id ? 'data-cat="' . (int) $cat_id . '"' : ''; ?>
					<?php echo '' !== $tag_slug ? 'data-tag="' . esc_attr( $tag_slug ) . '"' : ''; ?>
					<?php echo is_year() || is_month() ? 'data-year="' . (int) get_query_var( 'year' ) . '"' : ''; ?>
					<?php echo is_month() ? 'data-monthnum="' . (int) get_query_var( 'monthnum' ) . '"' : ''; ?>
				>
					加载更多档案 // LOAD MORE
				</button>
			<?php endif; ?>
		<?php else : ?>
			<nav class="ak-nav-links" aria-label="归档分页">
				<?php echo wp_kses_post( paginate_links( array( 'prev_text' => '上一页', 'next_text' => '下一页' ) ) ); ?>
			</nav>
		<?php endif; ?>
	</div>
<?php else : ?>
	<div class="ak-article-panel ak-plate" style="padding:30px;">
		<p style="margin:0;">该分类或时间区间暂未记录文章。</p>
	</div>
<?php endif; ?>

<?php
get_footer();
