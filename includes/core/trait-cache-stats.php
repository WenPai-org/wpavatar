<?php
namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

trait CacheStatsTrait {
	/**
	 * Invalidate cached disk statistics transients.
	 *
	 * @param bool $all_sites Also clear multisite network-wide cache stats transient.
	 * @return void
	 */
	public static function invalidate_stats_cache( bool $all_sites = false ): void {
		if ( function_exists( 'delete_transient' ) ) {
			delete_transient( 'wpavatar_cache_stats' );
		}
		if ( ( $all_sites || ( function_exists( 'is_multisite' ) && is_multisite() ) ) && function_exists( 'delete_site_transient' ) ) {
			delete_site_transient( 'wpavatar_all_cache_stats' );
		}
	}

	/**
	 * Collect structured cache statistics for the current site (60s transient cached).
	 *
	 * @param bool $force_refresh Skip transient cache and rescan disk immediately.
	 * @return array{
	 *     path: string,
	 *     relative_dir: string,
	 *     exists: bool,
	 *     writable: bool,
	 *     file_count: int,
	 *     size_bytes: int,
	 *     size_value: string,
	 *     size_unit: string,
	 *     size_formatted: string
	 * }
	 */
	public static function get_cache_stats( bool $force_refresh = false ) {
		$base_dir   = wpavatar_get_cache_base_dir();
		$target_dir = is_multisite()
			? trailingslashit( $base_dir ) . 'site-' . get_current_blog_id()
			: untrailingslashit( $base_dir );

		$result = null;
		if ( ! $force_refresh && function_exists( 'get_transient' ) ) {
			$cached = get_transient( 'wpavatar_cache_stats' );
			if ( is_array( $cached ) && isset( $cached['path'] ) && $cached['path'] === $target_dir ) {
				$result = $cached;
			}
		}

		if ( null === $result ) {
			$exists     = wpavatar_is_path_within_content( $target_dir ) && file_exists( $target_dir ) && is_dir( $target_dir );
			$writable   = $exists && wpavatar_is_writable_directory( $target_dir );
			$file_count = 0;
			$size_bytes = 0;

			if ( $exists ) {
				$files      = glob( trailingslashit( $target_dir ) . '*.jpg' );
				$files      = is_array( $files ) ? $files : array();
				$file_count = count( $files );
				foreach ( $files as $file ) {
					$fsize = @filesize( $file );
					if ( false !== $fsize ) {
						$size_bytes += (int) $fsize;
					}
				}
			}

			$parts  = wpavatar_format_size_parts( $size_bytes );
			$result = array(
				'path'           => $target_dir,
				'relative_dir'   => wpavatar_get_relative_cache_dir( $target_dir ),
				'exists'         => $exists,
				'writable'       => $writable,
				'file_count'     => $file_count,
				'size_bytes'     => $size_bytes,
				'size_value'     => $parts['value'],
				'size_unit'      => $parts['unit'],
				'size_formatted' => $parts['formatted'],
			);

			if ( function_exists( 'set_transient' ) ) {
				set_transient( 'wpavatar_cache_stats', $result, 60 );
			}
		}

		return class_exists( '\WPAvatar\Demo\DemoFixtures', false )
			? \WPAvatar\Demo\DemoFixtures::overlay_cache_stats( $result )
			: $result;
	}

