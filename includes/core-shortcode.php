<?php
namespace WPAvatar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Shortcode {
	public static function init() {
		add_shortcode( 'wpavatar', array( __CLASS__, 'render_avatar' ) );
		add_shortcode( 'wpavatar_username', array( __CLASS__, 'render_username' ) );
		add_filter( 'walker_nav_menu_start_el', array( __CLASS__, 'menu_item_replace' ), 10, 4 );
	}

	public static function render_avatar( $atts ) {
		$default_size  = wpavatar_get_option( 'wpavatar_shortcode_size', 96 );
		$default_class = wpavatar_get_option( 'wpavatar_shortcode_class', 'wpavatar' );
		$default_shape = wpavatar_get_option( 'wpavatar_shortcode_shape', 'square' );

		$atts = shortcode_atts(
			array(
				'size'    => $default_size,
				'user_id' => get_current_user_id(),
				'class'   => $default_class,
				'email'   => '',
				'shape'   => $default_shape,
				'title'   => '',
			),
			$atts
		);

		if ( empty( $atts['user_id'] ) && empty( $atts['email'] ) ) {
			$atts['user_id'] = get_current_user_id();
		}

		$classes = array( $atts['class'] );

		if ( $atts['shape'] === 'circle' ) {
			$classes[] = 'avatar-circle';
			$style     = 'style="border-radius: 50%; overflow: hidden;"';
		} elseif ( $atts['shape'] === 'rounded' ) {
			$classes[] = 'avatar-rounded';
			$style     = 'style="border-radius: 8px; overflow: hidden;"';
		} else {
			$classes[] = 'avatar-square';
			$style     = '';
		}

		$avatar_args = array(
			'class'      => implode( ' ', $classes ),
			'size'       => intval( $atts['size'] ),
			'extra_attr' => $style,
		);

		if ( ! empty( $atts['title'] ) ) {
			$avatar_args['extra_attr'] .= ' title="' . esc_attr( $atts['title'] ) . '"';
		}

		ob_start();
		if ( ! empty( $atts['email'] ) ) {
			echo get_avatar( $atts['email'], intval( $atts['size'] ), 'default', '', $avatar_args );
		} else {
			echo get_avatar( $atts['user_id'], intval( $atts['size'] ), 'default', '', $avatar_args );
		}
		return ob_get_clean();
	}

	public static function render_username( $atts ) {
		$atts = shortcode_atts(
			array(
				'user_id' => get_current_user_id(),
				'before'  => '',
				'after'   => '',
			),
			$atts
		);

		if ( ! empty( $atts['user_id'] ) ) {
			$user = get_user_by( 'id', $atts['user_id'] );
		} else {
			$user = wp_get_current_user();
		}

		// 检查用户是否已登录且有显示名称，如果没有则返回空字符串
		if ( ! $user || ! $user->ID || empty( $user->display_name ) ) {
			return '';
		}

		return wp_kses_post( $atts['before'] ) . esc_html( $user->display_name ) . wp_kses_post( $atts['after'] );
	}

	public static function menu_item_replace( $item_output, $item, $depth, $args ) {
		if ( strpos( $item_output, '{wpavatar}' ) !== false ) {
			$item_output = str_replace( '{wpavatar}', do_shortcode( '[wpavatar shape="circle" size="32"]' ), $item_output );
		}
		if ( strpos( $item_output, '{wpavatar_username}' ) !== false ) {
			$item_output = str_replace( '{wpavatar_username}', do_shortcode( '[wpavatar_username]' ), $item_output );
		}
		return $item_output;
	}

	public static function generate_preview( $user_id = 0, $shape = 'square', $size = 96 ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}

		$atts = array(
			'user_id' => $user_id,
			'shape'   => $shape,
			'size'    => $size,
			'class'   => 'wpavatar-preview',
		);

		return self::render_avatar( $atts );
	}
}
