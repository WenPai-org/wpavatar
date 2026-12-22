<?php
/**
 * Deterministic zero-PII fixture catalog for WPAvatar Demo Pack (DEMO-STD-2026-21).
 *
 * @package WPAvatar\Demo
 * @since   1.9.8
 */

namespace WPAvatar\Demo;

use WPAvatar\MultisiteStore;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\\DemoCatalog', false ) ) {

	/**
	 * Holds tracked option lists and deterministic state fixture payloads.
	 */
	final class DemoCatalog {

		/**
		 * Site options tracked in backup snapshot.
		 *
		 * @return string[]
		 */
		public static function tracked_site_options(): array {
			return array_merge(
				array_keys( MultisiteStore::defaults() ),
				array(
					MultisiteStore::STORE_OPTION,
					'wpavatar_telemetry_opt_in',
				)
			);
		}

		/**
		 * Network site options tracked in backup snapshot.
		 *
		 * @return string[]
		 */
		public static function tracked_network_options(): array {
			return array_merge(
				array_keys( MultisiteStore::defaults() ),
				array(
					'wpavatar_network_enabled',
					'wpavatar_network_enforce',
					'wpavatar_network_controlled_options',
					MultisiteStore::STORE_OPTION,
					'wenpai_core_hide_subsite_menu_wpavatar',
				)
			);
		}

		/**
		 * Return deterministic zero-PII fixture definition for a given state.
		 *
		 * @param string $state One of: empty, demo, error, multisite.
		 * @return array<string, mixed>
		 */
		public static function fixture_for_state( string $state ): array {
			$base = MultisiteStore::defaults();
			if ( 'empty' === $state ) {
				return array(
					'site'  => $base,
					'stats' => array(
						'active'       => true,
						'state'        => 'empty',
						'exists'       => true,
						'writable'     => true,
						'file_count'   => 0,
						'size_bytes'   => 0,
						'relative_dir' => 'wp-content/uploads/cravatar',
					),
				);
			}

			if ( 'error' === $state ) {
				return array(
					'site'  => array_merge(
						$base,
						array(
							'wpavatar_cravatar_route'  => 'cn.cravatar.com',
							'wpavatar_timeout'         => 3,
							'wpavatar_enable_cache'    => 1,
							'wpavatar_fallback_mode'   => 1,
							'wpavatar_fallback_avatar' => 'cravatar',
							'wpavatar_seo_alt'         => '%s的站点头像',
						)
					),
					'stats' => array(
						'active'       => true,
						'state'        => 'error',
						'exists'       => true,
						'writable'     => false,
						'file_count'   => 19,
						'size_bytes'   => 412672,
						'relative_dir' => 'wp-content/uploads/cravatar',
						'notice_level' => 'warn',
						'notice_text'  => __( '演示故障态：镜像节点回源降级且缓存目录不可写，已切换内置本地兜底头像（无外部请求模拟）。', 'wpavatar' ),
					),
				);
			}

			if ( 'multisite' === $state ) {
				$net = array_merge(
					$base,
					array(
						'wpavatar_cravatar_route'  => 'cravatar.com',
						'wpavatar_cache_expire'    => 14,
						'wpavatar_fallback_avatar' => 'wapuu',
						'wpavatar_seo_alt'         => '%s的全网头像',
					)
				);
				return array(
					'site'            => $net,
					'network'         => $net,
					'locked'          => array(
						'wpavatar_enable_cravatar',
						'wpavatar_cdn_type',
						'wpavatar_cravatar_route',
						'wpavatar_custom_cdn',
					),
					'blog_2_override' => array(
						'wpavatar_cache_expire'    => 3,
						'wpavatar_fallback_avatar' => 'wapuu-china',
						'wpavatar_shortcode_shape' => 'circle',
					),
					'stats'           => array(
						'active'       => true,
						'state'        => 'multisite',
						'exists'       => true,
						'writable'     => true,
						'file_count'   => 164,
						'size_bytes'   => 4404019,
						'relative_dir' => 'wp-content/uploads/cravatar/site-1',
						'sites'        => array(
							array(
								'id'           => 1,
								'name'         => __( '示例主站', 'wpavatar' ),
								'relative_dir' => 'wp-content/uploads/cravatar/site-1',
								'files'        => 164,
								'size_bytes'   => 4404019,
								'size'         => '4.2 MB',
								'writable'     => true,
							),
							array(
								'id'           => 2,
								'name'         => __( '示例分站', 'wpavatar' ),
								'relative_dir' => 'wp-content/uploads/cravatar/site-2',
								'files'        => 84,
								'size_bytes'   => 2411724,
								'size'         => '2.3 MB',
								'writable'     => true,
							),
						),
					),
				);
			}

			return array(
				'site'  => array_merge(
					$base,
					array(
						'wpavatar_cravatar_route'   => 'cravatar.com',
						'wpavatar_timeout'          => 5,
						'wpavatar_enable_cache'     => 1,
						'wpavatar_cache_expire'     => 14,
						'wpavatar_seo_alt'          => '%s的站点头像',
						'wpavatar_fallback_mode'    => 1,
						'wpavatar_fallback_avatar'  => 'wapuu-china',
						'wpavatar_shortcode_size'   => 96,
						'wpavatar_shortcode_shape'  => 'circle',
						'wpavatar_shortcode_class'  => 'wpavatar-demo-avatar',
						'wpavatar_commenters_count' => 18,
						'wpavatar_commenters_size'  => 48,
						'wpavatar_users_count'      => 12,
						'wpavatar_users_size'       => 44,
					)
				),
				'stats' => array(
					'active'       => true,
					'state'        => 'demo',
					'exists'       => true,
					'writable'     => true,
					'file_count'   => 248,
					'size_bytes'   => 6829568,
					'relative_dir' => 'wp-content/uploads/cravatar',
				),
			);
		}

		/**
		 * Overlay synthetic single-site cache stats when demo fixture stats are active.
		 *
		 * @param array<string, mixed> $stats Real single-site cache stats.
		 * @param mixed                $demo  Stored _wpavatar_demo_stats value.
		 * @return array<string, mixed>
		 */
		public static function apply_cache_overlay( array $stats, $demo ): array {
			if ( ! is_array( $demo ) || empty( $demo['active'] ) ) {
				return $stats;
			}
			$bytes = max( 0, (int) ( $demo['size_bytes'] ?? 0 ) );
			$parts = function_exists( 'wpavatar_format_size_parts' )
				? wpavatar_format_size_parts( $bytes )
				: array(
					'value'     => (string) $bytes,
					'unit'      => 'B',
					'formatted' => $bytes . ' B',
				);

			return array_merge(
				$stats,
				array(
					'exists'         => ! empty( $demo['exists'] ),
					'writable'       => ! empty( $demo['writable'] ),
					'file_count'     => max( 0, (int) ( $demo['file_count'] ?? 0 ) ),
					'size_bytes'     => $bytes,
					'size_value'     => $parts['value'],
					'size_unit'      => $parts['unit'],
					'size_formatted' => $parts['formatted'],
					'relative_dir'   => isset( $demo['relative_dir'] ) ? (string) $demo['relative_dir'] : (string) ( $stats['relative_dir'] ?? 'wp-content/uploads/cravatar' ),
				)
			);
		}

		/**
		 * Overlay synthetic network cache stats when multisite demo fixture stats are active.
		 *
		 * @param array<string, mixed> $all_stats Real multisite cache stats.
		 * @param mixed                $demo      Stored _wpavatar_demo_stats value.
		 * @return array<string, mixed>
		 */
		public static function apply_all_cache_overlay( array $all_stats, $demo ): array {
			if ( ! is_array( $demo ) || empty( $demo['sites'] ) || ! is_array( $demo['sites'] ) ) {
				return $all_stats;
			}
			$total_files = 0;
			$total_bytes = 0;
			foreach ( $demo['sites'] as $row ) {
				$total_files += (int) ( $row['files'] ?? 0 );
				$total_bytes += (int) ( $row['size_bytes'] ?? 0 );
			}
			$parts = function_exists( 'wpavatar_format_size_parts' )
				? wpavatar_format_size_parts( $total_bytes )
				: array( 'formatted' => $total_bytes . ' B' );

			return array_merge(
				$all_stats,
				array(
					'exists'               => true,
					'writable'             => true,
					'site_count'           => count( $demo['sites'] ),
					'total_files'          => $total_files,
					'total_size_bytes'     => $total_bytes,
					'total_size_formatted' => $parts['formatted'],
					'sites'                => $demo['sites'],
				)
			);
		}
	}
}
