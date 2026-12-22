<?php
/**
 * Embeds view for WPAvatar (single avatar shortcode/menu builder + community avatar wall).
 *
 * @package WPAvatar
 * @var array<string, mixed> $ctx
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$get_opt    = $ctx['get_opt'];
$is_locked  = $ctx['is_locked'];
$is_network = ! empty( $ctx['is_network'] );

$sc_size          = wpavatar_sanitize_avatar_size( $get_opt( 'wpavatar_shortcode_size', 96 ) );
$sc_shape         = wpavatar_sanitize_shortcode_shape( $get_opt( 'wpavatar_shortcode_shape', 'square' ) );
$sc_class         = wpavatar_sanitize_shortcode_class( $get_opt( 'wpavatar_shortcode_class', 'wpavatar' ) );
$commenters_count = wpavatar_sanitize_marketing_count( $get_opt( 'wpavatar_commenters_count', 15 ) );
$commenters_size  = wpavatar_sanitize_marketing_size( $get_opt( 'wpavatar_commenters_size', 45 ) );
$users_count      = wpavatar_sanitize_marketing_count( $get_opt( 'wpavatar_users_count', 15 ) );
$users_size       = wpavatar_sanitize_marketing_size( $get_opt( 'wpavatar_users_size', 40 ) );

$embed_keys    = array(
	'wpavatar_shortcode_size',
	'wpavatar_shortcode_shape',
	'wpavatar_shortcode_class',
	'wpavatar_commenters_count',
	'wpavatar_commenters_size',
	'wpavatar_users_count',
	'wpavatar_users_size',
);
$locked_in_tab = array_values( array_intersect( $embed_keys, $ctx['locked_options'] ) );

\Wenpai_Admin_Shell::page_head(
	__( '组件', 'wpavatar' ),
	$is_network ? __( '配置全网默认的单头像简码与社区头像墙参数。', 'wpavatar' ) : '',
	\Wenpai_Admin_UI::button_html(
		array(
			'label'   => __( '保存设置', 'wpavatar' ),
			'variant' => 'primary',
			'type'    => 'submit',
			'form'    => 'wpavatar-embeds-form',
		)
	)
);

\WPAvatar\AdminViews::render_feedback_notices( $ctx );

if ( ! $is_network && ! empty( $locked_in_tab ) ) {
	\Wenpai_Admin_UI::notice(
		array(
			'level' => 'info',
			'text'  => sprintf(
				/* translators: %d: number of locked embed settings */
				__( '当前子站有 %d 项组件默认参数由网络管理员统一锁定。', 'wpavatar' ),
				count( $locked_in_tab )
			),
		)
	);
}

echo '<form method="post" action="' . esc_attr( $ctx['form_action'] ) . '" id="wpavatar-embeds-form" class="wenpai-stack" data-wenpai-dirty-guard="1">';
if ( $is_network ) {
	wp_nonce_field( 'wpavatar_network_settings' );
	echo '<input type="hidden" name="tab" value="embeds">';
} else {
	settings_fields( 'wpavatar_embeds' );
}

// Card 1: Single Avatar & Navigation Menu.
\Wenpai_Admin_UI::card_open(
	array(
		'title' => __( '单头像与导航菜单', 'wpavatar' ),
		'icon'  => 'user',
		'tip'   => __( '可在文章区块、侧边栏小工具或「外观 / 菜单」导航标签中直接调用用户头像与显示名称。', 'wpavatar' ),
	)
);

$lock_sz   = $is_locked( 'wpavatar_shortcode_size' );
$sz_html   = '<span class="field-addon"><input type="number" id="wpavatar_shortcode_size"'
	. ( $lock_sz ? '' : ' name="wpavatar_shortcode_size"' )
	. ' value="' . esc_attr( (string) $sc_size ) . '" min="16" max="512" step="1"'
	. disabled( $lock_sz, true, false ) . '><span class="field-unit">px</span></span>';
