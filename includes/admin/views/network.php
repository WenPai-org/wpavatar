<?php
/**
 * Multisite Network Admin view for WPAvatar.
 *
 * Includes policy switches, filterable lock checklist (excluding retired third-party mirror),
 * network-wide site cache table, and folded site import / bulk sync tools with inline confirm.
 *
 * @package WPAvatar
 * @var array<string, mixed> $ctx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$network_enabled = (bool) get_site_option( 'wpavatar_network_enabled', 1 );
$network_enforce = (bool) get_site_option( 'wpavatar_network_enforce', 0 );
$controlled_raw  = get_site_option(
	'wpavatar_network_controlled_options',
	array(
		'wpavatar_enable_cravatar',
		'wpavatar_cdn_type',
		'wpavatar_cravatar_route',
		'wpavatar_custom_cdn',
	)
);
if ( ! is_array( $controlled_raw ) ) {
	$controlled_raw = array_filter( array_map( 'trim', explode( ',', (string) $controlled_raw ) ) );
}

$lock_choices = \WPAvatar\AdminViews::lock_catalog();
$all_cache    = ! empty( $ctx['all_cache_stats'] ) ? $ctx['all_cache_stats'] : \WPAvatar\Cache::get_all_cache_stats();
$display      = isset( $ctx['display'] ) && is_array( $ctx['display'] ) ? $ctx['display'] : \WPAvatar\SuiteIntegration::display();
$brand_name   = ! empty( $display['whitelabel'] ) ? (string) $display['name'] : __( '文派头像', 'wpavatar' );

\Wenpai_Admin_Shell::page_head(
	__( '网络', 'wpavatar' ),
	__( '统一管理多站点头像策略、锁定项与子站缓存。', 'wpavatar' ),
	\Wenpai_Admin_UI::button_html(
		array(
			'label'   => __( '保存设置', 'wpavatar' ),
			'variant' => 'primary',
			'type'    => 'submit',
			'form'    => 'wpavatar-network-form',
		)
	)
);

\WPAvatar\AdminViews::render_feedback_notices( $ctx );

if ( class_exists( '\WPAvatar\MultisiteUI', false ) ) {
	\WPAvatar\MultisiteUI::render_scope_banner( true, array(), 'network' );
}

echo '<div class="wenpai-stack">';

// Card 1: Multisite Policy & Lock Checklist.
echo '<form method="post" action="edit.php?action=wpavatar_network_settings" id="wpavatar-network-form" class="wenpai-stack" data-wenpai-dirty-guard="1">';
wp_nonce_field( 'wpavatar_network_settings' );
echo '<input type="hidden" name="tab" value="network">';

\Wenpai_Admin_UI::card_open(
	array(
		'title' => __( '多站点策略与权限锁定', 'wpavatar' ),
		'icon'  => 'shield-check',
	)
);

\WPAvatar\AdminViews::field_row(
	array(
		'id'           => 'wpavatar_network_enabled',
		'type'         => 'toggle',
		'label'        => __( '全网接管与目录隔离', 'wpavatar' ),
		'tip'          => __( '开启后为所有子站提供网络级默认配置，并在新建子站时自动创建按站点编号隔离的独立缓存子目录。', 'wpavatar' ),
		'control_html' => \WPAvatar\AdminViews::switch_html(
			array(
				'id'      => 'wpavatar_network_enabled',
				'name'    => 'wpavatar_network_enabled',
				'checked' => $network_enabled,
			)
		),
	)
);

\WPAvatar\AdminViews::field_row(
	array(
		'id'           => 'wpavatar_network_enforce',
		'type'         => 'toggle',
		'label'        => __( '强制统一全部配置', 'wpavatar' ),
		'tip'          => sprintf(
			/* translators: %s: plugin display name */
			__( '开启后对子站管理员隐藏各子站后台的%s设置菜单（超级管理员仍可访问），全部配置项统一跟随网络默认值。', 'wpavatar' ),
			$brand_name
		),
		'control_html' => \WPAvatar\AdminViews::switch_html(
			array(
				'id'      => 'wpavatar_network_enforce',
				'name'    => 'wpavatar_network_enforce',
				'checked' => $network_enforce,
			)
		),
		'attrs'        => array(
			'data-wenpai-depends-on'    => 'wpavatar_network_enabled',
			'data-wenpai-depends-value' => '1',
			'data-wenpai-depends-mode'  => 'disable',
		),
	)
);

