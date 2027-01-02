<?php
namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

class Cravatar {
	public static $gravatar_domains = array(
		'www.gravatar.com',
		'0.gravatar.com',
		'1.gravatar.com',
		'2.gravatar.com',
		'secure.gravatar.com',
		's.gravatar.com',
		'cn.gravatar.com',
		'gravatar.com',
	);

	public static function init() {
		$eco_enabled = ! class_exists( __NAMESPACE__ . '\\Abilities', false ) || Abilities::is_eco_service_enabled( 'cravatar_media' );
		if ( wpavatar_get_option( 'wpavatar_enable_cravatar', true ) && $eco_enabled ) {
			// 使用高优先级过滤器来预处理头像数据
			add_filter( 'pre_get_avatar_data', array( __CLASS__, 'pre_get_avatar_data' ), 1, 2 );

			// 直接过滤avatar_url，无论是否已经通过pre_get_avatar_data处理
			add_filter( 'get_avatar_url', array( __CLASS__, 'get_avatar_url' ), 999, 2 );

			// 其他过滤器
			add_filter( 'um_user_avatar_url_filter', array( __CLASS__, 'replace_avatar_url' ), 1 );
			add_filter( 'bp_gravatar_url', array( __CLASS__, 'replace_avatar_url' ), 1 );
			add_filter( 'user_profile_picture_description', array( __CLASS__, 'modify_profile_picture_description' ), 1 );
			add_filter( 'get_avatar', array( __CLASS__, 'add_seo_alt' ), 10, 5 );
		}
	}

	public static function get_local_avatars() {
		$avatars = array();

		if ( file_exists( WPAVATAR_PLUGIN_DIR . 'assets/images/default-avatar.png' ) ) {
			$avatars['default'] = array(
				'url'  => WPAVATAR_PLUGIN_URL . 'assets/images/default-avatar.png',
				'name' => __( '默认头像', 'wpavatar' ),
			);
		}

		if ( file_exists( WPAVATAR_PLUGIN_DIR . 'assets/images/wapuu.png' ) ) {
			$avatars['wapuu'] = array(
				'url'  => WPAVATAR_PLUGIN_URL . 'assets/images/wapuu.png',
				'name' => __( '文派瓦普', 'wpavatar' ),
			);
		}

		if ( file_exists( WPAVATAR_PLUGIN_DIR . 'assets/images/wapuu-china.png' ) ) {
			$avatars['wapuu-china'] = array(
				'url'  => WPAVATAR_PLUGIN_URL . 'assets/images/wapuu-china.png',
				'name' => __( '中国瓦普', 'wpavatar' ),
			);
		}

		if ( file_exists( WPAVATAR_PLUGIN_DIR . 'assets/images/cravatar-default.png' ) ) {
			$avatars['cravatar'] = array(
				'url'  => WPAVATAR_PLUGIN_URL . 'assets/images/cravatar-default.png',
				'name' => __( '初认默认', 'wpavatar' ),
			);
		}

		if ( file_exists( WPAVATAR_PLUGIN_DIR . 'assets/images/cravatar-logo.png' ) ) {
			$avatars['cravatar-logo'] = array(
				'url'  => WPAVATAR_PLUGIN_URL . 'assets/images/cravatar-logo.png',
				'name' => __( '初认标志', 'wpavatar' ),
			);
		}

		return $avatars;
	}

	public static function modify_profile_picture_description( $description = '' ) {
		if ( class_exists( __NAMESPACE__ . '\\SuiteIntegration', false ) ) {
			$display = SuiteIntegration::display();
			if ( ! empty( $display['hide_links'] ) || ! empty( $display['whitelabel'] ) ) {
				return (string) $description;
			}
		}
		return '<a href="https://cravatar.com" target="_blank" rel="noopener noreferrer">' . __( '您可以在初认头像修改您的资料图片', 'wpavatar' ) . '</a>';
	}

	/**
	 * 预处理头像数据，根据用户设置选择哈希方法
	 *
	 * SHA256 迁移: Cravatar 服务端已支持 SHA256，不再强制 MD5
	 */
	public static function pre_get_avatar_data( $args, $id_or_email ) {
		if ( is_null( $args ) ) {
			$args = array();
		}

		$email = self::get_email_from_id_or_email( $id_or_email );

		if ( empty( $email ) ) {
			return $args;
		}

		// 统一使用 SHA256
		$args['hash_method']         = 'sha256';
		$args['wpavatar_email_hash'] = hash( 'sha256', strtolower( trim( $email ) ) );

		return $args;
	}