\WPAvatar\AdminViews::field_row(
	array(
		'id'           => 'wpavatar_shortcode_size',
		'type'         => 'number',
		'label'        => __( '默认头像尺寸', 'wpavatar' ),
		'tip'          => __( '有效范围 16 至 512 像素；调用 [wpavatar] 未单独指定尺寸时生效，同时作为评论与资料更新的缓存预热基准尺寸。', 'wpavatar' ),
		'locked'       => $lock_sz,
		'control_html' => $sz_html,
	)
);

$lock_shape = $is_locked( 'wpavatar_shortcode_shape' );
$shape_opts = array(
	'square'  => __( '方形', 'wpavatar' ),
	'rounded' => __( '圆角', 'wpavatar' ),
	'circle'  => __( '圆形', 'wpavatar' ),
);
$shape_html = '<div class="seg seg--radio" role="radiogroup" aria-label="' . esc_attr__( '默认头像形状', 'wpavatar' ) . '">';
foreach ( $shape_opts as $val => $lbl ) {
	$shape_html .= '<label>';
	$shape_html .= '<input type="radio"'
		. ( $lock_shape ? '' : ' name="wpavatar_shortcode_shape"' )
		. ' value="' . esc_attr( $val ) . '"'
		. checked( $sc_shape, $val, false )
		. disabled( $lock_shape, true, false ) . '>';
	$shape_html .= '<span>' . esc_html( $lbl ) . '</span></label>';
}
$shape_html .= '</div>';

\WPAvatar\AdminViews::field_row(
	array(
		'type'         => 'radio',
		'label'        => __( '默认头像形状', 'wpavatar' ),
		'tip'          => __( '调用 [wpavatar] 未单独指定形状参数时默认采用的圆角裁切样式。', 'wpavatar' ),
		'locked'       => $lock_shape,
		'control_html' => $shape_html,
	)
);

$lock_cls = $is_locked( 'wpavatar_shortcode_class' );
$cls_html = '<input type="text" id="wpavatar_shortcode_class" class="regular-text"'
	. ( $lock_cls ? '' : ' name="wpavatar_shortcode_class"' )
	. ' value="' . esc_attr( $sc_class ) . '" placeholder="wpavatar"'
	. disabled( $lock_cls, true, false ) . '>';
\WPAvatar\AdminViews::field_row(
	array(
		'id'           => 'wpavatar_shortcode_class',
		'type'         => 'text',
		'label'        => __( '附加样式类名', 'wpavatar' ),
		'tip'          => __( '写入头像图片的 HTML class 属性，多个类名以空格分隔，方便主题样式微调。', 'wpavatar' ),
		'locked'       => $lock_cls,
		'control_html' => $cls_html,
	)
);

$initial_sc  = sprintf( '[wpavatar size="%d" shape="%s" class="%s"]', $sc_size, $sc_shape, $sc_class );
$preview_img = WPAVATAR_PLUGIN_URL . 'assets/images/cravatar-logo.png';

echo '<div class="wpavatar-embed">';
echo '<div class="wpavatar-embed__bar" aria-label="' . esc_attr__( '实时简码预览', 'wpavatar' ) . '">';
echo '<span class="wpavatar-embed__avatar is-' . esc_attr( $sc_shape ) . ' is-size-md" id="wpavatar-sc-avatar"><img src="' . esc_url( $preview_img ) . '" alt=""></span>';
echo '<div class="wpavatar-embed__code">';
echo '<span class="wpavatar-embed__hint">' . esc_html__( '当前参数生成简码（支持额外传入 user_id、email 或 title 参数）', 'wpavatar' ) . '</span>';
$wenpai_copy_btn = \Wenpai_Admin_UI::copy_button_html(
		array(
			'text'    => $initial_sc,
			'label'   => __( '复制简码', 'wpavatar' ),
			'variant' => 'secondary',
			'attrs'   => array( 'id' => 'wpavatar-sc-copy' ),
		)
	);
