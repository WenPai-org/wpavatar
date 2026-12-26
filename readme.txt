=== WPAvatar ===
Contributors: wpfanyi
Tags: wpavatar, avatar, gravatar, cravatar, cache
Requires at least: 5.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.9.7
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Replace Gravatar with Cravatar for fast, reliable WordPress avatar delivery, local disk caching, offline fallback avatars, multisite controls, and shortcodes.

== Description ==

WPAvatar replaces the default Gravatar origin with [Cravatar](https://cravatar.com) (China's five-tier avatar acceleration service built by WenPai.org) and adds local disk caching, local fallback protection, shortcodes, navigation menu tags, and WordPress Multisite governance.

More information: [https://wpcy.com/avatar](https://wpcy.com/avatar)
Documentation: [https://wpcy.com/document](https://wpcy.com/document)
Community support: [https://meta.cyberforums.com/c/wenpai-org/2](https://meta.cyberforums.com/c/wenpai-org/2)
Privacy terms: [https://wpcy.com/agreement](https://wpcy.com/agreement)

### Key Features

* **Cravatar Official 5-Tier Routes**: Defaults to `cravatar.com` intelligent routing with optional regional endpoints (`cn.cravatar.com`, `hk.cravatar.com`, `en.cravatar.com`) or a custom HTTPS reverse-proxy domain, using SHA-256 email hashes and staying compatible with native comments, BuddyPress, and Ultimate Member.
* **Non-Blocking Local Disk Cache**: Stores cached 1x and 2x Retina avatars inside `wp-content` (rejecting symlinks outside `wp-content`), warms missed avatars asynchronously via WP-Cron so frontend rendering never blocks on external HTTP requests, and cleans expired files automatically via daily cron.
* **Built-In Local Fallback**: Ships with bundled local PNG fallback avatars and clears `srcset` on load error so both standard and 2x Retina displays switch cleanly without broken images.
* **Shortcodes & Menu Tags**: Supports `[wpavatar]`, `[wpavatar_username]`, `[wpavatar_author]`, community avatar walls (`[wpavatar_latest_commenters]`, `[wpavatar_latest_users]`, `[wpavatar_random_users]`), and navigation menu placeholders `{wpavatar}` / `{wpavatar_username}`.
* **Multisite Governance (M1)**: Provides per-site cache directory isolation (`site-{blog_id}`), network defaults, per-field lock toggles, subsite menu visibility controls, and bulk network sync.
* **WenPai Ecosystem Synergy**: Automatically coordinates with WP-China-Yes when installed together, supports white-label display filters, and exposes the read-only `wpavatar/status` WordPress Ability.

== Installation ==

1. Upload the `wpavatar` folder to `/wp-content/plugins/`, or install the package via **Plugins -> Add New**.
2. Activate the plugin (single-site or Network Activate on Multisite). Cravatar acceleration is active immediately with safe defaults.
3. Visit **Settings -> Avatar** (or **Network Admin -> Settings -> Avatar** on Multisite) to customize routes, local cache retention, fallback avatars, or multisite locks.

== Frequently Asked Questions ==

= Why replace Gravatar with Cravatar? =

Gravatar endpoints can be slow or unreachable in mainland China, which delays comment sections and dashboard screens. Cravatar provides domestic and global nodes with five-tier fallback routing.

= Does local disk caching slow down frontend page loads? =

No. On a cache miss or expired file, WPAvatar returns the direct avatar URL immediately and enqueues a deduplicated background WP-Cron prewarm task instead of making synchronous remote HTTP requests during HTML rendering.

= How does Multisite mode work? =

In WordPress Multisite, Network Administrators can manage network defaults, lock individual fields or enforce all settings across subsites, inspect per-site cache directories, and synchronize network defaults to existing subsites.

= Where can I report bugs or get help? =

Visit our community forum at [https://meta.cyberforums.com/c/wenpai-org/2](https://meta.cyberforums.com/c/wenpai-org/2) or submit source issues at [https://feicode.com/WenPai-org/wpavatar/issues](https://feicode.com/WenPai-org/wpavatar/issues).

== Screenshots ==

1. Overview dashboard with offline SHA-256 resolution verifier and local disk cache status.
2. Delivery and cache settings for Cravatar routes, local disk caching, and built-in fallback avatars.
3. Shortcodes and navigation menu components for embedding user, author, and community avatars.

== Changelog ==

= 1.9.7 =

* Upgraded vendored `wenpai-admin-ui` to `v0.19.2` and `wenpai-plugin-core` to `v0.4.5`, adding multisite M1 lock picker, demo fixtures, native S2 unlock gates, and the `wpavatar/status` Ability
* Restored `Update URI: https://updates.wenpai.net` for the WenPai Cloud Bridge update channel
* Eliminated synchronous frontend HTTP fetching in `get_avatar` by moving cache misses to a deduplicated, capped WP-Cron prewarm queue (`wpavatar_prewarm_cache_batch`)
* Fixed 2x Retina fallback by stripping `srcset` inside `onerror` and guarded empty commenter names in SEO `alt` attributes
* Preserved disabled dependent setting values (`wpavatar_cache_expire`, `wpavatar_cache_path`, `wpavatar_fallback_avatar`, `wpavatar_timeout`) on single-site and multisite saves
* Added 60-second transient caching for disk cache statistics, surfaced multisite cache-directory save errors properly, refined network sync scope and subsite store cleanup, and fixed white-label copy leaks
* Generated complete gettext translation template `languages/wpavatar.pot` and extended `uninstall.php` to clean `wpavatar_*` transients and cron events

= 1.9.6 =

* Fixed syntax errors that could prevent activation on single-site and multisite installations
* Hardened avatar cache path validation, remote fetching, and cache cleanup
* Improved multisite settings safety and added release verification gates
* Raised the minimum PHP version to 7.4 and aligned plugin/readme metadata
* Stored reviewed source and release assets on feiCode

= 1.9.4 =

* Security Update: Fixed an XSS vulnerability in the admin interface
* Improvement: Added proper escaping to all URL output
* Optimization: Improved overall plugin security

= 1.9.3 =

* See https://wpcy.com/changelog

= 1.0.0 =

* Released first edition
