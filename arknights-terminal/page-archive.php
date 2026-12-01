<?php
/**
 * Template Name: 归档
 *
 * Chronological post archive grouped by year.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$archive_query = new \WP_Query(
	array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);

$grouped = array();
if ( $archive_query->have_posts() ) {
	while ( $archive_query->have_posts() ) {
		$archive_query->the_post();
		$yr = get_the_date( 'Y' );
		if ( ! isset( $grouped[ $yr ] ) ) {
			$grouped[ $yr ] = array();
		}
		$grouped[ $yr ][] = array(
			'id'       => get_the_ID(),
			'date'     => get_the_date( 'm-d' ),
			'title'    => get_the_title(),
			'url'      => get_permalink(),
			'views'    => ak_get_post_views( get_the_ID() ),
			'category' => ak_get_primary_category( get_the_ID() ),
		);
	}
	wp_reset_postdata();
}
?>

<header class="ak-archive-banner ak-plate" style="border-left:4px solid var(--ak-brand-yellow);">
	<div class="ak-archive-banner-inner">
		<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:8px;">
			<span class="ak-chip ak-chip--telemetry">TIMELINE // CHRONO INDEX</span>
			<span class="ak-chip">共 <?php echo (int) $archive_query->found_posts; ?> 篇已发布文章</span>
		</div>
		<h1 class="ak-archive-title"><?php the_title(); ?></h1>
	</div>
</header>

<?php if ( ! empty( $grouped ) ) : ?>
	<?php foreach ( $grouped as $year => $items ) : ?>
		<section class="ak-timeline-year" aria-label="<?php echo esc_attr( $year . ' 年归档' ); ?>">
			<div class="ak-timeline-year-head">
				<span>YEAR // <?php echo esc_html( $year ); ?></span>
				<span class="ak-chip"><?php echo count( $items ); ?> 篇</span>
			</div>
			<ul class="ak-timeline-list">
				<?php foreach ( $items as $item ) : ?>
					<?php
					$cat  = $item['category'];
					$tier = $cat ? ak_get_category_tier( (int) $cat->term_id ) : 3;
					?>
					<li class="ak-timeline-item">
						<span class="ak-timeline-date"><?php echo esc_html( $year . '-' . $item['date'] ); ?></span>
						<a class="ak-timeline-title" href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
						<div style="display:flex;align-items:center;gap:8px;">
							<?php if ( $cat ) : ?>
								<a class="ak-cat-tag ak-tier-<?php echo (int) $tier; ?>" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
									<?php echo esc_html( $cat->name ); ?>
								</a>
							<?php endif; ?>
							<span class="ak-metric ak-metric--blue ak-tech"><?php echo esc_html( ak_format_count( $item['views'] ) ); ?></span>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endforeach; ?>
<?php else : ?>
	<div class="ak-article-panel ak-plate" style="padding:30px;">
		<p style="margin:0;">暂无已发布文章。</p>
	</div>
<?php endif; ?>

<?php
get_footer();
