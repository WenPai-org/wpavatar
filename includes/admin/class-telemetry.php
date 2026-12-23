<?php
/**
 * D-54 Help Page opt-in zero-PII UsageBeacon controller for WPAvatar.
 *
 * Strictly opt-in (default OFF), zero PII, suppressed in white-label mode,
 * and targets https://updates.wenpai.net/api/v1/telemetry via WP-Cron only.
 *
 * @package WPAvatar
 * @since   1.9.8
 */

namespace WPAvatar;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\\Telemetry', false ) ) {

	/**
	 * Handles opt-in telemetry state persistence and help_page() toggle config.
	 */
	final class Telemetry {

		const OPT_IN_OPTION = 'wpavatar_telemetry_opt_in';
		const POST_ACTION   = 'wpavatar_save_telemetry';
		const NONCE_ACTION  = 'wpavatar_telemetry_opt_in';
		const ENDPOINT_URL  = 'https://updates.wenpai.net/api/v1/telemetry';

		/**
		 * Whether admin_post handler has been registered.
		 *
		 * @var bool
		 */
		private static $initialized = false;

		/**
		 * Register admin_post handler idempotently.
		 *
		 * @return void
		 */
		public static function init(): void {
			if ( self::$initialized || ! function_exists( 'add_action' ) ) {
				return;
			}
			add_action( 'admin_post_' . self::POST_ACTION, array( __CLASS__, 'handle_post_save' ) );
			self::$initialized = true;
		}

		/**
		 * Reset initialization flag for isolated unit tests.
		 *
		 * @return void
		 */
		public static function reset_for_tests(): void {
			self::$initialized = false;
		}

		/**
		 * Whether user has explicitly opted into anonymous usage telemetry (default OFF).
		 *
		 * @return bool
		 */
		public static function is_opted_in(): bool {
			$val = function_exists( 'get_option' ) ? get_option( self::OPT_IN_OPTION, false ) : false;
			if ( is_bool( $val ) ) {
				return $val;
			}
			if ( is_int( $val ) ) {
				return 1 === $val;
			}
			if ( is_string( $val ) ) {
				return in_array( strtolower( trim( $val ) ), array( '1', 'true', 'yes', 'on' ), true );
			}
			return false;
		}

		/**
		 * Update opt-in preference (non-autoload) and reconcile UsageBeacon weekly cron.
		 *
		 * @param bool $enabled Desired opt-in state.
		 * @return bool
		 */
		public static function set_opt_in( bool $enabled ): bool {
			if ( function_exists( 'update_option' ) ) {
				update_option( self::OPT_IN_OPTION, $enabled ? 1 : 0, false );
			}
			if ( class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
				$beacon = \WenPai\PluginCore\Ecosystem\SuiteRegistrar::beacon( 'wpavatar' );
				if ( null !== $beacon ) {
					$beacon->register_cron();
				}
			}
			return true;
		}

		/**
		 * Register WPAvatar with WenPai\PluginCore\Ecosystem\SuiteRegistrar (M1 + UsageBeacon).
		 *
		 * @return bool True when SuiteRegistrar was available and registered.
		 */
		public static function register_suite(): bool {
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
				return false;
			}
			\WenPai\PluginCore\Ecosystem\SuiteRegistrar::register(
				array(
					'slug'              => 'wpavatar',
					'name'              => ( function_exists( 'did_action' ) && did_action( 'init' ) ) ? __( '文派头像', 'wpavatar' ) : '文派头像',
					'plugin_name'       => 'WPAvatar',
					'version'           => defined( 'WPAVATAR_VERSION' ) ? (string) WPAVATAR_VERSION : '',
					'homepage_url'      => 'https://wpcy.com/avatar',
					'docs_url'          => 'https://wpcy.com/document',
					'support_url'       => 'https://meta.cyberforums.com/c/wenpai/2',
					'multisite_profile' => 'M1',
					'store'             => class_exists( __NAMESPACE__ . '\\MultisiteStore', false ) ? MultisiteStore::store() : null,
					'diagnostics'       => array( __CLASS__, 'diagnostics_payload' ),
					'status'            => array( __CLASS__, 'suite_status_payload' ),
					'telemetry'         => self::beacon_spec(),
				)
			);
			return true;
		}

		/**
		 * Build secret-free diagnostic payload consumed by SuiteRegistrar and fallback filters.
		 *
		 * @return array<string, mixed>
		 */
		public static function diagnostics_payload(): array {
			$snap = SuiteIntegration::runtime_snapshot();
			$src  = ! $snap['cravatar_enabled'] ? __( '头像替换未启用', 'wpavatar' ) : $snap['active_host'];
			if ( ! $snap['cache_enabled'] ) {
				$cache = __( '本地缓存已关闭', 'wpavatar' );
			} elseif ( ! $snap['cache_writable'] ) {
				$cache = __( '本地缓存目录不可写（已回退直连）', 'wpavatar' );
			} else {
				/* translators: 1: cached file count, 2: formatted cache size */
				$cache = sprintf( __( '本地缓存 %1$d 张（%2$s）', 'wpavatar' ), $snap['cache_files'], $snap['cache_size'] );
			}
			$fallback = $snap['fallback_enabled']
				/* translators: %s: fallback avatar label */
				? sprintf( __( '兜底：%s', 'wpavatar' ), $snap['fallback_label'] )
				: __( '兜底已关闭', 'wpavatar' );
			$health   = ! $snap['cravatar_enabled'] ? 'inactive' : ( $snap['cache_enabled'] && ! $snap['cache_writable'] ? 'warn' : 'ok' );

			return array(
				'version' => defined( 'WPAVATAR_VERSION' ) ? (string) WPAVATAR_VERSION : '',
				'health'  => $health,
				'summary' => $src . ' · ' . $cache . ' · ' . $fallback,
				'details' => array_diff_key( $snap, array( 'cache_expire' => true, 'fallback_label' => true ) ),
			);
		}

		/**
		 * Build SuiteRegistrar service status payload from WPCY service status entry.
		 *
		 * @return array<string, string>
		 */
		public static function suite_status_payload(): array {
			$st    = SuiteIntegration::filter_service_status( array() );
			$entry = isset( $st['cravatar'] ) ? $st['cravatar'] : array();
			$raw   = isset( $entry['state'] ) ? (string) $entry['state'] : 'inactive';
			return array(
				'status'       => 'off' === $raw ? 'inactive' : $raw,
				'summary'      => isset( $entry['summary'] ) ? (string) $entry['summary'] : '',
				'action_label' => isset( $entry['action_label'] ) ? (string) $entry['action_label'] : '',
				'action_url'   => isset( $entry['action_url'] ) ? (string) $entry['action_url'] : '',
			);
		}

		/**
		 * Build SuiteRegistrar telemetry spec array for UsageBeacon.
		 *
		 * @return array<string, mixed>
		 */
		public static function beacon_spec(): array {
			return array(
				'endpoint'          => self::ENDPOINT_URL,
				'opt_in_option'     => self::OPT_IN_OPTION,
				'features_callback' => array( __CLASS__, 'enabled_features' ),
			);
		}

		/**
		 * Return strictly zero-PII list of active feature slugs for UsageBeacon payload.
		 *
		 * @return string[]
		 */
		public static function enabled_features(): array {
			$get = static function ( string $key, $fallback ) {
				if ( function_exists( 'wpavatar_get_option' ) ) {
					return wpavatar_get_option( $key, $fallback );
				}
				return function_exists( 'get_option' ) ? get_option( $key, $fallback ) : $fallback;
			};

			$features = array();
			if ( (bool) $get( 'wpavatar_enable_cravatar', 1 ) ) {
				$features[] = 'cravatar_enabled';
			}
			if ( 'custom' === (string) $get( 'wpavatar_cdn_type', 'cravatar_route' ) ) {
				$features[] = 'custom_cdn';
			}
			if ( (bool) $get( 'wpavatar_enable_cache', 1 ) ) {
				$features[] = 'local_cache';
			}
			if ( (bool) $get( 'wpavatar_fallback_mode', 1 ) ) {
				$features[] = 'fallback_mode';
			}
			if ( function_exists( 'is_multisite' ) && is_multisite() ) {
				$features[] = 'multisite_m1';
			}
			return $features;
		}

		/**
		 * Build the D-54 help_page() telemetry_opt_in configuration array.
		 *
		 * @param array<string, mixed> $display    Resolved plugin display metadata.
		 * @param bool                 $is_network Whether rendering in Network Admin.
		 * @return array<string, mixed>
		 */
		public static function help_page_config( array $display, bool $is_network = false ): array {
			unset( $is_network );
			$action_url = function_exists( 'admin_url' ) ? admin_url( 'admin-post.php' ) : 'admin-post.php';
			$nonce      = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( self::NONCE_ACTION ) : '';

			return array(
				'enabled'        => self::is_opted_in(),
				'option_name'    => self::OPT_IN_OPTION,
				'action_url'     => $action_url,
				'ajax_action'    => self::POST_ACTION,
				'nonce'          => $nonce,
				'nonce_name'     => '_wpnonce',
				'endpoint_label' => 'updates.wenpai.net',
				'whitelabel'     => ! empty( $display['whitelabel'] ),
				'hide_links'     => ! empty( $display['hide_links'] ),
			);
		}

		/**
		 * Handle POST submission from the Help page telemetry opt-in card.
		 *
		 * @return void
		 */
		public static function handle_post_save(): void {
			if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( '您没有足够权限修改此设置。', 'wpavatar' ) );
				return;
			}

			check_admin_referer( self::NONCE_ACTION );

			$raw_val = isset( $_POST[ self::OPT_IN_OPTION ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ self::OPT_IN_OPTION ] ) ) : '0';
			$enabled = in_array( strtolower( trim( $raw_val ) ), array( '1', 'true', 'yes', 'on' ), true );
			self::set_opt_in( $enabled );

			$referer = function_exists( 'wp_get_referer' ) ? (string) wp_get_referer() : '';
			$is_net  = '' !== $referer && false !== strpos( $referer, SuiteIntegration::NETWORK_SETTINGS_SLUG );
			$target  = $is_net
				? SuiteIntegration::network_settings_url(
					array(
						'tab'     => 'help',
						'updated' => 'true',
					)
				)
				: SuiteIntegration::settings_url(
					array(
						'tab'              => 'help',
						'settings-updated' => 'true',
					)
				);

			wp_safe_redirect( $target );
			exit;
		}
	}
}
