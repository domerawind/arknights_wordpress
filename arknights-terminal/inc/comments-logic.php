<?php
/**
 * Comment system logic: private comments (_private), no-robot verification,
 * optional CJK filter, Gravatar mirror, pure PHP UA parsing, and walker renderer.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mark private comments using legacy '_private' commentmeta key.
 */
function ak_mark_private_comment( int $comment_id ): void {
	if ( ! ak_opt_bool( 'open_private_message', true ) ) {
		return;
	}
	if ( ! empty( $_POST['is-private'] ) ) {
		update_comment_meta( $comment_id, '_private', 'true' );
	}
}
add_action( 'comment_post', 'ak_mark_private_comment' );

/**
 * Check if current visitor/user may read a private comment.
 */
function ak_can_view_private_comment( \WP_Comment $comment ): bool {
	if ( (int) ( $GLOBALS['ak_just_submitted_comment_id'] ?? 0 ) === (int) $comment->comment_ID ) {
		return true;
	}
	if ( current_user_can( 'moderate_comments' ) || current_user_can( 'delete_users' ) ) {
		return true;
	}
	$current_user = wp_get_current_user();
	if ( $current_user instanceof \WP_User && $current_user->ID > 0 ) {
		if ( (int) $comment->user_id === (int) $current_user->ID ) {
			return true;
		}
		if ( '' !== $comment->comment_author_email && 0 === strcasecmp( $comment->comment_author_email, $current_user->user_email ) ) {
			return true;
		}
	}
	$commenter   = wp_get_current_commenter();
	$guest_email = ! empty( $commenter['comment_author_email'] ) ? (string) $commenter['comment_author_email'] : '';
	if ( '' !== $guest_email ) {
		if ( '' !== $comment->comment_author_email && 0 === strcasecmp( $comment->comment_author_email, $guest_email ) ) {
			return true;
		}
		if ( (int) $comment->comment_parent > 0 ) {
			$parent_email = (string) get_comment_author_email( (int) $comment->comment_parent );
			if ( '' !== $parent_email && 0 === strcasecmp( $parent_email, $guest_email ) ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * Mask private comment body for unauthorized visitors while preserving full text for author/parent/admin.
 */
function ak_filter_private_comment_text( string $comment_content, ?\WP_Comment $comment = null ): string {
	if ( ! $comment instanceof \WP_Comment ) {
		return $comment_content;
	}
	$is_private = get_comment_meta( $comment->comment_ID, '_private', true );
	if ( ! $is_private ) {
		return $comment_content;
	}
	if ( ak_can_view_private_comment( $comment ) ) {
		return '<p class="ak-private-badge-row"><span class="ak-chip ak-chip--private">加密通讯 // 仅双方与管理员可见</span></p>' . $comment_content;
	}
	return '<p class="ak-private-locked">[ 加密通讯 // 仅收发双方与管理员可见 ]</p>';
}
add_filter( 'get_comment_text', 'ak_filter_private_comment_text', 10, 2 );

/**
 * Validate non-AJAX standard comment submissions for anti-bot checkbox and CJK requirement.
 */
function ak_validate_standard_comment_robot(): void {
	if ( wp_doing_ajax() ) {
		return;
	}
	if ( ak_opt_bool( 'norobot', true ) && ! is_user_logged_in() && empty( $_POST['no-robot'] ) ) {
		wp_die( '请先勾选「打卡」验证后再发送通讯。', '校验未通过', array( 'response' => 400, 'back_link' => true ) );
	}
}
add_action( 'pre_comment_on_post', 'ak_validate_standard_comment_robot' );

function ak_validate_cjk_comment( array $commentdata ): array {
	if ( ak_opt_bool( 'require_cjk_comment', true ) && ! current_user_can( 'moderate_comments' ) ) {
		$body = isset( $commentdata['comment_content'] ) ? (string) $commentdata['comment_content'] : '';
		if ( ! preg_match( '/[\x{4e00}-\x{9fa5}]/u', $body ) ) {
			if ( wp_doing_ajax() ) {
				wp_send_json_error( array( 'message' => '通讯内容须至少包含一个汉字，请补充后重试。' ), 400 );
			}
			wp_die( '通讯内容须至少包含一个汉字，请补充后重试。', '校验未通过', array( 'response' => 400, 'back_link' => true ) );
		}
	}
	return $commentdata;
}
add_filter( 'preprocess_comment', 'ak_validate_cjk_comment' );

/**
 * Rewrite Gravatar host using selected domestic mirror.
 */
function ak_gravatar_mirror( string $url ): string {
	$mirror = (string) ak_opt( 'gravatar_mirror', 'cravatar' );
	$hosts  = array(
		'0.gravatar.com/avatar',
		'1.gravatar.com/avatar',
		'2.gravatar.com/avatar',
		's.gravatar.com/avatar',
		'secure.gravatar.com/avatar',
		'www.gravatar.com/avatar',
	);
	$map = array(
		'cravatar' => 'cravatar.cn/avatar',
		'weavatar' => 'weavatar.com/avatar',
		'v2ex'     => 'cdn.v2ex.com/gravatar',
	);
	if ( isset( $map[ $mirror ] ) ) {
		return str_replace( $hosts, $map[ $mirror ], $url );
	}
	return $url;
}
add_filter( 'get_avatar_url', 'ak_gravatar_mirror', 10 );

/**
 * Parse User-Agent into compact OS & Browser strings without external icon PNGs.
 *
 * @return array{os:string,browser:string}
 */
function ak_parse_useragent( string $ua ): array {
	$os      = 'UNKNOWN OS';
	$browser = 'BROWSER';

	if ( preg_match( '/Windows NT 10\.0/i', $ua ) ) {
		$os = 'WIN 10/11';
	} elseif ( preg_match( '/Windows NT 6\.3/i', $ua ) ) {
		$os = 'WIN 8.1';
	} elseif ( preg_match( '/Windows NT 6\.1/i', $ua ) ) {
		$os = 'WIN 7';
	} elseif ( preg_match( '/iPhone|iPad|iPod/i', $ua ) ) {
		$os = 'IOS';
	} elseif ( preg_match( '/Android\s*([0-9.]+)?/i', $ua, $m ) ) {
		$os = ! empty( $m[1] ) ? 'ANDROID ' . strtok( $m[1], '.' ) : 'ANDROID';
	} elseif ( preg_match( '/Mac OS X|Macintosh/i', $ua ) ) {
		$os = 'MACOS';
	} elseif ( preg_match( '/Ubuntu/i', $ua ) ) {
		$os = 'UBUNTU';
	} elseif ( preg_match( '/Linux/i', $ua ) ) {
		$os = 'LINUX';
	}

	if ( preg_match( '/Edg\/([0-9]+)/i', $ua, $m ) ) {
		$browser = 'EDGE ' . $m[1];
	} elseif ( preg_match( '/MicroMessenger/i', $ua ) ) {
		$browser = 'WECHAT';
	} elseif ( preg_match( '/QQBrowser/i', $ua ) ) {
		$browser = 'QQ BROWSER';
	} elseif ( preg_match( '/OPR\/([0-9]+)/i', $ua, $m ) ) {
		$browser = 'OPERA ' . $m[1];
	} elseif ( preg_match( '/Firefox\/([0-9]+)/i', $ua, $m ) ) {
		$browser = 'FIREFOX ' . $m[1];
	} elseif ( preg_match( '/Chrome\/([0-9]+)/i', $ua, $m ) ) {
		$browser = 'CHROME ' . $m[1];
	} elseif ( preg_match( '/Version\/([0-9.]+).*Safari/i', $ua, $m ) ) {
		$browser = 'SAFARI ' . strtok( $m[1], '.' );
	}

	return array(
		'os'      => $os,
		'browser' => $browser,
	);
}

/**
 * Custom comment renderer following Arknights tactical communication log format.
 */
function ak_render_comment( \WP_Comment $comment, array $args, int $depth ): void {
	$GLOBALS['comment'] = $comment;
	$post_id    = (int) $comment->comment_post_ID;
	$post       = get_post( $post_id );
	$is_author  = $post && (int) $comment->user_id > 0 && (int) $comment->user_id === (int) $post->post_author;
	$is_private = (bool) get_comment_meta( $comment->comment_ID, '_private', true );
	$author_url = get_comment_author_url( $comment );
	$ua_enabled = ak_opt_bool( 'open_useragent', true ) && '' !== trim( (string) $comment->comment_agent );
	$ua_info    = $ua_enabled ? ak_parse_useragent( (string) $comment->comment_agent ) : null;
	$gmt_ts     = strtotime( $comment->comment_date_gmt . ' UTC' );
	?>
	<li <?php comment_class( 'ak-comment-item' ); ?> id="comment-<?php echo (int) $comment->comment_ID; ?>">
		<article class="ak-comment-card">
			<div class="ak-comment-avatar">
				<?php echo get_avatar( $comment, 48, '', get_comment_author( $comment ) ); ?>
			</div>
			<div class="ak-comment-main">
				<header class="ak-comment-header">
					<div class="ak-comment-author-meta">
						<?php if ( '' !== $author_url ) : ?>
							<a class="ak-comment-author" href="<?php echo esc_url( $author_url ); ?>" target="_blank" rel="nofollow noopener noreferrer"><?php echo esc_html( get_comment_author( $comment ) ); ?></a>
						<?php else : ?>
							<span class="ak-comment-author"><?php echo esc_html( get_comment_author( $comment ) ); ?></span>
						<?php endif; ?>
						<?php if ( $is_author ) : ?>
							<span class="ak-chip ak-chip--author">博主 // AUTHOR</span>
						<?php endif; ?>
						<?php if ( $is_private ) : ?>
							<span class="ak-chip ak-chip--private"><?php echo ak_icon( 'lock', 'ak-icon-xs' ); ?>私密</span>
						<?php endif; ?>
						<?php if ( $ua_info ) : ?>
							<span class="ak-chip ak-chip--ua"><?php echo esc_html( $ua_info['os'] . ' · ' . $ua_info['browser'] ); ?></span>
						<?php endif; ?>
					</div>
					<div class="ak-comment-actions">
						<time class="ak-comment-time" datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>">
							<?php echo esc_html( ak_relative_time( $gmt_ts ? $gmt_ts : time() ) ); ?>
						</time>
						<?php
						comment_reply_link(
							array_merge(
								$args,
								array(
									'depth'      => $depth,
									'max_depth'  => $args['max_depth'],
									'reply_text' => '回复',
									'before'     => '<span class="ak-comment-reply-wrap">',
									'after'      => '</span>',
								)
							),
							$comment
						);
						?>
						<?php if ( current_user_can( 'moderate_comments' ) ) : ?>
							<button
								type="button"
								class="ak-comment-delete"
								data-comment-id="<?php echo (int) $comment->comment_ID; ?>"
								data-nonce="<?php echo esc_attr( wp_create_nonce( 'ak_delete_comment_' . $comment->comment_ID ) ); ?>"
							>
								<?php echo ak_icon( 'trash', 'ak-icon-xs' ); ?>删除
							</button>
						<?php endif; ?>
					</div>
				</header>
				<div class="ak-comment-body">
					<?php comment_text( $comment ); ?>
				</div>
				<?php if ( '0' === (string) $comment->comment_approved ) : ?>
					<p class="ak-comment-pending">该通讯已接收，正在等待管理员审核后公开。</p>
				<?php endif; ?>
			</div>
		</article>
	<?php
}
