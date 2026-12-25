<?php
/**
 * Plugin Name: 文派头像
 * Version: 1.9.7
 * Plugin URI: https://wpcy.com/avatar
 * Description: 文派头像（WPAvatar）：以初认头像（Cravatar）替代 Gravatar，为 WordPress 站点提供稳定高速的头像分发、本地缓存与简码工具。
 * Author: 文派开源
 * Author URI: https://wpcy.com
 * Text Domain: wpavatar
 * Domain Path: /languages
 * Network: true
 * Requires at least: 5.4
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Update URI: https://updates.wenpai.net
 */

defined( 'ABSPATH' ) || exit;

define( 'WPAVATAR_VERSION', '1.9.7' );
define( 'WPAVATAR_PLUGIN_FILE', __FILE__ );
define( 'WPAVATAR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPAVATAR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPAVATAR_CACHE_DIR', WP_CONTENT_DIR . '/uploads/cravatar' );

// Register vendored wenpai-admin-ui kit at top level (must run before plugins_loaded priority 1).
if ( is_readable( WPAVATAR_PLUGIN_DIR . 'lib/wenpai-admin-ui/php/load.php' ) ) {
	require_once WPAVATAR_PLUGIN_DIR . 'lib/wenpai-admin-ui/php/load.php';
}

// Installed plugin files are immutable at runtime; missing package files fail closed.
require_once WPAVATAR_PLUGIN_DIR . 'includes/functions.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/class-multisite-store.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/core.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/admin/class-multisite-ui.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/admin/class-telemetry.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/admin/class-suite-integration.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/admin/class-admin-views.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/admin.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/multisite.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/marketing.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/wpcy-compatibility.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/class-wpavatar-abilities.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/class-wpavatar-updater.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/Demo/DemoCatalog.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/Demo/DemoFixtures.php';
require_once WPAVATAR_PLUGIN_DIR . 'includes/Demo/DemoCliCommand.php';

// Register AJAX actions.
add_action( 'wp_ajax_wpavatar_purge_cache', 'wpavatar_purge_cache_ajax' );
function wpavatar_purge_cache_ajax() {
	check_ajax_referer( 'wpavatar_admin_nonce', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( __( '权限不足', 'wpavatar' ) );
		return;
	}

	$dir = wpavatar_get_cache_base_dir();
	if ( is_multisite() ) {
		$blog_id = get_current_blog_id();
		$dir     = trailingslashit( $dir ) . 'site-' . $blog_id . '/';
	}
	$dir = rtrim( $dir, '/\\' ) . '/';

	if ( ! wpavatar_is_path_within_content( $dir ) || ! file_exists( $dir ) || ! is_dir( $dir ) ) {
		wp_send_json_error( __( '缓存目录不存在', 'wpavatar' ) );
		return;
	}

	$files = glob( $dir . '*.jpg' );
	$count = 0;

	if ( $files ) {
		foreach ( $files as $file ) {
			if ( 0 === strpos( $file, $dir ) && file_exists( $file ) ) {
				wp_delete_file( $file );
				if ( ! file_exists( $file ) ) {
					++$count;
				}
			}
		}
	}

	$stats = \WPAvatar\Cache::get_cache_stats();
	wp_send_json_success(
		array(
			/* translators: %d: Number of cache files deleted. */
			'message' => sprintf( __( '已清空 %d 个缓存文件', 'wpavatar' ), $count ),
			'deleted' => $count,
			'stats'   => array(
				'exists'         => $stats['exists'],
				'writable'       => $stats['writable'],
				'file_count'     => $stats['file_count'],
				'size_value'     => $stats['size_value'],
				'size_unit'      => $stats['size_unit'],
				'size_formatted' => $stats['size_formatted'],
				'relative_dir'   => $stats['relative_dir'],
			),
		)
	);
}

