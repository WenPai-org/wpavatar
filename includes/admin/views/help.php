<?php
/**
 * Help view for WPAvatar (Wenpai_Admin_UI::help_page + affiliated_plugins restricted to wp-china-yes).
 *
 * @package WPAvatar
 * @var array<string, mixed> $ctx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$display = $ctx['display'];
$is_wl   = ! empty( $display['whitelabel'] );
$snap    = \WPAvatar\SuiteIntegration::runtime_snapshot();

\Wenpai_Admin_Shell::page_head( __( '帮助', 'wpavatar' ) );
\WPAvatar\AdminViews::render_feedback_notices( $ctx );

echo '<div class="wenpai-stack">';

$quick_links = array();
if ( ! empty( $display['docs_url'] ) ) {
	$quick_links[] = array(
		'icon'     => 'external',
		'title'    => __( '使用文档', 'wpavatar' ),
		'desc'     => __( '查阅线路配置、简码参数与主题兼容说明', 'wpavatar' ),
		'href'     => $display['docs_url'],
		'target'   => '_blank',
		'official' => empty( $display['whitelabel'] ),
	);
}
if ( ! empty( $display['cravatar_url'] ) ) {
	$quick_links[] = array(
		'icon'     => 'user',
		'title'    => __( '初认头像官网', 'wpavatar' ),
		'desc'     => __( '绑定邮箱并管理个人跨站通用头像资料', 'wpavatar' ),
		'href'     => $display['cravatar_url'],
		'target'   => '_blank',
		'official' => true,
	);
}
if ( ! empty( $display['feedback_url'] ) ) {
	$quick_links[] = array(
		'icon'     => 'feedback',
		'title'    => __( '社区支持', 'wpavatar' ),
		'desc'     => $is_wl
			? __( '在支持渠道交流经验或提交问题反馈', 'wpavatar' )
			: __( '在文派开源社区交流经验或提交问题反馈', 'wpavatar' ),
		'href'     => $display['feedback_url'],
		'target'   => '_blank',
		'official' => ! $is_wl,
	);
}

$cache_diag_text = ! $snap['cache_enabled']
	? __( '已关闭（源站直连）', 'wpavatar' )
	: ( $snap['cache_writable']
		? sprintf(
			/* translators: 1: file count, 2: formatted size, 3: timeout seconds */
			__( '已开启 · %1$d 张（%2$s）· 回源超时 %3$d 秒 · 目录可读写', 'wpavatar' ),
			$snap['cache_files'],
			$snap['cache_size'],
			$snap['timeout_seconds']
		)
		: __( '已开启 · 目录不可写（已回退直连）', 'wpavatar' ) );

$fallback_diag_text = $snap['fallback_enabled']
	? sprintf(
		/* translators: %s: fallback avatar label */
		__( '已开启 · %s', 'wpavatar' ),
		$snap['fallback_label']
	)
	: __( '已关闭', 'wpavatar' );

$copy_lines = array(
	'Plugin: ' . \WPAvatar\SuiteIntegration::footer_plugin_name( $display ) . ' ' . WPAVATAR_VERSION,
	'Source: ' . ( $snap['cravatar_enabled'] ? $snap['active_host'] . ' (HTTPS / SHA-256)' : 'disabled' ),
	'Cache: ' . ( $snap['cache_enabled']
		? sprintf( 'enabled (%d files, %s, %s)', $snap['cache_files'], $snap['cache_size'], $snap['cache_writable'] ? 'writable' : 'not-writable' )
		: 'disabled' ),
	'Timeout: ' . $snap['timeout_seconds'] . 's',
	'Fallback: ' . ( $snap['fallback_enabled'] ? $snap['fallback_preset'] : 'disabled' ),
	'Multisite: ' . $snap['multisite_mode'],
	'WP/PHP: ' . $snap['wp_version'] . ' / ' . $snap['php_version'],
);

$route_faq_steps = array(
	array(
		'title' => __( '为何推荐保持默认 cravatar.com 主线路？', 'wpavatar' ),
		'body'  => __( '主线路已内置五级保障与境内外就近调度能力，单一域名即可兼顾各地访客加载速度；仅在机房网络需要固定出口区域时，再手动切换至大陆、香港或国际节点。', 'wpavatar' ),
	),
	array(
		'title' => __( 'SHA-256 邮箱摘要是否兼容现有主题与社区插件？', 'wpavatar' ),
		'body'  => __( '完全兼容。服务端同时识别 64 位 SHA-256 与 32 位摘要，自动适配原生评论、BuddyPress 与 Ultimate Member。', 'wpavatar' ),
	),
);
if ( ! $is_wl ) {
	$route_faq_steps[] = array(
		'title' => __( '同站启用文派叶子需要手动关闭吗？', 'wpavatar' ),
		'body'  => __( '无需手动关闭。文派头像启用后会自动接管文派叶子的基础头像加速能力，统一提供本地磁盘缓存、超时控制与内置兜底头像。', 'wpavatar' ),
	);
}

