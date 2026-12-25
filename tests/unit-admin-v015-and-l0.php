<?php
/**
 * Unit tests for WPAvatar wenpai-admin-ui v0.15.0 rebuild, Cravatar-only simplification,
 * 4/4 L0 suite contracts, asset scoping, marketing lazy CSS, and zero-notice view rendering.
 *
 * Run: php tests/unit-admin-v015-and-l0.php
 *
 * @package WPAvatar
 */

declare(strict_types=1);

error_reporting( E_ALL );

$php_issues = array();
set_error_handler(
	static function ( int $errno, string $errstr, string $errfile, int $errline ) use ( &$php_issues ): bool {
		$php_issues[] = sprintf( '[%d] %s (%s:%d)', $errno, $errstr, basename( $errfile ), $errline );
		return true;
	}
);

$root     = dirname( __DIR__ );
$tmp_base = sys_get_temp_dir() . '/wpavatar-v015-tests-' . getmypid();
$content  = $tmp_base . '/wp-content';
$cache    = $content . '/uploads/cravatar';
if ( ! is_dir( $cache ) ) {
	mkdir( $cache, 0777, true );
}

define( 'ABSPATH', $tmp_base . '/' );
define( 'WP_CONTENT_DIR', $content );
define( 'WP_PLUGIN_DIR', dirname( $root ) );
define( 'WPAVATAR_VERSION', '1.9.7' );
define( 'WPAVATAR_PLUGIN_FILE', $root . '/wpavatar.php' );
define( 'WPAVATAR_PLUGIN_DIR', $root . '/' );
define( 'WPAVATAR_PLUGIN_URL', 'https://site.invalid/wp-content/plugins/wpavatar/' );
define( 'WPAVATAR_CACHE_DIR', $cache );
define( 'DAY_IN_SECONDS', 86400 );
define( 'MB_IN_BYTES', 1048576 );

$wp_version = '6.8';

$GLOBALS['wpavatar_ut'] = array(
	'options'        => array(),
	'site_options'   => array(),
	'filters'        => array(),
	'actions'        => array(),
	'styles'         => array(),
	'scripts'        => array(),
	'localized'      => array(),
	'menus'          => array(),
	'submenus'       => array(),
	'options_pages'  => array(),
	'settings_errs'  => array(),
	'shortcodes'     => array(),
	'is_multisite'   => false,
	'is_network'     => false,
	'current_blog'   => 1,
	'sites'          => array(),
);

