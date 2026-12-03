<?php
namespace WPAvatar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait CacheStatusTrait {
	public static function cache_comment_avatar( $comment_id, $comment_approved ) {
		if ( $comment_approved !== 1 || ! wpavatar_get_option( 'wpavatar_enable_cache', true ) ) {
			return;
		}

		$comment = get_comment( $comment_id );
		if ( ! $comment || empty( $comment->comment_author_email ) ) {
			return;
		}

		$email = $comment->comment_author_email;
		$size  = wpavatar_get_option( 'wpavatar_shortcode_size', 96 );

		$avatar_url = get_avatar_url( $email, array( 'size' => $size ) );

		$hash = self::get_avatar_hash( $email );
		if ( empty( $hash ) ) {
			return;
		}

		$cache_file = self::get_cache_path( $hash, $size );

		self::cache_remote_avatar( $avatar_url, $cache_file );

		$retina_url        = get_avatar_url( $email, array( 'size' => $size * 2 ) );
		$retina_cache_file = self::get_cache_path( $hash, $size * 2 );
		self::cache_remote_avatar( $retina_url, $retina_cache_file );
	}

	public static function cache_user_avatar( $user_id ) {
		if ( ! wpavatar_get_option( 'wpavatar_enable_cache', true ) ) {
			return;
		}

		$user = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			return;
		}

		$email = $user->user_email;
		$size  = wpavatar_get_option( 'wpavatar_shortcode_size', 96 );

		$avatar_url = get_avatar_url( $email, array( 'size' => $size ) );

		$hash = self::get_avatar_hash( $email );
		if ( empty( $hash ) ) {
			return;
		}

		$cache_file = self::get_cache_path( $hash, $size );

		self::cache_remote_avatar( $avatar_url, $cache_file );