echo '<span class="wenpai-code-row"><code class="wenpai-code" id="wpavatar-sc-output">' . esc_html( $initial_sc ) . '</code>' . $wenpai_copy_btn . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper.
echo '</div></div>';

echo '<div class="wenpai-table-wrap">';
\Wenpai_Admin_UI::table(
	array(
		'caption' => __( '单头像简码与菜单标签参考', 'wpavatar' ),
		'columns' => array(
			'tag'   => __( '调用标记', 'wpavatar' ),
			'usage' => __( '适用位置与输出效果', 'wpavatar' ),
			'copy'  => __( '操作', 'wpavatar' ),
		),
		'rows'    => array(
			array(
				'tag'   => array( 'html' => '<code>[wpavatar]</code>' ),
				'usage' => __( '文章或区块内输出当前登录用户（或指定 user_id / email）头像', 'wpavatar' ),
				'copy'  => array( 'html' => \Wenpai_Admin_UI::copy_button_html( array( 'text' => '[wpavatar]', 'label' => __( '复制', 'wpavatar' ) ) ) ),
			),
			array(
				'tag'   => array( 'html' => '<code>[wpavatar_username]</code>' ),
				'usage' => __( '输出用户显示名称，支持 before 与 after 前后缀欢迎语参数', 'wpavatar' ),
				'copy'  => array( 'html' => \Wenpai_Admin_UI::copy_button_html( array( 'text' => '[wpavatar_username before="你好，"]', 'label' => __( '复制', 'wpavatar' ) ) ) ),
			),
			array(
				'tag'   => array( 'html' => '<code>[wpavatar_author]</code>' ),
				'usage' => __( '在文章正文或作者信息栏输出当前文章作者头像（支持 size 参数）', 'wpavatar' ),
				'copy'  => array( 'html' => \Wenpai_Admin_UI::copy_button_html( array( 'text' => '[wpavatar_author size="96"]', 'label' => __( '复制', 'wpavatar' ) ) ) ),
			),
			array(
				'tag'   => array( 'html' => '<code>{wpavatar}</code>' ),
				'usage' => __( '填入 WordPress 菜单项导航标签，前台自动替换为 32px 圆形头像', 'wpavatar' ),
				'copy'  => array( 'html' => \Wenpai_Admin_UI::copy_button_html( array( 'text' => '{wpavatar}', 'label' => __( '复制', 'wpavatar' ) ) ) ),
			),
			array(
				'tag'   => array( 'html' => '<code>{wpavatar_username}</code>' ),
				'usage' => __( '填入 WordPress 菜单项导航标签，前台自动替换为当前登录用户名', 'wpavatar' ),
				'copy'  => array( 'html' => \Wenpai_Admin_UI::copy_button_html( array( 'text' => '{wpavatar_username}', 'label' => __( '复制', 'wpavatar' ) ) ) ),
			),
		),
	)
);
echo '</div></div>';
\Wenpai_Admin_UI::card_close();

// Card 2: Community Avatar Wall.
\Wenpai_Admin_UI::card_open(
	array(
		'title' => __( '社区头像墙', 'wpavatar' ),
		'icon'  => 'layout',
		'tip'   => __( '适合放置于侧边栏、文章尾部或关于页面，所有列表简码均支持 number、size 与 show_names 参数。', 'wpavatar' ),
	)
);

