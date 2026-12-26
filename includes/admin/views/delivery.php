<?php
/**
 * Delivery / Settings view for WPAvatar (Cravatar 5-tier routes + folded custom CDN + cache + fallback).
 *
 * ZERO third-party public mirror UI (third_party / weavatar / libravatar removed).
 *
 * @package WPAvatar
 * @var array<string, mixed> $ctx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$get_opt         = $ctx['get_opt'];
$is_locked       = $ctx['is_locked'];
$is_network      = ! empty( $ctx['is_network'] );
$stats           = isset( $ctx['cache_stats'] ) && is_array( $ctx['cache_stats'] ) ? $ctx['cache_stats'] : array();
$all_stats       = isset( $ctx['all_cache_stats'] ) && is_array( $ctx['all_cache_stats'] ) ? $ctx['all_cache_stats'] : array();
if ( $is_network && empty( $all_stats ) && class_exists( '\WPAvatar\Cache', false ) ) {
	$all_stats = \WPAvatar\Cache::get_all_cache_stats();
} elseif ( ! $is_network && empty( $stats ) && class_exists( '\WPAvatar\Cache', false ) ) {
	$stats = \WPAvatar\Cache::get_cache_stats();
}
$display         = isset( $ctx['display'] ) && is_array( $ctx['display'] ) ? $ctx['display'] : \WPAvatar\SuiteIntegration::display();
$wpcy_active     = class_exists( '\WPAvatar\Compatibility', false ) && \WPAvatar\Compatibility::is_wp_china_yes_active();

$enable_cravatar = (bool) $get_opt( 'wpavatar_enable_cravatar', 1 );
$cdn_type        = wpavatar_sanitize_cdn_type( $get_opt( 'wpavatar_cdn_type', 'cravatar_route' ) );
$cravatar_route  = wpavatar_sanitize_cravatar_route( $get_opt( 'wpavatar_cravatar_route', 'cravatar.com' ) );
$custom_cdn      = wpavatar_sanitize_custom_cdn( $get_opt( 'wpavatar_custom_cdn', '' ) );
$timeout         = wpavatar_sanitize_timeout( $get_opt( 'wpavatar_timeout', 5 ) );

$enable_cache = (bool) $get_opt( 'wpavatar_enable_cache', 1 );
$cache_expire = wpavatar_sanitize_cache_expire( $get_opt( 'wpavatar_cache_expire', 7 ) );
$cache_path        = wpavatar_sanitize_cache_path( $get_opt( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR ) );
$cache_rel_value   = (string) preg_replace( '#^wp-content/#', '', wpavatar_get_relative_cache_dir( $cache_path ) );
$cache_rel_default = (string) preg_replace( '#^wp-content/#', '', wpavatar_get_relative_cache_dir( WPAVATAR_CACHE_DIR ) );

$fallback_mode   = (bool) $get_opt( 'wpavatar_fallback_mode', 1 );
$fallback_avatar = wpavatar_sanitize_fallback_avatar( $get_opt( 'wpavatar_fallback_avatar', 'default' ) );
$seo_alt         = (string) $get_opt( 'wpavatar_seo_alt', '%s的头像' );

$delivery_keys = class_exists( '\WPAvatar\MultisiteStore', false )
	? \WPAvatar\MultisiteStore::DELIVERY_LOCK_KEYS
	: array( 'wpavatar_enable_cravatar', 'wpavatar_cdn_type', 'wpavatar_cravatar_route', 'wpavatar_custom_cdn', 'wpavatar_timeout', 'wpavatar_enable_cache', 'wpavatar_cache_expire', 'wpavatar_cache_path', 'wpavatar_fallback_mode', 'wpavatar_fallback_avatar', 'wpavatar_seo_alt' );
$route_locked  = $is_locked( 'wpavatar_enable_cravatar' ) || $is_locked( 'wpavatar_cravatar_route' );

\Wenpai_Admin_Shell::page_head(
	__( '设置', 'wpavatar' ),
	$is_network ? __( '配置全网默认头像源、本地磁盘缓存与失效兜底策略。', 'wpavatar' ) : '',
	\Wenpai_Admin_UI::button_html( array( 'label' => __( '保存设置', 'wpavatar' ), 'variant' => 'primary', 'type' => 'submit', 'form' => 'wpavatar-delivery-form' ) )
);

\WPAvatar\AdminViews::render_feedback_notices( $ctx );

if ( class_exists( '\WPAvatar\MultisiteUI', false ) ) {
	\WPAvatar\MultisiteUI::render_scope_banner( $is_network, $delivery_keys, 'delivery' );
}
if ( class_exists( '\WPAvatar\Demo\DemoFixtures', false ) ) {
	$demo_notice = \WPAvatar\Demo\DemoFixtures::active_notice();
	if ( null !== $demo_notice ) {
		\Wenpai_Admin_UI::notice( $demo_notice );
	}
}

echo '<form method="post" action="' . esc_attr( $ctx['form_action'] ) . '" id="wpavatar-delivery-form" class="wenpai-stack" data-wenpai-dirty-guard="1">';
if ( $is_network ) {
	wp_nonce_field( 'wpavatar_network_settings' );
	echo '<input type="hidden" name="tab" value="delivery">';
	echo '<input type="hidden" name="_wenpai_lock_scope" value="delivery">';
} else {
	settings_fields( 'wpavatar_delivery' );
}

// Card 1: Cravatar official 5-tier routes + folded optional custom CDN + timeout.
$route_card = array(
	'title' => __( '头像源与解析', 'wpavatar' ),
	'icon'  => 'cloud',
);
if ( $route_locked ) {
	$route_card['head_actions_html'] = \Wenpai_Admin_UI::pill_html(
		array(
			'text'  => __( '由网络统一管理', 'wpavatar' ),
			'state' => 'mute',
		)
	);
}
\Wenpai_Admin_UI::card_open( $route_card );

\WPAvatar\AdminViews::field_row(
	array(
		'id'                  => 'wpavatar_enable_cravatar',
		'type'                => 'toggle',
		'label'               => __( '替换默认头像源', 'wpavatar' ),
		'tip'                 => __( '接管全站评论、个人资料、BuddyPress 与 Ultimate Member 的默认头像请求，统一升级为 SHA-256 邮箱摘要。', 'wpavatar' ),
		'locked'              => $is_locked( 'wpavatar_enable_cravatar' ),
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => \WPAvatar\AdminViews::switch_html(
			array(
				'id'       => 'wpavatar_enable_cravatar',
				'name'     => 'wpavatar_enable_cravatar',
				'checked'  => $enable_cravatar,
				'disabled' => $is_locked( 'wpavatar_enable_cravatar' ),
			)
		),
	)
);

$route_labels   = \WPAvatar\SuiteIntegration::route_labels();
$lock_route     = $is_locked( 'wpavatar_cravatar_route' );
$route_sel_html = '<select id="wpavatar_cravatar_route"'
	. ( $lock_route ? '' : ' name="wpavatar_cravatar_route"' )
	. disabled( $lock_route, true, false ) . '>';
foreach ( $route_labels as $host => $meta ) {
	$route_sel_html .= '<option value="' . esc_attr( $host ) . '"' . selected( $cravatar_route, $host, false ) . '>' . esc_html( $meta['full'] ) . '</option>';
}
$route_sel_html .= '</select>';

\WPAvatar\AdminViews::field_row(
	array(
		'id'                  => 'wpavatar_cravatar_route',
		'type'                => 'select',
		'label'               => __( 'Cravatar 官方线路', 'wpavatar' ),
		'tip'                 => __( '默认 cravatar.com 具备五级兜底保障与境内外智能调度；仅在机房网络需要固定出口区域时再手动指定区域节点。', 'wpavatar' ),
		'locked'              => $lock_route,
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => $route_sel_html,
		'attrs'               => array(
			'data-wenpai-depends-on'    => 'wpavatar_cdn_type',
			'data-wenpai-depends-value' => 'cravatar_route',
		),
	)
);

$lock_timeout = $is_locked( 'wpavatar_timeout' );
$timeout_html = '<span class="field-addon"><input type="number" id="wpavatar_timeout"'
	. ( $lock_timeout ? '' : ' name="wpavatar_timeout"' )
	. ' value="' . esc_attr( (string) $timeout ) . '" min="1" max="30" step="1"'
	. disabled( $lock_timeout, true, false ) . '><span class="field-unit">' . esc_html__( '秒', 'wpavatar' ) . '</span></span>';

\WPAvatar\AdminViews::field_row(
	array(
		'id'                  => 'wpavatar_timeout',
		'type'                => 'number',
		'label'               => __( '缓存回源超时', 'wpavatar' ),
		'tip'                 => __( '本地缓存回源拉取头像时的服务端等待上限（1 至 30 秒），仅在开启本地磁盘缓存时生效。', 'wpavatar' ),
		'locked'              => $lock_timeout,
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => $timeout_html,
		'attrs'               => array(
			'data-wenpai-depends-on'    => 'wpavatar_enable_cache',
			'data-wenpai-depends-value' => '1',
			'data-wenpai-depends-mode'  => 'disable',
		),
	)
);

// Folded optional/secondary Custom CDN domain (auto-opened only when custom mode is active).
$lock_type   = $is_locked( 'wpavatar_cdn_type' );
$lock_custom = $is_locked( 'wpavatar_custom_cdn' );
$is_custom   = 'custom' === $cdn_type;

ob_start();
$seg_html = \Wenpai_Admin_UI::seg_radio_html(
	array(
		'name'     => $lock_type ? '' : 'wpavatar_cdn_type',
		'value'    => $cdn_type,
		'label'    => __( '域名分发方式', 'wpavatar' ),
		'disabled' => $lock_type,
		'items'    => array(
			'cravatar_route' => __( 'Cravatar 官方线路', 'wpavatar' ),
			'custom'         => __( '自定义反代域名', 'wpavatar' ),
		),
	)
);

\WPAvatar\AdminViews::field_row(
	array(
		'option_key'          => 'wpavatar_cdn_type',
		'type'                => 'radio',
		'label'               => __( '分发方式', 'wpavatar' ),
		'tip'                 => __( '绝大多数站点直接保持 Cravatar 官方线路即可；仅自有反代 CDN 用户需切换为自定义域名。', 'wpavatar' ),
		'locked'              => $lock_type,
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => $seg_html,
	)
);

$custom_input = '<input type="text" id="wpavatar_custom_cdn" class="regular-text"'
	. ( $lock_custom ? '' : ' name="wpavatar_custom_cdn"' )
	. ' value="' . esc_attr( $custom_cdn ) . '"'
	. ' placeholder="' . esc_attr__( '填写纯 HTTPS 加速域名', 'wpavatar' ) . '"'
	. disabled( $lock_custom, true, false ) . '>';

\WPAvatar\AdminViews::field_row(
	array(
		'id'                  => 'wpavatar_custom_cdn',
		'type'                => 'text',
		'label'               => __( '自定义源站域名', 'wpavatar' ),
		'tip'                 => __( '仅填写支持 HTTPS 的纯公网域名，无需协议头、端口号或路径，系统自动拦截本机与内网地址。', 'wpavatar' ),
		'locked'              => $lock_custom,
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => $custom_input,
		'attrs'               => array(
			'data-wenpai-depends-on'    => 'wpavatar_cdn_type',
			'data-wenpai-depends-value' => 'custom',
		),
	)
);
$custom_fold_body = (string) ob_get_clean();

\Wenpai_Admin_UI::fold_list(
	array(
		'items' => array(
			array(
				'icon'      => 'link',
				'title'     => __( '自定义加速域名', 'wpavatar' ),
				'desc'      => $is_custom && '' !== $custom_cdn
					? sprintf(
						/* translators: %s: custom CDN hostname */
						__( '当前使用 %s', 'wpavatar' ),
						$custom_cdn
					)
					: __( '使用自有反代域名分发头像时展开配置', 'wpavatar' ),
				'pill'      => array(
					'label' => $is_custom ? __( '已启用', 'wpavatar' ) : __( '默认关闭', 'wpavatar' ),
					'tone'  => $is_custom ? 'ok' : 'mute',
				),
				'open'      => $is_custom,
				'body_html' => $custom_fold_body,
			),
		),
	)
);

