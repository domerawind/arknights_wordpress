<?php
/**
 * Template Name: 说说
 *
 * Micro-log timeline displaying 'shuoshuo' custom post type entries.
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
	<header class="ak-archive-banner ak-plate" style="border-left:4px solid var(--ak-currency-blue);">
		<div class="ak-archive-banner-inner">
			<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:8px;">
				<span class="ak-chip ak-chip--telemetry">COMMS STREAM // TRANSMISSIONS</span>
				<span class="ak-chip">LIVE LOG</span>
			</div>
			<h1 class="ak-archive-title"><?php the_title(); ?></h1>
			<?php if ( '' !== trim( wp_strip_all_tags( get_the_content() ) ) ) : ?>
				<div class="ak-archive-desc" style="margin-top:8px;"><?php the_content(); ?></div>
			<?php endif; ?>
		</div>
	</header>
	<?php
endwhile;

$shuo_query = new \WP_Query(
	array(
		'post_type'      => 'shuoshuo',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);
?>

<?php if ( $shuo_query->have_posts() ) : ?>
	<div class="ak-shuo-list">
		<?php
		while ( $shuo_query->have_posts() ) :
			$shuo_query->the_post();
			$sid      = get_the_ID();
			$likes    = ak_get_post_likes( $sid );
			$is_liked = ak_is_post_liked( $sid );
			?>
			<article class="ak-shuo-card ak-plate">
				<div class="ak-shuo-meta">
					<span class="ak-chip ak-chip--telemetry">LOG-<?php echo esc_html( sprintf( '%04d', $sid ) ); ?></span>
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'Y-m-d H:i' ) ); ?></time>
					<?php if ( ak_opt_bool( 'post_like', true ) ) : ?>
						<button
							type="button"
							class="ak-btn ak-btn--secondary ak-btn--compact ak-like-btn<?php echo $is_liked ? ' is-liked' : ''; ?>"
							data-ak-like-btn
							data-post-id="<?php echo (int) $sid; ?>"
							style="margin-left:auto;"
						>
							<?php echo ak_icon( 'heart', 'ak-icon-xs' ); ?>
							<span class="ak-like-count"><?php echo (int) $likes; ?></span>
						</button>
					<?php endif; ?>
				</div>
				<?php if ( get_the_title() ) : ?>
					<h2 class="ak-shuo-title"><?php the_title(); ?></h2>
				<?php endif; ?>
				<div class="ak-entry-content entry-content" style="padding:0;">
					<?php the_content(); ?>
				</div>
			</article>
			<?php
		endwhile;
		wp_reset_postdata();
		?>
	</div>
<?php else : ?>
	<div class="ak-article-panel ak-plate" style="padding:26px;">
		<p style="margin:0;">暂无动态记录，请在后台「说说」菜单发布内容。</p>
	</div>
<?php endif; ?>

<?php
if ( comments_open() || get_comments_number() ) {
	comments_template();
}

get_footer();
