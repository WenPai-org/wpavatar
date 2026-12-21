<?php
/**
 * Shared admin view router and wenpai-admin-ui v0.15.0 form helpers for WPAvatar.
 *
 * Eliminates HTML duplication between single-site admin and Multisite Network Admin.
 *
 * @package WPAvatar
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

/**
 * Coordinates admin view context, shell chrome, and shared field renderers.
 */
final class AdminViews {

	/**
	 * Active option lock catalog (18 active options; retired wpavatar_third_party_mirror omitted from new UI).
	 *
	 * @return array<string, array{label: string, meta: string}>
	 */
	public static function lock_catalog() {
		return array(
			'wpavatar_enable_cravatar'  => array( 'label' => __( '替换默认头像源', 'wpavatar' ), 'meta' => __( '头像源', 'wpavatar' ) ),
			'wpavatar_cdn_type'         => array( 'label' => __( '自定义加速开关', 'wpavatar' ), 'meta' => __( '头像源', 'wpavatar' ) ),
			'wpavatar_cravatar_route'   => array( 'label' => __( '官方节点', 'wpavatar' ), 'meta' => __( '头像源', 'wpavatar' ) ),
			'wpavatar_custom_cdn'       => array( 'label' => __( '自定义源站域名', 'wpavatar' ), 'meta' => __( '头像源', 'wpavatar' ) ),
			'wpavatar_timeout'          => array( 'label' => __( '回源超时阈值', 'wpavatar' ), 'meta' => __( '头像源', 'wpavatar' ) ),
			'wpavatar_enable_cache'     => array( 'label' => __( '本地磁盘缓存', 'wpavatar' ), 'meta' => __( '本地缓存', 'wpavatar' ) ),
			'wpavatar_cache_expire'     => array( 'label' => __( '缓存更新周期', 'wpavatar' ), 'meta' => __( '本地缓存', 'wpavatar' ) ),
			'wpavatar_cache_path'       => array( 'label' => __( '缓存存储目录', 'wpavatar' ), 'meta' => __( '本地缓存', 'wpavatar' ) ),
			'wpavatar_fallback_mode'    => array( 'label' => __( '超时自动兜底', 'wpavatar' ), 'meta' => __( '兜底与属性', 'wpavatar' ) ),
			'wpavatar_fallback_avatar'  => array( 'label' => __( '内置兜底头像', 'wpavatar' ), 'meta' => __( '兜底与属性', 'wpavatar' ) ),
			'wpavatar_seo_alt'          => array( 'label' => __( '图片替代文本', 'wpavatar' ), 'meta' => __( '兜底与属性', 'wpavatar' ) ),
			'wpavatar_shortcode_size'   => array( 'label' => __( '默认头像尺寸', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
			'wpavatar_shortcode_shape'  => array( 'label' => __( '默认头像形状', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
			'wpavatar_shortcode_class'  => array( 'label' => __( '附加样式类名', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
			'wpavatar_commenters_count' => array( 'label' => __( '最近评论者人数', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
			'wpavatar_commenters_size'  => array( 'label' => __( '评论者头像尺寸', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
			'wpavatar_users_count'      => array( 'label' => __( '注册成员人数', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
			'wpavatar_users_size'       => array( 'label' => __( '注册成员头像尺寸', 'wpavatar' ), 'meta' => __( '前台组件', 'wpavatar' ) ),
		);
	}

	/**
	 * Resolve canonical tab ID (supporting legacy query tab aliases).
	 *
	 * @param string $raw_tab    Raw tab query param.
	 * @param bool   $is_network Whether rendering in Network Admin.
	 * @return string
	 */
	public static function resolve_tab( $raw_tab, $is_network ) {
		$tab     = sanitize_key( (string) $raw_tab );
		$aliases = array(
			'basic'      => 'delivery',
			'cache'      => 'delivery',
			'advanced'   => 'delivery',
			'shortcodes' => 'embeds',
			'marketing'  => 'embeds',
			'tools'      => 'network',
		);

		if ( isset( $aliases[ $tab ] ) ) {
			$tab = $aliases[ $tab ];
		}

		$allowed = $is_network
			? array( 'network', 'overview', 'delivery', 'embeds', 'help' )
			: array( 'overview', 'delivery', 'embeds', 'help' );

		if ( ! in_array( $tab, $allowed, true ) ) {
			return $is_network ? 'network' : 'overview';
		}

		return $tab;
	}

	/**
	 * Render a full admin screen inside Wenpai_Admin_Shell.
	 *
	 * @param string $raw_tab    Raw tab query param.
	 * @param bool   $is_network Whether rendering in Network Admin.
	 * @return void
	 */
	public static function render_page( $raw_tab, $is_network = false ) {
		if ( ! class_exists( 'Wenpai_Admin_Shell', false ) || ! class_exists( 'Wenpai_Admin_UI', false ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( '文派头像', 'wpavatar' ) . '</h1><p>' . esc_html__( '界面组件尚未就绪，请重新启用插件。', 'wpavatar' ) . '</p></div>';
			return;
		}

		$tab     = self::resolve_tab( $raw_tab, $is_network );
		$display = SuiteIntegration::display();
		$ctx     = self::build_context( $tab, $is_network, $display );
		$shell   = self::build_shell_args( $ctx );

		\Wenpai_Admin_Shell::open( $shell );

		$view_file = WPAVATAR_PLUGIN_DIR . 'includes/admin/views/' . $tab . '.php';
		if ( is_readable( $view_file ) ) {
			require $view_file;
		}

		\Wenpai_Admin_Shell::close( $shell );
	}

	/**
	 * Build shared view context for single-site or Network Admin.
	 *
	 * @param string               $tab        Resolved tab ID.
	 * @param bool                 $is_network Whether in Network Admin.
	 * @param array<string, mixed> $display    Resolved display config.
	 * @return array<string, mixed>
	 */
	public static function build_context( $tab, $is_network, array $display ) {
		$network_enabled = is_multisite() && (bool) get_site_option( 'wpavatar_network_enabled', 1 );
		$network_enforce = is_multisite() && (bool) get_site_option( 'wpavatar_network_enforce', 0 );
		$locked_options  = array();

		if ( is_multisite() && ! $is_network && $network_enabled ) {
			$raw_locked = get_site_option( 'wpavatar_network_controlled_options', array() );
			if ( ! is_array( $raw_locked ) ) {
				$raw_locked = array_filter( array_map( 'trim', explode( ',', (string) $raw_locked ) ) );
			}
			$locked_options = $network_enforce ? array_keys( self::lock_catalog() ) : $raw_locked;
		}

		$get_opt = static function ( $key, $default = false ) use ( $is_network ) {
			if ( $is_network ) {
				return get_site_option( $key, $default );
			}
			return wpavatar_get_option( $key, $default );
		};

		$is_locked = static function ( $key ) use ( $is_network, $locked_options ) {
			if ( $is_network ) {
				return false;
			}
			return in_array( $key, $locked_options, true );
		};

		$tab_url = static function ( $target_tab ) use ( $is_network ) {
			if ( $is_network ) {
				return SuiteIntegration::network_settings_url( array( 'tab' => $target_tab ) );
			}
			return SuiteIntegration::settings_url( array( 'tab' => $target_tab ) );
		};

		return array(
			'tab'             => $tab,
			'is_network'      => $is_network,
			'display'         => $display,
			'network_enabled' => $network_enabled,
			'network_enforce' => $network_enforce,
			'locked_options'  => $locked_options,
			'get_opt'         => $get_opt,
			'is_locked'       => $is_locked,
			'tab_url'         => $tab_url,
			'form_action'     => $is_network ? 'edit.php?action=wpavatar_network_settings' : 'options.php',
			'cache_stats'     => Cache::get_cache_stats(),
			'all_cache_stats' => $is_network ? Cache::get_all_cache_stats() : array(),
		);
	}

	/**
	 * Build Wenpai_Admin_Shell arguments for open() / close().
	 *
	 * @param array<string, mixed> $ctx View context.
	 * @return array<string, mixed>
	 */
	public static function build_shell_args( array $ctx ) {
		$ico        = static function ( $name ) {
			return class_exists( 'Wenpai_Admin_Icons', false ) ? \Wenpai_Admin_Icons::svg( $name ) : '';
		};
		$tab_url    = $ctx['tab_url'];
		$display    = $ctx['display'];
		$is_network = ! empty( $ctx['is_network'] );

		$tabs = array();
		if ( $is_network ) {
			$tabs[] = array(
				'id'        => 'network',
				'label'     => __( '网络', 'wpavatar' ),
				'url'       => $tab_url( 'network' ),
				'icon_html' => $ico( 'server' ),
			);
		}
		$tabs[] = array(
			'id'        => 'overview',
			'label'     => __( '概览', 'wpavatar' ),
			'url'       => $tab_url( 'overview' ),
			'icon_html' => $ico( 'overview' ),
		);
		$tabs[] = array(
			'id'        => 'delivery',
			'label'     => __( '设置', 'wpavatar' ),
			'url'       => $tab_url( 'delivery' ),
			'icon_html' => $ico( 'settings' ),
		);
		$tabs[] = array(
			'id'        => 'embeds',
			'label'     => __( '组件', 'wpavatar' ),
			'url'       => $tab_url( 'embeds' ),
			'icon_html' => $ico( 'layout' ),
		);

		$shell = array(
			'slug'               => 'wpavatar',
			'name'               => $display['name'],
			'mark_html'          => SuiteIntegration::mark_svg(),
			'home_url'           => $tab_url( $is_network ? 'network' : 'overview' ),
			'current'            => $ctx['tab'],
			'row_icon_style'     => 'bare',
			'whitelabel'         => ! empty( $display['whitelabel'] ),
			'tabs'               => $tabs,
			'help_url'           => $tab_url( 'help' ),
			'help_label'         => __( '帮助', 'wpavatar' ),
			'help_icon_html'     => $ico( 'help' ),
			'version'            => $display['plugin_name'] . ' ' . WPAVATAR_VERSION,
		);

		if ( ! empty( $display['feedback_url'] ) ) {
			$shell['feedback_url']       = $display['feedback_url'];
			$shell['feedback_label']     = __( '反馈', 'wpavatar' );
			$shell['feedback_icon_html'] = $ico( 'feedback' );
		}

		if ( ! empty( $display['docs_url'] ) ) {
			$shell['doc_url']   = $display['docs_url'];
			$shell['doc_label'] = __( '使用文档', 'wpavatar' );
		}

		return $shell;
	}

	/**
	 * Render a kit switch control (suppressing hidden off-input when locked/disabled).
	 *
	 * @param array<string, mixed> $args Switch arguments.
	 * @return string
	 */
	public static function switch_html( array $args ) {
		$disabled = ! empty( $args['disabled'] );
		$id       = isset( $args['id'] ) ? (string) $args['id'] : '';
		$name     = isset( $args['name'] ) ? (string) $args['name'] : '';
		$checked  = ! empty( $args['checked'] );

		if ( class_exists( 'Wenpai_Admin_Settings', false ) ) {
			$html = \Wenpai_Admin_Settings::switch_html(
				array(
					'id'        => $id,
					'name'      => $disabled ? '' : $name,
					'checked'   => $checked,
					'disabled'  => $disabled,
					'value'     => '1',
					'off_value' => '0',
				)
			);
			if ( $disabled ) {
				$html = str_replace( '<input type="checkbox"', '<input type="checkbox" data-network-locked="1"', $html );
			}
			return $html;
		}

		$out = '';
		if ( ! $disabled && '' !== $name ) {
			$out .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="0">';
		}
		$out .= '<input type="checkbox" id="' . esc_attr( $id ) . '"'
			. ( ! $disabled && '' !== $name ? ' name="' . esc_attr( $name ) . '"' : '' )
			. ' value="1"'
			. checked( $checked, true, false )
			. disabled( $disabled, true, false )
			. '>';
		return $out;
	}

	/**
	 * Render a standard kit two-column setting row (.wenpai-field.field.wenpai-field--row).
	 *
	 * @param array<string, mixed> $args Field row options.
	 * @return void
	 */
	public static function field_row( array $args ) {
		$id        = isset( $args['id'] ) ? (string) $args['id'] : '';
		$label     = isset( $args['label'] ) ? (string) $args['label'] : '';
		$control   = isset( $args['control_html'] ) ? (string) $args['control_html'] : '';
		$tip       = isset( $args['tip'] ) ? (string) $args['tip'] : '';
		$desc      = isset( $args['desc'] ) ? (string) $args['desc'] : '';
		$desc_html = isset( $args['desc_html'] ) ? (string) $args['desc_html'] : '';
		$type      = isset( $args['type'] ) ? sanitize_key( (string) $args['type'] ) : 'text';
		$locked    = ! empty( $args['locked'] );
		$attrs     = isset( $args['attrs'] ) && is_array( $args['attrs'] ) ? $args['attrs'] : array();

		$tip_html = '';
		if ( '' !== $tip ) {
			$tip_html = \Wenpai_Admin_UI::tip_html(
				array(
					'text'  => $tip,
					'label' => sprintf(
						/* translators: %s: setting field label */
						__( '查看「%s」说明', 'wpavatar' ),
						$label
					),
				)
			);
		}

		$lock_pill = $locked
			? ' ' . \Wenpai_Admin_UI::pill_html(
				array(
					'text'  => __( '由网络统一管理', 'wpavatar' ),
					'state' => 'mute',
				)
			)
			: '';

		$cls = 'wenpai-field wenpai-field--' . $type . ' field wenpai-field--row';
		if ( '' === $desc && '' === $desc_html ) {
			$cls .= ' wenpai-field--center';
		}
		if ( $locked ) {
			$cls .= ' is-disabled';
		}

		$attr_str = '';
		foreach ( $attrs as $ak => $av ) {
			if ( is_bool( $av ) ) {
				if ( $av ) {
					$attr_str .= ' ' . sanitize_key( (string) $ak );
				}
				continue;
			}
			$attr_str .= ' ' . esc_attr( (string) $ak ) . '="' . esc_attr( (string) $av ) . '"';
		}

		$label_html = '' !== $id
			? '<label class="wenpai-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>'
			: '<span class="wenpai-field__label">' . esc_html( $label ) . '</span>';

		echo '<div class="' . esc_attr( $cls ) . '"' . $attr_str . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attribute names/values escaped above.
		echo '<div class="field-label">' . $label_html . $tip_html . $lock_pill . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sub-parts escaped above.
		echo '<div class="field-ctl">' . $control; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- control HTML built by caller.
		if ( '' !== $desc_html ) {
			echo '<p class="wenpai-field__desc">' . $desc_html . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- caller-escaped HTML.
		} elseif ( '' !== $desc ) {
			echo '<p class="wenpai-field__desc">' . esc_html( $desc ) . '</p>';
		}
		echo '</div></div>';
	}

	/**
	 * Render an inline confirmation bar (ZERO window.confirm modals).
	 *
	 * @param array{
	 *     id: string,
	 *     message: string,
	 *     confirm_label: string,
	 *     cancel_label?: string,
	 *     action?: string,
	 *     submit_form?: string
	 * } $args Confirmation bar options.
	 * @return string
	 */
	public static function confirm_bar_html( array $args ) {
		$id            = isset( $args['id'] ) ? (string) $args['id'] : '';
		$message       = isset( $args['message'] ) ? (string) $args['message'] : '';
		$confirm_label = isset( $args['confirm_label'] ) ? (string) $args['confirm_label'] : __( '确认执行', 'wpavatar' );
		$cancel_label  = isset( $args['cancel_label'] ) ? (string) $args['cancel_label'] : __( '取消', 'wpavatar' );
		$ajax_action   = isset( $args['action'] ) ? (string) $args['action'] : '';
		$submit_form   = isset( $args['submit_form'] ) ? (string) $args['submit_form'] : '';

		$ok_attrs = array( 'data-wpavatar-confirm-ok' => '1' );
		if ( '' !== $ajax_action ) {
			$ok_attrs['data-wpavatar-act'] = $ajax_action;
		}
		if ( '' !== $submit_form ) {
			$ok_attrs['data-wpavatar-confirm-submit'] = $submit_form;
		}

		$html  = '<div class="wpavatar-confirm" id="' . esc_attr( $id ) . '" data-wpavatar-confirm-bar="1" hidden>';
		$html .= '<span class="wpavatar-confirm__msg">' . esc_html( $message ) . '</span>';
		$html .= '<span class="wpavatar-confirm__actions">';
		$html .= \Wenpai_Admin_UI::button_html(
			array(
				'label'   => $confirm_label,
				'variant' => 'danger',
				'size'    => 'sm',
				'attrs'   => $ok_attrs,
			)
		);
		$html .= \Wenpai_Admin_UI::button_html(
			array(
				'label'   => $cancel_label,
				'variant' => 'secondary',
				'size'    => 'sm',
				'attrs'   => array( 'data-wpavatar-confirm-cancel' => '1' ),
			)
		);
		$html .= '</span></div>';

		return $html;
	}

	/**
	 * Render 5-up bundled PNG fallback avatar visual radio picker.
	 *
	 * @param string $name     Input name attribute.
	 * @param string $selected Active fallback key.
	 * @param bool   $disabled Whether disabled / network-locked.
	 * @return string
	 */
	public static function fallback_picker_html( $name, $selected, $disabled = false ) {
		$choices = SuiteIntegration::fallback_choices();

		$html = '<div class="wpavatar-picker" id="wpavatar-fallback-picker" role="radiogroup" aria-label="' . esc_attr__( '内置兜底头像', 'wpavatar' ) . '">';
		foreach ( $choices as $val => $meta ) {
			$checked = (string) $selected === (string) $val;
			$cls     = 'wpavatar-picker__item' . ( $checked ? ' is-selected' : '' ) . ( $disabled ? ' is-disabled' : '' );
			$html   .= '<label class="' . esc_attr( $cls ) . '">';
			$html   .= '<input type="radio"'
				. ( $disabled ? '' : ' name="' . esc_attr( $name ) . '"' )
				. ' value="' . esc_attr( $val ) . '"'
				. checked( $checked, true, false )
				. disabled( $disabled, true, false ) . '>';
			$html   .= '<span class="wpavatar-picker__thumb"><img src="' . esc_url( $meta['url'] ) . '" alt=""></span>';
			$html   .= '<span class="wpavatar-picker__name">' . esc_html( $meta['label'] ) . '</span>';
			$html   .= '</label>';
		}
		$html .= '</div>';

		return $html;
	}

	/**
	 * Render saved / settings error notices cleanly via Wenpai_Admin_UI::notice().
	 *
	 * @param array<string, mixed> $ctx View context.
	 * @return void
	 */
	public static function render_feedback_notices( array $ctx ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag after redirect.
		$saved_single = isset( $_GET['settings-updated'] ) && 'true' === sanitize_key( wp_unslash( (string) $_GET['settings-updated'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag after redirect.
		$saved_net = isset( $_GET['updated'] ) && 'true' === sanitize_key( wp_unslash( (string) $_GET['updated'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag after redirect.
		$imported = isset( $_GET['imported'] ) && 'true' === sanitize_key( wp_unslash( (string) $_GET['imported'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag after redirect.
		$applied = isset( $_GET['applied'] ) && 'true' === sanitize_key( wp_unslash( (string) $_GET['applied'] ) );

		$errors = function_exists( 'get_settings_errors' ) ? get_settings_errors() : array();
		$has_err = false;
		if ( is_array( $errors ) ) {
			foreach ( $errors as $err ) {
				if ( ! is_array( $err ) || empty( $err['message'] ) ) {
					continue;
				}
				$type = isset( $err['type'] ) ? (string) $err['type'] : 'error';
				if ( 'updated' === $type || 'success' === $type ) {
					continue;
				}
				$has_err = true;
				\Wenpai_Admin_UI::notice(
					array(
						'level' => 'bad',
						'text'  => (string) $err['message'],
					)
				);
			}
		}

		if ( ! $has_err && ( $saved_single || $saved_net ) ) {
			\Wenpai_Admin_UI::notice(
				array(
					'level' => 'ok',
					'text'  => ! empty( $ctx['is_network'] )
						? __( '网络默认设置已保存。', 'wpavatar' )
						: __( '设置已保存。', 'wpavatar' ),
				)
			);
		}
		if ( $imported ) {
			\Wenpai_Admin_UI::notice(
				array(
					'level' => 'ok',
					'text'  => __( '已从所选站点导入设置并更新网络默认值。', 'wpavatar' ),
				)
			);
		}
		if ( $applied ) {
			\Wenpai_Admin_UI::notice(
				array(
					'level' => 'ok',
					'text'  => __( '已将当前网络默认设置同步应用至全部站点。', 'wpavatar' ),
				)
			);
		}
	}
}
