<?php
/**
 * Multisite M1 UI helpers (scope banner, field provenance badge, inline network lock toggle).
 *
 * Delegates rendering to wenpai-admin-ui v0.16.2 multisite primitives.
 *
 * @package WPAvatar
 * @since   1.9.8
 */

namespace WPAvatar;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\\MultisiteUI', false ) ) {

	/**
	 * Renders MULTISITE-STD-2026-20 scope banners, provenance pills, and inline lock controls.
	 */
	final class MultisiteUI {

		/**
		 * Active option lock catalog (18 active options).
		 *
		 * @return array<string, array{label: string, meta: string}>
		 */
		public static function lock_catalog(): array {
			return array(
				'wpavatar_enable_cravatar'  => array( 'label' => __( '替换默认头像源', 'wpavatar' ), 'meta' => __( '头像源', 'wpavatar' ) ),
				'wpavatar_cdn_type'         => array( 'label' => __( '自定义加速开关', 'wpavatar' ), 'meta' => __( '头像源', 'wpavatar' ) ),
				'wpavatar_cravatar_route'   => array( 'label' => __( '官方节点', 'wpavatar' ), 'meta' => __( '头像源', 'wpavatar' ) ),
				'wpavatar_custom_cdn'       => array( 'label' => __( '自定义源站域名', 'wpavatar' ), 'meta' => __( '头像源', 'wpavatar' ) ),
				'wpavatar_timeout'          => array( 'label' => __( '回源超时阈值', 'wpavatar' ), 'meta' => __( '头像源', 'wpavatar' ) ),
				'wpavatar_enable_cache'     => array( 'label' => __( '本地磁盘缓存', 'wpavatar' ), 'meta' => __( '本地缓存', 'wpavatar' ) ),
				'wpavatar_cache_expire'     => array( 'label' => __( '缓存更新周期', 'wpavatar' ), 'meta' => __( '本地缓存', 'wpavatar' ) ),
				'wpavatar_cache_path'       => array( 'label' => __( '缓存存储目录', 'wpavatar' ), 'meta' => __( '本地缓存', 'wpavatar' ) ),
				'wpavatar_fallback_mode'    => array( 'label' => __( '超时自动兜底', 'wpavatar' ), 'meta' => __( '兜底与属性', 'wpavatar' ) ),
				'wpavatar_fallback_avatar'  => array( 'label' => __( '内置兜底头像', 'wpavatar' ), 'meta' => __( '兜底与属性', 'wpavatar' ) ),
				'wpavatar_seo_alt'          => array( 'label' => __( '图片替代文本', 'wpavatar' ), 'meta' => __( '兜底与属性', 'wpavatar' ) ),
				'wpavatar_shortcode_size'   => array( 'label' => __( '默认头像尺寸', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
				'wpavatar_shortcode_shape'  => array( 'label' => __( '默认头像形状', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
				'wpavatar_shortcode_class'  => array( 'label' => __( '附加样式类名', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
				'wpavatar_commenters_count' => array( 'label' => __( '最近评论者人数', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
				'wpavatar_commenters_size'  => array( 'label' => __( '评论者头像尺寸', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
				'wpavatar_users_count'      => array( 'label' => __( '注册成员人数', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
				'wpavatar_users_size'       => array( 'label' => __( '注册成员头像尺寸', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
			);
		}

		/**
		 * Resolve field provenance source for subsite display.
		 *
		 * @param string $key Option key.
		 * @return string 'constant'|'network_locked'|'site_override'|'network_default'
		 */
		public static function field_provenance( string $key ): string {
			$consts = MultisiteStore::constant_map();
			if ( isset( $consts[ $key ] ) && defined( $consts[ $key ] ) ) {
				return 'constant';
			}
			if ( MultisiteStore::is_key_locked( $key ) ) {
				return 'network_locked';
			}

			$store    = MultisiteStore::store();
			$site_raw = null !== $store ? $store->read_raw( false ) : array();
			if ( array_key_exists( $key, $site_raw ) ) {
				return 'site_override';
			}

			$sentinel = '__wpavatar_opt_missing__';
			$site_val = function_exists( 'get_option' ) ? get_option( $key, $sentinel ) : $sentinel;
			$net_val  = function_exists( 'get_site_option' ) ? get_site_option( $key, $sentinel ) : $sentinel;

			if ( $sentinel !== $site_val && ( $sentinel === $net_val || (string) $site_val !== (string) $net_val ) ) {
				return 'site_override';
			}
			return 'network_default';
		}

		/**
		 * Summarize locked, inherited, and overridden counts for a set of keys.
		 *
		 * @param array<int, string> $keys Option keys to inspect.
		 * @return array{locked: int, inherited: int, overridden: int}
		 */
		public static function provenance_summary( array $keys ): array {
			$counts = array(
				'locked'     => 0,
				'inherited'  => 0,
				'overridden' => 0,
			);
			foreach ( $keys as $key ) {
				$src = self::field_provenance( (string) $key );
				if ( 'constant' === $src || 'network_locked' === $src ) {
					++$counts['locked'];
				} elseif ( 'site_override' === $src ) {
					++$counts['overridden'];
				} else {
					++$counts['inherited'];
				}
			}
			return $counts;
		}

		/**
		 * Echo the multisite scope banner when running in a multisite network.
		 *
		 * @param bool               $is_network Whether currently rendering Network Admin.
		 * @param array<int, string> $keys       Optional keys on the current tab for summary counts.
		 * @param string             $tab        Current tab slug for Network Admin jump link.
		 * @return void
		 */
		public static function render_scope_banner( bool $is_network, array $keys = array(), string $tab = 'delivery' ): void {
			if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
				return;
			}
			if ( ! class_exists( 'Wenpai_Admin_UI', false ) || ! method_exists( 'Wenpai_Admin_UI', 'multisite_scope_banner' ) ) {
				return;
			}

			if ( $is_network ) {
				\Wenpai_Admin_UI::multisite_scope_banner(
					array(
						'scope' => 'network',
					)
				);
				return;
			}

			$summary = array() !== $keys ? self::provenance_summary( $keys ) : self::provenance_summary( array_keys( MultisiteStore::defaults() ) );
			\Wenpai_Admin_UI::multisite_scope_banner(
				array(
					'scope'           => 'site',
					'locked_count'    => $summary['locked'],
					'inherited_count' => $summary['inherited'],
					'network_url'     => SuiteIntegration::network_settings_url( array( 'tab' => $tab ) ),
				)
			);
		}

		/**
		 * Render a standardized provenance badge pill for a subsite field row.
		 *
		 * @param string $key Option key.
		 * @return string
		 */
		public static function provenance_badge_html( string $key ): string {
			if ( '' === $key || ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
				return '';
			}
			if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
				return '';
			}
			if ( ! class_exists( 'Wenpai_Admin_UI', false ) || ! method_exists( 'Wenpai_Admin_UI', 'field_provenance_badge_html' ) ) {
				return '';
			}

			$source = self::field_provenance( $key );
			$labels = array(
				'constant'        => __( '由 wp-config.php 锁定', 'wpavatar' ),
				'network_locked'  => __( '全网锁定', 'wpavatar' ),
				'network_default' => __( '继承全网', 'wpavatar' ),
				'site_override'   => __( '子站自定义', 'wpavatar' ),
			);
			return \Wenpai_Admin_UI::field_provenance_badge_html(
				$source,
				array(
					'label'     => isset( $labels[ $source ] ) ? $labels[ $source ] : '',
					'field_key' => $key,
				)
			);
		}

		/**
		 * Render an inline network lock checkbox for Network Admin setting rows.
		 *
		 * @param string $key      Option key.
		 * @param bool   $disabled Whether toggle is disabled.
		 * @return string
		 */
		public static function network_lock_toggle_html( string $key, bool $disabled = false ): string {
			if ( '' === $key || ! class_exists( 'Wenpai_Admin_UI', false ) || ! method_exists( 'Wenpai_Admin_UI', 'network_lock_toggle_html' ) ) {
				return '';
			}
			$locked = in_array( $key, MultisiteStore::get_locked_keys(), true );
			return \Wenpai_Admin_UI::network_lock_toggle_html(
				$key,
				$locked,
				'_wenpai_locked_keys[]',
				array( 'disabled' => $disabled )
			);
		}
	}
}