\Wenpai_Admin_UI::card_close();

// Card 2: Local Disk Cache.
\Wenpai_Admin_UI::card_open(
	array(
		'title' => __( '本地磁盘缓存', 'wpavatar' ),
		'icon'  => 'server',
	)
);

\WPAvatar\AdminViews::field_row(
	array(
		'id'                  => 'wpavatar_enable_cache',
		'type'                => 'toggle',
		'label'               => __( '本地磁盘缓存', 'wpavatar' ),
		'tip'                 => __( '开启后在访客提交评论或用户更新资料时自动拉取普通屏与高清屏双倍尺寸头像存入本地。', 'wpavatar' ),
		'locked'              => $is_locked( 'wpavatar_enable_cache' ),
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => \WPAvatar\AdminViews::switch_html(
			array(
				'id'       => 'wpavatar_enable_cache',
				'name'     => 'wpavatar_enable_cache',
				'checked'  => $enable_cache,
				'disabled' => $is_locked( 'wpavatar_enable_cache' ),
			)
		),
	)
);

$lock_expire = $is_locked( 'wpavatar_cache_expire' );
$expire_html = '<span class="field-addon"><input type="number" id="wpavatar_cache_expire"'
	. ( $lock_expire ? '' : ' name="wpavatar_cache_expire"' )
	. ' value="' . esc_attr( (string) $cache_expire ) . '" min="1" max="30" step="1"'
	. disabled( $lock_expire, true, false ) . '><span class="field-unit">' . esc_html__( '天', 'wpavatar' ) . '</span></span>';

