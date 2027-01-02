<?php
/**
 * Safe cache purge and stale lock cleanup helpers for WPAvatar local disk cache.
 *
 * Ensures manual and scheduled purges only remove WPAvatar hash-named JPEG cache
 * files and stale orphan lock files, never user-uploaded media.
 *
 * @package WPAvatar
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

trait CachePurgeTrait {

	/**
	 * Match only WPAvatar hash-named JPEG cache files so user media uploads are never touched.
	 *
	 * @param string $file File path or basename.
	 * @return bool
	 */
	public static function is_avatar_cache_file( $file ) {
		return 1 === preg_match( '/^[a-f0-9]{32}(?:[a-f0-9]{32})?-\d+\.jpg$/', basename( (string) $file ) );
	}

	/**
	 * Match WPAvatar per-avatar lock files.
	 *
	 * @param string $file File path or basename.
	 * @return bool
	 */
	public static function is_avatar_lock_file( $file ) {
		return 1 === preg_match( '/^[a-f0-9]{32}(?:[a-f0-9]{32})?-\d+\.jpg\.lock$/', basename( (string) $file ) );
	}

	/**
	 * Purge hash-named avatar cache files and stale orphan lock files within a validated directory.
	 *
	 * @param string   $dir         Target cache directory.
	 * @param int|null $expire_time Optional Unix timestamp cutoff; null removes all matching cache files.
	 * @return int Number of avatar JPEG cache files removed.
	 */
	public static function purge_directory( $dir, $expire_time = null ) {
		$dir = trailingslashit( (string) $dir );
		if ( ! wpavatar_is_path_within_content( $dir ) || ! file_exists( $dir ) || ! is_dir( $dir ) ) {
			return 0;
		}

		$deleted = 0;
		$files   = glob( $dir . '*.jpg' );
		if ( is_array( $files ) ) {
			foreach ( $files as $file ) {
				if ( ! self::is_avatar_cache_file( $file ) || 0 !== strpos( $file, $dir ) || ! file_exists( $file ) ) {
					continue;
				}
				if ( null !== $expire_time ) {
					$mtime = @filemtime( $file );
					if ( false === $mtime || $mtime >= $expire_time ) {
						continue;
					}
				}
				wp_delete_file( $file );
				if ( ! file_exists( $file ) ) {
					++$deleted;
				}
			}
		}

		$stale_cutoff = time() - self::LOCK_STALE_TTL;
		$locks        = glob( $dir . '*.lock' );
		if ( is_array( $locks ) ) {
			foreach ( $locks as $lock_file ) {
				if ( ! self::is_avatar_lock_file( $lock_file ) || 0 !== strpos( $lock_file, $dir ) || ! file_exists( $lock_file ) ) {
					continue;
				}
				$lock_mtime = @filemtime( $lock_file );
				if ( false !== $lock_mtime && $lock_mtime < $stale_cutoff ) {
					wp_delete_file( $lock_file );
				}
			}
		}

		return $deleted;
	}

	/**
	 * Purge expired cache files and stale locks for the current site.
	 *
	 * @return void
	 */
	public static function purge_expired() {
		$base_dir = wpavatar_get_cache_base_dir();
		if ( ! wpavatar_is_path_within_content( $base_dir ) || ! file_exists( $base_dir ) || ! is_dir( $base_dir ) ) {
			return;
		}

		$expire_days = wpavatar_get_option( 'wpavatar_cache_expire', 7 );
		$expire_time = time() - ( $expire_days * DAY_IN_SECONDS );

		if ( is_multisite() ) {
			$blog_id  = get_current_blog_id();
			$site_dir = trailingslashit( $base_dir ) . 'site-' . $blog_id . '/';
			self::purge_directory( $site_dir, $expire_time );
		} else {
			self::purge_directory( $base_dir, $expire_time );
		}

		self::invalidate_stats_cache( is_multisite() );
	}

	/**
	 * Ensure the daily cache purge cron event is scheduled.
	 *
	 * @return void
	 */
	public static function schedule_purge() {
		if ( ! wp_next_scheduled( 'wpavatar_purge_cache' ) ) {
			wp_schedule_event( time(), 'daily', 'wpavatar_purge_cache' );
		}
	}
}
