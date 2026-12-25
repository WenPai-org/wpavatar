<?php
/**
 * Unit tests for WPAvatar WP 6.9+ Core Ability (`wpavatar/status`) and EcoServiceGuard (`cravatar_media`).
 *
 * @package WPAvatar
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/includes/class-wpavatar-abilities.php';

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
		public function get_error_code() {
			return $this->code;
		}
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $capability ) {
		return 'manage_options' === $capability && ! empty( $GLOBALS['wpavatar_test_is_admin'] );
	}
}

if ( ! function_exists( 'update_option' ) ) {
	function update_option( $name, $value, $autoload = null ) {
		unset( $autoload );
		$GLOBALS['wpavatar_test_options'][ $name ] = $value;
		return true;
	}
}

if ( ! function_exists( 'wp_register_ability_category' ) ) {
	function wp_register_ability_category( $slug, $args ) {
		$GLOBALS['wpavatar_test_ability_categories'][ $slug ] = $args;
		return true;
	}
}

if ( ! function_exists( 'wp_has_ability_category' ) ) {
	function wp_has_ability_category( $slug ) {
		return isset( $GLOBALS['wpavatar_test_ability_categories'][ $slug ] );
	}
}

if ( ! function_exists( 'wp_register_ability' ) ) {
	function wp_register_ability( $name, $args ) {
		$GLOBALS['wpavatar_test_abilities'][ $name ] = $args;
		return true;
	}
}

if ( ! function_exists( 'wp_has_ability' ) ) {
	function wp_has_ability( $name ) {
		return isset( $GLOBALS['wpavatar_test_abilities'][ $name ] );
	}
}

final class AbilitiesAndEcoGuardTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wpavatar_test_options']            = array();
		$GLOBALS['wpavatar_test_is_admin']           = false;
		$GLOBALS['wpavatar_test_ability_categories'] = array();
		$GLOBALS['wpavatar_test_abilities']          = array();
		\WPAvatar\Abilities::eco_service_guard( true );
	}

	public function testCanonicalCatalogContainsCravatarMedia(): void {
		$guard = \WPAvatar\Abilities::eco_service_guard( true );
		self::assertNotNull( $guard );
		self::assertTrue( \WenPai\PluginCore\Registry\EcosystemCatalog::has( 'cravatar_media' ) );
		self::assertContains( 'cravatar_media', \WenPai\PluginCore\Registry\EcosystemCatalog::ids() );
	}

	public function testEcoServiceGuardTogglesCravatarMedia(): void {
		$guard = \WPAvatar\Abilities::eco_service_guard( true );
		self::assertNotNull( $guard );
		self::assertTrue( \WPAvatar\Abilities::is_eco_service_enabled( 'cravatar_media' ) );

		$disabled = $guard->set_service_enabled( 'cravatar_media', false );
		self::assertIsArray( $disabled );
		self::assertFalse( $disabled['enabled'] );
		self::assertFalse( \WPAvatar\Abilities::is_eco_service_enabled( 'cravatar_media' ) );

		$enabled = $guard->set_service_enabled( 'cravatar_media', true );
		self::assertIsArray( $enabled );
		self::assertTrue( $enabled['enabled'] );
		self::assertTrue( \WPAvatar\Abilities::is_eco_service_enabled( 'cravatar_media' ) );
	}

	public function testAbilityCategoryAndStatusRegistration(): void {
		\WPAvatar\Abilities::register_category();
		\WPAvatar\Abilities::register_abilities();

		self::assertArrayHasKey( 'wenpai', $GLOBALS['wpavatar_test_ability_categories'] );
		self::assertArrayHasKey( 'wpavatar/status', $GLOBALS['wpavatar_test_abilities'] );

		$ability = $GLOBALS['wpavatar_test_abilities']['wpavatar/status'];
		self::assertSame( 'wenpai', $ability['category'] );
		self::assertTrue( $ability['meta']['annotations']['readonly'] );
		self::assertFalse( $ability['meta']['annotations']['destructive'] );
		self::assertTrue( $ability['meta']['annotations']['idempotent'] );
	}

	public function testPermissionCallbackRequiresManageOptions(): void {
		$GLOBALS['wpavatar_test_is_admin'] = false;
		self::assertFalse( \WPAvatar\Abilities::check_permission() );

		$GLOBALS['wpavatar_test_is_admin'] = true;
		self::assertTrue( \WPAvatar\Abilities::check_permission() );
	}

	public function testExecuteStatusReturnsSanitizedNonSecretPayload(): void {
		$GLOBALS['wpavatar_test_options']['wpavatar_cdn_type']        = 'cravatar_route';
		$GLOBALS['wpavatar_test_options']['wpavatar_cravatar_route']  = 'cn.cravatar.com';
		$GLOBALS['wpavatar_test_options']['wpavatar_enable_cache']    = false;
		$GLOBALS['wpavatar_test_options']['wpavatar_enable_cravatar'] = true;

		$status = \WPAvatar\Abilities::execute_status();

		self::assertSame( 'wpavatar', $status['plugin'] );
		self::assertSame( WPAVATAR_VERSION, $status['version'] );
		self::assertSame( 'cravatar_route', $status['cdn_type'] );
		self::assertSame( 'cn.cravatar.com', $status['active_provider'] );
		self::assertFalse( $status['local_cache_enabled'] );
		self::assertIsArray( $status['multisite_mode'] );
		self::assertFalse( $status['multisite_mode']['is_multisite'] );
		self::assertArrayHasKey( 'cravatar_media', $status['eco_services'] );
		self::assertTrue( $status['eco_services']['cravatar_media'] );

		$json = (string) json_encode( $status );
		self::assertStringNotContainsString( '@', $json );
		self::assertStringNotContainsString( 'secret', strtolower( $json ) );
		self::assertStringNotContainsString( 'token', strtolower( $json ) );
	}

	public function testWenPaiUpdateChannelAndStandaloneUpdaterWiring(): void {
		$root    = dirname( __DIR__ );
		$main    = (string) file_get_contents( $root . '/wpavatar.php' );
		$updater = (string) file_get_contents( $root . '/includes/class-wpavatar-updater.php' );

		self::assertMatchesRegularExpression( '/^ \* Update URI:\s*https:\/\/updates\.wenpai\.net\/?$/m', $main );
		self::assertStringContainsString( "includes/class-wpavatar-updater.php", $main );
		self::assertStringContainsString( 'new WPAvatar_Updater(', $main );
		self::assertMatchesRegularExpression( "/add_action\(\s*'plugins_loaded',[\s\S]*?new\s+WPAvatar_Updater\([\s\S]*?,\s*(1[2-9]|[2-9][0-9])\s*\);/", $main );
		self::assertStringContainsString( '\\WenPai\\PluginCore\\Updater\\UpdaterClient', $updater );
		self::assertStringContainsString( 'wpavatar_updater_override', $updater );
		self::assertStringContainsString( 'wenpai_updater_override', $updater );
	}
}