	/**
	 * 直接替换头像URL，根据用户哈希设置构建 Cravatar URL
	 *
	 * SHA256 迁移: 不再强制 MD5，Cravatar 服务端通过 hash 长度自动识别算法
	 */
	public static function get_avatar_url( $url, $id_or_email ) {
		$cdn_domain = wpavatar_get_cdn_domain();
		$parsed_url = wp_parse_url( $url );

		if ( ! is_array( $parsed_url ) || empty( $parsed_url['host'] ) ) {
			return $url;
		}

		$host = strtolower( rtrim( $parsed_url['host'], '.' ) );
		if ( $host === strtolower( $cdn_domain ) ) {
			return $url;
		}

		if ( ! in_array( $host, self::$gravatar_domains, true ) ) {
			return $url;
		}

		$hash = '';
		if ( preg_match( '/\/avatar\/([a-f0-9]{64})/i', $url, $matches ) ) {
			$hash = strtolower( $matches[1] );
		} elseif ( preg_match( '/\/avatar\/([a-f0-9]{32})/i', $url, $matches ) ) {
			$hash = strtolower( $matches[1] );
		}

		if ( empty( $hash ) ) {
			return self::replace_avatar_url( $url );
		}

		$new_url = 'https://' . $cdn_domain . '/avatar/' . $hash;
		if ( isset( $parsed_url['query'] ) ) {
			$new_url .= '?' . $parsed_url['query'];
		}

		return $new_url;
	}

	public static function get_email_from_id_or_email( $id_or_email ) {
		$email = '';

		if ( is_numeric( $id_or_email ) ) {
			$user = get_user_by( 'id', (int) $id_or_email );
			if ( $user ) {
				$email = $user->user_email;
			}
		} elseif ( is_string( $id_or_email ) ) {
			if ( is_email( $id_or_email ) ) {
				$email = $id_or_email;
			}
		} elseif ( is_object( $id_or_email ) ) {
			if ( $id_or_email instanceof \WP_User ) {
				$email = $id_or_email->user_email;
			} elseif ( $id_or_email instanceof \WP_Post ) {
				$user = get_user_by( 'id', (int) $id_or_email->post_author );
				if ( $user ) {
					$email = $user->user_email;
				}
			} elseif ( $id_or_email instanceof \WP_Comment ) {
				if ( ! empty( $id_or_email->user_id ) ) {
					$user = get_user_by( 'id', (int) $id_or_email->user_id );
					if ( $user ) {
						$email = $user->user_email;
					}
				} elseif ( ! empty( $id_or_email->comment_author_email ) ) {
					$email = $id_or_email->comment_author_email;
				}
			} elseif ( isset( $id_or_email->comment_ID ) ) {
				$comment = get_comment( $id_or_email->comment_ID );
				if ( $comment ) {
					if ( $comment->user_id ) {
						$user = get_user_by( 'id', (int) $comment->user_id );
						if ( $user ) {
							$email = $user->user_email;
						}
					} else {
						$email = $comment->comment_author_email;
					}
				}
			}
		}

		return $email;
	}

	public static function replace_avatar_url( $url ) {
		$parsed_url = wp_parse_url( $url );
		if ( ! is_array( $parsed_url ) || empty( $parsed_url['host'] ) ) {
			return $url;
		}

		$host = strtolower( rtrim( $parsed_url['host'], '.' ) );
		if ( ! in_array( $host, self::$gravatar_domains, true ) ) {
			return $url;
		}

		return preg_replace(
			'~^https?://' . preg_quote( $parsed_url['host'], '~' ) . '~i',
			'https://' . wpavatar_get_cdn_domain(),
			$url,
			1
		);
	}

	public static function add_seo_alt( $avatar, $id_or_email, $size, $default, $alt ) {
		// 添加SEO友好的alt属性
		$seo_alt = wpavatar_get_option( 'wpavatar_seo_alt' );
		if ( ! empty( $seo_alt ) ) {
			$user = false;
			if ( is_numeric( $id_or_email ) ) {
				$user = get_user_by( 'id', $id_or_email );
			} elseif ( is_object( $id_or_email ) ) {
				if ( isset( $id_or_email->user_id ) && $id_or_email->user_id ) {
					$user = get_user_by( 'id', $id_or_email->user_id );
				} elseif ( isset( $id_or_email->comment_author_email ) ) {
					$user = (object) array(
						'display_name' => $id_or_email->comment_author ?? '',
					);
				}
			} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
				$user = get_user_by( 'email', $id_or_email );
			}

			$display_name = ( is_object( $user ) && isset( $user->display_name ) ) ? trim( (string) $user->display_name ) : '';
			$alt_text     = '' !== $display_name ? str_replace( '%s', $display_name, $seo_alt ) : __( '用户头像', 'wpavatar' );
			$escaped_alt  = esc_attr( $alt_text );
			$replaced     = preg_replace_callback(
				'/alt=([\'"])[^\'"]*\\1/',
				static function () use ( $escaped_alt ) {
					return "alt='" . $escaped_alt . "'";
				},
				$avatar
			);
			if ( is_string( $replaced ) ) {
				$avatar = $replaced;
			}
		}

		// 添加头像加载失败的备用显示
		if ( wpavatar_get_option( 'wpavatar_fallback_mode', 1 ) ) {
			$fallback_type = wpavatar_get_option( 'wpavatar_fallback_avatar', 'default' );
			$local_avatars = self::get_local_avatars();

			if ( isset( $local_avatars[ $fallback_type ] ) ) {
				$fallback_url = $local_avatars[ $fallback_type ]['url'];

				if ( strpos( $avatar, 'onerror' ) === false ) {
					$avatar = str_replace( '<img ', '<img onerror="this.onerror=null;this.removeAttribute(\'srcset\');this.src=\'' . esc_url( $fallback_url ) . '\';" ', $avatar );
				}
			}
		}

		return $avatar;
	}
}
