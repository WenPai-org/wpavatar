<?php
/**
 * WenPai Cloud Bridge self-updater adapter for WPAvatar.
 *
 * Delegates update checks, plugin details modal formatting, SHA-256 / Ed25519
 * integrity verification, and negative caching to
 * `\WenPai\PluginCore\Updater\UpdaterClient` while supporting cooperative
 * takeover via `wpavatar_updater_override` and `wenpai_updater_override`.
 *
 * @package  WPAvatar
 * @requires WordPress 5.4+
 * @requires PHP 7.4+
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( class_exists( 'WPAvatar_Updater' ) ) {
	return;
}

/**
 * Thin global adapter wrapping `\WenPai\PluginCore\Updater\UpdaterClient`.
 */
final class WPAvatar_Updater {

	const VERSION         = '1.0.0';
	const API_URL         = 'https://updates.wenpai.net/api/v1';
	const PLUGIN_HOME_URL = 'https://wpcy.com/avatar';

	/**
	 * Plugin basename (`wpavatar/wpavatar.php`).
	 *
	 * @var string
	 */
	private string $plugin_file;

	/**
	 * Plugin directory slug (`wpavatar`).
	 *
	 * @var string
	 */
	private string $slug;

	/**
	 * Current installed version.
	 *
	 * @var string
	 */
	private string $version;

	/**
	 * Underlying Plugin Core UpdaterClient instance.
	 *
	 * @var \WenPai\PluginCore\Updater\UpdaterClient|null
	 */
	private ?\WenPai\PluginCore\Updater\UpdaterClient $client = null;

	/**
	 * Whether WordPress update hooks were registered.
	 *
	 * @var bool
	 */
	private bool $registered = false;

	/**
	 * Initialize updater and attach WordPress hooks unless overridden.
	 *
	 * Must be instantiated on `plugins_loaded` priority >= 12 so PluginCore's
	 * `plugins_loaded@0/1` highest-SemVer arbitration completes first.
	 *
	 * @param string               $plugin_file Plugin basename.
	 * @param string               $version     Installed plugin version.
	 * @param array<string, mixed> $options     Optional UpdaterClient overrides (e.g. transport, plugins_root).
	 */
	public function __construct( string $plugin_file, string $version, array $options = array() ) {
		$this->plugin_file = ltrim( $plugin_file, '/\\' );
		$dir               = dirname( $this->plugin_file );
		$this->slug        = ( '' !== $dir && '.' !== $dir ) ? $dir : 'wpavatar';
		$this->version     = $version;

		self::ensure_core_loaded();

		if ( class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) ) {
			$defaults = array(
				'slug'            => $this->slug,
				'home_url'        => self::PLUGIN_HOME_URL,
				'api_url'         => self::API_URL,
				'override_filter' => 'wpavatar_updater_override',
				'brand_callback'  => array( __CLASS__, 'resolve_whitelabel_brand' ),
			);
			if ( defined( 'WPAVATAR_PLUGIN_DIR' ) ) {
				$defaults['plugins_root'] = dirname( rtrim( (string) WPAVATAR_PLUGIN_DIR, '/\\' ) );
			}

			$this->client     = new \WenPai\PluginCore\Updater\UpdaterClient(
				$this->plugin_file,
				$this->version,
				array_merge( $defaults, $options )
			);
			$this->registered = $this->client->register();
			return;
		}

		$is_overridden = false;
		if ( function_exists( 'apply_filters' ) ) {
			$is_overridden = (bool) apply_filters( 'wpavatar_updater_override', false, $this->slug, $this->plugin_file );
			if ( ! $is_overridden ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai suite hook.
				$is_overridden = (bool) apply_filters( 'wenpai_updater_override', false, $this->slug, $this->plugin_file );
			}
		}

		if ( ! $is_overridden && function_exists( 'add_filter' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core Update URI hook.
			add_filter( 'update_plugins_updates.wenpai.net', array( $this, 'check_update' ), 10, 4 );
			add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
			$this->registered = true;
		}
	}

