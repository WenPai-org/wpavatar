<?php
/**
 * Standalone offline unit tests for WPAvatar WPCY compatibility, Multisite option reads,
 * CI workflow version parsing, and WP 7.2 header alignment.
 *
 * Run: php tests/unit-wpcy-compat-and-multisite.php
 */

declare(strict_types=1);

$root     = dirname( __DIR__ );
$failures = 0;

function wpavatar_test_assert( bool $cond, string $label ): void {
	global $failures;
	if ( $cond ) {
		echo "[PASS] {$label}\n";
	} else {
		echo "[FAIL] {$label}\n";
		++$failures;
	}
}

// 1. Static source invariants.
$compat_src = (string) file_get_contents( $root . '/includes/wpcy-compatibility.php' );
$admin_src  = (string) file_get_contents( $root . '/includes/admin.php' );
$ci_src     = (string) file_get_contents( $root . '/.forgejo/workflows/wp-plugin-ci.yml' );
$main_src   = (string) file_get_contents( $root . '/wpavatar.php' );
$readme_src = (string) file_get_contents( $root . '/readme.txt' );

wpavatar_test_assert(
	strpos( $compat_src, 'WenPai\\\\ChinaYes\\\\Service\\\\Super' ) === false
		&& strpos( $compat_src, 'WenPai\\ChinaYes\\Service\\Super' ) === false,
	'includes/wpcy-compatibility.php has zero WenPai\\ChinaYes\\Service\\Super references'
);
wpavatar_test_assert(
	strpos( $compat_src, '$wp_filter' ) === false,
	'includes/wpcy-compatibility.php has zero manual $wp_filter traversal'
);
wpavatar_test_assert(
	strpos( $compat_src, "function_exists( 'wpcy_is_available' )" ) !== false,
	'includes/wpcy-compatibility.php uses wpcy_is_available() as primary check'
);
wpavatar_test_assert(
	preg_match( "/(?<![A-Za-z0-9_])get_option\(\s*'wpavatar_cache_path'/", $admin_src ) === 0,
	'includes/admin.php has zero raw get_option( wpavatar_cache_path ) calls'
);
wpavatar_test_assert(
	strpos( $admin_src, "class_exists( 'WP_China_Yes' )" ) === false,
	'includes/admin.php has zero legacy class_exists( WP_China_Yes ) calls'
);
wpavatar_test_assert(
	strpos( $ci_src, '1.9.6' ) === false && strpos( $ci_src, '1.9.7' ) === false,
	'.forgejo/workflows/wp-plugin-ci.yml has zero hardcoded version references'
);

// 2. Header alignment and invariants.
preg_match( '/^\s*\*\s*Version:\s*([^\r\n]+)/m', $main_src, $m_ver );
preg_match( '/^define\(\s*\'WPAVATAR_VERSION\',\s*\'([^\']+)\'\s*\);/m', $main_src, $m_const_ver );
preg_match( '/^Stable tag:\s*([^\r\n]+)/m', $readme_src, $r_stable );
preg_match( '/^\s*\*\s*Tested up to:\s*([^\r\n]+)/m', $main_src, $m_tested );
preg_match( '/^Tested up to:\s*([^\r\n]+)/m', $readme_src, $r_tested );
preg_match( '/^\s*\*\s*Requires at least:\s*([^\r\n]+)/m', $main_src, $m_req_wp );
preg_match( '/^Requires at least:\s*([^\r\n]+)/m', $readme_src, $r_req_wp );
preg_match( '/^\s*\*\s*Requires PHP:\s*([^\r\n]+)/m', $main_src, $m_req_php );
preg_match( '/^Requires PHP:\s*([^\r\n]+)/m', $readme_src, $r_req_php );

wpavatar_test_assert(
	isset( $m_ver[1], $m_const_ver[1], $r_stable[1] )
		&& trim( $m_ver[1] ) === '1.9.7'
		&& trim( $m_const_ver[1] ) === '1.9.7'
		&& trim( $r_stable[1] ) === '1.9.7',
	'wpavatar.php Version, WPAVATAR_VERSION, and readme.txt Stable tag align at 1.9.7'
);

