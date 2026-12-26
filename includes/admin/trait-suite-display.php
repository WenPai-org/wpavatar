<?php
/**
 * White-label display resolution and topbar/footer helpers for WPAvatar.
 *
 * @package WPAvatar
 */

namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

/**
 * Shared white-label display methods mixed into SuiteIntegration.
 */
trait SuiteDisplayTrait {

	/**
	 * Official hostnames stripped under white-label mode unless replaced.
	 *
	 * @return string[]
	 */
	private static function official_hosts() {
		return array(
			'wpcy.com',
			'cravatar.com',
			'meta.cyberforums.com',
		);
	}

	/**
	 * Resolve white-label display metadata through `wenpai_plugin_display`.
	 *
	 * @return array{
	 *     name: string,
	 *     brand: string,
	 *     plugin_name: string,
	 *     menu_label: string,
	 *     subtitle: string,
	 *     homepage_url: string,
	 *     docs_url: string,
	 *     cravatar_url: string,
	 *     feedback_url: string,
	 *     help_url: string,
	 *     icon_style: string,
	 *     logo_url: string,
	 *     hide_logo: bool,
	 *     whitelabel: bool,
	 *     hide_links: bool
	 * }
	 */
	public static function display() {
		$defaults = array(
			'name'         => __( '文派头像', 'wpavatar' ),
			'brand'        => __( '文派头像', 'wpavatar' ),
			'plugin_name'  => 'WPAvatar',
			'menu_label'   => __( '头像', 'wpavatar' ),
			'subtitle'     => __( 'Cravatar 头像加速、本地磁盘缓存与失效兜底', 'wpavatar' ),
			'homepage_url' => 'https://wpcy.com/avatar',
			'docs_url'     => 'https://wpcy.com/document',
			'cravatar_url' => 'https://cravatar.com',
			'feedback_url' => 'https://meta.cyberforums.com/c/wenpai-org/2',
			'help_url'     => '',
			'icon_style'   => 'brand',
			'logo_url'     => '',
			'hide_logo'    => false,
			'whitelabel'   => false,
			'hide_links'   => false,
		);

		$filter_input               = $defaults;
		$filter_input['hide_links'] = null;

		$filtered = function_exists( 'apply_filters' )
			? apply_filters( 'wenpai_plugin_display', $filter_input, 'wpavatar' ) // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai suite hook.
			: $filter_input;
		$filtered = is_array( $filtered ) ? $filtered : $filter_input;
		$merged   = array_merge( $defaults, $filtered );

		$raw_name  = isset( $filtered['name'] ) && is_string( $filtered['name'] ) ? trim( $filtered['name'] ) : '';
		$raw_brand = isset( $filtered['brand'] ) && is_string( $filtered['brand'] ) ? trim( $filtered['brand'] ) : '';
		$brand     = '' !== $raw_brand ? $raw_brand : ( '' !== $raw_name ? $raw_name : $defaults['brand'] );

		$const_wl         = defined( 'WPCY_WHITELABEL' ) && (bool) constant( 'WPCY_WHITELABEL' );
		$const_hide_links = defined( 'WPCY_WHITELABEL_HIDE_LINKS' ) && (bool) constant( 'WPCY_WHITELABEL_HIDE_LINKS' );
		$raw_hide_links   = array_key_exists( 'hide_links', $filtered ) ? $filtered['hide_links'] : null;

		$whitelabel = ! empty( $filtered['whitelabel'] )
			|| ( null !== $raw_hide_links && (bool) $raw_hide_links )
			|| $const_wl
			|| $const_hide_links
			|| $brand !== $defaults['brand'];

		if ( null !== $raw_hide_links ) {
			$hide_links = (bool) $raw_hide_links || $const_hide_links;
		} else {
			$hide_links = $whitelabel || $const_hide_links;
		}

		if ( $whitelabel ) {
			$name = ( '' !== $raw_name && $raw_name !== $defaults['name'] ) ? $raw_name : $brand;
		} else {
			$name = '' !== $raw_name ? $raw_name : $brand;
		}

		$plugin_name = is_string( $merged['plugin_name'] ) && '' !== trim( $merged['plugin_name'] ) ? trim( $merged['plugin_name'] ) : $defaults['plugin_name'];
		$menu_label  = is_string( $merged['menu_label'] ) && '' !== trim( $merged['menu_label'] ) ? trim( $merged['menu_label'] ) : $defaults['menu_label'];
		$subtitle    = is_string( $merged['subtitle'] ) ? trim( $merged['subtitle'] ) : $defaults['subtitle'];

		$raw_icon_style = isset( $merged['icon_style'] ) && is_string( $merged['icon_style'] ) ? strtolower( trim( $merged['icon_style'] ) ) : 'brand';
		$icon_style     = 'font' === $raw_icon_style ? 'font' : 'brand';
		$logo_url       = isset( $merged['logo_url'] ) && is_string( $merged['logo_url'] ) ? trim( $merged['logo_url'] ) : '';
		if ( '' !== $logo_url && ! preg_match( '#^https?://#i', $logo_url ) ) {
			$logo_url = '';
		}
		$hide_logo = ! empty( $merged['hide_logo'] );

		$urls = array();
		foreach ( array( 'homepage_url', 'docs_url', 'cravatar_url', 'feedback_url', 'help_url' ) as $uk ) {
			$u           = is_string( $merged[ $uk ] ) ? trim( $merged[ $uk ] ) : '';
			$urls[ $uk ] = ( $hide_links && self::is_official_url( $u ) ) ? '' : $u;
		}

		return array(
			'name'         => $name,
			'brand'        => $brand,
			'plugin_name'  => $plugin_name,
			'menu_label'   => $menu_label,
			'subtitle'     => $subtitle,
			'homepage_url' => $urls['homepage_url'],
			'docs_url'     => $urls['docs_url'],
			'cravatar_url' => $urls['cravatar_url'],
			'feedback_url' => $urls['feedback_url'],
			'help_url'     => $urls['help_url'],
			'icon_style'   => $icon_style,
			'logo_url'     => $logo_url,
			'hide_logo'    => $hide_logo,
			'whitelabel'   => $whitelabel,
			'hide_links'   => $hide_links,
		);
	}