\WPAvatar\AdminViews::field_row(
	array(
		'id'                  => 'wpavatar_cache_expire',
		'type'                => 'number',
		'label'               => __( '缓存更新周期', 'wpavatar' ),
		'tip'                 => __( '超过该天数的本地缓存图片会由每日后台定时任务自动清理，有效范围 1 至 30 天（默认 7 天）。', 'wpavatar' ),
		'locked'              => $lock_expire,
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => $expire_html,
		'attrs'               => array(
			'data-wenpai-depends-on'    => 'wpavatar_enable_cache',
			'data-wenpai-depends-value' => '1',
			'data-wenpai-depends-mode'  => 'disable',
		),
	)
);

$lock_path = $is_locked( 'wpavatar_cache_path' );
$path_html = '<input type="text" id="wpavatar_cache_path" class="regular-text"'
	. ( $lock_path ? '' : ' name="wpavatar_cache_path"' )
	. ' value="' . esc_attr( $cache_rel_value ) . '"'
	. ' placeholder="' . esc_attr( $cache_rel_default ) . '"'
	. disabled( $lock_path, true, false ) . '>';

\WPAvatar\AdminViews::field_row(
	array(
		'id'                  => 'wpavatar_cache_path',
		'type'                => 'text',
		'label'               => __( '缓存存储目录', 'wpavatar' ),
		'tip'                 => __( '填写相对于 wp-content 的子目录路径且不含外部符号链接；多站点环境会自动按站点编号建立独立子目录。', 'wpavatar' ),
		'locked'              => $lock_path,
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => $path_html,
		'attrs'        => array(
			'data-wenpai-depends-on'    => 'wpavatar_enable_cache',
			'data-wenpai-depends-value' => '1',
			'data-wenpai-depends-mode'  => 'disable',
		),
	)
);