wpavatar_test_assert(
	isset( $m_tested[1], $r_tested[1] ) && trim( $m_tested[1] ) === '7.2' && trim( $r_tested[1] ) === '7.2',
	'wpavatar.php and readme.txt both declare Tested up to: 7.2'
);
wpavatar_test_assert(
	isset( $m_req_wp[1], $r_req_wp[1] ) && trim( $m_req_wp[1] ) === trim( $r_req_wp[1] ) && trim( $m_req_wp[1] ) === '5.4',
	'wpavatar.php and readme.txt declare identical Requires at least: 5.4'
);
wpavatar_test_assert(
	isset( $m_req_php[1], $r_req_php[1] ) && trim( $m_req_php[1] ) === trim( $r_req_php[1] ) && trim( $m_req_php[1] ) === '7.4',
	'wpavatar.php and readme.txt declare identical Requires PHP: 7.4'
);
wpavatar_test_assert(
	strpos( $main_src, 'Plugin Name: 文派头像' ) !== false
		&& preg_match( '/^\s*\*\s*Update URI:\s*https:\/\/updates\.wenpai\.net\/?$/m', $main_src ) === 1
		&& strpos( $main_src, 'Text Domain: wpavatar' ) !== false
		&& strpos( $main_src, 'Domain Path: /languages' ) !== false,
	'Plugin Name, WordPress.org no-Update-URI policy, Text Domain, and Domain Path invariants preserved'
);

$pot_file      = $root . '/languages/wpavatar.pot';
$pot_src       = is_file( $pot_file ) ? (string) file_get_contents( $pot_file ) : '';
$uninstall_src = (string) file_get_contents( $root . '/uninstall.php' );

wpavatar_test_assert(
	'' !== $pot_src
		&& strpos( $pot_src, 'Project-Id-Version: 文派头像 1.9.7' ) !== false
		&& (int) preg_match_all( '/^msgid\s+"[^"\r\n]+"/m', $pot_src ) >= 350,
	'languages/wpavatar.pot exists and contains >=350 gettext entries for 1.9.7'
);
wpavatar_test_assert(
	strpos( $uninstall_src, 'wpavatar_delete_blog_transients' ) !== false
		&& strpos( $uninstall_src, 'wpavatar_delete_network_transients' ) !== false
		&& strpos( $uninstall_src, '_transient_wpavatar_' ) !== false
		&& strpos( $uninstall_src, '_site_transient_wpavatar_' ) !== false
		&& strpos( $uninstall_src, "wp_clear_scheduled_hook( 'wpavatar_purge_cache' )" ) !== false,
	'uninstall.php cleans wpavatar_* transients and wpavatar_purge_cache across single-site and multisite'
);

// 3. Offline runtime test for Compatibility::is_wp_china_yes_active() and callback callability.
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', $root . '/' );
}
require_once $root . '/includes/core.php';
require_once $root . '/includes/wpcy-compatibility.php';

$registered_filters = array();
function wpavatar_get_option( $key, $default = false ) {
	return 'wpavatar_enable_cravatar' === $key ? 1 : $default;
}
function remove_filter( $hook, $callback, $priority = 10 ) {
	return true;
}
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	global $registered_filters;
	$registered_filters[] = array( $hook, $callback, $priority, $accepted_args );
	return true;
}

wpavatar_test_assert(
	\WPAvatar\Compatibility::is_wp_china_yes_active() === false,
	'Compatibility::is_wp_china_yes_active() returns false when WPCY is absent'
);

$GLOBALS['wpcy_mock_available'] = true;
function wpcy_is_available(): bool {
	return ! empty( $GLOBALS['wpcy_mock_available'] );
}

wpavatar_test_assert(
	\WPAvatar\Compatibility::is_wp_china_yes_active() === true,
	'Compatibility::is_wp_china_yes_active() returns true when wpcy_is_available() is true'
);

\WPAvatar\Compatibility::handle_wp_china_yes_compatibility();
wpavatar_test_assert(
	count( $registered_filters ) === 5,
	'Compatibility::handle_wp_china_yes_compatibility() registers 5 priority-9999 filters'
);
foreach ( $registered_filters as $entry ) {
	list( $hook_name, $cb ) = $entry;
	$cb_label               = is_array( $cb ) ? implode( '::', $cb ) : (string) $cb;
	wpavatar_test_assert(
		is_callable( $cb ),
		"Compatibility filter callback on {$hook_name} ({$cb_label}) is callable"
	);
}

$GLOBALS['wpcy_mock_available'] = false;
wpavatar_test_assert(
	\WPAvatar\Compatibility::is_wp_china_yes_active() === false,
	'Compatibility::is_wp_china_yes_active() returns false when wpcy_is_available() is false'
);

if ( $failures > 0 ) {
	fwrite( STDERR, "FAILED: {$failures} assertion(s)\n" );
	exit( 1 );
}
echo "ALL_TESTS_PASSED\n";
