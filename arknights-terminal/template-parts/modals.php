<?php
/**
 * Shared floating modals: Search terminal, WeChat QR, Reward QR, Image Lightbox, and Toast region.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wechat_qr   = trim( (string) ak_opt( 'social_wechat', '' ) );
$wechat_pay  = trim( (string) ak_opt( 'wechat_code', '' ) );
$alipay_pay  = trim( (string) ak_opt( 'alipay_code', '' ) );
?>
<!-- Search Modal -->
<div id="ak-search-modal" class="ak-modal" role="dialog" aria-modal="true" aria-labelledby="ak-search-modal-title" hidden>
	<div class="ak-modal-dialog">
		<div class="ak-modal-header">
			<h2 id="ak-search-modal-title" class="ak-modal-title">
				<?php echo ak_icon( 'search', 'ak-icon-xs' ); ?> 站内档案检索 // SEARCH
			</h2>
			<button type="button" class="ak-modal-close" data-ak-modal-close aria-label="关闭搜索">
				<?php echo ak_icon( 'close', 'ak-icon-xs' ); ?>
			</button>
		</div>
		<form class="ak-search-form" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" role="search">
			<label class="screen-reader-text" for="ak-search-input">搜索关键词</label>
			<input id="ak-search-input" class="ak-search-input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="输入关键词后按 Enter 检索文章与笔记..." required />
			<button type="submit" class="ak-btn ak-btn--confirm">检索</button>
		</form>
	</div>
</div>

<?php if ( '' !== $wechat_qr ) : ?>
<!-- WeChat Contact QR Modal -->
<div id="ak-wechat-modal" class="ak-modal" role="dialog" aria-modal="true" aria-labelledby="ak-wechat-modal-title" hidden>
	<div class="ak-modal-dialog">
		<div class="ak-modal-header">
			<h2 id="ak-wechat-modal-title" class="ak-modal-title">微信联络通道 // WECHAT</h2>
			<button type="button" class="ak-modal-close" data-ak-modal-close aria-label="关闭弹窗">
				<?php echo ak_icon( 'close', 'ak-icon-xs' ); ?>
			</button>
		</div>
		<div class="ak-qr-grid">
			<div class="ak-qr-card">
				<img src="<?php echo esc_url( $wechat_qr ); ?>" alt="微信名片二维码" loading="lazy" />
				<div class="ak-qr-label">扫码添加微信</div>
			</div>
		</div>
	</div>
</div>
<?php endif; ?>

<?php if ( '' !== $wechat_pay || '' !== $alipay_pay ) : ?>
<!-- Reward QR Modal -->
<div id="ak-reward-modal" class="ak-modal" role="dialog" aria-modal="true" aria-labelledby="ak-reward-modal-title" hidden>
	<div class="ak-modal-dialog">
		<div class="ak-modal-header">
			<h2 id="ak-reward-modal-title" class="ak-modal-title">物资补给 // 赞赏支持</h2>
			<button type="button" class="ak-modal-close" data-ak-modal-close aria-label="关闭弹窗">
				<?php echo ak_icon( 'close', 'ak-icon-xs' ); ?>
			</button>
		</div>
		<div class="ak-qr-grid">
			<?php if ( '' !== $wechat_pay ) : ?>
				<div class="ak-qr-card">
					<img src="<?php echo esc_url( $wechat_pay ); ?>" alt="微信赞赏二维码" loading="lazy" />
					<div class="ak-qr-label">微信支付 // WECHAT PAY</div>
				</div>
			<?php endif; ?>
			<?php if ( '' !== $alipay_pay ) : ?>
				<div class="ak-qr-card">
					<img src="<?php echo esc_url( $alipay_pay ); ?>" alt="支付宝赞赏二维码" loading="lazy" />
					<div class="ak-qr-label">支付宝 // ALIPAY</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php endif; ?>

<!-- Native Photography Lightbox -->
<div id="ak-lightbox" class="ak-lightbox" role="dialog" aria-modal="true" aria-label="图片放大查看" hidden>
	<div class="ak-lightbox-bar">
		<span id="ak-lightbox-counter" class="ak-lightbox-counter">01 / 01</span>
		<button type="button" id="ak-lightbox-close" class="ak-modal-close" aria-label="关闭看图">
			<?php echo ak_icon( 'close' ); ?>
		</button>
	</div>
	<div class="ak-lightbox-stage">
		<button type="button" id="ak-lightbox-prev" class="ak-lightbox-nav" aria-label="上一张">
			<?php echo ak_icon( 'arrow-left' ); ?>
		</button>
		<img id="ak-lightbox-img" src="" alt="" />
		<button type="button" id="ak-lightbox-next" class="ak-lightbox-nav" aria-label="下一张">
			<?php echo ak_icon( 'arrow-right' ); ?>
		</button>
	</div>
	<div id="ak-lightbox-caption" class="ak-lightbox-caption"></div>
</div>

<!-- Toast Notification Float Region -->
<div id="ak-toast-region" class="ak-toast-region" aria-live="polite"></div>