function add_filter( $tag, $cb, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['wpavatar_ut']['filters'][ $tag ][ $priority ][] = array( $cb, $accepted_args );
	return true;
}
function remove_filter( $tag, $cb, $priority = 10 ) {
	if ( empty( $GLOBALS['wpavatar_ut']['filters'][ $tag ][ $priority ] ) ) {
		return false;
	}
	foreach ( $GLOBALS['wpavatar_ut']['filters'][ $tag ][ $priority ] as $i => $item ) {
		if ( $item[0] === $cb ) {
			unset( $GLOBALS['wpavatar_ut']['filters'][ $tag ][ $priority ][ $i ] );
		}
	}
	return true;
}
function has_filter( $tag, $cb = false ) {
	if ( empty( $GLOBALS['wpavatar_ut']['filters'][ $tag ] ) ) {
		return false;
	}
	if ( false === $cb ) {
		return true;
	}
	foreach ( $GLOBALS['wpavatar_ut']['filters'][ $tag ] as $p => $list ) {
		foreach ( $list as $item ) {
			if ( $item[0] === $cb ) {
				return $p;
			}
		}
	}
	return false;
}
function apply_filters( $tag, $value, ...$args ) {
	if ( empty( $GLOBALS['wpavatar_ut']['filters'][ $tag ] ) ) {
		return $value;
	}
	$buckets = $GLOBALS['wpavatar_ut']['filters'][ $tag ];
	ksort( $buckets );
	foreach ( $buckets as $callbacks ) {
		foreach ( $callbacks as $item ) {
			$call_args = array_merge( array( $value ), $args );
			$value     = call_user_func_array( $item[0], array_slice( $call_args, 0, max( 1, (int) $item[1] ) ) );
		}
	}
	return $value;
}
function add_action( $tag, $cb, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['wpavatar_ut']['actions'][ $tag ][ $priority ][] = array( $cb, $accepted_args );
	return add_filter( $tag, $cb, $priority, $accepted_args );
}
function do_action( $tag, ...$args ) {
	if ( empty( $GLOBALS['wpavatar_ut']['actions'][ $tag ] ) ) {
		return;
	}
	$buckets = $GLOBALS['wpavatar_ut']['actions'][ $tag ];
	ksort( $buckets );
	foreach ( $buckets as $callbacks ) {
		foreach ( $callbacks as $item ) {
			call_user_func_array( $item[0], array_slice( $args, 0, max( 0, (int) $item[1] ) ) );
		}
	}
}
function add_shortcode( $tag, $cb ) {
	$GLOBALS['wpavatar_ut']['shortcodes'][ $tag ] = $cb;
}
function remove_shortcode( $tag ) {
	unset( $GLOBALS['wpavatar_ut']['shortcodes'][ $tag ] );
}
function shortcode_atts( $pairs, $atts, $shortcode = '' ) {
	return array_merge( $pairs, is_array( $atts ) ? $atts : array() );
}
function __( $text, $domain = null ) { return (string) $text; }
function esc_html__( $text, $domain = null ) { return esc_html( (string) $text ); }
function esc_attr__( $text, $domain = null ) { return esc_attr( (string) $text ); }
function esc_html_e( $text, $domain = null ) { echo esc_html( (string) $text ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $value ) { return htmlspecialchars( (string) filter_var( (string) $value, FILTER_SANITIZE_URL ), ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $value ) { return (string) filter_var( (string) $value, FILTER_SANITIZE_URL ); }
function wp_kses_post( $value ) { return (string) $value; }
function wp_unslash( $value ) { return $value; }
function wp_json_encode( $data ) { return json_encode( $data ); }
function wp_parse_args( $args, $defaults = array() ) {
	if ( is_object( $args ) ) {
		$parsed = get_object_vars( $args );
	} elseif ( is_array( $args ) ) {
		$parsed = $args;
	} else {
		parse_str( (string) $args, $parsed );
	}
	return is_array( $defaults ) ? array_merge( $defaults, $parsed ) : $parsed;
}
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_html_class( $value ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $value ); }
function absint( $value ) { return abs( (int) $value ); }
function rest_sanitize_boolean( $value ) { return filter_var( $value, FILTER_VALIDATE_BOOLEAN ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( (string) $url, $component ); }
function wp_normalize_path( $path ) { return str_replace( '\\', '/', (string) $path ); }
function trailingslashit( $path ) { return rtrim( (string) $path, '/\\' ) . '/'; }
function untrailingslashit( $path ) { return rtrim( (string) $path, '/\\' ); }
function wp_mkdir_p( $path ) { return is_dir( $path ) || mkdir( $path, 0777, true ); }
function checked( $checked, $current = true, $display = true ) {
	$res = ( (string) $checked === (string) $current ) ? ' checked="checked"' : '';
	if ( $display ) { echo $res; }
	return $res;
}
function selected( $selected, $current = true, $display = true ) {
	$res = ( (string) $selected === (string) $current ) ? ' selected="selected"' : '';
	if ( $display ) { echo $res; }
	return $res;
}
function disabled( $disabled, $current = true, $display = true ) {
	$res = ( (string) $disabled === (string) $current ) ? ' disabled="disabled"' : '';
	if ( $display ) { echo $res; }
	return $res;
}
function is_multisite() { return (bool) $GLOBALS['wpavatar_ut']['is_multisite']; }
function is_network_admin() { return (bool) $GLOBALS['wpavatar_ut']['is_network']; }
function get_current_blog_id() { return (int) $GLOBALS['wpavatar_ut']['current_blog']; }
function get_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wpavatar_ut']['options'] ) ? $GLOBALS['wpavatar_ut']['options'][ $name ] : $default;
}
function update_option( $name, $value ) {
	$GLOBALS['wpavatar_ut']['options'][ $name ] = $value;
	return true;
}
function get_site_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wpavatar_ut']['site_options'] ) ? $GLOBALS['wpavatar_ut']['site_options'][ $name ] : $default;
}
function update_site_option( $name, $value ) {
	$GLOBALS['wpavatar_ut']['site_options'][ $name ] = $value;
	return true;
}
function wpavatar_get_option( $option_name, $default = false ) {
	if ( is_multisite() && get_site_option( 'wpavatar_network_enabled', 1 ) ) {
		$locked = get_site_option( 'wpavatar_network_controlled_options', array() );
		if ( ! is_array( $locked ) ) {
			$locked = explode( ',', (string) $locked );
		}
		if ( in_array( $option_name, $locked, true ) || get_site_option( 'wpavatar_network_enforce', 0 ) ) {
			return get_site_option( $option_name, $default );
		}
	}
	return get_option( $option_name, $default );
}
function admin_url( $path = '' ) { return 'https://site.invalid/wp-admin/' . ltrim( (string) $path, '/' ); }
function network_admin_url( $path = '' ) { return 'https://site.invalid/wp-admin/network/' . ltrim( (string) $path, '/' ); }
function plugins_url( $path = '', $plugin = '' ) { return 'https://site.invalid/wp-content/plugins/wpavatar/lib/wenpai-admin-ui/' . ltrim( (string) $path, '/' ); }
function plugin_basename( $file ) { return 'wpavatar/wpavatar.php'; }
function add_query_arg( $args, $url = '' ) {
	if ( is_string( $args ) ) {
		return $url;
	}
	$sep = false === strpos( (string) $url, '?' ) ? '?' : '&';
	return $url . $sep . http_build_query( $args );
}
function add_options_page( $title, $label, $cap, $slug, $cb ) {
	$hook = 'settings_page_' . $slug;
	$GLOBALS['wpavatar_ut']['options_pages'][ $slug ] = compact( 'title', 'label', 'cap', 'slug', 'hook' );
	return $hook;
}
function add_submenu_page( $parent, $title, $label, $cap, $slug, $cb ) {
	$hook = ( 'settings.php' === $parent ? 'settings_page_' : sanitize_key( $parent ) . '_page_' ) . $slug;
	$GLOBALS['wpavatar_ut']['submenus'][ $slug ] = compact( 'parent', 'title', 'label', 'cap', 'slug', 'hook' );
	return $hook;
}
function add_menu_page( $title, $label, $cap, $slug, $cb, $icon = '', $pos = null ) {
	$hook = 'toplevel_page_' . $slug;
	$GLOBALS['wpavatar_ut']['menus'][ $slug ] = compact( 'title', 'label', 'cap', 'slug', 'hook' );
	return $hook;
}
function current_user_can( $cap ) { return true; }
function wp_create_nonce( $action = -1 ) { return 'nonce-' . sanitize_key( (string) $action ); }
function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $display = true ) {
	$out = '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( wp_create_nonce( $action ) ) . '">';
	if ( $display ) { echo $out; }
	return $out;
}
function settings_fields( $group ) {
	echo '<input type="hidden" name="option_page" value="' . esc_attr( $group ) . '">';
	wp_nonce_field( $group . '-options' );
}
function register_setting( $group, $name, $args = array() ) { return true; }
function get_settings_errors( $setting = '' ) { return $GLOBALS['wpavatar_ut']['settings_errs']; }
function add_settings_error( $setting, $code, $message, $type = 'error' ) {
	$GLOBALS['wpavatar_ut']['settings_errs'][] = compact( 'setting', 'code', 'message', 'type' );
}
function wp_register_style( $h, $src, $deps = array(), $ver = false ) { $GLOBALS['wpavatar_ut']['styles'][ $h ] = array( 'registered' => true, 'src' => $src, 'deps' => $deps ); }
function wp_enqueue_style( $h, $src = '', $deps = array(), $ver = false ) {
	$GLOBALS['wpavatar_ut']['styles'][ $h ] = array( 'enqueued' => true, 'src' => $src, 'deps' => $deps );
}
function wp_register_script( $h, $src, $deps = array(), $ver = false, $in_footer = false ) { $GLOBALS['wpavatar_ut']['scripts'][ $h ] = array( 'registered' => true, 'src' => $src, 'deps' => $deps ); }
function wp_enqueue_script( $h, $src = '', $deps = array(), $ver = false, $in_footer = false ) {
	$GLOBALS['wpavatar_ut']['scripts'][ $h ] = array( 'enqueued' => true, 'src' => $src, 'deps' => $deps );
}
function wp_localize_script( $h, $obj, $data ) { $GLOBALS['wpavatar_ut']['localized'][ $h ][ $obj ] = $data; }
function get_bloginfo( $show = '' ) { return 'version' === $show ? '6.8' : 'Test Site'; }
function get_sites( $args = array() ) { return $GLOBALS['wpavatar_ut']['sites']; }
function switch_to_blog( $id ) { return true; }
function restore_current_blog() { return true; }
function get_comments( $args = array() ) { return array(); }
function get_users( $args = array() ) { return array(); }
function get_avatar( $id_or_email, $size = 96, $default = '', $alt = '', $args = array() ) { return '<img src="https://cravatar.com/avatar/test">'; }
function get_comment_link( $c ) { return 'https://site.invalid/#comment-1'; }
function get_the_ID() { return 1; }
function get_post_field( $f, $id ) { return 1; }
function is_email( $v ) { return false !== filter_var( $v, FILTER_VALIDATE_EMAIL ); }
function get_user_by( $f, $v ) { return false; }
function wp_get_current_user() { return (object) array( 'ID' => 1, 'display_name' => 'Admin' ); }
function get_current_user_id() { return 1; }

