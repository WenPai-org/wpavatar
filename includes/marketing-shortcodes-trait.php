<?php
namespace WPAvatar;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait MarketingShortcodesTrait {
	/**
	 * 添加前端样式
	 */
	public static function add_frontend_styles() {
		echo '
        <style>
        /* 最近评论者头像样式 */
        .wpavatar-latest-commenters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: center;
        }
        .wpavatar-latest-commenters .comment-avatar {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        .wpavatar-latest-commenters .comment-avatar a {
            display: inline-block;
            overflow: hidden;
            margin-left: -15px;
        }
        .wpavatar-latest-commenters .comment-avatar:first-child a {
            margin-left: 0;
        }
        .wpavatar-latest-commenters .comment-avatar img {
            border-radius: 50%;
            width: auto;
            display: inline-block;
            overflow: hidden;
            box-shadow: 0 1px 0 1px rgba(0, 0, 0, .1);
            border: 3px solid #FFF;
            position: relative;
        }
        .wpavatar-latest-commenters .comment-avatar img:hover {
            border: 3px solid #000;
            z-index: 10;
        }
        .wpavatar-latest-commenters .comment-author-name {
            font-size: 12px;
            margin-top: 5px;
            display: block;
            max-width: 90px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* 用户头像列表样式 */
        .wpavatar-latest-users,
        .wpavatar-random-users {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: center;
        }
        .wpavatar-latest-user,
        .wpavatar-random-user {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            width: 80px;
        }
        .wpavatar-latest-user img,
        .wpavatar-random-user img {
            border-radius: 50%;
            margin-bottom: 5px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        .wpavatar-latest-user-name,
        .wpavatar-random-user-name {
            font-size: 12px;
            line-height: 1.3;
            margin-top: 5px;
            word-break: break-word;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        </style>
        ';
	}

	/**
	 * 渲染最近评论者头像
	 */
	public static function render_latest_commenters( $atts ) {
		$default_count = wpavatar_get_option( 'wpavatar_commenters_count', 15 );
		$default_size  = wpavatar_get_option( 'wpavatar_commenters_size', 45 );

		$atts = shortcode_atts(
			array(
				'size'       => $default_size,
				'number'     => $default_count,
				'show_names' => 'false', // 新增参数，默认不显示评论者名称
			),
			$atts,
			'wpavatar_latest_commenters'
		);

		// 获取全部文章的最新评论，限制为指定的评论者数量
		$atts['number'] = wpavatar_sanitize_marketing_count( $atts['number'] );
		$atts['size']   = wpavatar_sanitize_marketing_size( $atts['size'] );

		$comments = get_comments(
			array(
				'number' => $atts['number'] * 3, // 获取更多评论以确保有足够不重复的评论者
				'status' => 'approve',
			)
		);

		if ( empty( $comments ) ) {
			return '<div class="wpavatar-latest-commenters">暂无评论用户头像</div>';
		}

		// 初始化一个数组用于存储已显示的评论者
		$seen_emails = array();
		$output      = '<div class="wpavatar-latest-commenters">';

		foreach ( $comments as $comment ) {
			// 检查评论者的电子邮件地址
			$comment_email = $comment->comment_author_email;

			// 如果该评论者已经显示过，则跳过
			if ( in_array( $comment_email, $seen_emails, true ) || empty( $comment_email ) ) {
				continue;
			}

			// 获取评论的链接
			$comment_link = get_comment_link( $comment );

			// 创建带链接的头像
			$avatar_with_link  = '<a href="' . esc_url( $comment_link ) . '" title="' . esc_attr( $comment->comment_author ) . '">';
			$avatar_with_link .= get_avatar( $comment, $atts['size'], '', $comment->comment_author );
			$avatar_with_link .= '</a>';

			// 添加头像到输出
			$output .= '<div class="comment-avatar">';
			$output .= $avatar_with_link;

			// 根据参数决定是否显示评论者名称
			if ( $atts['show_names'] === 'true' ) {
				$output .= '<span class="comment-author-name">' . esc_html( $comment->comment_author ) . '</span>';
			}

			$output .= '</div>';

			// 记录该评论者，防止重复显示
			$seen_emails[] = $comment_email;

			// 如果已经达到了显示数量限制，跳出循环
			if ( count( $seen_emails ) >= $atts['number'] ) {
				break;
			}
		}

		$output .= '</div>';

		return $output;
	}

	/**
	 * 渲染最新用户头像
	 */
	public static function render_latest_users( $atts ) {
		$default_count = wpavatar_get_option( 'wpavatar_users_count', 15 );
		$default_size  = wpavatar_get_option( 'wpavatar_users_size', 40 );

		$atts = shortcode_atts(
			array(
				'number'     => $default_count,
				'size'       => $default_size,
				'show_names' => 'true', // 新增参数，控制是否显示用户名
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
			return '<div class="wpavatar-latest-users">暂无用户</div>';
		}

		$output = '<div class="wpavatar-latest-users">';
		foreach ( $users as $user ) {
			$output .= '<div class="wpavatar-latest-user">';
			$output .= get_avatar( $user->ID, $atts['size'], '', $user->display_name );

			// 根据参数决定是否显示用户名
			if ( $atts['show_names'] === 'true' ) {
				$output .= '<div class="wpavatar-latest-user-name">' . esc_html( $user->display_name ) . '</div>';
			}

			$output .= '</div>';
		}
		$output .= '</div>';

		return $output;
	}

	/**
	 * 渲染随机用户头像
	 */
	public static function render_random_users( $atts ) {
		$default_count = wpavatar_get_option( 'wpavatar_users_count', 15 );
		$default_size  = wpavatar_get_option( 'wpavatar_users_size', 40 );

		$atts = shortcode_atts(
			array(
				'number'     => $default_count,
				'size'       => $default_size,
				'show_names' => 'true', // 新增参数，控制是否显示用户名
			),
			$atts
		);

		$atts['number'] = wpavatar_sanitize_marketing_count( $atts['number'] );
		$atts['size']   = wpavatar_sanitize_marketing_size( $atts['size'] );

		$args = array(
			'orderby' => 'registered',
			'order'   => 'DESC',
			'number'  => $atts['number'] * 2, // 获取更多用户以便随机选择
		);

		$users = get_users( $args );

		if ( empty( $users ) ) {
			return '<div class="wpavatar-random-users">暂无用户</div>';
		}

		// 打乱用户数组以随机化顺序
		shuffle( $users );

		// 限制显示的用户数量
		$users = array_slice( $users, 0, intval( $atts['number'] ) );

		$output = '<div class="wpavatar-random-users">';
		foreach ( $users as $user ) {
			$output .= '<div class="wpavatar-random-user">';
			$output .= get_avatar( $user->ID, $atts['size'], '', $user->display_name );

			// 根据参数决定是否显示用户名
			if ( $atts['show_names'] === 'true' ) {
				$output .= '<div class="wpavatar-random-user-name">' . esc_html( $user->display_name ) . '</div>';
			}

			$output .= '</div>';
		}
		$output .= '</div>';

		return $output;
	}

	/**
	 * 渲染文章作者头像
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

		$avatar = get_avatar( $author_id, $atts['size'] );

		return $avatar;
	}

	/**
	 * 生成预览头像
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

		$output = '<div class="wpavatar-preview-grid">';

		if ( ! empty( $commenters ) ) {
			$output .= '<div class="preview-section">';
			$output .= '<h4>最近评论者预览</h4>';
			$output .= '<div class="wpavatar-preview-commenters">';

			foreach ( $commenters as $commenter ) {
				if ( empty( $commenter->comment_author_email ) ) {
					continue;
				}

				$output     .= '<div class="preview-item">';
				$avatar_args = array(
					'class' => 'preview-avatar',
					'size'  => $size,
				);

				if ( 'circle' === $shape ) {
					$avatar_args['extra_attr'] = 'style="border-radius: 50%; overflow: hidden;"';
				} elseif ( 'rounded' === $shape ) {
					$avatar_args['extra_attr'] = 'style="border-radius: 8px; overflow: hidden;"';
				}

				$output .= get_avatar( $commenter->comment_author_email, $size, '', $commenter->comment_author, $avatar_args );
				$output .= '</div>';
			}

			$output .= '</div>';
			$output .= '</div>';
		}

		// 获取最新用户
		$recent_users = get_users(
			array(
				'orderby' => 'registered',
				'order'   => 'DESC',
				'number'  => $count,
			)
		);

		if ( ! empty( $recent_users ) ) {
			$output .= '<div class="preview-section">';
			$output .= '<h4>最新用户预览</h4>';
			$output .= '<div class="wpavatar-preview-users">';

			foreach ( $recent_users as $user ) {
				$output     .= '<div class="preview-item">';
				$avatar_args = array(
					'class' => 'preview-avatar',
					'size'  => $size,
				);

				if ( 'circle' === $shape ) {
					$avatar_args['extra_attr'] = 'style="border-radius: 50%; overflow: hidden;"';
				} elseif ( 'rounded' === $shape ) {
					$avatar_args['extra_attr'] = 'style="border-radius: 8px; overflow: hidden;"';
				}

				$output .= get_avatar( $user->ID, $size, '', $user->display_name, $avatar_args );
				$output .= '<span class="preview-name">' . esc_html( $user->display_name ) . '</span>';
				$output .= '</div>';
			}

			$output .= '</div>';
			$output .= '</div>';
		}

		$output .= '</div>';

		return $output;
	}

}
