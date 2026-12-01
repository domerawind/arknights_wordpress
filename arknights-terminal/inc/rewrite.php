<?php
/**
 * Custom post types (shuoshuo) and URL rewrite compatibility (no /category/ base & nickname author URL).
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the 'shuoshuo' custom post type for micro-logs.
 */
function ak_register_shuoshuo_cpt(): void {
	if ( ! ak_opt_bool( 'enable_shuoshuo', true ) ) {
		return;
	}
	$labels = array(
		'name'               => '说说',
		'singular_name'      => '说说',
		'add_new'            => '发布说说',
		'add_new_item'       => '发布新说说',
		'edit_item'          => '编辑说说',
		'new_item'           => '新说说',
		'all_items'          => '全部说说',
		'view_item'          => '查看说说',
		'search_items'       => '搜索说说',
		'not_found'          => '暂无说说记录',
		'not_found_in_trash' => '回收站内暂无说说',
		'menu_name'          => '说说',
	);
	register_post_type(
		'shuoshuo',
		array(
			'labels'       => $labels,
			'public'       => true,
			'has_archive'  => true,
			'show_in_rest' => true,
			'menu_position'=> 5,
			'menu_icon'    => 'dashicons-megaphone',
			'supports'     => array( 'title', 'editor', 'author', 'comments' ),
		)
	);
}
add_action( 'init', 'ak_register_shuoshuo_cpt' );

/**
 * Ensure category & archive URLs receive trailing slashes consistently.
 */
function ak_nice_trailingslashit( string $string, string $type_of_url ): string {
	if ( 'single' !== $type_of_url ) {
		return trailingslashit( $string );
	}
	return $string;
}
add_filter( 'user_trailingslashit', 'ak_nice_trailingslashit', 10, 2 );

/**
 * Remove /category/ prefix from category URLs while redirecting legacy /category/* requests (301).
 */
function ak_no_category_base_permastruct(): void {
	if ( ! ak_opt_bool( 'no_category_base', true ) ) {
		return;
	}
	global $wp_rewrite;
	if ( isset( $wp_rewrite->extra_permastructs['category']['struct'] ) ) {
		$wp_rewrite->extra_permastructs['category']['struct'] = '%category%';
	}
}
add_action( 'init', 'ak_no_category_base_permastruct' );

function ak_no_category_base_rewrite_rules( array $category_rewrite ): array {
	if ( ! ak_opt_bool( 'no_category_base', true ) ) {
		return $category_rewrite;
	}
	$rules      = array();
	$categories = get_categories( array( 'hide_empty' => false ) );
	foreach ( $categories as $category ) {
		$nicename = $category->slug;
		if ( (int) $category->parent === (int) $category->cat_ID ) {
			$category->parent = 0;
		} elseif ( (int) $category->parent !== 0 ) {
			$parents = get_category_parents( $category->parent, false, '/', true );
			if ( ! is_wp_error( $parents ) ) {
				$nicename = $parents . $nicename;
			}
		}
		$rules[ '(' . $nicename . ')/(?:feed/)?(feed|rdf|rss|rss2|atom)/?$' ] = 'index.php?category_name=$matches[1]&feed=$matches[2]';
		$rules[ '(' . $nicename . ')/page/?([0-9]{1,})/?$' ]                  = 'index.php?category_name=$matches[1]&paged=$matches[2]';
		$rules[ '(' . $nicename . ')/?$' ]                                     = 'index.php?category_name=$matches[1]';
	}

	$old_base = get_option( 'category_base' ) ? (string) get_option( 'category_base' ) : 'category';
	$old_base = trim( $old_base, '/' );
	$rules[ $old_base . '/(.*)$' ] = 'index.php?category_redirect=$matches[1]';

	return $rules;
}
add_filter( 'category_rewrite_rules', 'ak_no_category_base_rewrite_rules' );

function ak_no_category_base_query_vars( array $vars ): array {
	$vars[] = 'category_redirect';
	return $vars;
}
add_filter( 'query_vars', 'ak_no_category_base_query_vars' );

function ak_no_category_base_request( array $query_vars ): array {
	if ( isset( $query_vars['category_redirect'] ) ) {
		$catlink = trailingslashit( home_url() ) . user_trailingslashit( ltrim( (string) $query_vars['category_redirect'], '/' ), 'category' );
		wp_safe_redirect( $catlink, 301 );
		exit;
	}
	return $query_vars;
}
add_filter( 'request', 'ak_no_category_base_request' );

function ak_flush_rewrite_rules(): void {
	ak_no_category_base_permastruct();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'ak_flush_rewrite_rules' );
add_action( 'created_category', 'ak_flush_rewrite_rules' );
add_action( 'edited_category', 'ak_flush_rewrite_rules' );
add_action( 'delete_category', 'ak_flush_rewrite_rules' );

/**
 * Preserve author nickname-based author archive URLs from H-Siren.
 */
function ak_author_nickname_request( array $query_vars ): array {
	if ( ! ak_opt_bool( 'author_nickname_url', true ) ) {
		return $query_vars;
	}
	if ( array_key_exists( 'author_name', $query_vars ) ) {
		global $wpdb;
		$author_id = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'nickname' AND meta_value = %s LIMIT 1",
				urldecode( (string) $query_vars['author_name'] )
			)
		);
		if ( $author_id ) {
			$query_vars['author'] = (int) $author_id;
			unset( $query_vars['author_name'] );
		}
	}
	return $query_vars;
}
add_filter( 'request', 'ak_author_nickname_request' );

function ak_author_nickname_link( string $link, int $author_id, string $author_nicename ): string {
	if ( ! ak_opt_bool( 'author_nickname_url', true ) ) {
		return $link;
	}
	$nickname = get_user_meta( $author_id, 'nickname', true );
	if ( $nickname ) {
		$link = str_replace( $author_nicename, rawurlencode( (string) $nickname ), $link );
	}
	return $link;
}
add_filter( 'author_link', 'ak_author_nickname_link', 10, 3 );
