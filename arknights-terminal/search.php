<?php
/**
 * Search results template with instant re-query bar.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$query_str  = get_search_query();
$list_style = ( 'compact' === ak_opt( 'post_list_style', 'dossier' ) ) ? 'compact' : 'dossier';
$feed_class = ( 'compact' === $list_style ) ? 'ak-feed-compact' : 'ak-feed-grid';
?>

<header class="ak-archive-banner ak-plate" style="border-left:4px solid var(--ak-confirm-gold);">
	<div class="ak-archive-banner-inner">
		<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:8px;">
			<span class="ak-chip ak-chip--telemetry">QUERY // SEARCH</span>
			<span class="ak-chip">命中 <?php echo (int) $GLOBALS['wp_query']->found_posts; ?> 条记录</span>
		</div>
		<h1 class="ak-archive-title" style="margin-bottom:14px;">
			检索关键词：<?php echo esc_html( '' !== $query_str ? $query_str : '全部' ); ?>
		</h1>
		<form class="ak-search-form" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" role="search">
			<label class="screen-reader-text" for="ak-page-search-input">站内搜索</label>
			<input id="ak-page-search-input" class="ak-search-input" type="search" name="s" value="<?php echo esc_attr( $query_str ); ?>" placeholder="输入新的检索关键词..." required />
			<button type="submit" class="ak-btn ak-btn--confirm">重新检索</button>
		</form>
	</div>
</header>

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
				<button type="button" id="ak-load-more" class="ak-btn ak-btn--confirm" data-state="normal" data-next-page="2" data-s="<?php echo esc_attr( $query_str ); ?>">
					加载更多结果 // LOAD MORE
				</button>
			<?php endif; ?>
		<?php else : ?>
			<nav class="ak-nav-links" aria-label="搜索结果分页">
				<?php echo wp_kses_post( paginate_links( array( 'prev_text' => '上一页', 'next_text' => '下一页' ) ) ); ?>
			</nav>
		<?php endif; ?>
	</div>
<?php else : ?>
	<div class="ak-article-panel ak-plate" style="padding:28px;">
		<p style="margin:0 0 12px;">未匹配到包含「<?php echo esc_html( $query_str ); ?>」的档案条目，可尝试更换关键词或返回首页浏览最新日志。</p>
		<a class="ak-btn ak-btn--primary ak-btn--compact" href="<?php echo esc_url( home_url( '/' ) ); ?>">返回主终端</a>
	</div>
<?php endif; ?>

<?php
get_footer();