// Load vendored kit and plugin files.
require_once $root . '/lib/wenpai-admin-ui/php/load.php';
do_action( 'plugins_loaded' );

require_once $root . '/includes/functions.php';
require_once $root . '/includes/core.php';
require_once $root . '/includes/admin/class-suite-integration.php';
require_once $root . '/includes/admin/class-admin-views.php';
require_once $root . '/includes/admin.php';
require_once $root . '/includes/multisite.php';
require_once $root . '/includes/marketing.php';
require_once $root . '/includes/wpcy-compatibility.php';

\WPAvatar\SuiteIntegration::init();
\WPAvatar\Marketing::init();

$passed = 0;
$failed = 0;
$assert = static function ( bool $cond, string $msg ) use ( &$passed, &$failed ): void {
	if ( $cond ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$msg}\n" );
	}
};

// 1. L0 Contract #1: Wenpai_Admin_Menu::register (standalone & WPCY-grouped) + register_plugin_links.
$GLOBALS['wpavatar_ut']['options_pages'] = array();
$GLOBALS['wpavatar_ut']['submenus']      = array();
\Wenpai_Admin_Menu::reset_for_tests();
\WPAvatar\Settings::add_admin_menu();
$hook_standalone = $GLOBALS['wpavatar_ut']['options_pages']['wpavatar-settings']['hook'] ?? '';
$assert( 'settings_page_wpavatar-settings' === $hook_standalone, 'standalone menu registers under Settings as settings_page_wpavatar-settings' );
$assert( isset( $GLOBALS['wpavatar_ut']['options_pages']['wpavatar-settings'] ), 'standalone menu uses add_options_page via Wenpai_Admin_Menu::register' );