	/**
	 * Ensure bundled WenPai Plugin Core is registered and booted after `plugins_loaded`.
	 *
	 * Never invokes `wenpai_plugin_core_boot()` before `plugins_loaded` in WordPress runtime
	 * so fleet highest-SemVer arbitration at `plugins_loaded@0/1` stays clean (`core_late=0`).
	 *
	 * @return void
	 */
	public static function ensure_core_loaded(): void {
		if ( class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) ) {
			return;
		}
		$core_loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
		if ( is_readable( $core_loader ) ) {
			require_once $core_loader;
		}
		$before_plugins_loaded = defined( 'WPINC' ) && function_exists( 'did_action' ) && ! did_action( 'plugins_loaded' );
		if ( ! $before_plugins_loaded && ! class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
			wenpai_plugin_core_boot();
		}
	}

	/**
	 * Resolve active whitelabel brand name from `\WPAvatar\SuiteIntegration` when loaded.
	 *
	 * Returns empty string before `init` in WordPress runtime to guarantee zero pre-`init`
	 * textdomain loading.
	 *
	 * @return string
	 */
	public static function resolve_whitelabel_brand(): string {
		if ( defined( 'WPINC' ) && function_exists( 'did_action' ) && ! did_action( 'init' ) ) {
			return '';
		}
		if ( class_exists( '\WPAvatar\SuiteIntegration', false ) ) {
			$display = \WPAvatar\SuiteIntegration::display();
			if ( ! empty( $display['whitelabel'] ) && ! empty( $display['brand'] ) && is_string( $display['brand'] ) ) {
				return trim( $display['brand'] );
			}
			return '';
		}
		if ( function_exists( 'apply_filters' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai suite hook.
			$filtered = apply_filters( 'wenpai_plugin_display', array(), 'wpavatar' );
			if ( is_array( $filtered ) && ! empty( $filtered['brand'] ) && is_string( $filtered['brand'] ) ) {
				$brand = trim( $filtered['brand'] );
				if ( '' !== $brand && '文派头像' !== $brand && 'WPAvatar' !== $brand ) {
					return $brand;
				}
			}
		}
		return '';
	}

	/**
	 * Expose underlying Plugin Core UpdaterClient instance.
	 *
	 * @return \WenPai\PluginCore\Updater\UpdaterClient|null
	 */
	public function client(): ?\WenPai\PluginCore\Updater\UpdaterClient {
		return $this->client;
	}

	/**
	 * Whether update hooks were registered (false when yielded to override filter).
	 *
	 * @return bool
	 */
	public function is_registered(): bool {
		return $this->registered;
	}

	/**
	 * Check for plugin updates via Update URI (`update_plugins_updates.wenpai.net`).
	 *
	 * @param array<string, mixed>|object|false $update      Existing update payload.
	 * @param array<string, mixed>              $plugin_data Local plugin header data.
	 * @param string                            $plugin_file Plugin basename.
	 * @param string[]                          $locales     Installed locales.
	 * @return array<string, mixed>|object|false
	 */
	public function check_update( $update, array $plugin_data, string $plugin_file, array $locales ) {
		if ( $plugin_file !== $this->plugin_file || null === $this->client ) {
			return $update;
		}
		if ( ! isset( $plugin_data['Version'] ) || '' === trim( (string) $plugin_data['Version'] ) ) {
			$plugin_data['Version'] = $this->version;
		}
		return $this->client->check_update( $update, $plugin_data, $plugin_file, $locales );
	}

	/**
	 * Plugin details modal metadata (`plugins_api`).
	 *
	 * @param false|object|array<string, mixed> $result Existing result.
	 * @param string                            $action API action.
	 * @param object                            $args   Request arguments.
	 * @return false|object|array<string, mixed>
	 */
	public function plugin_info( $result, string $action, object $args ) {
		if ( 'plugin_information' !== $action || ! isset( $args->slug ) || $args->slug !== $this->slug || null === $this->client ) {
			return $result;
		}
		return $this->client->plugin_info( $result, $action, $args );
	}
}