if ( method_exists( 'Wenpai_Admin_UI', 'network_hide_subsite_menu_row' ) ) {
	\Wenpai_Admin_UI::network_hide_subsite_menu_row(
		array(
			'checked' => class_exists( '\WPAvatar\MultisiteStore', false ) && \WPAvatar\MultisiteStore::is_subsite_menu_hidden(),
		)
	);
}

$catalog_html = \Wenpai_Admin_UI::multisite_lock_picker_html(
	array(
		'id'                 => 'wpavatar-lock-catalog',
		'name'               => 'wpavatar_network_controlled_options[]',
		'items'              => $lock_choices,
		'selected'           => $controlled_raw,
		'search_placeholder' => __( '筛选配置项名称或分组', 'wpavatar' ),
		'columns'            => 2,
		'presets'            => array(
			array(
				'id'    => 'wpavatar-preset-routes',
				'label' => __( '仅锁头像源', 'wpavatar' ),
				'keys'  => array(
					'wpavatar_enable_cravatar',
					'wpavatar_cdn_type',
					'wpavatar_cravatar_route',
					'wpavatar_custom_cdn',
					'wpavatar_timeout',
				),
			),
		),
	)
);

\WPAvatar\AdminViews::field_row(
	array(
		'type'         => 'multicheck',
		'label'        => __( '锁定配置项', 'wpavatar' ),
		'tip'          => __( '按项控制在子站后台显示为只读锁定的参数，未勾选项允许子站管理员各自调整。', 'wpavatar' ),
		'desc'         => __( '勾选的项目由网络后台统一锁定；清空不选时各子站可独立修改全部配置项。', 'wpavatar' ),
		'control_html' => $catalog_html,
		'attrs'        => array(
			'data-wenpai-depends-on'    => 'wpavatar_network_enforce',
			'data-wenpai-depends-value' => '0',
			'data-wenpai-depends-mode'  => 'disable',
		),
	)
);

\Wenpai_Admin_UI::card_close();

\Wenpai_Admin_UI::savebar(
	array(
		'message'      => __( '有未保存的多站点网络策略更改', 'wpavatar' ),
		'submit_label' => __( '保存设置', 'wpavatar' ),
		'sticky_dirty' => true,
	)
);

echo '</form>';

// Card 2: Network-wide Site Cache Table.
\Wenpai_Admin_UI::card_open(
	array(
		'title' => __( '全网站点缓存', 'wpavatar' ),
		'icon'  => 'server',
		'tip'   => __( '每个子站各自使用 site-{站点编号} 独立缓存目录，可在此统一巡检读写状态或批量回收空间。', 'wpavatar' ),
	)
);

$site_rows = array();
$sites_arr = isset( $all_cache['sites'] ) && is_array( $all_cache['sites'] ) ? $all_cache['sites'] : array();
foreach ( $sites_arr as $s ) {
	$state_pill = ! empty( $s['writable'] )
		? ( (int) $s['files'] > 0
			? \Wenpai_Admin_UI::pill_html( array( 'text' => __( '可读写', 'wpavatar' ), 'state' => 'ok' ) )
			: \Wenpai_Admin_UI::pill_html( array( 'text' => __( '待预热', 'wpavatar' ), 'state' => 'mute' ) ) )
		: \Wenpai_Admin_UI::pill_html( array( 'text' => __( '不可写', 'wpavatar' ), 'state' => 'bad' ) );

	$site_rows[] = array(
		'site'  => ( (int) $s['id'] > 0 ? '#' . (int) $s['id'] . ' ' : '' ) . (string) $s['name'],
		'dir'   => array( 'html' => '<code>' . esc_html( preg_replace( '#^wp-content/#', '', (string) $s['relative_dir'] ) ) . '</code>' ),
		'files' => sprintf( /* translators: %d: cached file count */ __( '%d 张', 'wpavatar' ), (int) $s['files'] ),
		'size'  => (string) $s['size'],
		'state' => array( 'html' => $state_pill ),
	);
}