add_action( 'wp_ajax_wpavatar_purge_all_cache', 'wpavatar_purge_all_cache_ajax' );
function wpavatar_purge_all_cache_ajax() {
	check_ajax_referer( 'wpavatar_admin_nonce', 'nonce' );

	if ( ! current_user_can( 'manage_network_options' ) ) {
		wp_send_json_error( __( '权限不足', 'wpavatar' ) );
		return;
	}

	$base_dir = wpavatar_get_cache_base_dir();
	$base_dir = rtrim( $base_dir, '/\\' ) . '/';

	if ( ! wpavatar_is_path_within_content( $base_dir ) || ! file_exists( $base_dir ) || ! is_dir( $base_dir ) ) {
		wp_send_json_error( __( '缓存目录不存在', 'wpavatar' ) );
		return;
	}

	$count     = 0;
	$site_dirs = glob( $base_dir . 'site-*', GLOB_ONLYDIR );

	if ( $site_dirs ) {
		foreach ( $site_dirs as $site_dir ) {
			$files = glob( $site_dir . '/*.jpg' );
			if ( $files ) {
				foreach ( $files as $file ) {
					if ( file_exists( $file ) ) {
						wp_delete_file( $file );
						if ( ! file_exists( $file ) ) {
							++$count;
						}
					}
				}
			}
		}
	}

	$legacy_files = glob( $base_dir . '*.jpg' );
	if ( $legacy_files ) {
		foreach ( $legacy_files as $file ) {
			if ( file_exists( $file ) ) {
				wp_delete_file( $file );
				if ( ! file_exists( $file ) ) {
					++$count;
				}
			}
		}
	}

	$all_stats = \WPAvatar\Cache::get_all_cache_stats();
	wp_send_json_success(
		array(
			/* translators: %d: Number of cache files deleted across all sites. */
			'message' => sprintf( __( '已清空所有站点的 %d 个缓存文件', 'wpavatar' ), $count ),
			'deleted' => $count,
			'stats'   => array(
				'exists'               => $all_stats['exists'],
				'writable'             => $all_stats['writable'],
				'site_count'           => $all_stats['site_count'],
				'total_files'          => $all_stats['total_files'],
				'total_size_formatted' => $all_stats['total_size_formatted'],
				'sites'                => $all_stats['sites'],
			),
		)
	);
}

add_action( 'wp_ajax_wpavatar_check_cache', 'wpavatar_check_cache_ajax' );
function wpavatar_check_cache_ajax() {
	check_ajax_referer( 'wpavatar_admin_nonce', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( __( '权限不足', 'wpavatar' ) );
		return;
	}

	$stats = \WPAvatar\Cache::get_cache_stats();
	wp_send_json_success(
		array(
			'message' => sprintf(
				/* translators: 1: writable status, 2: cached file count, 3: formatted size */
				__( '%1$s，当前共 %2$d 张（%3$s）', 'wpavatar' ),
				$stats['writable'] ? __( '缓存目录可读写', 'wpavatar' ) : __( '缓存目录不可写', 'wpavatar' ),
				$stats['file_count'],
				$stats['size_formatted']
			),
			'stats'   => array(
				'exists'         => $stats['exists'],
				'writable'       => $stats['writable'],
				'file_count'     => $stats['file_count'],
				'size_value'     => $stats['size_value'],
				'size_unit'      => $stats['size_unit'],
				'size_formatted' => $stats['size_formatted'],
				'relative_dir'   => $stats['relative_dir'],
			),
			'html'    => \WPAvatar\Cache::check_cache_status(),
		)
	);
}

add_action( 'wp_ajax_wpavatar_check_all_cache', 'wpavatar_check_all_cache_ajax' );
function wpavatar_check_all_cache_ajax() {
	check_ajax_referer( 'wpavatar_admin_nonce', 'nonce' );

	if ( ! current_user_can( 'manage_network_options' ) ) {
		wp_send_json_error( __( '权限不足', 'wpavatar' ) );
		return;
	}

	$all_stats = \WPAvatar\Cache::get_all_cache_stats();
	wp_send_json_success(
		array(
			'message' => sprintf(
				/* translators: 1: site count, 2: total file count, 3: formatted total size */
				__( '已核验 %1$d 个子站缓存目录，合计 %2$d 张（%3$s）', 'wpavatar' ),
				$all_stats['site_count'],
				$all_stats['total_files'],
				$all_stats['total_size_formatted']
			),
			'stats'   => array(
				'exists'               => $all_stats['exists'],
				'writable'             => $all_stats['writable'],
				'site_count'           => $all_stats['site_count'],
				'total_files'          => $all_stats['total_files'],
				'total_size_formatted' => $all_stats['total_size_formatted'],
				'sites'                => $all_stats['sites'],
			),
			'html'    => \WPAvatar\Cache::check_all_cache_status(),
		)
	);
}

