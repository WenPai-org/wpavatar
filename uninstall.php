<?php
/**
 * Uninstall cleanup for WPAvatar.
 *
 * Removes plugin options and scheduled cron events across single-site
 * and multisite installations without deleting user uploads outside plugin scope.
 *
 * @package WPAvatar
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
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
	'wpavatar_shortcode_size',
	'wpavatar_shortcode_class',
	'wpavatar_shortcode_shape',
	'wpavatar_commenters_count',
	'wpavatar_commenters_size',
	'wpavatar_users_count',
	'wpavatar_users_size',
);

$wpavatar_network_only_options = array(
	'wpavatar_network_enabled',
	'wpavatar_network_enforce',
	'wpavatar_network_controlled_options',
);

foreach ( $wpavatar_site_options as $wpavatar_opt ) {
	delete_option( $wpavatar_opt );
}

wp_clear_scheduled_hook( 'wpavatar_purge_cache' );

if ( is_multisite() ) {
	foreach ( array_merge( $wpavatar_site_options, $wpavatar_network_only_options ) as $wpavatar_net_opt ) {
		delete_site_option( $wpavatar_net_opt );
	}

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
			wp_clear_scheduled_hook( 'wpavatar_purge_cache' );
			restore_current_blog();
		}
	}
}
