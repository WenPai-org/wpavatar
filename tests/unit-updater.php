<?php
/**
 * Offline unit tests for WPAvatar standalone WenPai Cloud Bridge updater wiring.
 *
 * Verifies:
 * 1. Requiring `class-wpavatar-updater.php` performs zero pre-`init` i18n calls and does not
 *    prematurely boot PluginCore before `plugins_loaded`.
 * 2. `WPAvatar_Updater` delegates to `\WenPai\PluginCore\Updater\UpdaterClient` and registers
 *    `update_plugins_updates.wenpai.net`, `plugins_api`, `upgrader_pre_download`, and
 *    `upgrader_process_complete` with zero pre-`init` i18n calls.
 * 3. `check_update()` queries `https://updates.wenpai.net/api/v1/update-check` and returns update payloads.
 * 4. `plugin_info()` returns modal metadata and applies whitelabel `brand_callback` post-`init`,
 *    while `resolve_whitelabel_brand()` short-circuits cleanly pre-`init` with zero i18n calls.
 * 5. Both `wpavatar_updater_override` and `wenpai_updater_override` yield cleanly.
 * 6. `wpavatar.php` registers `WPAvatar_Updater` on `plugins_loaded` at priority >= 12.
 *
 * @package WPAvatar
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WINC_TEST_SENTINEL', true );
define( 'WENPAI_CORE_UNIT_TEST', true );
define( 'WPINC', 'wp-includes' );
define( 'WPAVATAR_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'WP_PLUGIN_DIR', sys_get_temp_dir() . '/wpavatar-updater-nonexistent' );

$GLOBALS['wpavatar_upd_filters']         = array();
$GLOBALS['wpavatar_upd_actions']         = array();
$GLOBALS['wpavatar_upd_overrides']       = array();
$GLOBALS['wpavatar_upd_site_transients'] = array();
$GLOBALS['wpavatar_upd_did_actions']     = array(
	'plugins_loaded' => 0,
	'init'           => 0,
);
$GLOBALS['wpavatar_upd_i18n_calls']      = array();
$GLOBALS['wpavatar_upd_brand']           = '';

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $message;
		public $data;
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = (string) $code;
			$this->message = (string) $message;
			$this->data    = $data;
		}
		public function get_error_code() { return $this->code; }
		public function get_error_message() { return $this->message; }
		public function get_error_data() { return $this->data; }
	}
}

function is_wp_error( $thing ): bool {
	return $thing instanceof WP_Error;
}

function did_action( string $hook ): int {
	return (int) ( $GLOBALS['wpavatar_upd_did_actions'][ $hook ] ?? 0 );
}

function __( string $text, string $domain = 'default' ): string {
	$GLOBALS['wpavatar_upd_i18n_calls'][] = array( 'fn' => '__', 'text' => $text, 'domain' => $domain, 'init' => did_action( 'init' ) );
	return $text;
}

function _x( string $text, string $context, string $domain = 'default' ): string {
	unset( $context );
	$GLOBALS['wpavatar_upd_i18n_calls'][] = array( 'fn' => '_x', 'text' => $text, 'domain' => $domain, 'init' => did_action( 'init' ) );
	return $text;
}

function esc_html__( string $text, string $domain = 'default' ): string {
	$GLOBALS['wpavatar_upd_i18n_calls'][] = array( 'fn' => 'esc_html__', 'text' => $text, 'domain' => $domain, 'init' => did_action( 'init' ) );
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr__( string $text, string $domain = 'default' ): string {
	$GLOBALS['wpavatar_upd_i18n_calls'][] = array( 'fn' => 'esc_attr__', 'text' => $text, 'domain' => $domain, 'init' => did_action( 'init' ) );
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function wp_json_encode( $data ) {
	return json_encode( $data );
}

function add_filter( string $tag, $cb, int $prio = 10, int $args = 1 ): bool {
	$GLOBALS['wpavatar_upd_filters'][ $tag ][] = array( 'cb' => $cb, 'prio' => $prio, 'args' => $args );
	return true;
}

function add_action( string $tag, $cb, int $prio = 10, int $args = 1 ): bool {
	$GLOBALS['wpavatar_upd_actions'][ $tag ][] = array( 'cb' => $cb, 'prio' => $prio, 'args' => $args );
	return true;
}

function apply_filters( string $tag, $val, ...$extra ) {
	unset( $extra );
	if ( 'wenpai_core_pre_resolve_host' === $tag ) {
		return array( '93.184.216.34' );
	}
	if ( 'wenpai_plugin_display' === $tag && '' !== $GLOBALS['wpavatar_upd_brand'] && is_array( $val ) ) {
		$val['brand']      = $GLOBALS['wpavatar_upd_brand'];
		$val['whitelabel'] = true;
		return $val;
	}
	if ( array_key_exists( $tag, $GLOBALS['wpavatar_upd_overrides'] ) ) {
		return $GLOBALS['wpavatar_upd_overrides'][ $tag ];
	}
	return $val;
}

function get_site_transient( string $key ) {
	return array_key_exists( $key, $GLOBALS['wpavatar_upd_site_transients'] ) ? $GLOBALS['wpavatar_upd_site_transients'][ $key ] : false;
}

function set_site_transient( string $key, $val, int $ttl = 0 ): bool {
	unset( $ttl );
	$GLOBALS['wpavatar_upd_site_transients'][ $key ] = $val;
	return true;
}

function delete_site_transient( string $key ): bool {
	unset( $GLOBALS['wpavatar_upd_site_transients'][ $key ] );
	return true;
}

$pass   = 0;
$fail   = 0;
$assert = static function ( bool $cond, string $label ) use ( &$pass, &$fail ): void {
	if ( $cond ) {
		++$pass;
	} else {
		++$fail;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
};

// 1. Pre-plugins_loaded guard: requiring class file & calling ensure_core_loaded() must NOT boot core or call i18n.
require_once dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
require_once dirname( __DIR__ ) . '/includes/class-wpavatar-updater.php';

WPAvatar_Updater::ensure_core_loaded();
$info_before = wenpai_plugin_core_info();
$assert( empty( $info_before['booted'] ), 'ensure_core_loaded does NOT boot PluginCore before plugins_loaded' );
$assert( array() === $GLOBALS['wpavatar_upd_i18n_calls'], 'zero i18n calls during require + pre-plugins_loaded guard' );
$assert( '' === WPAvatar_Updater::resolve_whitelabel_brand(), 'resolve_whitelabel_brand returns empty string before init' );
$assert( array() === $GLOBALS['wpavatar_upd_i18n_calls'], 'zero pre-init i18n calls from resolve_whitelabel_brand()' );

// 2. Simulate plugins_loaded@0/1 arbitration completing before plugins_loaded@12 instantiation.
$GLOBALS['wpavatar_upd_did_actions']['plugins_loaded'] = 1;
wenpai_plugin_core_boot();
$info_after = wenpai_plugin_core_info();
$assert( ! empty( $info_after['booted'] ) && empty( $info_after['late'] ), 'PluginCore boots cleanly with core_late=0' );
$assert( class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ), 'UpdaterClient autoloads cleanly after plugins_loaded@0/1' );

// 3. Instantiate WPAvatar_Updater at plugins_loaded@12 (still pre-init) and verify hooks + zero pre-init i18n.
$GLOBALS['wpavatar_upd_filters']    = array();
$GLOBALS['wpavatar_upd_actions']    = array();
$GLOBALS['wpavatar_upd_i18n_calls'] = array();
$captured_url                       = '';

$updater = new WPAvatar_Updater(
	'wpavatar/wpavatar.php',
	'1.9.7',
	array(
		'transport' => static function ( string $url, array $args ) use ( &$captured_url ): array {
			unset( $args );
			$captured_url = $url;
			if ( false !== strpos( $url, '/update-check' ) ) {
				return array(
					'response' => array( 'code' => 200 ),
					'body'     => (string) json_encode(
						array(
							'plugins' => array(
								'wpavatar/wpavatar.php' => array(
									'slug'    => 'wpavatar',
									'version' => '1.9.8',
									'url'     => 'https://wpcy.com/avatar',
									'package' => 'https://updates.wenpai.net/releases/wpavatar-1.9.8.zip',
								),
							),
						)
					),
				);
			}
			return array(
				'response' => array( 'code' => 200 ),
				'body'     => (string) json_encode(
					array(
						'name'    => '文派头像',
						'slug'    => 'wpavatar',
						'version' => '1.9.8',
					)
				),
			);
		},
	)
);

$assert( $updater->client() instanceof \WenPai\PluginCore\Updater\UpdaterClient, 'WPAvatar_Updater delegates to UpdaterClient' );
$assert( $updater->is_registered(), 'WPAvatar_Updater registers hooks when not overridden' );
$assert( ! empty( $GLOBALS['wpavatar_upd_filters']['update_plugins_updates.wenpai.net'] ), 'registers update_plugins_updates.wenpai.net filter' );
$assert( ! empty( $GLOBALS['wpavatar_upd_filters']['plugins_api'] ), 'registers plugins_api filter' );
$assert( ! empty( $GLOBALS['wpavatar_upd_filters']['upgrader_pre_download'] ), 'registers upgrader_pre_download integrity guard' );
$assert( ! empty( $GLOBALS['wpavatar_upd_actions']['upgrader_process_complete'] ), 'registers upgrader_process_complete cache flush' );
$assert( array() === $GLOBALS['wpavatar_upd_i18n_calls'], 'zero pre-init i18n calls during construction and hook registration' );

// 4. check_update() roundtrip against updates.wenpai.net/api/v1/update-check.
$upd = $updater->check_update( false, array( 'Version' => '1.9.7' ), 'wpavatar/wpavatar.php', array( 'zh_CN' ) );
$assert( 'https://updates.wenpai.net/api/v1/update-check' === $captured_url, 'requests updates.wenpai.net/api/v1/update-check' );
$assert( is_object( $upd ) && ( $upd->new_version ?? '' ) === '1.9.8', 'returns newer version update payload' );

// 5. plugin_info() modal metadata + post-init whitelabel brand_callback.
$GLOBALS['wpavatar_upd_did_actions']['init'] = 1;
$GLOBALS['wpavatar_upd_brand']               = '企业私有头像';
$info                                        = $updater->plugin_info( false, 'plugin_information', (object) array( 'slug' => 'wpavatar' ) );
$assert( is_object( $info ) && ( $info->name ?? '' ) === '企业私有头像', 'plugin_info applies whitelabel brand_callback post-init' );
$GLOBALS['wpavatar_upd_brand'] = '';

// 6. Cooperative override filters yield cleanly.
$GLOBALS['wpavatar_upd_filters']   = array();
$GLOBALS['wpavatar_upd_overrides'] = array( 'wpavatar_updater_override' => true );
$y1                                = new WPAvatar_Updater( 'wpavatar/wpavatar.php', '1.9.7' );
$assert( ! $y1->is_registered() && empty( $GLOBALS['wpavatar_upd_filters']['update_plugins_updates.wenpai.net'] ) && empty( $GLOBALS['wpavatar_upd_filters']['plugins_api'] ), 'yields on wpavatar_updater_override' );

$GLOBALS['wpavatar_upd_filters']   = array();
$GLOBALS['wpavatar_upd_overrides'] = array( 'wenpai_updater_override' => true );
$y2                                = new WPAvatar_Updater( 'wpavatar/wpavatar.php', '1.9.7' );
$assert( ! $y2->is_registered() && empty( $GLOBALS['wpavatar_upd_filters']['update_plugins_updates.wenpai.net'] ) && empty( $GLOBALS['wpavatar_upd_filters']['plugins_api'] ), 'yields on wenpai_updater_override' );
$GLOBALS['wpavatar_upd_overrides'] = array();

// 7. Static wiring check on wpavatar.php: Update URI + plugins_loaded priority >= 12 + no top-level core boot.
$main_src = (string) file_get_contents( dirname( __DIR__ ) . '/wpavatar.php' );
$assert( 1 === preg_match( '/^ \* Update URI:\s*https:\/\/updates\.wenpai\.net\/?$/m', $main_src ), 'wpavatar.php declares Update URI: https://updates.wenpai.net' );
$assert( 1 === preg_match( "/add_action\(\s*'plugins_loaded',[\s\S]*?new\s+WPAvatar_Updater\([\s\S]*?,\s*(1[2-9]|[2-9][0-9])\s*\);/", $main_src ), 'wpavatar.php wires WPAvatar_Updater on plugins_loaded >= 12' );
$assert( false === strpos( $main_src, 'wenpai_plugin_core_boot(' ), 'wpavatar.php never calls wenpai_plugin_core_boot() directly' );

if ( $fail > 0 ) {
	fwrite( STDERR, "FAILED: {$fail} failed ({$pass} passed)\n" );
	exit( 1 );
}
echo "PASS unit-updater ({$pass}/{$pass})\n";
