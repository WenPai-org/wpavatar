<?php
/**
 * WordPress 6.9+ Core Abilities and EcoServiceGuard bridge for WPAvatar.
 *
 * Exposes a single read-only diagnostic ability (`wpavatar/status`) gated by
 * `manage_options` and returning sanitized configuration state only.
 *
 * @package WPAvatar
 * @since   1.9.6
 */

namespace WPAvatar;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\\Abilities', false ) ) {

	/**
	 * Read-only WP 6.9+ Ability and canonical EcoServiceGuard helper.
	 */
	final class Abilities {

		const CATEGORY       = 'wenpai';
		const ABILITY_STATUS = 'wpavatar/status';
		const ECO_OPTION_KEY = 'wpavatar_eco_services';

		/**
		 * Canonical WenPai EcosystemCatalog service IDs consumed by WPAvatar.
		 *
		 * @var array<int, string>
		 */
		const DECLARED_SERVICES = array(
			'cravatar_media',
		);

		/**
		 * Cached EcoServiceGuard singleton.
		 *
		 * @var \WenPai\PluginCore\Ecosystem\EcoServiceGuard|null
		 */
		private static $eco_guard = null;

		/**
		 * Register WP 6.9+ Abilities API hooks when WordPress loads.
		 *
		 * @return void
		 */
		public static function register_hooks(): void {
			if ( ! function_exists( 'add_action' ) ) {
				return;
			}
			add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
			add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ), 20 );
		}

		/**
		 * Return the shared EcoServiceGuard instance for WPAvatar canonical services.
		 *
		 * @param bool $fresh Force re-instantiation (for unit tests).
		 * @return \WenPai\PluginCore\Ecosystem\EcoServiceGuard|null
		 */
		public static function eco_service_guard( bool $fresh = false ): ?\WenPai\PluginCore\Ecosystem\EcoServiceGuard {
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) ) {
				$core_loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
				if ( is_readable( $core_loader ) ) {
					require_once $core_loader;
				}
				if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
					wenpai_plugin_core_boot();
				}
			}
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) ) {
				return null;
			}
			if ( $fresh || null === self::$eco_guard ) {
				self::$eco_guard = new \WenPai\PluginCore\Ecosystem\EcoServiceGuard(
					'wpavatar',
					self::DECLARED_SERVICES,
					array(
						'option_key' => self::ECO_OPTION_KEY,
						'env_prefix' => 'WPAVATAR',
					)
				);
			}
			return self::$eco_guard;
		}

		/**
		 * Check whether a declared canonical ecosystem service is currently enabled.
		 *
		 * @param string $service_id Canonical EcosystemCatalog service ID.
		 * @return bool
		 */
		public static function is_eco_service_enabled( string $service_id ): bool {
			$guard = self::eco_service_guard();
			if ( null === $guard ) {
				return in_array( $service_id, self::DECLARED_SERVICES, true );
			}
			return $guard->is_service_enabled( $service_id );
		}

		/**
		 * Register `wenpai` ability category on `wp_abilities_api_categories_init`.
		 *
		 * @return void
		 */
		public static function register_category(): void {
			if ( ! function_exists( 'wp_register_ability_category' ) ) {
				return;
			}
			if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( self::CATEGORY ) ) {
				return;
			}
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => function_exists( '__' ) ? __( '文派生态', 'wpavatar' ) : '文派生态',
					'description' => function_exists( '__' ) ? __( '文派开源插件只读运行状态与诊断能力。', 'wpavatar' ) : '文派开源插件只读运行状态与诊断能力。',
				)
			);
		}

		/**
		 * Register read-only `wpavatar/status` ability on `wp_abilities_api_init`.
		 *
		 * @return void
		 */
		public static function register_abilities(): void {
			if ( ! function_exists( 'wp_register_ability' ) ) {
				return;
			}
			if ( function_exists( 'wp_has_ability' ) && wp_has_ability( self::ABILITY_STATUS ) ) {
				return;
			}
			wp_register_ability(
				self::ABILITY_STATUS,
				array(
					'label'               => function_exists( '__' ) ? __( '文派头像状态诊断', 'wpavatar' ) : '文派头像状态诊断',
					'description'         => function_exists( '__' )
						? __( '返回文派头像版本、当前头像节点、本地缓存开关、多站点模式与生态服务状态。只读，不返回任何密钥或用户邮箱。', 'wpavatar' )
						: '返回文派头像版本、当前头像节点、本地缓存开关、多站点模式与生态服务状态。只读，不返回任何密钥或用户邮箱。',
					'category'            => self::CATEGORY,
					'input_schema'        => array(
						'type'                 => 'object',
						'properties'           => array(),
						'additionalProperties' => false,
					),
					'output_schema'       => array(
						'type'                 => 'object',
						'additionalProperties' => true,
					),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
					'execute_callback'    => array( __CLASS__, 'execute_status' ),
					'meta'                => array(
						'public'       => true,
						'show_in_rest' => true,
						'annotations'  => array(
							'readonly'    => true,
							'destructive' => false,
							'idempotent'  => true,
						),
						'mcp'          => array(
							'public' => true,
						),
					),
				)
			);
		}

		/**
		 * Require `manage_options` capability for diagnostic ability access.
		 *
		 * @return bool
		 */
		public static function check_permission(): bool {
			return function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
		}

		/**
		 * Execute `wpavatar/status` and return sanitized configuration state only.
		 *
		 * @param array<string, mixed> $input Optional input payload (unused).
		 * @return array<string, mixed>
		 */
		public static function execute_status( $input = array() ): array {
			unset( $input );

			$kit_info  = function_exists( 'wenpai_admin_ui_info' ) ? wenpai_admin_ui_info() : array();
			$core_info = function_exists( 'wenpai_plugin_core_info' ) ? wenpai_plugin_core_info() : array();

			$get_opt = static function ( string $key, $default ) {
				if ( function_exists( 'wpavatar_get_option' ) ) {
					return wpavatar_get_option( $key, $default );
				}
				return function_exists( 'get_option' ) ? get_option( $key, $default ) : $default;
			};

			$cdn_type = (string) $get_opt( 'wpavatar_cdn_type', 'cravatar_route' );
			if ( function_exists( 'wpavatar_sanitize_cdn_type' ) ) {
				$cdn_type = wpavatar_sanitize_cdn_type( $cdn_type );
			}

			$active_provider = function_exists( 'wpavatar_get_cdn_domain' )
				? (string) wpavatar_get_cdn_domain()
				: 'cravatar.com';

			$is_multisite     = function_exists( 'is_multisite' ) && is_multisite();
			$network_enabled  = $is_multisite && function_exists( 'get_site_option' )
				? (bool) get_site_option( 'wpavatar_network_enabled', 1 )
				: false;
			$network_enforced = $is_multisite && function_exists( 'get_site_option' )
				? (bool) get_site_option( 'wpavatar_network_enforce', 0 )
				: false;

			$eco_states = array();
			foreach ( self::DECLARED_SERVICES as $sid ) {
				$eco_states[ $sid ] = self::is_eco_service_enabled( $sid );
			}

			$offline_mode = class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' )
				&& \WenPai\PluginCore\Ecosystem\EcoServiceGuard::is_offline_mode( 'WPAVATAR' );

			return array(
				'plugin'              => 'wpavatar',
				'version'             => defined( 'WPAVATAR_VERSION' ) ? (string) WPAVATAR_VERSION : '',
				'active'              => true,
				'kit_version'         => isset( $kit_info['version'] ) ? (string) $kit_info['version'] : '',
				'core_version'        => isset( $core_info['version'] ) ? (string) $core_info['version'] : '',
				'cravatar_enabled'    => (bool) $get_opt( 'wpavatar_enable_cravatar', true ),
				'cdn_type'            => $cdn_type,
				'active_provider'     => $active_provider,
				'local_cache_enabled' => (bool) $get_opt( 'wpavatar_enable_cache', true ),
				'fallback_mode'       => (bool) $get_opt( 'wpavatar_fallback_mode', true ),
				'multisite_mode'      => array(
					'is_multisite'     => $is_multisite,
					'network_enabled'  => $network_enabled,
					'network_enforced' => $network_enforced,
				),
				'eco_services'        => $eco_states,
				'eco_offline_mode'    => $offline_mode,
			);
		}
	}
}