$wall_fields = array(
	array(
		'key'   => 'wpavatar_commenters_count',
		'label' => __( '最近评论者人数', 'wpavatar' ),
		'tip'   => __( '自动按评论者邮箱去重，展示最近通过审核的活跃评论者（1 至 50 人）。', 'wpavatar' ),
		'val'   => $commenters_count,
		'min'   => 1,
		'max'   => 50,
		'unit'  => __( '人', 'wpavatar' ),
	),
	array(
		'key'   => 'wpavatar_commenters_size',
		'label' => __( '评论者头像尺寸', 'wpavatar' ),
		'tip'   => __( '最近评论者重叠头像条中单枚圆形头像的像素尺寸（20 至 150 像素）。', 'wpavatar' ),
		'val'   => $commenters_size,
		'min'   => 20,
		'max'   => 150,
		'unit'  => 'px',
	),
	array(
		'key'   => 'wpavatar_users_count',
		'label' => __( '注册成员人数', 'wpavatar' ),
		'tip'   => __( '最新注册用户与随机活跃用户简码默认展示的成员人数（1 至 50 人）。', 'wpavatar' ),
		'val'   => $users_count,
		'min'   => 1,
		'max'   => 50,
		'unit'  => __( '人', 'wpavatar' ),
	),
	array(
		'key'   => 'wpavatar_users_size',
		'label' => __( '注册成员头像尺寸', 'wpavatar' ),
		'tip'   => __( '注册成员列表里单枚圆形头像的像素尺寸（20 至 150 像素）。', 'wpavatar' ),
		'val'   => $users_size,
		'min'   => 20,
		'max'   => 150,
		'unit'  => 'px',
	),
);

foreach ( $wall_fields as $wf ) {
	$wlock = $is_locked( $wf['key'] );
	$whtml = '<span class="field-addon"><input type="number" id="' . esc_attr( $wf['key'] ) . '"'
		. ( $wlock ? '' : ' name="' . esc_attr( $wf['key'] ) . '"' )
		. ' value="' . esc_attr( (string) $wf['val'] ) . '" min="' . esc_attr( (string) $wf['min'] ) . '" max="' . esc_attr( (string) $wf['max'] ) . '" step="1"'
		. disabled( $wlock, true, false ) . '><span class="field-unit">' . esc_html( $wf['unit'] ) . '</span></span>';

	\WPAvatar\AdminViews::field_row(
		array(
			'id'           => $wf['key'],
			'type'         => 'number',
			'label'        => $wf['label'],
			'tip'          => $wf['tip'],
			'locked'       => $wlock,
			'control_html' => $whtml,
		)
	);
}

$img_base         = WPAVATAR_PLUGIN_URL . 'assets/images/';
$community_assets = array(
	array( 'src' => $img_base . 'cravatar-logo.png', 'name' => __( '林夏', 'wpavatar' ) ),
	array( 'src' => $img_base . 'wapuu.png', 'name' => __( '周明', 'wpavatar' ) ),
	array( 'src' => $img_base . 'default-avatar.png', 'name' => __( '陈知', 'wpavatar' ) ),
	array( 'src' => $img_base . 'wapuu-china.png', 'name' => __( '许安', 'wpavatar' ) ),
	array( 'src' => $img_base . 'cravatar-default.png', 'name' => __( '唐宁', 'wpavatar' ) ),
);

echo '<div class="wpavatar-embed">';
echo '<div class="wpavatar-embed__walls" aria-label="' . esc_attr__( '社区头像墙双形态预览', 'wpavatar' ) . '">';

echo '<div class="wpavatar-embed__pane">';
echo '<div class="wpavatar-embed__head"><span>' . esc_html__( '最近评论者（重叠圆形头像条）', 'wpavatar' ) . '</span><span>' . esc_html__( '默认隐藏昵称', 'wpavatar' ) . '</span></div>';
echo '<div class="wpavatar-embed__overlap is-size-md" id="wpavatar-wall-overlap">';
foreach ( $community_assets as $item ) {
	echo '<span class="wpavatar-embed__chip"><img src="' . esc_url( $item['src'] ) . '" alt="' . esc_attr( $item['name'] ) . '"></span>';
}
$overlap_more = max( 0, $commenters_count - count( $community_assets ) );
echo '<span class="wpavatar-embed__more" id="wpavatar-wall-overlap-more"' . ( $overlap_more <= 0 ? ' hidden' : '' ) . '>+' . esc_html( (string) $overlap_more ) . '</span>';
echo '</div></div>';

