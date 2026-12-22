<?php
/**
 * Runtime constants used only while PHPStan builds its symbol table.
 *
 * @package WPAvatar
 */

defined( 'ABSPATH' ) || define( 'ABSPATH', '/tmp/wordpress/' );
defined( 'WP_CONTENT_DIR' ) || define( 'WP_CONTENT_DIR', '/tmp/wordpress/wp-content' );
defined( 'WPAVATAR_VERSION' ) || define( 'WPAVATAR_VERSION', 'phpstan' );
defined( 'WPAVATAR_PLUGIN_DIR' ) || define( 'WPAVATAR_PLUGIN_DIR', __DIR__ . '/../../' );
defined( 'WPAVATAR_PLUGIN_URL' ) || define( 'WPAVATAR_PLUGIN_URL', 'https://example.test/wp-content/plugins/wpavatar/' );
defined( 'WPAVATAR_CACHE_DIR' ) || define( 'WPAVATAR_CACHE_DIR', WP_CONTENT_DIR . '/uploads/cravatar' );

if ( ! function_exists( 'wp_register_ability_category' ) ) {
	/**
	 * @param string               $slug Category slug.
	 * @param array<string, mixed> $args Category args.
	 * @return mixed
	 */
	function wp_register_ability_category( string $slug, array $args = array() ) {
		unset( $slug, $args );
		return true;
	}
}
if ( ! function_exists( 'wp_has_ability_category' ) ) {
	function wp_has_ability_category( string $slug ): bool {
		unset( $slug );
		return false;
	}
}
if ( ! function_exists( 'wp_register_ability' ) ) {
	/**
	 * @param string               $name Ability name.
	 * @param array<string, mixed> $args Ability args.
	 * @return mixed
	 */
	function wp_register_ability( string $name, array $args = array() ) {
		unset( $name, $args );
		return true;
	}
}
if ( ! function_exists( 'wp_has_ability' ) ) {
	function wp_has_ability( string $name ): bool {
		unset( $name );
		return false;
	}
}
