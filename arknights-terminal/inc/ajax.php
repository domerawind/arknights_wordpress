<?php
/**
 * Cache-safe AJAX endpoints: view tracking, post likes (specs_zan),
 * AJAX feed pagination, AJAX comment submission, and admin comment delete.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Increment post/page 'views' postmeta safely via admin-ajax.php (bypasses Nginx FastCGI cache).
 */
function ak_ajax_track_view(): void {
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( $post_id <= 0 || 'publish' !== get_post_status( $post_id ) ) {
		wp_send_json_error( array( 'message' => '无效的文章编号' ), 400 );
	}
	$views = (int) get_post_meta( $post_id, 'views', true );
	$views++;
	update_post_meta( $post_id, 'views', $views );

	wp_send_json_success(
		array(
			'views'     => $views,
			'formatted' => ak_format_count( $views ),
		)
	);
}
add_action( 'wp_ajax_ak_track_view', 'ak_ajax_track_view' );
add_action( 'wp_ajax_nopriv_ak_track_view', 'ak_ajax_track_view' );

/**
 * Increment legacy 'specs_zan' postmeta and set visitor cookie.
 */
function ak_ajax_like_post(): void {
	$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
	$origin    = $_SERVER['HTTP_ORIGIN'] ?? ( $_SERVER['HTTP_REFERER'] ?? '' );
	if ( '' !== $origin ) {
		$req_host = wp_parse_url( (string) $origin, PHP_URL_HOST );
		if ( $req_host && $home_host && 0 !== strcasecmp( (string) $req_host, (string) $home_host ) ) {
			wp_send_json_error( array( 'message' => '请求来源异常' ), 403 );
		}
	}

	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( $post_id <= 0 || 'publish' !== get_post_status( $post_id ) ) {
		wp_send_json_error( array( 'message' => '无效的赞赏目标' ), 400 );
	}

	$count = (int) get_post_meta( $post_id, 'specs_zan', true );
	if ( ! isset( $_COOKIE[ 'specs_zan_' . $post_id ] ) ) {
		$count++;
		update_post_meta( $post_id, 'specs_zan', $count );
		setcookie(
			'specs_zan_' . $post_id,
			(string) $post_id,
			array(
				'expires'  => time() + YEAR_IN_SECONDS,
				'path'     => '/',
				'secure'   => is_ssl(),
				'httponly' => false,
				'samesite' => 'Lax',
			)
		);
	}

	wp_send_json_success(
		array(
			'count' => $count,
			'liked' => true,
		)
	);
}
add_action( 'wp_ajax_ak_like_post', 'ak_ajax_like_post' );
add_action( 'wp_ajax_nopriv_ak_like_post', 'ak_ajax_like_post' );

/**
 * Render next page of archive/index/search cards via AJAX.
 */
function ak_ajax_load_more(): void {
	$paged = isset( $_POST['paged'] ) ? max( 2, absint( $_POST['paged'] ) ) : 2;
	$args  = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'paged'          => $paged,
		'posts_per_page' => (int) get_option( 'posts_per_page', 10 ),
	);

	if ( ! empty( $_POST['cat'] ) ) {
		$args['cat'] = absint( $_POST['cat'] );
	}
	if ( ! empty( $_POST['tag'] ) ) {
		$args['tag'] = sanitize_text_field( wp_unslash( $_POST['tag'] ) );
	}
	if ( ! empty( $_POST['author'] ) ) {
		$args['author'] = absint( $_POST['author'] );
	}
	if ( ! empty( $_POST['s'] ) ) {
		$args['s'] = sanitize_text_field( wp_unslash( $_POST['s'] ) );
	}
	if ( ! empty( $_POST['year'] ) ) {
		$args['year'] = absint( $_POST['year'] );
	}
	if ( ! empty( $_POST['monthnum'] ) ) {
		$args['monthnum'] = absint( $_POST['monthnum'] );
	}

	$query = new \WP_Query( $args );
	$style = ( 'compact' === ak_opt( 'post_list_style', 'dossier' ) ) ? 'compact' : 'dossier';

	ob_start();
	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			get_template_part( 'template-parts/card', $style );
		}
	}
	wp_reset_postdata();
	$html = ob_get_clean();

	wp_send_json_success(
		array(
			'html'      => $html,
			'has_more'  => $paged < (int) $query->max_num_pages,
			'next_page' => $paged + 1,
		)
	);
}
add_action( 'wp_ajax_ak_load_more', 'ak_ajax_load_more' );
add_action( 'wp_ajax_nopriv_ak_load_more', 'ak_ajax_load_more' );

/**
 * Submit a comment asynchronously and return rendered HTML fragment.
 */
function ak_ajax_submit_comment(): void {
	if ( ak_opt_bool( 'norobot', true ) && ! is_user_logged_in() && empty( $_POST['no-robot'] ) ) {
		wp_send_json_error( array( 'message' => '请先勾选「打卡」验证后再发送通讯。' ), 400 );
	}

	$comment = wp_handle_comment_submission( wp_unslash( $_POST ) );
	if ( is_wp_error( $comment ) ) {
		wp_send_json_error( array( 'message' => wp_strip_all_tags( $comment->get_error_message() ) ), 400 );
	}

	$user = wp_get_current_user();
	do_action( 'set_comment_cookies', $comment, $user );
	$GLOBALS['ak_just_submitted_comment_id'] = (int) $comment->comment_ID;

	$depth = 1;
	$curr  = $comment;
	while ( (int) $curr->comment_parent > 0 ) {
		$depth++;
		$curr = get_comment( (int) $curr->comment_parent );
		if ( ! $curr instanceof \WP_Comment || $depth >= 5 ) {
			break;
		}
	}

	ob_start();
	ak_render_comment(
		$comment,
		array(
			'max_depth' => (int) get_option( 'thread_comments_depth', 5 ),
		),
		$depth
	);
	echo '</li>';
	$html = ob_get_clean();

	$count_num  = get_comments_number( (int) $comment->comment_post_ID );
	$count_text = $count_num > 0 ? sprintf( '%d 条通讯记录', $count_num ) : '暂无通讯';

	wp_send_json_success(
		array(
			'html'       => $html,
			'comment_id' => (int) $comment->comment_ID,
			'parent_id'  => (int) $comment->comment_parent,
			'count_text' => $count_text,
		)
	);
}
add_action( 'wp_ajax_ak_submit_comment', 'ak_ajax_submit_comment' );
add_action( 'wp_ajax_nopriv_ak_submit_comment', 'ak_ajax_submit_comment' );

/**
 * Admin quick-delete comment endpoint.
 */
function ak_ajax_delete_comment(): void {
	if ( ! current_user_can( 'moderate_comments' ) ) {
		wp_send_json_error( array( 'message' => '权限不足' ), 403 );
	}
	$comment_id = isset( $_POST['comment_id'] ) ? absint( $_POST['comment_id'] ) : 0;
	check_ajax_referer( 'ak_delete_comment_' . $comment_id, 'nonce' );

	if ( $comment_id <= 0 || ! get_comment( $comment_id ) ) {
		wp_send_json_error( array( 'message' => '评论不存在' ), 404 );
	}

	wp_trash_comment( $comment_id );
	wp_send_json_success( array( 'deleted' => true ) );
}
add_action( 'wp_ajax_ak_delete_comment', 'ak_ajax_delete_comment' );
