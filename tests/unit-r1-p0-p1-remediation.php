<?php
/**
 * Unit tests for R1 P0/P1 audit remediation in WPAvatar.
 *
 * Covers:
 * - [WPAVATAR-P0-1] Disabled/omitted fields preserve existing single-site and multisite options
 * - [WPAVATAR-P0-2] Zero sync HTTP in serve_cached_avatar/rewrite_cached_srcset + deduplicated async prewarm queue
 * - [WPAVATAR-P0-3] Retina onerror removeAttribute('srcset') + empty comment_author alt fallback
 * - [WPAVATAR-P0-4] Overview testbench disabled states, ?s=96 alignment, execCommand copy fallback
 * - [WPAVATAR-P1-1..P1-8] Multisite sync gate/store cleanup, network plugin link, network cache stats/DOM,
 *   network cache error notice, 60s transient stats cache & lazy load & $site->blogname, timeout copy,
 *   gettext white-label & URL preservation, shortcode default param, docs/channel alignment.
 *
 * Run: php tests/unit-r1-p0-p1-remediation.php
 *
 * @package WPAvatar
 */

declare(strict_types=1);

error_reporting( E_ALL );

$root     = dirname( __DIR__ );
$tmp_base = sys_get_temp_dir() . '/wpavatar-r1-tests-' . getmypid();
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
define( 'MINUTE_IN_SECONDS', 60 );
define( 'MB_IN_BYTES', 1048576 );
define( 'WENPAI_CORE_UNIT_TEST', true );

$wp_version = '6.8';

class WpavatarR1RedirectException extends RuntimeException {
	public string $targetUrl;
	public function __construct( string $url ) {
		parent::__construct( 'redirect:' . $url );
		$this->targetUrl = $url;
	}
}

$GLOBALS['wpavatar_r1'] = array(
	'blog_options'     => array( 1 => array(), 2 => array() ),
	'site_options'     => array(),
	'transients'       => array(),
	'site_transients'  => array(),
	'filters'          => array(),
	'actions'          => array(),
	'single_events'    => array(),
	'http_calls'       => array(),
	'settings_errors'  => array(),
	'avatar_calls'     => array(),
	'is_multisite'     => false,
	'is_network'       => false,
	'is_super_admin'   => true,
	'current_blog'     => 1,
	'blog_stack'       => array(),
	'screen_id'        => 'options-discussion',
	'sites'            => array(),
	'options_pages'    => array(),
	'submenus'         => array(),
	'removed_submenus' => array(),
);

