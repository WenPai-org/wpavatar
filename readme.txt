=== WPAvatar ===
Contributors: wpfanyi
Tags: wpavatar, avatar, wp avatar, gravatar, cravatar
Requires at least: 5.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.9.7
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Use WPAvatar to speed up your website, switch gravatar to Chinese source, and support automatic acquisition and display of QQ Mail avatar.

== Description ==
### Replace Gravatar with Cravatar, a perfect replacement of Gravatar in China. ###

More information at [https://wpcy.com/avatar](https://wpcy.com/avatar)

Privacy Terms [https://wpcy.com/agreement](https://wpcy.com/agreement)

How to use the WP Avatar:

For the first time use, you only need to activate this plugin without any action.

== Frequently Asked Questions ==

###Why replace Gravatar###

The Gravatar server was blocked by mainland China and could not be accessed normally for a long time, seriously affecting the speed of the WordPress website.

Cravatar is an avatar service in China built by the WenPai.org team.

###Who needs this plugin###

All WordPress websites in China, as well as businesses and individuals who want to do business in China.

###Who are you###

We are the first WordPress agency in China, Welcome to China and nice to meet you.

### Found a bug in this plugin? ###

Please submit issues here: [https://feicode.com/WenPai-org/wpavatar/issues](https://feicode.com/WenPai-org/wpavatar/issues), we will fix it in the next version, thank you for your feedback!

== Installation ==

Starting with WPAvatar consists of just two steps: installing and setting up the plugin. WPAvatar is designed to work with your site’s specific needs, so don’t forget to go through the WPAvatar configuration wizard as explained in the ‘after activation’ step!

###Install WPAvatar from within WordPress###

1. Visit the plugins page within your dashboard and select ‘Add New’;
2. Search for ‘WPAvatar’;
3. Activate WPAvatar from your Plugins page;
4. Go to ‘after activation’ below.


###After Activate###

1. Setting Menu: Go to ‘Setting’ => ‘Avatar’;
2. Choose ‘yes’ or ‘no’, save;
3. You’re done!

== Screenshots ==

1. Overview dashboard with live Cravatar resolution tester and local disk cache status.
2. Delivery and cache settings for choosing Cravatar routes, timeout fallback, and local cache retention.
3. Shortcodes and menu components for embedding user and author avatars across posts and navigation menus.

== Changelog ==

= 1.9.7 =

* Restored `Update URI: https://updates.wenpai.net` for the WenPai update channel
* Upgraded vendored `wenpai-admin-ui` to `v0.18.7` and `wenpai-plugin-core` to `v0.4.5`, adding multisite M1 lock picker, demo fixtures, native S2 unlock gates, and the `wpavatar/status` Ability
* Generated complete gettext translation template `languages/wpavatar.pot` and updated `Cravatar.com` translation catalogs
* Moved `load_plugin_textdomain` to `init@1` and fixed duplicate fallback admin menu registration when `Wenpai_Admin_Menu` is active
* Extended `uninstall.php` to clean `wpavatar_*` transients and cron events across single-site and multisite installations
* Updated release packaging to include `lib/wenpai-admin-ui` and `uninstall.php` while excluding dev scripts

= 1.9.6 =

* Fixed syntax errors that could prevent activation on single-site and multisite installations
* Hardened avatar cache path validation, remote fetching, and cache cleanup
* Improved multisite settings safety and added release verification gates
* Raised the minimum PHP version to 7.4 and aligned plugin/readme metadata
* Kept all marketing and community-list shortcodes in core for 1.9.6; add-on separation is deferred to the next major version
* Kept WordPress.org as the only automatic update channel; FeiCode stores reviewed source and release assets

= 1.9.4 =

* Security Update: Fixed an XSS vulnerability in the admin interface
* Improvement: Added proper escaping to all URL output
* Optimization: Improved overall plugin security

= 1.9.3 =

* See https://wpcy.com/changelog

= 1.0.0 =

* Released first edition
