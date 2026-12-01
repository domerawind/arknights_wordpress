<?php
/**
 * Theme Customizer settings and option accessor helpers.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve a theme option stored in theme_mods with ak_ prefix.
 *
 * @param string $key     Setting key without ak_ prefix.
 * @param mixed  $default Fallback value.
 * @return mixed
 */
function ak_opt( string $key, $default = '' ) {
	$val = get_theme_mod( 'ak_' . $key, $default );
	if ( '' === $val && '' !== $default && is_string( $default ) ) {
		return $default;
	}
	return $val;
}

/**
 * Retrieve a boolean theme option safely.
 */
function ak_opt_bool( string $key, bool $default = false ): bool {
	$val = get_theme_mod( 'ak_' . $key, $default );
	if ( is_bool( $val ) ) {
		return $val;
	}
	if ( is_string( $val ) ) {
		return in_array( strtolower( $val ), array( '1', 'true', 'yes', 'on' ), true );
	}
	return (bool) $val;
}

/**
 * Sanitize checkbox callback for Customizer.
 *
 * @param mixed $checked Raw input.
 */
function ak_sanitize_checkbox( $checked ): bool {
	return (bool) $checked;
}

/**
 * Register Customizer panels, sections, and controls.
 */
function ak_customize_register( \WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_panel(
		'ak_terminal_panel',
		array(
			'title'       => 'Arknights Terminal 终端设置',
			'description' => '配置站点终端首屏、社交链路、列表模式、评论互动与页脚备案信息。',
			'priority'    => 25,
		)
	);

	// 1. Identity & Hero.
	$wp_customize->add_section(
		'ak_sec_hero',
		array(
			'title' => '终端身份与首屏 (Hero)',
			'panel' => 'ak_terminal_panel',
		)
	);

	$hero_settings = array(
		'hero_enable'   => array( true, 'ak_sanitize_checkbox', '显示首页终端身份区', 'checkbox' ),
		'hero_avatar'   => array( '', 'esc_url_raw', '终端头像 URL', 'image' ),
		'hero_callsign' => array( 'BG8LXU', 'sanitize_text_field', '战术标识 / 呼号标签', 'text' ),
		'hero_subtitle' => array( '', 'sanitize_text_field', '副标题（留空则使用站点副标题）', 'text' ),
		'hero_bio'      => array( '', 'sanitize_textarea_field', '终端个人简介', 'textarea' ),
		'hero_bg'       => array( '', 'esc_url_raw', '首屏背景图 URL（可选）', 'image' ),
		'notice_enable' => array( false, 'ak_sanitize_checkbox', '显示顶部广播公告条', 'checkbox' ),
		'notice_text'   => array( '', 'wp_kses_post', '公告内容', 'textarea' ),
	);

	foreach ( $hero_settings as $key => $cfg ) {
		list( $default, $sanitize, $label, $type ) = $cfg;
		$wp_customize->add_setting(
			'ak_' . $key,
			array(
				'default'           => $default,
				'sanitize_callback' => $sanitize,
			)
		);
		if ( 'image' === $type ) {
			$wp_customize->add_control(
				new \WP_Customize_Image_Control(
					$wp_customize,
					'ak_' . $key,
					array(
						'label'   => $label,
						'section' => 'ak_sec_hero',
					)
				)
			);
		} else {
			$wp_customize->add_control(
				'ak_' . $key,
				array(
					'label'   => $label,
					'section' => 'ak_sec_hero',
					'type'    => $type,
				)
			);
		}
	}

	// 2. Social Channels.
	$wp_customize->add_section(
		'ak_sec_social',
		array(
			'title' => '社交与外部链路',
			'panel' => 'ak_terminal_panel',
		)
	);

	$social_fields = array(
		'social_wechat'   => array( '微信二维码图片 URL', 'image' ),
		'social_github'   => array( 'GitHub 主页', 'url' ),
		'social_bilibili' => array( 'Bilibili 主页', 'url' ),
		'social_zhihu'    => array( '知乎主页', 'url' ),
		'social_weibo'    => array( '微博主页', 'url' ),
		'social_qzone'    => array( 'QQ 空间', 'url' ),
		'social_netease'  => array( '网易云音乐主页', 'url' ),
		'social_qrz'      => array( '业余无线电 / QRZ 链接', 'url' ),
		'social_email'    => array( '公开联系邮箱', 'email' ),
	);

	foreach ( $social_fields as $key => $cfg ) {
		list( $label, $type ) = $cfg;
		$sanitize = ( 'email' === $type ) ? 'sanitize_email' : 'esc_url_raw';
		$wp_customize->add_setting(
			'ak_' . $key,
			array(
				'default'           => '',
				'sanitize_callback' => $sanitize,
			)
		);
		if ( 'image' === $type ) {
			$wp_customize->add_control(
				new \WP_Customize_Image_Control(
					$wp_customize,
					'ak_' . $key,
					array(
						'label'   => $label,
						'section' => 'ak_sec_social',
					)
				)
			);
		} else {
			$wp_customize->add_control(
				'ak_' . $key,
				array(
					'label'   => $label,
					'section' => 'ak_sec_social',
					'type'    => $type,
				)
			);
		}
	}

	// 3. Feed & Article Reading.
	$wp_customize->add_section(
		'ak_sec_feed',
		array(
			'title' => '列表展示与文章阅读',
			'panel' => 'ak_terminal_panel',
		)
	);

	$wp_customize->add_setting(
		'ak_post_list_style',
		array(
			'default'           => 'dossier',
			'sanitize_callback' => static function ( $val ): string {
				return in_array( $val, array( 'dossier', 'compact' ), true ) ? $val : 'dossier';
			},
		)
	);
	$wp_customize->add_control(
		'ak_post_list_style',
		array(
			'label'   => '文章列表布局模式',
			'section' => 'ak_sec_feed',
			'type'    => 'select',
			'choices' => array(
				'dossier' => '战术图文卡片 (对应原 Imageflow)',
				'compact' => '紧凑日志清单 (对应原 Standard)',
			),
		)
	);

	$wp_customize->add_setting(
		'ak_pagenav_style',
		array(
			'default'           => 'ajax',
			'sanitize_callback' => static function ( $val ): string {
				return in_array( $val, array( 'ajax', 'numbered' ), true ) ? $val : 'ajax';
			},
		)
	);
	$wp_customize->add_control(
		'ak_pagenav_style',
		array(
			'label'   => '列表分页方式',
			'section' => 'ak_sec_feed',
			'type'    => 'select',
			'choices' => array(
				'ajax'     => 'AJAX 加载更多',
				'numbered' => '标准数字页码导航',
			),
		)
	);

	$feed_toggles = array(
		'post_like'          => array( true, '启用文章点赞 (specs_zan)' ),
		'post_nepre'         => array( true, '启用上一篇 / 下一篇卡片' ),
		'author_profile'     => array( true, '文章底部显示作者档案卡' ),
		'enable_toc'         => array( true, '自动生成文章侧边目录 (TOC)' ),
		'enable_lightbox'    => array( true, '启用原生摄影灯箱' ),
		'copy_notice_enable' => array( true, '复制内容时弹出版权提示' ),
	);
	foreach ( $feed_toggles as $key => $cfg ) {
		$wp_customize->add_setting(
			'ak_' . $key,
			array(
				'default'           => $cfg[0],
				'sanitize_callback' => 'ak_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			'ak_' . $key,
			array(
				'label'   => $cfg[1],
				'section' => 'ak_sec_feed',
				'type'    => 'checkbox',
			)
		);
	}

	$wp_customize->add_setting(
		'ak_copy_notice_text',
		array(
			'default'           => '内容已写入剪贴板，转载请注明出处与原链接。',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'ak_copy_notice_text',
		array(
			'label'   => '复制提示文本',
			'section' => 'ak_sec_feed',
			'type'    => 'text',
		)
	);

	foreach ( array( 'wechat_code' => '打赏微信收款码 URL', 'alipay_code' => '打赏支付宝收款码 URL' ) as $key => $label ) {
		$wp_customize->add_setting(
			'ak_' . $key,
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			new \WP_Customize_Image_Control(
				$wp_customize,
				'ak_' . $key,
				array(
					'label'   => $label,
					'section' => 'ak_sec_feed',
				)
			)
		);
	}

	// 4. Comments.
	$wp_customize->add_section(
		'ak_sec_comments',
		array(
			'title' => '评论系统设置',
			'panel' => 'ak_terminal_panel',
		)
	);

	$comment_toggles = array(
		'ajax_comments'        => array( true, '启用 AJAX 无刷新评论提交' ),
		'open_private_message' => array( true, '启用私密评论选项 (_private)' ),
		'norobot'              => array( true, '启用访客「打卡」防刷验证' ),
		'require_cjk_comment'  => array( true, '访客评论须包含中文字符' ),
		'open_useragent'       => array( true, '展示评论者系统/浏览器技术标识' ),
	);
	foreach ( $comment_toggles as $key => $cfg ) {
		$wp_customize->add_setting(
			'ak_' . $key,
			array(
				'default'           => $cfg[0],
				'sanitize_callback' => 'ak_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			'ak_' . $key,
			array(
				'label'   => $cfg[1],
				'section' => 'ak_sec_comments',
				'type'    => 'checkbox',
			)
		);
	}

	$wp_customize->add_setting(
		'ak_comments_text',
		array(
			'default'           => '输入通讯内容……支持换行与标准引用。',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'ak_comments_text',
		array(
			'label'   => '评论框默认占位提示',
			'section' => 'ak_sec_comments',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'ak_gravatar_mirror',
		array(
			'default'           => 'cravatar',
			'sanitize_callback' => static function ( $val ): string {
				return in_array( $val, array( 'cravatar', 'weavatar', 'v2ex', 'default' ), true ) ? $val : 'cravatar';
			},
		)
	);
	$wp_customize->add_control(
		'ak_gravatar_mirror',
		array(
			'label'   => 'Gravatar 头像加速源',
			'section' => 'ak_sec_comments',
			'type'    => 'select',
			'choices' => array(
				'cravatar' => 'Cravatar (cravatar.cn)',
				'weavatar' => 'WeAvatar (weavatar.com)',
				'v2ex'     => 'V2EX CDN (cdn.v2ex.com)',
				'default'  => 'WordPress 官方默认',
			),
		)
	);

	// 5. Footer & Compliance.
	$wp_customize->add_section(
		'ak_sec_footer',
		array(
			'title' => '页脚与备案遥测',
			'panel' => 'ak_terminal_panel',
		)
	);

	$footer_fields = array(
		'footer_copyright' => array( 'Copyright © 2021-{{YEAR}} 霜风 DomeraWind. All rights reserved.', 'wp_kses_post', '版权声明（支持 {{YEAR}} 占位符）', 'text' ),
		'icp_record'       => array( '', 'sanitize_text_field', 'ICP 备案号', 'text' ),
		'psb_record'       => array( '', 'sanitize_text_field', '公安联网备案号', 'text' ),
		'psb_record_code'  => array( '', 'sanitize_text_field', '公安备案数字编号（用于跳转链接）', 'text' ),
		'psb_icon'         => array( '/layouts/beian.png', 'esc_url_raw', '公安备案徽标 URL', 'text' ),
		'web_runtime'      => array( true, 'ak_sanitize_checkbox', '显示站点已运行天数', 'checkbox' ),
		'web_buildtime'    => array( '2021-02-10', 'sanitize_text_field', '建站日期 (YYYY-MM-DD)', 'text' ),
		'sitemap_url'      => array( '/wp-sitemap.xml', 'esc_url_raw', '站点地图链接', 'text' ),
		'custom_css'       => array( '', 'wp_strip_all_tags', '自定义附加 CSS', 'textarea' ),
	);
	foreach ( $footer_fields as $key => $cfg ) {
		list( $default, $sanitize, $label, $type ) = $cfg;
		$wp_customize->add_setting(
			'ak_' . $key,
			array(
				'default'           => $default,
				'sanitize_callback' => $sanitize,
			)
		);
		$wp_customize->add_control(
			'ak_' . $key,
			array(
				'label'   => $label,
				'section' => 'ak_sec_footer',
				'type'    => $type,
			)
		);
	}

	// 6. Routing & Legacy.
	$wp_customize->add_section(
		'ak_sec_routing',
		array(
			'title' => 'URL 路由与旧主题兼容',
			'panel' => 'ak_terminal_panel',
		)
	);

	$routing_toggles = array(
		'no_category_base'    => array( true, '移除分类 URL 中的 /category/ 前缀（保持与原站链接一致）' ),
		'author_nickname_url' => array( true, '使用作者昵称作为作者归档 URL' ),
		'enable_shuoshuo'     => array( true, '注册「说说 (shuoshuo)」自定义文章类型' ),
	);
	foreach ( $routing_toggles as $key => $cfg ) {
		$wp_customize->add_setting(
			'ak_' . $key,
			array(
				'default'           => $cfg[0],
				'sanitize_callback' => 'ak_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			'ak_' . $key,
			array(
				'label'   => $cfg[1],
				'section' => 'ak_sec_routing',
				'type'    => 'checkbox',
			)
		);
	}
}
add_action( 'customize_register', 'ak_customize_register' );
