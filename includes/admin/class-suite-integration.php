<?php
/**
 * WenPai ecosystem L0 suite integration for WPAvatar.
 *
 * Implements all 4 L0 contracts:
 * 1. Wenpai_Admin_Menu::register() + Wenpai_Admin_Shell::register_plugin_links()
 * 2. wenpai_plugin_display white-label resolution & official link hiding
 * 3. wenpai_site_diagnostics / wenpai_admin_ui_site_diagnostics (secret-free & path-safe)
 * 4. wpcy_service_status keyed by 'cravatar'
 *
 * @package WPAvatar
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) && is_readable( dirname( __DIR__ ) . '/class-multisite-store.php' ) ) {
	require_once dirname( __DIR__ ) . '/class-multisite-store.php';
}
if ( ! class_exists( __NAMESPACE__ . '\\MultisiteUI', false ) && is_readable( __DIR__ . '/class-multisite-ui.php' ) ) {
	require_once __DIR__ . '/class-multisite-ui.php';
}
if ( ! class_exists( __NAMESPACE__ . '\\Telemetry', false ) && is_readable( __DIR__ . '/class-telemetry.php' ) ) {
	require_once __DIR__ . '/class-telemetry.php';
}

/**
 * Coordinates WPAvatar integration with wenpai-admin-ui and WP-China-Yes.
 */
final class SuiteIntegration {

	/**
	 * Single-site settings page slug.
	 *
	 * @var string
	 */
	public const SETTINGS_SLUG = 'wpavatar-settings';

	/**
	 * Multisite network settings page slug.
	 *
	 * @var string
	 */
	public const NETWORK_SETTINGS_SLUG = 'wpavatar-network';

	/**
	 * Official hostnames stripped under white-label mode unless replaced.
	 *
	 * @var string[]
	 */
	private const OFFICIAL_HOSTS = array(
		'wpcy.com',
		'cravatar.com',
		'meta.cyberforums.com',
	);

	/**
	 * Whether suite hooks have been registered.
	 *
	 * @var bool
	 */
	private static $initialized = false;

	/**
	 * Register suite hooks idempotently.
	 *
	 * @return void
	 */
	public static function init() {
		if ( self::$initialized || ! function_exists( 'add_filter' ) ) {
			return;
		}

		if ( class_exists( __NAMESPACE__ . '\\Telemetry', false ) ) {
			Telemetry::init();
		}

		if ( class_exists( __NAMESPACE__ . '\\Telemetry', false ) && defined( 'WPINC' ) && function_exists( 'add_action' ) && function_exists( 'did_action' ) && ! did_action( 'init' ) ) {
			add_action(
				'init',
				static function () {
					if ( ! Telemetry::register_suite() ) {
						add_filter( 'wenpai_site_diagnostics', array( __CLASS__, 'filter_site_diagnostics' ) );
						add_filter( 'wenpai_admin_ui_site_diagnostics', array( __CLASS__, 'filter_site_diagnostics' ) );
					}
				},
				5
			);
		} else {
			$registered = class_exists( __NAMESPACE__ . '\\Telemetry', false ) && Telemetry::register_suite();
			if ( ! $registered ) {
				add_filter( 'wenpai_site_diagnostics', array( __CLASS__, 'filter_site_diagnostics' ) );
				add_filter( 'wenpai_admin_ui_site_diagnostics', array( __CLASS__, 'filter_site_diagnostics' ) );
			}
		}

		add_filter( 'wpcy_service_status', array( __CLASS__, 'filter_service_status' ), 10, 2 );

		if ( function_exists( 'add_action' ) ) {
			add_action( 'admin_init', array( __CLASS__, 'register_plugin_links' ), 5 );
		}

		self::$initialized = true;
	}

	/**
	 * Reset initialization flag for isolated unit tests.
	 *
	 * @internal
	 * @return void
	 */
	public static function reset_for_tests() {
		self::$initialized = false;
		if ( class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
			\WenPai\PluginCore\Ecosystem\SuiteRegistrar::reset_for_tests();
		}
		if ( class_exists( __NAMESPACE__ . '\\Telemetry', false ) ) {
			Telemetry::reset_for_tests();
		}
	}