echo '<div class="wenpai-table-wrap" id="wpavatar-net-cache-table">';
if ( ! empty( $site_rows ) ) {
	\Wenpai_Admin_UI::table(
		array(
			'caption' => __( '多站点本地缓存目录列表', 'wpavatar' ),
			'columns' => array(
				'site'  => __( '子站名称', 'wpavatar' ),
				'dir'   => __( '缓存子目录', 'wpavatar' ),
				'files' => array( __( '文件数', 'wpavatar' ), true ),
				'size'  => array( __( '占用空间', 'wpavatar' ), true ),
				'state' => __( '目录状态', 'wpavatar' ),
			),
			'rows'    => $site_rows,
		)
	);
} else {
	\Wenpai_Admin_UI::empty_state(
		array(
			'icon'  => 'server',
			'title' => __( '尚无子站缓存目录', 'wpavatar' ),
			'desc'  => __( '访客访问子站头像后会自动按站点编号建立独立缓存目录。', 'wpavatar' ),
		)
	);
}
echo '</div>';

$net_meta = sprintf(
	/* translators: 1: site count, 2: total file count, 3: total formatted size */
	__( '共 %1$d 个子站目录 · 合计 %2$d 张（%3$s）', 'wpavatar' ),
	(int) ( $all_cache['site_count'] ?? 0 ),
	(int) ( $all_cache['total_files'] ?? 0 ),
	(string) ( $all_cache['total_size_formatted'] ?? '0 B' )
);

\Wenpai_Admin_UI::card_foot(
	array(
		'start'     => true,
		'meta_html' => '<span class="meta" id="wpavatar-net-cache-meta">' . esc_html( $net_meta ) . '</span>',
		'actions'   => array(
			array(
				'label'   => __( '核验目录', 'wpavatar' ),
				'variant' => 'secondary',
				'attrs'   => array(
					'id'                => 'wpavatar-net-check',
					'data-wpavatar-act' => 'wpavatar_check_all_cache',
				),
			),
			array(
				'label'    => __( '清空缓存', 'wpavatar' ),
				'variant'  => 'secondary',
				'disabled' => (int) ( $all_cache['total_files'] ?? 0 ) <= 0,
				'attrs'    => array(
					'id'                            => 'wpavatar-net-purge-trigger',
					'data-wpavatar-confirm-trigger' => 'wpavatar-net-purge-confirm',
				),
			),
		),
	)
);

$wenpai_view_html = \WPAvatar\AdminViews::confirm_bar_html(
	array(
		'id'            => 'wpavatar-net-purge-confirm',
		'message'       => __( '确定清空全部子站的本地头像缓存吗？各子站将在下次访客访问时自动重新拉取。', 'wpavatar' ),
		'confirm_label' => __( '确认清空', 'wpavatar' ),
		'action'        => 'wpavatar_purge_all_cache',
	)
);
echo $wenpai_view_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.

\Wenpai_Admin_UI::card_close();

// Card 3: Folded Site Migration & Sync (import_site_settings + apply_to_all_sites with inline confirm).
$site_options_html = '';
$all_sites         = function_exists( 'get_sites' ) ? get_sites( array( 'number' => 100 ) ) : array();
foreach ( $all_sites as $site ) {
	$bid   = (int) $site->blog_id;
	$bname = isset( $site->blogname ) ? trim( (string) $site->blogname ) : '';
	/* translators: %d: multisite blog ID */
	$label              = ( '' !== $bname ? $bname : sprintf( __( '站点 #%d', 'wpavatar' ), $bid ) ) . ' (' . $site->domain . $site->path . ')';
	$site_options_html .= '<option value="' . esc_attr( (string) $bid ) . '">' . esc_html( $label ) . '</option>';
}
if ( '' === $site_options_html ) {
	$site_options_html = '<option value="1">' . esc_html__( '主站点 (#1)', 'wpavatar' ) . '</option>';
}

