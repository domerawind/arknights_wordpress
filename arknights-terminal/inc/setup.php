<?php
/**
 * Core theme setup, WordPress feature support, and MU-plugin compatibility guards.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Configure theme defaults and register navigation menus.
 */
function ak_theme_setup(): void {
	load_theme_textdomain( 'arknights-terminal', AK_THEME_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );

	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	add_theme_support(
		'custom-logo',
		array(
			'height'      => 100,
			'width'       => 320,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	register_nav_menus(
		array(
			'primary' => '主导航菜单',
		)
	);
}
add_action( 'after_setup_theme', 'ak_theme_setup' );

/**
 * Enable WordPress Links Manager for page-links.php compatibility.
 */
add_filter( 'pre_option_link_manager_enabled', '__return_true' );

/**
 * Set content width for embeds.
 */
function ak_content_width(): void {
	$GLOBALS['content_width'] = 820;
}
add_action( 'after_setup_theme', 'ak_content_width', 0 );

/**
 * Guard against legacy dw-security.php jQuery 2.2.4 override pointing to a nonexistent file.
 * Runs at priority 1 (immediately after dw-security.php's priority 0) so plugins like
 * Maika, Enlighter, and WP Editor.md receive WordPress core jQuery without any 404.
 */
function ak_guard_legacy_jquery_override(): void {
	if ( is_admin() || wp_doing_ajax() ) {
		return;
	}
	$wp_scripts = wp_scripts();
	if ( ! isset( $wp_scripts->registered['jquery'] ) ) {
		return;
	}
	$registered_src = (string) $wp_scripts->registered['jquery']->src;
	if ( false === strpos( $registered_src, 'jquery-2.2.4.min.js' ) ) {
		return;
	}
	if ( file_exists( AK_THEME_DIR . '/js/jquery-2.2.4.min.js' ) ) {
		return;
	}

	wp_deregister_script( 'jquery' );
	if ( isset( $wp_scripts->registered['jquery-core'] ) ) {
		$deps = isset( $wp_scripts->registered['jquery-migrate'] )
			? array( 'jquery-core', 'jquery-migrate' )
			: array( 'jquery-core' );
		wp_register_script( 'jquery', false, $deps, false, false );
	} else {
		wp_register_script( 'jquery', includes_url( '/js/jquery/jquery.min.js' ), array(), false, false );
	}
	wp_enqueue_script( 'jquery' );
}
add_action( 'wp_enqueue_scripts', 'ak_guard_legacy_jquery_override', 1 );

/**
 * Dequeue light-theme CSS injected by legacy dw-modern.php at priority 99.
 */
function ak_dequeue_light_modern_css(): void {
	wp_dequeue_style( 'dw-modern' );
	wp_deregister_style( 'dw-modern' );
}
add_action( 'wp_enqueue_scripts', 'ak_dequeue_light_modern_css', 100 );

/**
 * Add decoding="async" to content images for smoother rendering.
 */
function ak_attachment_image_attributes( array $attr ): array {
	if ( empty( $attr['decoding'] ) ) {
		$attr['decoding'] = 'async';
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'ak_attachment_image_attributes' );

/**
 * Prevent self-pingbacks within the same site.
 */
function ak_disable_self_pingbacks( array &$links ): void {
	$home = home_url();
	foreach ( $links as $index => $link ) {
		if ( 0 === strpos( $link, $home ) ) {
			unset( $links[ $index ] );
		}
	}
}
add_action( 'pre_ping', 'ak_disable_self_pingbacks' );

/**
 * Ensure external links opened in new tabs carry rel="noopener noreferrer".
 */
function ak_secure_external_links( string $content ): string {
	if ( '' === $content || false === stripos( $content, '<a ' ) ) {
		return $content;
	}
	$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
	return (string) preg_replace_callback(
		'/<a\s+([^>]*href=["\']([^"\']+)["\'][^>]*)>/i',
		static function ( array $matches ) use ( $home_host ): string {
			$attrs = $matches[1];
			$href  = $matches[2];
			$host  = wp_parse_url( $href, PHP_URL_HOST );
			if ( ! $host || $host === $home_host ) {
				return $matches[0];
			}
			if ( false === stripos( $attrs, 'target=' ) ) {
				$attrs .= ' target="_blank"';
			}
			if ( false === stripos( $attrs, 'rel=' ) ) {
				$attrs .= ' rel="noopener noreferrer"';
			}
			return '<a ' . $attrs . '>';
		},
		$content
	);
}
add_filter( 'the_content', 'ak_secure_external_links', 20 );

/**
 * Normalize excerpt length and suffix for CJK + Latin posts.
 */
function ak_excerpt_length(): int {
	return 80;
}
add_filter( 'excerpt_length', 'ak_excerpt_length', 999 );

function ak_excerpt_more(): string {
	return '…';
}
add_filter( 'excerpt_more', 'ak_excerpt_more', 999 );

/**
 * Clamp CJK + Latin excerpts to balanced card length and provide fallback for pure photo galleries.
 */
function ak_balanced_excerpt( string $excerpt, \WP_Post $post ): string {
	$clean = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $excerpt ) ) );
	if ( '' === $clean ) {
		$raw = (string) $post->post_content;
		$img_count = preg_match_all( '/<img\b/i', $raw );
		if ( $img_count > 0 ) {
			return sprintf( '影像档案记录 // 收录 %d 张现场与胶片图像，点击进入完整浏览。', $img_count );
		}
		return '点击进入查阅完整档案正文。';
	}
	return mb_strimwidth( $clean, 0, 148, '…', 'UTF-8' );
}
add_filter( 'get_the_excerpt', 'ak_balanced_excerpt', 20, 2 );

/**
 * Add custom body classes for layout mode and single-post styling.
 */
function ak_body_classes( array $classes ): array {
	$classes[] = 'ak-theme';
	$classes[] = 'ak-list-' . sanitize_html_class( (string) ak_opt( 'post_list_style', 'dossier' ) );
	if ( is_singular() ) {
		$classes[] = 'ak-singular';
	}
	return $classes;
}
add_filter( 'body_class', 'ak_body_classes' );

/**
 * Mark active primary menu link with data-state="selected" matching Arknights toggle spec.
 */
function ak_nav_menu_link_attributes( array $atts, \WP_Post $item, \stdClass $args ): array {
	if ( isset( $args->theme_location ) && 'primary' === $args->theme_location ) {
		$classes = is_array( $item->classes ) ? $item->classes : array();
		$is_current = in_array( 'current-menu-item', $classes, true )
			|| in_array( 'current_page_item', $classes, true )
			|| in_array( 'current-menu-ancestor', $classes, true );
		$atts['data-state'] = $is_current ? 'selected' : 'normal';
		if ( $is_current ) {
			$atts['aria-current'] = 'page';
		}
	}
	return $atts;
}
add_filter( 'nav_menu_link_attributes', 'ak_nav_menu_link_attributes', 10, 3 );
