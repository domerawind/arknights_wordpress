<?php
/**
 * One-click H-Siren (optionsframework_h_siren_master) settings importer.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parse H-Siren legacy options into clean Arknights Terminal theme_mods.
 * Can be called from WP Admin or WP-CLI.
 *
 * @return array{ok:bool,imported:int,details:string[]}
 */
function ak_run_hsiren_migration(): array {
	$hs = get_option( 'optionsframework_h_siren_master', array() );
	if ( ! is_array( $hs ) || empty( $hs ) ) {
		return array(
			'ok'       => false,
			'imported' => 0,
			'details'  => array( '未在数据库中检测到 optionsframework_h_siren_master 配置项。' ),
		);
	}

	$details = array();
	$set = static function ( string $key, $val, string $label ) use ( &$details ): void {
		set_theme_mod( 'ak_' . $key, $val );
		$details[] = $label;
	};

	if ( ! empty( $hs['focus_logo'] ) ) {
		$set( 'hero_avatar', esc_url_raw( (string) $hs['focus_logo'] ), '首页终端头像' );
	}
	$bio = ! empty( $hs['admin_des'] ) ? (string) $hs['admin_des'] : (string) ( $hs['akina_meta_description'] ?? '' );
	if ( '' !== trim( $bio ) ) {
		$set( 'hero_bio', sanitize_textarea_field( $bio ), '终端简介文本' );
	}

	$social_map = array(
		'wechat'  => 'social_wechat',
		'github'  => 'social_github',
		'bili'    => 'social_bilibili',
		'zhihu'   => 'social_zhihu',
		'sina'    => 'social_weibo',
		'qzone'   => 'social_qzone',
		'netease' => 'social_netease',
	);
	foreach ( $social_map as $old => $new ) {
		if ( ! empty( $hs[ $old ] ) ) {
			$set( $new, esc_url_raw( (string) $hs[ $old ] ), '社交链接: ' . $old );
		}
	}

	if ( ! empty( $hs['wechat_code'] ) ) {
		$set( 'wechat_code', esc_url_raw( (string) $hs['wechat_code'] ), '微信打赏码' );
	}
	if ( ! empty( $hs['alipay_code'] ) ) {
		$set( 'alipay_code', esc_url_raw( (string) $hs['alipay_code'] ), '支付宝打赏码' );
	}

	if ( ! empty( $hs['post_list_style'] ) ) {
		$mode = ( 'standard' === $hs['post_list_style'] ) ? 'compact' : 'dossier';
		$set( 'post_list_style', $mode, '文章列表模式 (' . $mode . ')' );
	}
	if ( ! empty( $hs['pagenav_style'] ) ) {
		$nav = ( 'ajax' === $hs['pagenav_style'] ) ? 'ajax' : 'numbered';
		$set( 'pagenav_style', $nav, '分页模式 (' . $nav . ')' );
	}

	$set( 'post_like', ( ( $hs['post_like'] ?? 'yes' ) === 'yes' ), '文章点赞开关' );
	$set( 'post_nepre', ( ( $hs['post_nepre'] ?? 'yes' ) === 'yes' ), '上下篇导航开关' );
	$set( 'author_profile', ( ( $hs['author_profile'] ?? 'yes' ) === 'yes' ), '作者档案卡开关' );
	$set( 'copy_notice_enable', ! empty( $hs['ctrl_c'] ), '复制提示开关' );
	if ( ! empty( $hs['ctrl_cs'] ) ) {
		$set( 'copy_notice_text', sanitize_text_field( (string) $hs['ctrl_cs'] ), '复制提示文案' );
	}

	$set( 'open_private_message', ! empty( $hs['open_private_message'] ), '私密评论开关' );
	$set( 'norobot', ! empty( $hs['norobot'] ), '评论打卡校验开关' );
	$set( 'open_useragent', ! empty( $hs['open_useragent'] ), '评论技术标识开关' );
	if ( ! empty( $hs['comments_text'] ) ) {
		$set( 'comments_text', sanitize_text_field( (string) $hs['comments_text'] ), '评论占位提示' );
	}

	$set( 'notice_enable', ! empty( $hs['head_notice'] ), '顶部公告开关' );
	if ( ! empty( $hs['notice_title'] ) ) {
		$set( 'notice_text', wp_kses_post( (string) $hs['notice_title'] ), '顶部公告文本' );
	}
	$set( 'enable_shuoshuo', ( ( $hs['shuoshuo'] ?? 'yes' ) === 'yes' ), '说说 CPT 开关' );

	// Sanitize H-Siren's footer_info (strip malformed HTML/extra </p> and extract PSB filing cleanly).
	if ( ! empty( $hs['footer_info'] ) ) {
		$raw_footer = (string) $hs['footer_info'];
		if ( preg_match( '/Copyright\s*©[^<\r\n]+/u', $raw_footer, $cm ) ) {
			$set( 'footer_copyright', trim( $cm[0] ), '页脚版权声明' );
		}
		if ( preg_match( '/recordcode=(\d+)/', $raw_footer, $pm ) ) {
			$set( 'psb_record_code', $pm[1], '公安备案编号' );
		}
		if ( preg_match( '/[\x{4e00}-\x{9fa5}]{1,3}公网安备\s*\d+\s*号/u', $raw_footer, $pl ) ) {
			$set( 'psb_record', trim( $pl[0] ), '公安备案名称' );
		}
		if ( preg_match( '/src=["\']([^"\']*beian[^"\']*)["\']/i', $raw_footer, $pi ) ) {
			$set( 'psb_icon', esc_url_raw( $pi[1] ), '公安备案图标路径' );
		}
	}

	if ( ! empty( $hs['record'] ) ) {
		$set( 'icp_record', sanitize_text_field( (string) $hs['record'] ), 'ICP 备案号' );
	}
	$set( 'web_runtime', ! empty( $hs['web_runtime'] ), '站点运行天数显示' );
	if ( ! empty( $hs['web_buildtime'] ) ) {
		$set( 'web_buildtime', sanitize_text_field( (string) $hs['web_buildtime'] ), '建站日期' );
	}

	return array(
		'ok'       => true,
		'imported' => count( $details ),
		'details'  => $details,
	);
}

