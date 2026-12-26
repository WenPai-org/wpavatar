<?php
/**
 * Wave 2 W2-10 regression tests for WPAvatar 1.9.7 metadata, Update URI,
 * languages/wpavatar.pot completeness, and single-site/multisite uninstall
 * transient cleanup.
 *
 * @package WPAvatar
 */

use PHPUnit\Framework\TestCase;

final class ReleaseW210AndUninstallTest extends TestCase {

	public function testVersion197AndUpdateUriMetadataConsistency(): void {
		$root   = dirname( __DIR__ );
		$main   = (string) file_get_contents( $root . '/wpavatar.php' );
		$readme = (string) file_get_contents( $root . '/readme.txt' );

		self::assertSame( '1.9.7', WPAVATAR_VERSION );
		self::assertMatchesRegularExpression( '/^ \* Plugin Name:\s*文派头像\s*$/m', $main );
		self::assertMatchesRegularExpression( '/^ \* Version:\s*1\.9\.7\s*$/m', $main );
		self::assertMatchesRegularExpression( '/^ \* Update URI:\s*https:\/\/updates\.wenpai\.net\/?$/m', $main );
		self::assertMatchesRegularExpression( '/^ \* Requires at least:\s*5\.4\s*$/m', $main );
		self::assertMatchesRegularExpression( '/^ \* Requires PHP:\s*7\.4\s*$/m', $main );
		self::assertMatchesRegularExpression( '/^ \* Text Domain:\s*wpavatar\s*$/m', $main );
		self::assertMatchesRegularExpression( '/^ \* Domain Path:\s*\/languages\s*$/m', $main );
		self::assertMatchesRegularExpression( "/^define\\(\\s*'WPAVATAR_VERSION',\\s*'1\\.9\\.7'\\s*\\);$/m", $main );

		self::assertMatchesRegularExpression( '/^Stable tag:\s*1\.9\.7\s*$/m', $readme );
		self::assertMatchesRegularExpression( '/^Requires at least:\s*5\.4\s*$/m', $readme );
		self::assertMatchesRegularExpression( '/^Requires PHP:\s*7\.4\s*$/m', $readme );
		self::assertMatchesRegularExpression( '/^= 1\.9\.7 =$/m', $readme );
		self::assertStringNotContainsString( 'wpavatar.com', $readme );
	}

	public function testPotTemplateExistsAndCoversPluginGettextStrings(): void {
		$pot_path = dirname( __DIR__ ) . '/languages/wpavatar.pot';
		self::assertFileExists( $pot_path );

		$pot = (string) file_get_contents( $pot_path );
		self::assertGreaterThan( 10000, strlen( $pot ) );
		self::assertStringContainsString( 'Project-Id-Version: 文派头像 1.9.7', $pot );
		self::assertStringContainsString( 'Report-Msgid-Bugs-To: https://meta.cyberforums.com/c/wenpai/2', $pot );
		self::assertStringNotContainsString( 'wordpress.org', $pot );
		self::assertStringContainsString( 'X-Domain: wpavatar', $pot );
		self::assertStringNotContainsString( 'gapp-', $pot );

		$msgid_count = preg_match_all( '/^msgid\s+"[^"\r\n]+"/m', $pot );
		self::assertGreaterThanOrEqual( 350, (int) $msgid_count );
	}

	public function testUninstallExitsSafelyWithoutGuardConstant(): void {
		$result = $this->runUninstallHarness( false, false );
		self::assertSame( 0, $result['exit_code'], $result['stderr'] );
		self::assertTrue( $result['payload']['guarded_exit'] );
	}

