<?php
/**
 * Marketing / Community Avatar Wall shortcodes for WPAvatar.
 *
 * Styles are emitted lazily in wp_footer ONLY when a marketing shortcode
 * actually renders on the current request.
 *
 * @package WPAvatar
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

/**
 * Community avatar wall shortcodes.
 */
class Marketing {

	/**
	 * Whether a marketing shortcode rendered on this request.
	 *
	 * @var bool
	 */
	private static $styles_needed = false;

	/**
	 * Whether marketing styles have already been printed on this request.
	 *
	 * @var bool
	 */
	private static $styles_printed = false;

	/**
	 * Register marketing shortcodes and lazy footer style output.
	 */
	public static function init() {
		add_shortcode( 'wpavatar_latest_commenters', array( __CLASS__, 'render_latest_commenters' ) );
		add_shortcode( 'wpavatar_latest_users', array( __CLASS__, 'render_latest_users' ) );
		add_shortcode( 'wpavatar_random_users', array( __CLASS__, 'render_random_users' ) );
		add_shortcode( 'wpavatar_author', array( __CLASS__, 'render_author_avatar' ) );

		add_action( 'wp_footer', array( __CLASS__, 'maybe_print_frontend_styles' ), 20 );
	}

	/**
	 * Reset lazy-style flags for unit tests.
	 *
	 * @internal
	 */
	public static function reset_for_tests() {
		self::$styles_needed  = false;
		self::$styles_printed = false;
	}

	/**
	 * Mark marketing styles as needed for the current page.
	 */
	public static function mark_styles_needed() {
		self::$styles_needed = true;
	}

	/**
	 * Print frontend styles only if a marketing wall shortcode was rendered.
	 */
	public static function maybe_print_frontend_styles() {
		if ( ! self::$styles_needed || self::$styles_printed ) {
			return;
		}
		self::$styles_printed = true;
		self::add_frontend_styles();
	}

	/**
	 * Echo compact frontend styles for community avatar wall shortcodes.
	 */
	public static function add_frontend_styles() {
		echo '<style id="wpavatar-marketing-css">'
			. '.wpavatar-latest-commenters{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:center}'
			. '.wpavatar-latest-commenters .comment-avatar{display:flex;flex-direction:column;align-items:center;text-align:center}'
			. '.wpavatar-latest-commenters .comment-avatar a{display:inline-block;overflow:hidden;margin-left:-15px}'
			. '.wpavatar-latest-commenters .comment-avatar:first-child a{margin-left:0}'
			. '.wpavatar-latest-commenters .comment-avatar img{border-radius:50%;width:auto;display:inline-block;overflow:hidden;box-shadow:0 1px 0 1px rgba(0,0,0,.1);border:3px solid rgb(255 255 255);position:relative}'
			. '.wpavatar-latest-commenters .comment-avatar img:hover{border:3px solid currentColor;z-index:10}'
			. '.wpavatar-latest-commenters .comment-author-name{font-size:12px;margin-top:5px;display:block;max-width:90px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
			. '.wpavatar-latest-users,.wpavatar-random-users{display:flex;flex-wrap:wrap;gap:15px;justify-content:center}'
			. '.wpavatar-latest-user,.wpavatar-random-user{display:flex;flex-direction:column;align-items:center;text-align:center;width:80px}'
			. '.wpavatar-latest-user img,.wpavatar-random-user img{border-radius:50%;margin-bottom:5px;box-shadow:0 1px 3px rgba(0,0,0,.1)}'
			. '.wpavatar-latest-user-name,.wpavatar-random-user-name{font-size:12px;line-height:1.3;margin-top:5px;word-break:break-word;max-width:100%;overflow:hidden;text-overflow:ellipsis}'
			. '</style>';
	}

