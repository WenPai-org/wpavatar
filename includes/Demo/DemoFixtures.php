<?php
/**
 * Standard Demo-Data Fixture Pack for WPAvatar (DEMO-STD-2026-21).
 *
 * Provides deterministic, zero-PII empty/demo/error/multisite states for UX QA,
 * tutorials, storefront shots, and agent verification with exact snapshot rollback.
 *
 * @package WPAvatar\Demo
 * @since   1.9.8
 */

namespace WPAvatar\Demo;

use WPAvatar\MultisiteStore;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\\DemoFixtures', false ) ) {

	/**
	 * Manages idempotent demo seeding, snapshot backup, exact reset, and read-only status.
	 */
	final class DemoFixtures {

		const BACKUP_OPTION  = '_wpavatar_demo_backup';
		const STATE_OPTION   = '_wpavatar_demo_state';
		const STATS_OPTION   = '_wpavatar_demo_stats';
		const ALLOWED_STATES = array( 'empty', 'demo', 'error', 'multisite' );
		const MISSING_MARKER = '__wpavatar_demo_missing__';

		/**
		 * Check whether environment guard permits mutating demo state.
		 *
		 * @param bool $allow_prod Explicit override for production environment.
		 * @return true|\WP_Error
		 */
		public static function check_environment_guard( bool $allow_prod = false ) {
			$env = function_exists( 'wp_get_environment_type' ) ? (string) wp_get_environment_type() : 'local';
			if ( 'production' === $env && ! $allow_prod ) {
				return new \WP_Error( 'wpavatar_demo_prod_blocked', __( '当前站点环境为 production，禁止直接写入演示数据；如确需执行，请显式传入 --allow-prod。', 'wpavatar' ) );
			}
			return true;
		}

		/**
		 * Seed deterministic zero-PII demo fixtures for a target state (idempotent backup).
		 *
		 * @param string $state      Target state: empty|demo|error|multisite.
		 * @param bool   $allow_prod Allow execution when wp_get_environment_type() === 'production'.
		 * @return array<string, mixed>|\WP_Error
		 */
		public static function seed( string $state = 'demo', bool $allow_prod = false ) {
			$guard = self::check_environment_guard( $allow_prod );
			if ( function_exists( 'is_wp_error' ) && is_wp_error( $guard ) ) {
				return $guard;
			}

			$clean_state = strtolower( trim( $state ) );
			if ( ! in_array( $clean_state, self::ALLOWED_STATES, true ) ) {
				return new \WP_Error(
					'wpavatar_demo_invalid_state',
					sprintf(
						/* translators: %s: comma-separated allowed demo states */
						__( '无效的演示状态，支持：%s', 'wpavatar' ),
						implode( ', ', self::ALLOWED_STATES )
					)
				);
			}

			self::ensure_backup_snapshot( 'multisite' === $clean_state );

			$fixture = DemoCatalog::fixture_for_state( $clean_state );
			foreach ( $fixture['site'] as $opt_key => $opt_val ) {
				update_option( $opt_key, $opt_val );
			}
			update_option( 'wpavatar_telemetry_opt_in', 0, false );

			if ( 'multisite' === $clean_state ) {
				self::apply_multisite_fixture( $fixture );
			}

			update_option( self::STATE_OPTION, array( 'state' => $clean_state, 'seeded_at' => gmdate( 'c' ) ), false );
			update_option( self::STATS_OPTION, $fixture['stats'], false );

			return self::status();
		}

		/**
		 * Restore exact pre-demo options and delete all _wpavatar_demo_* keys with zero residue.
		 *
		 * @param bool $allow_prod Allow execution when wp_get_environment_type() === 'production'.
		 * @return array<string, mixed>|\WP_Error
		 */
		public static function reset( bool $allow_prod = false ) {
			$guard = self::check_environment_guard( $allow_prod );
			if ( function_exists( 'is_wp_error' ) && is_wp_error( $guard ) ) {
				return $guard;
			}

			$backup = get_option( self::BACKUP_OPTION, self::MISSING_MARKER );
			if ( is_array( $backup ) ) {
				if ( isset( $backup['site'] ) && is_array( $backup['site'] ) ) {
					self::restore_option_map( $backup['site'], false );
				}
				if ( isset( $backup['network'] ) && is_array( $backup['network'] ) && function_exists( 'update_site_option' ) ) {
					self::restore_option_map( $backup['network'], true );
				}
				if ( isset( $backup['blog_2'] ) && is_array( $backup['blog_2'] ) && self::has_blog( 2 ) ) {
					switch_to_blog( 2 );
					try {
						self::restore_option_map( $backup['blog_2'], false );
					} finally {
						restore_current_blog();
					}
				}
			}

			$demo_keys = array( self::BACKUP_OPTION, self::STATE_OPTION, self::STATS_OPTION );
			array_map( 'delete_option', $demo_keys );
			if ( self::has_blog( 2 ) ) {
				switch_to_blog( 2 );
				try {
					array_map( 'delete_option', $demo_keys );
				} finally {
					restore_current_blog();
				}
			}

			MultisiteStore::reset_for_tests();
			return self::status();
		}

		/**
		 * Return read-only status of the demo fixture pack.
		 *
		 * @return array{active: bool, state: string, has_backup: bool, environment: string, is_multisite: bool, seeded_at: string}
		 */
		public static function status(): array {
			$meta       = get_option( self::STATE_OPTION, self::MISSING_MARKER );
			$backup     = get_option( self::BACKUP_OPTION, self::MISSING_MARKER );
			$has_meta   = is_array( $meta ) && ! empty( $meta['state'] );
			$has_backup = is_array( $backup );
			$env        = function_exists( 'wp_get_environment_type' ) ? (string) wp_get_environment_type() : 'local';

			return array(
				'active'       => $has_meta,
				'state'        => $has_meta ? (string) $meta['state'] : 'none',
				'has_backup'   => $has_backup,
				'environment'  => $env,
				'is_multisite' => function_exists( 'is_multisite' ) && is_multisite(),
				'seeded_at'    => $has_meta && isset( $meta['seeded_at'] ) ? (string) $meta['seeded_at'] : '',
			);
		}

		/**
		 * Overlay deterministic synthetic cache stats when a demo fixture state is active.
		 *
		 * @param array<string, mixed> $stats Real single-site cache stats.
		 * @return array<string, mixed>
		 */
		public static function overlay_cache_stats( array $stats ): array {
			$demo = function_exists( 'get_option' ) ? get_option( self::STATS_OPTION, false ) : false;
			return DemoCatalog::apply_cache_overlay( $stats, $demo );
		}

		/**
		 * Overlay deterministic synthetic network cache stats when multisite demo state is active.
		 *
		 * @param array<string, mixed> $all_stats Real multisite cache stats.
		 * @return array<string, mixed>
		 */
		public static function overlay_all_cache_stats( array $all_stats ): array {
			$demo = function_exists( 'get_option' ) ? get_option( self::STATS_OPTION, false ) : false;
			return DemoCatalog::apply_all_cache_overlay( $all_stats, $demo );
		}

		/**
		 * Return optional controlled diagnostic notice for error demo state.
		 *
		 * @return array{level: string, text: string}|null
		 */
		public static function active_notice(): ?array {
			$demo = function_exists( 'get_option' ) ? get_option( self::STATS_OPTION, false ) : false;
			if ( ! is_array( $demo ) || empty( $demo['notice_text'] ) ) {
				return null;
			}
			return array(
				'level' => ! empty( $demo['notice_level'] ) ? (string) $demo['notice_level'] : 'warn',
				'text'  => (string) $demo['notice_text'],
			);
		}

		/**
		 * Capture initial pre-demo snapshot once without ever overwriting an existing backup.
		 *
		 * @param bool $include_network Whether to also capture network and blog 2 options.
		 * @return void
		 */
		private static function ensure_backup_snapshot( bool $include_network ): void {
			if ( is_array( get_option( self::BACKUP_OPTION, self::MISSING_MARKER ) ) ) {
				return;
			}

			$snapshot = array(
				'captured_at' => gmdate( 'c' ),
				'site'        => self::capture_option_map( DemoCatalog::tracked_site_options(), false ),
			);
			$is_ms    = function_exists( 'is_multisite' ) && is_multisite();
			if ( ( $is_ms || $include_network ) && function_exists( 'get_site_option' ) ) {
				$snapshot['network'] = self::capture_option_map( DemoCatalog::tracked_network_options(), true );
			}
			if ( self::has_blog( 2 ) ) {
				switch_to_blog( 2 );
				try {
					$snapshot['blog_2'] = self::capture_option_map( DemoCatalog::tracked_site_options(), false );
				} finally {
					restore_current_blog();
				}
			}
			update_option( self::BACKUP_OPTION, $snapshot, false );
		}

		/**
		 * Capture existence and exact values for a list of options.
		 *
		 * @param string[] $keys       Option keys.
		 * @param bool     $is_network Whether to read site_option.
		 * @return array<string, array{exists: bool, value: mixed}>
		 */
		private static function capture_option_map( array $keys, bool $is_network ): array {
			$map = array();
			foreach ( $keys as $key ) {
				$val         = $is_network ? get_site_option( $key, self::MISSING_MARKER ) : get_option( $key, self::MISSING_MARKER );
				$map[ $key ] = array(
					'exists' => self::MISSING_MARKER !== $val,
					'value'  => self::MISSING_MARKER !== $val ? $val : null,
				);
			}
			return $map;
		}

		/**
		 * Restore option map exactly, deleting keys that did not exist before seeding.
		 *
		 * @param array<string, array{exists: bool, value: mixed}> $map        Snapshot map.
		 * @param bool                                             $is_network Whether to restore site_option.
		 * @return void
		 */
		private static function restore_option_map( array $map, bool $is_network ): void {
			foreach ( $map as $key => $entry ) {
				if ( ! empty( $entry['exists'] ) ) {
					$is_network ? update_site_option( $key, $entry['value'] ) : update_option( $key, $entry['value'] );
				} elseif ( $is_network && function_exists( 'delete_site_option' ) ) {
					delete_site_option( $key );
				} else {
					delete_option( $key );
				}
			}
		}

		/**
		 * Apply network defaults, locked cdn_source keys, and blog 2 override for multisite state.
		 *
		 * @param array<string, mixed> $fixture Fixture definition.
		 * @return void
		 */
		private static function apply_multisite_fixture( array $fixture ): void {
			if ( function_exists( 'update_site_option' ) ) {
				update_site_option( 'wpavatar_network_enabled', 1 );
				update_site_option( 'wpavatar_network_enforce', 0 );
				update_site_option( 'wenpai_core_hide_subsite_menu_wpavatar', false );

				$net_vals = isset( $fixture['network'] ) && is_array( $fixture['network'] ) ? $fixture['network'] : array();
				foreach ( $net_vals as $k => $v ) {
					update_site_option( $k, $v );
				}
				$locked = isset( $fixture['locked'] ) && is_array( $fixture['locked'] ) ? $fixture['locked'] : array();
				update_site_option( 'wpavatar_network_controlled_options', $locked );
				$net_vals['_network_locked'] = $locked;
				update_site_option( MultisiteStore::STORE_OPTION, $net_vals );
			}

			$override = isset( $fixture['blog_2_override'] ) && is_array( $fixture['blog_2_override'] ) ? $fixture['blog_2_override'] : array();
			if ( self::has_blog( 2 ) ) {
				switch_to_blog( 2 );
				try {
					foreach ( $override as $k => $v ) {
						update_option( $k, $v );
					}
					update_option( MultisiteStore::STORE_OPTION, $override, false );
				} finally {
					restore_current_blog();
				}
				return;
			}
			update_option( MultisiteStore::STORE_OPTION, $override, false );
		}

		/**
		 * Check whether a target multisite blog ID exists and can be switched to.
		 *
		 * @param int $blog_id Target blog ID.
		 * @return bool
		 */
		private static function has_blog( int $blog_id ): bool {
			return function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_site' )
				&& function_exists( 'switch_to_blog' ) && function_exists( 'restore_current_blog' ) && (bool) get_site( $blog_id );
		}
	}
}
