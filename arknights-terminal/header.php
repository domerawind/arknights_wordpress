<?php
/**
 * Theme header template: persistent 50px tactical command bar and mobile drawer.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$callsign = trim( (string) ak_opt( 'hero_callsign', 'BG8LXU' ) );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="ak-skip-link" href="#ak-main">跳至主要内容</a>
<div class="ak-canvas-grid" aria-hidden="true"></div>

<header class="ak-topbar" role="banner">
	<div class="ak-topbar-inner">
		<div class="ak-brand-wrap">
			<?php if ( has_custom_logo() ) : ?>
				<div class="ak-brand-logo"><?php the_custom_logo(); ?></div>
			<?php else : ?>
				<a class="ak-brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
					<?php echo ak_brand_emblem_svg( 24 ); ?>
					<span class="ak-brand-title"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
				</a>
			<?php endif; ?>
			<?php if ( '' !== $callsign ) : ?>
				<span class="ak-brand-callsign">
					<span class="ak-status-beacon" aria-hidden="true"></span>
					<span><?php echo esc_html( $callsign ); ?></span>
				</span>
			<?php endif; ?>
		</div>

		<nav class="ak-nav" aria-label="主导航菜单">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'depth'          => 2,
					'container'      => false,
					'menu_class'     => 'ak-nav-list',
					'fallback_cb'    => false,
				)
			);
			?>
		</nav>

		<div class="ak-topbar-actions">
			<button type="button" id="ak-search-trigger" class="ak-search-trigger" data-ak-modal-open="ak-search-modal" aria-label="打开站内搜索">
				<?php echo ak_icon( 'search', 'ak-icon-xs' ); ?>
				<span class="ak-search-label">检索</span>
				<span class="ak-hotkey-badge" aria-hidden="true">/</span>
			</button>

			<?php if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) : ?>
				<a class="ak-admin-pill" href="<?php echo esc_url( admin_url() ); ?>">ADMIN</a>
			<?php endif; ?>

			<button type="button" id="ak-mobile-menu-btn" class="ak-mobile-menu-btn" aria-label="打开导航菜单" aria-controls="ak-mobile-drawer">
				<?php echo ak_icon( 'menu' ); ?>
			</button>
		</div>
	</div>

	<?php if ( is_singular() ) : ?>
		<div class="ak-reading-progress" aria-hidden="true">
			<div id="ak-reading-fill" class="ak-reading-progress-fill"></div>
		</div>
	<?php endif; ?>
</header>

<div id="ak-mobile-drawer" class="ak-mobile-drawer" role="dialog" aria-modal="true" aria-label="移动端导航菜单" hidden>
	<div class="ak-mobile-drawer-panel">
		<div class="ak-mobile-drawer-head">
			<span class="ak-tech" style="font-size:14px;font-weight:600;color:var(--ak-brand-yellow);">NAVIGATION // 导航</span>
			<button type="button" class="ak-modal-close" data-ak-modal-close aria-label="关闭导航菜单">
				<?php echo ak_icon( 'close', 'ak-icon-xs' ); ?>
			</button>
		</div>

		<form class="ak-mobile-search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>" role="search">
			<label class="screen-reader-text" for="ak-mobile-search-input">站内搜索</label>
			<input id="ak-mobile-search-input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="检索档案..." required />
			<button type="submit" class="ak-btn ak-btn--confirm ak-btn--compact">搜索</button>
		</form>

		<nav class="ak-mobile-nav" aria-label="移动导航">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'depth'          => 2,
					'container'      => false,
					'fallback_cb'    => false,
				)
			);
			?>
		</nav>
	</div>
</div>

<main id="ak-main" class="ak-site-main" role="main">
