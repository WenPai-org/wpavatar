<?php
/**
 * Offline unit tests for WPAvatar Golden Vertical Slice:
 * - MULTISITE-STD-2026-20 (M1 store, lock enforcement, provenance badges, hide-subsite-menu, wp_delete_site)
 * - SuiteRegistrar + D-54 Help page UsageBeacon telemetry opt-in (default OFF, zero PII, white-label suppression)
 * - DEMO-STD-2026-21 DemoFixtures (prod guard, idempotent backup/seed, empty/demo/error/multisite, exact reset)
 * - Declarative .tushuo/wpavatar.json recipe selectors & .distignore / file-budget invariants
 *
 * Run: php tests/unit-golden-slice-v0162.php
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
$tmp_base = sys_get_temp_dir() . '/wpavatar-golden-tests-' . getmypid();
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
define( 'WENPAI_CORE_UNIT_TEST', true );

$wp_version = '6.8';

if ( ! class_exists( 'WP_Error', false ) ) {
	class WP_Error {
		private string $code;
		private string $message;
		private $data;
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = (string) $code;
			$this->message = (string) $message;
			$this->data    = $data;
		}
		public function get_error_code(): string { return $this->code; }
		public function get_error_message(): string { return $this->message; }
		public function get_error_data() { return $this->data; }
	}
}

$GLOBALS['wpavatar_gs'] = array(
	'blog_options'   => array( 1 => array(), 2 => array() ),
	'site_options'   => array(),
	'filters'        => array(),
	'actions'        => array(),
	'crons'          => array(),
	'options_pages'  => array(),
	'submenus'       => array(),
	'is_multisite'   => false,
	'is_network'     => false,
	'current_blog'   => 1,
	'blog_stack'     => array(),
	'env_type'       => 'local',
	'caps'           => array(
		'manage_options'         => true,
		'manage_network_options' => true,
	),
	'sites'          => array(
		1 => (object) array( 'blog_id' => 1, 'domain' => 'main.invalid', 'path' => '/' ),
		2 => (object) array( 'blog_id' => 2, 'domain' => 'sub.invalid', 'path' => '/' ),
	),
);

function is_wp_error( $thing ) { return $thing instanceof WP_Error; }
function wp_get_environment_type() { return (string) $GLOBALS['wpavatar_gs']['env_type']; }
function is_multisite() { return (bool) $GLOBALS['wpavatar_gs']['is_multisite']; }
function is_network_admin() { return (bool) $GLOBALS['wpavatar_gs']['is_network']; }
function get_current_blog_id() { return (int) $GLOBALS['wpavatar_gs']['current_blog']; }
function get_site( $blog_id ) { return $GLOBALS['wpavatar_gs']['sites'][ (int) $blog_id ] ?? null; }
function get_sites( $args = array() ) { unset( $args ); return array_values( $GLOBALS['wpavatar_gs']['sites'] ); }
function switch_to_blog( $blog_id ) {
	$GLOBALS['wpavatar_gs']['blog_stack'][] = $GLOBALS['wpavatar_gs']['current_blog'];
	$GLOBALS['wpavatar_gs']['current_blog'] = (int) $blog_id;
	if ( ! isset( $GLOBALS['wpavatar_gs']['blog_options'][ (int) $blog_id ] ) ) {
		$GLOBALS['wpavatar_gs']['blog_options'][ (int) $blog_id ] = array();
	}
	return true;
}
function restore_current_blog() {
	$prev = array_pop( $GLOBALS['wpavatar_gs']['blog_stack'] );
	if ( null !== $prev ) {
		$GLOBALS['wpavatar_gs']['current_blog'] = (int) $prev;
	}
	return true;
}
function get_option( $name, $default = false ) {
	$bid = get_current_blog_id();
	return array_key_exists( $name, $GLOBALS['wpavatar_gs']['blog_options'][ $bid ] )
		? $GLOBALS['wpavatar_gs']['blog_options'][ $bid ][ $name ]
		: $default;
}
function update_option( $name, $value, $autoload = null ) {
	unset( $autoload );
	$bid = get_current_blog_id();
	$GLOBALS['wpavatar_gs']['blog_options'][ $bid ][ $name ] = $value;
	return true;
}
function delete_option( $name ) {
	$bid = get_current_blog_id();
	unset( $GLOBALS['wpavatar_gs']['blog_options'][ $bid ][ $name ] );
	return true;
}
function delete_blog_option( $blog_id, $name ) {
	unset( $GLOBALS['wpavatar_gs']['blog_options'][ (int) $blog_id ][ $name ] );
	return true;
}
function get_site_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wpavatar_gs']['site_options'] )
		? $GLOBALS['wpavatar_gs']['site_options'][ $name ]
		: $default;
}
function update_site_option( $name, $value ) {
	$GLOBALS['wpavatar_gs']['site_options'][ $name ] = $value;
	return true;
}
function delete_site_option( $name ) {
	unset( $GLOBALS['wpavatar_gs']['site_options'][ $name ] );
	return true;
}
function wpavatar_get_option( $option_name, $default = false ) {
	return \WPAvatar\MultisiteStore::read_effective_option( (string) $option_name, $default );
}
function current_user_can( $cap ) { return ! empty( $GLOBALS['wpavatar_gs']['caps'][ $cap ] ); }
function is_super_admin() { return ! empty( $GLOBALS['wpavatar_gs']['caps']['manage_network_options'] ); }
function add_filter( $tag, $cb, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['wpavatar_gs']['filters'][ $tag ][ $priority ][] = array( $cb, $accepted_args );
	return true;
}
function remove_filter( $tag, $cb, $priority = 10 ) {
	if ( empty( $GLOBALS['wpavatar_gs']['filters'][ $tag ][ $priority ] ) ) {
		return false;
	}
	foreach ( $GLOBALS['wpavatar_gs']['filters'][ $tag ][ $priority ] as $i => $item ) {
		if ( $item[0] === $cb ) {
			unset( $GLOBALS['wpavatar_gs']['filters'][ $tag ][ $priority ][ $i ] );
		}
	}
	return true;
}
function apply_filters( $tag, $value, ...$args ) {
	if ( empty( $GLOBALS['wpavatar_gs']['filters'][ $tag ] ) ) {
		return $value;
	}
	$buckets = $GLOBALS['wpavatar_gs']['filters'][ $tag ];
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
	$GLOBALS['wpavatar_gs']['actions'][ $tag ][ $priority ][] = array( $cb, $accepted_args );
	return add_filter( $tag, $cb, $priority, $accepted_args );
}
function do_action( $tag, ...$args ) {
	if ( empty( $GLOBALS['wpavatar_gs']['actions'][ $tag ] ) ) {
		return;
	}
	$buckets = $GLOBALS['wpavatar_gs']['actions'][ $tag ];
	ksort( $buckets );
	foreach ( $buckets as $callbacks ) {
		foreach ( $callbacks as $item ) {
			call_user_func_array( $item[0], array_slice( $args, 0, max( 0, (int) $item[1] ) ) );
		}
	}
}
function wp_next_scheduled( $hook ) { return $GLOBALS['wpavatar_gs']['crons'][ $hook ] ?? false; }
function wp_schedule_event( $ts, $recurrence, $hook ) { $GLOBALS['wpavatar_gs']['crons'][ $hook ] = compact( 'ts', 'recurrence' ); return true; }
function wp_clear_scheduled_hook( $hook ) { unset( $GLOBALS['wpavatar_gs']['crons'][ $hook ] ); return 1; }
function home_url( $path = '' ) { return 'https://example-cn-site.invalid/' . ltrim( (string) $path, '/' ); }
function wp_salt( $scheme = 'auth' ) { return 'unit-test-salt-' . $scheme; }
function get_locale() { return 'zh_CN'; }
function get_bloginfo( $show = '' ) { return 'version' === $show ? '6.8' : '示例站点'; }
function __( $text, $domain = null ) { unset( $domain ); return $text; }
function esc_html__( $text, $domain = null ) { unset( $domain ); return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( $text, $domain = null ) { unset( $domain ); return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ) { return (string) $url; }
function sanitize_key( $v ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $v ) ); }
function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_html_class( $v ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $v ); }
function absint( $v ) { return abs( (int) $v ); }
function rest_sanitize_boolean( $v ) { return filter_var( $v, FILTER_VALIDATE_BOOLEAN ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( (string) $url, $component ); }
function wp_normalize_path( $p ) { return str_replace( '\\', '/', (string) $p ); }
function trailingslashit( $p ) { return rtrim( (string) $p, '/\\' ) . '/'; }
function untrailingslashit( $p ) { return rtrim( (string) $p, '/\\' ); }
function wp_unslash( $v ) { return $v; }
function wp_mkdir_p( $p ) { return is_dir( $p ) || mkdir( $p, 0777, true ); }
function wp_delete_file( $f ) { if ( is_file( $f ) ) { @unlink( $f ); } }
function checked( $c, $cur = true, $echo = true ) { $r = (string) $c === (string) $cur ? ' checked="checked"' : ''; if ( $echo ) { echo $r; } return $r; }
function selected( $s, $cur = true, $echo = true ) { $r = (string) $s === (string) $cur ? ' selected="selected"' : ''; if ( $echo ) { echo $r; } return $r; }
function disabled( $d, $cur = true, $echo = true ) { $r = (string) $d === (string) $cur ? ' disabled="disabled"' : ''; if ( $echo ) { echo $r; } return $r; }
function admin_url( $p = '' ) { return 'https://site.invalid/wp-admin/' . ltrim( (string) $p, '/' ); }
function network_admin_url( $p = '' ) { return 'https://site.invalid/wp-admin/network/' . ltrim( (string) $p, '/' ); }
function plugins_url( $p = '', $plugin = '' ) { unset( $plugin ); return 'https://site.invalid/wp-content/plugins/wpavatar/lib/wenpai-admin-ui/' . ltrim( (string) $p, '/' ); }
function plugin_basename( $f ) { unset( $f ); return 'wpavatar/wpavatar.php'; }
function add_query_arg( $args, $url = '' ) { if ( is_string( $args ) ) { return $url; } $sep = false === strpos( (string) $url, '?' ) ? '?' : '&'; return $url . $sep . http_build_query( $args ); }
function add_options_page( $t, $l, $c, $s, $cb ) { $GLOBALS['wpavatar_gs']['options_pages'][ $s ] = compact( 't', 'l', 'c', 's' ); return 'settings_page_' . $s; }
function add_submenu_page( $p, $t, $l, $c, $s, $cb ) { $GLOBALS['wpavatar_gs']['submenus'][ $s ] = compact( 'p', 't', 'l', 'c', 's' ); return $p . '_page_' . $s; }
function remove_submenu_page( $p, $s ) { unset( $GLOBALS['wpavatar_gs']['submenus'][ $s ] ); return true; }
function wp_create_nonce( $action = -1 ) { return 'nonce-' . sanitize_key( (string) $action ); }
function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $display = true ) { $o = '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( wp_create_nonce( $action ) ) . '">'; if ( $display ) { echo $o; } return $o; }
function settings_fields( $group ) { echo '<input type="hidden" name="option_page" value="' . esc_attr( $group ) . '">'; wp_nonce_field( $group . '-options' ); }
function get_settings_errors( $s = '' ) { unset( $s ); return array(); }
function add_settings_error( $s, $c, $m, $t = 'error' ) { unset( $s, $c, $m, $t ); }
function wp_json_encode( $data ) { return json_encode( $data ); }
function wp_parse_args( $args, $defaults = array() ) { return is_array( $args ) ? array_merge( $defaults, $args ) : $defaults; }
function wp_kses( $string, $allowed_html = array() ) { unset( $allowed_html ); return (string) $string; }
function wp_kses_post( $data ) { return (string) $data; }
function wp_kses_allowed_html( $context = '' ) { unset( $context ); return array(); }

// Load dual-kernel kit + core and plugin modules.
require_once $root . '/lib/wenpai-admin-ui/php/load.php';
do_action( 'plugins_loaded' );

require_once $root . '/includes/functions.php';
require_once $root . '/includes/class-multisite-store.php';
require_once $root . '/includes/core.php';
require_once $root . '/includes/admin/class-multisite-ui.php';
require_once $root . '/includes/admin/class-telemetry.php';
require_once $root . '/includes/admin/class-suite-integration.php';
require_once $root . '/includes/admin/class-admin-views.php';
require_once $root . '/includes/admin.php';
require_once $root . '/includes/multisite.php';
require_once $root . '/includes/wpcy-compatibility.php';
require_once $root . '/includes/Demo/DemoCatalog.php';
require_once $root . '/includes/Demo/DemoFixtures.php';

\WPAvatar\SuiteIntegration::init();
\WPAvatar\Telemetry::init();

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

// === 1. SuiteRegistrar & D-54 UsageBeacon Opt-In (default OFF, zero PII) ===
$meta = \WenPai\PluginCore\Ecosystem\SuiteRegistrar::display_meta( 'wpavatar' );
$assert( '文派头像' === $meta['name'] && 'https://wpcy.com/document' === $meta['docs_url'], 'SuiteRegistrar registers wpavatar display_meta with wpcy.com docs URL' );

$beacon = \WenPai\PluginCore\Ecosystem\SuiteRegistrar::beacon( 'wpavatar' );
$assert( null !== $beacon, 'SuiteRegistrar attaches UsageBeacon for wpavatar' );
$assert( false === \WPAvatar\Telemetry::is_opted_in(), 'Telemetry opt-in defaults strictly to OFF' );
$assert( null !== $beacon && false === $beacon->is_opted_in() && false === $beacon->can_send(), 'UsageBeacon cannot send when opt-in is default OFF' );
$assert( empty( $GLOBALS['wpavatar_gs']['crons']['wenpai_core_usage_beacon_wpavatar'] ), 'No telemetry cron scheduled when opt-in is OFF' );

$diag = apply_filters( 'wenpai_site_diagnostics', array() );
$assert( isset( $diag['wpavatar']['multisite']['profile'] ) && 'M1' === $diag['wpavatar']['multisite']['profile'], 'SuiteRegistrar diagnostics reports multisite profile M1' );

// Help view renders D-54 opt-in toggle (unchecked by default) & wpcy.com docs link; white-label hides it.
ob_start();
\WPAvatar\AdminViews::render_page( 'help', false );
$help_html = (string) ob_get_clean();
$assert( false !== strpos( $help_html, 'data-wenpai-telemetry-card="1"' ), 'Help page renders D-54 telemetry card' );
$assert( false !== strpos( $help_html, 'data-wenpai-telemetry-toggle="1"' ) && false === strpos( $help_html, 'updates.wenpai.net' ), 'Help page renders telemetry toggle without leaking internal hostname' );
$assert( false === strpos( $help_html, 'checked="checked"' ), 'Help page telemetry toggle is unchecked by default' );

$wl_cb = static function ( $d ) {
	$d['whitelabel'] = true;
	$d['hide_links'] = true;
	return $d;
};
add_filter( 'wenpai_plugin_display', $wl_cb, 20 );
ob_start();
\WPAvatar\AdminViews::render_page( 'help', false );
$wl_help_html = (string) ob_get_clean();
remove_filter( 'wenpai_plugin_display', $wl_cb, 20 );
$assert( false === strpos( $wl_help_html, 'data-wenpai-telemetry-card="1"' ), 'White-label mode suppresses D-54 telemetry card completely' );

// Opt-in enables UsageBeacon with zero-PII payload.
\WPAvatar\Telemetry::set_opt_in( true );
$assert( true === \WPAvatar\Telemetry::is_opted_in() && null !== $beacon && true === $beacon->is_opted_in(), 'Telemetry::set_opt_in(true) enables UsageBeacon' );
$payload      = null !== $beacon ? $beacon->build_payload() : array();
$payload_json = (string) json_encode( $payload );
$assert( false === strpos( $payload_json, 'example-cn-site.invalid' ) && false === strpos( $payload_json, '@' ), 'UsageBeacon payload contains zero domain or email PII' );
$assert( ! empty( $payload['site_uuid'] ) && ! empty( $payload['extra']['enabled_features'] ), 'UsageBeacon payload includes anonymous site_uuid and enabled_features' );
\WPAvatar\Telemetry::set_opt_in( false );
$assert( empty( $GLOBALS['wpavatar_gs']['crons']['wenpai_core_usage_beacon_wpavatar'] ), 'Turning telemetry OFF clears scheduled cron' );

// === 2. Multisite M1 (MULTISITE-STD-2026-20) ===
$GLOBALS['wpavatar_gs']['is_multisite'] = true;
$GLOBALS['wpavatar_gs']['is_network']   = true;
$GLOBALS['wpavatar_gs']['site_options']['wpavatar_network_enabled'] = 1;
$GLOBALS['wpavatar_gs']['site_options']['wpavatar_network_enforce'] = 0;

$store = \WPAvatar\MultisiteStore::store( true );
$assert( null !== $store && \WenPai\PluginCore\Storage\MultisiteOptionStore::MODE_NETWORK_DEFAULT_SITE_OVERRIDE === $store->get_mode(), 'MultisiteStore uses M1 MODE_NETWORK_DEFAULT_SITE_OVERRIDE' );

\WPAvatar\MultisiteStore::save_network_values(
	array(
		'wpavatar_cravatar_route' => 'cravatar.com',
		'wpavatar_cache_expire'   => 14,
		'wpavatar_seo_alt'        => '%s全网',
	)
);
\WPAvatar\MultisiteStore::set_locked_keys( array( 'wpavatar_cravatar_route', 'wpavatar_enable_cravatar' ) );
$assert( in_array( 'wpavatar_cravatar_route', \WPAvatar\MultisiteStore::get_locked_keys(), true ), 'Network locked keys persisted via MultisiteStore' );

// Server-side tamper-proof lock enforcement on subsite POST.
$GLOBALS['wpavatar_gs']['is_network'] = false;
$tampered_locked = \WPAvatar\Settings::preserve_locked_option( 'cn.cravatar.com', 'cravatar.com', 'wpavatar_cravatar_route' );
$assert( 'cravatar.com' === $tampered_locked, 'Server-side lock enforcement blocks subsite overwrite of locked wpavatar_cravatar_route' );

$allowed_unlock = \WPAvatar\Settings::preserve_locked_option( 3, 14, 'wpavatar_cache_expire' );
$assert( 3 === $allowed_unlock, 'Unlocked field wpavatar_cache_expire allows subsite override' );
update_option( 'wpavatar_cache_expire', 3 );

// Provenance badges on subsite delivery screen.
$assert( 'network_locked' === \WPAvatar\MultisiteUI::field_provenance( 'wpavatar_cravatar_route' ), 'Locked field provenance resolves to network_locked' );
$assert( 'site_override' === \WPAvatar\MultisiteUI::field_provenance( 'wpavatar_cache_expire' ), 'Overridden field provenance resolves to site_override' );
$assert( 'network_default' === \WPAvatar\MultisiteUI::field_provenance( 'wpavatar_seo_alt' ), 'Inherited field provenance resolves to network_default' );

ob_start();
\WPAvatar\AdminViews::render_page( 'delivery', false );
$subsite_delivery_html = (string) ob_get_clean();
$assert( false !== strpos( $subsite_delivery_html, 'data-wenpai-ms-scope="site"' ), 'Subsite delivery view renders multisite_scope_banner (site scope)' );
$assert( false !== strpos( $subsite_delivery_html, '全网锁定' ), 'Subsite delivery view renders 全网锁定 provenance badge' );
$assert( false !== strpos( $subsite_delivery_html, '继承全网' ), 'Subsite delivery view renders 继承全网 provenance badge' );
$assert( false !== strpos( $subsite_delivery_html, '子站自定义' ), 'Subsite delivery view renders 子站自定义 provenance badge' );

// Network Admin views render scope banner, lock toggles, and hide-subsite-menu row.
$GLOBALS['wpavatar_gs']['is_network'] = true;
ob_start();
\WPAvatar\AdminViews::render_page( 'network', true );
$net_tab_html = (string) ob_get_clean();
$assert( false !== strpos( $net_tab_html, 'data-wenpai-ms-scope="network"' ), 'Network tab renders multisite_scope_banner (network scope)' );
$assert( false !== strpos( $net_tab_html, 'data-wenpai-ms-hide-menu="1"' ), 'Network tab renders network_hide_subsite_menu_row' );

ob_start();
\WPAvatar\AdminViews::render_page( 'delivery', true );
$net_delivery_html = (string) ob_get_clean();
$assert( false !== strpos( $net_delivery_html, 'data-wenpai-ms-lock-key="wpavatar_cravatar_route"' ) && false !== strpos( $net_delivery_html, 'data-wenpai-ms-lock-key="wpavatar_enable_cache"' ), 'Network delivery view renders inline network_lock_toggle controls' );

// Subsite menu hide policy (hidden for subsite admins, visible to Super Admins).
\WPAvatar\MultisiteStore::set_subsite_menu_hidden( true );
$assert( true === \WPAvatar\MultisiteStore::is_subsite_menu_hidden(), 'is_subsite_menu_hidden() returns true after enabling' );
$GLOBALS['wpavatar_gs']['is_network'] = false;
$GLOBALS['wpavatar_gs']['caps']['manage_network_options'] = false;
$assert( true === \WPAvatar\MultisiteStore::should_hide_subsite_menu(), 'should_hide_subsite_menu() is true for subsite admin' );
$GLOBALS['wpavatar_gs']['options_pages'] = array();
\Wenpai_Admin_Menu::reset_for_tests();
\WPAvatar\Settings::add_admin_menu();
$assert( empty( $GLOBALS['wpavatar_gs']['options_pages'] ), 'Subsite admin menu is hidden when hide-subsite-menu policy is ON' );

$GLOBALS['wpavatar_gs']['caps']['manage_network_options'] = true;
$assert( false === \WPAvatar\MultisiteStore::should_hide_subsite_menu(), 'Super Admin retains subsite menu visibility' );
\WPAvatar\MultisiteStore::set_subsite_menu_hidden( false );

// wp_delete_site cleanup hook cleans deleted subsite options and cache subdir.
\WPAvatar\MultisiteStore::register_cleanup_hook();
$site2_dir = $cache . '/site-2';
mkdir( $site2_dir, 0777, true );
file_put_contents( $site2_dir . '/sample.jpg', 'img' );
$GLOBALS['wpavatar_gs']['blog_options'][2]['wpavatar_cache_expire'] = 5;
$GLOBALS['wpavatar_gs']['blog_options'][2]['wpavatar_ms_store']     = array( 'wpavatar_cache_expire' => 5 );
do_action( 'wp_delete_site', (object) array( 'blog_id' => 2 ) );
$assert( ! isset( $GLOBALS['wpavatar_gs']['blog_options'][2]['wpavatar_cache_expire'] ) && ! isset( $GLOBALS['wpavatar_gs']['blog_options'][2]['wpavatar_ms_store'] ), 'wp_delete_site hook cleans deleted blog options' );
$assert( ! is_dir( $site2_dir ), 'wp_delete_site hook cleans deleted blog cache subdirectory' );

// === 3. DemoFixtures (DEMO-STD-2026-21) ===
$GLOBALS['wpavatar_gs']['is_multisite'] = false;
$GLOBALS['wpavatar_gs']['is_network']   = false;
$GLOBALS['wpavatar_gs']['blog_options'] = array(
	1 => array(
		'wpavatar_cravatar_route' => 'hk.cravatar.com',
		'wpavatar_cache_expire'   => 21,
		'wpavatar_seo_alt'        => '%s原站头像',
	),
	2 => array(
		'wpavatar_cache_expire' => 9,
	),
);
$GLOBALS['wpavatar_gs']['site_options'] = array();

// Production refusal without --allow-prod.
$GLOBALS['wpavatar_gs']['env_type'] = 'production';
$prod_err                           = \WPAvatar\Demo\DemoFixtures::seed( 'demo', false );
$assert( is_wp_error( $prod_err ) && 'wpavatar_demo_prod_blocked' === $prod_err->get_error_code(), 'DemoFixtures::seed refuses production without --allow-prod' );
$prod_reset_err = \WPAvatar\Demo\DemoFixtures::reset( false );
$assert( is_wp_error( $prod_reset_err ) && 'wpavatar_demo_prod_blocked' === $prod_reset_err->get_error_code(), 'DemoFixtures::reset refuses production without --allow-prod' );

// Explicit --allow-prod succeeds and switches to local for rest of tests.
$prod_ok = \WPAvatar\Demo\DemoFixtures::seed( 'demo', true );
$assert( ! is_wp_error( $prod_ok ) && 'demo' === $prod_ok['state'] && true === $prod_ok['active'], 'DemoFixtures::seed succeeds in production when --allow-prod is true' );
$GLOBALS['wpavatar_gs']['env_type'] = 'local';

// Idempotent second seed (error) preserves original pre-demo backup.
$err_res = \WPAvatar\Demo\DemoFixtures::seed( 'error' );
$assert( ! is_wp_error( $err_res ) && 'error' === $err_res['state'], 'DemoFixtures::seed(error) activates controlled error state' );
$err_stats  = \WPAvatar\Cache::get_cache_stats();
$err_notice = \WPAvatar\Demo\DemoFixtures::active_notice();
$assert( false === $err_stats['writable'] && null !== $err_notice && 'warn' === $err_notice['level'], 'Error demo state sets degraded writable=false and controlled notice without HTTP' );
$backup_after_second = get_option( \WPAvatar\Demo\DemoFixtures::BACKUP_OPTION );
$assert( 'hk.cravatar.com' === $backup_after_second['site']['wpavatar_cravatar_route']['value'] && 21 === $backup_after_second['site']['wpavatar_cache_expire']['value'], 'Second seed call is idempotent and preserves original pre-demo backup' );

// Multisite demo state seeds network defaults, locked cdn_source, and blog 2 override.
$GLOBALS['wpavatar_gs']['is_multisite'] = true;
$ms_res = \WPAvatar\Demo\DemoFixtures::seed( 'multisite' );
$assert( ! is_wp_error( $ms_res ) && 'multisite' === $ms_res['state'], 'DemoFixtures::seed(multisite) activates multisite fixture' );
$assert( in_array( 'wpavatar_cravatar_route', \WPAvatar\MultisiteStore::get_locked_keys(), true ), 'Multisite fixture locks cdn_source keys' );
$assert( 3 === ( $GLOBALS['wpavatar_gs']['blog_options'][2]['wpavatar_cache_expire'] ?? null ), 'Multisite fixture writes subsite override on blog 2' );
$all_stats_ms = \WPAvatar\Cache::get_all_cache_stats();
$assert( 2 === $all_stats_ms['site_count'] && 248 === $all_stats_ms['total_files'], 'Multisite fixture supplies deterministic 2-site cache summary' );

// Reset restores EXACT pre-demo state and leaves zero _wpavatar_demo_* keys.
$reset_res = \WPAvatar\Demo\DemoFixtures::reset();
$assert( ! is_wp_error( $reset_res ) && false === $reset_res['active'] && 'none' === $reset_res['state'] && false === $reset_res['has_backup'], 'DemoFixtures::reset clears active status and backup' );
$assert( 'hk.cravatar.com' === get_option( 'wpavatar_cravatar_route' ) && 21 === get_option( 'wpavatar_cache_expire' ) && '%s原站头像' === get_option( 'wpavatar_seo_alt' ), 'DemoFixtures::reset restores exact pre-demo option values' );
$assert( ! array_key_exists( 'wpavatar_custom_cdn', $GLOBALS['wpavatar_gs']['blog_options'][1] ), 'DemoFixtures::reset deletes options that did not exist before seeding' );
$demo_leftovers = array_filter(
	array_keys( $GLOBALS['wpavatar_gs']['blog_options'][1] ),
	static function ( $k ) { return 0 === strpos( (string) $k, '_wpavatar_demo_' ); }
);
$assert( empty( $demo_leftovers ), 'Zero _wpavatar_demo_* keys remain after DemoFixtures::reset' );

// === 4. Declarative .tushuo/wpavatar.json & Packaging / Budget Invariants ===
$recipe_path = $root . '/.tushuo/wpavatar.json';
$assert( is_file( $recipe_path ), '.tushuo/wpavatar.json exists' );
$recipe = json_decode( (string) file_get_contents( $recipe_path ), true );
$assert( is_array( $recipe ) && isset( $recipe['shots'] ) && 4 === count( $recipe['shots'] ), '.tushuo/wpavatar.json parses cleanly with 4 shots' );
$shot_names = array_map( static function ( $s ) { return (string) ( $s['name'] ?? '' ); }, $recipe['shots'] );
$assert( array( 'overview', 'source-and-cdn', 'local-cache', 'help-and-privacy' ) === $shot_names, '.tushuo/wpavatar.json defines exact 4 tutorial/storefront shots' );

// Verify rendered views match selectors referenced in .tushuo/wpavatar.json.
$GLOBALS['wpavatar_gs']['is_multisite'] = false;
\WPAvatar\Demo\DemoFixtures::seed( 'demo' );
ob_start();
\WPAvatar\AdminViews::render_page( 'overview', false );
$ov_html = (string) ob_get_clean();
ob_start();
\WPAvatar\AdminViews::render_page( 'delivery', false );
$del_html = (string) ob_get_clean();
\WPAvatar\Demo\DemoFixtures::reset();

$assert( false !== strpos( $ov_html, 'id="wpavatar-stat-cache"' ) && false !== strpos( $ov_html, 'id="wpavatar-test-email"' ) && false !== strpos( $ov_html, 'id="wpavatar-cache-refresh"' ), 'Overview view contains all tushuo overview shot selectors' );
$assert( false !== strpos( $del_html, 'id="wpavatar_enable_cravatar"' ) && false !== strpos( $del_html, 'id="wpavatar_cravatar_route"' ) && false !== strpos( $del_html, 'id="wpavatar_timeout"' ), 'Delivery view contains all tushuo source-and-cdn shot selectors' );
$assert( false !== strpos( $del_html, 'id="wpavatar_enable_cache"' ) && false !== strpos( $del_html, 'id="wpavatar_cache_expire"' ) && false !== strpos( $del_html, 'id="wpavatar-delivery-check"' ), 'Delivery view contains all tushuo local-cache shot selectors' );
$assert( false !== strpos( $help_html, 'data-wenpai-telemetry-card="1"' ) && false !== strpos( $help_html, 'https://wpcy.com/document' ) && false !== strpos( $help_html, 'id="wpcy-synergy"' ), 'Help view contains all tushuo help-and-privacy shot selectors' );

$distignore = (string) file_get_contents( $root . '/.distignore' );
$assert( false !== strpos( $distignore, '.tushuo' ), '.distignore excludes .tushuo from release zips' );

// Every business PHP file must stay <= 500 lines; DemoFixtures.php <= 320 lines.
$over_budget = array();
$it          = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/includes' ) );
foreach ( $it as $file ) {
	if ( ! $file->isFile() || 'php' !== $file->getExtension() ) {
		continue;
	}
	$lines = count( file( $file->getPathname() ) );
	if ( $lines > 500 ) {
		$over_budget[] = $file->getFilename() . ':' . $lines;
	}
}
$assert( empty( $over_budget ), 'All business PHP files under includes/ are <= 500 lines (' . implode( ', ', $over_budget ) . ')' );
$assert( count( file( $root . '/wpavatar.php' ) ) <= 500, 'wpavatar.php is <= 500 lines' );
$assert( count( file( $root . '/includes/Demo/DemoFixtures.php' ) ) <= 320, 'DemoFixtures.php is <= 320 lines' );
$assert( empty( $php_issues ), 'Zero PHP notices/warnings during Golden Slice unit tests: ' . implode( '; ', $php_issues ) );

@rmdir( $cache );
@rmdir( $content . '/uploads' );
@rmdir( $content );
@rmdir( $tmp_base );

echo "WPAvatar Golden Slice v0.16.2 unit tests: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
