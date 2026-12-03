<?php
namespace WPAvatar;

/**
 * Marketing Class
 *
 * 处理营销组件相关的功能和管理界面
 */
require_once __DIR__ . '/marketing-shortcodes-trait.php';
require_once __DIR__ . '/marketing-admin-trait.php';

class Marketing {
	use MarketingShortcodesTrait;
	use MarketingAdminTrait;

	/**
	 * 初始化营销组件功能
	 */
	public static function init() {
		// 注册短代码
		add_shortcode( 'wpavatar_latest_commenters', array( __CLASS__, 'render_latest_commenters' ) );
		add_shortcode( 'wpavatar_latest_users', array( __CLASS__, 'render_latest_users' ) );
		add_shortcode( 'wpavatar_random_users', array( __CLASS__, 'render_random_users' ) );
		add_shortcode( 'wpavatar_author', array( __CLASS__, 'render_author_avatar' ) );

		// 添加头像样式
		add_action( 'wp_head', array( __CLASS__, 'add_frontend_styles' ) );

		// 如果是管理员界面，添加管理界面功能
		if ( is_admin() ) {
			add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		}
	}

	/**
	 * 注册设置字段
	 */
	public static function register_settings() {
		register_setting(
			'wpavatar_marketing',
			'wpavatar_commenters_count',
			array(
				'type'              => 'integer',
				'default'           => 15,
				'sanitize_callback' => 'wpavatar_sanitize_marketing_count',
			)
		);
		register_setting(
			'wpavatar_marketing',
			'wpavatar_commenters_size',
			array(
				'type'              => 'integer',
				'default'           => 45,
				'sanitize_callback' => 'wpavatar_sanitize_marketing_size',
			)
		);
		register_setting(
			'wpavatar_marketing',
			'wpavatar_users_count',
			array(
				'type'              => 'integer',
				'default'           => 15,
				'sanitize_callback' => 'wpavatar_sanitize_marketing_count',
			)
		);
		register_setting(
			'wpavatar_marketing',
			'wpavatar_users_size',
			array(
				'type'              => 'integer',
				'default'           => 40,
				'sanitize_callback' => 'wpavatar_sanitize_marketing_size',
			)
		);
	}

}
