<?php
/**
 * Author profile dossier card on single posts.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) || ! ak_opt_bool( 'author_profile', true ) ) {
	return;
}

$author_id  = (int) get_the_author_meta( 'ID' );
$bio        = trim( (string) get_the_author_meta( 'description', $author_id ) );
if ( '' === $bio ) {
	$bio = trim( (string) ak_opt( 'hero_bio', '' ) );
}
if ( '' === $bio ) {
	$bio = (string) get_bloginfo( 'description' );
}
$avatar_url = (string) ak_opt( 'hero_avatar', '' );
?>
<section class="ak-author-card ak-plate" aria-label="作者档案">
	<div class="ak-author-card-avatar">
		<?php if ( '' !== $avatar_url ) : ?>
			<img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php the_author(); ?>" width="60" height="60" />
		<?php else : ?>
			<?php echo get_avatar( $author_id, 60 ); ?>
		<?php endif; ?>
	</div>
	<div>
		<h3 class="ak-author-card-name">
			<a href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>"><?php the_author(); ?></a>
			<span class="ak-chip ak-chip--author" style="margin-left:6px;">AUTHOR</span>
		</h3>
		<p class="ak-author-card-bio"><?php echo esc_html( $bio ); ?></p>
	</div>
</section>