	/**
	 * Strip official WenPai / Cravatar links from plugins.php row meta when hide_links is active.
	 *
	 * @param array<int|string, mixed> $links Existing row meta HTML links.
	 * @return array<int, mixed>
	 */
	public static function strip_official_row_meta( array $links ) {
		$kept = array();
		foreach ( $links as $link_html ) {
			if ( is_string( $link_html ) && preg_match( '/href=[\'"]([^\'"]+)[\'"]/i', $link_html, $m ) ) {
				$href = html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' );
				if ( self::is_official_url( $href ) ) {
					continue;
				}
			}
			$kept[] = $link_html;
		}
		return $kept;
	}

	/**
	 * Resolve footer & diagnostics plugin label without leaking WPAvatar under white-label.
	 *
	 * @param array<string, mixed>|null $display Optional pre-resolved display map.
	 * @return string
	 */
	public static function footer_plugin_name( ?array $display = null ) {
		$meta        = null !== $display ? $display : self::display();
		$plugin_name = isset( $meta['plugin_name'] ) && is_string( $meta['plugin_name'] ) && '' !== trim( $meta['plugin_name'] )
			? trim( $meta['plugin_name'] )
			: 'WPAvatar';

		if ( ! empty( $meta['whitelabel'] ) && 'WPAvatar' === $plugin_name ) {
			$default_brand = __( '文派头像', 'wpavatar' );
			$name          = isset( $meta['name'] ) && is_string( $meta['name'] ) && '' !== trim( $meta['name'] )
				? trim( $meta['name'] )
				: ( isset( $meta['brand'] ) && is_string( $meta['brand'] ) ? trim( $meta['brand'] ) : '' );
			if ( '' !== $name && $name !== $default_brand ) {
				return $name;
			}
			return __( '头像', 'wpavatar' );
		}

		return $plugin_name;
	}

	/**
	 * Resolve topbar brand mark HTML honoring hide_logo, logo_url, and icon_style.
	 *
	 * @param array<string, mixed>|null $display Optional pre-resolved display map.
	 * @return string
	 */
	public static function mark_html( ?array $display = null ) {
		$meta = null !== $display ? $display : self::display();
		if ( ! empty( $meta['hide_logo'] ) ) {
			return '';
		}

		$logo_url = isset( $meta['logo_url'] ) && is_string( $meta['logo_url'] ) ? trim( $meta['logo_url'] ) : '';
		if ( '' !== $logo_url && preg_match( '#^https?://#i', $logo_url ) ) {
			$alt = isset( $meta['name'] ) && is_string( $meta['name'] ) ? $meta['name'] : '';
			return '<img class="wpavatar-mark-img" src="' . esc_url( $logo_url ) . '" alt="' . esc_attr( $alt ) . '" width="18" height="18">';
		}

		if ( isset( $meta['icon_style'] ) && 'font' === $meta['icon_style'] && class_exists( 'Wenpai_Admin_Icons', false ) ) {
			return \Wenpai_Admin_Icons::svg( 'user' );
		}

		return self::mark_svg();
	}

	/**
	 * Check whether a URL points to an official WenPai / Cravatar domain.
	 *
	 * @param string $url URL to check.
	 * @return bool
	 */
	private static function is_official_url( $url ) {
		if ( '' === $url ) {
			return false;
		}
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) ) {
			return false;
		}
		$host = strtolower( rtrim( (string) $parts['host'], '.' ) );
		foreach ( self::official_hosts() as $official ) {
			if ( $host === $official || substr( $host, -strlen( '.' . $official ) ) === '.' . $official ) {
				return true;
			}
		}
		return false;
	}

}