	/**
	 * Register WordPress Plugins list action and row meta links via Wenpai_Admin_Shell.
	 *
	 * @return void
	 */
	public static function register_plugin_links() {
		if ( ! defined( 'WPAVATAR_PLUGIN_FILE' ) || ! class_exists( 'Wenpai_Admin_Shell', false ) ) {
			return;
		}

		$display = self::display();

		\Wenpai_Admin_Shell::register_plugin_links(
			WPAVATAR_PLUGIN_FILE,
			array(
				'slug'         => 'wpavatar',
				'menu_slug'    => self::SETTINGS_SLUG,
				'homepage_url' => $display['homepage_url'],
				'docs_url'     => $display['docs_url'],
				'support_url'  => $display['feedback_url'],
			)
		);
	}

	/**
	 * Resolve white-label display metadata through `wenpai_plugin_display`.
	 *
	 * @return array{
	 *     name: string,
	 *     brand: string,
	 *     plugin_name: string,
	 *     menu_label: string,
	 *     subtitle: string,
	 *     homepage_url: string,
	 *     docs_url: string,
	 *     cravatar_url: string,
	 *     feedback_url: string,
	 *     whitelabel: bool,
	 *     hide_links: bool
	 * }
	 */
	public static function display() {
		$defaults = array(
			'name'         => __( '文派头像', 'wpavatar' ),
			'brand'        => __( '文派头像', 'wpavatar' ),
			'plugin_name'  => 'WPAvatar',
			'menu_label'   => __( '头像', 'wpavatar' ),
			'subtitle'     => __( 'Cravatar 头像加速、本地磁盘缓存与失效兜底', 'wpavatar' ),
			'homepage_url' => 'https://wpcy.com/avatar',
			'docs_url'     => 'https://wpcy.com/document',
			'cravatar_url' => 'https://cravatar.com',
			'feedback_url' => 'https://meta.cyberforums.com/c/wenpai/2',
			'whitelabel'   => false,
			'hide_links'   => false,
		);

		$filtered = function_exists( 'apply_filters' )
			? apply_filters( 'wenpai_plugin_display', $defaults, 'wpavatar' ) // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai suite hook.
			: $defaults;
		$filtered = is_array( $filtered ) ? $filtered : $defaults;
		$merged   = array_merge( $defaults, $filtered );

		$raw_name  = isset( $filtered['name'] ) && is_string( $filtered['name'] ) ? trim( $filtered['name'] ) : '';
		$raw_brand = isset( $filtered['brand'] ) && is_string( $filtered['brand'] ) ? trim( $filtered['brand'] ) : '';
		$brand     = '' !== $raw_brand ? $raw_brand : ( '' !== $raw_name ? $raw_name : $defaults['brand'] );
		$name      = '' !== $raw_name ? $raw_name : $brand;

		$plugin_name = is_string( $merged['plugin_name'] ) && '' !== trim( $merged['plugin_name'] ) ? trim( $merged['plugin_name'] ) : $defaults['plugin_name'];
		$menu_label  = is_string( $merged['menu_label'] ) && '' !== trim( $merged['menu_label'] ) ? trim( $merged['menu_label'] ) : $defaults['menu_label'];
		$subtitle    = is_string( $merged['subtitle'] ) ? trim( $merged['subtitle'] ) : $defaults['subtitle'];

		$constant_wl = ( defined( 'WPCY_WHITELABEL' ) && (bool) constant( 'WPCY_WHITELABEL' ) )
			|| ( defined( 'WPCY_WHITELABEL_HIDE_LINKS' ) && (bool) constant( 'WPCY_WHITELABEL_HIDE_LINKS' ) );
		$hide_links  = ! empty( $merged['hide_links'] ) || ! empty( $merged['whitelabel'] ) || $brand !== $defaults['brand'] || $constant_wl;

		$urls = array();
		foreach ( array( 'homepage_url', 'docs_url', 'cravatar_url', 'feedback_url' ) as $uk ) {
			$u          = is_string( $merged[ $uk ] ) ? trim( $merged[ $uk ] ) : '';
			$urls[ $uk ] = ( $hide_links && self::is_official_url( $u ) ) ? '' : $u;
		}

		return array(
			'name'         => $name,
			'brand'        => $brand,
			'plugin_name'  => $plugin_name,
			'menu_label'   => $menu_label,
			'subtitle'     => $subtitle,
			'homepage_url' => $urls['homepage_url'],
			'docs_url'     => $urls['docs_url'],
			'cravatar_url' => $urls['cravatar_url'],
			'feedback_url' => $urls['feedback_url'],
			'whitelabel'   => $hide_links,
			'hide_links'   => $hide_links,
		);
	}

