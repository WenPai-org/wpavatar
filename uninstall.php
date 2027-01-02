<?php
/**
 * Uninstall cleanup for WPAvatar.
 *
 * Removes plugin options, transients, and scheduled cron events across single-site
 * and multisite installations without deleting user uploads outside plugin scope.
 *
 * @package WPAvatar
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! function_exists( 'wpavatar_delete_blog_transients' ) ) {
	/**
	 * Delete wpavatar_* transients for the current blog (and single-site site transients).
	 *
	 * @return void
	 */
	function wpavatar_delete_blog_transients() {
		if (
			! isset( $GLOBALS['wpdb'] )
			|| ! is_object( $GLOBALS['wpdb'] )
			|| empty( $GLOBALS['wpdb']->options )
			|| ! method_exists( $GLOBALS['wpdb'], 'prepare' )
			|| ! method_exists( $GLOBALS['wpdb'], 'esc_like' )
		) {
			return;
		}

		$wpdb                = $GLOBALS['wpdb'];
		$transient_like      = $wpdb->esc_like( '_transient_wpavatar_' ) . '%';
		$timeout_like        = $wpdb->esc_like( '_transient_timeout_wpavatar_' ) . '%';
		$site_transient_like = $wpdb->esc_like( '_site_transient_wpavatar_' ) . '%';
		$site_timeout_like   = $wpdb->esc_like( '_site_transient_timeout_wpavatar_' ) . '%';

		if ( method_exists( $wpdb, 'get_col' ) && function_exists( 'delete_transient' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup enumerates dynamic wpavatar_* transient keys.
			$wpavatar_rows = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
					$transient_like
				)
			);
			if ( is_array( $wpavatar_rows ) ) {
				$wpavatar_prefix_len = strlen( '_transient_' );
				foreach ( $wpavatar_rows as $wpavatar_key ) {
					$wpavatar_key = (string) $wpavatar_key;
					if ( 0 === strpos( $wpavatar_key, '_transient_wpavatar_' ) ) {
						delete_transient( substr( $wpavatar_key, $wpavatar_prefix_len ) );
					}
				}
			}
		}

		if ( ! is_multisite() && method_exists( $wpdb, 'get_col' ) && function_exists( 'delete_site_transient' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Single-site uninstall cleanup enumerates site transient keys stored in options.
			$wpavatar_site_rows = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
					$site_transient_like
				)
			);
			if ( is_array( $wpavatar_site_rows ) ) {
				$wpavatar_site_prefix_len = strlen( '_site_transient_' );
				foreach ( $wpavatar_site_rows as $wpavatar_site_key ) {
					$wpavatar_site_key = (string) $wpavatar_site_key;
					if ( 0 === strpos( $wpavatar_site_key, '_site_transient_wpavatar_' ) ) {
						delete_site_transient( substr( $wpavatar_site_key, $wpavatar_site_prefix_len ) );
					}
				}
			}
		}

		if ( method_exists( $wpdb, 'query' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall sweep for expired or orphaned wpavatar_* transient rows.
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
					$transient_like,
					$timeout_like,
					$site_transient_like,
					$site_timeout_like
				)
			);
		}
	}
}

if ( ! function_exists( 'wpavatar_delete_network_transients' ) ) {
	/**
	 * Delete network-level wpavatar_* site transients on multisite installations.
	 *
	 * @return void
	 */
	function wpavatar_delete_network_transients() {
		if (
			! isset( $GLOBALS['wpdb'] )
			|| ! is_object( $GLOBALS['wpdb'] )
			|| empty( $GLOBALS['wpdb']->sitemeta )
			|| ! method_exists( $GLOBALS['wpdb'], 'prepare' )
			|| ! method_exists( $GLOBALS['wpdb'], 'esc_like' )
		) {
			return;
		}

		$wpdb                = $GLOBALS['wpdb'];
		$site_transient_like = $wpdb->esc_like( '_site_transient_wpavatar_' ) . '%';
		$site_timeout_like   = $wpdb->esc_like( '_site_transient_timeout_wpavatar_' ) . '%';

		if ( method_exists( $wpdb, 'get_col' ) && function_exists( 'delete_site_transient' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Multisite uninstall cleanup enumerates dynamic wpavatar_* site transients.
			$wpavatar_meta_rows = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
					$site_transient_like
				)
			);
			if ( is_array( $wpavatar_meta_rows ) ) {
				$wpavatar_site_prefix_len = strlen( '_site_transient_' );
				foreach ( $wpavatar_meta_rows as $wpavatar_meta_key ) {
					$wpavatar_meta_key = (string) $wpavatar_meta_key;
					if ( 0 === strpos( $wpavatar_meta_key, '_site_transient_wpavatar_' ) ) {
						delete_site_transient( substr( $wpavatar_meta_key, $wpavatar_site_prefix_len ) );
					}
				}
			}
		}

		if ( method_exists( $wpdb, 'query' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Multisite uninstall sweep for expired or orphaned wpavatar_* site transient rows.
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
					$site_transient_like,
					$site_timeout_like
				)
			);
		}
	}
}

