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
	strpos( $ci_src, '1.9.6' ) === false,
	'.forgejo/workflows/wp-plugin-ci.yml has zero hardcoded 1.9.6 references'
);

// 2. Header alignment and invariants.
preg_match( '/^\s*\*\s*Tested up to:\s*([^\r\n]+)/m', $main_src, $m_tested );
preg_match( '/^Tested up to:\s*([^\r\n]+)/m', $readme_src, $r_tested );
preg_match( '/^\s*\*\s*Requires at least:\s*([^\r\n]+)/m', $main_src, $m_req_wp );
preg_match( '/^Requires at least:\s*([^\r\n]+)/m', $readme_src, $r_req_wp );
preg_match( '/^\s*\*\s*Requires PHP:\s*([^\r\n]+)/m', $main_src, $m_req_php );
preg_match( '/^Requires PHP:\s*([^\r\n]+)/m', $readme_src, $r_req_php );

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
	strpos( $main_src, 'Plugin Name: WPAvatar' ) !== false
		&& strpos( $main_src, 'Update URI: https://updates.wenpai.net' ) !== false
		&& strpos( $main_src, 'Text Domain: wpavatar' ) !== false,
	'Plugin Name, Update URI, and Text Domain invariants preserved'
);

// 3. Offline runtime test for Compatibility::is_wp_china_yes_active().
require_once $root . '/includes/wpcy-compatibility.php';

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
