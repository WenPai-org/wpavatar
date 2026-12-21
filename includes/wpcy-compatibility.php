<?php
/**
 * WPAvatar compatibility layer for WP-China-Yes and shortcode precedence.
 *
 * @package WPAvatar
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

/**
 * Ensures WPAvatar takes clean precedence over WP-China-Yes basic avatar rewriting.
 */
class Compatibility {

	/**
	 * Register compatibility hooks.
	 */
	public static function init() {
		add_action( 'after_setup_theme', array( __CLASS__, 'handle_wp_china_yes_compatibility' ), 5 );
		add_action( 'init', array( __CLASS__, 'handle_shortcode_compatibility' ), 1 );
	}

	/**
	 * Take over WP-China-Yes basic avatar rewrite filters when both plugins are active.
	 */
	public static function handle_wp_china_yes_compatibility() {
		if ( self::is_wp_china_yes_active() ) {
			self::remove_wp_china_yes_filters();
			self::reinitialize_wpavatar_filters();
		}
	}

	/**
	 * Ensure canonical WPAvatar shortcodes and nav-menu tags are registered once.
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
	 * Check whether WP-China-Yes (3.x or 4.x) is active on this site.
	 *
	 * @return bool
	 */
	public static function is_wp_china_yes_active() {
		if ( class_exists( 'Wenpai_Admin_UI', false ) && method_exists( 'Wenpai_Admin_UI', 'wpcy_hub_active' ) ) {
			if ( \Wenpai_Admin_UI::wpcy_hub_active() ) {
				return true;
			}
		}

		return class_exists( 'WenPai\\ChinaYes\\Service\\Super' )
			|| class_exists( 'WenPai\\ChinaYes\\Plugin' )
			|| defined( 'WP_CHINA_YES_VERSION' )
			|| defined( 'CHINA_YES_VERSION' )
			|| function_exists( 'WenPai\\ChinaYes\\get_settings' );
	}

	/**
	 * Remove legacy WP-China-Yes 3.x avatar rewrite filters so WPAvatar owns routing & caching.
	 */
	private static function remove_wp_china_yes_filters() {
		global $wp_filter;

		$filters_to_check = array(
			'get_avatar_url',
			'um_user_avatar_url_filter',
			'bp_gravatar_url',
			'user_profile_picture_description',
			'avatar_defaults',
		);

		foreach ( $filters_to_check as $filter_name ) {
			if ( ! isset( $wp_filter[ $filter_name ] ) || empty( $wp_filter[ $filter_name ]->callbacks ) ) {
				continue;
			}
			foreach ( $wp_filter[ $filter_name ]->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback_data ) {
					if ( is_array( $callback_data['function'] )
						&& is_object( $callback_data['function'][0] )
						&& 'WenPai\\ChinaYes\\Service\\Super' === get_class( $callback_data['function'][0] ) ) {
						$method_name = $callback_data['function'][1];
						remove_filter( $filter_name, array( $callback_data['function'][0], $method_name ), $priority );
					}
				}
			}
		}
	}

	/**
	 * Re-attach WPAvatar filters at higher priority when co-running with WP-China-Yes.
	 */
	private static function reinitialize_wpavatar_filters() {
		if ( wpavatar_get_option( 'wpavatar_enable_cravatar', true ) ) {
			add_filter( 'um_user_avatar_url_filter', array( '\WPAvatar\Cravatar', 'replace_avatar_url' ), 9999 );
			add_filter( 'bp_gravatar_url', array( '\WPAvatar\Cravatar', 'replace_avatar_url' ), 9999 );
			add_filter( 'user_profile_picture_description', array( '\WPAvatar\Cravatar', 'modify_profile_picture_description' ), 9999 );

			remove_filter( 'get_avatar_url', array( '\WPAvatar\Cravatar', 'get_avatar_url' ), 999 );
			add_filter( 'get_avatar_url', array( '\WPAvatar\Cravatar', 'get_avatar_url' ), 9999, 2 );
		}
	}
}
