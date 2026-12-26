<?php
/**
 * Multisite Network Integration for WPAvatar.
 *
 * Delegates all admin UI rendering to shared AdminViews modules while preserving
 * all wpavatar_* site_option keys and network_admin_edit_* POST handlers.
 *
 * @package WPAvatar
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

/**
 * Handles Multisite network governance, cache isolation, and bulk sync actions.
 */
class Network {

	/**
	 * Default network controlled options (excludes retired third-party mirror).
	 *
	 * @var string[]
	 */
	private static $default_controlled_options = array(
		'wpavatar_enable_cravatar',
		'wpavatar_cdn_type',
		'wpavatar_cravatar_route',
		'wpavatar_custom_cdn',
	);

	/**
	 * All options persisted in site_option (kept for network sync & backward compatibility).
	 *
	 * @var string[]
	 */
	private static $all_network_options = array(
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
		'wpavatar_commenters_count',
		'wpavatar_commenters_size',
		'wpavatar_users_count',
		'wpavatar_users_size',
	);

	/**
	 * Register multisite hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( is_network_admin() ) {
			add_action( 'network_admin_menu', array( __CLASS__, 'add_network_menu' ) );
			add_action( 'network_admin_edit_wpavatar_network_settings', array( __CLASS__, 'save_network_settings' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'network_admin_scripts' ) );
		}

		add_filter( 'network_admin_plugin_action_links_wpavatar/wpavatar.php', array( __CLASS__, 'add_network_action_links' ) );

		if ( is_multisite() ) {
			if ( class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ) {
				MultisiteStore::register_cleanup_hook();
			}
			add_action( 'admin_menu', array( __CLASS__, 'maybe_remove_site_menu' ), 999 );
		}

		add_action( 'wp_initialize_site', array( __CLASS__, 'new_site_created' ), 100, 2 );
	}

	/**
	 * Initialize cache directory and enforced settings when a new blog is created.
	 *
	 * @param \WP_Site|int $new_site New site object or ID.
	 * @param array        $args     Initialization arguments.
	 * @return void
	 */
	public static function new_site_created( $new_site, $args = array() ) {
		unset( $args );
		$blog_id = $new_site instanceof \WP_Site ? (int) $new_site->blog_id : absint( $new_site );
		if ( $blog_id <= 0 || ! get_site_option( 'wpavatar_network_enabled', 1 ) ) {
			return;
		}

		$cache_path     = wpavatar_sanitize_cache_path( get_site_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR ) );
		$site_cache_dir = trailingslashit( $cache_path ) . 'site-' . $blog_id;

		if ( ! file_exists( $site_cache_dir ) ) {
			wp_mkdir_p( $site_cache_dir );
			$index_file = $site_cache_dir . '/index.php';
			if ( ! file_exists( $index_file ) ) {
				@file_put_contents( $index_file, '<?php // Silence is golden.' );
			}
		}

