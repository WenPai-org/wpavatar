<?php
/**
 * Wave-7 S2 native unlock gate, server-side guard, KPI empty-state, S8, and tushuo mask tests for WPAvatar.
 *
 * Run: php tests/unit-wave7-s2-and-kpi.php
 *
 * @package WPAvatar
 */

declare(strict_types=1);

error_reporting( E_ALL );

$root     = dirname( __DIR__ );
$tmp_base = sys_get_temp_dir() . '/wpavatar-wave7-tests-' . getmypid();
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

$GLOBALS['wpavatar_w7'] = array(
	'options' => array(
		'wpavatar_enable_cravatar'   => 1,
		'wpavatar_cdn_type'          => 'cravatar_route',
		'wpavatar_cravatar_route'    => 'cravatar.com',
		'wpavatar_enable_cache'      => 0,
		'wpavatar_wpcy_synergy_sync' => 0,
	),
	'filters' => array(),
	'actions' => array(),
);

function add_filter( $tag, $cb, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['wpavatar_w7']['filters'][ $tag ][ $priority ][] = array( $cb, $accepted_args );
	return true;
}
function remove_all_filters( $tag ) {
	unset( $GLOBALS['wpavatar_w7']['filters'][ $tag ] );
	return true;
}
function has_filter( $tag, $cb = false ) {
	if ( empty( $GLOBALS['wpavatar_w7']['filters'][ $tag ] ) ) {
		return false;
	}
	if ( false === $cb ) {
		return true;
	}
	foreach ( $GLOBALS['wpavatar_w7']['filters'][ $tag ] as $p => $list ) {
		foreach ( $list as $item ) {
			if ( $item[0] === $cb ) {
				return $p;
			}
		}
	}
	return false;
}
function apply_filters( $tag, $value, ...$args ) {
	if ( empty( $GLOBALS['wpavatar_w7']['filters'][ $tag ] ) ) {
		return $value;
	}
	ksort( $GLOBALS['wpavatar_w7']['filters'][ $tag ] );
	foreach ( $GLOBALS['wpavatar_w7']['filters'][ $tag ] as $list ) {
		foreach ( $list as $item ) {
			$call  = array_slice( array_merge( array( $value ), $args ), 0, max( 1, (int) $item[1] ) );
			$value = call_user_func_array( $item[0], $call );
		}
	}
	return $value;
}
function add_action( $tag, $cb, $priority = 10, $accepted_args = 1 ) {
	return add_filter( $tag, $cb, $priority, $accepted_args );
}
function __( $t, $d = '' ) { unset( $d ); return (string) $t; }
function esc_html__( $t, $d = '' ) { unset( $d ); return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( $t, $d = '' ) { unset( $d ); return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $u ) { return (string) $u; }
function esc_html_e( $t, $d = '' ) { echo esc_html__( $t, $d ); }
function esc_attr_e( $t, $d = '' ) { echo esc_attr__( $t, $d ); }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function absint( $v ) { return abs( (int) $v ); }
function sanitize_html_class( $c ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $c ); }
function wp_parse_args( $a, $d = array() ) { return array_merge( (array) $d, (array) $a ); }
function wp_parse_url( $u, $c = -1 ) { return parse_url( (string) $u, $c ); }
function wp_kses( $h, $a ) { unset( $a ); return (string) $h; }
function wp_kses_allowed_html( $c = '' ) { unset( $c ); return array(); }
function wp_normalize_path( $p ) { return str_replace( '\\', '/', (string) $p ); }
function untrailingslashit( $s ) { return rtrim( (string) $s, '/\\' ); }
function trailingslashit( $s ) { return untrailingslashit( $s ) . '/'; }
function checked( $a, $b = true, $echo = true ) {
	$r = (bool) $a === (bool) $b ? ' checked="checked"' : '';
	if ( $echo ) { echo $r; }
	return $r;
}
function selected( $a, $b = true, $echo = true ) {
	$r = (string) $a === (string) $b ? ' selected="selected"' : '';
	if ( $echo ) { echo $r; }
	return $r;
}
function disabled( $a, $b = true, $echo = true ) {
	$r = (bool) $a === (bool) $b ? ' disabled="disabled"' : '';
	if ( $echo ) { echo $r; }
	return $r;
}
function is_multisite() { return false; }
function is_network_admin() { return false; }
function admin_url( $p = '' ) { return 'https://site.invalid/wp-admin/' . ltrim( (string) $p, '/' ); }
function add_query_arg( $a, $u = '' ) {
	return $u . ( false === strpos( (string) $u, '?' ) ? '?' : '&' ) . http_build_query( (array) $a );
}
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['wpavatar_w7']['options'] ) ? $GLOBALS['wpavatar_w7']['options'][ $k ] : $d; }
function update_option( $k, $v ) {
	$old = get_option( $k, false );
	$v   = apply_filters( 'pre_update_option_' . $k, $v, $old, $k );
	$GLOBALS['wpavatar_w7']['options'][ $k ] = $v;
	return true;
}
function get_site_option( $k, $d = false ) { unset( $k ); return $d; }
function register_setting( $g, $o, $a = array() ) { unset( $g, $o, $a ); }
function settings_fields( $g ) { echo '<input type="hidden" name="option_page" value="' . esc_attr( $g ) . '">'; }
function settings_errors( $s = '' ) { unset( $s ); }
function get_settings_errors( $s = '' ) { unset( $s ); return array(); }
function rest_sanitize_boolean( $v ) { return filter_var( $v, FILTER_VALIDATE_BOOLEAN ); }
function wp_nonce_field( $a = -1, $n = '_wpnonce' ) { echo '<input type="hidden" name="' . esc_attr( $n ) . '" value="nonce">'; }
function wp_create_nonce( $a = -1 ) { unset( $a ); return 'nonce'; }
function wp_get_current_user() { return (object) array( 'display_name' => 'Admin', 'user_email' => 'admin@site.invalid' ); }
function get_avatar_url( $id, $args = array() ) { unset( $id, $args ); return 'https://cravatar.com/avatar/test'; }

