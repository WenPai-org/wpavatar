<?php
/**
 * Overview view for WPAvatar (shared by single-site and Multisite Network Admin).
 *
 * @package WPAvatar
 * @var array<string, mixed> $ctx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$get_opt         = $ctx['get_opt'];
$tab_url         = $ctx['tab_url'];
$display         = $ctx['display'];
$cache_stats     = isset( $ctx['cache_stats'] ) && is_array( $ctx['cache_stats'] ) ? $ctx['cache_stats'] : array();
$all_cache_stats = isset( $ctx['all_cache_stats'] ) && is_array( $ctx['all_cache_stats'] ) ? $ctx['all_cache_stats'] : array();
$is_network      = ! empty( $ctx['is_network'] );
if ( $is_network && empty( $all_cache_stats ) && class_exists( '\WPAvatar\Cache', false ) ) {
	$all_cache_stats = \WPAvatar\Cache::get_all_cache_stats();
} elseif ( ! $is_network && empty( $cache_stats ) && class_exists( '\WPAvatar\Cache', false ) ) {
	$cache_stats = \WPAvatar\Cache::get_cache_stats();
}

$enable_cravatar = (bool) $get_opt( 'wpavatar_enable_cravatar', 1 );
$cdn_type        = wpavatar_sanitize_cdn_type( $get_opt( 'wpavatar_cdn_type', 'cravatar_route' ) );
$cravatar_route  = wpavatar_sanitize_cravatar_route( $get_opt( 'wpavatar_cravatar_route', 'cravatar.com' ) );
$custom_cdn      = wpavatar_sanitize_custom_cdn( $get_opt( 'wpavatar_custom_cdn', '' ) );
$active_host     = ( 'custom' === $cdn_type && '' !== $custom_cdn ) ? $custom_cdn : $cravatar_route;
$timeout         = wpavatar_sanitize_timeout( $get_opt( 'wpavatar_timeout', 5 ) );
$enable_cache    = (bool) $get_opt( 'wpavatar_enable_cache', 1 );
$cache_expire    = wpavatar_sanitize_cache_expire( $get_opt( 'wpavatar_cache_expire', 7 ) );
$fallback_on     = (bool) $get_opt( 'wpavatar_fallback_mode', 1 );
$fallback_key    = wpavatar_sanitize_fallback_avatar( $get_opt( 'wpavatar_fallback_avatar', 'default' ) );
$seo_alt         = (string) $get_opt( 'wpavatar_seo_alt', '%s的头像' );

$route_labels   = \WPAvatar\SuiteIntegration::route_labels();
$fallback_map   = \WPAvatar\SuiteIntegration::fallback_choices();
$fallback_label = $fallback_on
	? ( isset( $fallback_map[ $fallback_key ]['label'] ) ? $fallback_map[ $fallback_key ]['label'] : __( '默认头像', 'wpavatar' ) )
	: __( '已关闭', 'wpavatar' );
$fallback_url   = isset( $fallback_map[ $fallback_key ]['url'] )
	? $fallback_map[ $fallback_key ]['url']
	: WPAVATAR_PLUGIN_URL . 'assets/images/default-avatar.png';

if ( ! $enable_cravatar ) {
	$source_short = __( '已停用', 'wpavatar' );
	$source_tip   = __( '当前未开启头像替换，网站沿用默认头像服务。', 'wpavatar' );
} elseif ( 'custom' === $cdn_type && '' !== $custom_cdn ) {
	$source_short = __( '自定义域', 'wpavatar' );
	$source_tip   = sprintf(
		/* translators: %s: custom CDN hostname */
		__( '当前通过自定义源站域名（%s）分发头像，采用 HTTPS 与 SHA-256 邮箱摘要。', 'wpavatar' ),
		$custom_cdn
	);
} else {
	$source_short = isset( $route_labels[ $cravatar_route ]['short'] ) ? $route_labels[ $cravatar_route ]['short'] : __( '官方主站', 'wpavatar' );
	$source_tip   = sprintf(
		/* translators: %s: active Cravatar node hostname */
		__( '当前使用 Cravatar 五级保障官方线路（%s），采用 HTTPS 传输与 SHA-256 邮箱摘要。', 'wpavatar' ),
		$cravatar_route
	);
}