		if ( get_site_option( 'wpavatar_network_enforce', 0 ) ) {
			switch_to_blog( $blog_id );
			foreach ( self::$all_network_options as $option ) {
				$raw = get_site_option( $option );
				if ( false === $raw ) {
					continue;
				}
				$network_value = wpavatar_sanitize_option_value( $option, $raw );
				if ( null !== $network_value ) {
					update_option( $option, $network_value );
				}
			}
			restore_current_blog();
		}
	}

	/**
	 * Delegate Network Admin asset enqueuing to Settings::enqueue_assets().
	 *
	 * @param string $hook Current admin hook suffix.
	 * @return void
	 */
	public static function network_admin_scripts( $hook ) {
		Settings::enqueue_assets( $hook );
	}

	/**
	 * Register Network Admin settings submenu via Wenpai_Admin_Menu::register().
	 *
	 * @return void
	 */
	public static function add_network_menu() {
		$display = SuiteIntegration::display();

		if ( class_exists( 'Wenpai_Admin_Menu', false ) ) {
			\Wenpai_Admin_Menu::register(
				array(
					'slug'       => SuiteIntegration::NETWORK_SETTINGS_SLUG,
					'label'      => $display['menu_label'],
					'title'      => $display['brand'],
					'capability' => 'manage_network_options',
					'network'    => true,
					'render'     => array( __CLASS__, 'render_network_page' ),
				)
			);
			return;
		}

		add_submenu_page(
			'settings.php',
			$display['brand'],
			$display['menu_label'],
			'manage_network_options',
			SuiteIntegration::NETWORK_SETTINGS_SLUG,
			array( __CLASS__, 'render_network_page' )
		);
	}

	/**
	 * Add Network Settings action link on Network Plugins list.
	 *
	 * @param array<int, string> $links Action links.
	 * @return array<int, string>
	 */
	public static function add_network_action_links( $links ) {
		$url           = SuiteIntegration::network_settings_url();
		$settings_link = '<a href="' . esc_url( $url ) . '">' . esc_html__( '网络设置', 'wpavatar' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Remove subsite settings menu when network enforcement is turned on.
	 *
	 * @return void
	 */
	public static function maybe_remove_site_menu() {
		$enforced = get_site_option( 'wpavatar_network_enabled', 1 ) && get_site_option( 'wpavatar_network_enforce', 0 );
		$hidden   = class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) && MultisiteStore::should_hide_subsite_menu();
		if ( $enforced || $hidden ) {
			remove_submenu_page( 'options-general.php', SuiteIntegration::SETTINGS_SLUG );
			remove_submenu_page( 'wpcy', SuiteIntegration::SETTINGS_SLUG );
		}
	}

	/**
	 * Render Network Admin page using shared modular AdminViews.
	 *
	 * @return void
	 */
	public static function render_network_page() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( '您没有足够权限访问此页面。', 'wpavatar' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab routing.
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'network';
		AdminViews::render_page( $active_tab, true );
	}

	/**
	 * Save network settings for modern (network / delivery / embeds) and legacy tab names.
	 *
	 * Preserves global `\add_settings_error` namespace qualification.
	 *
	 * @return void
	 */
	public static function save_network_settings() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( '您没有足够权限修改这些设置。', 'wpavatar' ) );
			return;
		}

		check_admin_referer( 'wpavatar_network_settings' );

		$current_tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( (string) $_POST['tab'] ) ) : 'network';

		if ( 'network' === $current_tab ) {
			update_site_option( 'wpavatar_network_enabled', ! empty( $_POST['wpavatar_network_enabled'] ) ? 1 : 0 );
			update_site_option( 'wpavatar_network_enforce', ! empty( $_POST['wpavatar_network_enforce'] ) ? 1 : 0 );

			$controlled_options = isset( $_POST['wpavatar_network_controlled_options'] )
				? array_map( 'sanitize_key', (array) wp_unslash( $_POST['wpavatar_network_controlled_options'] ) )
				: array();
			$controlled_options = array_values( array_intersect( self::$all_network_options, $controlled_options ) );
			if ( class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ) {
				MultisiteStore::set_locked_keys( $controlled_options );
				if ( isset( $_POST['_wenpai_hide_subsite_menu'] ) ) {
					$hide_raw  = sanitize_text_field( wp_unslash( (string) $_POST['_wenpai_hide_subsite_menu'] ) );
					$hide_menu = '' !== $hide_raw && '0' !== $hide_raw;
					MultisiteStore::set_subsite_menu_hidden( $hide_menu );
				}
			} else {
				update_site_option( 'wpavatar_network_controlled_options', $controlled_options );
			}
		}

		$net_values = array();
		if ( in_array( $current_tab, array( 'delivery', 'basic' ), true ) ) {
			$net_values['wpavatar_enable_cravatar'] = ! empty( $_POST['wpavatar_enable_cravatar'] ) ? 1 : 0;
			$net_values['wpavatar_cdn_type']        = wpavatar_sanitize_cdn_type( sanitize_key( wp_unslash( $_POST['wpavatar_cdn_type'] ?? 'cravatar_route' ) ) );
			$net_values['wpavatar_cravatar_route']  = wpavatar_sanitize_cravatar_route( sanitize_text_field( wp_unslash( $_POST['wpavatar_cravatar_route'] ?? 'cravatar.com' ) ) );
			$net_values['wpavatar_custom_cdn']      = wpavatar_sanitize_custom_cdn( sanitize_text_field( wp_unslash( $_POST['wpavatar_custom_cdn'] ?? '' ) ) );
			$net_values['wpavatar_timeout']         = wpavatar_sanitize_timeout( absint( wp_unslash( $_POST['wpavatar_timeout'] ?? 5 ) ) );
		}

		if ( in_array( $current_tab, array( 'delivery', 'cache' ), true ) ) {
			$net_values['wpavatar_enable_cache'] = ! empty( $_POST['wpavatar_enable_cache'] ) ? 1 : 0;

			$cache_path = wpavatar_sanitize_cache_path( sanitize_text_field( wp_unslash( $_POST['wpavatar_cache_path'] ?? WPAVATAR_CACHE_DIR ) ) );
			$cache_path = rtrim( $cache_path, '/\\' ) . '/';

			if ( ! preg_match( '~^(?:/|\\\\|[a-zA-Z]:)~', $cache_path ) ) {
				$cache_path = WP_CONTENT_DIR . '/' . ltrim( $cache_path, '/\\' );
			}

			if ( ! file_exists( $cache_path ) ) {
				if ( ! wp_mkdir_p( $cache_path ) ) {
					\add_settings_error(
						'wpavatar_cache',
						'cache_path_invalid',
						__( '无法创建缓存目录，请检查权限', 'wpavatar' ),
						'error'
					);
				} else {
					$net_values['wpavatar_cache_path'] = $cache_path;
				}
			} elseif ( ! is_dir( $cache_path ) ) {
				\add_settings_error(
					'wpavatar_cache',
					'cache_path_invalid',
					__( '指定的路径不是有效目录', 'wpavatar' ),
					'error'
				);
			} elseif ( ! wpavatar_is_writable_directory( $cache_path ) ) {
				\add_settings_error(
					'wpavatar_cache',
					'cache_path_invalid',
					__( '缓存目录不可写，请检查权限', 'wpavatar' ),
					'error'
				);
			} else {
				$net_values['wpavatar_cache_path'] = $cache_path;
			}

			$net_values['wpavatar_cache_expire'] = wpavatar_sanitize_cache_expire( absint( wp_unslash( $_POST['wpavatar_cache_expire'] ?? 7 ) ) );
		}

		if ( in_array( $current_tab, array( 'delivery', 'advanced' ), true ) ) {
			$net_values['wpavatar_seo_alt']         = sanitize_text_field( wp_unslash( $_POST['wpavatar_seo_alt'] ?? '%s的头像' ) );
			$net_values['wpavatar_fallback_mode']   = ! empty( $_POST['wpavatar_fallback_mode'] ) ? 1 : 0;
			$net_values['wpavatar_fallback_avatar'] = wpavatar_sanitize_fallback_avatar( sanitize_key( wp_unslash( $_POST['wpavatar_fallback_avatar'] ?? 'default' ) ) );
		}

		if ( in_array( $current_tab, array( 'embeds', 'shortcodes' ), true ) ) {
			$net_values['wpavatar_shortcode_size']  = wpavatar_sanitize_avatar_size( absint( wp_unslash( $_POST['wpavatar_shortcode_size'] ?? 96 ) ) );
			$net_values['wpavatar_shortcode_class'] = wpavatar_sanitize_shortcode_class( sanitize_text_field( wp_unslash( $_POST['wpavatar_shortcode_class'] ?? 'wpavatar' ) ) );
			$net_values['wpavatar_shortcode_shape'] = wpavatar_sanitize_shortcode_shape( sanitize_key( wp_unslash( $_POST['wpavatar_shortcode_shape'] ?? 'square' ) ) );
		}

		if ( in_array( $current_tab, array( 'embeds', 'marketing' ), true ) ) {
			$net_values['wpavatar_commenters_count'] = wpavatar_sanitize_marketing_count( absint( wp_unslash( $_POST['wpavatar_commenters_count'] ?? 15 ) ) );
			$net_values['wpavatar_commenters_size']  = wpavatar_sanitize_marketing_size( absint( wp_unslash( $_POST['wpavatar_commenters_size'] ?? 45 ) ) );
			$net_values['wpavatar_users_count']      = wpavatar_sanitize_marketing_count( absint( wp_unslash( $_POST['wpavatar_users_count'] ?? 15 ) ) );
			$net_values['wpavatar_users_size']       = wpavatar_sanitize_marketing_size( absint( wp_unslash( $_POST['wpavatar_users_size'] ?? 40 ) ) );
		}

		if ( ! empty( $net_values ) ) {
			if ( class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ) {
				MultisiteStore::save_network_values( $net_values );
			} else {
				foreach ( $net_values as $k => $v ) {
					update_site_option( $k, $v );
				}
			}
		}

		if ( isset( $_POST['_wenpai_lock_scope'] ) && class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ) {
			$lock_scope = sanitize_key( wp_unslash( (string) $_POST['_wenpai_lock_scope'] ) );
			$scope_keys = 'delivery' === $lock_scope
				? MultisiteStore::DELIVERY_LOCK_KEYS
				: ( 'embeds' === $lock_scope ? MultisiteStore::EMBEDS_LOCK_KEYS : array() );
			if ( ! empty( $scope_keys ) ) {
				$submitted = isset( $_POST['_wenpai_locked_keys'] )
					? array_map( 'sanitize_key', (array) wp_unslash( $_POST['_wenpai_locked_keys'] ) )
					: array();
				$scoped    = array_values( array_intersect( $scope_keys, $submitted ) );
				$other     = array_values( array_diff( MultisiteStore::get_locked_keys(), $scope_keys ) );
				MultisiteStore::set_locked_keys( array_merge( $other, $scoped ) );
			}
		}

		$redirect_tab = AdminViews::resolve_tab( $current_tab, true );
		$redirect_url = SuiteIntegration::network_settings_url(
			array(
				'tab'     => $redirect_tab,
				'updated' => 'true',
			)
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Import settings from a chosen subsite into network defaults.
	 *
	 * @return void
	 */
	public static function import_site_settings() {
		if ( ! isset( $_POST['import_blog_id'] ) || ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( '无效的请求或权限不足。', 'wpavatar' ) );
			return;
		}

		check_admin_referer( 'wpavatar_import_site_settings' );

		$blog_id = absint( wp_unslash( $_POST['import_blog_id'] ) );
		if ( $blog_id <= 0 || ! get_site( $blog_id ) ) {
			wp_die( esc_html__( '无效的站点编号。', 'wpavatar' ) );
			return;
		}

		switch_to_blog( $blog_id );
		$imported_values = array();
		foreach ( self::$all_network_options as $option ) {
			$value = get_option( $option );
			if ( false !== $value ) {
				$value = wpavatar_sanitize_option_value( $option, $value );
				if ( null !== $value ) {
					$imported_values[ $option ] = $value;
				}
			}
		}
		restore_current_blog();

		if ( ! empty( $imported_values ) ) {
			if ( class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ) {
				MultisiteStore::save_network_values( $imported_values );
			} else {
				foreach ( $imported_values as $k => $v ) {
					update_site_option( $k, $v );
				}
			}
		}

		wp_safe_redirect(
			SuiteIntegration::network_settings_url(
				array(
					'tab'      => 'network',
					'imported' => 'true',
				)
			)
		);
		exit;
	}

	/**
	 * Apply controlled network defaults to all sites in the network.
	 *
	 * @return void
	 */
	public static function apply_to_all_sites() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( '权限不足。', 'wpavatar' ) );
			return;
		}

		check_admin_referer( 'wpavatar_apply_to_all_sites' );

		$sites              = get_sites( array( 'number' => 500 ) );
		$controlled_options = get_site_option( 'wpavatar_network_controlled_options', self::$default_controlled_options );
		if ( ! is_array( $controlled_options ) ) {
			$controlled_options = array_filter( array_map( 'trim', explode( ',', (string) $controlled_options ) ) );
		}

		foreach ( $sites as $site ) {
			switch_to_blog( (int) $site->blog_id );

			foreach ( $controlled_options as $option ) {
				$network_value = get_site_option( $option );
				if ( false !== $network_value ) {
					$network_value = wpavatar_sanitize_option_value( $option, $network_value );
					if ( null !== $network_value ) {
						update_option( $option, $network_value );
					}
				}
			}

			$cache_base     = wpavatar_sanitize_cache_path( get_site_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR ) );
			$site_cache_dir = trailingslashit( $cache_base ) . 'site-' . (int) $site->blog_id;

			if ( ! file_exists( $site_cache_dir ) ) {
				wp_mkdir_p( $site_cache_dir );
				$index_file = $site_cache_dir . '/index.php';
				if ( ! file_exists( $index_file ) ) {
					@file_put_contents( $index_file, '<?php // Silence is golden.' );
				}
			}

			restore_current_blog();
		}

		wp_safe_redirect(
			SuiteIntegration::network_settings_url(
				array(
					'tab'     => 'network',
					'applied' => 'true',
				)
			)
		);
		exit;
	}
}

add_action( 'network_admin_edit_wpavatar_import_site_settings', array( '\WPAvatar\Network', 'import_site_settings' ) );
add_action( 'network_admin_edit_wpavatar_apply_to_all_sites', array( '\WPAvatar\Network', 'apply_to_all_sites' ) );
