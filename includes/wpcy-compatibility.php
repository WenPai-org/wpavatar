<?php
/**
 * WP-China-Yes compatibility and takeover helper.
 *
 * WPCY 4.x natively yields basic avatar filters when WPAvatar is active.
 * This module keeps high-priority filter registration and shortcode compatibility
 * without injecting noisy admin banners or scanning global filter arrays.
 *
 * @package WPAvatar
 */

namespace WPAvatar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Compatibility {
	/**
	 * Register compatibility hooks.
	 */
	public static function init() {
		add_action( 'after_setup_theme', array( __CLASS__, 'handle_wp_china_yes_compatibility' ), 5 );
		add_action( 'init', array( __CLASS__, 'handle_shortcode_compatibility' ), 1 );
	}

	/**
	 * Re-register WPAvatar filters at higher priority when WP-China-Yes is active.
	 */
	public static function handle_wp_china_yes_compatibility() {
		if ( self::is_wp_china_yes_active() ) {
			self::reinitialize_wpavatar_filters();
		}
	}

	/**
	 * Ensure WPAvatar shortcodes and nav-menu tags remain registered.
	 */
	public static function handle_shortcode_compatibility() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		remove_shortcode( 'wpavatar' );
		remove_shortcode( 'wpavatar_username' );

		add_shortcode( 'wpavatar', array( '\WPAvatar\Shortcode', 'render_avatar' ) );
		add_shortcode( 'wpavatar_username', array( '\WPAvatar\Shortcode', 'render_username' ) );
		add_filter( 'walker_nav_menu_start_el', array( '\WPAvatar\Shortcode', 'menu_item_replace' ), 10, 4 );
	}

	/**
	 * Check whether WP-China-Yes is active on this site.
	 *
	 * Uses `wpcy_is_available()` as primary check and falls back to kit/version markers.
	 *
	 * @return bool
	 */
	public static function is_wp_china_yes_active() {
		$has_kit_filter = function_exists( 'has_filter' )
			&& ( false !== has_filter( 'wenpai_is_wp-china-yes_active' ) || false !== has_filter( 'wenpai_is_wp_china_yes_active' ) );
		if ( $has_kit_filter && class_exists( 'Wenpai_Admin_UI', false ) && method_exists( 'Wenpai_Admin_UI', 'is_required_plugin_active' ) ) {
			return \Wenpai_Admin_UI::is_required_plugin_active( 'wp-china-yes' );
		}

		if ( function_exists( 'wpcy_is_available' ) ) {
			return (bool) \wpcy_is_available();
		}

		if ( class_exists( 'Wenpai_Admin_UI', false ) && method_exists( 'Wenpai_Admin_UI', 'is_required_plugin_active' ) ) {
			if ( \Wenpai_Admin_UI::is_required_plugin_active( 'wp-china-yes' ) ) {
				return true;
			}
		}

		if ( class_exists( 'Wenpai_Admin_UI', false ) && method_exists( 'Wenpai_Admin_UI', 'wpcy_hub_active' ) ) {
			if ( \Wenpai_Admin_UI::wpcy_hub_active() ) {
				return true;
			}
		}

		return class_exists( 'WenPai\\ChinaYes\\Plugin' )
			|| defined( 'WP_CHINA_YES_VERSION' )
			|| defined( 'CHINA_YES_VERSION' )
			|| function_exists( 'WenPai\\ChinaYes\\get_settings' );
	}

	/**
	 * Reinitialize WPAvatar avatar filters at priority 9999.
	 */
	private static function reinitialize_wpavatar_filters() {
		if ( ! wpavatar_get_option( 'wpavatar_enable_cravatar', 1 ) ) {
			return;
		}

		remove_filter( 'pre_get_avatar_data', array( '\WPAvatar\Cravatar', 'pre_get_avatar_data' ), 1 );
		remove_filter( 'get_avatar_url', array( '\WPAvatar\Cravatar', 'get_avatar_url' ), 999 );
		remove_filter( 'um_user_avatar_url_filter', array( '\WPAvatar\Cravatar', 'replace_avatar_url' ), 1 );
		remove_filter( 'bp_gravatar_url', array( '\WPAvatar\Cravatar', 'replace_avatar_url' ), 1 );
		remove_filter( 'get_avatar', array( '\WPAvatar\Cravatar', 'add_seo_alt' ), 10 );

		add_filter( 'pre_get_avatar_data', array( '\WPAvatar\Cravatar', 'pre_get_avatar_data' ), 9999, 2 );
		add_filter( 'get_avatar_url', array( '\WPAvatar\Cravatar', 'get_avatar_url' ), 9999, 2 );
		add_filter( 'um_user_avatar_url_filter', array( '\WPAvatar\Cravatar', 'replace_avatar_url' ), 9999 );
		add_filter( 'bp_gravatar_url', array( '\WPAvatar\Cravatar', 'replace_avatar_url' ), 9999 );
		add_filter( 'get_avatar', array( '\WPAvatar\Cravatar', 'add_seo_alt' ), 9999, 5 );
	}
}
