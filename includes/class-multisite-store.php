<?php
/**
 * Multisite M1 option store, lock enforcement, menu visibility, and site cleanup.
 *
 * Bridges WenPai\PluginCore\Storage\MultisiteOptionStore (v0.2.0) with WPAvatar
 * legacy wpavatar_* options for full single-site and multisite backward compatibility.
 *
 * @package WPAvatar
 * @since   1.9.8
 */

namespace WPAvatar;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ) {

	/**
	 * Manages M1 multisite defaults, field locks, subsite menu visibility, and cleanup.
	 */
	final class MultisiteStore {

		const STORE_OPTION = 'wpavatar_ms_store';

		/**
		 * Key network-controlled fields surfaced with inline lock toggles on Network Admin Delivery tab.
		 *
		 * @var string[]
		 */
		const DELIVERY_LOCK_KEYS = array(
			'wpavatar_enable_cravatar',
			'wpavatar_cravatar_route',
			'wpavatar_cdn_type',
			'wpavatar_custom_cdn',
			'wpavatar_timeout',
			'wpavatar_enable_cache',
			'wpavatar_cache_expire',
			'wpavatar_cache_path',
			'wpavatar_fallback_mode',
			'wpavatar_fallback_avatar',
			'wpavatar_seo_alt',
		);

		const EMBEDS_LOCK_KEYS = array(
			'wpavatar_shortcode_size',
			'wpavatar_shortcode_shape',
			'wpavatar_shortcode_class',
			'wpavatar_commenters_count',
			'wpavatar_commenters_size',
			'wpavatar_users_count',
			'wpavatar_users_size',
		);

		/**
		 * Cached MultisiteOptionStore instance.
		 *
		 * @var \WenPai\PluginCore\Storage\MultisiteOptionStore|null
		 */
		private static $store = null;

		/**
		 * Whether wp_delete_site cleanup hook has been wired.
		 *
		 * @var bool
		 */
		private static $cleanup_registered = false;

		/**
		 * Canonical default values for all 18 active WPAvatar options.
		 *
		 * @return array<string, mixed>
		 */
		public static function defaults(): array {
			$cache_dir = defined( 'WPAVATAR_CACHE_DIR' ) ? (string) WPAVATAR_CACHE_DIR : '';
			return array(
				'wpavatar_enable_cravatar'  => 1,
				'wpavatar_cdn_type'         => 'cravatar_route',
				'wpavatar_cravatar_route'   => 'cravatar.com',
				'wpavatar_custom_cdn'       => '',
				'wpavatar_timeout'          => 5,
				'wpavatar_enable_cache'     => 1,
				'wpavatar_cache_path'       => $cache_dir,
				'wpavatar_cache_expire'     => 7,
				'wpavatar_seo_alt'          => '%s的头像',
				'wpavatar_fallback_mode'    => 1,
				'wpavatar_fallback_avatar'  => 'default',
				'wpavatar_shortcode_size'   => 96,
				'wpavatar_shortcode_class'  => 'wpavatar',
				'wpavatar_shortcode_shape'  => 'square',
				'wpavatar_commenters_count' => 15,
				'wpavatar_commenters_size'  => 45,
				'wpavatar_users_count'      => 15,
				'wpavatar_users_size'       => 40,
			);
		}

		/**
		 * Optional wp-config.php constant overrides for critical route keys.
		 *
		 * @return array<string, string>
		 */
		public static function constant_map(): array {
			return array(
				'wpavatar_cravatar_route' => 'WPAVATAR_CRAVATAR_ROUTE',
				'wpavatar_custom_cdn'     => 'WPAVATAR_CUSTOM_CDN',
			);
		}