add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'wpavatar', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	},
	1
);

add_action(
	'plugins_loaded',
	function () {

		// Boot L0 WenPai suite integration (SuiteRegistrar, diagnostics, telemetry, WPCY service status).
		\WPAvatar\SuiteIntegration::init();
		\WPAvatar\Telemetry::init();
		\WPAvatar\Abilities::register_hooks();

		if ( is_multisite() ) {
			\WPAvatar\MultisiteStore::register_cleanup_hook();
			\WPAvatar\Network::init();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
			\WP_CLI::add_command( 'wpavatar demo', '\WPAvatar\Demo\DemoCliCommand' );
		}

		\WPAvatar\Compatibility::init();
		\WPAvatar\Core::init();
		\WPAvatar\Cravatar::init();
		\WPAvatar\Cache::init();
		\WPAvatar\Shortcode::init();
		\WPAvatar\Marketing::init();

		if ( is_admin() ) {
			$should_init_settings = true;
			if ( is_multisite() && get_site_option( 'wpavatar_network_enforce', 0 ) && ! is_network_admin() ) {
				$should_init_settings = false;
			}
			if ( $should_init_settings ) {
				\WPAvatar\Settings::init();
			}
		}

		add_filter( 'gettext', 'wpavatar_replace_gravatar_text', 20, 3 );
		add_filter( 'ngettext', 'wpavatar_replace_gravatar_text_plural', 20, 4 );
	}
);

// Wire standalone WenPai Cloud Bridge updater at plugins_loaded@12 (after core@0/1 arbitration).
add_action(
	'plugins_loaded',
	static function () {
		new WPAvatar_Updater( plugin_basename( WPAVATAR_PLUGIN_FILE ), WPAVATAR_VERSION );
	},
	12
);

/**
 * Replace Gravatar text with Cravatar in relevant admin screens.
 *
 * @param string $translated_text Translated text.
 * @param string $text            Original text.
 * @param string $domain          Text domain.
 * @return string
 */
function wpavatar_replace_gravatar_text( $translated_text, $text, $domain ) {
	unset( $text, $domain );
	if ( ! wpavatar_get_option( 'wpavatar_enable_cravatar', 1 ) ) {
		return $translated_text;
	}

	$current_screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$screen_id      = $current_screen ? $current_screen->id : '';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
	$is_discussion_page = ( 'options-discussion' === $screen_id || ( isset( $_GET['page'] ) && 'discussion' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) );
	$is_comments_page   = ( 'edit-comments' === $screen_id || 'comment' === $screen_id );
	$is_profile_page    = ( 'profile' === $screen_id || 'user-edit' === $screen_id );

	if ( $is_discussion_page || $is_comments_page || $is_profile_page ) {
		$translated_text = str_replace( 'Gravatar', 'Cravatar', $translated_text );
		$translated_text = str_replace( 'gravatar', 'cravatar', $translated_text );
	}

	return $translated_text;
}

/**
 * Replace Gravatar text with Cravatar in plural translations.
 *
 * @param string $translated_text Translated text.
 * @param string $single          Singular text.
 * @param string $plural          Plural text.
 * @param int    $number          Number for plural form.
 * @return string
 */
function wpavatar_replace_gravatar_text_plural( $translated_text, $single, $plural, $number ) {
	unset( $single, $plural, $number );
	if ( ! wpavatar_get_option( 'wpavatar_enable_cravatar', 1 ) ) {
		return $translated_text;
	}

	$current_screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$screen_id      = $current_screen ? $current_screen->id : '';

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
	$is_relevant_page = ( 'options-discussion' === $screen_id || 'edit-comments' === $screen_id || 'comment' === $screen_id || 'profile' === $screen_id || 'user-edit' === $screen_id || ( isset( $_GET['page'] ) && 'discussion' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) );

	if ( $is_relevant_page ) {
		$translated_text = str_replace( 'Gravatar', 'Cravatar', $translated_text );
		$translated_text = str_replace( 'gravatar', 'cravatar', $translated_text );
	}

	return $translated_text;
}

