<?php
/**
 * Enhanced Network Integration for WPAvatar
 *
 * This file provides multisite support for the WPAvatar plugin,
 * allowing for network-wide settings management.
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

/**
 * Class to handle multisite network functionality
 */
require_once __DIR__ . '/multisite-actions-trait.php';

class Network {
	use NetworkActionsTrait;

	/**
	 * Default network controlled options
	 */
	private static $default_controlled_options = array(
		'wpavatar_enable_cravatar',
		'wpavatar_cdn_type',
		'wpavatar_cravatar_route',
		'wpavatar_third_party_mirror',
		'wpavatar_custom_cdn',
	);

	/**
	 * Initialize network functionality
	 */
	public static function init() {
		// Register network settings when in network admin
		if ( is_network_admin() ) {
			add_action( 'network_admin_menu', array( __CLASS__, 'add_network_menu' ) );
			add_action( 'network_admin_edit_wpavatar_network_settings', array( __CLASS__, 'save_network_settings' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'network_admin_scripts' ) );
		}

		// Add network settings link in network plugins list
		add_filter( 'network_admin_plugin_action_links_wpavatar/wpavatar.php', array( __CLASS__, 'add_network_action_links' ) );

		// Add notice in site admin settings when network managed
		if ( is_multisite() && get_site_option( 'wpavatar_network_enabled', 1 ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'network_managed_notice' ) );
			add_action( 'admin_menu', array( __CLASS__, 'maybe_remove_site_menu' ), 999 );
		}