function is_multisite() { return (bool) $GLOBALS['wpavatar_r1']['is_multisite']; }
function is_network_admin() { return (bool) $GLOBALS['wpavatar_r1']['is_network']; }
function is_super_admin() { return (bool) $GLOBALS['wpavatar_r1']['is_super_admin']; }
function current_user_can( $cap ) {
	if ( 'manage_network_options' === $cap ) {
		return (bool) $GLOBALS['wpavatar_r1']['is_super_admin'];
	}
	return true;
}
function get_current_user_id() { return 1; }
function get_current_blog_id() { return (int) $GLOBALS['wpavatar_r1']['current_blog']; }
function get_current_screen() { return (object) array( 'id' => $GLOBALS['wpavatar_r1']['screen_id'] ); }
function get_sites( $args = array() ) {
	$list = $GLOBALS['wpavatar_r1']['sites'];
	if ( ! empty( $args['count'] ) ) {
		return count( $list );
	}
	return $list;
}
function get_site( $blog_id ) {
	foreach ( $GLOBALS['wpavatar_r1']['sites'] as $s ) {
		if ( (int) $s->blog_id === (int) $blog_id ) {
			return $s;
		}
	}
	return null;
}
function switch_to_blog( $blog_id ) {
	$GLOBALS['wpavatar_r1']['blog_stack'][] = $GLOBALS['wpavatar_r1']['current_blog'];
	$GLOBALS['wpavatar_r1']['current_blog'] = (int) $blog_id;
	if ( ! isset( $GLOBALS['wpavatar_r1']['blog_options'][ (int) $blog_id ] ) ) {
		$GLOBALS['wpavatar_r1']['blog_options'][ (int) $blog_id ] = array();
	}
	return true;
}
function restore_current_blog() {
	$prev = array_pop( $GLOBALS['wpavatar_r1']['blog_stack'] );
	if ( null !== $prev ) {
		$GLOBALS['wpavatar_r1']['current_blog'] = (int) $prev;
	}
	return true;
}
function get_option( $name, $default = false ) {
	$bid = get_current_blog_id();
	return array_key_exists( $name, $GLOBALS['wpavatar_r1']['blog_options'][ $bid ] )
		? $GLOBALS['wpavatar_r1']['blog_options'][ $bid ][ $name ]
		: $default;
}
function update_option( $name, $value, $autoload = null ) {
	unset( $autoload );
	$bid = get_current_blog_id();
	$GLOBALS['wpavatar_r1']['blog_options'][ $bid ][ $name ] = $value;
	return true;
}
function delete_option( $name ) {
	$bid = get_current_blog_id();
	unset( $GLOBALS['wpavatar_r1']['blog_options'][ $bid ][ $name ] );
	return true;
}
function get_site_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wpavatar_r1']['site_options'] )
		? $GLOBALS['wpavatar_r1']['site_options'][ $name ]
		: $default;
}
function update_site_option( $name, $value ) {
	$GLOBALS['wpavatar_r1']['site_options'][ $name ] = $value;
	return true;
}
function delete_site_option( $name ) {
	unset( $GLOBALS['wpavatar_r1']['site_options'][ $name ] );
	return true;
}
function get_transient( $name ) {
	return array_key_exists( $name, $GLOBALS['wpavatar_r1']['transients'] ) ? $GLOBALS['wpavatar_r1']['transients'][ $name ] : false;
}
function set_transient( $name, $value, $ttl = 0 ) {
	unset( $ttl );
	$GLOBALS['wpavatar_r1']['transients'][ $name ] = $value;
	return true;
}
function delete_transient( $name ) {
	unset( $GLOBALS['wpavatar_r1']['transients'][ $name ] );
	return true;
}
function get_site_transient( $name ) {
	return array_key_exists( $name, $GLOBALS['wpavatar_r1']['site_transients'] ) ? $GLOBALS['wpavatar_r1']['site_transients'][ $name ] : false;
}
function set_site_transient( $name, $value, $ttl = 0 ) {
	unset( $ttl );
	$GLOBALS['wpavatar_r1']['site_transients'][ $name ] = $value;
	return true;
}
function delete_site_transient( $name ) {
	unset( $GLOBALS['wpavatar_r1']['site_transients'][ $name ] );
	return true;
}
function wp_next_scheduled( $hook ) {
	return $GLOBALS['wpavatar_r1']['single_events'][ $hook ] ?? false;
}
function wp_schedule_single_event( $ts, $hook ) {
	$GLOBALS['wpavatar_r1']['single_events'][ $hook ] = $ts;
	return true;
}
function wp_safe_remote_get( $url, $args = array() ) {
	$GLOBALS['wpavatar_r1']['http_calls'][] = array( 'url' => $url, 'args' => $args );
	// Minimal valid 1x1 PNG bytes.
	$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7Z0uEAAAAASUVORK5CYII=' );
	return array(
		'response' => array( 'code' => 200 ),
		'body'     => $png,
	);
}
function is_wp_error( $thing ) { return false; }
function wp_remote_retrieve_response_code( $res ) { return (int) ( $res['response']['code'] ?? 0 ); }
function wp_remote_retrieve_body( $res ) { return (string) ( $res['body'] ?? '' ); }
function wp_delete_file( $f ) { if ( is_file( $f ) ) { @unlink( $f ); } }
function home_url( $p = '' ) { return 'https://site.invalid/' . ltrim( (string) $p, '/' ); }
function content_url( $p = '' ) { return 'https://site.invalid/wp-content' . $p; }
function admin_url( $p = '' ) { return 'https://site.invalid/wp-admin/' . ltrim( (string) $p, '/' ); }
function network_admin_url( $p = '' ) { return 'https://site.invalid/wp-admin/network/' . ltrim( (string) $p, '/' ); }
function plugins_url( $p = '', $plugin = '' ) { unset( $plugin ); return 'https://site.invalid/wp-content/plugins/wpavatar/lib/wenpai-admin-ui/' . ltrim( (string) $p, '/' ); }
function plugin_basename( $f ) { unset( $f ); return 'wpavatar/wpavatar.php'; }
function add_query_arg( $args, $url = '' ) {
	$sep = false === strpos( (string) $url, '?' ) ? '?' : '&';
	return $url . $sep . http_build_query( (array) $args );
}
function check_admin_referer( $action = -1 ) { unset( $action ); return true; }
function wp_safe_redirect( $url ) { throw new WpavatarR1RedirectException( (string) $url ); }
function wp_die( $msg ) { throw new RuntimeException( 'wp_die:' . $msg ); }
function add_filter( $tag, $cb, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['wpavatar_r1']['filters'][ $tag ][ $priority ][] = array( $cb, $accepted_args );
	return true;
}
function remove_filter( $tag, $cb, $priority = 10 ) {
	if ( empty( $GLOBALS['wpavatar_r1']['filters'][ $tag ][ $priority ] ) ) {
		return false;
	}
	foreach ( $GLOBALS['wpavatar_r1']['filters'][ $tag ][ $priority ] as $i => $item ) {
		if ( $item[0] === $cb ) {
			unset( $GLOBALS['wpavatar_r1']['filters'][ $tag ][ $priority ][ $i ] );
		}
	}
	return true;
}
function apply_filters( $tag, $value, ...$args ) {
	if ( empty( $GLOBALS['wpavatar_r1']['filters'][ $tag ] ) ) {
		return $value;
	}
	$buckets = $GLOBALS['wpavatar_r1']['filters'][ $tag ];
	ksort( $buckets );
	foreach ( $buckets as $callbacks ) {
		foreach ( $callbacks as $item ) {
			$value = call_user_func_array( $item[0], array_slice( array_merge( array( $value ), $args ), 0, max( 1, (int) $item[1] ) ) );
		}
	}
	return $value;
}
function add_action( $tag, $cb, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['wpavatar_r1']['actions'][ $tag ][ $priority ][] = array( $cb, $accepted_args );
	return add_filter( $tag, $cb, $priority, $accepted_args );
}
function do_action( $tag, ...$args ) {
	if ( empty( $GLOBALS['wpavatar_r1']['actions'][ $tag ] ) ) {
		return;
	}
	$buckets = $GLOBALS['wpavatar_r1']['actions'][ $tag ];
	ksort( $buckets );
	foreach ( $buckets as $callbacks ) {
		foreach ( $callbacks as $item ) {
			call_user_func_array( $item[0], array_slice( $args, 0, max( 0, (int) $item[1] ) ) );
		}
	}
}
function __( $t, $d = null ) { unset( $d ); return (string) $t; }
function esc_html__( $t, $d = null ) { unset( $d ); return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( $t, $d = null ) { unset( $d ); return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES, 'UTF-8' ); }
function esc_html_e( $t, $d = null ) { echo esc_html__( $t, $d ); }
function sanitize_text_field( $v ) { return trim( strip_tags( (string) $v ) ); }
function sanitize_key( $v ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $v ) ); }
function sanitize_html_class( $v ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $v ); }
function absint( $v ) { return abs( (int) $v ); }
function rest_sanitize_boolean( $v ) { return filter_var( $v, FILTER_VALIDATE_BOOLEAN ); }
function wp_parse_url( $u, $c = -1 ) { return parse_url( (string) $u, $c ); }
function wp_normalize_path( $p ) { return str_replace( '\\', '/', (string) $p ); }
function trailingslashit( $p ) { return rtrim( (string) $p, '/\\' ) . '/'; }
function untrailingslashit( $p ) { return rtrim( (string) $p, '/\\' ); }
function wp_unslash( $v ) { return $v; }
function wp_mkdir_p( $p ) { return is_dir( $p ) || @mkdir( $p, 0777, true ); }
function checked( $c, $cur = true, $echo = true ) { $r = (string) $c === (string) $cur ? ' checked="checked"' : ''; if ( $echo ) { echo $r; } return $r; }
function selected( $s, $cur = true, $echo = true ) { $r = (string) $s === (string) $cur ? ' selected="selected"' : ''; if ( $echo ) { echo $r; } return $r; }
function disabled( $d, $cur = true, $echo = true ) { $r = (string) $d === (string) $cur ? ' disabled="disabled"' : ''; if ( $echo ) { echo $r; } return $r; }
function wp_parse_args( $a, $d = array() ) { return array_merge( (array) $d, (array) $a ); }
function wp_kses( $h, $a = array() ) { unset( $a ); return (string) $h; }
function wp_kses_post( $h ) { return (string) $h; }
function wp_kses_allowed_html( $c = '' ) { unset( $c ); return array(); }
function wp_json_encode( $data ) { return json_encode( $data ); }
function wp_create_nonce( $a = -1 ) { return 'nonce-' . sanitize_key( (string) $a ); }
function wp_nonce_field( $a = -1, $n = '_wpnonce', $r = true, $d = true ) { unset( $r ); $o = '<input type="hidden" name="' . esc_attr( $n ) . '" value="n">'; if ( $d ) { echo $o; } return $o; }
function settings_fields( $g ) { echo '<input type="hidden" name="option_page" value="' . esc_attr( $g ) . '">'; }
function add_settings_error( $s, $c, $m, $t = 'error' ) { $GLOBALS['wpavatar_r1']['settings_errors'][] = array( 'setting' => $s, 'code' => $c, 'message' => $m, 'type' => $t ); }
function get_settings_errors( $s = '' ) { unset( $s ); return $GLOBALS['wpavatar_r1']['settings_errors']; }
function add_options_page( $t, $l, $c, $s, $cb ) { unset( $t, $l, $c, $cb ); $GLOBALS['wpavatar_r1']['options_pages'][ $s ] = true; return 'settings_page_' . $s; }
function add_submenu_page( $p, $t, $l, $c, $s, $cb ) { unset( $t, $l, $c, $cb ); $GLOBALS['wpavatar_r1']['submenus'][ $s ] = $p; return $p . '_page_' . $s; }
function remove_submenu_page( $p, $s ) { $GLOBALS['wpavatar_r1']['removed_submenus'][] = $p . ':' . $s; return true; }
function get_bloginfo( $show = '' ) { return 'version' === $show ? '6.8' : 'Blog'; }
function is_email( $v ) { return false !== filter_var( $v, FILTER_VALIDATE_EMAIL ); }
function get_user_by( $f, $v ) { unset( $f, $v ); return false; }
function shortcode_atts( $p, $a, $s = '' ) { unset( $s ); return array_merge( $p, (array) $a ); }
function get_avatar( $id_or_email, $size = 96, $default = '', $alt = '', $args = array() ) {
	$GLOBALS['wpavatar_r1']['avatar_calls'][] = compact( 'id_or_email', 'size', 'default', 'alt', 'args' );
	return '<img src="https://cravatar.com/avatar/mock">';
}
function register_activation_hook( $f, $cb ) { unset( $f, $cb ); }
function register_deactivation_hook( $f, $cb ) { unset( $f, $cb ); }
function plugin_dir_path( $f ) { return dirname( $f ) . '/'; }
function plugin_dir_url( $f ) { unset( $f ); return WPAVATAR_PLUGIN_URL; }
function is_admin() { return true; }
function add_shortcode( $t, $cb ) { unset( $t, $cb ); }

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