echo '<div class="wpavatar-embed__pane">';
echo '<div class="wpavatar-embed__head"><span>' . esc_html__( '注册成员（圆形头像加昵称列）', 'wpavatar' ) . '</span><span>' . esc_html__( '默认显示昵称', 'wpavatar' ) . '</span></div>';
echo '<div class="wpavatar-embed__members is-size-md" id="wpavatar-wall-members">';
$member_slice = array_slice( $community_assets, 0, 4 );
foreach ( $member_slice as $item ) {
	echo '<span class="wpavatar-embed__member">';
	echo '<span class="wpavatar-embed__member-img"><img src="' . esc_url( $item['src'] ) . '" alt=""></span>';
	echo '<span class="wpavatar-embed__member-name">' . esc_html( $item['name'] ) . '</span>';
	echo '</span>';
}
$members_more = max( 0, $users_count - count( $member_slice ) );
echo '<span class="wpavatar-embed__more" id="wpavatar-wall-members-more"' . ( $members_more <= 0 ? ' hidden' : '' ) . '>+' . esc_html( (string) $members_more ) . '</span>';
echo '</div></div>';

echo '</div>';

echo '<div class="wenpai-table-wrap">';
\Wenpai_Admin_UI::table(
	array(
		'caption' => __( '社区头像墙简码列表', 'wpavatar' ),
		'columns' => array(
			'tag'   => __( '简码示例', 'wpavatar' ),
			'usage' => __( '展示规则与可选参数', 'wpavatar' ),
			'copy'  => __( '操作', 'wpavatar' ),
		),
		'rows'    => array(
			array(
				'tag'   => array( 'html' => '<code>[wpavatar_latest_commenters]</code>' ),
				'usage' => __( '按评论邮箱去重展示活跃评论者并链接至对应评论（支持 number、size、show_names）', 'wpavatar' ),
				'copy'  => array( 'html' => \Wenpai_Admin_UI::copy_button_html( array( 'text' => '[wpavatar_latest_commenters number="15" size="45"]', 'label' => __( '复制', 'wpavatar' ) ) ) ),
			),
			array(
				'tag'   => array( 'html' => '<code>[wpavatar_latest_users]</code>' ),
				'usage' => __( '按注册时间倒序展示新加入站点成员头像（默认 show_names="true"）', 'wpavatar' ),
				'copy'  => array( 'html' => \Wenpai_Admin_UI::copy_button_html( array( 'text' => '[wpavatar_latest_users number="15" size="40"]', 'label' => __( '复制', 'wpavatar' ) ) ) ),
			),
			array(
				'tag'   => array( 'html' => '<code>[wpavatar_random_users]</code>' ),
				'usage' => __( '从近期注册成员池随机抽取活跃用户展示社区氛围（支持 show_names="false"）', 'wpavatar' ),
				'copy'  => array( 'html' => \Wenpai_Admin_UI::copy_button_html( array( 'text' => '[wpavatar_random_users number="12" size="40"]', 'label' => __( '复制', 'wpavatar' ) ) ) ),
			),
			array(
				'tag'   => array( 'html' => '<code>[wpavatar_author]</code>' ),
				'usage' => __( '在文章详情页或作者卡片中直接输出当前文章作者头像（支持 size 参数）', 'wpavatar' ),
				'copy'  => array( 'html' => \Wenpai_Admin_UI::copy_button_html( array( 'text' => '[wpavatar_author size="96"]', 'label' => __( '复制', 'wpavatar' ) ) ) ),
			),
		),
	)
);
echo '</div></div>';
\Wenpai_Admin_UI::card_close();

\Wenpai_Admin_UI::savebar(
	array(
		'message'      => __( '有未保存的组件默认参数更改', 'wpavatar' ),
		'submit_label' => __( '保存设置', 'wpavatar' ),
	)
);

echo '</form>';