	public function testSingleSiteUninstallPurgesOptionsCronAndWpavatarTransientsOnly(): void {
		$result = $this->runUninstallHarness( true, false );
		self::assertSame( 0, $result['exit_code'], $result['stderr'] );

		$data = $result['payload'];
		self::assertContains( 'wpavatar_enable_cravatar', $data['deleted_options'] );
		self::assertContains( 'wpavatar_users_size', $data['deleted_options'] );
		self::assertContains( 'wpavatar_ms_store', $data['deleted_options'] );
		self::assertContains( 'wpavatar_telemetry_opt_in', $data['deleted_options'] );
		self::assertContains( '_wpavatar_demo_backup', $data['deleted_options'] );
		self::assertContains( 'wpavatar_wpcy_synergy_sync', $data['deleted_options'] );
		self::assertCount( 25, $data['deleted_options'] );
		self::assertSame( array( 'wpavatar_purge_cache', 'wpavatar_prewarm_cache_batch', 'wenpai_core_usage_beacon_wpavatar' ), $data['cleared_crons'][1] ?? array() );

		self::assertContains( 'wpavatar_route_probe', $data['deleted_transients'][1] ?? array() );
		self::assertContains( 'wpavatar_cache_health', $data['deleted_transients'][1] ?? array() );
		self::assertContains( 'wpavatar_update_meta', $data['deleted_site_transients'] );

		$remaining = $data['remaining_options'][1] ?? array();
		self::assertNotContains( '_transient_wpavatar_route_probe', $remaining );
		self::assertNotContains( '_transient_timeout_wpavatar_route_probe', $remaining );
		self::assertNotContains( '_transient_timeout_wpavatar_orphan', $remaining );
		self::assertNotContains( '_site_transient_wpavatar_update_meta', $remaining );
		self::assertNotContains( '_site_transient_timeout_wpavatar_update_meta', $remaining );

		self::assertContains( '_transient_other_plugin_notice', $remaining );
		self::assertContains( '_transient_wpavatarx_adjacent', $remaining );
		self::assertContains( 'unrelated_site_option', $remaining );
	}

	public function testMultisiteUninstallPurgesNetworkAndPerBlogWpavatarTransients(): void {
		$result = $this->runUninstallHarness( true, true );
		self::assertSame( 0, $result['exit_code'], $result['stderr'] );

		$data = $result['payload'];
		self::assertCount( 29, $data['deleted_site_options'] );
		self::assertContains( 'wpavatar_network_enabled', $data['deleted_site_options'] );
		self::assertContains( 'wpavatar_network_controlled_options', $data['deleted_site_options'] );
		self::assertContains( 'wenpai_core_hide_subsite_menu_wpavatar', $data['deleted_site_options'] );
		self::assertContains( 'wpavatar_net_status', $data['deleted_site_transients'] );

		self::assertNotContains( '_site_transient_wpavatar_net_status', $data['remaining_sitemeta'] );
		self::assertNotContains( '_site_transient_timeout_wpavatar_net_status', $data['remaining_sitemeta'] );
		self::assertNotContains( '_site_transient_timeout_wpavatar_net_orphan', $data['remaining_sitemeta'] );
		self::assertContains( '_site_transient_other_network_key', $data['remaining_sitemeta'] );

		foreach ( array( 1, 2 ) as $blog_id ) {
			self::assertContains( 'wpavatar_purge_cache', $data['cleared_crons'][ $blog_id ] ?? array() );
			self::assertContains( 'wpavatar_prewarm_cache_batch', $data['cleared_crons'][ $blog_id ] ?? array() );
			self::assertContains( 'wpavatar_blog_' . $blog_id, $data['deleted_transients'][ $blog_id ] ?? array() );
			$rem = $data['remaining_options'][ $blog_id ] ?? array();
			self::assertNotContains( '_transient_wpavatar_blog_' . $blog_id, $rem );
			self::assertNotContains( '_transient_timeout_wpavatar_blog_' . $blog_id, $rem );
			self::assertNotContains( '_transient_timeout_wpavatar_orphan_' . $blog_id, $rem );
			self::assertContains( '_transient_keep_blog_' . $blog_id, $rem );
		}
	}