function wpavatar_get_option( $option_name, $default = false ) {
	return \WPAvatar\MultisiteStore::read_effective_option( (string) $option_name, $default );
}

// Extract wpavatar_replace_gravatar_copy/text functions from wpavatar.php cleanly via eval of just those functions?
// Better: test wpavatar_replace_gravatar_text directly in an isolated check or load wpavatar helper block.
$wpavatar_main_src = (string) file_get_contents( $root . '/wpavatar.php' );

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

// === 1. [WPAVATAR-P0-1] Disabled fields missing on POST preserve existing single-site and multisite options ===
$custom_dir = $content . '/my-custom-avatars';
mkdir( $custom_dir, 0777, true );
update_option( 'wpavatar_cache_expire', 14 );
update_option( 'wpavatar_cache_path', trailingslashit( $custom_dir ) );
update_option( 'wpavatar_fallback_avatar', 'wapuu-china' );
update_option( 'wpavatar_timeout', 12 );

$_POST = array(
	'option_page'            => 'wpavatar_delivery',
	'wpavatar_enable_cache'  => '0',
	'wpavatar_fallback_mode' => '0',
);
$assert( 14 === wpavatar_sanitize_cache_expire( null ), 'P0-1: wpavatar_sanitize_cache_expire(null) preserves 14 instead of resetting to 1' );
$assert( trailingslashit( $custom_dir ) === wpavatar_sanitize_cache_path( null ), 'P0-1: wpavatar_sanitize_cache_path(null) preserves custom dir' );
$assert( trailingslashit( $custom_dir ) === \WPAvatar\Settings::sanitize_cache_path( null ), 'P0-1: Settings::sanitize_cache_path(null) preserves custom dir without errors' );
$assert( 'wapuu-china' === wpavatar_sanitize_fallback_avatar( null ), 'P0-1: wpavatar_sanitize_fallback_avatar(null) preserves wapuu-china' );
$assert( 12 === wpavatar_sanitize_timeout( null ), 'P0-1: wpavatar_sanitize_timeout(null) preserves 12' );
$assert( 14 === \WPAvatar\Settings::preserve_locked_option( 1, 14, 'wpavatar_cache_expire' ), 'P0-1: preserve_locked_option preserves omitted dependent field on delivery POST' );
$_POST = array();