if ( $is_network ) {
	$delivery_cache_count = (int) ( $all_stats['total_files'] ?? 0 );
	$cache_meta_text      = sprintf(
		/* translators: 1: site count, 2: total file count, 3: total formatted size, 4: writable status */
		__( '全网 %1$d 个子站目录 · 合计 %2$d 张（%3$s）· %4$s', 'wpavatar' ),
		(int) ( $all_stats['site_count'] ?? 0 ),
		$delivery_cache_count,
		(string) ( $all_stats['total_size_formatted'] ?? '0 B' ),
		! empty( $all_stats['writable'] ) ? __( '目录可读写', 'wpavatar' ) : __( '目录不可写', 'wpavatar' )
	);
} else {
	$delivery_cache_count = (int) ( $stats['file_count'] ?? 0 );
	$cache_meta_text      = sprintf(
		/* translators: 1: cached file count, 2: formatted size, 3: writable status */
		__( '当前已缓存 %1$d 张（%2$s）· %3$s', 'wpavatar' ),
		$delivery_cache_count,
		(string) ( $stats['size_formatted'] ?? '0 B' ),
		! empty( $stats['writable'] ) ? __( '目录可读写', 'wpavatar' ) : __( '目录不可写', 'wpavatar' )
	);
}
$check_act = $is_network ? 'wpavatar_check_all_cache' : 'wpavatar_check_cache';
$purge_act = $is_network ? 'wpavatar_purge_all_cache' : 'wpavatar_purge_cache';

\Wenpai_Admin_UI::card_foot(
	array(
		'start'     => true,
		'meta_html' => '<span class="meta" id="wpavatar-delivery-cache-meta">' . esc_html( $cache_meta_text ) . '</span>',
		'actions'   => array(
			array(
				'label'   => __( '检测目录', 'wpavatar' ),
				'variant' => 'secondary',
				'attrs'   => array(
					'id'                => 'wpavatar-delivery-check',
					'data-wpavatar-act' => $check_act,
				),
			),
			array(
				'label'    => $is_network ? __( '清空全网缓存', 'wpavatar' ) : __( '清空缓存', 'wpavatar' ),
				'variant'  => 'secondary',
				'disabled' => $delivery_cache_count <= 0,
				'attrs'    => array(
					'id'                            => 'wpavatar-delivery-purge-trigger',
					'data-wpavatar-confirm-trigger' => 'wpavatar-delivery-purge-confirm',
				),
			),
		),
	)
);

