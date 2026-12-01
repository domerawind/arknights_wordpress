<?php
/**
 * Template Name: 友链
 *
 * Categorized WordPress Links / Bookmarks directory.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<header class="ak-archive-banner ak-plate" style="border-left:4px solid var(--ak-primary);">
		<div class="ak-archive-banner-inner">
			<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:8px;">
				<span class="ak-chip ak-chip--telemetry">ALLIED TERMINALS // NETWORK</span>
				<span class="ak-chip">STATUS: VERIFIED</span>
			</div>
			<h1 class="ak-archive-title"><?php the_title(); ?></h1>
			<?php if ( '' !== trim( wp_strip_all_tags( get_the_content() ) ) ) : ?>
				<div class="ak-archive-desc" style="margin-top:8px;"><?php the_content(); ?></div>
			<?php endif; ?>
		</div>
	</header>
	<?php
endwhile;

$link_cats = get_terms(
	array(
		'taxonomy'   => 'link_category',
		'hide_empty' => true,
	)
);

if ( ! empty( $link_cats ) && ! is_wp_error( $link_cats ) ) :
	foreach ( $link_cats as $lcat ) :
		$bookmarks = get_bookmarks(
			array(
				'category' => (int) $lcat->term_id,
				'orderby'  => 'name',
				'order'    => 'ASC',
			)
		);
		if ( empty( $bookmarks ) ) {
			continue;
		}
		?>
		<section class="ak-links-group" aria-label="<?php echo esc_attr( $lcat->name ); ?>">
			<h2 class="ak-links-group-title"><?php echo esc_html( $lcat->name ); ?></h2>
			<div class="ak-links-grid">
				<?php foreach ( $bookmarks as $bm ) : ?>
					<a class="ak-link-card" href="<?php echo esc_url( $bm->link_url ); ?>" target="_blank" rel="noopener noreferrer">
						<div class="ak-link-avatar">
							<?php if ( ! empty( $bm->link_image ) ) : ?>
								<img src="<?php echo esc_url( $bm->link_image ); ?>" alt="<?php echo esc_attr( $bm->link_name ); ?>" width="44" height="44" />
							<?php else : ?>
								<span><?php echo esc_html( mb_strtoupper( mb_substr( $bm->link_name, 0, 2, 'UTF-8' ), 'UTF-8' ) ); ?></span>
							<?php endif; ?>
						</div>
						<div style="min-width:0;">
							<h3 class="ak-link-name"><?php echo esc_html( $bm->link_name ); ?></h3>
							<p class="ak-link-desc"><?php echo esc_html( $bm->link_description ? $bm->link_description : $bm->link_url ); ?></p>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	endforeach;
else :
	$all_bookmarks = get_bookmarks();
	if ( ! empty( $all_bookmarks ) ) :
		?>
		<div class="ak-links-grid">
			<?php foreach ( $all_bookmarks as $bm ) : ?>
				<a class="ak-link-card" href="<?php echo esc_url( $bm->link_url ); ?>" target="_blank" rel="noopener noreferrer">
					<div class="ak-link-avatar">
						<span><?php echo esc_html( mb_strtoupper( mb_substr( $bm->link_name, 0, 2, 'UTF-8' ), 'UTF-8' ) ); ?></span>
					</div>
					<div>
						<h3 class="ak-link-name"><?php echo esc_html( $bm->link_name ); ?></h3>
						<p class="ak-link-desc"><?php echo esc_html( $bm->link_description ? $bm->link_description : $bm->link_url ); ?></p>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
	<?php else : ?>
		<div class="ak-article-panel ak-plate" style="padding:26px;">
			<p style="margin:0;">当前暂未配置外部友链节点，可在后台「链接」菜单中添加。</p>
		</div>
	<?php endif; ?>
<?php endif; ?>

<?php
get_footer();