// Multisite save_network_settings preserves unsubmitted disabled fields.
$GLOBALS['wpavatar_r1']['is_multisite'] = true;
$GLOBALS['wpavatar_r1']['is_network']   = true;
\WPAvatar\MultisiteStore::save_network_values(
	array(
		'wpavatar_cache_expire'    => 21,
		'wpavatar_cache_path'      => trailingslashit( $custom_dir ),
		'wpavatar_fallback_avatar' => 'wapuu',
		'wpavatar_timeout'         => 18,
	)
);
$_POST = array(
	'tab'                      => 'delivery',
	'wpavatar_enable_cravatar' => '1',
	'wpavatar_enable_cache'    => '0',
	'wpavatar_fallback_mode'   => '0',
);
try {
	\WPAvatar\Network::save_network_settings();
} catch ( WpavatarR1RedirectException $e ) {
	$assert( false !== strpos( $e->targetUrl, 'updated=true' ), 'P0-1: valid multisite delivery save redirects with updated=true' );
}
$assert( 21 === get_site_option( 'wpavatar_cache_expire' ), 'P0-1: multisite save preserves wpavatar_cache_expire=21 when disabled/omitted' );
$assert( trailingslashit( $custom_dir ) === get_site_option( 'wpavatar_cache_path' ), 'P0-1: multisite save preserves wpavatar_cache_path when disabled/omitted' );
$assert( 'wapuu' === get_site_option( 'wpavatar_fallback_avatar' ), 'P0-1: multisite save preserves wpavatar_fallback_avatar when disabled/omitted' );
$assert( 18 === get_site_option( 'wpavatar_timeout' ), 'P0-1: multisite save preserves wpavatar_timeout when disabled/omitted' );
$_POST = array();
$GLOBALS['wpavatar_r1']['is_multisite'] = false;
$GLOBALS['wpavatar_r1']['is_network']   = false;

// === 2. [WPAVATAR-P0-2] Zero sync HTTP on cache miss/2x miss + async prewarm queue ===
update_option( 'wpavatar_enable_cache', 1 );
update_option( 'wpavatar_cache_path', trailingslashit( $cache ) );
update_option( 'wpavatar_cache_expire', 7 );
$GLOBALS['wpavatar_r1']['http_calls']    = array();
$GLOBALS['wpavatar_r1']['single_events'] = array();
$GLOBALS['wpavatar_r1']['transients']    = array();
\WPAvatar\Cache::reset_prewarm_state();

$miss_email = 'async-miss@example.com';
$miss_hash  = hash( 'sha256', $miss_email );
$miss_tag   = '<img src="https://cravatar.com/avatar/' . $miss_hash . '?s=48&amp;d=mm" srcset="https://cravatar.com/avatar/' . $miss_hash . '?s=96&amp;d=mm 2x" alt="">';
$out_miss   = \WPAvatar\Cache::serve_cached_avatar( $miss_tag, $miss_email, 48, '', '' );
$assert( $out_miss === $miss_tag, 'P0-2: cache miss immediately returns direct origin URL HTML' );
$assert( 0 === count( $GLOBALS['wpavatar_r1']['http_calls'] ), 'P0-2: serve_cached_avatar issues ZERO sync HTTP calls on cache miss' );
$queue = get_transient( \WPAvatar\Cache::PREWARM_QUEUE_TRANSIENT );
$assert( is_array( $queue ) && isset( $queue[ $miss_hash . '-48' ], $queue[ $miss_hash . '-96' ] ), 'P0-2: cache miss enqueues deduplicated 1x and 2x items into prewarm queue' );
$assert( ! empty( $GLOBALS['wpavatar_r1']['single_events'][ \WPAvatar\Cache::PREWARM_CRON_HOOK ] ), 'P0-2: cache miss schedules wpavatar_prewarm_cache_batch single event' );

