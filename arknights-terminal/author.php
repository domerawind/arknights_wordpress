<?php
/**
 * Author archive template.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$author_id  = (int) get_queried_object_id();
$author     = get_userdata( $author_id );
$bio        = $author ? trim( (string) get_user_meta( $author_id, 'description', true ) ) : '';
if ( '' === $bio ) {
	$bio = trim( (string) ak_opt( 'hero_bio', '' ) );
}
$avatar_url = (string) ak_opt( 'hero_avatar', '' );
$list_style = ( 'compact' === ak_opt( 'post_list_style', 'dossier' ) ) ? 'compact' : 'dossier';
$feed_class = ( 'compact' === $list_style ) ? 'ak-feed-compact' : 'ak-feed-grid';
?>

<header class="ak-archive-banner ak-plate" style="border-left:4px solid var(--ak-primary);">
	<div class="ak-archive-banner-inner" style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
		<div class="ak-author-card-avatar" style="width:72px;height:72px;">
			<?php if ( '' !== $avatar_url ) : ?>
				<img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $author ? $author->display_name : '' ); ?>" width="72" height="72" />
			<?php else : ?>
				<?php echo get_avatar( $author_id, 72 ); ?>
			<?php endif; ?>
		</div>
		<div>
			<div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
				<span class="ak-chip ak-chip--author">AUTHOR DOSSIER</span>
				<span class="ak-chip"><?php echo (int) $GLOBALS['wp_query']->found_posts; ?> 篇档案</span>
			</div>
			<h1 class="ak-archive-title"><?php echo esc_html( $author ? $author->display_name : get_the_author() ); ?></h1>
			<?php if ( '' !== $bio ) : ?>
				<p class="ak-archive-desc"><?php echo esc_html( $bio ); ?></p>
			<?php endif; ?>
		</div>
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
				<button type="button" id="ak-load-more" class="ak-btn ak-btn--confirm" data-state="normal" data-next-page="2" data-author="<?php echo (int) $author_id; ?>">
					加载更多档案 // LOAD MORE
				</button>
			<?php endif; ?>
		<?php else : ?>
			<nav class="ak-nav-links" aria-label="作者归档分页">
				<?php echo wp_kses_post( paginate_links( array( 'prev_text' => '上一页', 'next_text' => '下一页' ) ) ); ?>
			</nav>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php
get_footer();
