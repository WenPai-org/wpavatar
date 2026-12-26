<?php
/**
 * Multisite bulk sync and site settings import handlers for WPAvatar.
 *
 * @package WPAvatar
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

/**
 * Provides import_site_settings() and apply_to_all_sites() for Network.
 */
trait MultisiteSyncTrait {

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
	 * Apply network defaults (all or locked-only) to subsites and clean subsite override stores.
	 *
	 * @return void
	 */
	public static function apply_to_all_sites() {
		if ( ! current_user_can( 'manage_network_options' ) ) {
			wp_die( esc_html__( '权限不足。', 'wpavatar' ) );
			return;
		}

		check_admin_referer( 'wpavatar_apply_to_all_sites' );

		$confirmed = isset( $_POST['wpavatar_confirm_apply_all'] )
			&& '1' === sanitize_text_field( wp_unslash( (string) $_POST['wpavatar_confirm_apply_all'] ) );
		if ( ! $confirmed ) {
			if ( class_exists( __NAMESPACE__ . '\\MultisiteUI', false ) ) {
				MultisiteUI::push_network_errors( array( __( '请先勾选风险确认框后再执行全网同步。', 'wpavatar' ) ) );
			}
			wp_safe_redirect( SuiteIntegration::network_settings_url( array( 'tab' => 'network', 'net_error' => '1' ) ) );
			exit;
		}

		$scope    = isset( $_POST['wpavatar_sync_scope'] ) ? sanitize_key( wp_unslash( (string) $_POST['wpavatar_sync_scope'] ) ) : 'all';
		$defaults = class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ? MultisiteStore::defaults() : array();

		if ( 'locked' === $scope ) {
			$target_options = class_exists( __NAMESPACE__ . '\\MultisiteStore', false )
				? MultisiteStore::get_locked_keys()
				: (array) get_site_option( 'wpavatar_network_controlled_options', self::$default_controlled_options );
			if ( empty( $target_options ) ) {
				if ( class_exists( __NAMESPACE__ . '\\MultisiteUI', false ) ) {
					MultisiteUI::push_network_errors( array( __( '当前未勾选任何锁定配置项，未向子站写入参数。', 'wpavatar' ) ) );
				}
				wp_safe_redirect( SuiteIntegration::network_settings_url( array( 'tab' => 'network', 'net_error' => '1' ) ) );
				exit;
			}
		} else {
			$scope          = 'all';
			$target_options = ! empty( $defaults ) ? array_keys( $defaults ) : self::$all_network_options;
		}

		$store   = class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ? MultisiteStore::store() : null;
		$net_raw = null !== $store ? $store->read_raw( true ) : array();
		$payload = array();
		foreach ( $target_options as $option ) {
			$raw = array_key_exists( $option, $net_raw ) ? $net_raw[ $option ] : get_site_option( $option, false );
			if ( false === $raw && array_key_exists( $option, $defaults ) ) {
				$raw = $defaults[ $option ];
			}
			if ( false === $raw ) {
				continue;
			}
			$sanitized = wpavatar_sanitize_option_value( $option, $raw );
			if ( null !== $sanitized ) {
				$payload[ $option ] = $sanitized;
			}
		}

		$sites       = get_sites( array( 'number' => 500 ) );
		$raw_total   = get_sites( array( 'count' => true ) );
		$total_sites = is_numeric( $raw_total ) ? (int) $raw_total : count( $sites );
		$cache_base  = wpavatar_sanitize_cache_path( get_site_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR ) );

		foreach ( $sites as $site ) {
			switch_to_blog( (int) $site->blog_id );

			foreach ( $payload as $option => $network_value ) {
				update_option( $option, $network_value );
			}

			if ( class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ) {
				if ( 'all' === $scope ) {
					delete_option( MultisiteStore::STORE_OPTION );
				} else {
					$sub_store = get_option( MultisiteStore::STORE_OPTION, array() );
					if ( is_array( $sub_store ) && ! empty( $sub_store ) ) {
						foreach ( array_keys( $payload ) as $synced_key ) {
							unset( $sub_store[ $synced_key ] );
						}
						if ( empty( $sub_store ) ) {
							delete_option( MultisiteStore::STORE_OPTION );
						} else {
							update_option( MultisiteStore::STORE_OPTION, $sub_store, false );
						}
					}
				}
			}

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

		$redirect_q = array(
			'tab'          => 'network',
			'applied'      => 'true',
			'synced_sites' => (string) count( $sites ),
			'synced_keys'  => (string) count( $payload ),
		);
		if ( $total_sites > count( $sites ) ) {
			$redirect_q['truncated']   = '1';
			$redirect_q['total_sites'] = (string) $total_sites;
		}

		wp_safe_redirect( SuiteIntegration::network_settings_url( $redirect_q ) );
		exit;
	}
}