// Repeated render call in same request does not duplicate or make HTTP calls.
\WPAvatar\Cache::serve_cached_avatar( $miss_tag, $miss_email, 48, '', '' );
$assert( 0 === count( $GLOBALS['wpavatar_r1']['http_calls'] ), 'P0-2: repeated miss render still makes zero sync HTTP calls' );

// 1x hit + 2x miss also makes ZERO sync HTTP calls, strips remote 2x srcset, and enqueues 2x.
$hit_email = 'hit1x-miss2x@example.com';
$hit_hash  = hash( 'sha256', $hit_email );
$hit_1x    = \WPAvatar\Cache::get_cache_path( $hit_hash, 48 );
file_put_contents( $hit_1x, 'cached-1x' );
$hit_tag = '<img src="https://cravatar.com/avatar/' . $hit_hash . '?s=48&amp;d=mm" srcset="https://cravatar.com/avatar/' . $hit_hash . '?s=96&amp;d=mm 2x" alt="">';
$out_hit = \WPAvatar\Cache::serve_cached_avatar( $hit_tag, $hit_email, 48, '', '' );
$assert( 0 === count( $GLOBALS['wpavatar_r1']['http_calls'] ), 'P0-2: 1x hit + 2x miss issues ZERO sync HTTP calls' );
$assert( false === strpos( $out_hit, 'srcset=' ) && false === strpos( $out_hit, 'cravatar.com' ), 'P0-2: 1x hit strips uncached remote 2x srcset' );
$queue_after = get_transient( \WPAvatar\Cache::PREWARM_QUEUE_TRANSIENT );
$assert( is_array( $queue_after ) && isset( $queue_after[ $hit_hash . '-96' ] ), 'P0-2: 1x hit enqueues missing 2x srcset candidate for background prewarm' );

// Background cron processor actually downloads queued items and clears transient.
$cached_count = \WPAvatar\Cache::process_prewarm_queue();
$assert( 3 === $cached_count && 3 === count( $GLOBALS['wpavatar_r1']['http_calls'] ), 'P0-2: process_prewarm_queue downloads queued items in background cron' );
$assert( false === get_transient( \WPAvatar\Cache::PREWARM_QUEUE_TRANSIENT ), 'P0-2: drained prewarm queue deletes transient' );
@unlink( $hit_1x );

// === 3. [WPAVATAR-P0-3] 2x Retina onerror removes srcset + empty comment_author alt ===
update_option( 'wpavatar_seo_alt', '%s的头像' );
update_option( 'wpavatar_fallback_mode', 1 );
update_option( 'wpavatar_fallback_avatar', 'default' );
$empty_comment = (object) array( 'comment_author_email' => 'guest@example.com', 'comment_author' => '  ' );
$rendered_img  = \WPAvatar\Cravatar::add_seo_alt( '<img src="https://cravatar.com/avatar/123" srcset="https://cravatar.com/avatar/123?s=192 2x" alt="old">', $empty_comment, 96, '', '' );
$assert( false !== strpos( $rendered_img, "this.onerror=null;this.removeAttribute('srcset');this.src=" ), 'P0-3: onerror clears srcset before swapping src' );
$assert( false !== strpos( $rendered_img, "alt='用户头像'" ) && false === strpos( $rendered_img, "alt='的头像'" ), 'P0-3: whitespace-only comment_author falls back to 用户头像' );

// === 4. [WPAVATAR-P0-4] Overview testbench disabled states, ?s=96, and real clipboard fallback ===
update_option( 'wpavatar_enable_cravatar', 1 );
update_option( 'wpavatar_fallback_mode', 0 );
ob_start();
\WPAvatar\AdminViews::render_page( 'overview', false );
$ov_no_fb = (string) ob_get_clean();
$assert( false !== strpos( $ov_no_fb, 'data-wpavatar-fallback-enabled="0"' ), 'P0-4: overview exposes data-wpavatar-fallback-enabled=0 when fallback is off' );
$assert( 1 === preg_match( '/id="wpavatar-sim-timeout"[^>]*disabled/', $ov_no_fb ) || 1 === preg_match( '/disabled[^>]*id="wpavatar-sim-timeout"/', $ov_no_fb ), 'P0-4: simulate timeout button is disabled when fallback is off' );
$assert( false !== strpos( $ov_no_fb, '?s=96' ) && false === strpos( $ov_no_fb, '?s=64' ), 'P0-4: overview testbench aligns ?s=96 with 96px card labels' );

update_option( 'wpavatar_enable_cravatar', 0 );
ob_start();
\WPAvatar\AdminViews::render_page( 'overview', false );
$ov_disabled = (string) ob_get_clean();
$assert( false !== strpos( $ov_disabled, 'data-wpavatar-cravatar-enabled="0"' ) && false !== strpos( $ov_disabled, '未启用头像源替换' ), 'P0-4: overview testbench shows disabled state when wpavatar_enable_cravatar is off' );
update_option( 'wpavatar_enable_cravatar', 1 );
update_option( 'wpavatar_fallback_mode', 1 );

$js_src = (string) file_get_contents( $root . '/assets/js/wpavatar-admin.js' );
$assert( false !== strpos( $js_src, 'execCommand("copy")' ), 'P0-4: admin JS provides execCommand copy fallback' );
$assert( false === strpos( $js_src, '已切换本地" + fallbackLabel' ), 'P0-4: admin JS never constructs broken 已切换本地已关闭 string' );