\Wenpai_Admin_UI::help_page(
	array(
		'slug'             => 'wpavatar',
		'whitelabel'       => $is_wl,
		'quick_links'      => $quick_links,
		'telemetry_opt_in' => class_exists( '\WPAvatar\Telemetry', false )
			? \WPAvatar\Telemetry::help_page_config( $display, ! empty( $ctx['is_network'] ) )
			: array(),
		'groups'      => array(
			array(
				'icon'  => 'cloud',
				'title' => __( '头像源线路与哈希摘要', 'wpavatar' ),
				'desc'  => $is_wl ? __( '线路调度与协议兼容说明', 'wpavatar' ) : __( '五级保障线路、协议兼容与生态协同', 'wpavatar' ),
				'open'  => true,
				'steps' => $route_faq_steps,
			),
			array(
				'icon'  => 'server',
				'title' => __( '本地磁盘缓存与目录权限', 'wpavatar' ),
				'desc'  => __( '预热时机、目录权限与定期清理', 'wpavatar' ),
				'steps' => array(
					array(
						'title' => __( '提示本地缓存目录不可写时应如何排查？', 'wpavatar' ),
						'body'  => __( '请确认 wp-content/uploads/cravatar 目录对站点运行进程开放读写权限，并确保自定义路径位于 wp-content 目录内部且未指向外部软链接。在修复前，插件会自动回退至源站直连以保证前台显示正常。', 'wpavatar' ),
					),
					array(
						'title' => __( '本地缓存文件是否会长期堆积占用磁盘？', 'wpavatar' ),
						'body'  => __( '不会。后台每日定时任务会自动清理超出更新周期的旧头像文件，您也可以随时在概览或设置页手动清空缓存。', 'wpavatar' ),
					),
				),
			),
			array(
				'icon'  => 'layout',
				'title' => __( '多站点锁定与导航菜单头像', 'wpavatar' ),
				'desc'  => __( '网络级权限粒度以及菜单标签调用方式', 'wpavatar' ),
				'steps' => array(
					array(
						'title' => __( '多站点下「仅锁头像源」与「强制统一全部配置」有何不同？', 'wpavatar' ),
						'body'  => __( '仅锁头像源时，子站管理员仍可独立调整缓存周期、内置兜底图与简码尺寸；开启强制统一后，子站后台将隐藏设置入口并完全跟随网络配置。', 'wpavatar' ),
					),
					array(
						'title' => __( '如何在站点顶部导航栏展示当前登录用户头像？', 'wpavatar' ),
						'body'  => __( '在「外观 / 菜单」导航标签填入 {wpavatar} 或 {wpavatar_username}，前台自动替换为 32px 圆形头像与用户名。', 'wpavatar' ),
					),
				),
			),
		),
		'diagnostics' => array(
			'title'     => __( '环境与运行摘要', 'wpavatar' ),
			'desc'      => $is_wl
				? __( '可在此复制脱敏配置摘要用于问题排查', 'wpavatar' )
				: __( '单装时可在此复制脱敏配置摘要；同站启用文派叶子时自动由文派叶子帮助页统一汇总', 'wpavatar' ),
			'meta'      => \WPAvatar\SuiteIntegration::footer_plugin_name( $display ) . ' ' . WPAVATAR_VERSION . ' · ' . $snap['active_host'],
			'icon'      => 'info',
			'items'     => array(
				array(
					'label' => __( '插件版本', 'wpavatar' ),
					'value' => WPAVATAR_VERSION,
				),
				array(
					'label' => __( '当前头像源', 'wpavatar' ),
					'value' => $snap['cravatar_enabled']
						? $snap['active_host'] . '（HTTPS · SHA-256）'
						: __( '未启用', 'wpavatar' ),
					'tone'  => $snap['cravatar_enabled'] ? 'ok' : 'mute',
				),
				array(
					'label' => __( '本地缓存', 'wpavatar' ),
					'value' => $cache_diag_text,
					'tone'  => $snap['cache_enabled'] ? ( $snap['cache_writable'] ? 'ok' : 'warn' ) : 'mute',
				),
				array(
					'label' => __( '失效兜底', 'wpavatar' ),
					'value' => $fallback_diag_text,
				),
				array(
					'label' => __( '运行环境', 'wpavatar' ),
					'value' => 'WordPress ' . $snap['wp_version'] . ' · PHP ' . $snap['php_version'],
				),
			),
			'copy_text' => implode( "\n", $copy_lines ),
		),
	)
);

\Wenpai_Admin_UI::affiliated_plugins(
	array(
		'current_slug'    => 'wpavatar',
		'title'           => __( '生态协同插件', 'wpavatar' ),
		'only'            => array( 'wp-china-yes' ),
		'show_all_drawer' => false,
		'show_partners'   => false,
		'whitelabel'      => ! empty( $display['whitelabel'] ),
		'attrs'           => array( 'id' => 'wpcy-synergy' ),
		'synergies'       => array(
			'wp-china-yes' => __( '自动接管基础头像加速并汇总诊断', 'wpavatar' ),
		),
	)
);

echo '</div>';
