<?php
/**
 * Home tactical identity terminal & optional broadcast notice strip.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ak_opt_bool( 'notice_enable', false ) ) {
	$notice = trim( (string) ak_opt( 'notice_text', '' ) );
	if ( '' !== $notice ) :
		?>
		<div class="ak-notice-bar" role="status">
			<span class="ak-notice-tag">NOTICE</span>
			<div class="ak-notice-content"><?php echo wp_kses_post( $notice ); ?></div>
		</div>
		<?php
	endif;
}

if ( ! ak_opt_bool( 'hero_enable', true ) ) {
	return;
}

$avatar_url  = (string) ak_opt( 'hero_avatar', '' );
if ( '' === $avatar_url ) {
	$avatar_url = (string) get_avatar_url( get_option( 'admin_email' ), array( 'size' => 192 ) );
}
$hero_bg     = (string) ak_opt( 'hero_bg', '' );
$callsign    = trim( (string) ak_opt( 'hero_callsign', 'BG8LXU' ) );
$subtitle    = trim( (string) ak_opt( 'hero_subtitle', '' ) );
if ( '' === $subtitle ) {
	$subtitle = (string) get_bloginfo( 'description' );
}
$bio         = trim( (string) ak_opt( 'hero_bio', '' ) );
$social_list = ak_get_social_links();
$post_counts = wp_count_posts( 'post' );
$pub_posts   = isset( $post_counts->publish ) ? (int) $post_counts->publish : 0;
$runtime     = ak_get_runtime_days();
$total_views = ak_get_total_site_views();
$lv_data     = ak_get_site_level_data();
$lobby_tiles = ak_get_lobby_tiles();

$latest_query = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 1,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
$latest_post  = ! empty( $latest_query->posts ) ? $latest_query->posts[0] : null;
$latest_thumb = $latest_post ? ak_get_post_thumbnail_url( (int) $latest_post->ID, 'medium_large' ) : '';
?>
<section class="ak-hero ak-lobby ak-plate" aria-label="站点终端概览">
	<?php if ( '' !== $hero_bg ) : ?>
		<div class="ak-hero-bg" style="background-image:url('<?php echo esc_url( $hero_bg ); ?>');"></div>
	<?php endif; ?>

	<div class="ak-lobby-topbar">
		<div class="ak-lobby-sys">
			<span class="ak-status-beacon" aria-hidden="true"></span>
			<span class="ak-lobby-sys-code">TERMINAL // SECTOR CQ-OL39</span>
			<time id="ak-live-clock" class="ak-lobby-clock" datetime="<?php echo esc_attr( wp_date( 'c' ) ); ?>">
				<?php echo esc_html( wp_date( 'Y/m/d H:i' ) ); ?>
			</time>
		</div>

		<div class="ak-lobby-currencies" aria-label="终端统计指标">
			<div class="ak-currency-pill ak-currency-pill--blue">
				<span class="ak-currency-key">ARCHIVES</span>
				<span class="ak-currency-val"><?php echo esc_html( sprintf( '%02d', $pub_posts ) ); ?></span>
			</div>
			<div class="ak-currency-pill ak-currency-pill--cyan">
				<span class="ak-currency-key">VIEWS</span>
				<span class="ak-currency-val"><?php echo esc_html( ak_format_count( $total_views ) ); ?></span>
			</div>
			<div class="ak-currency-pill ak-currency-pill--yellow">
				<span class="ak-currency-key">UPTIME</span>
				<span class="ak-currency-val"><?php echo esc_html( number_format_i18n( $runtime ) ); ?>D</span>
			</div>
		</div>
	</div>

	<div class="ak-lobby-stage">
		<div class="ak-lobby-operator">
			<span class="ak-watermark ak-lobby-watermark" aria-hidden="true"><?php echo esc_html( '' !== $callsign ? $callsign : 'TERMINAL' ); ?></span>

			<div class="ak-lobby-id-head">
				<div class="ak-lv-ring" title="<?php echo esc_attr( sprintf( '建站第 %d 年 · 本年度进度 %d%%', $lv_data['level'], $lv_data['pct'] ) ); ?>">
					<svg viewBox="0 0 64 64" width="68" height="68" fill="none" aria-hidden="true">
						<circle class="ak-lv-track" cx="32" cy="32" r="<?php echo esc_attr( (string) $lv_data['radius'] ); ?>" fill="none"></circle>
						<circle class="ak-lv-arc" cx="32" cy="32" r="<?php echo esc_attr( (string) $lv_data['radius'] ); ?>"
							fill="none"
							stroke-dasharray="<?php echo esc_attr( (string) $lv_data['circumference'] ); ?>"
							stroke-dashoffset="<?php echo esc_attr( (string) $lv_data['dashoffset'] ); ?>"></circle>
					</svg>
					<div class="ak-lv-readout">
						<span class="ak-lv-label">LV</span>
						<span class="ak-lv-num"><?php echo esc_html( sprintf( '%02d', $lv_data['level'] ) ); ?></span>
					</div>
				</div>

				<?php if ( '' !== $avatar_url ) : ?>
					<div class="ak-hero-avatar-frame ak-corner-brackets">
						<img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" width="88" height="88" />
					</div>
				<?php endif; ?>

				<div class="ak-hero-identity">
					<div class="ak-hero-kicker">
						<span class="ak-chip ak-chip--author">PRTS // ONLINE</span>
						<?php if ( '' !== $callsign ) : ?>
							<span class="ak-chip ak-chip--ua"><?php echo ak_icon( 'radio', 'ak-icon-xs' ); ?><?php echo esc_html( $callsign ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $subtitle ) : ?>
							<span class="ak-chip"><?php echo esc_html( $subtitle ); ?></span>
						<?php endif; ?>
					</div>
					<h1 class="ak-hero-title"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
				</div>
			</div>

			<div class="ak-lobby-exp">
				<div class="ak-lobby-exp-meta">
					<span>OP-YEAR PROGRESS // <?php echo esc_html( (string) $lv_data['pct'] ); ?>%</span>
					<span>SINCE <?php echo esc_html( $lv_data['start_date'] ); ?></span>
				</div>
				<div class="ak-lobby-exp-track" aria-hidden="true">
					<div class="ak-lobby-exp-fill" style="width:<?php echo esc_attr( (string) $lv_data['pct'] ); ?>%;"></div>
				</div>
			</div>

			<?php if ( '' !== $bio ) : ?>
				<p class="ak-hero-bio"><?php echo esc_html( $bio ); ?></p>
			<?php endif; ?>

			<?php if ( ! empty( $social_list ) ) : ?>
				<div class="ak-social-row" aria-label="外部联络方式">
					<?php foreach ( $social_list as $item ) : ?>
						<?php if ( ! empty( $item['modal'] ) ) : ?>
							<button type="button" class="ak-social-btn" data-ak-modal-open="ak-wechat-modal">
								<?php echo ak_icon( $item['icon'], 'ak-icon-xs' ); ?>
								<span><?php echo esc_html( $item['label'] ); ?></span>
							</button>
						<?php else : ?>
							<a class="ak-social-btn" href="<?php echo esc_url( $item['url'] ); ?>" target="_blank" rel="noopener noreferrer">
								<?php echo ak_icon( $item['icon'], 'ak-icon-xs' ); ?>
								<span><?php echo esc_html( $item['label'] ); ?></span>
							</a>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="ak-lobby-deck-stage">
			<div class="ak-lobby-deck" aria-label="快速终端入口">
				<?php if ( $latest_post ) : ?>
					<?php
					$lid   = (int) $latest_post->ID;
					$lcat  = ak_get_primary_category( $lid );
					$lcode = 'REC-' . sprintf( '%04d', $lid );
					?>
					<a class="ak-deck-primary" href="<?php echo esc_url( get_permalink( $lid ) ); ?>">
						<div class="ak-deck-primary-body">
							<div class="ak-deck-primary-meta">
								<span class="ak-deck-badge">LATEST DISPATCH // <?php echo esc_html( $lcode ); ?></span>
								<?php if ( $lcat ) : ?>
									<span class="ak-deck-cat"><?php echo esc_html( $lcat->name ); ?></span>
								<?php endif; ?>
							</div>
							<h2 class="ak-deck-primary-title"><?php echo esc_html( get_the_title( $lid ) ); ?></h2>
							<div class="ak-deck-primary-foot">
								<span><?php echo esc_html( get_the_date( 'Y-m-d', $lid ) ); ?> · <?php echo esc_html( ak_format_count( ak_get_post_views( $lid ) ) ); ?> 浏览</span>
								<span class="ak-deck-enter">READ FILE <?php echo ak_icon( 'arrow-right', 'ak-icon-xs' ); ?></span>
							</div>
						</div>
						<div class="ak-deck-primary-media" aria-hidden="true">
							<?php if ( '' !== $latest_thumb ) : ?>
								<img src="<?php echo esc_url( $latest_thumb ); ?>" alt="" loading="eager" decoding="async" />
							<?php else : ?>
								<div class="ak-deck-primary-fallback">
									<span><?php echo esc_html( $lcode ); ?></span>
								</div>
							<?php endif; ?>
						</div>
					</a>
				<?php endif; ?>

				<div class="ak-deck-tiles">
					<?php foreach ( $lobby_tiles as $index => $tile ) : ?>
						<?php
						$t_attrs = ! empty( $tile['external'] ) ? ' target="_blank" rel="noopener noreferrer"' : '';
						?>
						<a class="ak-deck-tile" href="<?php echo esc_url( $tile['url'] ); ?>"<?php echo $t_attrs; ?>>
							<div class="ak-deck-tile-top">
								<span class="ak-deck-tile-code"><?php echo esc_html( $tile['code'] ); ?></span>
								<span class="ak-deck-tile-num"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span>
							</div>
							<div class="ak-deck-tile-main">
								<span class="ak-deck-tile-title"><?php echo esc_html( $tile['title'] ); ?></span>
								<span class="ak-deck-tile-icon" aria-hidden="true"><?php echo ak_icon( $tile['icon'], 'ak-icon-sm' ); ?></span>
							</div>
						</a>
					<?php endforeach; ?>

					<button type="button" class="ak-deck-tile ak-deck-tile--confirm" data-ak-modal-open="ak-search-modal">
						<div class="ak-deck-tile-main">
							<div class="ak-deck-confirm-copy">
								<span class="ak-deck-tile-code">QUICK SEARCH // 档案库全站索引</span>
								<span class="ak-deck-tile-title">检索档案库</span>
							</div>
							<span class="ak-deck-confirm-key" aria-hidden="true">/</span>
						</div>
					</button>
				</div>
			</div>
		</div>
	</div>
</section>
<?php wp_reset_postdata(); ?>
