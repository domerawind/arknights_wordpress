<?php
/**
 * Template helper tags: counts, reading time, relative timestamps, category tiers, and inline SVG masks.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Format large integer counts compactly (e.g. 1719 -> 1.72K).
 */
function ak_format_count( int $number ): string {
	if ( $number >= 1000 ) {
		return rtrim( rtrim( number_format( $number / 1000, 2, '.', '' ), '0' ), '.' ) . 'K';
	}
	return (string) max( 0, $number );
}

/**
 * Read post views from legacy H-Siren 'views' postmeta.
 */
function ak_get_post_views( int $post_id ): int {
	return max( 0, (int) get_post_meta( $post_id, 'views', true ) );
}

/**
 * Read post likes from legacy H-Siren 'specs_zan' postmeta.
 */
function ak_get_post_likes( int $post_id ): int {
	return max( 0, (int) get_post_meta( $post_id, 'specs_zan', true ) );
}

/**
 * Check whether current visitor cookie marks post as liked.
 */
function ak_is_post_liked( int $post_id ): bool {
	return isset( $_COOKIE[ 'specs_zan_' . $post_id ] );
}

/**
 * Estimate CJK + Latin reading time in minutes.
 */
function ak_reading_time( int $post_id ): int {
	$content = (string) get_post_field( 'post_content', $post_id );
	$plain   = wp_strip_all_tags( strip_shortcodes( $content ) );
	preg_match_all( '/[\x{4e00}-\x{9fa5}]/u', $plain, $cjk );
	$cjk_count   = count( $cjk[0] );
	$latin_plain = preg_replace( '/[\x{4e00}-\x{9fa5}]/u', ' ', $plain );
	$word_count  = str_word_count( (string) $latin_plain );
	$total       = $cjk_count + $word_count;
	return max( 1, (int) ceil( $total / 350 ) );
}

/**
 * Format timestamp as relative label for recent entries or YYYY-MM-DD for archives.
 */
function ak_relative_time( int $gmt_timestamp ): string {
	if ( $gmt_timestamp <= 0 ) {
		return '';
	}
	$diff = time() - $gmt_timestamp;
	if ( $diff < 60 ) {
		return '刚刚';
	}
	if ( $diff < HOUR_IN_SECONDS ) {
		return (int) floor( $diff / MINUTE_IN_SECONDS ) . ' 分钟前';
	}
	if ( $diff < DAY_IN_SECONDS ) {
		return (int) floor( $diff / HOUR_IN_SECONDS ) . ' 小时前';
	}
	if ( $diff < 14 * DAY_IN_SECONDS ) {
		return (int) floor( $diff / DAY_IN_SECONDS ) . ' 天前';
	}
	return wp_date( 'Y-m-d', $gmt_timestamp );
}

/**
 * Resolve post thumbnail URL: featured image -> first content image -> empty string.
 */
function ak_get_post_thumbnail_url( int $post_id, string $size = 'large' ): string {
	if ( has_post_thumbnail( $post_id ) ) {
		$url = get_the_post_thumbnail_url( $post_id, $size );
		if ( is_string( $url ) && '' !== $url ) {
			return esc_url( $url );
		}
	}
	$content = (string) get_post_field( 'post_content', $post_id );
	if ( preg_match( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $matches ) ) {
		return esc_url( $matches[1] );
	}
	return '';
}

/**
 * Map a category term ID deterministically to the 6-step clearance color ramp (1..6).
 */
function ak_get_category_tier( int $term_id ): int {
	if ( $term_id <= 0 ) {
		return 3;
	}
	return ( ( $term_id * 7 + 3 ) % 6 ) + 1;
}

/**
 * Compute days elapsed since configured site launch date.
 */
function ak_get_runtime_days(): int {
	$start_str = (string) ak_opt( 'web_buildtime', '2021-02-10' );
	$start_ts  = strtotime( $start_str );
	if ( false === $start_ts ) {
		$start_ts = strtotime( '2021-02-10' );
	}
	return max( 1, (int) floor( ( time() - $start_ts ) / DAY_IN_SECONDS ) );
}

/**
 * Determine active primary category for a post.
 */
function ak_get_primary_category( int $post_id ): ?\WP_Term {
	$cats = get_the_category( $post_id );
	if ( empty( $cats ) || is_wp_error( $cats ) ) {
		return null;
	}
	foreach ( $cats as $cat ) {
		if ( 'uncategorized' !== $cat->slug ) {
			return $cat;
		}
	}
	return $cats[0];
}

/**
 * Return clean monochrome inline SVG icons tinted at runtime via currentColor.
 */