$GLOBALS['wpavatar_ut']['options_pages'] = array();
$GLOBALS['wpavatar_ut']['submenus']      = array();
\Wenpai_Admin_Menu::reset_for_tests();
$suite_parent_cb = static function () { return 'wpcy'; };
add_filter( 'wenpai_admin_ui_suite_parent_slug', $suite_parent_cb );
\WPAvatar\Settings::add_admin_menu();
$hook_grouped = $GLOBALS['wpavatar_ut']['submenus']['wpavatar-settings']['hook'] ?? '';
$assert( 'wpcy_page_wpavatar-settings' === $hook_grouped && empty( $GLOBALS['wpavatar_ut']['options_pages'] ), 'WPCY-grouped menu registers under wpcy parent without duplicate Settings page' );
remove_filter( 'wenpai_admin_ui_suite_parent_slug', $suite_parent_cb );

\WPAvatar\SuiteIntegration::register_plugin_links();
$action_links = apply_filters( 'plugin_action_links_wpavatar/wpavatar.php', array() );
$assert( ! empty( $action_links ) && false !== strpos( $action_links[0], 'wpavatar-settings' ), 'register_plugin_links prepends settings action link' );
$row_meta = apply_filters( 'plugin_row_meta', array(), 'wpavatar/wpavatar.php' );
$row_meta_str = implode( ' ', $row_meta );
$assert( false !== strpos( $row_meta_str, 'https://wpcy.com/document' ) && false !== strpos( $row_meta_str, '>文档<' ) && false === strpos( $row_meta_str, '问题反馈' ), 'plugin_row_meta includes official wpcy.com/document docs link and omits 问题反馈 (D-56)' );

// 2. L0 Contract #2: wenpai_plugin_display white-label resolution & official link hiding.
$default_disp = \WPAvatar\SuiteIntegration::display();
$assert( '文派头像' === $default_disp['brand'] && 'https://wpcy.com/document' === $default_disp['docs_url'] && ! $default_disp['whitelabel'], 'default display resolves WenPai brand and docs URL' );

$wl_cb = static function ( $d ) {
	$d['brand']      = '企业头像中心';
	$d['whitelabel'] = true;
	$d['hide_links'] = true;
	return $d;
};
add_filter( 'wenpai_plugin_display', $wl_cb );
$wl_disp = \WPAvatar\SuiteIntegration::display();
$assert( '企业头像中心' === $wl_disp['brand'] && $wl_disp['whitelabel'], 'white-label filter overrides brand and sets whitelabel=true' );
$assert( '' === $wl_disp['docs_url'] && '' === $wl_disp['cravatar_url'] && '' === $wl_disp['feedback_url'] && '' === $wl_disp['homepage_url'], 'white-label hides all official wpcy.com/cravatar.com/forum links' );
remove_filter( 'wenpai_plugin_display', $wl_cb );