	/**
	 * Render latest commenters avatar strip.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_latest_commenters( $atts ) {
		self::mark_styles_needed();

		$default_count = wpavatar_get_option( 'wpavatar_commenters_count', 15 );
		$default_size  = wpavatar_get_option( 'wpavatar_commenters_size', 45 );

		$atts = shortcode_atts(
			array(
				'size'       => $default_size,
				'number'     => $default_count,
				'show_names' => 'false',
			),
			$atts,
			'wpavatar_latest_commenters'
		);

		$atts['number'] = wpavatar_sanitize_marketing_count( $atts['number'] );
		$atts['size']   = wpavatar_sanitize_marketing_size( $atts['size'] );

		$comments = get_comments(
			array(
				'number' => $atts['number'] * 3,
				'status' => 'approve',
			)
		);

		if ( empty( $comments ) ) {
			return '<div class="wpavatar-latest-commenters">' . esc_html( __( '还没有评论用户头像', 'wpavatar' ) ) . '</div>';
		}

		$seen_emails = array();
		$output      = '<div class="wpavatar-latest-commenters">';

		foreach ( $comments as $comment ) {
			$comment_email = $comment->comment_author_email;
			if ( in_array( $comment_email, $seen_emails, true ) || empty( $comment_email ) ) {
				continue;
			}

			$comment_link      = get_comment_link( $comment );
			$avatar_with_link  = '<a href="' . esc_url( $comment_link ) . '" title="' . esc_attr( $comment->comment_author ) . '">';
			$avatar_with_link .= get_avatar( $comment, $atts['size'], '', $comment->comment_author );
			$avatar_with_link .= '</a>';

			$output .= '<div class="comment-avatar">';
			$output .= $avatar_with_link;
			if ( 'true' === $atts['show_names'] ) {
				$output .= '<span class="comment-author-name">' . esc_html( $comment->comment_author ) . '</span>';
			}
			$output .= '</div>';

			$seen_emails[] = $comment_email;
			if ( count( $seen_emails ) >= $atts['number'] ) {
				break;
			}
		}

		$output .= '</div>';
		return $output;
	}

	/**
	 * Render latest registered users avatar grid.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_latest_users( $atts ) {
		self::mark_styles_needed();

		$default_count = wpavatar_get_option( 'wpavatar_users_count', 15 );
		$default_size  = wpavatar_get_option( 'wpavatar_users_size', 40 );

		$atts = shortcode_atts(
			array(
				'number'     => $default_count,
				'size'       => $default_size,
				'show_names' => 'true',
			),
			$atts
		);

		$atts['number'] = wpavatar_sanitize_marketing_count( $atts['number'] );
		$atts['size']   = wpavatar_sanitize_marketing_size( $atts['size'] );

		$users = get_users(
			array(
				'orderby' => 'registered',
				'order'   => 'DESC',
				'number'  => $atts['number'],
			)
		);

		if ( empty( $users ) ) {
			return '<div class="wpavatar-latest-users">' . esc_html( __( '还没有注册用户', 'wpavatar' ) ) . '</div>';
		}

		$output = '<div class="wpavatar-latest-users">';
		foreach ( $users as $user ) {
			$output .= '<div class="wpavatar-latest-user">';
			$output .= get_avatar( $user->ID, $atts['size'], '', $user->display_name );
			if ( 'true' === $atts['show_names'] ) {
				$output .= '<div class="wpavatar-latest-user-name">' . esc_html( $user->display_name ) . '</div>';
			}
			$output .= '</div>';
		}
		$output .= '</div>';

		return $output;
	}

	/**
	 * Render random registered users avatar grid.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_random_users( $atts ) {
		self::mark_styles_needed();

		$default_count = wpavatar_get_option( 'wpavatar_users_count', 15 );
		$default_size  = wpavatar_get_option( 'wpavatar_users_size', 40 );

		$atts = shortcode_atts(
			array(
				'number'     => $default_count,
				'size'       => $default_size,
				'show_names' => 'true',
			),
			$atts
		);

		$atts['number'] = wpavatar_sanitize_marketing_count( $atts['number'] );
		$atts['size']   = wpavatar_sanitize_marketing_size( $atts['size'] );

		$users = get_users(
			array(
				'orderby' => 'registered',
				'order'   => 'DESC',
				'number'  => $atts['number'] * 2,
			)
		);

		if ( empty( $users ) ) {
			return '<div class="wpavatar-random-users">' . esc_html( __( '还没有注册用户', 'wpavatar' ) ) . '</div>';
		}

		shuffle( $users );
		$users = array_slice( $users, 0, intval( $atts['number'] ) );

		$output = '<div class="wpavatar-random-users">';
		foreach ( $users as $user ) {
			$output .= '<div class="wpavatar-random-user">';
			$output .= get_avatar( $user->ID, $atts['size'], '', $user->display_name );
			if ( 'true' === $atts['show_names'] ) {
				$output .= '<div class="wpavatar-random-user-name">' . esc_html( $user->display_name ) . '</div>';
			}
			$output .= '</div>';
		}
		$output .= '</div>';

		return $output;
	}

	/**
	 * Render current post author avatar.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_author_avatar( $atts ) {
		$atts = shortcode_atts(
			array(
				'size' => '96',
			),
			$atts
		);

		$atts['size'] = wpavatar_sanitize_avatar_size( $atts['size'] );

		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return '';
		}

		$author_id = get_post_field( 'post_author', $post_id );
		if ( ! $author_id ) {
			return '';
		}

		return get_avatar( $author_id, $atts['size'] );
	}

	/**
	 * Generate preview markup for distinct commenters and recent users (kept for compatibility & unit tests).
	 *
	 * @param string $shape Avatar shape.
	 * @param int    $size  Avatar size.
	 * @param int    $count Max items.
	 * @return string
	 */
	public static function generate_preview( $shape = 'square', $size = 96, $count = 6 ) {
		$count = wpavatar_sanitize_marketing_count( $count );
		$size  = wpavatar_sanitize_marketing_size( $size );
		$shape = wpavatar_sanitize_shortcode_shape( $shape );

		$commenters      = array();
		$commenter_count = 0;
		$seen            = array();
		$offset          = 0;
		$batch_size      = min( 100, max( 20, $count * 3 ) );
		$scan_limit      = 500;

		while ( $commenter_count < $count && $offset < $scan_limit ) {
			$number   = min( $batch_size, $scan_limit - $offset );
			$comments = get_comments(
				array(
					'number'  => $number,
					'offset'  => $offset,
					'status'  => 'approve',
					'orderby' => 'comment_date_gmt',
					'order'   => 'DESC',
				)
			);

			foreach ( $comments as $comment ) {
				$email = strtolower( trim( $comment->comment_author_email ) );
				if ( ! $email || isset( $seen[ $email ] ) ) {
					continue;
				}
				$seen[ $email ] = true;
				$commenters[]   = $comment;
				++$commenter_count;
				if ( $commenter_count >= $count ) {
					break;
				}
			}

			$fetched = count( $comments );
			$offset += $fetched;
			if ( $fetched < $number ) {
				break;
			}
		}

		$shape_cls = 'avatar-' . $shape;
		$output    = '<div class="wpavatar-preview-grid">';

		if ( ! empty( $commenters ) ) {
			$output .= '<div class="preview-section">';
			$output .= '<h4>' . esc_html( __( '最近评论者预览', 'wpavatar' ) ) . '</h4>';
			$output .= '<div class="wpavatar-preview-commenters">';

			foreach ( $commenters as $commenter ) {
				if ( empty( $commenter->comment_author_email ) ) {
					continue;
				}
				$output     .= '<div class="preview-item">';
				$avatar_args = array(
					'class' => 'preview-avatar ' . $shape_cls,
					'size'  => $size,
				);
				$output     .= get_avatar( $commenter->comment_author_email, $size, '', $commenter->comment_author, $avatar_args );
				$output     .= '</div>';
			}

			$output .= '</div></div>';
		}

		$recent_users = get_users(
			array(
				'orderby' => 'registered',
				'order'   => 'DESC',
				'number'  => $count,
			)
		);

		if ( ! empty( $recent_users ) ) {
			$output .= '<div class="preview-section">';
			$output .= '<h4>' . esc_html( __( '最新用户预览', 'wpavatar' ) ) . '</h4>';
			$output .= '<div class="wpavatar-preview-users">';

			foreach ( $recent_users as $user ) {
				$output     .= '<div class="preview-item">';
				$avatar_args = array(
					'class' => 'preview-avatar ' . $shape_cls,
					'size'  => $size,
				);
				$output     .= get_avatar( $user->ID, $size, '', $user->display_name, $avatar_args );
				$output     .= '<span class="preview-name">' . esc_html( $user->display_name ) . '</span>';
				$output     .= '</div>';
			}

			$output .= '</div></div>';
		}

		$output .= '</div>';
		return $output;
	}
}