if ( $is_network ) {
	$net_size_parts = wpavatar_format_size_parts( (int) ( $all_cache_stats['total_size_bytes'] ?? 0 ) );
	$cache_writable = ! empty( $all_cache_stats['writable'] );
	$cache_count    = (int) ( $all_cache_stats['total_files'] ?? 0 );
	$cache_size_val = (string) ( $all_cache_stats['total_size_value'] ?? $net_size_parts['value'] );
	$cache_size_u   = (string) ( $all_cache_stats['total_size_unit'] ?? $net_size_parts['unit'] );
	$cache_rel_dir  = (string) ( $all_cache_stats['relative_dir'] ?? 'wp-content/uploads/cravatar' );
} else {
	$cache_writable = ! empty( $cache_stats['writable'] );
	$cache_count    = (int) ( $cache_stats['file_count'] ?? 0 );
	$cache_size_val = (string) ( $cache_stats['size_value'] ?? '0' );
	$cache_size_u   = (string) ( $cache_stats['size_unit'] ?? 'B' );
	$cache_rel_dir  = (string) ( $cache_stats['relative_dir'] ?? 'wp-content/uploads/cravatar' );
}
$cache_error = $enable_cache && ! $cache_writable;
$cache_empty = $enable_cache && $cache_writable && 0 === $cache_count;

$stage_mode = 'ok';
if ( ! $enable_cravatar ) {
	$stage_mode = 'disabled';
} elseif ( ! $enable_cache ) {
	$stage_mode = 'nocache';
} elseif ( $cache_error ) {
	$stage_mode = 'error';
} elseif ( $cache_empty ) {
	$stage_mode = 'empty';
}

$wpcy_active = class_exists( '\WPAvatar\Compatibility', false ) && \WPAvatar\Compatibility::is_wp_china_yes_active();

\Wenpai_Admin_Shell::page_head(
	__( '概览', 'wpavatar' ),
	__( '实时核验头像源解析、本地磁盘缓存与超时兜底效果。', 'wpavatar' ),
	\Wenpai_Admin_UI::button_html(
		array(
			'label'   => __( '修改设置', 'wpavatar' ),
			'href'    => $tab_url( 'delivery' ),
			'variant' => 'secondary',
		)
	)
);

if ( class_exists( '\WPAvatar\MultisiteUI', false ) ) {
	\WPAvatar\MultisiteUI::render_scope_banner( $is_network, array(), 'overview' );
}
if ( class_exists( '\WPAvatar\Demo\DemoFixtures', false ) ) {
	$demo_notice = \WPAvatar\Demo\DemoFixtures::active_notice();
	if ( null !== $demo_notice ) {
		\Wenpai_Admin_UI::notice( $demo_notice );
	}
}

if ( $cache_error ) {
	\Wenpai_Admin_UI::notice(
		array(
			'level' => 'warn',
			'text'  => sprintf(
				/* translators: %s: relative cache directory path */
				__( '本地缓存目录 %s 当前不可写，已自动回退至源站直连加载，前台访客头像显示不受影响。', 'wpavatar' ),
				$cache_rel_dir
			),
		)
	);
}

echo '<div class="wenpai-stack">';

// 1. 4-slot statbar.
$stat_cache_label = $is_network ? __( '全网本地缓存', 'wpavatar' ) : __( '本地缓存', 'wpavatar' );
if ( ! $enable_cache ) {
	$stat_cache = array(
		'label'       => $stat_cache_label,
		'empty'       => true,
		'empty_text'  => __( '已关闭', 'wpavatar' ),
		'value_attrs' => array( 'id' => 'wpavatar-stat-cache' ),
	);
} elseif ( $cache_error ) {
	$stat_cache = array(
		'label'       => $stat_cache_label,
		'value'       => __( '已回退直连', 'wpavatar' ),
		'value_attrs' => array( 'id' => 'wpavatar-stat-cache' ),
	);
} else {
	$stat_cache = array(
		'label'       => $stat_cache_label,
		'value'       => (string) $cache_count,
		'unit'        => __( '张', 'wpavatar' ),
		'value_attrs' => array( 'id' => 'wpavatar-stat-cache' ),
	);
}

$stat_timeout = $enable_cache
	? array(
		'label' => __( '缓存回源超时', 'wpavatar' ),
		'value' => (string) $timeout,
		'unit'  => __( '秒', 'wpavatar' ),
		'tip'   => __( '本地缓存回源拉取头像时的服务端等待上限，仅在开启本地磁盘缓存时生效。', 'wpavatar' ),
	)
	: array(
		'label'      => __( '缓存回源超时', 'wpavatar' ),
		'empty'      => true,
		'empty_text' => __( '未启用缓存', 'wpavatar' ),
		'tip'        => __( '本地缓存回源拉取头像时的服务端等待上限，仅在开启本地磁盘缓存时生效。', 'wpavatar' ),
	);