// 3. L0 Contract #3: wenpai_site_diagnostics + wenpai_admin_ui_site_diagnostics (secret-free & path-safe).
$diag       = apply_filters( 'wenpai_site_diagnostics', array() );
$diag_alias = apply_filters( 'wenpai_admin_ui_site_diagnostics', array() );
$assert( isset( $diag['wpavatar'] ) && '1.9.7' === $diag['wpavatar']['version'], 'wenpai_site_diagnostics registers wpavatar entry with version' );
$assert( isset( $diag_alias['wpavatar'] ) && $diag_alias['wpavatar']['summary'] === $diag['wpavatar']['summary'], 'wenpai_admin_ui_site_diagnostics alias matches wenpai_site_diagnostics' );
$diag_json = (string) json_encode( $diag['wpavatar'] );
$assert( false === strpos( $diag_json, $tmp_base ) && false === strpos( $diag_json, WP_CONTENT_DIR ), 'diagnostics never exposes raw server filesystem path' );
$assert( false === strpos( $diag_json, '@' ), 'diagnostics never exposes user email addresses' );
$assert( isset( $diag['wpavatar']['details']['active_host'], $diag['wpavatar']['details']['cache_writable'], $diag['wpavatar']['details']['multisite_mode'], $diag['wpavatar']['details']['wp_version'], $diag['wpavatar']['details']['php_version'] ), 'diagnostics details include required secret-free runtime facts' );

// 4. L0 Contract #4: wpcy_service_status keyed by 'cravatar'.
$GLOBALS['wpavatar_ut']['options']['wpavatar_enable_cravatar'] = 1;
$GLOBALS['wpavatar_ut']['options']['wpavatar_cdn_type']        = 'cravatar_route';
$GLOBALS['wpavatar_ut']['options']['wpavatar_cravatar_route']  = 'cravatar.com';
$st_ok = apply_filters( 'wpcy_service_status', array(), array() );
$assert( isset( $st_ok['cravatar'] ) && 'ok' === $st_ok['cravatar']['state'] && false !== strpos( $st_ok['cravatar']['action_url'], 'wpavatar-settings' ), 'wpcy_service_status[cravatar] reports ok state and direct URL' );

$GLOBALS['wpavatar_ut']['options']['wpavatar_enable_cravatar'] = 0;
$st_off = apply_filters( 'wpcy_service_status', array(), array() );
$assert( isset( $st_off['cravatar'] ) && 'off' === $st_off['cravatar']['state'], 'wpcy_service_status[cravatar] reports off when disabled' );
$GLOBALS['wpavatar_ut']['options']['wpavatar_enable_cravatar'] = 1;

// 5. Asset scoping across standalone, WPCY-nested, Network Admin, and unrelated screens.
$reset_assets = static function (): void {
	$GLOBALS['wpavatar_ut']['styles']    = array();
	$GLOBALS['wpavatar_ut']['scripts']   = array();
	$GLOBALS['wpavatar_ut']['localized'] = array();
	$_GET                                = array();
};

$reset_assets();
\WPAvatar\Settings::enqueue_assets( 'index.php' );
$assert( empty( $GLOBALS['wpavatar_ut']['styles'] ) && empty( $GLOBALS['wpavatar_ut']['scripts'] ), 'unrelated index.php screen enqueues nothing' );

$reset_assets();
\WPAvatar\Settings::enqueue_assets( 'options-general.php' );
$assert( empty( $GLOBALS['wpavatar_ut']['styles'] ) && empty( $GLOBALS['wpavatar_ut']['scripts'] ), 'unrelated options-general.php screen enqueues nothing' );

foreach ( array( 'settings_page_wpavatar-settings', 'wpcy_page_wpavatar-settings', 'settings_page_wpavatar-network' ) as $valid_hook ) {
	$reset_assets();
	\WPAvatar\Settings::enqueue_assets( $valid_hook );
	$assert( ! empty( $GLOBALS['wpavatar_ut']['styles']['wenpai-admin-ui']['enqueued'] ), "{$valid_hook} enqueues wenpai-admin-ui kit CSS" );
	$assert( ! empty( $GLOBALS['wpavatar_ut']['styles']['wpavatar-admin']['enqueued'] ), "{$valid_hook} enqueues wpavatar-admin.css" );
	$assert( ! empty( $GLOBALS['wpavatar_ut']['scripts']['wpavatar-admin']['enqueued'] ), "{$valid_hook} enqueues wpavatar-admin.js" );
}