	/**
	 * Check whether a URL points to an official WenPai / Cravatar domain.
	 *
	 * @param string $url URL to check.
	 * @return bool
	 */
	private static function is_official_url( $url ) {
		if ( '' === $url ) {
			return false;
		}
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return false;
		}
		$host = strtolower( rtrim( (string) $parts['host'], '.' ) );
		foreach ( self::OFFICIAL_HOSTS as $official ) {
			if ( $host === $official || substr( $host, -strlen( '.' . $official ) ) === '.' . $official ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Build canonical single-site settings URL (works standalone and when grouped under WPCY).
	 *
	 * @param array<string, string> $args Optional extra query args.
	 * @return string
	 */
	public static function settings_url( array $args = array() ) {
		if ( class_exists( 'Wenpai_Admin_Menu', false ) && function_exists( 'admin_url' ) && function_exists( 'add_query_arg' ) ) {
			return (string) \Wenpai_Admin_Menu::url( self::SETTINGS_SLUG, $args );
		}

		$query = array_merge( array( 'page' => self::SETTINGS_SLUG ), $args );
		if ( function_exists( 'admin_url' ) && function_exists( 'add_query_arg' ) ) {
			return (string) add_query_arg( $query, admin_url( 'options-general.php' ) );
		}

		return 'options-general.php?' . http_build_query( $query );
	}

	/**
	 * Build canonical network settings URL.
	 *
	 * @param array<string, string> $args Optional extra query args.
	 * @return string
	 */
	public static function network_settings_url( array $args = array() ) {
		$query = array_merge( array( 'page' => self::NETWORK_SETTINGS_SLUG ), $args );
		if ( function_exists( 'network_admin_url' ) && function_exists( 'add_query_arg' ) ) {
			return (string) add_query_arg( $query, network_admin_url( 'settings.php' ) );
		}

		return 'settings.php?' . http_build_query( $query );
	}

	/**
	 * Resolve WPCY admin URL cleanly via Wenpai_Admin_Menu::plugin_url().
	 *
	 * @param array<string, string> $args Optional extra query args.
	 * @return string
	 */
	public static function wpcy_settings_url( array $args = array() ) {
		if ( class_exists( 'Wenpai_Admin_Menu', false ) && method_exists( 'Wenpai_Admin_Menu', 'plugin_url' ) && function_exists( 'admin_url' ) ) {
			return (string) \Wenpai_Admin_Menu::plugin_url( 'wp-china-yes', $args );
		}
		return self::settings_url( array( 'tab' => 'help' ) ) . '#wpcy-synergy';
	}

	/**
	 * Monochrome 18x18 brand mark SVG (currentColor).
	 *
	 * @return string
	 */
	public static function mark_svg() {
		return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
			. '<rect x="3" y="3" width="18" height="18" rx="5"/>'
			. '<circle cx="12" cy="9.5" r="2.75"/>'
			. '<path d="M7 17.5a5 5 0 0 1 10 0"/>'
			. '</svg>';
	}

	/**
	 * Official Cravatar 5-tier route labels.
	 *
	 * @return array<string, array{short: string, full: string}>
	 */
	public static function route_labels() {
		return array(
			'cravatar.com'    => array( 'short' => __( '官方主站', 'wpavatar' ), 'full' => __( '智能默认（cravatar.com，五级保障）', 'wpavatar' ) ),
			'cn.cravatar.com' => array( 'short' => __( '大陆节点', 'wpavatar' ), 'full' => __( '中国大陆（cn.cravatar.com）', 'wpavatar' ) ),
			'hk.cravatar.com' => array( 'short' => __( '香港节点', 'wpavatar' ), 'full' => __( '中国香港（hk.cravatar.com）', 'wpavatar' ) ),
			'en.cravatar.com' => array( 'short' => __( '国际节点', 'wpavatar' ), 'full' => __( '海外国际（en.cravatar.com）', 'wpavatar' ) ),
		);
	}

	/**
	 * Bundled local fallback avatars with clean Chinese labels and real plugin PNG URLs.
	 *
	 * @return array<string, array{label: string, url: string}>
	 */
	public static function fallback_choices() {
		$labels  = array(
			'default'       => __( '默认头像', 'wpavatar' ),
			'wapuu'         => __( '文派瓦普', 'wpavatar' ),
			'wapuu-china'   => __( '中国瓦普', 'wpavatar' ),
			'cravatar'      => __( '初认默认', 'wpavatar' ),
			'cravatar-logo' => __( '初认标志', 'wpavatar' ),
		);
		$local   = Cravatar::get_local_avatars();
		$choices = array();

		foreach ( $labels as $key => $label ) {
			if ( isset( $local[ $key ]['url'] ) ) {
				$choices[ $key ] = array(
					'label' => $label,
					'url'   => $local[ $key ]['url'],
				);
			}
		}

		return $choices;
	}

	/**
	 * Describe current multisite control mode in a path-safe enum string.
	 *
	 * @return string 'single'|'network_enforced'|'network_partial'|'network_independent'
	 */
	public static function multisite_mode() {
		if ( ! is_multisite() ) {
			return 'single';
		}
		if ( ! get_site_option( 'wpavatar_network_enabled', 1 ) ) {
			return 'network_independent';
		}
		if ( get_site_option( 'wpavatar_network_enforce', 0 ) ) {
			return 'network_enforced';
		}
		$locked = get_site_option( 'wpavatar_network_controlled_options', array() );
		if ( ! is_array( $locked ) ) {
			$locked = array_filter( array_map( 'trim', explode( ',', (string) $locked ) ) );
		}
		return count( $locked ) > 0 ? 'network_partial' : 'network_independent';
	}

	/**
	 * Collect secret-free, path-safe runtime snapshot for diagnostics and WPCY service status.
	 *
	 * @return array<string, mixed>
	 */
	public static function runtime_snapshot() {
		global $wp_version;

		$enabled        = (bool) wpavatar_get_option( 'wpavatar_enable_cravatar', 1 );
		$cdn_type       = wpavatar_sanitize_cdn_type( wpavatar_get_option( 'wpavatar_cdn_type', 'cravatar_route' ) );
		$active_host    = wpavatar_get_cdn_domain();
		$timeout        = wpavatar_sanitize_timeout( wpavatar_get_option( 'wpavatar_timeout', 5 ) );
		$cache_enabled  = (bool) wpavatar_get_option( 'wpavatar_enable_cache', 1 );
		$cache_expire   = wpavatar_sanitize_cache_expire( wpavatar_get_option( 'wpavatar_cache_expire', 7 ) );
		$cache_stats    = Cache::get_cache_stats();
		$fallback_on    = (bool) wpavatar_get_option( 'wpavatar_fallback_mode', 1 );
		$fallback_key   = wpavatar_sanitize_fallback_avatar( wpavatar_get_option( 'wpavatar_fallback_avatar', 'default' ) );
		$fallback_map   = self::fallback_choices();
		$fallback_label = isset( $fallback_map[ $fallback_key ]['label'] ) ? $fallback_map[ $fallback_key ]['label'] : __( '默认头像', 'wpavatar' );
		$multisite_mode = self::multisite_mode();
		$wpcy_takeover  = class_exists( __NAMESPACE__ . '\\Compatibility', false ) && Compatibility::is_wp_china_yes_active();

		$resolved_wp_version = isset( $wp_version ) && is_string( $wp_version ) && '' !== $wp_version
			? $wp_version
			: ( function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'version' ) : 'unknown' );

		return array(
			'cravatar_enabled' => $enabled,
			'cdn_mode'         => $cdn_type,
			'active_host'      => $active_host,
			'timeout_seconds'  => $timeout,
			'cache_enabled'    => $cache_enabled,
			'cache_expire'     => $cache_expire,
			'cache_files'      => (int) $cache_stats['file_count'],
			'cache_size'       => (string) $cache_stats['size_formatted'],
			'cache_writable'   => (bool) $cache_stats['writable'],
			'fallback_enabled' => $fallback_on,
			'fallback_preset'  => $fallback_key,
			'fallback_label'   => $fallback_label,
			'multisite_mode'   => $multisite_mode,
			'wpcy_takeover'    => $wpcy_takeover,
			'wp_version'       => $resolved_wp_version,
			'php_version'      => PHP_VERSION,
		);
	}

	/**
	 * Filter `wenpai_site_diagnostics` and `wenpai_admin_ui_site_diagnostics` (D-54 fallback).
	 *
	 * @param mixed $entries Existing diagnostic entries.
	 * @return array<string|int, mixed>
	 */
	public static function filter_site_diagnostics( $entries ) {
		if ( ! is_array( $entries ) ) {
			$entries = array();
		}
		$display             = self::display();
		$payload             = class_exists( __NAMESPACE__ . '\\Telemetry', false ) ? Telemetry::diagnostics_payload() : array();
		$entries['wpavatar'] = array(
			'slug'        => 'wpavatar',
			'label'       => $display['brand'],
			'plugin_name' => $display['plugin_name'],
			'version'     => isset( $payload['version'] ) ? (string) $payload['version'] : '',
			'summary'     => isset( $payload['summary'] ) ? (string) $payload['summary'] : '',
			'details'     => isset( $payload['details'] ) && is_array( $payload['details'] ) ? $payload['details'] : array(),
		);
		return $entries;
	}

	/**
	 * Filter `wpcy_service_status`: populate `$status['cravatar']` for WPCY Services tab.
	 *
	 * @param mixed $status   Existing service status map.
	 * @param mixed $settings Optional WPCY settings snapshot.
	 * @return array<string, array<string, string>>
	 */
	public static function filter_service_status( $status, $settings = array() ) {
		unset( $settings );
		if ( ! is_array( $status ) ) {
			$status = array();
		}

		$snap = self::runtime_snapshot();
		if ( ! $snap['cravatar_enabled'] ) {
			$entry = array(
				'summary'      => __( '头像加速替换已关闭，当前沿用站点默认头像服务', 'wpavatar' ),
				'pill'         => __( '未启用', 'wpavatar' ),
				'state'        => 'off',
				'action_label' => __( '前往启用', 'wpavatar' ),
				'action_url'   => self::settings_url( array( 'tab' => 'delivery' ) ),
			);
		} elseif ( $snap['cache_enabled'] && ! $snap['cache_writable'] ) {
			$entry = array(
				/* translators: %s: active avatar CDN host */
				'summary'      => sprintf( __( '当前源站 %s · 本地缓存目录不可写，已自动回退源站直连', 'wpavatar' ), $snap['active_host'] ),
				'pill'         => __( '缓存降级', 'wpavatar' ),
				'state'        => 'warn',
				'action_label' => __( '排查缓存', 'wpavatar' ),
				'action_url'   => self::settings_url( array( 'tab' => 'delivery' ) ),
			);
		} else {
			$cache_desc = $snap['cache_enabled']
				/* translators: 1: cached file count, 2: formatted cache size */
				? sprintf( __( '本地缓存 %1$d 张（%2$s）', 'wpavatar' ), $snap['cache_files'], $snap['cache_size'] )
				: __( '源站直连模式', 'wpavatar' );
			$entry      = array(
				/* translators: 1: active avatar host, 2: cache status summary */
				'summary'      => sprintf( __( '当前源站 %1$s · %2$s', 'wpavatar' ), $snap['active_host'], $cache_desc ),
				'pill'         => __( '已接管', 'wpavatar' ),
				'state'        => 'ok',
				'action_label' => __( '进入设置', 'wpavatar' ),
				'action_url'   => self::settings_url( array( 'tab' => 'overview' ) ),
			);
		}

		$status['cravatar'] = $entry;
		return $status;
	}
}