	/**
	 * Collect structured cache statistics across all multisite blogs (60s site transient cached).
	 *
	 * @param bool $force_refresh Skip transient cache and rescan disk immediately.
	 * @return array{
	 *     path: string,
	 *     relative_dir: string,
	 *     exists: bool,
	 *     writable: bool,
	 *     site_count: int,
	 *     total_files: int,
	 *     total_size_bytes: int,
	 *     total_size_value: string,
	 *     total_size_unit: string,
	 *     total_size_formatted: string,
	 *     sites: array<int, array{id: int, name: string, relative_dir: string, files: int, size_bytes: int, size: string, writable: bool}>
	 * }
	 */
	public static function get_all_cache_stats( bool $force_refresh = false ) {
		$base_dir = untrailingslashit( wpavatar_get_cache_base_dir() );
		$global   = null;

		if ( ! $force_refresh && function_exists( 'get_site_transient' ) ) {
			$cached = get_site_transient( 'wpavatar_all_cache_stats' );
			if ( is_array( $cached ) && isset( $cached['path'] ) && $cached['path'] === $base_dir ) {
				$global = $cached;
			}
		}

		if ( null === $global ) {
			$exists   = wpavatar_is_path_within_content( $base_dir ) && file_exists( $base_dir ) && is_dir( $base_dir );
			$writable = $exists && wpavatar_is_writable_directory( $base_dir );

			$global = array(
				'path'                 => $base_dir,
				'relative_dir'         => wpavatar_get_relative_cache_dir( $base_dir ),
				'exists'               => $exists,
				'writable'             => $writable,
				'site_count'           => 0,
				'total_files'          => 0,
				'total_size_bytes'     => 0,
				'total_size_value'     => '0',
				'total_size_unit'      => 'B',
				'total_size_formatted' => '0 B',
				'sites'                => array(),
			);

			$site_stats = array();
			if ( $exists ) {
				$site_dirs            = glob( trailingslashit( $base_dir ) . 'site-*', GLOB_ONLYDIR );
				$site_dirs            = is_array( $site_dirs ) ? $site_dirs : array();
				$global['site_count'] = count( $site_dirs );

				foreach ( $site_dirs as $site_dir ) {
					$blog_id = intval( str_replace( trailingslashit( $base_dir ) . 'site-', '', $site_dir ) );
					if ( $blog_id <= 0 ) {
						continue;
					}
					$files                  = glob( $site_dir . '/*.jpg' );
					$files                  = is_array( $files ) ? $files : array();
					$file_count             = count( $files );
					$global['total_files'] += $file_count;

					$size = 0;
					foreach ( $files as $file ) {
						$fsize = @filesize( $file );
						if ( false !== $fsize ) {
							$size                       += (int) $fsize;
							$global['total_size_bytes'] += (int) $fsize;
						}
					}

					$blog_name = '';
					if ( function_exists( 'get_blog_details' ) ) {
						$blog_details = get_blog_details( $blog_id );
						if ( $blog_details && ! empty( $blog_details->blogname ) ) {
							$blog_name = (string) $blog_details->blogname;
						}
					}

					$size_parts   = wpavatar_format_size_parts( $size );
					$site_stats[] = array(
						'id'           => $blog_id,
						'name'         => $blog_name ? $blog_name : sprintf( /* translators: %d is a site ID. */ __( '站点 #%d', 'wpavatar' ), $blog_id ),
						'relative_dir' => wpavatar_get_relative_cache_dir( $site_dir ),
						'files'        => $file_count,
						'size_bytes'   => $size,
						'size'         => $size_parts['formatted'],
						'writable'     => wpavatar_is_writable_directory( $site_dir ),
					);
				}

				$legacy_files = glob( trailingslashit( $base_dir ) . '*.jpg' );
				$legacy_files = is_array( $legacy_files ) ? $legacy_files : array();
				$legacy_count = count( $legacy_files );
				if ( $legacy_count > 0 ) {
					$global['total_files'] += $legacy_count;
					$legacy_size            = 0;
					foreach ( $legacy_files as $file ) {
						$fsize = @filesize( $file );
						if ( false !== $fsize ) {
							$legacy_size                += (int) $fsize;
							$global['total_size_bytes'] += (int) $fsize;
						}
					}
					$legacy_parts = wpavatar_format_size_parts( $legacy_size );
					$site_stats[] = array(
						'id'           => 0,
						'name'         => __( '旧版缓存文件（非站点特定）', 'wpavatar' ),
						'relative_dir' => wpavatar_get_relative_cache_dir( $base_dir ),
						'files'        => $legacy_count,
						'size_bytes'   => $legacy_size,
						'size'         => $legacy_parts['formatted'],
						'writable'     => $writable,
					);
				}
			}

			usort(
				$site_stats,
				static function ( $a, $b ) {
					return $b['files'] - $a['files'];
				}
			);

			$total_parts                    = wpavatar_format_size_parts( $global['total_size_bytes'] );
			$global['total_size_value']     = $total_parts['value'];
			$global['total_size_unit']      = $total_parts['unit'];
			$global['total_size_formatted'] = $total_parts['formatted'];
			$global['sites']                = $site_stats;

			if ( function_exists( 'set_site_transient' ) ) {
				set_site_transient( 'wpavatar_all_cache_stats', $global, 60 );
			}
		}

		$result = class_exists( '\WPAvatar\Demo\DemoFixtures', false )
			? \WPAvatar\Demo\DemoFixtures::overlay_all_cache_stats( $global )
			: $global;
		if ( ! isset( $result['total_size_value'], $result['total_size_unit'] ) ) {
			$parts                      = wpavatar_format_size_parts( (int) ( $result['total_size_bytes'] ?? 0 ) );
			$result['total_size_value'] = $parts['value'];
			$result['total_size_unit']  = $parts['unit'];
		}
		return $result;
	}