// 6. Cravatar-only simplification: legacy third_party & deprecated .cn host normalization.
$legacy_cn_host                                                   = 'cravatar' . '.cn';
$GLOBALS['wpavatar_ut']['options']['wpavatar_cdn_type']           = 'third_party';
$GLOBALS['wpavatar_ut']['options']['wpavatar_third_party_mirror'] = 'libravatar.org';
$GLOBALS['wpavatar_ut']['options']['wpavatar_cravatar_route']     = $legacy_cn_host;
$assert( 'cravatar_route' === wpavatar_sanitize_cdn_type( 'third_party' ), 'wpavatar_sanitize_cdn_type normalizes legacy third_party to cravatar_route' );
$assert( 'cravatar.com' === wpavatar_sanitize_cravatar_route( $legacy_cn_host ), 'wpavatar_sanitize_cravatar_route normalizes deprecated .cn host to cravatar.com' );
$assert( 'cravatar.com' === wpavatar_get_cdn_domain(), 'wpavatar_get_cdn_domain smoothly falls back legacy third_party + deprecated host to cravatar.com' );

// 7. Marketing lazy CSS: NOT printed when no shortcode renders, printed once after shortcode renders.
\WPAvatar\Marketing::reset_for_tests();
ob_start();
do_action( 'wp_head' );
do_action( 'wp_footer' );
$no_sc_out = (string) ob_get_clean();
$assert( '' === $no_sc_out, 'marketing CSS is NOT printed when no marketing shortcode renders' );

\WPAvatar\Marketing::render_latest_commenters( array() );
ob_start();
do_action( 'wp_footer' );
$with_sc_out = (string) ob_get_clean();
$assert( false !== strpos( $with_sc_out, 'wpavatar-marketing-css' ), 'marketing CSS prints in wp_footer after marketing shortcode renders' );

ob_start();
do_action( 'wp_footer' );
$second_footer = (string) ob_get_clean();
$assert( '' === $second_footer, 'marketing CSS prints at most once per request' );

// 8. Real rendering of all 5 views with zero PHP notices/warnings and strict UI hygiene checks.
$GLOBALS['wpavatar_ut']['options']['wpavatar_cdn_type']       = 'cravatar_route';
$GLOBALS['wpavatar_ut']['options']['wpavatar_cravatar_route'] = 'cravatar.com';
$GLOBALS['wpavatar_ut']['options']['wpavatar_enable_cache']   = 1;
$GLOBALS['wpavatar_ut']['options']['wpavatar_cache_expire']   = 7;

$render_view = static function ( string $tab, bool $is_network = false ): string {
	ob_start();
	\WPAvatar\AdminViews::render_page( $tab, $is_network );
	return (string) ob_get_clean();
};

$views = array(
	'overview' => $render_view( 'overview', false ),
	'delivery' => $render_view( 'delivery', false ),
	'embeds'   => $render_view( 'embeds', false ),
	'network'  => $render_view( 'network', true ),
	'help'     => $render_view( 'help', false ),
);

foreach ( $views as $name => $html ) {
	$assert( '' !== trim( $html ), "view {$name} renders non-empty HTML" );
	$assert( false !== strpos( $html, 'data-wenpai-product="wpavatar"' ), "view {$name} uses Wenpai_Admin_Shell product wrapper" );
	$assert( false === stripos( $html, 'weavatar' ) && false === stripos( $html, 'libravatar' ) && false === strpos( $html, 'third_party' ), "view {$name} contains zero third-party mirror UI references" );
	$assert( false === strpos( $html, 'cravatar' . '.cn' ), "view {$name} contains zero deprecated .cn host downgrade" );
	$assert( false === strpos( $html, 'wpavatar.com' ), "view {$name} contains zero retired wpavatar.com links" );
	$assert( false === strpos( $html, 'status-dot' ), "view {$name} contains zero status-dot" );
	$assert( false === strpos( $html, 'window.confirm' ), "view {$name} contains zero window.confirm" );
	$assert( false === strpos( $html, 'style="' ), "view {$name} contains zero inline style attributes" );
	$assert( false === strpos( $html, '—' ), "view {$name} contains zero em-dashes" );
}

