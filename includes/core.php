<?php
namespace WPAvatar;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/core/class-cravatar.php';
require_once __DIR__ . '/core/trait-cache-stats.php';
require_once __DIR__ . '/core/trait-cache-prewarm.php';
require_once __DIR__ . '/core/trait-cache-purge.php';
require_once __DIR__ . '/core/class-cache.php';
require_once __DIR__ . '/core/class-shortcode.php';

class Core {
	public static function init() {
	}
}
