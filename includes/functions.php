<?php
/**
 * Shared validation helpers for WPAvatar settings and cache operations.
 *
 * @package WPAvatar
 */

defined( 'ABSPATH' ) || exit;


/**
 * Check that a path resolves inside wp-content.
 *
 * For a path that does not exist yet, the nearest existing parent is resolved.
 * This rejects cache paths that traverse a symbolic link outside wp-content.
 *
 * @param string $path Path to validate.
 * @return bool
 * @phpstan-impure Reads live filesystem state, which can change between calls.
 */
function wpavatar_is_path_within_content( $path ) {
	$content_real = realpath( WP_CONTENT_DIR );
	if ( false === $content_real ) {
		return false;
	}

	$probe = wp_normalize_path( untrailingslashit( $path ) );
	while ( ! file_exists( $probe ) && dirname( $probe ) !== $probe ) {
		$probe = dirname( $probe );
	}

	$probe_real = realpath( $probe );
	if ( false === $probe_real ) {
		return false;
	}

	$content_real = wp_normalize_path( untrailingslashit( $content_real ) );
	$probe_real   = wp_normalize_path( untrailingslashit( $probe_real ) );

	return $probe_real === $content_real || 0 === strpos( $probe_real . '/', $content_real . '/' );
}


/**
 * Check whether a cache directory is writable.
 *
 * WP_Filesystem does not expose a side-effect-free writability probe and may
 * require credentials, so runtime cache checks use the native predicate.
 *
 * @param string $path Directory path.
 * @return bool
 */
function wpavatar_is_writable_directory( $path ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Read-only capability probe; WP_Filesystem has no equivalent.
	return wpavatar_is_path_within_content( $path ) && is_dir( $path ) && is_writable( $path );
}

function wpavatar_add_settings_error( $setting, $code, $message ) {
	if ( function_exists( 'add_settings_error' ) ) {
		add_settings_error( $setting, $code, $message );
	}
}

function wpavatar_sanitize_option_value( $name, $value ) {
	$callbacks = array(
		'wpavatar_enable_cravatar'    => 'rest_sanitize_boolean',
		'wpavatar_cdn_type'           => 'wpavatar_sanitize_cdn_type',
		'wpavatar_cravatar_route'     => 'wpavatar_sanitize_cravatar_route',
		'wpavatar_third_party_mirror' => 'wpavatar_sanitize_third_party_mirror',
		'wpavatar_custom_cdn'         => 'wpavatar_sanitize_custom_cdn',
		'wpavatar_timeout'            => 'wpavatar_sanitize_timeout',
		'wpavatar_enable_cache'       => 'rest_sanitize_boolean',
		'wpavatar_cache_path'         => 'wpavatar_sanitize_cache_path',
		'wpavatar_cache_expire'       => 'wpavatar_sanitize_cache_expire',
		'wpavatar_seo_alt'            => 'sanitize_text_field',
		'wpavatar_fallback_mode'      => 'rest_sanitize_boolean',
		'wpavatar_fallback_avatar'    => 'wpavatar_sanitize_fallback_avatar',
		'wpavatar_shortcode_size'     => 'wpavatar_sanitize_avatar_size',
		'wpavatar_shortcode_class'    => 'wpavatar_sanitize_shortcode_class',
		'wpavatar_shortcode_shape'    => 'wpavatar_sanitize_shortcode_shape',
		'wpavatar_commenters_count'   => 'wpavatar_sanitize_marketing_count',
		'wpavatar_commenters_size'    => 'wpavatar_sanitize_marketing_size',
		'wpavatar_users_count'        => 'wpavatar_sanitize_marketing_count',
		'wpavatar_users_size'         => 'wpavatar_sanitize_marketing_size',
	);

	return isset( $callbacks[ $name ] ) ? call_user_func( $callbacks[ $name ], $value ) : null;
}
function wpavatar_sanitize_cdn_type( $value ) {
	$value = sanitize_key( (string) $value );
	if ( 'custom' === $value ) {
		return 'custom';
	}
	return 'cravatar_route';
}

function wpavatar_sanitize_cravatar_route( $value ) {
	$value   = strtolower( trim( sanitize_text_field( (string) $value ) ) );
	$allowed = array( 'cravatar.com', 'cn.cravatar.com', 'hk.cravatar.com', 'en.cravatar.com' );
	return in_array( $value, $allowed, true ) ? $value : 'cravatar.com';
}

function wpavatar_sanitize_third_party_mirror( $value ) {
	unset( $value );
	return '';
}