require_once $root . '/lib/wenpai-admin-ui/php/load.php';
wenpai_admin_ui_boot();
wenpai_admin_ui_complete();

require_once $root . '/includes/functions.php';
require_once $root . '/includes/wpcy-compatibility.php';
require_once $root . '/includes/admin/class-suite-integration.php';
require_once $root . '/includes/admin/class-admin-views.php';
require_once $root . '/includes/admin.php';
require_once $root . '/includes/core/class-cravatar.php';

\WPAvatar\Settings::register_settings();

$failures = 0;
$assert   = static function ( bool $cond, string $msg ) use ( &$failures ): void {
	echo ( $cond ? '[PASS] ' : '[FAIL] ' ) . $msg . "\n";
	if ( ! $cond ) {
		++$failures;
	}
};

$render_view = static function ( string $view ) use ( $root ): string {
	$display = \WPAvatar\SuiteIntegration::display();
	$ctx     = array(
		'get_opt'        => static fn( string $k, $d = false ) => get_option( $k, $d ),
		'is_locked'      => static fn( string $k ): bool => false,
		'locked_options' => array(),
		'tab_url'        => static fn( string $t ): string => 'https://site.invalid/wp-admin/options-general.php?page=wpavatar-settings&tab=' . $t,
		'display'        => $display,
		'cache_stats'    => array( 'writable' => true, 'file_count' => 0, 'size_value' => '0', 'size_unit' => 'B', 'relative_dir' => 'wp-content/uploads/cravatar' ),
		'is_network'     => false,
		'form_action'    => 'options.php',
	);
	ob_start();
	require $root . '/includes/admin/views/' . $view . '.php';
	return (string) ob_get_clean();
};

// 1. Locked state (wenpai_is_wp_china_yes_active => false).
add_filter( 'wenpai_is_wp_china_yes_active', static fn(): bool => false );
$ov_locked  = $render_view( 'overview' );
$del_locked = $render_view( 'delivery' );
$ov_split_pos = strpos( $ov_locked, 'wenpai-split' );
$ov_gate_pos  = strpos( $ov_locked, 'data-wenpai-unlock-gate="wp-china-yes"' );
$assert(
	false !== $ov_gate_pos
	&& false !== $ov_split_pos
	&& $ov_gate_pos > $ov_split_pos
	&& false !== strpos( $ov_locked, 'data-wenpai-unlock-state="locked"' )
	&& false !== strpos( $ov_locked, '启用文派叶子后解锁' ),
	'Overview renders native S2 locked unlock_gate at canonical bottom position after core split cards'
);
$assert(
	false !== strpos( $del_locked, 'data-wenpai-plugin-locked="1"' )
	&& false !== strpos( $del_locked, 'data-wenpai-unlock-state="locked"' )
	&& (bool) preg_match( '/id="wpavatar_wpcy_synergy_sync"[^>]*disabled="disabled"/s', $del_locked ),
	'Delivery view renders disabled wpavatar_wpcy_synergy_sync toggle + inline locked unlock_gate when WPCY is inactive'
);

// 2. Server-side save guard rejects forged update when WPCY inactive and preserves old value.
$GLOBALS['wpavatar_w7']['options']['wpavatar_wpcy_synergy_sync'] = 0;
update_option( 'wpavatar_wpcy_synergy_sync', 1 );
$assert(
	0 === (int) get_option( 'wpavatar_wpcy_synergy_sync', 0 ),
	'Server-side pre_update_option guard rejects forged wpavatar_wpcy_synergy_sync mutation while WPCY is inactive'
);

