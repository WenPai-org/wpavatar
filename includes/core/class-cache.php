<?php
namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

class Cache {
	use CacheStatsTrait;
	use CachePrewarmTrait;

	const PREWARM_QUEUE_TRANSIENT = 'wpavatar_prewarm_queue';
	const PREWARM_CRON_HOOK       = 'wpavatar_prewarm_cache_batch';
	const PREWARM_QUEUE_MAX       = 50;
	const PREWARM_BATCH_SIZE      = 10;
	const PREWARM_PER_REQUEST_CAP = 20;

	/** @var bool */
	private static $dir_ensured = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'schedule_purge' ) );

		if ( wpavatar_get_option( 'wpavatar_enable_cache', true ) ) {
			add_filter( 'get_avatar_url', array( __CLASS__, 'prepare_cache_url' ), 99, 2 );
			add_filter( 'get_avatar', array( __CLASS__, 'serve_cached_avatar' ), 20, 5 );
		}

		add_action( 'wpavatar_purge_cache', array( __CLASS__, 'purge_expired' ) );
		add_action( self::PREWARM_CRON_HOOK, array( __CLASS__, 'handle_prewarm_cron' ) );

		add_action( 'comment_post', array( __CLASS__, 'cache_comment_avatar' ), 10, 2 );
		add_action( 'profile_update', array( __CLASS__, 'cache_user_avatar' ), 10, 1 );
	}

	public static function setup_cache_dir() {
		$base_dir = wpavatar_get_cache_base_dir();
		$base_dir = rtrim( $base_dir, '/\\' ) . '/';

		if ( ! file_exists( $base_dir ) ) {
			if ( ! wp_mkdir_p( $base_dir ) ) {
				if ( \function_exists('add_settings_error') ) {
					\add_settings_error(
						'wpavatar_cache',
						'cache_dir_error',
						__( '无法创建缓存目录，请检查权限', 'wpavatar' ),
						'error'
					);
				}
				return false;
			}
		}

		if ( ! wpavatar_is_writable_directory( $base_dir ) ) {
			if ( \function_exists('add_settings_error') ) {
				\add_settings_error(
					'wpavatar_cache',
					'cache_dir_writable',
					__( '缓存目录不可写，请检查权限', 'wpavatar' ),
					'error'
				);
			}
			return false;
		}

		// Create index.php in base dir
		$index_file = $base_dir . 'index.php';
		if ( ! file_exists( $index_file ) ) {
			@file_put_contents( $index_file, '<?php // Silence is golden.' );
		}

		// Create .htaccess in base dir
		$htaccess_file = $base_dir . '.htaccess';
		if ( ! file_exists( $htaccess_file ) ) {
			$htaccess_content  = "# Prevent directory listing\n";
			$htaccess_content .= "Options -Indexes\n";
			$htaccess_content .= "# Cache images for one week\n";
			$htaccess_content .= "<IfModule mod_expires.c>\n";
			$htaccess_content .= "ExpiresActive On\n";
			$htaccess_content .= "ExpiresByType image/jpeg \"access plus 1 week\"\n";
			$htaccess_content .= "</IfModule>\n";
			@file_put_contents( $htaccess_file, $htaccess_content );
		}

		// If multisite, create site-specific directory
		if ( is_multisite() ) {
			$blog_id  = get_current_blog_id();
			$site_dir = $base_dir . 'site-' . $blog_id . '/';

			if ( ! file_exists( $site_dir ) ) {
				if ( ! wp_mkdir_p( $site_dir ) ) {
					if ( \function_exists('add_settings_error') ) {
						\add_settings_error(
							'wpavatar_cache',
							'cache_dir_error',
							__( '无法创建站点缓存目录，请检查权限', 'wpavatar' ),
							'error'
						);
					}
					return false;
				}
			}

			if ( ! wpavatar_is_writable_directory( $site_dir ) ) {
				if ( \function_exists('add_settings_error') ) {
					\add_settings_error(
						'wpavatar_cache',
						'cache_dir_writable',
						__( '站点缓存目录不可写，请检查权限', 'wpavatar' ),
						'error'
					);
				}
				return false;
			}

			// Create index.php in site dir
			$site_index_file = $site_dir . 'index.php';
			if ( ! file_exists( $site_index_file ) ) {
				@file_put_contents( $site_index_file, '<?php // Silence is golden.' );
			}
		}

		return true;
	}

	public static function prepare_cache_url( $url, $id_or_email ) {
		if ( ! wpavatar_get_option( 'wpavatar_enable_cache', true ) ) {
			return $url;
		}

		if ( strpos( $url, 'cache-key=' ) === false ) {
			$hash = self::get_avatar_hash( $id_or_email );
			if ( $hash ) {
				$url .= ( strpos( $url, '?' ) !== false ? '&' : '?' ) . 'cache-key=' . $hash;
			}
		}

		return $url;
	}

	public static function serve_cached_avatar( $avatar, $id_or_email, $size, $default, $alt ) {
		if ( ! wpavatar_get_option( 'wpavatar_enable_cache', true ) ) {
			return $avatar;
		}

		preg_match( '/\ssrc=([\'"])([^\'"]+)\\1/i', $avatar, $matches );
		if ( empty( $matches[2] ) ) {
			return $avatar;
		}

		$html_url = $matches[2];
		$url      = html_entity_decode( $html_url, ENT_QUOTES, 'UTF-8' );

		if ( ! wpavatar_is_allowed_avatar_url( $url ) ) {
			return $avatar;
		}

		$hash       = self::get_avatar_hash( $id_or_email );
		$cache_file = self::get_cache_path( $hash, $size );
		if ( empty( $cache_file ) ) {
			return $avatar;
		}

		$cache_expire = wpavatar_get_option( 'wpavatar_cache_expire', 7 ) * DAY_IN_SECONDS;
		if ( file_exists( $cache_file ) && filemtime( $cache_file ) > ( time() - $cache_expire ) ) {
			$cached_url = content_url( str_replace( WP_CONTENT_DIR, '', $cache_file ) );
			$avatar     = str_replace( $html_url, esc_url( $cached_url ), $avatar );
			return self::rewrite_cached_srcset( $avatar, $hash, $size, $cache_expire );
		}

		// Never perform blocking remote HTTP fetches in the HTML render path; schedule async prewarm instead.
		self::enqueue_prewarm( $hash, wpavatar_sanitize_avatar_size( $size ), $url );
		self::enqueue_srcset_prewarm( $avatar, $hash, $size );

		return $avatar;
	}

	/** Rewrite or strip remote avatar URLs in srcset once src is locally cached. */
	private static function rewrite_cached_srcset( $avatar, $hash, $size, $cache_expire ) {
		if ( false === stripos( $avatar, 'srcset=' ) ) {
			return $avatar;
		}

		$base_size = wpavatar_sanitize_avatar_size( $size );
		$rewritten = preg_replace_callback(
			'/\ssrcset=([\'"])([^\'"]*)\1/i',
			static function ( array $matches ) use ( $hash, $base_size, $cache_expire ): string {
				$quote      = $matches[1];
				$raw_srcset = trim( $matches[2] );
				if ( '' === $raw_srcset ) {
					return '';
				}

				$candidates = array();
				foreach ( explode( ',', $raw_srcset ) as $entry ) {
					$entry = trim( $entry );
					if ( '' === $entry ) {
						continue;
					}

					$parts = preg_split( '/\s+/', $entry, 2 );
					if ( ! is_array( $parts ) || empty( $parts[0] ) ) {
						continue;
					}

					$raw_url     = $parts[0];
					$descriptor  = isset( $parts[1] ) ? trim( $parts[1] ) : '';
					$decoded_url = html_entity_decode( $raw_url, ENT_QUOTES, 'UTF-8' );

					$is_allowed_remote = wpavatar_is_allowed_avatar_url( $decoded_url );
					if ( ! $is_allowed_remote && ! self::is_remote_avatar_host( $decoded_url ) ) {
						$candidates[] = $entry;
						continue;
					}

					$target_size = self::resolve_srcset_target_size( $decoded_url, $descriptor, $base_size );
					$target_file = self::get_cache_path( $hash, $target_size );
					$local_url   = '';

					if ( '' !== $target_file ) {
						if ( file_exists( $target_file ) && filemtime( $target_file ) > ( time() - $cache_expire ) ) {
							$local_url = content_url( str_replace( WP_CONTENT_DIR, '', $target_file ) );
						} elseif ( $is_allowed_remote ) {
							self::enqueue_prewarm( $hash, $target_size, $decoded_url );
						}
					}

					if ( '' !== $local_url ) {
						$candidates[] = '' !== $descriptor
							? esc_url( $local_url ) . ' ' . $descriptor
							: esc_url( $local_url );
					}
				}

				if ( empty( $candidates ) ) {
					return '';
				}

				return ' srcset=' . $quote . implode( ', ', $candidates ) . $quote;
			},
			$avatar
		);

		return is_string( $rewritten ) ? $rewritten : $avatar;
	}

	/**
	 * Determine whether a URL targets a known Cravatar/Gravatar remote host.
	 *
	 * @param string $url Decoded candidate URL.
	 * @return bool
	 */
	private static function is_remote_avatar_host( $url ) {
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return false;
		}

		$host = strtolower( rtrim( (string) $parts['host'], '.' ) );
		if ( in_array( $host, Cravatar::$gravatar_domains, true ) ) {
			return true;
		}

		return 'cravatar.com' === $host || '.cravatar.com' === substr( $host, -13 );
	}

	/**
	 * Resolve the pixel size for a srcset avatar candidate.
	 *
	 * @param string $url        Decoded candidate URL.
	 * @param string $descriptor Optional srcset descriptor (e.g. "2x").
	 * @param int    $base_size  Sanitized 1x avatar size.
	 * @return int
	 */
	private static function resolve_srcset_target_size( $url, $descriptor, $base_size ) {
		$parts = wp_parse_url( $url );
		if ( is_array( $parts ) && ! empty( $parts['query'] ) ) {
			$query = array();
			parse_str( (string) $parts['query'], $query );
			foreach ( array( 's', 'size' ) as $key ) {
				if ( isset( $query[ $key ] ) && is_scalar( $query[ $key ] ) && is_numeric( (string) $query[ $key ] ) ) {
					return wpavatar_sanitize_avatar_size( (int) $query[ $key ] );
				}
			}
		}

		if ( '' !== $descriptor && preg_match( '/^(\d+(?:\.\d+)?)x$/i', $descriptor, $m ) ) {
			return wpavatar_sanitize_avatar_size( (int) round( $base_size * (float) $m[1] ) );
		}

		return wpavatar_sanitize_avatar_size( $base_size * 2 );
	}

	public static function get_avatar_hash( $id_or_email ) {
		$email = Cravatar::get_email_from_id_or_email( $id_or_email );

		if ( empty( $email ) ) {
			return '';
		}

		// 统一使用 SHA256
		return hash( 'sha256', strtolower( trim( $email ) ) );
	}

	public static function get_cache_path( $hash, $size ) {
		if ( ! preg_match( '/^[a-f0-9]{32}(?:[a-f0-9]{32})?$/', $hash ) ) {
			return '';
		}

		$size = wpavatar_sanitize_avatar_size( $size );
		$dir  = trailingslashit( wpavatar_get_cache_base_dir() );

		if ( is_multisite() ) {
			$dir .= 'site-' . get_current_blog_id() . '/';
		}

		if ( ! wpavatar_is_path_within_content( $dir ) || ! wp_mkdir_p( $dir ) || ! wpavatar_is_path_within_content( $dir ) ) {
			return '';
		}

		return $dir . $hash . '-' . $size . '.jpg';
	}

	public static function cache_remote_avatar( $url, $dest ) {
		if ( empty( $dest ) || ! wpavatar_is_allowed_avatar_url( $url ) || ! \function_exists( 'wp_safe_remote_get' ) ) {
			return false;
		}
		if ( ! self::$dir_ensured ) {
			self::$dir_ensured = true;
			self::setup_cache_dir();
		}
		$dir = dirname( $dest );
		if ( ( ! file_exists( $dir ) && ! wp_mkdir_p( $dir ) ) || ! wpavatar_is_writable_directory( $dir ) ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Exclusive create is required for the cache lock.
		$lock = @fopen( $dest . '.lock', 'x' );
		if ( false === $lock ) {
			return false;
		}

		$tmp = '';
		try {
			$response = wp_safe_remote_get(
				$url,
				array(
					'timeout'             => wpavatar_sanitize_timeout( wpavatar_get_option( 'wpavatar_timeout', 5 ) ),
					'redirection'         => 2,
					'limit_response_size' => 2 * MB_IN_BYTES,
					'user-agent'          => 'WPAvatar/' . WPAVATAR_VERSION . '; ' . home_url(),
				)
			);

			if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				return false;
			}

			$image = wp_remote_retrieve_body( $response );
			if ( empty( $image ) || strlen( $image ) > 2 * MB_IN_BYTES ) {
				return false;
			}

			$image_info = function_exists( 'getimagesizefromstring' ) ? @getimagesizefromstring( $image ) : false;
			$mime       = is_array( $image_info ) ? $image_info['mime'] : '';
			if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ), true ) ) {
				return false;
			}

			$tmp = tempnam( $dir, 'wpavatar-' );
			if ( false === $tmp || false === file_put_contents( $tmp, $image, LOCK_EX ) ) {
				return false;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod,WordPress.PHP.NoSilencedErrors.Discouraged -- The published cache file must be readable when PHP-FPM and the web server use different users.
			if ( ! @chmod( $tmp, 0644 ) ) {
				return false;
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic cache publication avoids partial avatar responses.
			if ( ! @rename( $tmp, $dest ) ) {
				return false;
			}
			$tmp = '';
			self::invalidate_stats_cache( is_multisite() );
			return true;
		} finally {
			if ( $tmp && file_exists( $tmp ) ) {
				wp_delete_file( $tmp );
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closes the exclusive native lock handle.
			fclose( $lock );
			wp_delete_file( $dest . '.lock' );
		}
	}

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

		self::invalidate_stats_cache( is_multisite() );
	}

	public static function schedule_purge() {
		if ( ! wp_next_scheduled( 'wpavatar_purge_cache' ) ) {
			wp_schedule_event( time(), 'daily', 'wpavatar_purge_cache' );
		}
	}
}
