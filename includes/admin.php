<?php
/**
 * Single-site admin menu, settings registration, asset scoping, and view entrypoint.
 *
 * @package WPAvatar
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

/**
 * WPAvatar single-site settings controller.
 */
class Settings {

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Register settings menu via Wenpai_Admin_Menu::register() (standalone under Settings -> 头像,
	 * or grouped under WPCY top-level hub when active).
	 *
	 * @return void
	 */
	public static function add_admin_menu() {
		$network_enforced = is_multisite()
			&& ! is_network_admin()
			&& get_site_option( 'wpavatar_network_enabled', 1 )
			&& get_site_option( 'wpavatar_network_enforce', 0 )
			&& ! current_user_can( 'manage_network_options' );
		if ( $network_enforced || ( is_multisite() && class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) && MultisiteStore::should_hide_subsite_menu() ) ) {
			return;
		}

		$display = SuiteIntegration::display();

		if ( class_exists( 'Wenpai_Admin_Menu', false ) ) {
			\Wenpai_Admin_Menu::register(
				array(
					'slug'       => SuiteIntegration::SETTINGS_SLUG,
					'label'      => $display['menu_label'],
					'title'      => $display['brand'],
					'capability' => 'manage_options',
					'render'     => array( __CLASS__, 'render_settings_page' ),
				)
			);
			return;
		}