ob_start();
echo '<form method="post" action="edit.php?action=wpavatar_import_site_settings" id="wpavatar-net-import-form" class="wenpai-stack">';
wp_nonce_field( 'wpavatar_import_site_settings' );
\WPAvatar\AdminViews::field_row(
	array(
		'id'           => 'wpavatar-import-blog-id',
		'type'         => 'select',
		'label'        => __( '来源子站', 'wpavatar' ),
		'control_html' => '<select id="wpavatar-import-blog-id" name="import_blog_id">' . $site_options_html . '</select>',
	)
);
$wenpai_view_html = \Wenpai_Admin_UI::card_foot_html(
	array(
		'start'   => true,
		'meta'    => __( '仅更新网络默认配置模板，不会覆盖其他子站现有独立配置', 'wpavatar' ),
		'actions' => array(
			array(
				'label'   => __( '导入默认', 'wpavatar' ),
				'variant' => 'secondary',
				'attrs'   => array(
					'id'                            => 'wpavatar-import-trigger',
					'data-wpavatar-confirm-trigger' => 'wpavatar-net-import-confirm',
				),
			),
		),
	)
);
echo $wenpai_view_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
$wenpai_view_html = \WPAvatar\AdminViews::confirm_bar_html(
	array(
		'id'            => 'wpavatar-net-import-confirm',
		'message'       => __( '确定从所选子站导入配置并覆盖当前网络默认模板吗？', 'wpavatar' ),
		'confirm_label' => __( '确认导入', 'wpavatar' ),
		'submit_form'   => 'wpavatar-net-import-form',
	)
);
echo $wenpai_view_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
echo '</form>';
$import_body = (string) ob_get_clean();

ob_start();
echo '<form method="post" action="edit.php?action=wpavatar_apply_to_all_sites" id="wpavatar-net-apply-form" class="wenpai-stack">';
wp_nonce_field( 'wpavatar_apply_to_all_sites' );
$scope_radio = \Wenpai_Admin_UI::seg_radio_html(
	array(
		'name'  => 'wpavatar_sync_scope',
		'value' => 'all',
		'label' => __( '同步范围', 'wpavatar' ),
		'items' => array(
			'all'    => __( '全部网络默认值（重置子站覆盖）', 'wpavatar' ),
			'locked' => __( '仅当前已锁定项', 'wpavatar' ),
		),
	)
);
\WPAvatar\AdminViews::field_row(
	array(
		'type'         => 'radio',
		'label'        => __( '同步范围', 'wpavatar' ),
		'tip'          => __( '选择全部网络默认值时，将把全部 18 项网络默认值写入各子站并清除对应子站自定义覆盖；仅同步已锁定项时，只下发已锁定的参数。单次后台最多同步 500 个子站。', 'wpavatar' ),
		'control_html' => $scope_radio,
	)
);
$wenpai_view_html = \Wenpai_Admin_UI::gate_html(
	array(
		'name'    => 'wpavatar_confirm_apply_all',
		'label'   => __( '我已确认按上方范围将网络配置覆盖写入子站并清理对应子站覆盖，且无法自动撤销。', 'wpavatar' ),
		'text_id' => 'wpavatar-apply-all-gate',
	)
);
echo $wenpai_view_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
$wenpai_view_html = \Wenpai_Admin_UI::card_foot_html(
	array(
		'actions' => array(
			array(
				'label'      => __( '同步子站', 'wpavatar' ),
				'variant'    => 'danger',
				'type'       => 'submit',
				'need_apply' => true,
				'attrs'      => array(
					'id'               => 'wpavatar-apply-trigger',
					'aria-describedby' => 'wpavatar-apply-all-gate',
				),
			),
		),
	)
);
echo $wenpai_view_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
echo '</form>';
$apply_body = (string) ob_get_clean();

\Wenpai_Admin_UI::card_open(
	array(
		'title' => __( '站点迁移与同步', 'wpavatar' ),
		'icon'  => 'refresh',
		'tip'   => __( '用于建站初期从样板子站提取配置，或一次性将网络默认参数同步下发至存量子站。', 'wpavatar' ),
	)
);
\Wenpai_Admin_UI::fold_list(
	array(
		'items' => array(
			array(
				'icon'      => 'download',
				'title'     => __( '从现有子站导入配置', 'wpavatar' ),
				'desc'      => __( '提取为网络默认模板', 'wpavatar' ),
				'body_html' => $import_body,
			),
			array(
				'icon'      => 'refresh',
				'title'     => __( '将网络默认配置下发至全部子站', 'wpavatar' ),
				'desc'      => __( '覆盖全网存量子站', 'wpavatar' ),
				'pill'      => array(
					'label' => __( '谨慎操作', 'wpavatar' ),
					'tone'  => 'warn',
				),
				'body_html' => $apply_body,
			),
		),
	)
);
\Wenpai_Admin_UI::card_close();

echo '</div>';