// Check specific content assertions per view.
$assert( false !== strpos( $views['overview'], 'wpavatar_check_cache' ) && false !== strpos( $views['overview'], 'wpavatar_purge_cache' ), 'overview wires check/purge cache actions' );
$assert( false !== strpos( $views['delivery'], 'value="cravatar.com"' ) && false !== strpos( $views['delivery'], 'wpavatar-fallback-picker' ), 'delivery renders cravatar.com default and 5-up PNG picker' );
$assert( false !== strpos( $views['embeds'], '[wpavatar_latest_commenters]' ) && false !== strpos( $views['embeds'], '{wpavatar_username}' ), 'embeds lists community wall shortcodes and menu tags' );
$assert( false !== strpos( $views['network'], 'wpavatar_check_all_cache' ) && false !== strpos( $views['network'], 'wpavatar_purge_all_cache' ), 'network wires network cache check/purge actions' );
$assert( false !== strpos( $views['network'], 'wpavatar_import_site_settings' ) && false !== strpos( $views['network'], 'wpavatar_apply_to_all_sites' ), 'network wires import and bulk apply forms' );
$assert( false !== strpos( $views['help'], 'https://wpcy.com/document' ), 'help links to official https://wpcy.com/document' );
$assert( false !== strpos( $views['help'], 'wpcy-synergy' ) && false !== strpos( $views['help'], '文派叶子' ) && false !== strpos( $views['help'], '自动接管基础头像加速并汇总诊断' ) && false === strpos( $views['help'], 'wpmind' ) && false === strpos( $views['help'], 'wpsss' ) && false === strpos( $views['help'], '生态伙伴' ), 'help affiliated_plugins strictly allows wp-china-yes only with no drawer/partners' );

// White-label help view hides official links and WPCY synergy.
add_filter( 'wenpai_plugin_display', $wl_cb );
$wl_help = $render_view( 'help', false );
$assert( false === strpos( $wl_help, 'https://wpcy.com' ) && false === strpos( $wl_help, 'https://cravatar.com' ), 'white-label help view hides all wpcy.com and cravatar.com links' );
remove_filter( 'wenpai_plugin_display', $wl_cb );

// 9. Track 1 DB White-Label alignment: topbar name, footer version, custom URLs, logo/icon_style, and empty-brand hide_links.
$db_wl_cb = static function ( $d ) {
	$d['brand']        = '测试数字工坊 · 头像';
	$d['whitelabel']   = true;
	$d['hide_links']   = true;
	$d['help_url']     = 'https://agency.example.com/help';
	$d['docs_url']     = 'https://agency.example.com/docs';
	$d['feedback_url'] = 'https://agency.example.com/feedback';
	$d['icon_style']   = 'font';
	$d['logo_url']     = 'https://agency.example.com/logo.svg';
	$d['hide_logo']    = false;
	return $d;
};
add_filter( 'wenpai_plugin_display', $db_wl_cb );
$db_disp = \WPAvatar\SuiteIntegration::display();
$assert( '测试数字工坊 · 头像' === $db_disp['name'], 'DB white-label updates display[name] from brand when name was not explicitly customized' );
$assert( true === $db_disp['whitelabel'] && true === $db_disp['hide_links'], 'DB white-label propagates whitelabel and hide_links flags' );
$assert( 'https://agency.example.com/help' === $db_disp['help_url'], 'DB white-label propagates custom help_url' );
$assert( 'https://agency.example.com/docs' === $db_disp['docs_url'], 'DB white-label preserves custom docs_url' );
$assert( 'https://agency.example.com/feedback' === $db_disp['feedback_url'], 'DB white-label preserves custom feedback_url' );
$assert( 'font' === $db_disp['icon_style'] && 'https://agency.example.com/logo.svg' === $db_disp['logo_url'] && false === $db_disp['hide_logo'], 'DB white-label propagates icon_style, logo_url, hide_logo' );
$db_ctx   = \WPAvatar\AdminViews::build_context( 'overview', false, $db_disp );
$db_shell = \WPAvatar\AdminViews::build_shell_args( $db_ctx );
$assert( '测试数字工坊 · 头像' === $db_shell['name'], 'topbar shell name uses white-label brand instead of 文派头像' );
$assert( '测试数字工坊 · 头像 ' . WPAVATAR_VERSION === $db_shell['version'], 'footer version uses white-label brand instead of WPAvatar' );
$assert( 'https://agency.example.com/help' === $db_shell['help_url'], 'topbar shell honors custom help_url' );
$assert( false !== strpos( $db_shell['mark_html'], 'https://agency.example.com/logo.svg' ), 'topbar mark_html honors custom logo_url' );
$db_html = $render_view( 'overview', false );
$assert( false !== strpos( $db_html, '<span class="wenpai-name">测试数字工坊 · 头像</span>' ), 'rendered topbar displays white-label brand' );
$assert( false !== strpos( $db_html, '测试数字工坊 · 头像 ' . WPAVATAR_VERSION ), 'rendered footer displays white-label brand version' );
$assert( false === strpos( $db_html, '<span>WPAvatar ' ), 'rendered footer omits hardcoded WPAvatar under white-label' );
$assert( false === strpos( $db_html, 'style="' ), 'white-label rendered HTML keeps zero inline style attributes' );
remove_filter( 'wenpai_plugin_display', $db_wl_cb );