// === 5. [WPAVATAR-P1-1] Network sync server-side gate, scope & subsite wpavatar_ms_store cleanup ===
$GLOBALS['wpavatar_r1']['is_multisite'] = true;
$GLOBALS['wpavatar_r1']['is_network']   = true;
$GLOBALS['wpavatar_r1']['sites']        = array(
	(object) array( 'blog_id' => 1, 'blogname' => '主站', 'domain' => 'main.invalid', 'path' => '/' ),
	(object) array( 'blog_id' => 2, 'blogname' => '子站二', 'domain' => 'sub.invalid', 'path' => '/' ),
);
$GLOBALS['wpavatar_r1']['blog_options'][2]['wpavatar_ms_store'] = array( 'wpavatar_cache_expire' => 3 );
$GLOBALS['wpavatar_r1']['blog_options'][2]['wpavatar_cache_expire'] = 3;
\WPAvatar\MultisiteStore::save_network_values( array( 'wpavatar_cache_expire' => 10 ) );

// Missing confirm gate -> rejected with error transient.
$_POST = array( 'wpavatar_sync_scope' => 'all' );
try {
	\WPAvatar\Network::apply_to_all_sites();
} catch ( WpavatarR1RedirectException $e ) {
	$assert( false !== strpos( $e->targetUrl, 'net_error=1' ), 'P1-1: apply_to_all_sites rejects request missing wpavatar_confirm_apply_all' );
}
$gate_errs = \WPAvatar\MultisiteUI::pop_network_errors();
$assert( ! empty( $gate_errs ), 'P1-1: missing confirm gate surfaces network error notice' );

// Locked scope with 0 locked keys -> rejected with error instead of fake success.
\WPAvatar\MultisiteStore::set_locked_keys( array() );
$_POST = array( 'wpavatar_confirm_apply_all' => '1', 'wpavatar_sync_scope' => 'locked' );
try {
	\WPAvatar\Network::apply_to_all_sites();
} catch ( WpavatarR1RedirectException $e ) {
	$assert( false !== strpos( $e->targetUrl, 'net_error=1' ), 'P1-1: locked scope with 0 locked keys does not fake-succeed' );
}
\WPAvatar\MultisiteUI::pop_network_errors();

// Confirmed 'all' scope -> syncs value AND cleans subsite wpavatar_ms_store.
$_POST = array( 'wpavatar_confirm_apply_all' => '1', 'wpavatar_sync_scope' => 'all' );
try {
	\WPAvatar\Network::apply_to_all_sites();
} catch ( WpavatarR1RedirectException $e ) {
	$assert( false !== strpos( $e->targetUrl, 'applied=true' ) && false !== strpos( $e->targetUrl, 'synced_sites=2' ), 'P1-1: confirmed all-scope sync redirects with synced_sites count' );
}
$assert( 10 === ( $GLOBALS['wpavatar_r1']['blog_options'][2]['wpavatar_cache_expire'] ?? null ), 'P1-1: subsite option updated to network default' );
$assert( ! isset( $GLOBALS['wpavatar_r1']['blog_options'][2]['wpavatar_ms_store'] ), 'P1-1: subsite wpavatar_ms_store cleaned on full network sync' );
$_POST = array();

// === 6. [WPAVATAR-P1-2] Network enforce guard, Super Admin safety, single network plugin link ===
$GLOBALS['wpavatar_r1']['filters'] = array();
\WPAvatar\SuiteIntegration::register_plugin_links();
\WPAvatar\Network::init();
$net_links = apply_filters( 'network_admin_plugin_action_links_wpavatar/wpavatar.php', array() );
$assert( 1 === count( $net_links ) && false !== strpos( $net_links[0], 'wpavatar-network' ), 'P1-2: network/plugins.php renders exactly one settings link pointing to wpavatar-network' );
$assert( false !== strpos( $wpavatar_main_src, "get_site_option( 'wpavatar_network_enabled', 1 )" ) && false !== strpos( $wpavatar_main_src, 'is_super_admin()' ), 'P1-2: wpavatar.php guards wpavatar_network_enforce with wpavatar_network_enabled and Super Admin check' );

// Super Admin retains subsite menu even when network_enforce=1.
$GLOBALS['wpavatar_r1']['is_network']                               = false;
$GLOBALS['wpavatar_r1']['is_super_admin']                           = true;
$GLOBALS['wpavatar_r1']['site_options']['wpavatar_network_enabled'] = 1;
$GLOBALS['wpavatar_r1']['site_options']['wpavatar_network_enforce'] = 1;
$GLOBALS['wpavatar_r1']['options_pages']                            = array();
\Wenpai_Admin_Menu::reset_for_tests();
\WPAvatar\Settings::add_admin_menu();
$assert( ! empty( $GLOBALS['wpavatar_r1']['options_pages'] ), 'P1-2: Super Admin retains subsite settings menu under wpavatar_network_enforce=1' );

// Subsite admin has menu hidden when network_enabled=1 & network_enforce=1, but visible when network_enabled=0.
$GLOBALS['wpavatar_r1']['is_super_admin'] = false;
$GLOBALS['wpavatar_r1']['options_pages']  = array();
\Wenpai_Admin_Menu::reset_for_tests();
\WPAvatar\Settings::add_admin_menu();
$assert( empty( $GLOBALS['wpavatar_r1']['options_pages'] ), 'P1-2: subsite admin menu hidden when network_enabled=1 and network_enforce=1' );