function wpavatar_sanitize_custom_cdn( $value ) {
	$value = strtolower( rtrim( trim( sanitize_text_field( $value ) ), '.' ) );
	if ( '' === $value ) {
		return '';
	}

	$parts = wp_parse_url( 'https://' . $value );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) || $parts['host'] !== $value || isset( $parts['port'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['path'] ) || isset( $parts['query'] ) || isset( $parts['fragment'] ) ) {
		wpavatar_add_settings_error( 'wpavatar_basic', 'invalid_custom_cdn', __( '自定义 CDN 必须是单独的 HTTPS 主机名，不能包含协议、端口或路径。', 'wpavatar' ) );
		return '';
	}

	if ( filter_var( $value, FILTER_VALIDATE_IP ) ) {
		if ( ! filter_var( $value, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			wpavatar_add_settings_error( 'wpavatar_basic', 'unsafe_custom_cdn', __( '自定义 CDN 不能使用内网或保留 IP 地址。', 'wpavatar' ) );
			return '';
		}
		return $value;
	}

	if ( ! preg_match( '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $value ) ) {
		wpavatar_add_settings_error( 'wpavatar_basic', 'invalid_custom_cdn', __( '自定义 CDN 主机名无效。', 'wpavatar' ) );
		return '';
	}

	return $value;
}

/**
 * Detect whether a dependent field was omitted during single-site options.php delivery save
 * (for example, when its parent switch disabled the control via data-wenpai-depends-mode="disable").
 *
 * @param string $option_name Registered option key.
 * @return bool
 */
function wpavatar_is_omitted_delivery_post_field( $option_name ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only key presence check during Settings API sanitization after options.php nonce verification.
	if ( empty( $_POST['option_page'] ) || 'wpavatar_delivery' !== sanitize_key( wp_unslash( (string) $_POST['option_page'] ) ) ) {
		return false;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Key existence check only.
	return ! array_key_exists( $option_name, $_POST );
}

/**
 * Read the previously persisted value of an option (safe in standalone test environments).
 *
 * @param string $option_name Option key.
 * @param mixed  $default     Default fallback.
 * @return mixed
 */
function wpavatar_read_existing_option( $option_name, $default ) {
	if ( function_exists( 'get_option' ) ) {
		return get_option( $option_name, $default );
	}
	return $default;
}

function wpavatar_sanitize_timeout( $value ) {
	if ( null === $value || wpavatar_is_omitted_delivery_post_field( 'wpavatar_timeout' ) ) {
		$existing = wpavatar_read_existing_option( 'wpavatar_timeout', 5 );
		$value    = is_numeric( $existing ) ? $existing : 5;
	}
	return max( 1, min( 30, absint( $value ) ) );
}

function wpavatar_sanitize_cache_expire( $value ) {
	if ( null === $value || wpavatar_is_omitted_delivery_post_field( 'wpavatar_cache_expire' ) ) {
		$existing = wpavatar_read_existing_option( 'wpavatar_cache_expire', 7 );
		$value    = is_numeric( $existing ) ? $existing : 7;
	}
	return max( 1, min( 30, absint( $value ) ) );
}

function wpavatar_sanitize_avatar_size( $value ) {
	return max( 16, min( 512, absint( $value ) ) );
}

function wpavatar_sanitize_marketing_count( $value ) {
	return max( 1, min( 50, absint( $value ) ) );
}

function wpavatar_sanitize_marketing_size( $value ) {
	return max( 20, min( 150, absint( $value ) ) );
}

function wpavatar_sanitize_shortcode_shape( $value ) {
	$value = sanitize_key( $value );
	return in_array( $value, array( 'square', 'rounded', 'circle' ), true ) ? $value : 'square';
}

function wpavatar_sanitize_shortcode_class( $value ) {
	$classes = preg_split( '/\\s+/', trim( sanitize_text_field( $value ) ) );
	$classes = array_filter( array_map( 'sanitize_html_class', $classes ) );
	return $classes ? implode( ' ', array_unique( $classes ) ) : 'wpavatar';
}

function wpavatar_sanitize_fallback_avatar( $value ) {
	if ( null === $value || wpavatar_is_omitted_delivery_post_field( 'wpavatar_fallback_avatar' ) ) {
		$existing = wpavatar_read_existing_option( 'wpavatar_fallback_avatar', 'default' );
		$value    = is_scalar( $existing ) ? (string) $existing : 'default';
	}
	$value = sanitize_key( (string) $value );
	return array_key_exists( $value, \WPAvatar\Cravatar::get_local_avatars() ) ? $value : 'default';
}

function wpavatar_sanitize_cache_path( $value ) {
	if ( null === $value || wpavatar_is_omitted_delivery_post_field( 'wpavatar_cache_path' ) ) {
		$existing = wpavatar_read_existing_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR );
		$value    = is_scalar( $existing ) && '' !== trim( (string) $existing ) ? (string) $existing : WPAVATAR_CACHE_DIR;
	}
	$value = sanitize_text_field( (string) $value );
	if ( '' === trim( $value ) ) {
		return trailingslashit( WPAVATAR_CACHE_DIR );
	}

	if ( ! preg_match( '~^(?:/|\\\\|[a-zA-Z]:)~', $value ) ) {
		$rel   = preg_replace( '#^wp-content/#i', '', ltrim( $value, '/\\\\' ) );
		$value = trailingslashit( WP_CONTENT_DIR ) . ltrim( (string) $rel, '/\\\\' );
	}

	$value       = wp_normalize_path( untrailingslashit( $value ) );
	$content_dir = wp_normalize_path( untrailingslashit( WP_CONTENT_DIR ) );
	if ( preg_match( '#(?:^|/)\.\.(?:/|$)#', $value ) || 0 !== strpos( $value . '/', $content_dir . '/' ) ) {
		wpavatar_add_settings_error( 'wpavatar_cache', 'unsafe_cache_path', __( '缓存目录必须位于 wp-content 目录内。', 'wpavatar' ) );
		return trailingslashit( WPAVATAR_CACHE_DIR );
	}

	$forbidden_roots = array(
		$content_dir,
		$content_dir . '/uploads',
		$content_dir . '/themes',
		$content_dir . '/plugins',
		$content_dir . '/mu-plugins',
		$content_dir . '/languages',
		$content_dir . '/upgrade',
	);
	if ( function_exists( 'wp_upload_dir' ) ) {
		$upload_dir = wp_upload_dir();
		if ( is_array( $upload_dir ) && ! empty( $upload_dir['basedir'] ) ) {
			$forbidden_roots[] = wp_normalize_path( untrailingslashit( (string) $upload_dir['basedir'] ) );
		}
	}
	if ( in_array( $value, $forbidden_roots, true ) ) {
		wpavatar_add_settings_error( 'wpavatar_cache', 'unsafe_cache_root', __( '缓存目录不能直接设为 wp-content、uploads、themes 或 plugins 根目录，请使用独立子目录。', 'wpavatar' ) );
		return trailingslashit( WPAVATAR_CACHE_DIR );
	}

	if ( ! wpavatar_is_path_within_content( $value ) ) {
		wpavatar_add_settings_error( 'wpavatar_cache', 'unsafe_cache_symlink', __( '缓存目录不能通过符号链接指向 wp-content 之外。', 'wpavatar' ) );
		return trailingslashit( WPAVATAR_CACHE_DIR );
	}

	return trailingslashit( $value );
}

function wpavatar_get_cache_base_dir() {
	return wpavatar_sanitize_cache_path( wpavatar_get_option( 'wpavatar_cache_path', WPAVATAR_CACHE_DIR ) );
}

function wpavatar_get_cdn_domain() {
	$type = wpavatar_sanitize_cdn_type( wpavatar_get_option( 'wpavatar_cdn_type', 'cravatar_route' ) );
	if ( 'custom' === $type ) {
		$custom = wpavatar_sanitize_custom_cdn( wpavatar_get_option( 'wpavatar_custom_cdn', '' ) );
		return $custom ? $custom : 'cravatar.com';
	}
	return wpavatar_sanitize_cravatar_route( wpavatar_get_option( 'wpavatar_cravatar_route', 'cravatar.com' ) );
}

/**
 * Format a cache path relative to wp-content so UI notices never leak server filesystem roots.
 *
 * @param string $path Absolute or relative cache path.
 * @return string
 */
function wpavatar_get_relative_cache_dir( $path = '' ) {
	if ( '' === trim( (string) $path ) ) {
		$path = wpavatar_get_cache_base_dir();
	}
	$norm_path    = wp_normalize_path( untrailingslashit( (string) $path ) );
	$norm_content = wp_normalize_path( untrailingslashit( WP_CONTENT_DIR ) );

	if ( $norm_path === $norm_content ) {
		return 'wp-content';
	}
	if ( 0 === strpos( $norm_path . '/', $norm_content . '/' ) ) {
		$rel = ltrim( substr( $norm_path, strlen( $norm_content ) ), '/' );
		return 'wp-content/' . $rel;
	}
	return 'wp-content/uploads/cravatar';
}

/**
 * Split byte count into numeric value and unit for compact metric tiles.
 *
 * @param int $bytes Byte count.
 * @return array{value: string, unit: string, formatted: string}
 */
function wpavatar_format_size_parts( $bytes ) {
	$bytes = max( 0, (int) $bytes );
	if ( $bytes < 1024 ) {
		return array(
			'value'     => (string) $bytes,
			'unit'      => 'B',
			'formatted' => $bytes . ' B',
		);
	}
	if ( $bytes < 1048576 ) {
		$val = number_format( $bytes / 1024, 1, '.', '' );
		return array(
			'value'     => $val,
			'unit'      => 'KB',
			'formatted' => $val . ' KB',
		);
	}
	if ( $bytes < 1073741824 ) {
		$val = number_format( $bytes / 1048576, 1, '.', '' );
		return array(
			'value'     => $val,
			'unit'      => 'MB',
			'formatted' => $val . ' MB',
		);
	}
	$val = number_format( $bytes / 1073741824, 2, '.', '' );
	return array(
		'value'     => $val,
		'unit'      => 'GB',
		'formatted' => $val . ' GB',
	);
}

function wpavatar_is_allowed_avatar_url( $url ) {
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || 'https' !== strtolower( $parts['scheme'] ?? '' ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
		return false;
	}

	$host    = strtolower( rtrim( $parts['host'], '.' ) );
	$allowed = array_merge( \WPAvatar\Cravatar::$gravatar_domains, array( wpavatar_get_cdn_domain() ) );
	return in_array( $host, array_map( 'strtolower', $allowed ), true );
}