function ak_icon( string $name, string $class = '' ): string {
	$cls = trim( 'ak-svg-icon ' . $class );
	$paths = array(
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
		'menu'     => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'close'    => '<path d="M6 6l12 12M18 6L6 18"/>',
		'eye'      => '<path d="M2 12s3.8-6.5 10-6.5S22 12 22 12s-3.8 6.5-10 6.5S2 12 2 12z"/><circle cx="12" cy="12" r="2.8"/>',
		'heart'    => '<path d="M12 20.4s-7.5-4.8-9.2-9.2C1.7 8.4 3.5 5 6.8 5c1.9 0 3.6 1 5.2 2.9C13.6 6 15.3 5 17.2 5c3.3 0 5.1 3.4 4 6.2-1.7 4.4-9.2 9.2-9.2 9.2z"/>',
		'comment'  => '<path d="M4 5h16v11H8l-4 3.5V5z"/>',
		'tag'      => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.3"/>',
		'folder'   => '<path d="M3 6h6l2 2h10v11H3V6z"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
		'arrow-up' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
		'arrow-left'  => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'lock'     => '<rect x="5" y="11" width="14" height="9" rx="1"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'radio'    => '<circle cx="12" cy="12" r="2"/><path d="M7.8 7.8a6 6 0 0 0 0 8.4M16.2 7.8a6 6 0 0 1 0 8.4M4.9 4.9a10 10 0 0 0 0 14.2M19.1 4.9a10 10 0 0 1 0 14.2"/>',
		'toc'      => '<path d="M4 6h16M4 12h11M4 18h14"/>',
		'reward'   => '<path d="M12 3v18M17 7.5c0-1.9-2.2-3.5-5-3.5S7 5.6 7 7.5 9.2 11 12 11s5 1.6 5 3.5-2.2 3.5-5 3.5-5-1.6-5-3.5"/>',
		'copy'     => '<rect x="9" y="9" width="11" height="11" rx="1"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/>',
		'check'    => '<path d="M5 13l4 4L19 7"/>',
		'alert'    => '<path d="M12 3L2 20h20L12 3z"/><path d="M12 10v4M12 17h.01"/>',
		'pin'      => '<path d="M12 17v5M7 4h10l-1.5 6 2.5 3H6l2.5-3L7 4z"/>',
		'external' => '<path d="M14 4h6v6M10 14L20 4M19 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h6"/>',
		'expand'   => '<path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/>',
		'trash'    => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
		'github'   => '<path d="M9 19c-4.5 1.5-4.5-2.5-6-3m12 6v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 0 0-1.3-3.2 4.2 4.2 0 0 0-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 0 0-6.2 0C6.5 2.8 5.4 3.1 5.4 3.1a4.2 4.2 0 0 0-.1 3.2A4.6 4.6 0 0 0 4 9.5c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V22"/>',
		'wechat'   => '<path d="M9.5 14.5C5.9 14.5 3 12.1 3 9.2 3 6.3 5.9 4 9.5 4S16 6.3 16 9.2c0 2.9-2.9 5.3-6.5 5.3zm0 0l-2.5 1.8.6-2.3"/><path d="M16 11c2.8 0 5 1.8 5 4.1 0 1.4-.8 2.6-2.1 3.3l.5 1.8-2-1.3c-.4.1-.9.1-1.4.1-2.8 0-5-1.8-5-4"/>',
		'bilibili' => '<path d="M7 3l2.5 3M17 3l-2.5 3"/><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M8.5 11v2M15.5 11v2"/>',
		'zhihu'    => '<path d="M4 7h7M4 12h7M7.5 4v14l-3 2M14 6h6v12h-6z"/>',
		'weibo'    => '<path d="M4 14c0-3.5 3.6-6.5 8-6.5s8 3 8 6.5-3.6 6-8 6-8-2.5-8-6z"/><path d="M15 4c2.8.2 5 2.4 5 5.2M15 6.8c1.3.2 2.2 1.1 2.4 2.4"/>',
		'qzone'    => '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9L12 3z"/>',
		'music'    => '<path d="M9 18V5l10-2v13"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="M3 7l9 6 9-6"/>',
		'grid'     => '<rect x="3" y="3" width="8" height="8"/><rect x="13" y="3" width="8" height="8"/><rect x="3" y="13" width="8" height="8"/><rect x="13" y="13" width="8" height="8"/>',
		'list'     => '<path d="M8 6h13M8 12h13M8 18h13"/><rect x="3" y="4.5" width="3" height="3"/><rect x="3" y="10.5" width="3" height="3"/><rect x="3" y="16.5" width="3" height="3"/>',
		'terminal' => '<rect x="3" y="4" width="18" height="16"/><path d="M7 9l4 3-4 3M13 15h4"/>',
		'compass'  => '<circle cx="12" cy="12" r="9"/><polygon points="15.5,8.5 13.4,13.4 8.5,15.5 10.6,10.6"/>',
		'link'     => '<path d="M10 13a5 5 0 0 0 7.1 0l2.8-2.8a5 5 0 0 0-7.1-7.1L11.2 4.7"/><path d="M14 11a5 5 0 0 0-7.1 0l-2.8 2.8a5 5 0 1 0 7.1 7.1l1.6-1.6"/>',
	);

	$body = $paths[ $name ] ?? '<circle cx="12" cy="12" r="4"/>';
	return '<svg class="' . esc_attr( $cls ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" stroke-linejoin="miter" aria-hidden="true">' . $body . '</svg>';
}

/**
 * Return social link items configured in Customizer.
 */
function ak_get_social_links(): array {
	$map = array(
		'wechat'   => array( 'label' => '微信', 'icon' => 'wechat', 'modal' => true ),
		'github'   => array( 'label' => 'GitHub', 'icon' => 'github', 'modal' => false ),
		'bilibili' => array( 'label' => 'Bilibili', 'icon' => 'bilibili', 'modal' => false ),
		'zhihu'    => array( 'label' => '知乎', 'icon' => 'zhihu', 'modal' => false ),
		'weibo'    => array( 'label' => '微博', 'icon' => 'weibo', 'modal' => false ),
		'qzone'    => array( 'label' => 'QQ 空间', 'icon' => 'qzone', 'modal' => false ),
		'netease'  => array( 'label' => '网易云音乐', 'icon' => 'music', 'modal' => false ),
		'qrz'      => array( 'label' => 'QRZ / 电台', 'icon' => 'radio', 'modal' => false ),
		'email'    => array( 'label' => 'Email', 'icon' => 'mail', 'modal' => false ),
	);

	$items = array();
	foreach ( $map as $key => $meta ) {
		$val = trim( (string) ak_opt( 'social_' . $key, '' ) );
		if ( '' === $val ) {
			continue;
		}
		if ( 'email' === $key && false === strpos( $val, 'mailto:' ) ) {
			$val = 'mailto:' . $val;
		}
		$items[] = array(
			'key'   => $key,
			'label' => $meta['label'],
			'icon'  => $meta['icon'],
			'url'   => $val,
			'modal' => $meta['modal'],
		);
	}
	return $items;
}

/**
 * Geometric Rhodes-inspired tactical emblem SVG for header and dossier plates.
 */
function ak_brand_emblem_svg( int $size = 24 ): string {
	$s = max( 16, $size );
	return '<svg class="ak-emblem-svg" width="' . $s . '" height="' . $s . '" viewBox="0 0 28 28" fill="none" aria-hidden="true">'
		. '<polygon points="14,2 25,8.5 25,19.5 14,26 3,19.5 3,8.5" stroke="currentColor" stroke-width="1.6"/>'
		. '<polygon points="14,7 20.5,14 14,21 7.5,14" stroke="#0098DC" stroke-width="1.8"/>'
		. '<rect x="12.5" y="12.5" width="3" height="3" fill="#0098DC"/>'
		. '<path d="M14 2v5M14 21v5M3 14h4.5M20.5 14H25" stroke="currentColor" stroke-width="1.2"/>'
		. '</svg>';
}

/**
 * Compute aggregate site view counter across published posts with 10-minute transient caching.
 */
function ak_get_total_site_views(): int {
	$cached = get_transient( 'ak_total_views_sum' );
	if ( false !== $cached && is_numeric( $cached ) ) {
		return max( 0, (int) $cached );
	}
	global $wpdb;
	$sum = (int) $wpdb->get_var(
		"SELECT COALESCE(SUM(CAST(pm.meta_value AS UNSIGNED)), 0)
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE p.post_status = 'publish'
		   AND p.post_type = 'post'
		   AND pm.meta_key = 'views'"
	);
	$sum = max( 0, $sum );
	set_transient( 'ak_total_views_sum', $sum, 10 * MINUTE_IN_SECONDS );
	return $sum;
}

/**
 * Compute site operational level (years online) and yearly progress ring metrics.
 */
function ak_get_site_level_data(): array {
	$start_str = (string) ak_opt( 'web_buildtime', '2021-02-10' );
	$tz        = wp_timezone();
	$now       = new \DateTimeImmutable( 'now', $tz );
	try {
		$start = new \DateTimeImmutable( $start_str, $tz );
	} catch ( \Exception $e ) {
		$start = new \DateTimeImmutable( '2021-02-10', $tz );
	}

	if ( $start > $now ) {
		$level = 1;
		$pct   = 5;
	} else {
		$diff       = $start->diff( $now );
		$years      = (int) $diff->y;
		$level      = max( 1, $years + 1 );
		$year_start = $start->modify( '+' . $years . ' years' );
		$year_end   = $start->modify( '+' . ( $years + 1 ) . ' years' );
		$span       = max( 1, $year_end->getTimestamp() - $year_start->getTimestamp() );
		$elapsed    = max( 0, $now->getTimestamp() - $year_start->getTimestamp() );
		$pct        = min( 100, max( 4, (int) round( ( $elapsed / $span ) * 100 ) ) );
	}

	$radius        = 27;
	$circumference = round( 2 * M_PI * $radius, 2 );
	$dashoffset    = round( $circumference * ( 1 - $pct / 100 ), 2 );

	return array(
		'level'         => $level,
		'pct'           => $pct,
		'days'          => ak_get_runtime_days(),
		'start_date'    => $start->format( 'Y-m-d' ),
		'radius'        => $radius,
		'circumference' => $circumference,
		'dashoffset'    => $dashoffset,
	);
}

/**
 * Collect up to 4 top-level non-home navigation items (or top categories) for Lobby command tiles.
 */
function ak_get_lobby_tiles(): array {
	$home_norm = untrailingslashit( home_url( '/' ) );
	$locations = get_nav_menu_locations();
	$tiles     = array();
	$seen_urls = array( $home_norm );

	$map_meta = array(
		'about'   => array( 'code' => 'PROFILE // 个人档案', 'icon' => 'terminal' ),
		'关于'      => array( 'code' => 'PROFILE // 个人档案', 'icon' => 'terminal' ),
		'摄影'      => array( 'code' => 'GALLERY // 影像归档', 'icon' => 'expand' ),
		'photo'   => array( 'code' => 'GALLERY // 影像归档', 'icon' => 'expand' ),
		'生活'      => array( 'code' => 'LIFE LOG // 随笔', 'icon' => 'compass' ),
		'说说'      => array( 'code' => 'COMMS // 短讯', 'icon' => 'radio' ),
		'shuo'    => array( 'code' => 'COMMS // 短讯', 'icon' => 'radio' ),
		'mc'      => array( 'code' => 'REALM // 联机节点', 'icon' => 'grid' ),
		'游戏'      => array( 'code' => 'SECTOR // 游戏', 'icon' => 'grid' ),
		'友链'      => array( 'code' => 'ALLIES // 友情链接', 'icon' => 'link' ),
		'links'   => array( 'code' => 'ALLIES // 友情链接', 'icon' => 'link' ),
		'archive' => array( 'code' => 'CHRONO // 时间归档', 'icon' => 'folder' ),
		'归档'      => array( 'code' => 'CHRONO // 时间归档', 'icon' => 'folder' ),
	);

	if ( ! empty( $locations['primary'] ) ) {
		$menu_items = wp_get_nav_menu_items( (int) $locations['primary'] );
		if ( is_array( $menu_items ) ) {
			foreach ( $menu_items as $item ) {
				if ( 0 !== (int) $item->menu_item_parent ) {
					continue;
				}
				$url_norm = untrailingslashit( (string) $item->url );
				if ( '' === $url_norm || in_array( $url_norm, $seen_urls, true ) ) {
					continue;
				}
				$seen_urls[] = $url_norm;
				$title_str   = trim( wp_strip_all_tags( (string) $item->title ) );
				$lower       = function_exists( 'mb_strtolower' ) ? mb_strtolower( $title_str ) : strtolower( $title_str );
				$code        = 'SECTOR // 导航';
				$icon        = 'folder';
				foreach ( $map_meta as $needle => $meta ) {
					if ( false !== strpos( $lower, $needle ) || false !== strpos( strtolower( $url_norm ), $needle ) ) {
						$code = $meta['code'];
						$icon = $meta['icon'];
						break;
					}
				}
				$tiles[] = array(
					'title'    => $title_str,
					'code'     => $code,
					'url'      => (string) $item->url,
					'icon'     => $icon,
					'external' => '_blank' === (string) $item->target,
				);
				if ( count( $tiles ) >= 4 ) {
					break;
				}
			}
		}
	}

	if ( count( $tiles ) < 3 ) {
		$cats = get_categories(
			array(
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => 6,
				'hide_empty' => true,
			)
		);
		if ( is_array( $cats ) ) {
			foreach ( $cats as $cat ) {
				$cat_url  = get_category_link( $cat );
				$url_norm = untrailingslashit( (string) $cat_url );
				if ( in_array( $url_norm, $seen_urls, true ) ) {
					continue;
				}
				$seen_urls[] = $url_norm;
				$tiles[]     = array(
					'title'    => $cat->name,
					'code'     => 'ARCHIVE // ' . sprintf( '%02d', (int) $cat->count ) . ' 篇',
					'url'      => $cat_url,
					'icon'     => 'folder',
					'external' => false,
				);
				if ( count( $tiles ) >= 4 ) {
					break;
				}
			}
		}
	}

	return $tiles;
}