		$retina_url        = get_avatar_url( $email, array( 'size' => $size * 2 ) );
		$retina_cache_file = self::get_cache_path( $hash, $size * 2 );
		self::cache_remote_avatar( $retina_url, $retina_cache_file );
	}

	public static function purge_expired() {
		$base_dir = wpavatar_get_cache_base_dir();
		if ( ! wpavatar_is_path_within_content( $base_dir ) || ! file_exists( $base_dir ) || ! is_dir( $base_dir ) ) {
			return;
		}

		$expire_days = wpavatar_get_option( 'wpavatar_cache_expire', 7 );
		$expire_time = time() - ( $expire_days * DAY_IN_SECONDS );

		// If multisite, purge site-specific directory
		if ( is_multisite() ) {
			$blog_id  = get_current_blog_id();
			$site_dir = trailingslashit( $base_dir ) . 'site-' . $blog_id . '/';

			if ( wpavatar_is_path_within_content( $site_dir ) && file_exists( $site_dir ) && is_dir( $site_dir ) ) {
				$files = glob( $site_dir . '*.jpg' );
				if ( $files ) {
					foreach ( $files as $file ) {
						if ( filemtime( $file ) < $expire_time ) {
							wp_delete_file( $file );
						}
					}
				}
			}
		} else {
			// For non-multisite, purge all files in the base directory
			$files = glob( trailingslashit( $base_dir ) . '*.jpg' );
			if ( $files ) {
				foreach ( $files as $file ) {
					if ( filemtime( $file ) < $expire_time ) {
						wp_delete_file( $file );
					}
				}
			}
		}
	}

	public static function schedule_purge() {
		if ( ! wp_next_scheduled( 'wpavatar_purge_cache' ) ) {
			wp_schedule_event( time(), 'daily', 'wpavatar_purge_cache' );
		}
	}

	public static function check_cache_status() {
		$base_dir = wpavatar_get_cache_base_dir();

		// For multisite, check site-specific directory
		if ( is_multisite() ) {
			$blog_id  = get_current_blog_id();
			$site_dir = trailingslashit( $base_dir ) . 'site-' . $blog_id;

			$stats = array(
				'path'       => $site_dir,
				'exists'     => wpavatar_is_path_within_content( $site_dir ) && file_exists( $site_dir ) && is_dir( $site_dir ),
				'writable'   => wpavatar_is_writable_directory( $site_dir ),
				'file_count' => 0,
				'size'       => 0,
			);

			if ( $stats['exists'] ) {
				$files               = glob( trailingslashit( $site_dir ) . '*.jpg' );
				$stats['file_count'] = count( $files ? $files : array() );
				foreach ( $files ? $files : array() as $file ) {
					$stats['size'] += filesize( $file );
				}
				$stats['size'] = size_format( $stats['size'] );
			}
		} else {
			// For single site
			$stats = array(
				'path'       => $base_dir,
				'exists'     => wpavatar_is_path_within_content( $base_dir ) && file_exists( $base_dir ) && is_dir( $base_dir ),
				'writable'   => wpavatar_is_writable_directory( $base_dir ),
				'file_count' => 0,
				'size'       => 0,
			);

			if ( $stats['exists'] ) {
				$files               = glob( trailingslashit( $base_dir ) . '*.jpg' );
				$stats['file_count'] = count( $files ? $files : array() );
				foreach ( $files ? $files : array() as $file ) {
					$stats['size'] += filesize( $file );
				}
				$stats['size'] = size_format( $stats['size'] );
			}
		}

						ob_start();
		?>
						<div class="cache-stats">
							<p><?php /* translators: %s is the cache directory path. */ printf( esc_html__( '缓存目录: %s', 'wpavatar' ), esc_html( $stats['path'] ) ); ?></p>
							<p><?php /* translators: %s is yes or no. */ printf( esc_html__( '目录存在: %s', 'wpavatar' ), esc_html( $stats['exists'] ? __( '是', 'wpavatar' ) : __( '否', 'wpavatar' ) ) ); ?></p>
							<p><?php /* translators: %s is yes or no. */ printf( esc_html__( '目录可写: %s', 'wpavatar' ), esc_html( $stats['writable'] ? __( '是', 'wpavatar' ) : __( '否', 'wpavatar' ) ) ); ?></p>
							<p><?php /* translators: %d is the cached file count. */ printf( esc_html__( '缓存文件数: %d', 'wpavatar' ), absint( $stats['file_count'] ) ); ?></p>
							<p><?php /* translators: %s is the formatted cache size. */ printf( esc_html__( '缓存总大小: %s', 'wpavatar' ), esc_html( $stats['size'] ) ); ?></p>
						</div>
						<?php
						return ob_get_clean();
	}

	public static function check_all_cache_status() {
		$base_dir = wpavatar_get_cache_base_dir();

		$global_stats = array(
			'path'        => $base_dir,
			'exists'      => wpavatar_is_path_within_content( $base_dir ) && file_exists( $base_dir ) && is_dir( $base_dir ),
			'writable'    => wpavatar_is_writable_directory( $base_dir ),
			'site_count'  => 0,
			'total_files' => 0,
			'total_size'  => 0,
		);

		$site_stats = array();

		if ( $global_stats['exists'] ) {
			// Find all site directories
			$site_dirs                  = glob( trailingslashit( $base_dir ) . 'site-*', GLOB_ONLYDIR );
			$global_stats['site_count'] = count( $site_dirs ? $site_dirs : array() );

			// Check each site directory
			foreach ( $site_dirs ? $site_dirs : array() as $site_dir ) {
				$blog_id = intval( str_replace( trailingslashit( $base_dir ) . 'site-', '', $site_dir ) );
				if ( $blog_id > 0 ) {
					$files                        = glob( $site_dir . '/*.jpg' );
					$file_count                   = count( $files ? $files : array() );
					$global_stats['total_files'] += $file_count;

					$size = 0;
					foreach ( $files ? $files : array() as $file ) {
						$size                       += filesize( $file );
						$global_stats['total_size'] += filesize( $file );
					}

					// Try to get blog name
					$blog_name = '';
					if ( function_exists( 'get_blog_details' ) ) {
						$blog_details = get_blog_details( $blog_id );
						if ( $blog_details ) {
							$blog_name = $blog_details->blogname;
						}
					}

					$site_stats[] = array(
						'id'    => $blog_id,
						'name'  => $blog_name ? $blog_name : sprintf( /* translators: %d is a site ID. */ __( '站点 #%d', 'wpavatar' ), $blog_id ),
						'files' => $file_count,
						'size'  => size_format( $size ),
					);
				}
			}

			// Also check for legacy non-site specific files
			$legacy_files = glob( trailingslashit( $base_dir ) . '*.jpg' );
			$legacy_count = count( $legacy_files ? $legacy_files : array() );
			if ( $legacy_count > 0 ) {
				$global_stats['total_files'] += $legacy_count;

				$legacy_size = 0;
				foreach ( $legacy_files ? $legacy_files : array() as $file ) {
					$legacy_size                += filesize( $file );
					$global_stats['total_size'] += filesize( $file );
				}

				$site_stats[] = array(
					'id'    => 0,
					'name'  => __( '旧版缓存文件（非站点特定）', 'wpavatar' ),
					'files' => $legacy_count,
					'size'  => size_format( $legacy_size ),
				);
			}
		}

		// Sort sites by file count (descending)
		usort(
			$site_stats,
			function ( $a, $b ) {
				return $b['files'] - $a['files'];
			}
		);

		ob_start();
		?>
						<div class="network-cache-stats">
							<h4><?php esc_html_e( '全局缓存统计', 'wpavatar' ); ?></h4>
							<p><?php /* translators: %s is the network cache directory path. */ printf( esc_html__( '缓存根目录: %s', 'wpavatar' ), esc_html( $global_stats['path'] ) ); ?></p>
							<p><?php /* translators: %s is yes or no. */ printf( esc_html__( '目录存在: %s', 'wpavatar' ), esc_html( $global_stats['exists'] ? __( '是', 'wpavatar' ) : __( '否', 'wpavatar' ) ) ); ?></p>
							<p><?php /* translators: %s is yes or no. */ printf( esc_html__( '目录可写: %s', 'wpavatar' ), esc_html( $global_stats['writable'] ? __( '是', 'wpavatar' ) : __( '否', 'wpavatar' ) ) ); ?></p>
							<p><?php /* translators: %d is the site cache directory count. */ printf( esc_html__( '站点缓存目录数: %d', 'wpavatar' ), absint( $global_stats['site_count'] ) ); ?></p>
							<p><?php /* translators: %d is the total cached file count. */ printf( esc_html__( '总缓存文件数: %d', 'wpavatar' ), absint( $global_stats['total_files'] ) ); ?></p>
							<p><?php /* translators: %s is the formatted total cache size. */ printf( esc_html__( '总缓存大小: %s', 'wpavatar' ), esc_html( size_format( $global_stats['total_size'] ) ) ); ?></p>

			<?php if ( ! empty( $site_stats ) ) : ?>
								<h4><?php esc_html_e( '站点缓存详情', 'wpavatar' ); ?></h4>
								<table class="widefat striped" style="margin-top: 10px;">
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
