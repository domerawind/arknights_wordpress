<?php
/**
 * 404 Not Found error terminal template.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$recent_posts = wp_get_recent_posts(
	array(
		'numberposts' => 5,
		'post_status' => 'publish',
	)
);
$req_path = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( (string) wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
?>

<section class="ak-404-terminal ak-plate" aria-label="404 未找到页面">
	<div class="ak-hazard-strip ak-hazard-strip--danger ak-404-hazard" aria-hidden="true"></div>
	<div class="ak-404-inner">
		<span class="ak-watermark ak-404-watermark" aria-hidden="true">404</span>

		<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:14px;position:relative;z-index:1;">
			<span class="ak-chip" style="background:var(--ak-danger-void);border-color:var(--ak-danger-red);color:var(--ak-ink);">
				<?php echo ak_icon( 'alert', 'ak-icon-xs' ); ?>SIGNAL LOST
			</span>
			<span class="ak-chip ak-chip--telemetry">HTTP 404</span>
			<span class="ak-chip">DIAGNOSTIC MODE</span>
		</div>

		<h1 class="ak-404-code">ERR // 404</h1>
		<p style="font-size:18px;font-weight:700;margin:0 0 8px;position:relative;z-index:1;">未定位到目标档案节点</p>
		<p style="color:var(--ak-ink-light-1);margin:0 0 18px;position:relative;z-index:1;">请求的路由可能已归档、迁址或坐标输入有误。可通过下方检索终端查找或返回主终端。</p>

		<div class="ak-404-diag">
			<div class="ak-404-diag-row"><span>STATUS</span><span>UNRESOLVED ROUTE</span></div>
			<div class="ak-404-diag-row"><span>TARGET</span><span><?php echo esc_html( $req_path ); ?></span></div>
			<div class="ak-404-diag-row"><span>RECOVERY</span><span>USE ARCHIVE SEARCH OR RETURN HOME</span></div>
		</div>

		<form class="ak-search-form" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" role="search" style="margin-bottom:20px;position:relative;z-index:1;">
			<label class="screen-reader-text" for="ak-404-search">搜索站内档案</label>
			<input id="ak-404-search" class="ak-search-input" type="search" name="s" placeholder="输入关键词搜索文章..." required />
			<button type="submit" class="ak-btn ak-btn--confirm">检索</button>
		</form>

		<div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:24px;position:relative;z-index:1;">
			<a class="ak-btn ak-btn--primary" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<?php echo ak_icon( 'arrow-left', 'ak-icon-xs' ); ?>
				<span>返回主终端首页</span>
			</a>
		</div>

		<?php if ( ! empty( $recent_posts ) ) : ?>
			<div style="border-top:1px solid var(--ak-hairline);padding-top:18px;position:relative;z-index:1;">
				<h2 style="font-size:15px;margin:0 0 10px;color:var(--ak-brand-yellow);" class="ak-tech">RECENT ARCHIVES // 最新档案索引</h2>
				<ul style="margin:0;padding-left:18px;display:flex;flex-direction:column;gap:6px;">
					<?php foreach ( $recent_posts as $rp ) : ?>
						<li>
							<a href="<?php echo esc_url( get_permalink( (int) $rp['ID'] ) ); ?>">
								<span class="ak-tech" style="font-size:12px;color:var(--ak-currency-blue);margin-right:6px;">REC-<?php echo esc_html( sprintf( '%04d', (int) $rp['ID'] ) ); ?></span>
								<?php echo esc_html( $rp['post_title'] ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