$GLOBALS['wpavatar_r1']['site_options']['wpavatar_network_enabled'] = 0;
$GLOBALS['wpavatar_r1']['options_pages']                            = array();
\Wenpai_Admin_Menu::reset_for_tests();
\WPAvatar\Settings::add_admin_menu();
$assert( ! empty( $GLOBALS['wpavatar_r1']['options_pages'] ), 'P1-2: subsite admin menu stays visible when network_enabled=0 even if enforce flag is 1' );
$GLOBALS['wpavatar_r1']['is_super_admin']                           = true;
$GLOBALS['wpavatar_r1']['site_options']['wpavatar_network_enabled'] = 1;
$GLOBALS['wpavatar_r1']['site_options']['wpavatar_network_enforce'] = 0;

// === 7. [WPAVATAR-P1-3 & P1-4] Network cache stats/copy on overview+delivery & cache dir error notice ===
$GLOBALS['wpavatar_r1']['is_network'] = true;
ob_start();
\WPAvatar\AdminViews::render_page( 'overview', true );
$net_ov = (string) ob_get_clean();
ob_start();
\WPAvatar\AdminViews::render_page( 'delivery', true );
$net_del = (string) ob_get_clean();
$assert( false !== strpos( $net_ov, '清空全网缓存' ) && false !== strpos( $net_ov, '确定清空全部子站' ), 'P1-3: network overview displays network-wide purge label and confirmation copy' );
$assert( false !== strpos( $net_del, '清空全网缓存' ) && false !== strpos( $net_del, '全网 ' ), 'P1-3: network delivery displays network-wide stats and purge copy' );

// P1-4: invalid network cache path triggers net_error=1 and renders bad notice (never green updated=true).
$blocking_file = $content . '/not-a-dir';
file_put_contents( $blocking_file, 'x' );
$GLOBALS['wpavatar_r1']['settings_errors'] = array();
$_POST = array(
	'tab'                   => 'delivery',
	'wpavatar_enable_cache' => '1',
	'wpavatar_cache_path'   => 'not-a-dir',
);
try {
	\WPAvatar\Network::save_network_settings();
} catch ( WpavatarR1RedirectException $e ) {
	$assert( false !== strpos( $e->targetUrl, 'net_error=1' ) && false === strpos( $e->targetUrl, 'updated=true' ), 'P1-4: invalid network cache path redirects to net_error=1 without updated=true' );
}
$_POST = array();
$_GET  = array( 'net_error' => '1' );
$GLOBALS['wpavatar_r1']['settings_errors'] = array();
ob_start();
\WPAvatar\AdminViews::render_feedback_notices( array( 'is_network' => true ) );
$err_html = (string) ob_get_clean();
$assert( false !== strpos( $err_html, '指定的路径不是有效目录' ) && false === strpos( $err_html, '网络默认设置已保存' ), 'P1-4: network error notice renders surfaced cache-dir error instead of green toast' );
$_GET = array();
@unlink( $blocking_file );

// === 8. [WPAVATAR-P1-5] 60s transient stats cache, lazy context stats, no switch_to_blog in network.php ===
$GLOBALS['wpavatar_r1']['is_multisite'] = false;
$GLOBALS['wpavatar_r1']['is_network']   = false;
update_option( 'wpavatar_cache_path', trailingslashit( $cache ) );
\WPAvatar\Cache::invalidate_stats_cache( true );
$s1 = \WPAvatar\Cache::get_cache_stats();
$assert( is_array( get_transient( 'wpavatar_cache_stats' ) ), 'P1-5: get_cache_stats populates 60s transient cache' );
$extra_jpg = $cache . '/cached-check.jpg';
file_put_contents( $extra_jpg, 'img' );
$s2 = \WPAvatar\Cache::get_cache_stats();
$assert( $s2['file_count'] === $s1['file_count'], 'P1-5: repeated get_cache_stats returns cached transient without rescanning disk' );
$s3 = \WPAvatar\Cache::get_cache_stats( true );
$assert( $s3['file_count'] === $s1['file_count'] + 1, 'P1-5: force_refresh=true rescans disk immediately' );
@unlink( $extra_jpg );
\WPAvatar\Cache::invalidate_stats_cache( true );

$embeds_ctx = \WPAvatar\AdminViews::build_context( 'embeds', true, \WPAvatar\SuiteIntegration::display() );
$assert( array() === $embeds_ctx['all_cache_stats'] && array() === $embeds_ctx['cache_stats'], 'P1-5: embeds tab skips disk cache scan completely' );
$network_view_src = (string) file_get_contents( $root . '/includes/admin/views/network.php' );
$assert( false === strpos( $network_view_src, 'switch_to_blog' ) && false !== strpos( $network_view_src, '$site->blogname' ), 'P1-5: network.php uses $site->blogname instead of 100x switch_to_blog()' );

// === 9. [WPAVATAR-P1-6 & P1-7] Timeout copy + White-label hygiene & URL-safe gettext ===
$delivery_src = (string) file_get_contents( $root . '/includes/admin/views/delivery.php' );
$assert( false !== strpos( $delivery_src, '仅在开启本地磁盘缓存时生效' ), 'P1-6: delivery.php clarifies wpavatar_timeout applies only when local cache is enabled' );