// 3. Unlocked state (wenpai_is_wp_china_yes_active => true).
remove_all_filters( 'wenpai_is_wp_china_yes_active' );
add_filter( 'wenpai_is_wp_china_yes_active', static fn(): bool => true );
$ov_unlocked  = $render_view( 'overview' );
$del_unlocked = $render_view( 'delivery' );
$assert(
	false !== strpos( $ov_unlocked, 'data-wenpai-unlock-state="unlocked"' )
	&& false !== strpos( $ov_unlocked, '已联动' ),
	'Overview switches to native S2 unlocked state with 已联动 pill when WPCY is active'
);
$assert(
	false !== strpos( $del_unlocked, 'data-wenpai-unlock-state="unlocked"' )
	&& ! preg_match( '/id="wpavatar_wpcy_synergy_sync"[^>]*disabled="disabled"/s', $del_unlocked ),
	'Delivery view enables wpavatar_wpcy_synergy_sync toggle when WPCY is active'
);
update_option( 'wpavatar_wpcy_synergy_sync', 1 );
$assert(
	1 === (int) get_option( 'wpavatar_wpcy_synergy_sync', 0 ),
	'Server-side guard permits saving wpavatar_wpcy_synergy_sync when WPCY is active'
);

// 4. White-label hides official external wpcy.com / wenpai.org links in unlock_gate.
remove_all_filters( 'wenpai_is_wp_china_yes_active' );
add_filter( 'wenpai_is_wp_china_yes_active', static fn(): bool => false );
add_filter(
	'wenpai_plugin_display',
	static fn( array $m ): array => array_merge( $m, array( 'whitelabel' => true, 'hide_links' => true ) )
);
$ov_wl  = $render_view( 'overview' );
$del_wl = $render_view( 'delivery' );
$ov_pos = strpos( $ov_wl, 'data-wenpai-unlock-gate="wp-china-yes"' );
$ov_seg = false !== $ov_pos ? substr( $ov_wl, $ov_pos, 900 ) : '';
$assert(
	'' !== $ov_seg && false === strpos( $ov_seg, 'wpcy.com' ) && false === strpos( $ov_seg, 'wenpai.org' ),
	'White-label hides wpcy.com and wenpai.org links inside Overview unlock_gate'
);
$dl_pos = strpos( $del_wl, 'data-wenpai-unlock-gate="wp-china-yes"' );
$dl_seg = false !== $dl_pos ? substr( $del_wl, $dl_pos, 900 ) : '';
$assert(
	'' !== $dl_seg && false === strpos( $dl_seg, 'wpcy.com' ) && false === strpos( $dl_seg, 'wenpai.org' ),
	'White-label hides wpcy.com and wenpai.org links inside Delivery unlock_gate'
);
remove_all_filters( 'wenpai_plugin_display' );
remove_all_filters( 'wenpai_is_wp_china_yes_active' );

// 5. KPI empty-state refinement when cache is disabled (!enable_cache).
$assert(
	false !== strpos( $ov_locked, '<dd class="is-empty" id="wpavatar-stat-cache">—</dd><p>已关闭</p>' ),
	'Overview statbar renders muted em-dash .is-empty + 已关闭 subline for disabled local cache'
);
$assert(
	false !== strpos( $ov_locked, '<div class="wenpai-metric-tile__val is-empty" id="wpavatar-tile-state">—</div>' )
	&& false !== strpos( $ov_locked, '<span>已关闭</span>' ),
	'Overview metric_tiles renders muted em-dash .is-empty + 已关闭 subline for disabled cache directory state'
);

// 6. S8 fix: Cravatar profile description anchor includes rel="noopener noreferrer".
$desc = \WPAvatar\Cravatar::modify_profile_picture_description( '' );
$assert(
	false !== strpos( $desc, 'rel="noopener noreferrer"' ),
	'S8 fix: Cravatar profile picture description link includes rel="noopener noreferrer"'
);

// 7. Tushuo privacy mask: source-and-cdn shot masks #wpavatar_cache_path.
$tushuo = json_decode( (string) file_get_contents( $root . '/.tushuo/wpavatar.json' ), true );
$masked = false;
foreach ( (array) ( $tushuo['shots'] ?? array() ) as $shot ) {
	if ( 'source-and-cdn' === ( $shot['name'] ?? '' ) ) {
		foreach ( (array) ( $shot['masks'] ?? array() ) as $m ) {
			if ( '#wpavatar_cache_path' === ( $m['sel'] ?? '' ) ) {
				$masked = true;
			}
		}
	}
}
$assert( $masked, '.tushuo/wpavatar.json source-and-cdn shot masks #wpavatar_cache_path' );

// 8. Redline: wpavatar.php has NO Update URI header.
$main_src = (string) file_get_contents( $root . '/wpavatar.php' );
$assert( (bool) preg_match( '/^ \* Update URI:\s*https:\/\/updates\.wenpai\.net\/?$/m', $main_src ), 'Policy (#19744): wpavatar.php declares Update URI: https://updates.wenpai.net' );

if ( $failures > 0 ) {
	fwrite( STDERR, "WPAvatar Wave-7 S2 & KPI test failed: {$failures} assertions.\n" );
	exit( 1 );
}
echo "WPAvatar Wave-7 S2 & KPI test passed (13/13 assertions).\n";
