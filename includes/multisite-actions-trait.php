<?php
namespace WPAvatar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait NetworkActionsTrait {
	/**
	 * Save network settings
	 */
	public static function save_network_settings() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( '您没有足够权限修改这些设置。', 'wpavatar' ) );
			return;
		}

		// Verify nonce
		check_admin_referer( 'wpavatar_network_settings' );

		// Get the current tab
		$current_tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';

		// Process network management settings
		if ( $current_tab === 'network' ) {
			// Network management settings
			update_site_option( 'wpavatar_network_enabled', isset( $_POST['wpavatar_network_enabled'] ) ? 1 : 0 );
			update_site_option( 'wpavatar_network_enforce', isset( $_POST['wpavatar_network_enforce'] ) ? 1 : 0 );

			// Network controlled options
			$controlled_options         = isset( $_POST['wpavatar_network_controlled_options'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['wpavatar_network_controlled_options'] ) ) : array();
			$allowed_controlled_options = array(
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
			$controlled_options         = array_values( array_intersect( $allowed_controlled_options, array_map( 'sanitize_key', $controlled_options ) ) );
			update_site_option( 'wpavatar_network_controlled_options', $controlled_options );
		}

		// Process basic settings
		if ( $current_tab === 'basic' ) {
			update_site_option( 'wpavatar_enable_cravatar', isset( $_POST['wpavatar_enable_cravatar'] ) ? 1 : 0 );
			update_site_option( 'wpavatar_cdn_type', wpavatar_sanitize_cdn_type( sanitize_key( wp_unslash( $_POST['wpavatar_cdn_type'] ?? 'cravatar_route' ) ) ) );
			update_site_option( 'wpavatar_cravatar_route', wpavatar_sanitize_cravatar_route( sanitize_text_field( wp_unslash( $_POST['wpavatar_cravatar_route'] ?? 'cravatar.com' ) ) ) );
			update_site_option( 'wpavatar_third_party_mirror', wpavatar_sanitize_third_party_mirror( sanitize_text_field( wp_unslash( $_POST['wpavatar_third_party_mirror'] ?? 'weavatar.com' ) ) ) );
			update_site_option( 'wpavatar_custom_cdn', wpavatar_sanitize_custom_cdn( sanitize_text_field( wp_unslash( $_POST['wpavatar_custom_cdn'] ?? '' ) ) ) );
			update_site_option( 'wpavatar_timeout', wpavatar_sanitize_timeout( absint( wp_unslash( $_POST['wpavatar_timeout'] ?? 5 ) ) ) );
		}

		// Process cache settings
		if ( $current_tab === 'cache' ) {
			update_site_option( 'wpavatar_enable_cache', isset( $_POST['wpavatar_enable_cache'] ) ? 1 : 0 );

			// Sanitize cache path
			$cache_path = wpavatar_sanitize_cache_path( sanitize_text_field( wp_unslash( $_POST['wpavatar_cache_path'] ?? WPAVATAR_CACHE_DIR ) ) );
			$cache_path = rtrim( $cache_path, '/\\' ) . '/';

			if ( ! preg_match( '~^(?:/|\\\\|[a-zA-Z]:)~', $cache_path ) ) {
				$cache_path = WP_CONTENT_DIR . '/' . ltrim( $cache_path, '/\\' );
			}

			if ( ! file_exists( $cache_path ) ) {
				if ( ! wp_mkdir_p( $cache_path ) ) {
					add_settings_error(
						'wpavatar_cache',
						'cache_path_invalid',
						__( '无法创建缓存目录，请检查权限', 'wpavatar' ),
						'error'
					);
				}
			} elseif ( ! is_dir( $cache_path ) ) {
				add_settings_error(
					'wpavatar_cache',
					'cache_path_invalid',
					__( '指定的路径不是有效目录', 'wpavatar' ),
					'error'
				);
			} elseif ( ! wpavatar_is_writable_directory( $cache_path ) ) {
				add_settings_error(
					'wpavatar_cache',
					'cache_path_invalid',
					__( '缓存目录不可写，请检查权限', 'wpavatar' ),
					'error'
				);
			} else {
				update_site_option( 'wpavatar_cache_path', $cache_path );
			}

			update_site_option( 'wpavatar_cache_expire', wpavatar_sanitize_cache_expire( absint( wp_unslash( $_POST['wpavatar_cache_expire'] ?? 15 ) ) ) );
		}

		// Process advanced settings
		if ( $current_tab === 'advanced' ) {
			update_site_option( 'wpavatar_seo_alt', sanitize_text_field( wp_unslash( $_POST['wpavatar_seo_alt'] ?? '%s的头像' ) ) );
			update_site_option( 'wpavatar_fallback_mode', isset( $_POST['wpavatar_fallback_mode'] ) ? 1 : 0 );
			update_site_option( 'wpavatar_fallback_avatar', wpavatar_sanitize_fallback_avatar( sanitize_key( wp_unslash( $_POST['wpavatar_fallback_avatar'] ?? 'default' ) ) ) );
		}

		// Process shortcode settings
		if ( $current_tab === 'shortcodes' ) {
			update_site_option( 'wpavatar_shortcode_size', wpavatar_sanitize_avatar_size( absint( wp_unslash( $_POST['wpavatar_shortcode_size'] ?? 96 ) ) ) );
			update_site_option( 'wpavatar_shortcode_class', wpavatar_sanitize_shortcode_class( sanitize_text_field( wp_unslash( $_POST['wpavatar_shortcode_class'] ?? 'wpavatar' ) ) ) );
			update_site_option( 'wpavatar_shortcode_shape', wpavatar_sanitize_shortcode_shape( sanitize_key( wp_unslash( $_POST['wpavatar_shortcode_shape'] ?? 'square' ) ) ) );
		}

		// Process marketing settings
		if ( $current_tab === 'marketing' ) {
			update_site_option( 'wpavatar_commenters_count', wpavatar_sanitize_marketing_count( absint( wp_unslash( $_POST['wpavatar_commenters_count'] ?? 15 ) ) ) );
			update_site_option( 'wpavatar_commenters_size', wpavatar_sanitize_marketing_size( absint( wp_unslash( $_POST['wpavatar_commenters_size'] ?? 45 ) ) ) );
			update_site_option( 'wpavatar_users_count', wpavatar_sanitize_marketing_count( absint( wp_unslash( $_POST['wpavatar_users_count'] ?? 15 ) ) ) );
			update_site_option( 'wpavatar_users_size', wpavatar_sanitize_marketing_size( absint( wp_unslash( $_POST['wpavatar_users_size'] ?? 40 ) ) ) );
		}

		// Redirect back to the appropriate page with update message
		$redirect_url = add_query_arg(
			array(
				'page'    => 'wpavatar-network',
				'updated' => 'true',
			),
			network_admin_url( 'settings.php' )
		);

		// Add the tab if it exists
		if ( ! empty( $current_tab ) ) {
			$redirect_url = add_query_arg( 'tab', $current_tab, $redirect_url );
		}

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Import settings from a site to network settings
	 */
	public static function import_site_settings() {
		if ( ! isset( $_POST['import_blog_id'] ) || ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( '无效的请求或权限不足。', 'wpavatar' ) );
			return;
		}

		check_admin_referer( 'wpavatar_import_site_settings' );

		$blog_id = absint( wp_unslash( $_POST['import_blog_id'] ) );
		if ( $blog_id <= 0 || ! get_site( $blog_id ) ) {
			wp_die( esc_html__( '无效的站点ID。', 'wpavatar' ) );
			return;
		}

		// Switch to the selected blog to get its settings
		switch_to_blog( $blog_id );

		// List of all options we want to import
		$options_to_import = array(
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

		// Copy options from site to network
		foreach ( $options_to_import as $option ) {
			$value = get_option( $option );
			if ( false !== $value ) {
				$value = wpavatar_sanitize_option_value( $option, $value );
				if ( null !== $value ) {
					update_site_option( $option, $value );
				}
			}
		}

		restore_current_blog();

		// Redirect back with success message
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => 'wpavatar-network',
					'tab'      => 'tools',
					'imported' => 'true',
				),
				network_admin_url( 'settings.php' )
			)
		);

		exit;
	}

	/**
	 * Apply network settings to all sites
	 */
	public static function apply_to_all_sites() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( '权限不足。', 'wpavatar' ) );
			return;
		}

		check_admin_referer( 'wpavatar_apply_to_all_sites' );

		// Get list of all sites
		$sites = get_sites( array( 'number' => 500 ) ); // Limit to 500 sites for performance

		// Get network-controlled options
		$controlled_options = get_site_option( 'wpavatar_network_controlled_options', self::$default_controlled_options );
		if ( ! is_array( $controlled_options ) ) {
			$controlled_options = explode( ',', $controlled_options );
		}

		// Apply settings to each site
		foreach ( $sites as $site ) {
			switch_to_blog( (int) $site->blog_id );

			// Apply all options in the controlled list
			foreach ( $controlled_options as $option ) {
				$network_value = get_site_option( $option );
				if ( false !== $network_value ) {
					$network_value = wpavatar_sanitize_option_value( $option, $network_value );
					if ( null !== $network_value ) {
						update_option( $option, $network_value );
					}
				}
			}

			// 确保也应用营销组件设置
			$marketing_options = array(
				'wpavatar_commenters_count',
				'wpavatar_commenters_size',
				'wpavatar_users_count',
				'wpavatar_users_size',
			);

			foreach ( $marketing_options as $option ) {
				if ( in_array( $option, $controlled_options, true ) ) {
					$network_value = get_site_option( $option );
					if ( false !== $network_value ) {
						$network_value = wpavatar_sanitize_option_value( $option, $network_value );
						if ( null !== $network_value ) {
							update_option( $option, $network_value );
						}
					}
				}
			}

			// Ensure site cache directory exists
			$cache_base     = wpavatar_sanitize_cache_path( get_site_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR ) );
			$site_cache_dir = trailingslashit( $cache_base ) . 'site-' . $site->blog_id;

			if ( ! file_exists( $site_cache_dir ) ) {
				wp_mkdir_p( $site_cache_dir );

				// Create index.php
				$index_file = $site_cache_dir . '/index.php';
				if ( ! file_exists( $index_file ) ) {
					@file_put_contents( $index_file, '<?php // Silence is golden.' );
				}
			}

			restore_current_blog();
		}

		// Redirect back with success message
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'wpavatar-network',
					'tab'     => 'tools',
					'applied' => 'true',
				),
				network_admin_url( 'settings.php' )
			)
		);

		exit;
	}
}