\Wenpai_Admin_UI::card_open( array( 'tight' => true ) );
\Wenpai_Admin_UI::statbar(
	array(
		'items' => array(
			array(
				'label' => __( '当前头像源', 'wpavatar' ),
				'value' => $source_short,
				'tip'   => $source_tip,
			),
			$stat_cache,
			$stat_timeout,
			array(
				'label' => __( '失效兜底', 'wpavatar' ),
				'value' => $fallback_label,
			),
		),
	)
);
\Wenpai_Admin_UI::card_close();

// 2. Equal-height 2-column split: Live Resolver Stage + Local Disk Cache 2x2 tiles.
echo '<div class="wenpai-split wenpai-split--equal">';

\Wenpai_Admin_UI::card_open(
	array(
		'title'   => __( '头像解析校验台', 'wpavatar' ),
		'icon'    => 'eye',
		'stretch' => true,
		'tip'     => __( '输入任意邮箱即可本地离线校验 SHA-256 摘要解析地址、4 种前台裁切形态以及失效兜底策略（仅使用内置示例图，不向外部源站发起请求）。', 'wpavatar' ),
	)
);

$sample_email = 'support@wpcy.com';
$sample_hash  = hash( 'sha256', $sample_email );
$sample_url   = $enable_cravatar ? 'https://' . $active_host . '/avatar/' . $sample_hash . '?s=96&d=mm&r=g' : '';
$sample_short = $enable_cravatar
	? $active_host . '/avatar/' . substr( $sample_hash, 0, 12 ) . '…' . substr( $sample_hash, -6 ) . '?s=96'
	: __( '未启用头像源替换（沿用 WordPress 默认头像服务）', 'wpavatar' );
$sample_alt   = '' !== trim( $seo_alt ) ? str_replace( '%s', __( '文派支持', 'wpavatar' ), $seo_alt ) : __( '文派支持', 'wpavatar' );
$stage_img    = WPAVATAR_PLUGIN_URL . 'assets/images/cravatar-logo.png';

echo '<div class="wpavatar-stage" data-wpavatar-stage-mode="' . esc_attr( $stage_mode ) . '" data-wpavatar-cravatar-enabled="' . ( $enable_cravatar ? '1' : '0' ) . '" data-wpavatar-cache-enabled="' . ( $enable_cache ? '1' : '0' ) . '" data-wpavatar-fallback-enabled="' . ( $fallback_on ? '1' : '0' ) . '" data-wpavatar-host="' . esc_attr( $active_host ) . '" data-wpavatar-fallback-url="' . esc_url( $fallback_url ) . '" data-wpavatar-fallback-label="' . esc_attr( $fallback_label ) . '" data-wpavatar-timeout="' . esc_attr( (string) $timeout ) . '" data-wpavatar-seo-alt="' . esc_attr( $seo_alt ) . '">';
echo '<div class="wpavatar-stage__controls">';
echo '<input type="email" id="wpavatar-test-email" class="wpavatar-stage__input" value="' . esc_attr( $sample_email ) . '" placeholder="' . esc_attr__( '输入邮箱核验头像解析', 'wpavatar' ) . '" aria-label="' . esc_attr__( '测试邮箱地址', 'wpavatar' ) . '" autocomplete="off">';
$wenpai_view_html = \Wenpai_Admin_UI::button_html(
	array(
		'label'   => __( '换个示例', 'wpavatar' ),
		'variant' => 'secondary',
		'attrs'   => array( 'id' => 'wpavatar-demo-email' ),
	)
);
echo $wenpai_view_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
$sim_disabled     = ! $enable_cravatar || ! $fallback_on;
$sim_attrs        = array(
	'id'           => 'wpavatar-sim-timeout',
	'aria-pressed' => 'false',
);
if ( ! $fallback_on ) {
	$sim_attrs['title'] = __( '未开启本地兜底 · 源站超时时将保持原生加载状态', 'wpavatar' );
} elseif ( ! $enable_cravatar ) {
	$sim_attrs['title'] = __( '头像源替换已停用', 'wpavatar' );
}
$wenpai_view_html = \Wenpai_Admin_UI::button_html(
	array(
		'label'    => __( '模拟超时', 'wpavatar' ),
		'variant'  => 'secondary',
		'class'    => 'wpavatar-stage__toggle',
		'disabled' => $sim_disabled,
		'attrs'    => $sim_attrs,
	)
);
echo $wenpai_view_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
$wenpai_view_html = \Wenpai_Admin_UI::button_html(
	array(
		'label'    => __( '复制地址', 'wpavatar' ),
		'variant'  => 'ghost',
		'disabled' => ! $enable_cravatar,
		'attrs'    => array( 'id' => 'wpavatar-copy-url' ),
	)
);
echo $wenpai_view_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
echo '</div>';