	/**
	 * Execute uninstall.php inside an isolated PHP subprocess with mock WP + wpdb state.
	 *
	 * @param bool $define_guard Whether to define WP_UNINSTALL_PLUGIN.
	 * @param bool $multisite    Whether to simulate multisite installation.
	 * @return array{exit_code: int, payload: array<string, mixed>, stderr: string}
	 */
	private function runUninstallHarness( bool $define_guard, bool $multisite ): array {
		$uninstall_file = dirname( __DIR__ ) . '/uninstall.php';
		$code           = <<<'PHP'
$guard     = '1' === $argv[1];
$multisite = '1' === $argv[2];
$target    = $argv[3];

if ( $guard ) {
	define( 'WP_UNINSTALL_PLUGIN', 'wpavatar/wpavatar.php' );
}

$state = array(
	'multisite'               => $multisite,
	'blog_id'                 => 1,
	'blog_stack'              => array(),
	'deleted_options'         => array(),
	'deleted_site_options'    => array(),
	'deleted_transients'      => array(),
	'deleted_site_transients' => array(),
	'cleared_crons'           => array(),
	'options_tables'          => array(
		1 => array(
			'_transient_wpavatar_route_probe',
			'_transient_timeout_wpavatar_route_probe',
			'_transient_wpavatar_cache_health',
			'_transient_timeout_wpavatar_orphan',
			'_transient_wpavatar_blog_1',
			'_transient_timeout_wpavatar_blog_1',
			'_transient_timeout_wpavatar_orphan_1',
			'_site_transient_wpavatar_update_meta',
			'_site_transient_timeout_wpavatar_update_meta',
			'_transient_other_plugin_notice',
			'_transient_wpavatarx_adjacent',
			'_transient_keep_blog_1',
			'unrelated_site_option',
		),
		2 => array(
			'_transient_wpavatar_blog_2',
			'_transient_timeout_wpavatar_blog_2',
			'_transient_timeout_wpavatar_orphan_2',
			'_transient_keep_blog_2',
		),
	),
	'sitemeta_table'          => array(
		'_site_transient_wpavatar_net_status',
		'_site_transient_timeout_wpavatar_net_status',
		'_site_transient_timeout_wpavatar_net_orphan',
		'_site_transient_other_network_key',
	),
);

function is_multisite() {
	return $GLOBALS['state']['multisite'];
}
function get_sites( $args = array() ) {
	unset( $args );
	return array( 1, 2 );
}
function switch_to_blog( $blog_id ) {
	$GLOBALS['state']['blog_stack'][] = $GLOBALS['state']['blog_id'];
	$GLOBALS['state']['blog_id']      = (int) $blog_id;
	$GLOBALS['wpdb']->options         = 'wp_' . (int) $blog_id . '_options';
	return true;
}
function restore_current_blog() {
	$prev                        = array_pop( $GLOBALS['state']['blog_stack'] );
	$GLOBALS['state']['blog_id'] = null !== $prev ? (int) $prev : 1;
	$GLOBALS['wpdb']->options    = 'wp_' . $GLOBALS['state']['blog_id'] . '_options';
	return true;
}
function delete_option( $name ) {
	if ( ! in_array( $name, $GLOBALS['state']['deleted_options'], true ) ) {
		$GLOBALS['state']['deleted_options'][] = $name;
	}
	return true;
}
function delete_site_option( $name ) {
	$GLOBALS['state']['deleted_site_options'][] = $name;
	return true;
}
function delete_transient( $name ) {
	$b = $GLOBALS['state']['blog_id'];
	$GLOBALS['state']['deleted_transients'][ $b ][] = $name;
	$GLOBALS['state']['options_tables'][ $b ]       = array_values(
		array_diff(
			$GLOBALS['state']['options_tables'][ $b ],
			array( '_transient_' . $name, '_transient_timeout_' . $name )
		)
	);
	return true;
}
function delete_site_transient( $name ) {
	$GLOBALS['state']['deleted_site_transients'][] = $name;
	if ( is_multisite() ) {
		$GLOBALS['state']['sitemeta_table'] = array_values(
			array_diff(
				$GLOBALS['state']['sitemeta_table'],
				array( '_site_transient_' . $name, '_site_transient_timeout_' . $name )
			)
		);
	} else {
		$b = $GLOBALS['state']['blog_id'];
		$GLOBALS['state']['options_tables'][ $b ] = array_values(
			array_diff(
				$GLOBALS['state']['options_tables'][ $b ],
				array( '_site_transient_' . $name, '_site_transient_timeout_' . $name )
			)
		);
	}
	return true;
}
function wp_clear_scheduled_hook( $hook ) {
	$b = $GLOBALS['state']['blog_id'];
	if ( ! in_array( $hook, $GLOBALS['state']['cleared_crons'][ $b ] ?? array(), true ) ) {
		$GLOBALS['state']['cleared_crons'][ $b ][] = $hook;
	}
	return 1;
}

class MockUninstallWpdb {
	public $options  = 'wp_1_options';
	public $sitemeta = 'wp_sitemeta';

	public function esc_like( string $text ): string {
		return addcslashes( $text, '_%\\' );
	}

	public function prepare( string $query, ...$args ): string {
		$idx = 0;
		return (string) preg_replace_callback(
			'/%s/',
			static function () use ( $args, &$idx ): string {
				$val = (string) ( $args[ $idx ] ?? '' );
				++$idx;
				return "'" . $val . "'";
			},
			$query
		);
	}

	private function matchesLike( string $candidate, string $like_pattern ): bool {
		$raw_prefix = stripslashes( rtrim( $like_pattern, '%' ) );
		return 0 === strpos( $candidate, $raw_prefix );
	}

	public function get_col( string $sql ): array {
		if ( ! preg_match( "/LIKE '([^']+)'/", $sql, $m ) ) {
			return array();
		}
		$pattern = $m[1];
		$source  = false !== strpos( $sql, $this->sitemeta )
			? $GLOBALS['state']['sitemeta_table']
			: $GLOBALS['state']['options_tables'][ $GLOBALS['state']['blog_id'] ];
		$out     = array();
		foreach ( $source as $key ) {
			if ( $this->matchesLike( $key, $pattern ) ) {
				$out[] = $key;
			}
		}
		return $out;
	}

	public function query( string $sql ): int {
		preg_match_all( "/LIKE '([^']+)'/", $sql, $m );
		$patterns = $m[1] ?? array();
		$is_meta  = false !== strpos( $sql, $this->sitemeta );
		$source   = $is_meta
			? $GLOBALS['state']['sitemeta_table']
			: $GLOBALS['state']['options_tables'][ $GLOBALS['state']['blog_id'] ];
		$kept     = array();
		$removed  = 0;
		foreach ( $source as $key ) {
			$matched = false;
			foreach ( $patterns as $pat ) {
				if ( $this->matchesLike( $key, $pat ) ) {
					$matched = true;
					break;
				}
			}
			if ( $matched ) {
				++$removed;
			} else {
				$kept[] = $key;
			}
		}
		if ( $is_meta ) {
			$GLOBALS['state']['sitemeta_table'] = $kept;
		} else {
			$GLOBALS['state']['options_tables'][ $GLOBALS['state']['blog_id'] ] = $kept;
		}
		return $removed;
	}
}

$GLOBALS['wpdb'] = new MockUninstallWpdb();

register_shutdown_function(
	static function (): void {
		$guarded = ! defined( 'WP_UNINSTALL_PLUGIN' ) && empty( $GLOBALS['state']['deleted_options'] );
		echo json_encode(
			array(
				'guarded_exit'            => $guarded,
				'deleted_options'         => $GLOBALS['state']['deleted_options'],
				'deleted_site_options'    => $GLOBALS['state']['deleted_site_options'],
				'deleted_transients'      => $GLOBALS['state']['deleted_transients'],
				'deleted_site_transients' => $GLOBALS['state']['deleted_site_transients'],
				'cleared_crons'           => $GLOBALS['state']['cleared_crons'],
				'remaining_options'       => $GLOBALS['state']['options_tables'],
				'remaining_sitemeta'      => $GLOBALS['state']['sitemeta_table'],
			)
		);
	}
);

require $target;
PHP;

		$cmd = array(
			PHP_BINARY,
			'-r',
			$code,
			$define_guard ? '1' : '0',
			$multisite ? '1' : '0',
			$uninstall_file,
		);

		$descriptors = array(
			0 => array( 'pipe', 'r' ),
			1 => array( 'pipe', 'w' ),
			2 => array( 'pipe', 'w' ),
		);

		$proc = proc_open( $cmd, $descriptors, $pipes );
		self::assertIsResource( $proc );
		fclose( $pipes[0] );
		$stdout = (string) stream_get_contents( $pipes[1] );
		$stderr = (string) stream_get_contents( $pipes[2] );
		fclose( $pipes[1] );
		fclose( $pipes[2] );
		$exit_code = proc_close( $proc );

		$decoded = json_decode( $stdout, true );
		self::assertIsArray( $decoded, 'Unexpected subprocess output: ' . $stdout . ' / ' . $stderr );

		return array(
			'exit_code' => $exit_code,
			'payload'   => $decoded,
			'stderr'    => $stderr,
		);
	}
}