		// Hook for new blog creation
		add_action( 'wp_initialize_site', array( __CLASS__, 'new_site_created' ), 100, 2 );
	}

	/**
	 * Handle creation of new blog in multisite
	 */
	public static function new_site_created( $new_site, $args = array() ) {
		$blog_id = $new_site instanceof \WP_Site ? (int) $new_site->blog_id : absint( $new_site );
		if ( $blog_id > 0 && get_site_option( 'wpavatar_network_enabled', 1 ) ) {
			// Create cache directory for the new site
			$cache_path     = wpavatar_sanitize_cache_path( get_site_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR ) );
			$site_cache_dir = trailingslashit( $cache_path ) . 'site-' . $blog_id;

			if ( ! file_exists( $site_cache_dir ) ) {
				wp_mkdir_p( $site_cache_dir );

				// Create index.php to prevent directory listing
				$index_file = $site_cache_dir . '/index.php';
				if ( ! file_exists( $index_file ) ) {
					@file_put_contents( $index_file, '<?php // Silence is golden.' );
				}
			}

			// If network settings are enforced, copy relevant settings to the new site
			if ( get_site_option( 'wpavatar_network_enforce', 0 ) ) {
				switch_to_blog( $blog_id );

				// Apply all network settings to the new site
				$options_to_copy = array(
					'wpavatar_enable_cravatar',
					'wpavatar_cdn_type',
					'wpavatar_cravatar_route',
					'wpavatar_third_party_mirror',
					'wpavatar_custom_cdn',
					'wpavatar_timeout',
					'wpavatar_enable_cache',
					'wpavatar_cache_path',
					'wpavatar_cache_expire',
					'wpavatar_seo_alt',
					'wpavatar_fallback_mode',
					'wpavatar_fallback_avatar',
					'wpavatar_shortcode_size',
					'wpavatar_shortcode_class',
					'wpavatar_shortcode_shape',
					// 添加营销组件选项
					'wpavatar_commenters_count',
					'wpavatar_commenters_size',
					'wpavatar_users_count',
					'wpavatar_users_size',
				);

				foreach ( $options_to_copy as $option ) {
					$network_value = wpavatar_sanitize_option_value( $option, get_site_option( $option ) );
					if ( null !== $network_value ) {
						update_option( $option, $network_value );
					}
				}

				restore_current_blog();
			}
		}
	}

	/**
	 * Add network admin scripts and styles
	 */
	public static function network_admin_scripts( $hook ) {
		if ( $hook !== 'settings_page_wpavatar-network' ) {
			return;
		}

		// Enqueue the same scripts and styles as the regular admin page
		wp_enqueue_style(
			'wpavatar-admin',
			WPAVATAR_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			WPAVATAR_VERSION
		);

		wp_enqueue_script(
			'wpavatar-admin',
			WPAVATAR_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			WPAVATAR_VERSION,
			true
		);

		wp_localize_script(
			'wpavatar-admin',
			'wpavatar',
			array(
				'nonce'            => wp_create_nonce( 'wpavatar_admin_nonce' ),
				'ajaxurl'          => admin_url( 'admin-ajax.php' ),
				'cache_path'       => wpavatar_sanitize_cache_path( get_site_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR ) ),
				'plugin_url'       => WPAVATAR_PLUGIN_URL,
				'assets_url'       => WPAVATAR_PLUGIN_URL . 'assets/',
				'is_network_admin' => is_network_admin() ? '1' : '0',
			)
		);

		wp_localize_script(
			'wpavatar-admin',
			'wpavatar_l10n',
			array(
				'checking'         => __( '检查中...', 'wpavatar' ),
				'checking_status'  => __( '正在检查缓存状态...', 'wpavatar' ),
				'check_failed'     => __( '检查失败，请重试', 'wpavatar' ),
				'request_failed'   => __( '请求失败，请检查网络连接', 'wpavatar' ),
				'check_cache'      => __( '检查缓存状态', 'wpavatar' ),
				'confirm_purge'    => __( '确定要清空所有缓存头像吗？此操作无法撤销。', 'wpavatar' ),
				'purging'          => __( '清空中...', 'wpavatar' ),
				'purging_cache'    => __( '正在清空缓存...', 'wpavatar' ),
				'purge_failed'     => __( '清空失败，请重试', 'wpavatar' ),
				'purge_cache'      => __( '清空缓存', 'wpavatar' ),
				'enter_custom_cdn' => __( '请输入自定义CDN域名', 'wpavatar' ),
				'enter_cache_path' => __( '请输入缓存目录路径', 'wpavatar' ),
				'settings_saved'   => __( '设置已成功保存。', 'wpavatar' ),
				'confirm_import'   => __( '确定要从所选站点导入设置吗？此操作将覆盖当前的网络设置。', 'wpavatar' ),
				'confirm_reset'    => __( '确定要重置所有控制选项吗？该操作会将所有站点恢复为各自的设置。', 'wpavatar' ),
			)
		);
	}

	/**
	 * Add network menu
	 */
	public static function add_network_menu() {
		add_submenu_page(
			'settings.php',
			__( 'WPAvatar网络设置', 'wpavatar' ),
			__( 'WPAvatar', 'wpavatar' ),
			'manage_network_options',
			'wpavatar-network',
			array( __CLASS__, 'render_network_page' )
		);
	}

	/**
	 * Add network action links
	 */
	public static function add_network_action_links( $links ) {
		$settings_link = '<a href="' . network_admin_url( 'settings.php?page=wpavatar-network' ) . '">' . __( '网络设置', 'wpavatar' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Display network managed notice on site-level settings
	 */
	public static function network_managed_notice() {
		$screen = get_current_screen();
		if ( ! $screen || $screen->id !== 'settings_page_wpavatar-settings' ) {
			return;
		}

		$network_controlled_options = get_site_option( 'wpavatar_network_controlled_options', self::$default_controlled_options );
		if ( ! is_array( $network_controlled_options ) ) {
			$network_controlled_options = explode( ',', $network_controlled_options );
		}

		$controlled_count = count( $network_controlled_options );
		$option_count     = 15; // Approximate total number of WPAvatar options

		if ( get_site_option( 'wpavatar_network_enforce', 0 ) ) {
			echo '<div class="notice notice-warning"><p>' .
				esc_html__( 'WPAvatar 插件正由网络管理员强制管理。所有设置将使用网络级别配置，任何更改将被忽略。如有疑问请联系网络管理员。', 'wpavatar' ) .
				'</p></div>';
		} elseif ( $controlled_count > 0 ) {
			echo '<div class="notice notice-info"><p>' .
				esc_html(
					sprintf(
						/* translators: %d: Number of settings controlled by the network administrator. */
						__( 'WPAvatar 插件的 %d 项设置由网络管理员控制。这些设置的更改将不会生效。', 'wpavatar' ),
						$controlled_count
					)
				) .
				'</p></div>';
		}
	}

	/**
	 * Maybe remove site menu if network settings enforced
	 */
	public static function maybe_remove_site_menu() {
		// If network settings completely override site settings
		if ( get_site_option( 'wpavatar_network_enforce', 0 ) ) {
			remove_submenu_page( 'options-general.php', 'wpavatar-settings' );
		}
	}

	/**
	 * Render network settings page
	 */
	public static function render_network_page() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( '您没有足够权限访问此页面。', 'wpavatar' ) );
		}

		// Display update message if settings were just updated
		if ( isset( $_GET['updated'] ) && 'true' === sanitize_key( wp_unslash( $_GET['updated'] ) ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' .
				esc_html__( '网络设置已保存。', 'wpavatar' ) .
				'</p></div>';
		}

		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'network';

		?>
		<div class="wrap wpavatar-settings">
			<h1><?php esc_html_e( '文派头像设置', 'wpavatar' ); ?>
				<span style="font-size: 13px; padding-left: 10px;">
					<?php
					/* translators: %s: Current plugin version. */
					printf( esc_html__( '版本: %s', 'wpavatar' ), esc_html( WPAVATAR_VERSION ) );
					?>
				</span>
				<a href="https://wpavatar.com/document/" target="_blank" class="button button-secondary" style="margin-left: 10px;"><?php esc_html_e( '文档', 'wpavatar' ); ?></a>
				<a href="https://cravatar.com/forums/" target="_blank" class="button button-secondary"><?php esc_html_e( '支持', 'wpavatar' ); ?></a>
			</h1>

			<div id="wpavatar-status" class="notice" style="display:none; margin-top: 10px; padding: 8px 12px;"></div>

			<!-- Add tabs for each section -->
			<div class="wpavatar-card">
				<div class="wpavatar-tabs-wrapper">
					<div class="wpavatar-sync-tabs">
						<button type="button" class="wpavatar-tab <?php echo $active_tab === 'network' ? 'active' : ''; ?>" data-tab="network">
							<?php esc_html_e( '网络管理', 'wpavatar' ); ?>
						</button>
						<button type="button" class="wpavatar-tab <?php echo $active_tab === 'basic' ? 'active' : ''; ?>" data-tab="basic">
							<?php esc_html_e( '基础设置', 'wpavatar' ); ?>
						</button>
						<button type="button" class="wpavatar-tab <?php echo $active_tab === 'cache' ? 'active' : ''; ?>" data-tab="cache">
							<?php esc_html_e( '缓存控制', 'wpavatar' ); ?>
						</button>
						<button type="button" class="wpavatar-tab <?php echo $active_tab === 'advanced' ? 'active' : ''; ?>" data-tab="advanced">
							<?php esc_html_e( '高级设置', 'wpavatar' ); ?>
						</button>
						<button type="button" class="wpavatar-tab <?php echo $active_tab === 'shortcodes' ? 'active' : ''; ?>" data-tab="shortcodes">
							<?php esc_html_e( '头像简码', 'wpavatar' ); ?>
						</button>
						<button type="button" class="wpavatar-tab <?php echo $active_tab === 'marketing' ? 'active' : ''; ?>" data-tab="marketing">
							<?php esc_html_e( '营销组件', 'wpavatar' ); ?>
						</button>
						<button type="button" class="wpavatar-tab <?php echo $active_tab === 'tools' ? 'active' : ''; ?>" data-tab="tools">
							<?php esc_html_e( '实用工具', 'wpavatar' ); ?>
						</button>
					</div>
				</div>

				<?php
				require __DIR__ . '/multisite-views/tabs-network-basic-cache.php';
				require __DIR__ . '/multisite-views/tabs-advanced-shortcodes-marketing.php';
				require __DIR__ . '/multisite-views/tab-tools-footer.php';
				?>
		<?php
	}

}

// Add actions for tools
add_action( 'network_admin_edit_wpavatar_import_site_settings', array( '\WPAvatar\Network', 'import_site_settings' ) );
add_action( 'network_admin_edit_wpavatar_apply_to_all_sites', array( '\WPAvatar\Network', 'apply_to_all_sites' ) );
