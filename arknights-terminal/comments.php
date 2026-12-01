<?php
/**
 * Comments template: 5-level threaded communications, private comments, anti-bot check, and AJAX submit.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) || post_password_required() ) {
	return;
}

$comment_count = get_comments_number();
$count_label   = $comment_count > 0 ? sprintf( '%d 条通讯记录', $comment_count ) : '暂无通讯';
$commenter     = wp_get_current_commenter();
$req           = (bool) get_option( 'require_name_email' );
$placeholder   = (string) ak_opt( 'comments_text', '输入通讯内容……支持换行与标准引用。' );
?>

<section id="comments" class="ak-comments-section ak-plate" aria-label="评论区">
	<div id="ak-comments-main">
		<div class="ak-comments-head">
			<h2 class="ak-comments-title">通讯记录 // COMMENTS</h2>
			<span id="ak-comment-count-badge" class="ak-chip ak-chip--telemetry"><?php echo esc_html( $count_label ); ?></span>
		</div>

		<?php if ( have_comments() ) : ?>
			<ul id="ak-comment-list" class="ak-comment-list">
				<?php
				wp_list_comments(
					array(
						'style'      => 'ul',
						'short_ping' => true,
						'callback'   => 'ak_render_comment',
					)
				);
				?>
			</ul>

			<?php if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) : ?>
				<nav class="ak-nav-links" aria-label="评论分页" style="margin-bottom:20px;">
					<?php
					paginate_comments_links(
						array(
							'prev_text' => '上一页',
							'next_text' => '下一页',
						)
					);
					?>
				</nav>
			<?php endif; ?>
		<?php else : ?>
			<p id="ak-no-comments" style="color:var(--ak-ink-light-1);margin:0 0 20px;">当前尚无访客通讯记录，欢迎留言交流。</p>
		<?php endif; ?>

		<?php if ( comments_open() ) : ?>
			<div class="ak-comment-respond">
				<?php
				$robot_toggle = ( ak_opt_bool( 'norobot', true ) && ! is_user_logged_in() )
					? '<label class="ak-tactical-check"><input type="checkbox" name="no-robot" value="1" /><span>打卡（非自动提交确认）</span></label>'
					: '';
				$private_toggle = ak_opt_bool( 'open_private_message', true )
					? '<label class="ak-tactical-check"><input type="checkbox" name="is-private" value="1" /><span>私密通讯（仅双方可见）</span></label>'
					: '';
				$toggles_html = ( '' !== $robot_toggle || '' !== $private_toggle )
					? '<div class="ak-comment-toggles">' . $robot_toggle . $private_toggle . '</div>'
					: '<div></div>';

				$fields = array(
					'author'  => '<input id="author" name="author" class="ak-field-input" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" placeholder="昵称' . ( $req ? ' (必填)' : '' ) . '"' . ( $req ? ' required' : '' ) . ' />',
					'email'   => '<input id="email" name="email" class="ak-field-input" type="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" placeholder="邮箱' . ( $req ? ' (必填，不会公开)' : '' ) . '"' . ( $req ? ' required' : '' ) . ' />',
					'url'     => '<input id="url" name="url" class="ak-field-input" type="url" value="' . esc_attr( $commenter['comment_author_url'] ) . '" placeholder="个人站点 (选填)" />',
					'cookies' => '<label class="ak-tactical-check" style="margin:6px 0 12px;"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"' . ( empty( $commenter['comment_author_email'] ) ? '' : ' checked="checked"' ) . ' /><span>记住我的昵称与邮箱，方便下次快速发送通讯</span></label>',
				);

				comment_form(
					array(
						'id_form'              => 'commentform',
						'id_submit'            => 'submit',
						'title_reply'          => '发送通讯 // NEW TRANSMISSION',
						'title_reply_before'   => '<h3 id="reply-title" class="ak-respond-title">',
						'title_reply_after'    => '</h3>',
						'title_reply_to'       => '回复给 %s',
						'cancel_reply_link'    => '取消回复',
						'label_submit'         => '发送评论',
						'comment_notes_before' => '',
						'comment_notes_after'  => '',
						'fields'               => apply_filters( 'comment_form_default_fields', $fields ),
						'comment_field'        => '<textarea id="comment" name="comment" class="ak-field-textarea" rows="4" placeholder="' . esc_attr( $placeholder ) . '" required></textarea>',
						'submit_field'         => '<div class="ak-comment-form-footer">' . $toggles_html . '<div class="form-submit">%1$s %2$s</div></div>',
						'submit_button'        => '<input name="%1$s" type="submit" id="%2$s" class="ak-btn ak-btn--confirm" value="%4$s" />',
					)
				);
				?>
			</div>
			<script>
			(function(){
				var grid = document.querySelector('#commentform .ak-comment-fields-grid');
				if (grid) return;
				var a = document.getElementById('author');
				var e = document.getElementById('email');
				var u = document.getElementById('url');
				if (a && e && u && a.parentNode) {
					var wrap = document.createElement('div');
					wrap.className = 'ak-comment-fields-grid';
					a.parentNode.insertBefore(wrap, a);
					wrap.appendChild(a);
					wrap.appendChild(e);
					wrap.appendChild(u);
				}
			})();
			</script>
		<?php endif; ?>
	</div>
</section>