$shapes = array(
	array( 'cls' => 'is-square', 'cap' => __( '方形 96px', 'wpavatar' ) ),
	array( 'cls' => 'is-rounded', 'cap' => __( '圆角 96px', 'wpavatar' ) ),
	array( 'cls' => 'is-circle', 'cap' => __( '圆形 96px', 'wpavatar' ) ),
	array( 'cls' => 'is-menu', 'cap' => __( '菜单 32px', 'wpavatar' ) ),
);
echo '<div class="wpavatar-stage__showcase" aria-label="' . esc_attr__( '四种前台裁切形态预览', 'wpavatar' ) . '">';
foreach ( $shapes as $shape ) {
	echo '<div class="wpavatar-stage__cell">';
	echo '<span class="wpavatar-stage__slot"><span class="wpavatar-stage__frame ' . esc_attr( $shape['cls'] ) . '"><img src="' . esc_url( $stage_img ) . '" alt="" data-wpavatar-stage-img="1"></span></span>';
	echo '<span class="wpavatar-stage__cap">' . esc_html( $shape['cap'] ) . '</span>';
	echo '</div>';
}
echo '</div>';

if ( ! $enable_cravatar ) {
	$initial_policy = __( '头像源替换已停用 · 前台沿用站点默认头像服务', 'wpavatar' );
} elseif ( ! $enable_cache ) {
	$initial_policy = __( '本地缓存已关闭 · 源站直连解析', 'wpavatar' );
} elseif ( $cache_error ) {
	$initial_policy = __( '缓存目录不可写 · 已自动回退源站直连', 'wpavatar' );
} elseif ( $cache_empty ) {
	$initial_policy = __( '源站直连解析 · 未命中时后台异步队列预热缓存', 'wpavatar' );
} else {
	$initial_policy = __( '优先读取本地磁盘缓存（未命中时后台异步预热）', 'wpavatar' );
}

echo '<dl class="wpavatar-stage__facts">';
echo '<div class="wpavatar-stage__fact"><dt>' . esc_html__( '解析地址', 'wpavatar' ) . '</dt><dd><code class="wpavatar-stage__mono" id="wpavatar-fact-url" title="' . esc_attr( $sample_url ) . '">' . esc_html( $sample_short ) . '</code></dd></div>';
echo '<div class="wpavatar-stage__fact"><dt>' . esc_html__( '加载策略', 'wpavatar' ) . '</dt><dd id="wpavatar-fact-policy">' . esc_html( $initial_policy ) . '</dd></div>';
echo '<div class="wpavatar-stage__fact"><dt>' . esc_html__( '替代文本', 'wpavatar' ) . '</dt><dd><code class="wpavatar-stage__mono" id="wpavatar-fact-alt">alt="' . esc_html( $sample_alt ) . '"</code></dd></div>';
echo '</dl>';
echo '</div>';
\Wenpai_Admin_UI::card_close();

// Right column: Local Disk Cache 2x2 tiles + inline-confirmed actions.
\Wenpai_Admin_UI::card_open(
	array(
		'title'   => $is_network ? __( '全网本地磁盘缓存', 'wpavatar' ) : __( '本地磁盘缓存', 'wpavatar' ),
		'icon'    => 'server',
		'stretch' => true,
		'tip'     => $is_network
			? __( '汇总全网所有子站的本地头像缓存数量与占用空间，支持巡检目录或批量清空全部子站缓存。', 'wpavatar' )
			: __( '访客发表评论或用户更新资料时自动预热普通屏与高清屏双倍尺寸图片，未命中时由后台异步队列回填，不阻塞前台渲染。', 'wpavatar' ),
	)
);

if ( ! $enable_cache ) {
	$dir_tile = array(
		'label'       => __( '目录状态', 'wpavatar' ),
		'empty'       => true,
		'empty_text'  => __( '已关闭', 'wpavatar' ),
		'tone'        => 'mute',
		'value_attrs' => array( 'id' => 'wpavatar-tile-state' ),
	);
} else {
	$dir_tile = array(
		'label'       => __( '目录状态', 'wpavatar' ),
		'value'       => $cache_writable ? __( '可读写', 'wpavatar' ) : __( '不可写', 'wpavatar' ),
		'tone'        => $cache_writable ? '' : 'bad',
		'sub'         => $cache_writable
			? ( is_multisite() ? __( '按站点编号独立目录', 'wpavatar' ) : __( '单站点独立目录', 'wpavatar' ) )
			: __( '请检查目录读写权限', 'wpavatar' ),
		'value_attrs' => array( 'id' => 'wpavatar-tile-state' ),
	);
}

