<?php
/**
 * Stylesheet, self-hosted font, and vanilla ES6 script enqueue logic.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Print preload hints for critical self-hosted WOFF2 Latin display & numeric fonts.
 */
function ak_font_preload_links(): void {
	$fonts = array(
		'archivo-latin-wdth-normal.woff2',
		'barlow-latin-400-normal.woff2',
		'barlow-latin-600-normal.woff2',
	);
	foreach ( $fonts as $font ) {
		$href = AK_THEME_URI . '/assets/fonts/' . $font;
		echo '<link rel="preload" as="font" type="font/woff2" href="' . esc_url( $href ) . '" crossorigin>' . "\n";
	}
}
add_action( 'wp_head', 'ak_font_preload_links', 2 );

/**
 * Compute cache-busting asset version string using file modification time.
 */
function ak_asset_ver( string $rel_path ): string {
	$abs_path = AK_THEME_DIR . '/' . ltrim( $rel_path, '/' );
	if ( file_exists( $abs_path ) ) {
		$mtime = filemtime( $abs_path );
		if ( false !== $mtime ) {
			return AK_THEME_VERSION . '.' . (string) $mtime;
		}
	}
	return AK_THEME_VERSION;
}

/**
 * Enqueue modular Arknights Terminal stylesheets and defer-loaded scripts.
 */
function ak_enqueue_assets(): void {
	$css = AK_THEME_URI . '/assets/css';
	$js  = AK_THEME_URI . '/assets/js';

	wp_enqueue_style( 'ak-tokens', $css . '/tokens.css', array(), ak_asset_ver( 'assets/css/tokens.css' ) );
	wp_enqueue_style( 'ak-base', $css . '/base.css', array( 'ak-tokens' ), ak_asset_ver( 'assets/css/base.css' ) );
	wp_enqueue_style( 'ak-layout', $css . '/layout.css', array( 'ak-base' ), ak_asset_ver( 'assets/css/layout.css' ) );
	wp_enqueue_style( 'ak-components', $css . '/components.css', array( 'ak-layout' ), ak_asset_ver( 'assets/css/components.css' ) );
	wp_enqueue_style( 'ak-content', $css . '/content.css', array( 'ak-components' ), ak_asset_ver( 'assets/css/content.css' ) );
	wp_enqueue_style( 'ak-plugins', $css . '/plugins.css', array( 'ak-content' ), ak_asset_ver( 'assets/css/plugins.css' ) );

	$custom_css = (string) ak_opt( 'custom_css', '' );
	if ( '' !== trim( $custom_css ) ) {
		wp_add_inline_style( 'ak-plugins', $custom_css );
	}

	wp_enqueue_script(
		'ak-main',
		$js . '/main.js',
		array(),
		ak_asset_ver( 'assets/js/main.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	$config = array(
		'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
		'nonce'             => wp_create_nonce( 'ak_terminal_nonce' ),
		'homeUrl'           => trailingslashit( home_url( '/' ) ),
		'postId'            => is_singular() ? (int) get_queried_object_id() : 0,
		'isSingular'        => is_singular(),
		'trackViews'        => is_single() || is_page(),
		'copyNoticeEnabled' => ak_opt_bool( 'copy_notice_enable', true ),
		'copyNoticeText'    => (string) ak_opt( 'copy_notice_text', '内容已写入剪贴板，转载请注明出处与原链接。' ),
		'lightboxEnabled'   => is_singular() && ak_opt_bool( 'enable_lightbox', true ),
		'tocEnabled'        => is_singular() && ak_opt_bool( 'enable_toc', true ),
		'ajaxComments'      => ak_opt_bool( 'ajax_comments', true ),
		'requireNoRobot'    => ak_opt_bool( 'norobot', true ) && ! is_user_logged_in(),
	);

	wp_add_inline_script(
		'ak-main',
		'window.AK_CONFIG = ' . wp_json_encode( $config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ';',
		'before'
	);

	if ( ! is_singular() && 'ajax' === ak_opt( 'pagenav_style', 'ajax' ) ) {
		wp_enqueue_script(
			'ak-ajax-feed',
			$js . '/ajax-feed.js',
			array( 'ak-main' ),
			ak_asset_ver( 'assets/js/ajax-feed.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	if ( is_singular() ) {
		if ( ak_opt_bool( 'enable_lightbox', true ) ) {
			wp_enqueue_script(
				'ak-lightbox',
				$js . '/lightbox.js',
				array( 'ak-main' ),
				ak_asset_ver( 'assets/js/lightbox.js' ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
		if ( ak_opt_bool( 'enable_toc', true ) ) {
			wp_enqueue_script(
				'ak-toc',
				$js . '/toc.js',
				array( 'ak-main' ),
				ak_asset_ver( 'assets/js/toc.js' ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
		if ( comments_open() || get_comments_number() ) {
			if ( comments_open() && get_option( 'thread_comments' ) ) {
				wp_enqueue_script( 'comment-reply' );
			}
			wp_enqueue_script(
				'ak-comments',
				$js . '/comments.js',
				array( 'ak-main' ),
				ak_asset_ver( 'assets/js/comments.js' ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}
}
add_action( 'wp_enqueue_scripts', 'ak_enqueue_assets', 50 );