$wenpai_view_html = \WPAvatar\AdminViews::confirm_bar_html(
	array(
		'id'            => 'wpavatar-delivery-purge-confirm',
		'message'       => $is_network
			? __( '确定清空全部子站的本地头像缓存吗？清空后各子站访客加载时将按需异步重新缓存。', 'wpavatar' )
			: __( '确定清空本地已缓存的全部头像图片吗？清空后新访客加载时将按需异步重新缓存。', 'wpavatar' ),
		'confirm_label' => __( '确认清空', 'wpavatar' ),
		'action'        => $purge_act,
	)
);
echo $wenpai_view_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.

\Wenpai_Admin_UI::card_close();

// Card 3: Fallback & Image Attributes.
\Wenpai_Admin_UI::card_open(
	array(
		'title' => __( '失效兜底与图片属性', 'wpavatar' ),
		'icon'  => 'image',
	)
);

\WPAvatar\AdminViews::field_row(
	array(
		'id'                  => 'wpavatar_fallback_mode',
		'type'                => 'toggle',
		'label'               => __( '超时自动兜底', 'wpavatar' ),
		'tip'                 => __( '源站超时或图片加载异常时，浏览器自动切换为下方选定的本地内置头像，避免出现裂图。', 'wpavatar' ),
		'locked'              => $is_locked( 'wpavatar_fallback_mode' ),
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => \WPAvatar\AdminViews::switch_html(
			array(
				'id'       => 'wpavatar_fallback_mode',
				'name'     => 'wpavatar_fallback_mode',
				'checked'  => $fallback_mode,
				'disabled' => $is_locked( 'wpavatar_fallback_mode' ),
			)
		),
	)
);

\WPAvatar\AdminViews::field_row(
	array(
		'option_key'          => 'wpavatar_fallback_avatar',
		'type'                => 'choice',
		'align_top'           => true,
		'label'               => __( '内置兜底头像', 'wpavatar' ),
		'tip'                 => __( '全部图片均内置于插件本地目录，无需发起任何外部网络请求即可瞬时兜底显示。', 'wpavatar' ),
		'locked'              => $is_locked( 'wpavatar_fallback_avatar' ),
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => \WPAvatar\AdminViews::fallback_picker_html(
			'wpavatar_fallback_avatar',
			$fallback_avatar,
			$is_locked( 'wpavatar_fallback_avatar' )
		),
		'attrs'        => array(
			'data-wenpai-depends-on'    => 'wpavatar_fallback_mode',
			'data-wenpai-depends-value' => '1',
			'data-wenpai-depends-mode'  => 'disable',
		),
	)
);

$lock_seo    = $is_locked( 'wpavatar_seo_alt' );
$seo_input   = '<input type="text" id="wpavatar_seo_alt" class="regular-text"'
	. ( $lock_seo ? '' : ' name="wpavatar_seo_alt"' )
	. ' value="' . esc_attr( $seo_alt ) . '" placeholder="%s的头像"'
	. disabled( $lock_seo, true, false ) . '>';
$seo_example = str_replace( '%s', __( '文派支持', 'wpavatar' ), '' !== trim( $seo_alt ) ? $seo_alt : '%s的头像' );

\WPAvatar\AdminViews::field_row(
	array(
		'id'                  => 'wpavatar_seo_alt',
		'type'                => 'text',
		'label'               => __( '图片替代文本', 'wpavatar' ),
		/* translators: placeholder values formatted by sprintf. */
		'tip'                 => __( '使用 %s 自动替换为评论者昵称或用户显示名称，有助于无障碍阅读与图片语义识别。', 'wpavatar' ),
		'desc_html'           => '<span id="wpavatar-seo-preview">' . sprintf(
			/* translators: %s: rendered alt attribute value */
			esc_html__( '当前输出示例：alt="%s"', 'wpavatar' ),
			esc_html( $seo_example )
		) . '</span>',
		'locked'              => $lock_seo,
		'network_lock_toggle' => $is_network,
		'lock_disabled'       => ! empty( $ctx['network_enforce'] ),
		'control_html'        => $seo_input,
	)
);

\Wenpai_Admin_UI::card_close();

// Card 4: Honest read-only WPCY ecosystem status card (automatic takeover, no fake switch).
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

\Wenpai_Admin_UI::savebar(
	array(
		'message'      => __( '有未保存的头像源与缓存设置更改', 'wpavatar' ),
		'submit_label' => __( '保存设置', 'wpavatar' ),
	)
);

echo '</form>';