$tiles = array(
	array(
		'label'       => __( '缓存文件', 'wpavatar' ),
		'value'       => (string) $cache_count,
		'unit'        => __( '张', 'wpavatar' ),
		'sub'         => $cache_error
			? __( '已回退源站直连', 'wpavatar' )
			: ( $cache_count > 0 ? __( '含高清屏双倍尺寸', 'wpavatar' ) : __( '首次互动自动预热', 'wpavatar' ) ),
		'value_attrs' => array( 'id' => 'wpavatar-tile-count' ),
	),
	array(
		'label'       => __( '占用空间', 'wpavatar' ),
		'value'       => $cache_size_val,
		'unit'        => $cache_size_u,
		'sub'         => preg_replace( '#^wp-content/#', '', $cache_rel_dir ),
		'value_attrs' => array( 'id' => 'wpavatar-tile-size' ),
	),
	array(
		'label' => __( '更新周期', 'wpavatar' ),
		'value' => (string) $cache_expire,
		'unit'  => __( '天', 'wpavatar' ),
		'sub'   => __( '到期后台自动清理', 'wpavatar' ),
	),
	$dir_tile,
);

\Wenpai_Admin_UI::metric_tiles( array( 'items' => $tiles ) );

$check_act = $is_network ? 'wpavatar_check_all_cache' : 'wpavatar_check_cache';
$purge_act = $is_network ? 'wpavatar_purge_all_cache' : 'wpavatar_purge_cache';

\Wenpai_Admin_UI::card_foot(
	array(
		'actions' => array(
			array(
				'label'   => __( '刷新统计', 'wpavatar' ),
				'variant' => 'secondary',
				'attrs'   => array(
					'id'                => 'wpavatar-cache-refresh',
					'data-wpavatar-act' => $check_act,
				),
			),
			array(
				'label'    => $is_network ? __( '清空全网缓存', 'wpavatar' ) : __( '清空缓存', 'wpavatar' ),
				'variant'  => 'secondary',
				'disabled' => $cache_count <= 0,
				'attrs'    => array(
					'id'                            => 'wpavatar-cache-purge-trigger',
					'data-wpavatar-confirm-trigger' => 'wpavatar-overview-purge-confirm',
				),
			),
		),
	)
);

$wenpai_view_html = \WPAvatar\AdminViews::confirm_bar_html(
	array(
		'id'            => 'wpavatar-overview-purge-confirm',
		'message'       => $is_network
			? __( '确定清空全部子站的本地头像缓存吗？清空后各子站访客访问时将由后台异步队列重新预热。', 'wpavatar' )
			: __( '确定清空本地已缓存的全部头像图片吗？清空后访客下次访问时将由后台异步队列重新预热。', 'wpavatar' ),
		'confirm_label' => __( '确认清空', 'wpavatar' ),
		'action'        => $purge_act,
	)
);
echo $wenpai_view_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.

\Wenpai_Admin_UI::card_close();

echo '</div>';

// 3. Canonical bottom S2 ecosystem linkage card (D-58) for WP-China-Yes takeover & diagnostics synergy.
\Wenpai_Admin_UI::ecosystem_card(
	array(
		array(
			'requires_plugin'     => 'wp-china-yes',
			'active'              => $wpcy_active,
			'whitelabel'          => ! empty( $display['whitelabel'] ),
			'caller_slug'         => 'wpavatar',
			'feature_title'       => __( '文派叶子', 'wpavatar' ),
			'feature_desc'        => __( '启用文派叶子，自动接管头像与汇总诊断。', 'wpavatar' ),
			'active_desc'         => __( '已自动接管基础头像加速与状态诊断。', 'wpavatar' ),
			'active_status_label' => __( '已联动', 'wpavatar' ),
			'manage_url'          => \WPAvatar\SuiteIntegration::wpcy_settings_url(),
			'manage_label'        => __( '打开设置', 'wpavatar' ),
		),
	),
	array(
		'title'       => __( '生态联动', 'wpavatar' ),
		'whitelabel'  => ! empty( $display['whitelabel'] ),
		'caller_slug' => 'wpavatar',
	)
);

echo '</div>';
