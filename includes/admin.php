<?php
namespace WPAvatar;

class Settings {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'display_notices' ) );
	}

	public static function add_admin_menu() {
		add_options_page(
			__( '文派头像设置', 'wpavatar' ),
			__( '头像', 'wpavatar' ),
			'manage_options',
			'wpavatar-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function register_settings() {
		register_setting(
			'wpavatar_basic',
			'wpavatar_enable_cravatar',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
		register_setting(
			'wpavatar_basic',
			'wpavatar_cdn_type',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_cdn_type',
			)
		);
		register_setting(
			'wpavatar_basic',
			'wpavatar_cravatar_route',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_cravatar_route',
			)
		);
		register_setting(
			'wpavatar_basic',
			'wpavatar_third_party_mirror',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_third_party_mirror',
			)
		);
		register_setting(
			'wpavatar_basic',
			'wpavatar_custom_cdn',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_custom_cdn',
			)
		);
		register_setting(
			'wpavatar_basic',
			'wpavatar_timeout',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_timeout',
			)
		);

		register_setting(
			'wpavatar_cache',
			'wpavatar_enable_cache',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
		register_setting(
			'wpavatar_cache',
			'wpavatar_cache_path',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_cache_path' ),
			)
		);
		register_setting(
			'wpavatar_cache',
			'wpavatar_cache_expire',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_cache_expire',
			)
		);

		register_setting(
			'wpavatar_advanced',
			'wpavatar_seo_alt',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		register_setting(
			'wpavatar_advanced',
			'wpavatar_fallback_mode',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
			)
		);
		register_setting(
			'wpavatar_advanced',
			'wpavatar_fallback_avatar',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_fallback_avatar',
			)
		);

		register_setting(
			'wpavatar_shortcodes',
			'wpavatar_shortcode_size',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_avatar_size',
			)
		);
		register_setting(
			'wpavatar_shortcodes',
			'wpavatar_shortcode_class',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_shortcode_class',
			)
		);
		register_setting(
			'wpavatar_shortcodes',
			'wpavatar_shortcode_shape',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'wpavatar_sanitize_shortcode_shape',
			)
		);

		register_setting(
			'wpavatar_marketing',
			'wpavatar_commenters_count',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_marketing_count',
			)
		);
		register_setting(
			'wpavatar_marketing',
			'wpavatar_commenters_size',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_marketing_size',
			)
		);
		register_setting(
			'wpavatar_marketing',
			'wpavatar_users_count',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_marketing_count',
			)
		);
		register_setting(
			'wpavatar_marketing',
			'wpavatar_users_size',
			array(
				'type'              => 'integer',
				'sanitize_callback' => 'wpavatar_sanitize_marketing_size',
			)
		);
	}

	public static function sanitize_cache_path( $value ) {
		$value = wpavatar_sanitize_cache_path( $value );

		if ( ! file_exists( $value ) ) {
			if ( ! wp_mkdir_p( $value ) ) {
				add_settings_error(
					'wpavatar_cache',
					'cache_path_invalid',
					__( '无法创建缓存目录，请检查权限', 'wpavatar' ),
					'error'
				);
				return get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
			}
		} elseif ( ! is_dir( $value ) ) {
			add_settings_error(
				'wpavatar_cache',
				'cache_path_invalid',
				__( '指定的路径不是有效目录', 'wpavatar' ),
				'error'
			);
			return get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
		} elseif ( ! wpavatar_is_writable_directory( $value ) ) {
			add_settings_error(
				'wpavatar_cache',
				'cache_path_invalid',
				__( '缓存目录不可写，请检查权限', 'wpavatar' ),
				'error'
			);
			return get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
		}

		// If multisite, ensure the site-specific cache directory exists
		if ( is_multisite() ) {
			$blog_id        = get_current_blog_id();
			$site_cache_dir = trailingslashit( $value ) . 'site-' . $blog_id;

			if ( ! file_exists( $site_cache_dir ) ) {
				if ( ! wp_mkdir_p( $site_cache_dir ) ) {
					add_settings_error(
						'wpavatar_cache',
						'cache_path_invalid',
						__( '无法创建站点缓存目录，请检查权限', 'wpavatar' ),
						'error'
					);
					return get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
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

		return $value;
	}

	public static function enqueue_assets( $hook ) {
		if ( $hook !== 'settings_page_wpavatar-settings' ) {
			return;
		}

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
				'cache_path'       => wpavatar_get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR ),
				'plugin_url'       => WPAVATAR_PLUGIN_URL,
				'assets_url'       => WPAVATAR_PLUGIN_URL . 'assets/',
				'is_network_admin' => '0',
				'is_multisite'     => is_multisite() ? '1' : '0',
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
			)
		);
	}

	public static function display_notices() {
		settings_errors( 'wpavatar_basic' );
		settings_errors( 'wpavatar_cache' );
		settings_errors( 'wpavatar_advanced' );
		settings_errors( 'wpavatar_shortcodes' );
		settings_errors( 'wpavatar_marketing' );
	}

	public static function render_settings_page() {
		// 检查多站点网络控制
		if ( is_multisite() ) {
			$network_enabled            = get_site_option( 'wpavatar_network_enabled', 1 );
			$network_enforce            = get_site_option( 'wpavatar_network_enforce', 0 );
			$network_controlled_options = get_site_option( 'wpavatar_network_controlled_options', array() );

			if ( ! is_array( $network_controlled_options ) ) {
				$network_controlled_options = explode( ',', $network_controlled_options );
			}
		}

		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'basic';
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

			<div id="wpavatar-status" class="notice" style="display:none; margin-top: 10px;"></div>
			<div class="wpavatar-card">
			<div class="wpavatar-tabs-wrapper">
				<div class="wpavatar-sync-tabs">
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
				</div>
			</div>

			<?php
			require __DIR__ . '/admin-views/tabs-basic-advanced.php';
			require __DIR__ . '/admin-views/tabs-shortcodes-marketing.php';
			?>
		<?php
	}
}