	public static function check_cache_status() {
		$stats = self::get_cache_stats();

		ob_start();
		?>
		<div class="cache-stats">
			<p><?php /* translators: %s is the cache directory path. */ printf( esc_html__( '缓存目录: %s', 'wpavatar' ), esc_html( $stats['relative_dir'] ) ); ?></p>
			<p><?php /* translators: %s is yes or no. */ printf( esc_html__( '目录存在: %s', 'wpavatar' ), esc_html( $stats['exists'] ? __( '是', 'wpavatar' ) : __( '否', 'wpavatar' ) ) ); ?></p>
			<p><?php /* translators: %s is yes or no. */ printf( esc_html__( '目录可写: %s', 'wpavatar' ), esc_html( $stats['writable'] ? __( '是', 'wpavatar' ) : __( '否', 'wpavatar' ) ) ); ?></p>
			<p><?php /* translators: %d is the cached file count. */ printf( esc_html__( '缓存文件数: %d', 'wpavatar' ), absint( $stats['file_count'] ) ); ?></p>
			<p><?php /* translators: %s is the formatted cache size. */ printf( esc_html__( '缓存总大小: %s', 'wpavatar' ), esc_html( $stats['size_formatted'] ) ); ?></p>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function check_all_cache_status() {
		$global_stats = self::get_all_cache_stats();
		$site_stats   = $global_stats['sites'];

		ob_start();
		?>
		<div class="network-cache-stats">
			<h4><?php esc_html_e( '全局缓存统计', 'wpavatar' ); ?></h4>
			<p><?php /* translators: %s is the network cache directory path. */ printf( esc_html__( '缓存根目录: %s', 'wpavatar' ), esc_html( $global_stats['relative_dir'] ) ); ?></p>
			<p><?php /* translators: %s is yes or no. */ printf( esc_html__( '目录存在: %s', 'wpavatar' ), esc_html( $global_stats['exists'] ? __( '是', 'wpavatar' ) : __( '否', 'wpavatar' ) ) ); ?></p>
			<p><?php /* translators: %s is yes or no. */ printf( esc_html__( '目录可写: %s', 'wpavatar' ), esc_html( $global_stats['writable'] ? __( '是', 'wpavatar' ) : __( '否', 'wpavatar' ) ) ); ?></p>
			<p><?php /* translators: %d is the site cache directory count. */ printf( esc_html__( '站点缓存目录数: %d', 'wpavatar' ), absint( $global_stats['site_count'] ) ); ?></p>
			<p><?php /* translators: %d is the total cached file count. */ printf( esc_html__( '总缓存文件数: %d', 'wpavatar' ), absint( $global_stats['total_files'] ) ); ?></p>
			<p><?php /* translators: %s is the formatted total cache size. */ printf( esc_html__( '总缓存大小: %s', 'wpavatar' ), esc_html( $global_stats['total_size_formatted'] ) ); ?></p>

			<?php if ( ! empty( $site_stats ) ) : ?>
				<h4><?php esc_html_e( '站点缓存详情', 'wpavatar' ); ?></h4>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( '站点', 'wpavatar' ); ?></th>
							<th><?php esc_html_e( '文件数', 'wpavatar' ); ?></th>
							<th><?php esc_html_e( '大小', 'wpavatar' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $site_stats as $stat ) : ?>
							<tr>
								<td><?php echo esc_html( $stat['name'] ); ?></td>
								<td><?php echo esc_html( (string) $stat['files'] ); ?></td>
								<td><?php echo esc_html( $stat['size'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