// hide_logo=true clears topbar mark_html, and icon_style=font switches to kit user icon.
$hide_logo_cb = static function ( $d ) {
	$d['whitelabel'] = true;
	$d['hide_logo']  = true;
	return $d;
};
add_filter( 'wenpai_plugin_display', $hide_logo_cb );
$assert( '' === \WPAvatar\SuiteIntegration::mark_html(), 'hide_logo=true suppresses topbar mark_html' );
remove_filter( 'wenpai_plugin_display', $hide_logo_cb );

$font_icon_cb = static function ( $d ) {
	$d['whitelabel'] = true;
	$d['icon_style'] = 'font';
	return $d;
};
add_filter( 'wenpai_plugin_display', $font_icon_cb );
$assert( \Wenpai_Admin_Icons::svg( 'user' ) === \WPAvatar\SuiteIntegration::mark_html(), 'icon_style=font renders monochrome kit user icon' );
remove_filter( 'wenpai_plugin_display', $font_icon_cb );

$default_mark = \WPAvatar\SuiteIntegration::mark_html();
$assert( false !== strpos( $default_mark, 'wpavatar-brand-mark-svg' ), 'default topbar mark_html renders bundled cravatar-rounded.svg with brand class' );
$assert( false !== strpos( $default_mark, 'aria-hidden="true"' ) && false !== strpos( $default_mark, 'focusable="false"' ), 'default topbar brand mark SVG includes a11y attributes' );
$assert( false !== strpos( $default_mark, '#1C4DC3' ) && false !== strpos( $default_mark, 'viewBox="0 0 64 64"' ), 'default topbar brand mark SVG contains Cravatar rounded vector artwork' );

// hide_links=true works cleanly even when brand_name is empty/unchanged (strips wpcy.com from plugins.php row meta).
$empty_brand_hide_cb = static function ( $d ) {
	$d['whitelabel'] = true;
	$d['hide_links'] = true;
	return $d;
};
add_filter( 'wenpai_plugin_display', $empty_brand_hide_cb );
$eb_disp = \WPAvatar\SuiteIntegration::display();
$assert( true === $eb_disp['whitelabel'] && true === $eb_disp['hide_links'], 'hide_links=true activates even when brand_name is empty' );
$assert( '' === $eb_disp['homepage_url'] && '' === $eb_disp['docs_url'] && '' === $eb_disp['feedback_url'], 'hide_links=true strips default wpcy.com URLs even when brand_name is empty' );
$assert( '头像' === \WPAvatar\SuiteIntegration::footer_plugin_name( $eb_disp ), 'empty-brand white-label footer falls back to neutral 头像' );
$eb_meta = apply_filters(
	'plugin_row_meta',
	array( '<a href="https://wpcy.com/avatar">Visit plugin site</a>' ),
	'wpavatar/wpavatar.php'
);
$assert( false === strpos( implode( ' ', $eb_meta ), 'wpcy.com' ), 'plugins.php row meta strips wpcy.com when hide_links=true even if brand_name is empty' );
remove_filter( 'wenpai_plugin_display', $empty_brand_hide_cb );

// Explicit hide_links=false under white-label is honored.
$keep_links_cb = static function ( $d ) {
	$d['brand']      = '测试数字工坊 · 头像';
	$d['whitelabel'] = true;
	$d['hide_links'] = false;
	return $d;
};
add_filter( 'wenpai_plugin_display', $keep_links_cb );
$kl_disp = \WPAvatar\SuiteIntegration::display();
$assert( true === $kl_disp['whitelabel'] && false === $kl_disp['hide_links'], 'explicit hide_links=false is honored under white-label' );
$assert( 'https://wpcy.com/document' === $kl_disp['docs_url'], 'explicit hide_links=false retains default docs_url' );
remove_filter( 'wenpai_plugin_display', $keep_links_cb );

$assert( empty( $php_issues ), 'zero PHP notices/warnings/deprecations during all tests: ' . implode( '; ', $php_issues ) );

// Cleanup temp directory.
@rmdir( $cache );
@rmdir( $content . '/uploads' );
@rmdir( $content );
@rmdir( $tmp_base );

echo "WPAvatar v0.15.0 + L0 unit tests: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