$wl_cb = static function ( $d ) {
	$d['brand']      = '企业头像';
	$d['name']       = '企业头像';
	$d['whitelabel'] = true;
	$d['hide_links'] = true;
	$d['feedback_url'] = 'https://agency.example.com/support';
	return $d;
};
add_filter( 'wenpai_plugin_display', $wl_cb );
ob_start();
\WPAvatar\AdminViews::render_page( 'help', false );
$wl_help = (string) ob_get_clean();
ob_start();
\WPAvatar\AdminViews::render_page( 'network', true );
$wl_net = (string) ob_get_clean();
remove_filter( 'wenpai_plugin_display', $wl_cb );
$assert( false === strpos( $wl_help, '文派开源社区' ) && false === strpos( $wl_help, '文派叶子' ) && false === strpos( $wl_help, '文派头像' ), 'P1-7: white-label help.php neutralizes hardcoded WenPai brand names' );
$assert( false === strpos( $wl_net, '文派头像' ), 'P1-7: white-label network.php neutralizes hardcoded 文派头像' );

// Verify wpavatar_replace_gravatar_copy preserves URLs & skips white-label (via isolated PHP subprocess).
$gettext_check_code = <<<'PHP'
define('ABSPATH', __DIR__ . '/');
define('WP_CONTENT_DIR', sys_get_temp_dir());
function plugin_dir_path($f){return dirname($f).'/';}
function plugin_dir_url($f){return 'https://site.invalid/';}
function add_action(){}
function add_filter(){}
function register_activation_hook(){}
function register_deactivation_hook(){}
function sanitize_key($v){return preg_replace('/[^a-z0-9_\-]/','',strtolower((string)$v));}
function wp_unslash($v){return $v;}
function get_current_screen(){return (object)array('id'=>'profile');}
function get_option($k,$d=false){return 'wpavatar_enable_cravatar'===$k?1:$d;}
function wp_parse_url($u,$c=-1){return parse_url((string)$u,$c);}
function __($t,$d=null){return (string)$t;}
function apply_filters($tag,$v){if('wenpai_plugin_display'===$tag && !empty($GLOBALS['wl'])){$v['whitelabel']=true;}return $v;}
require $argv[1] . '/wpavatar.php';
$in = 'You can change your profile picture on <a href="https://en.gravatar.com/emails/">Gravatar</a> (see en.gravatar.com).';
$out_normal = wpavatar_replace_gravatar_text($in, $in, 'default');
$GLOBALS['wl'] = true;
$out_wl = wpavatar_replace_gravatar_text($in, $in, 'default');
echo json_encode(array('normal'=>$out_normal,'wl'=>$out_wl));
PHP;
$proc = proc_open( array( PHP_BINARY, '-r', $gettext_check_code, $root ), array( 0 => array( 'pipe', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
fclose( $pipes[0] );
$gt_out = (string) stream_get_contents( $pipes[1] );
fclose( $pipes[1] );
fclose( $pipes[2] );
proc_close( $proc );
$gt_data = json_decode( $gt_out, true );
$assert( is_array( $gt_data ) && false !== strpos( $gt_data['normal'], 'https://en.gravatar.com/emails/' ) && false !== strpos( $gt_data['normal'], '>Cravatar<' ) && false !== strpos( $gt_data['normal'], 'en.gravatar.com' ), 'P1-7: gettext filter replaces prose Gravatar->Cravatar while preserving URLs and domains' );
$assert( is_array( $gt_data ) && false !== strpos( $gt_data['wl'], '>Gravatar<' ), 'P1-7: gettext filter skips replacement completely under white-label mode' );

// === 10. [WPAVATAR-P1-8] Shortcode default param + docs/channel alignment ===
$GLOBALS['wpavatar_r1']['avatar_calls'] = array();
\WPAvatar\Shortcode::render_avatar( array( 'email' => 'u@example.com' ) );
\WPAvatar\Shortcode::render_avatar( array( 'user_id' => 5 ) );
$assert( 2 === count( $GLOBALS['wpavatar_r1']['avatar_calls'] ) && '' === $GLOBALS['wpavatar_r1']['avatar_calls'][0]['default'] && '' === $GLOBALS['wpavatar_r1']['avatar_calls'][1]['default'], 'P1-8: [wpavatar] shortcode passes empty string instead of overriding site default avatar' );

$plugin_json = json_decode( (string) file_get_contents( $root . '/wenpai-plugin.json' ), true );
$readme_txt  = (string) file_get_contents( $root . '/readme.txt' );
$readme_md   = (string) file_get_contents( $root . '/README.md' );
$assert( is_array( $plugin_json ) && 'wpbridge' === ( $plugin_json['channel'] ?? '' ), 'P1-8: wenpai-plugin.json channel aligns to wpbridge' );
$assert( false !== strpos( $readme_md, 'https://meta.cyberforums.com/c/wenpai-org/2' ) && false === strpos( $readme_md, 'c/wenpai/2' ), 'P1-8: README.md community link aligns to c/wenpai-org/2' );
$assert( false === stripos( $readme_txt, 'QQ Mail' ) && false === stripos( $readme_txt, 'configuration wizard' ) && false === strpos( $readme_txt, 'FeiCode' ) && false !== strpos( $readme_txt, 'feiCode' ) && false !== strpos( $readme_txt, 'v0.19.1' ), 'P1-8: readme.txt is truthful for v1.9.7 with feiCode spelling and v0.19.1' );

// Cleanup temp directory.
foreach ( glob( $cache . '/*' ) ?: array() as $f ) { @unlink( $f ); }
@rmdir( $cache );
@rmdir( $custom_dir );
@rmdir( $content . '/uploads' );
@rmdir( $content );
@rmdir( $tmp_base );

echo "WPAvatar R1 P0/P1 remediation unit tests: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