		add_options_page(
			$display['brand'],
			$display['menu_label'],
			'manage_options',
			SuiteIntegration::SETTINGS_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Register all existing wpavatar_* option keys under delivery & embeds groups.
	 *
	 * @return void
	 */
	public static function register_settings() {
		$delivery_specs = array(
			'wpavatar_enable_cravatar' => array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
			),
			'wpavatar_cdn_type'        => array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_cdn_type',
			),
			'wpavatar_cravatar_route'  => array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_cravatar_route',
			),
			'wpavatar_custom_cdn'      => array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_custom_cdn',
			),
			'wpavatar_timeout'         => array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_timeout',
			),
			'wpavatar_enable_cache'    => array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
			),
			'wpavatar_cache_path'      => array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_cache_path' ),
			),
			'wpavatar_cache_expire'    => array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_cache_expire',
			),
			'wpavatar_seo_alt'         => array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'wpavatar_fallback_mode'   => array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
			),
			'wpavatar_fallback_avatar' => array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_fallback_avatar',
			),
		);

		foreach ( $delivery_specs as $opt => $args ) {
			register_setting( 'wpavatar_delivery', $opt, $args );
			add_filter( 'pre_update_option_' . $opt, array( __CLASS__, 'preserve_locked_option' ), 10, 3 );
		}

		$embed_specs = array(
			'wpavatar_shortcode_size'   => array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_avatar_size',
			),
			'wpavatar_shortcode_class'  => array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_shortcode_class',
			),
			'wpavatar_shortcode_shape'  => array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_shortcode_shape',
			),
			'wpavatar_commenters_count' => array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_marketing_count',
			),
			'wpavatar_commenters_size'  => array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_marketing_size',
			),
			'wpavatar_users_count'      => array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_marketing_count',
			),
			'wpavatar_users_size'       => array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_marketing_size',
			),
		);

		foreach ( $embed_specs as $opt => $args ) {
			register_setting( 'wpavatar_embeds', $opt, $args );
			add_filter( 'pre_update_option_' . $opt, array( __CLASS__, 'preserve_locked_option' ), 10, 3 );
		}
	}

	/**
	 * Keep existing site option intact when a subsite submits a form with network-locked disabled inputs.
	 *
	 * @param mixed  $value     New value.
	 * @param mixed  $old_value Previous value.
	 * @param string $option    Option key.
	 * @return mixed
	 */
	public static function preserve_locked_option( $value, $old_value, $option ) {
		$dependent_fields = array(
			'wpavatar_timeout',
			'wpavatar_cache_expire',
			'wpavatar_cache_path',
			'wpavatar_fallback_avatar',
			'wpavatar_cravatar_route',
			'wpavatar_custom_cdn',
		);
		if ( in_array( (string) $option, $dependent_fields, true ) && function_exists( 'wpavatar_is_omitted_delivery_post_field' ) && wpavatar_is_omitted_delivery_post_field( (string) $option ) ) {
			return $old_value;
		}
		if ( class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ) {
			return MultisiteStore::enforce_subsite_save( $value, $old_value, (string) $option );
		}
		if ( ! is_multisite() || is_network_admin() || ! get_site_option( 'wpavatar_network_enabled', 1 ) ) {
			return $value;
		}
		if ( get_site_option( 'wpavatar_network_enforce', 0 ) ) {
			return $old_value;
		}
		$locked = get_site_option( 'wpavatar_network_controlled_options', array() );
		if ( ! is_array( $locked ) ) {
			$locked = array_filter( array_map( 'trim', explode( ',', (string) $locked ) ) );
		}
		return in_array( $option, $locked, true ) ? $old_value : $value;
	}

	/**
	 * Validate and prepare the cache directory path on settings save.
	 *
	 * Preserves global `\add_settings_error` namespace qualification.
	 *
	 * @param string $value Submitted cache path.
	 * @return string
	 */
	public static function sanitize_cache_path( $value ) {
		if ( null === $value || ( function_exists( 'wpavatar_is_omitted_delivery_post_field' ) && wpavatar_is_omitted_delivery_post_field( 'wpavatar_cache_path' ) ) ) {
			return wpavatar_get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
		}
		$value = wpavatar_sanitize_cache_path( $value );

		$probe = untrailingslashit( $value );
		if ( file_exists( $probe ) && ! is_dir( $probe ) ) {
			\add_settings_error(
				'wpavatar_cache',
				'cache_path_invalid',
				__( '指定的路径不是有效目录', 'wpavatar' ),
				'error'
			);
			return wpavatar_get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
		} elseif ( ! file_exists( $probe ) ) {
			if ( ! wp_mkdir_p( $value ) ) {
				\add_settings_error(
					'wpavatar_cache',
					'cache_path_invalid',
					__( '无法创建缓存目录，请检查权限', 'wpavatar' ),
					'error'
				);
				return wpavatar_get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
			}
		} elseif ( ! wpavatar_is_writable_directory( $value ) ) {
			\add_settings_error(
				'wpavatar_cache',
				'cache_path_invalid',
				__( '缓存目录不可写，请检查权限', 'wpavatar' ),
				'error'
			);
			return wpavatar_get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
		}

		if ( is_multisite() ) {
			$blog_id        = get_current_blog_id();
			$site_cache_dir = trailingslashit( $value ) . 'site-' . $blog_id;

			if ( ! file_exists( $site_cache_dir ) ) {
				if ( ! wp_mkdir_p( $site_cache_dir ) ) {
					\add_settings_error(
						'wpavatar_cache',
						'cache_path_invalid',
						__( '无法创建站点缓存目录，请检查权限', 'wpavatar' ),
						'error'
					);
					return wpavatar_get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
				}
			}

			$index_file = $site_cache_dir . '/index.php';
			if ( ! file_exists( $index_file ) ) {
				@file_put_contents( $index_file, '<?php // Silence is golden.' );
			}
		} else {
			$index_file = $value . 'index.php';
			if ( ! file_exists( $index_file ) ) {
				@file_put_contents( $index_file, '<?php // Silence is golden.' );
			}
		}

		if ( class_exists( __NAMESPACE__ . '\\Cache', false ) ) {
			Cache::invalidate_stats_cache( is_multisite() );
		}

		return $value;
	}

	/**
	 * Determine whether the current admin screen belongs to WPAvatar
	 * (standalone Settings, WPCY-nested submenu, or Multisite Network Admin).
	 *
	 * @param string $hook Current admin hook suffix.
	 * @return bool
	 */
	public static function is_plugin_admin_screen( $hook ) {
		$hook = (string) $hook;
		$slugs = array(
			SuiteIntegration::SETTINGS_SLUG,
			SuiteIntegration::NETWORK_SETTINGS_SLUG,
		);

		foreach ( $slugs as $slug ) {
			if ( 'settings_page_' . $slug === $hook || 'toplevel_page_' . $slug === $hook ) {
				return true;
			}
			$suffix = '_page_' . $slug;
			if ( strlen( $hook ) >= strlen( $suffix ) && substr( $hook, -strlen( $suffix ) ) === $suffix ) {
				return true;
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only asset scoping check.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		return in_array( $page, $slugs, true );
	}

	/**
	 * Enqueue wenpai-admin-ui kit and WPAvatar admin CSS/JS strictly on WPAvatar screens.
	 *
	 * @param string $hook Current admin hook suffix.
	 * @return void
	 */
	public static function enqueue_assets( $hook ) {
		if ( ! self::is_plugin_admin_screen( $hook ) ) {
			return;
		}

		$style_deps  = array();
		$script_deps = array();

		if ( class_exists( 'Wenpai_Admin_Loader', false ) ) {
			\Wenpai_Admin_Loader::enqueue(
				array(
					'full' => true,
					'body' => 'wpavatar-admin',
				)
			);
			$style_deps[]  = \Wenpai_Admin_Loader::STYLE_HANDLE;
			$script_deps[] = \Wenpai_Admin_Loader::SCRIPT_HANDLE;
		}

		wp_enqueue_style(
			'wpavatar-admin',
			WPAVATAR_PLUGIN_URL . 'assets/css/wpavatar-admin.css',
			$style_deps,
			WPAVATAR_VERSION
		);

		wp_enqueue_script(
			'wpavatar-admin',
			WPAVATAR_PLUGIN_URL . 'assets/js/wpavatar-admin.js',
			$script_deps,
			WPAVATAR_VERSION,
			true
		);

		$is_network = function_exists( 'is_network_admin' ) && is_network_admin();
		$snap       = SuiteIntegration::runtime_snapshot();

		wp_localize_script(
			'wpavatar-admin',
			'wpavatarAdmin',
			array(
				'nonce'          => wp_create_nonce( 'wpavatar_admin_nonce' ),
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'assetsUrl'      => WPAVATAR_PLUGIN_URL . 'assets/images/',
				'cdnDomain'       => $snap['active_host'],
				'cravatarEnabled' => $snap['cravatar_enabled'],
				'cacheEnabled'    => $snap['cache_enabled'],
				'cacheWritable'   => $snap['cache_writable'],
				'cacheCount'      => $snap['cache_files'],
				'timeout'         => $snap['timeout_seconds'],
				'fallbackEnabled' => $snap['fallback_enabled'],
				'fallbackLabel'   => $snap['fallback_label'],
				'isNetworkAdmin'  => $is_network,
				'l10n'            => array(
					'checking'               => __( '检测中…', 'wpavatar' ),
					'purging'                => __( '清空中…', 'wpavatar' ),
					'requestFailed'          => __( '请求失败，请检查网络连接后重试', 'wpavatar' ),
					'copiedUrl'              => __( '已复制当前解析地址', 'wpavatar' ),
					'copyFailed'             => __( '复制失败，请手动选中解析地址复制', 'wpavatar' ),
					'copyUnavailable'        => __( '当前未生成可复制的解析地址', 'wpavatar' ),
					'restoreResolve'         => __( '恢复解析', 'wpavatar' ),
					'simTimeout'             => __( '模拟超时', 'wpavatar' ),
					'unitCount'              => __( '张', 'wpavatar' ),
					'fallbackDirect'         => __( '已回退直连', 'wpavatar' ),
					'writableText'           => __( '目录可读写', 'wpavatar' ),
					'unwritableText'         => __( '目录不可写', 'wpavatar' ),
					'statusOk'               => __( '可读写', 'wpavatar' ),
					'statusPending'          => __( '待预热', 'wpavatar' ),
					'statusBad'              => __( '不可写', 'wpavatar' ),
					'cravatarDisabledUrl'    => __( '未启用头像源替换（沿用 WordPress 默认头像服务）', 'wpavatar' ),
					'cravatarDisabledPolicy' => __( '头像源替换已停用 · 前台沿用站点默认头像服务', 'wpavatar' ),
					'fallbackDisabledPolicy' => __( '未开启本地兜底 · 源站超时时将保持原生加载状态', 'wpavatar' ),
					'simFallbackPrefix'      => __( '源站加载异常时 · 浏览器自动切换本地兜底：', 'wpavatar' ),
					'cacheDisabledPolicy'    => __( '本地缓存已关闭 · 源站直连解析', 'wpavatar' ),
					'cacheUnwritablePolicy'  => __( '缓存目录不可写 · 已自动回退源站直连', 'wpavatar' ),
					'cacheEmptyPolicy'       => __( '源站直连解析 · 未命中时后台异步队列预热缓存', 'wpavatar' ),
					'cacheHitPolicy'         => __( '优先读取本地磁盘缓存（未命中时后台异步预热）', 'wpavatar' ),
				),
			)
		);
	}

	/**
	 * Render single-site settings page using shared modular views.
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation tab.
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'overview';
		AdminViews::render_page( $active_tab, false );
	}
}
