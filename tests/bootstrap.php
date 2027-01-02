<?php
define( 'ABSPATH', __DIR__ . '/' );
define( 'WP_CONTENT_DIR', sys_get_temp_dir() . '/wpavatar-tests/wp-content' );
if ( ! is_dir( WP_CONTENT_DIR ) ) {
	mkdir( WP_CONTENT_DIR, 0777, true );
}
define( 'WPAVATAR_CACHE_DIR', WP_CONTENT_DIR . '/uploads/cravatar' );
define( 'WPAVATAR_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'WPAVATAR_PLUGIN_URL', 'https://example.test/wp-content/plugins/wpavatar/' );
define( 'WPAVATAR_VERSION', '1.9.7' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'MB_IN_BYTES', 1048576 );
$GLOBALS['wpavatar_test_options'] = array();
$GLOBALS['wpavatar_settings_errors'] = array();
function __( $text, $domain = null ) { return $text; }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_html_class( $value ) { return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $value ); }
function absint( $value ) { return abs( (int) $value ); }
function rest_sanitize_boolean( $value ) { return filter_var( $value, FILTER_VALIDATE_BOOLEAN ); }
function wp_parse_url( $url ) { return parse_url( $url ); }
function wp_normalize_path( $path ) { return str_replace( '\\', '/', $path ); }
function trailingslashit( $path ) { return rtrim( $path, '/\\' ) . '/'; }
function untrailingslashit( $path ) { return rtrim( $path, '/\\' ); }
function add_settings_error( $setting, $code, $message ) { $GLOBALS['wpavatar_settings_errors'][] = compact( 'setting', 'code', 'message' ); }
function wpavatar_get_option( $name, $default = false ) { return array_key_exists( $name, $GLOBALS['wpavatar_test_options'] ) ? $GLOBALS['wpavatar_test_options'][ $name ] : $default; }
function is_multisite() { return false; }
function get_current_blog_id() { return 1; }
function wp_mkdir_p( $path ) { return is_dir( $path ) || mkdir( $path, 0777, true ); }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $value ) { return filter_var( $value, FILTER_SANITIZE_URL ); }
function content_url( $path = '' ) { return 'https://example.test/wp-content' . $path; }
function wp_kses_post( $value ) { return (string) $value; }
function shortcode_atts( $pairs, $atts, $shortcode = '' ) { return array_merge( $pairs, (array) $atts ); }
function get_current_user_id() { return 0; }
function wp_get_current_user() { return (object) array( 'ID' => 0, 'display_name' => '' ); }
function is_email( $value ) { return false !== filter_var( $value, FILTER_VALIDATE_EMAIL ); }
function get_user_by( $field, $value ) { return $GLOBALS['wpavatar_test_user'] ?? false; }
function get_option( $name, $default = false ) { return array_key_exists( $name, $GLOBALS['wpavatar_test_options'] ) ? $GLOBALS['wpavatar_test_options'][ $name ] : $default; }
function get_comments( $args = array() ) {
 return isset( $GLOBALS['wpavatar_get_comments'] ) ? ( $GLOBALS['wpavatar_get_comments'] )( $args ) : array();
}
function get_users( $args = array() ) { return array(); }
function get_avatar( $id_or_email, $size = 96, $default = '', $alt = '', $args = array() ) {
 return '[avatar:' . (string) $id_or_email . ']';
}
if ( ! function_exists( 'get_avatar_url' ) ) {
 function get_avatar_url( $id_or_email, $args = array() ) {
  $size = isset( $args['size'] ) ? (int) $args['size'] : 96;
  $hash = hash( 'sha256', strtolower( trim( (string) $id_or_email ) ) );
  return 'https://cravatar.com/avatar/' . $hash . '?s=' . $size . '&d=mm';
 }
}
if ( ! function_exists( 'get_comment' ) ) {
 function get_comment( $comment_id ) {
  return $GLOBALS['wpavatar_test_comments_by_id'][ $comment_id ] ?? null;
 }
}
if ( ! function_exists( 'wp_delete_file' ) ) {
 function wp_delete_file( $file ) {
  if ( is_string( $file ) && file_exists( $file ) ) {
   @unlink( $file );
  }
 }
}
if ( ! function_exists( 'get_transient' ) ) {
 function get_transient( $key ) {
  return $GLOBALS['wpavatar_test_transients'][ $key ] ?? false;
 }
}
if ( ! function_exists( 'set_transient' ) ) {
 function set_transient( $key, $value, $expiration = 0 ) {
  unset( $expiration );
  $GLOBALS['wpavatar_test_transients'][ $key ] = $value;
  return true;
 }
}
if ( ! function_exists( 'delete_transient' ) ) {
 function delete_transient( $key ) {
  unset( $GLOBALS['wpavatar_test_transients'][ $key ] );
  return true;
 }
}
if ( ! function_exists( 'wp_schedule_single_event' ) ) {
 function wp_schedule_single_event( $timestamp, $hook, $args = array() ) {
  $GLOBALS['wpavatar_test_scheduled'][ $hook ] = array( 'timestamp' => $timestamp, 'args' => $args );
  return true;
 }
}
if ( ! function_exists( 'wp_next_scheduled' ) ) {
 function wp_next_scheduled( $hook ) {
  return isset( $GLOBALS['wpavatar_test_scheduled'][ $hook ] ) ? $GLOBALS['wpavatar_test_scheduled'][ $hook ]['timestamp'] : false;
 }
}
if ( ! function_exists( 'home_url' ) ) {
 function home_url( $path = '' ) {
  return 'https://example.test' . $path;
 }
}
if ( ! function_exists( 'wp_safe_remote_get' ) ) {
 function wp_safe_remote_get( $url, $args = array() ) {
  $GLOBALS['wpavatar_test_http_calls'][] = array( 'url' => $url, 'args' => $args );
  if ( isset( $GLOBALS['wpavatar_test_http_handler'] ) && is_callable( $GLOBALS['wpavatar_test_http_handler'] ) ) {
   return ( $GLOBALS['wpavatar_test_http_handler'] )( $url, $args );
  }
  return array( 'response' => array( 'code' => 500 ), 'body' => '' );
 }
}
if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
 function wp_remote_retrieve_response_code( $response ) {
  return is_array( $response ) && isset( $response['response']['code'] ) ? (int) $response['response']['code'] : 0;
 }
}
if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
 function wp_remote_retrieve_body( $response ) {
  return is_array( $response ) && isset( $response['body'] ) ? (string) $response['body'] : '';
 }
}
if ( ! function_exists( 'is_wp_error' ) ) {
 function is_wp_error( $thing ) {
  return is_object( $thing ) && $thing instanceof WP_Error;
 }
}
require_once dirname( __DIR__ ) . '/includes/functions.php';
require_once dirname( __DIR__ ) . '/includes/core.php';
require_once dirname( __DIR__ ) . '/includes/marketing.php';