$wpavatar_site_options = array(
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
	'wpavatar_wpcy_synergy_sync',
	'wpavatar_shortcode_size',
	'wpavatar_shortcode_class',
	'wpavatar_shortcode_shape',
	'wpavatar_commenters_count',
	'wpavatar_commenters_size',
	'wpavatar_users_count',
	'wpavatar_users_size',
	'wpavatar_ms_store',
	'wpavatar_telemetry_opt_in',
	'_wpavatar_demo_backup',
	'_wpavatar_demo_state',
	'_wpavatar_demo_stats',
);

$wpavatar_network_only_options = array(
	'wpavatar_network_enabled',
	'wpavatar_network_enforce',
	'wpavatar_network_controlled_options',
	'wenpai_core_hide_subsite_menu_wpavatar',
);

foreach ( $wpavatar_site_options as $wpavatar_opt ) {
	delete_option( $wpavatar_opt );
}

wpavatar_delete_blog_transients();

if ( function_exists( 'delete_site_transient' ) ) {
	$wpavatar_plugin_key = 'wpavatar/wpavatar.php';
	$wpavatar_lat_key    = 'wenpai_upd_int_lat_' . substr( md5( $wpavatar_plugin_key ), 0, 16 );
	if ( function_exists( 'get_site_transient' ) ) {
		$wpavatar_latest = get_site_transient( $wpavatar_lat_key );
		if ( is_array( $wpavatar_latest ) && ! empty( $wpavatar_latest['package'] ) ) {
			delete_site_transient( 'wenpai_upd_int_' . substr( hash( 'sha256', $wpavatar_plugin_key . '|' . (string) $wpavatar_latest['package'] ), 0, 20 ) );
		}
	}
	delete_site_transient( $wpavatar_lat_key );
	delete_site_transient( 'wenpai_upd_neg_' . md5( $wpavatar_plugin_key ) );
	delete_site_transient( 'wenpai_upd_inf_' . md5( $wpavatar_plugin_key ) );
}

wp_clear_scheduled_hook( 'wpavatar_purge_cache' );
wp_clear_scheduled_hook( 'wpavatar_prewarm_cache_batch' );
wp_clear_scheduled_hook( 'wenpai_core_usage_beacon_wpavatar' );

if ( is_multisite() ) {
	foreach ( array_merge( $wpavatar_site_options, $wpavatar_network_only_options ) as $wpavatar_net_opt ) {
		delete_site_option( $wpavatar_net_opt );
	}

	wpavatar_delete_network_transients();

	if ( function_exists( 'get_sites' ) ) {
		$wpavatar_sites = get_sites(
			array(
				'fields' => 'ids',
				'number' => 500,
			)
		);
		foreach ( $wpavatar_sites as $wpavatar_blog_id ) {
			switch_to_blog( (int) $wpavatar_blog_id );
			foreach ( $wpavatar_site_options as $wpavatar_opt ) {
				delete_option( $wpavatar_opt );
			}
			wpavatar_delete_blog_transients();
			wp_clear_scheduled_hook( 'wpavatar_purge_cache' );
wp_clear_scheduled_hook( 'wpavatar_prewarm_cache_batch' );
wp_clear_scheduled_hook( 'wenpai_core_usage_beacon_wpavatar' );
			restore_current_blog();
		}
	}
}
