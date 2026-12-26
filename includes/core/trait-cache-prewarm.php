<?php
/**
 * Asynchronous background prewarm queue for WPAvatar local disk cache.
 *
 * Ensures frontend and admin HTML rendering hooks never issue blocking
 * remote HTTP requests on cache miss or expiry.
 *
 * @package WPAvatar
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

trait CachePrewarmTrait {

	/**
	 * Per-request deduplication map for queued cache keys.
	 *
	 * @var array<string, bool>
	 */
	private static $prewarm_seen = array();

	/**
	 * Number of new queue items persisted during the current request.
	 *
	 * @var int
	 */
	private static $prewarm_enqueued_count = 0;

	/**
	 * Reset in-memory prewarm deduplication state (for isolated unit tests).
	 *
	 * @return void
	 */
	public static function reset_prewarm_state() {
		self::$prewarm_seen           = array();
		self::$prewarm_enqueued_count = 0;
	}

	/**
	 * Enqueue a single avatar URL for asynchronous background caching.
	 *
	 * @param string $hash Avatar SHA-256 or MD5 hash.
	 * @param int    $size Sanitized pixel size.
	 * @param string $url  Validated remote avatar URL.
	 * @return bool True if newly queued, false if skipped/duplicate/capped.
	 */
	public static function enqueue_prewarm( $hash, $size, $url ) {
		if ( ! wpavatar_get_option( 'wpavatar_enable_cache', true ) ) {
			return false;
		}
		if ( ! preg_match( '/^[a-f0-9]{32}(?:[a-f0-9]{32})?$/', (string) $hash ) || ! wpavatar_is_allowed_avatar_url( $url ) ) {
			return false;
		}

		$size = wpavatar_sanitize_avatar_size( $size );
		$key  = $hash . '-' . $size;

		if ( isset( self::$prewarm_seen[ $key ] ) ) {
			return false;
		}
		self::$prewarm_seen[ $key ] = true;

		if ( self::$prewarm_enqueued_count >= self::PREWARM_PER_REQUEST_CAP ) {
			return false;
		}

		if ( ! function_exists( 'get_transient' ) || ! function_exists( 'set_transient' ) ) {
			return false;
		}

		$queue = get_transient( self::PREWARM_QUEUE_TRANSIENT );
		$queue = is_array( $queue ) ? $queue : array();

		if ( isset( $queue[ $key ] ) || count( $queue ) >= self::PREWARM_QUEUE_MAX ) {
			return false;
		}

		$queue[ $key ] = array(
			'hash' => $hash,
			'size' => $size,
			'url'  => $url,
		);

		$ttl = defined( 'MINUTE_IN_SECONDS' ) ? 15 * MINUTE_IN_SECONDS : 900;
		set_transient( self::PREWARM_QUEUE_TRANSIENT, $queue, $ttl );
		++self::$prewarm_enqueued_count;

		if ( function_exists( 'wp_schedule_single_event' ) && ( ! function_exists( 'wp_next_scheduled' ) || ! wp_next_scheduled( self::PREWARM_CRON_HOOK ) ) ) {
			wp_schedule_single_event( time() + 5, self::PREWARM_CRON_HOOK );
		}

		return true;
	}

	/**
	 * Inspect an avatar img tag's srcset attribute and enqueue allowed remote candidates.
	 *
	 * @param string $avatar Avatar img HTML.
	 * @param string $hash   Avatar email hash.
	 * @param int    $size   Base 1x avatar size.
	 * @return void
	 */
	protected static function enqueue_srcset_prewarm( $avatar, $hash, $size ) {
		if ( false === stripos( (string) $avatar, 'srcset=' ) ) {
			return;
		}
		if ( ! preg_match( '/\ssrcset=([\'"])([^\'"]*)\1/i', (string) $avatar, $matches ) ) {
			return;
		}

		$base_size = wpavatar_sanitize_avatar_size( $size );
		foreach ( explode( ',', trim( $matches[2] ) ) as $entry ) {
			$entry = trim( $entry );
			if ( '' === $entry ) {
				continue;
			}
			$parts = preg_split( '/\s+/', $entry, 2 );
			if ( ! is_array( $parts ) || empty( $parts[0] ) ) {
				continue;
			}
			$decoded_url = html_entity_decode( $parts[0], ENT_QUOTES, 'UTF-8' );
			if ( ! wpavatar_is_allowed_avatar_url( $decoded_url ) ) {
				continue;
			}
			$descriptor  = isset( $parts[1] ) ? trim( $parts[1] ) : '';
			$target_size = self::resolve_srcset_target_size( $decoded_url, $descriptor, $base_size );
			self::enqueue_prewarm( $hash, $target_size, $decoded_url );
		}
	}

	/**
	 * WP-Cron action callback wrapper (void return for WordPress hook contracts).
	 *
	 * @return void
	 */
	public static function handle_prewarm_cron() {
		self::process_prewarm_queue();
	}

	/**
	 * Process a capped batch of queued avatar prewarm tasks in WP-Cron.
	 *
	 * @return int Number of avatars successfully cached in this run.
	 */
	public static function process_prewarm_queue() {
		if ( ! wpavatar_get_option( 'wpavatar_enable_cache', true ) || ! function_exists( 'get_transient' ) ) {
			return 0;
		}

		$queue = get_transient( self::PREWARM_QUEUE_TRANSIENT );
		if ( ! is_array( $queue ) || empty( $queue ) ) {
			if ( function_exists( 'delete_transient' ) ) {
				delete_transient( self::PREWARM_QUEUE_TRANSIENT );
			}
			return 0;
		}

		$batch     = array_slice( $queue, 0, self::PREWARM_BATCH_SIZE, true );
		$remaining = array_slice( $queue, self::PREWARM_BATCH_SIZE, null, true );

		if ( empty( $remaining ) ) {
			if ( function_exists( 'delete_transient' ) ) {
				delete_transient( self::PREWARM_QUEUE_TRANSIENT );
			}
		} elseif ( function_exists( 'set_transient' ) ) {
			$ttl = defined( 'MINUTE_IN_SECONDS' ) ? 15 * MINUTE_IN_SECONDS : 900;
			set_transient( self::PREWARM_QUEUE_TRANSIENT, $remaining, $ttl );
		}

		$cache_expire = wpavatar_sanitize_cache_expire( wpavatar_get_option( 'wpavatar_cache_expire', 7 ) ) * DAY_IN_SECONDS;
		$cached       = 0;

		foreach ( $batch as $item ) {
			if ( ! is_array( $item ) || empty( $item['hash'] ) || empty( $item['url'] ) ) {
				continue;
			}
			$hash       = (string) $item['hash'];
			$size       = isset( $item['size'] ) ? (int) $item['size'] : 96;
			$url        = (string) $item['url'];
			$cache_file = self::get_cache_path( $hash, $size );
			if ( '' === $cache_file ) {
				continue;
			}
			if ( file_exists( $cache_file ) && filemtime( $cache_file ) > ( time() - $cache_expire ) ) {
				continue;
			}
			if ( self::cache_remote_avatar( $url, $cache_file ) ) {
				++$cached;
			}
		}

		if ( ! empty( $remaining ) && function_exists( 'wp_schedule_single_event' ) && ( ! function_exists( 'wp_next_scheduled' ) || ! wp_next_scheduled( self::PREWARM_CRON_HOOK ) ) ) {
			wp_schedule_single_event( time() + 30, self::PREWARM_CRON_HOOK );
		}

		return $cached;
	}
}