/**
 * Register Appearance -> H-Siren Migration page.
 */
function ak_register_migration_page(): void {
	add_theme_page(
		'从 H-Siren 导入设置',
		'H-Siren 配置迁移',
		'manage_options',
		'ak-migrate-hsiren',
		'ak_render_migration_page'
	);
}
add_action( 'admin_menu', 'ak_register_migration_page' );

/**
 * Render admin migration tool page.
 */
function ak_render_migration_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$result = null;
	if ( isset( $_POST['ak_do_migrate'] ) ) {
		check_admin_referer( 'ak_migrate_hsiren_action', 'ak_migrate_nonce' );
		$result = ak_run_hsiren_migration();
	}

	$hs = get_option( 'optionsframework_h_siren_master', array() );
	?>
	<div class="wrap">
		<h1>Arknights Terminal // H-Siren 主题配置一键迁移</h1>
		<p>自动读取原站点 <code>optionsframework_h_siren_master</code> 数据（头像、个人简介、社交链接、打赏收款码、评论规则、备案号与建站日期），清洗旧版 HTML 后导入当前主题，<strong>不会删除原主题配置</strong>。</p>

		<?php if ( is_array( $result ) ) : ?>
			<div class="notice <?php echo $result['ok'] ? 'notice-success' : 'notice-warning'; ?> is-dismissible">
				<p><strong><?php echo $result['ok'] ? esc_html( "迁移完成：共导入 {$result['imported']} 项配置。" ) : '未执行迁移'; ?></strong></p>
				<ul style="list-style:disc;padding-left:20px;">
					<?php foreach ( $result['details'] as $line ) : ?>
						<li><?php echo esc_html( $line ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php if ( is_array( $hs ) && ! empty( $hs ) ) : ?>
			<table class="widefat striped" style="max-width:780px;margin:16px 0;">
				<thead>
					<tr>
						<th>原 H-Siren 键名</th>
						<th>当前值预览</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$preview_keys = array( 'focus_logo', 'post_list_style', 'pagenav_style', 'record', 'web_buildtime', 'github', 'bili', 'zhihu', 'wechat_code', 'alipay_code' );
					foreach ( $preview_keys as $k ) :
						if ( empty( $hs[ $k ] ) ) {
							continue;
						}
						?>
						<tr>
							<td><code><?php echo esc_html( $k ); ?></code></td>
							<td><?php echo esc_html( mb_strimwidth( (string) $hs[ $k ], 0, 100, '…' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<form method="post">
				<?php wp_nonce_field( 'ak_migrate_hsiren_action', 'ak_migrate_nonce' ); ?>
				<p>
					<button type="submit" name="ak_do_migrate" value="1" class="button button-primary button-hero">立即导入 H-Siren 配置</button>
					<a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>" class="button button-secondary button-hero">打开外观自定义</a>
				</p>
			</form>
		<?php else : ?>
			<div class="notice notice-info"><p>未检测到原主题 H-Siren 配置数据，请直接使用「外观 -> 自定义」配置终端参数。</p></div>
		<?php endif; ?>
	</div>
	<?php
}