/**
 * Helper function to get the effective option based on multisite governance.
 *
 * @param string $option_name Option name.
 * @param mixed  $default     Default value.
 * @return mixed
 */
function wpavatar_get_option( $option_name, $default = false ) {
	if ( class_exists( '\WPAvatar\MultisiteStore', false ) ) {
		return \WPAvatar\MultisiteStore::read_effective_option( (string) $option_name, $default );
	}

	return get_option( $option_name, $default );
}

register_activation_hook(
	__FILE__,
	function () {
		add_option( 'wpavatar_enable_cravatar', 1 );
		add_option( 'wpavatar_cdn_type', 'cravatar_route' );
		add_option( 'wpavatar_cravatar_route', 'cravatar.com' );
		add_option( 'wpavatar_custom_cdn', '' );
		add_option( 'wpavatar_timeout', 5 );

		add_option( 'wpavatar_enable_cache', 1 );
		add_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
		add_option( 'wpavatar_cache_expire', 7 );

		add_option( 'wpavatar_seo_alt', '%s的头像' );
		add_option( 'wpavatar_fallback_mode', 1 );
		add_option( 'wpavatar_fallback_avatar', 'default' );

		add_option( 'wpavatar_shortcode_size', 96 );
		add_option( 'wpavatar_shortcode_class', 'wpavatar' );
		add_option( 'wpavatar_shortcode_shape', 'square' );

		add_option( 'wpavatar_commenters_count', 15 );
		add_option( 'wpavatar_commenters_size', 45 );
		add_option( 'wpavatar_users_count', 15 );
		add_option( 'wpavatar_users_size', 40 );

		wp_mkdir_p( WPAVATAR_CACHE_DIR );

		$index_file = rtrim( WPAVATAR_CACHE_DIR, '/\\' ) . '/index.php';
		if ( ! file_exists( $index_file ) ) {
			@file_put_contents( $index_file, '<?php // Silence is golden.' );
		}

		$htaccess_file = rtrim( WPAVATAR_CACHE_DIR, '/\\' ) . '/.htaccess';
		if ( ! file_exists( $htaccess_file ) ) {
			$htaccess_content  = "# Prevent directory listing\n";
			$htaccess_content .= "Options -Indexes\n";
			$htaccess_content .= "# Cache images for one week\n";
			$htaccess_content .= "<IfModule mod_expires.c>\n";
			$htaccess_content .= "ExpiresActive On\n";
			$htaccess_content .= "ExpiresByType image/jpeg \"access plus 1 week\"\n";
			$htaccess_content .= "</IfModule>\n";
			@file_put_contents( $htaccess_file, $htaccess_content );
		}

		if ( is_multisite() ) {
			add_site_option( 'wpavatar_network_enabled', 1 );
			add_site_option( 'wpavatar_network_enforce', 0 );

			$default_controlled = array(
				'wpavatar_enable_cravatar',
				'wpavatar_cdn_type',
				'wpavatar_cravatar_route',
				'wpavatar_custom_cdn',
			);
			add_site_option( 'wpavatar_network_controlled_options', $default_controlled );

			foreach ( array(
				'wpavatar_enable_cravatar',
				'wpavatar_cdn_type',
				'wpavatar_cravatar_route',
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
			) as $option_name ) {
				add_site_option( $option_name, get_option( $option_name ) );
			}

			if ( ! is_main_site() ) {
				$blog_id   = get_current_blog_id();
				$cache_dir = trailingslashit( WPAVATAR_CACHE_DIR ) . 'site-' . $blog_id;
				wp_mkdir_p( $cache_dir );

				$site_index = $cache_dir . '/index.php';
				if ( ! file_exists( $site_index ) ) {
					@file_put_contents( $site_index, '<?php // Silence is golden.' );
				}
			}
		}

		if ( ! wp_next_scheduled( 'wpavatar_purge_cache' ) ) {
			wp_schedule_event( time(), 'daily', 'wpavatar_purge_cache' );
		}
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'wpavatar_purge_cache' );
		wp_clear_scheduled_hook( 'wenpai_core_usage_beacon_wpavatar' );
	}
);