		/**
		 * Return the shared MultisiteOptionStore instance (M1: network_default_site_override).
		 *
		 * @param bool $fresh Force a fresh store instance (for unit tests).
		 * @return \WenPai\PluginCore\Storage\MultisiteOptionStore|null
		 */
		public static function store( bool $fresh = false ): ?\WenPai\PluginCore\Storage\MultisiteOptionStore {
			if ( ! class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) ) {
				$core_loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
				if ( is_readable( $core_loader ) ) {
					require_once $core_loader;
				}
				if ( ! class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
					wenpai_plugin_core_boot();
				}
			}
			if ( ! class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) ) {
				return null;
			}
			if ( $fresh || null === self::$store ) {
				self::$store = new \WenPai\PluginCore\Storage\MultisiteOptionStore(
					'wpavatar',
					self::STORE_OPTION,
					\WenPai\PluginCore\Storage\MultisiteOptionStore::MODE_NETWORK_DEFAULT_SITE_OVERRIDE,
					array(
						'defaults'      => self::defaults(),
						'constant_map'  => self::constant_map(),
						'autoload'      => false,
						'lock_meta_key' => '_network_locked',
					)
				);
			}
			return self::$store;
		}

		/**
		 * Reset cached state for isolated unit tests.
		 *
		 * @return void
		 */
		public static function reset_for_tests(): void {
			self::$store              = null;
			self::$cleanup_registered = false;
		}

		/**
		 * Wire wp_delete_site cleanup hook cleanly via MultisiteOptionStore.
		 *
		 * @return void
		 */
		public static function register_cleanup_hook(): void {
			if ( self::$cleanup_registered ) {
				return;
			}
			$store = self::store();
			if ( null !== $store ) {
				$store->register_site_delete_cleanup( array( __CLASS__, 'cleanup_deleted_site_extras' ) );
				self::$cleanup_registered = true;
			}
		}

		/**
		 * Clean legacy per-site options and legacy cache subdirectory when a subsite is deleted.
		 *
		 * @param int $blog_id Deleted subsite blog ID.
		 * @return void
		 */
		public static function cleanup_deleted_site_extras( int $blog_id ): void {
			if ( $blog_id <= 0 ) {
				return;
			}

			$legacy_keys = array_merge(
				array_keys( self::defaults() ),
				array(
					'wpavatar_third_party_mirror',
					'wpavatar_telemetry_opt_in',
					'_wpavatar_demo_backup',
					'_wpavatar_demo_state',
					'_wpavatar_demo_stats',
				)
			);

			if ( class_exists( '\WenPai\PluginCore\Storage\OptionMergeHelper' ) ) {
				\WenPai\PluginCore\Storage\OptionMergeHelper::delete_site_options_for_blog( $blog_id, $legacy_keys );
			}

			if ( function_exists( 'wpavatar_get_cache_base_dir' ) && function_exists( 'wpavatar_is_path_within_content' ) ) {
				$base_dir = untrailingslashit( wpavatar_get_cache_base_dir() );
				$site_dir = $base_dir . '/site-' . $blog_id;
				if ( wpavatar_is_path_within_content( $site_dir ) && is_dir( $site_dir ) && ! is_link( $site_dir ) ) {
					$files = glob( trailingslashit( $site_dir ) . '*' );
					if ( is_array( $files ) ) {
						foreach ( $files as $file ) {
							if ( is_file( $file ) || is_link( $file ) ) {
								if ( function_exists( 'wp_delete_file' ) ) {
									wp_delete_file( $file );
								} else {
									@unlink( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink,WordPress.PHP.NoSilencedErrors.Discouraged -- Scoped deleted-site cleanup.
								}
							}
						}
					}
					@rmdir( $site_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir,WordPress.PHP.NoSilencedErrors.Discouraged -- Remove empty deleted-site cache dir.
				}
			}
		}

		/**
		 * Whether network policy hides the subsite admin menu from subsite admins.
		 *
		 * @return bool
		 */
		public static function is_subsite_menu_hidden(): bool {
			$store = self::store();
			if ( null !== $store ) {
				return $store->is_subsite_menu_hidden();
			}
			if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) || ! function_exists( 'get_site_option' ) ) {
				return false;
			}
			return (bool) get_site_option( 'wenpai_core_hide_subsite_menu_wpavatar', false );
		}

		/**
		 * Whether the subsite menu should be hidden for the current user (Super Admins stay visible).
		 *
		 * @return bool
		 */
		public static function should_hide_subsite_menu(): bool {
			if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
				return false;
			}
			$store = self::store();
			return null !== $store && $store->should_hide_subsite_menu();
		}

		/**
		 * Persist subsite menu visibility policy via MultisiteOptionStore.
		 *
		 * @param bool $hidden True to hide plugin menu from subsite admins.
		 * @return bool|\WP_Error
		 */
		public static function set_subsite_menu_hidden( bool $hidden ) {
			$store = self::store();
			if ( null !== $store ) {
				return $store->set_subsite_menu_hidden( $hidden );
			}
			if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_network_options' ) ) {
				return false;
			}
			return function_exists( 'update_site_option' ) && (bool) update_site_option( 'wenpai_core_hide_subsite_menu_wpavatar', $hidden );
		}

		/**
		 * Return the normalized list of currently locked option keys.
		 *
		 * @return string[]
		 */
		public static function get_locked_keys(): array {
			if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
				return array();
			}
			if ( function_exists( 'get_site_option' ) && ! get_site_option( 'wpavatar_network_enabled', 1 ) ) {
				return array();
			}
			$all_keys = array_keys( self::defaults() );
			if ( function_exists( 'get_site_option' ) && get_site_option( 'wpavatar_network_enforce', 0 ) ) {
				return $all_keys;
			}

			$store   = self::store();
			$net_raw = null !== $store ? $store->read_raw( true ) : array();
			if ( array_key_exists( '_network_locked', $net_raw ) && is_array( $net_raw['_network_locked'] ) ) {
				if ( in_array( '*', $net_raw['_network_locked'], true ) ) {
					return $all_keys;
				}
				return array_values( array_intersect( $all_keys, $net_raw['_network_locked'] ) );
			}

			$legacy = function_exists( 'get_site_option' ) ? get_site_option( 'wpavatar_network_controlled_options', array() ) : array();
			if ( ! is_array( $legacy ) ) {
				$legacy = array_filter( array_map( 'trim', explode( ',', (string) $legacy ) ) );
			}
			return array_values( array_intersect( $all_keys, $legacy ) );
		}

		/**
		 * Persist locked keys to both MultisiteOptionStore and legacy site option.
		 *
		 * @param array<int, string> $keys Field keys to lock.
		 * @return bool|\WP_Error
		 */
		public static function set_locked_keys( array $keys ) {
			$all_keys = array_keys( self::defaults() );
			$clean    = array_values( array_unique( array_intersect( $all_keys, array_map( 'strval', $keys ) ) ) );

			$store = self::store();
			if ( null !== $store ) {
				$res = $store->set_network_locked_keys( $clean );
				if ( function_exists( 'is_wp_error' ) && is_wp_error( $res ) ) {
					return $res;
				}
			} elseif ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_network_options' ) ) {
				return false;
			}

			if ( function_exists( 'update_site_option' ) ) {
				update_site_option( 'wpavatar_network_controlled_options', $clean );
			}
			return true;
		}

		/**
		 * Check whether a specific field key is locked by constant or network policy.
		 *
		 * @param string $key Option key.
		 * @return bool
		 */
		public static function is_key_locked( string $key ): bool {
			$consts = self::constant_map();
			if ( isset( $consts[ $key ] ) && defined( $consts[ $key ] ) ) {
				return true;
			}
			if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
				return false;
			}
			if ( function_exists( 'get_site_option' ) && ! get_site_option( 'wpavatar_network_enabled', 1 ) ) {
				return false;
			}
			return in_array( $key, self::get_locked_keys(), true );
		}

		/**
		 * Persist network values through MultisiteOptionStore and mirror to legacy site options.
		 *
		 * @param array<string, mixed> $values Key => sanitized value map.
		 * @return bool|\WP_Error
		 */
		public static function save_network_values( array $values ) {
			$allowed = self::defaults();
			$clean   = array_intersect_key( $values, $allowed );
			if ( array() === $clean ) {
				return true;
			}

			$store = self::store();
			if ( null !== $store ) {
				$res = $store->save( $clean, true );
				if ( function_exists( 'is_wp_error' ) && is_wp_error( $res ) ) {
					return $res;
				}
			} elseif ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_network_options' ) ) {
				return false;
			}

			if ( function_exists( 'update_site_option' ) ) {
				foreach ( $clean as $k => $v ) {
					update_site_option( $k, $v );
				}
			}
			return true;
		}

		/**
		 * Enforce server-side network lock on subsite pre_update_option_{key} saves and sync unlocked overrides.
		 *
		 * @param mixed  $value     Submitted new value.
		 * @param mixed  $old_value Previous stored value.
		 * @param string $option    Option key name.
		 * @return mixed
		 */
		public static function enforce_subsite_save( $value, $old_value, string $option ) {
			if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
				return $value;
			}
			if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
				return $value;
			}
			if ( self::is_key_locked( $option ) ) {
				return $old_value;
			}

			$store = self::store();
			if ( null !== $store && array_key_exists( $option, self::defaults() ) ) {
				$store->save( array( $option => $value ), false );
			}
			return $value;
		}

		/**
		 * Read effective option value respecting constant > network lock > subsite override > network default > default.
		 *
		 * @param string $option_name Option key.
		 * @param mixed  $default     Fallback default.
		 * @return mixed
		 */
		public static function read_effective_option( string $option_name, $default = false ) {
			$consts = self::constant_map();
			if ( isset( $consts[ $option_name ] ) && defined( $consts[ $option_name ] ) ) {
				return constant( $consts[ $option_name ] );
			}

			$is_ms      = function_exists( 'is_multisite' ) && is_multisite();
			$net_active = $is_ms && function_exists( 'get_site_option' ) && (bool) get_site_option( 'wpavatar_network_enabled', 1 );

			if ( $net_active && self::is_key_locked( $option_name ) ) {
				$store   = self::store();
				$net_raw = null !== $store ? $store->read_raw( true ) : array();
				if ( array_key_exists( $option_name, $net_raw ) ) {
					return $net_raw[ $option_name ];
				}
				return get_site_option( $option_name, $default );
			}

			$sentinel = '__wpavatar_opt_missing__';
			$site_val = function_exists( 'get_option' ) ? get_option( $option_name, $sentinel ) : $sentinel;
			if ( $sentinel !== $site_val ) {
				return $site_val;
			}

			if ( $net_active ) {
				$store   = self::store();
				$net_raw = null !== $store ? $store->read_raw( true ) : array();
				if ( array_key_exists( $option_name, $net_raw ) ) {
					return $net_raw[ $option_name ];
				}
				$net_val = get_site_option( $option_name, $sentinel );
				if ( $sentinel !== $net_val ) {
					return $net_val;
				}
			}

			return $default;
		}
	}
}
